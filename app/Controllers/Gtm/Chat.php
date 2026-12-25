<?php

namespace App\Controllers\Gtm;

use App\Controllers\BaseController;
use App\Libraries\GtmAccessGuard;
use App\Libraries\GtmWhatsappAiService;
use App\Libraries\GtmWhatsappService;
use App\Libraries\TelegramNotifier;

class Chat extends BaseController
{
    public function index()
    {
        $db        = \Config\Database::connect();
        $waService = new GtmWhatsappService($db);
        $aiService = new GtmWhatsappAiService($waService);
        $cfg       = $waService->getConfig();

        $isLead = GtmAccessGuard::isLead();
        $userId = GtmAccessGuard::userId();

        $q      = trim((string) ($this->request->getGet('q') ?? ''));
        $stage  = strtoupper(trim((string) ($this->request->getGet('stage') ?? '')));
        $onlyWa = ((string) ($this->request->getGet('only_wa') ?? '1')) !== '0';
        $tab    = strtolower(trim((string) ($this->request->getGet('tab') ?? 'outreach')));
        if (! in_array($tab, ['outreach', 'inbox', 'kb', 'settings'], true)) {
            $tab = 'outreach';
        }

        $builder = $db->table('gtm_leads l')
            ->select('l.*, u.nama as pic_sales_nama')
            ->join('gtm_users u', 'u.id = l.assigned_gtm_user_id', 'left');

        if (! $isLead) {
            $builder->where('l.assigned_gtm_user_id', $userId);
        }
        if ($onlyWa) {
            $builder->where('l.telepon_wa !=', '')
                ->where('l.telepon_wa IS NOT NULL', null, false);
        }
        if ($q !== '') {
            $builder->groupStart()
                ->like('l.nama_sekolah', $q)
                ->orLike('l.kota', $q)
                ->orLike('l.nama_kontak', $q)
                ->orLike('l.telepon_wa', $q)
                ->groupEnd();
        }
        if ($stage !== '') {
            $builder->where('l.pipeline_stage', $stage);
        }

        $leads = $builder
            ->orderBy('l.last_wa_inbound_at', 'DESC')
            ->orderBy('l.skor', 'DESC')
            ->orderBy('l.updated_at', 'DESC')
            ->limit(150)
            ->get()
            ->getResultArray();

        $leadIds = array_map(static fn (array $r): int => (int) $r['id'], $leads);
        $lastMessageByLead = [];
        $msgCountByLead    = [];
        if ($leadIds !== [] && $db->tableExists('gtm_wa_messages')) {
            $msgRows = $db->table('gtm_wa_messages')
                ->whereIn('lead_id', $leadIds)
                ->orderBy('created_at', 'DESC')
                ->orderBy('id', 'DESC')
                ->get()
                ->getResultArray();

            foreach ($msgRows as $m) {
                $lid = (int) ($m['lead_id'] ?? 0);
                if ($lid <= 0) {
                    continue;
                }
                $msgCountByLead[$lid] = ($msgCountByLead[$lid] ?? 0) + 1;
                if (! isset($lastMessageByLead[$lid])) {
                    $lastMessageByLead[$lid] = $m;
                }
            }
        }

        $selectedLeadId = (int) ($this->request->getGet('lead_id') ?? 0);
        $selectedLead   = null;
        if ($selectedLeadId > 0) {
            $row = $db->table('gtm_leads')->where('id', $selectedLeadId)->get()->getRowArray();
            if ($row && GtmAccessGuard::canAccessOwned(isset($row['assigned_gtm_user_id']) ? (int) $row['assigned_gtm_user_id'] : null)) {
                $selectedLead = $row;
            }
        }

        if ($selectedLead === null && $leads !== []) {
            foreach ($leads as $ld) {
                if (isset($lastMessageByLead[(int) $ld['id']])) {
                    $selectedLead = $ld;
                    break;
                }
            }
            $selectedLead ??= $leads[0];
        }

        $messages = [];
        if ($selectedLead !== null && $db->tableExists('gtm_wa_messages')) {
            $messages = $db->table('gtm_wa_messages')
                ->where('lead_id', (int) $selectedLead['id'])
                ->orderBy('created_at', 'ASC')
                ->orderBy('id', 'ASC')
                ->limit(120)
                ->get()
                ->getResultArray();
        }

        $stats = [
            'total_wa_leads' => count($leads),
            'sent_today'     => $waService->getDailyOutboundCount(),
            'daily_cap'      => (int) $cfg['daily_cap'],
            'inbound_total'  => $db->tableExists('gtm_wa_messages')
                ? (int) $db->table('gtm_wa_messages')->where('direction', 'inbound')->countAllResults()
                : 0,
            'demo_count'     => 0,
            'opt_out_count'  => 0,
        ];
        foreach ($leads as $ld) {
            if (($ld['pipeline_stage'] ?? '') === 'DEMO_15_MENIT') {
                $stats['demo_count']++;
            }
            if ((int) ($ld['wa_opt_out'] ?? 0) === 1) {
                $stats['opt_out_count']++;
            }
        }

        $ollamaStatus = ($cfg['ai_provider'] ?? 'ollama') === 'gemini'
            ? ['online' => false, 'model_ready' => false, 'models' => [], 'error' => null]
            : $aiService->checkOllamaStatus($cfg);

        return view('gtm/chat', [
            'title'             => 'Chat WA Otomatis (AI)',
            'activeMenu'        => 'chat',
            'activeTab'         => $tab,
            'isLead'            => $isLead,
            'cfg'               => $cfg,
            'isLiveReady'       => $waService->isLiveReady($cfg),
            'ollamaStatus'      => $ollamaStatus,
            'stats'             => $stats,
            'leads'             => $leads,
            'lastMessageByLead' => $lastMessageByLead,
            'msgCountByLead'    => $msgCountByLead,
            'selectedLead'      => $selectedLead,
            'messages'          => $messages,
            'webhookUrl'        => site_url('webhook/whatsapp'),
            'filters'           => [
                'q'       => $q,
                'stage'   => $stage,
                'only_wa' => $onlyWa ? '1' : '0',
            ],
        ]);
    }

    /**
     * Membuka langsung ruang Chat WA AI dari baris Prospek Prioritas (gtm_prospects),
     * otomatis menyinkronkan ke gtm_leads bila belum terhubung.
     */
    public function fromProspect(int $prospectId)
    {
        $db = \Config\Database::connect();
        $prospect = $db->table('gtm_prospects')->where('id', $prospectId)->get()->getRowArray();
        if (! $prospect) {
            return redirect()->to('/gtm/prospek')->with('error', 'Data prospek tidak ditemukan.');
        }

        $ownerId = isset($prospect['assigned_gtm_user_id']) ? (int) $prospect['assigned_gtm_user_id'] : null;
        if (! GtmAccessGuard::canAccessOwned($ownerId)) {
            return redirect()->to('/gtm/prospek')->with('error', 'Anda tidak memiliki akses ke prospek tersebut.');
        }

        $leadId = (int) ($prospect['gtm_lead_id'] ?? 0);
        if ($leadId > 0) {
            $exists = $db->table('gtm_leads')->where('id', $leadId)->get()->getRowArray();
            if ($exists) {
                return redirect()->to('/gtm/chat?tab=inbox&lead_id=' . $leadId);
            }
        }

        $normWa = GtmWhatsappService::normalizePhone((string) ($prospect['no_wa'] ?? ''));
        $matchedLead = null;
        if ($normWa !== '') {
            $candidates = $db->table('gtm_leads')
                ->like('telepon_wa', substr($normWa, -9))
                ->get()
                ->getResultArray();
            foreach ($candidates as $cand) {
                if (GtmWhatsappService::normalizePhone((string) ($cand['telepon_wa'] ?? '')) === $normWa) {
                    $matchedLead = $cand;
                    break;
                }
            }
        }

        if ($matchedLead) {
            $leadId = (int) $matchedLead['id'];
        } else {
            $now = date('Y-m-d H:i:s');
            $skorTotal = (int) ($prospect['skor_total'] ?? 60);
            $prioritas = $skorTotal >= 75 ? 'HIGH' : ($skorTotal >= 50 ? 'MEDIUM' : 'LOW');
            $db->table('gtm_leads')->insert([
                'npsn'                 => (string) ($prospect['npsn'] ?? ''),
                'nama_sekolah'         => (string) ($prospect['nama_sekolah'] ?? 'Sekolah Prospek'),
                'jenjang'              => (string) ($prospect['jenjang'] ?? 'SMA'),
                'status_sekolah'       => (string) ($prospect['status_sekolah'] ?? 'Swasta'),
                'kota'                 => (string) ($prospect['kota_kecamatan'] ?? ''),
                'nama_kontak'          => (string) ($prospect['nama_kontak'] ?? ''),
                'jabatan'              => (string) ($prospect['jabatan_kontak'] ?? ''),
                'persona'              => 'UMUM',
                'telepon_wa'           => $normWa !== '' ? $normWa : (string) ($prospect['no_wa'] ?? ''),
                'email'                => (string) ($prospect['email'] ?? ''),
                'catatan_pain'         => trim((string) ($prospect['sudut_pesan'] ?? '') . ' ' . (string) ($prospect['catatan_follow_up'] ?? '')),
                'skor'                 => $skorTotal,
                'prioritas'            => $prioritas,
                'pipeline_stage'       => 'BELUM_DIHUBUNGI',
                'assigned_gtm_user_id' => $ownerId ?: GtmAccessGuard::userId(),
                'wa_auto_reply'        => 1,
                'wa_opt_out'           => 0,
                'created_at'           => $now,
                'updated_at'           => $now,
            ]);
            $leadId = (int) $db->insertID();
        }

        if ($db->fieldExists('gtm_lead_id', 'gtm_prospects')) {
            $db->table('gtm_prospects')
                ->where('id', $prospectId)
                ->update(['gtm_lead_id' => $leadId, 'updated_at' => date('Y-m-d H:i:s')]);
        }

        return redirect()->to('/gtm/chat?tab=inbox&lead_id=' . $leadId);
    }

    /**
     * AJAX POST: menghasilkan draf outreach AI (Ollama lokal / Gemini / fallback) untuk lead tertentu.
     */
    public function draft(int $leadId)
    {
        $db   = \Config\Database::connect();
        $lead = $db->table('gtm_leads')->where('id', $leadId)->get()->getRowArray();
        if (! $lead) {
            return $this->response->setStatusCode(404)->setJSON([
                'ok'         => false,
                'error'      => 'Lead sekolah tidak ditemukan.',
                'csrf_token' => csrf_token(),
                'csrf_hash'  => csrf_hash(),
            ]);
        }

        $ownerId = isset($lead['assigned_gtm_user_id']) ? (int) $lead['assigned_gtm_user_id'] : null;
        if (! GtmAccessGuard::canAccessOwned($ownerId)) {
            return $this->response->setStatusCode(403)->setJSON([
                'ok'         => false,
                'error'      => 'Akses ditolak untuk lead ini.',
                'csrf_token' => csrf_token(),
                'csrf_hash'  => csrf_hash(),
            ]);
        }

        $kind      = strtolower(trim((string) ($this->request->getPost('kind') ?? 'intro')));
        $waService = new GtmWhatsappService($db);
        $aiService = new GtmWhatsappAiService($waService);
        $result    = $aiService->generateOutreachDraft($lead, $kind);

        return $this->response->setJSON([
            'ok'         => true,
            'message'    => $result['message'],
            'source'     => $result['source'],
            'model'      => $result['model'],
            'error'      => $result['error'],
            'csrf_token' => csrf_token(),
            'csrf_hash'  => csrf_hash(),
        ]);
    }

    /**
     * Mengirim pesan WA (teks bebas atau template Meta resmi) ke satu lead sekolah.
     */
    public function send(int $leadId)
    {
        $db   = \Config\Database::connect();
        $lead = $db->table('gtm_leads')->where('id', $leadId)->get()->getRowArray();
        if (! $lead) {
            return redirect()->to('/gtm/chat')->with('error', 'Lead sekolah tidak ditemukan.');
        }

        $ownerId = isset($lead['assigned_gtm_user_id']) ? (int) $lead['assigned_gtm_user_id'] : null;
        if (! GtmAccessGuard::canAccessOwned($ownerId)) {
            return redirect()->to('/gtm/chat')->with('error', 'Anda tidak memiliki akses untuk mengirim pesan ke lead ini.');
        }

        $redirectTo = '/gtm/chat?tab=inbox&lead_id=' . $leadId;
        if ((int) ($lead['wa_opt_out'] ?? 0) === 1) {
            return redirect()->to($redirectTo)->with('error', 'Sekolah ini sudah berstatus Opt-Out (meminta tidak dihubungi lagi).');
        }

        $waService = new GtmWhatsappService($db);
        $cfg       = $waService->getConfig();
        $sentToday = $waService->getDailyOutboundCount();
        if ($sentToday >= (int) $cfg['daily_cap']) {
            return redirect()->to($redirectTo)->with('error', 'Batas pengiriman harian (' . (int) $cfg['daily_cap'] . ' pesan/hari) telah tercapai untuk menjaga reputasi nomor.');
        }

        $toWa = trim((string) ($lead['telepon_wa'] ?? ''));
        if (GtmWhatsappService::normalizePhone($toWa) === '') {
            return redirect()->to($redirectTo)->with('error', 'Nomor WhatsApp pada lead sekolah ini belum diisi atau tidak valid.');
        }

        $sendMode   = strtolower(trim((string) ($this->request->getPost('send_mode') ?? 'text')));
        $senderType = strtolower(trim((string) ($this->request->getPost('sender_type') ?? 'human')));
        $aiSource   = trim((string) ($this->request->getPost('ai_source') ?? 'human'));
        $body       = trim((string) ($this->request->getPost('message') ?? ''));

        if ($sendMode === 'template') {
            $tplName = trim((string) ($this->request->getPost('template_name') ?? $cfg['default_template']));
            $tplLang = trim((string) ($this->request->getPost('template_lang') ?? $cfg['default_template_lang']));
            $params  = [
                trim((string) ($lead['nama_kontak'] ?: 'Bapak/Ibu Pengelola')),
                trim((string) ($lead['nama_sekolah'] ?: 'Sekolah Bapak/Ibu')),
            ];
            $sendRes    = $waService->sendTemplate($toWa, $tplName, $tplLang, $params, $cfg);
            $logBody    = $body !== '' ? $body : ("[Template Meta: {$tplName} ({$tplLang})] Parameter: " . implode(' | ', $params));
            $senderType = 'template';
            $aiSource   = 'template';
        } else {
            if ($body === '') {
                return redirect()->to($redirectTo)->with('error', 'Isi pesan WhatsApp tidak boleh kosong.');
            }
            $sendRes = $waService->sendText($toWa, $body, $cfg);
            $logBody = $body;
        }

        $gtmUserId = GtmAccessGuard::userId();
        $waService->logMessage([
            'lead_id'         => $leadId,
            'nomor_wa'        => $toWa,
            'direction'       => 'outbound',
            'sender_type'     => in_array($senderType, ['ai', 'human', 'template'], true) ? $senderType : 'human',
            'gtm_user_id'     => $gtmUserId,
            'body'            => $logBody,
            'wa_message_id'   => $sendRes['wa_message_id'],
            'delivery_status' => $sendRes['delivery_status'],
            'ai_source'       => $aiSource,
            'error_detail'    => $sendRes['error'],
        ]);

        if (! $sendRes['ok']) {
            return redirect()->to($redirectTo)->with('error', 'Pengiriman WA gagal: ' . (string) $sendRes['error']);
        }

        $this->syncLeadAfterOutbound($db, $lead, $gtmUserId, $logBody, $sendRes['delivery_status']);

        $badge = $sendRes['delivery_status'] === 'simulated' ? ' (Mode Simulasi/Dry-Run)' : ' via Meta Cloud API';

        return redirect()->to($redirectTo)->with('success', 'Pesan WhatsApp berhasil dikirim' . $badge . '.');
    }

    /**
     * Mengirim batch AI Outreach ke beberapa lead sekolah terpilih sekaligus (dibatasi maks 15 per klik).
     */
    public function batchOutreach()
    {
        $db        = \Config\Database::connect();
        $waService = new GtmWhatsappService($db);
        $aiService = new GtmWhatsappAiService($waService);
        $cfg       = $waService->getConfig();

        $rawIds   = (array) ($this->request->getPost('lead_ids') ?? []);
        $kind     = strtolower(trim((string) ($this->request->getPost('kind') ?? 'intro')));
        $sendMode = strtolower(trim((string) ($this->request->getPost('send_mode') ?? 'text')));

        $leadIds = [];
        foreach ($rawIds as $rid) {
            $id = (int) $rid;
            if ($id > 0) {
                $leadIds[$id] = $id;
            }
        }
        $leadIds = array_values(array_slice($leadIds, 0, 15));

        if ($leadIds === []) {
            return redirect()->to('/gtm/chat?tab=outreach')->with('error', 'Pilih minimal 1 sekolah pada daftar untuk dikirim outreach.');
        }

        $sentToday = $waService->getDailyOutboundCount();
        $dailyCap  = (int) $cfg['daily_cap'];
        $gtmUserId = GtmAccessGuard::userId();

        $sentCount    = 0;
        $skippedCount = 0;
        $failedCount  = 0;

        foreach ($leadIds as $leadId) {
            if ($sentToday >= $dailyCap) {
                $skippedCount++;
                continue;
            }

            $lead = $db->table('gtm_leads')->where('id', $leadId)->get()->getRowArray();
            if (! $lead) {
                $skippedCount++;
                continue;
            }

            $ownerId = isset($lead['assigned_gtm_user_id']) ? (int) $lead['assigned_gtm_user_id'] : null;
            if (! GtmAccessGuard::canAccessOwned($ownerId)) {
                $skippedCount++;
                continue;
            }

            if ((int) ($lead['wa_opt_out'] ?? 0) === 1) {
                $skippedCount++;
                continue;
            }

            $toWa = trim((string) ($lead['telepon_wa'] ?? ''));
            if (GtmWhatsappService::normalizePhone($toWa) === '') {
                $skippedCount++;
                continue;
            }

            if ($sendMode === 'template') {
                $tplName = (string) $cfg['default_template'];
                $tplLang = (string) $cfg['default_template_lang'];
                $params  = [
                    trim((string) ($lead['nama_kontak'] ?: 'Bapak/Ibu Pengelola')),
                    trim((string) ($lead['nama_sekolah'] ?: 'Sekolah Bapak/Ibu')),
                ];
                $res    = $waService->sendTemplate($toWa, $tplName, $tplLang, $params, $cfg);
                $body   = "[Template Meta: {$tplName} ({$tplLang})] " . implode(' | ', $params);
                $sender = 'template';
                $source = 'template';
            } else {
                $draft  = $aiService->generateOutreachDraft($lead, $kind, $cfg);
                $body   = $draft['message'];
                $res    = $waService->sendText($toWa, $body, $cfg);
                $sender = 'ai';
                $source = $draft['source'];
            }

            $waService->logMessage([
                'lead_id'         => $leadId,
                'nomor_wa'        => $toWa,
                'direction'       => 'outbound',
                'sender_type'     => $sender,
                'gtm_user_id'     => $gtmUserId,
                'body'            => $body,
                'wa_message_id'   => $res['wa_message_id'],
                'delivery_status' => $res['delivery_status'],
                'ai_source'       => $source,
                'error_detail'    => $res['error'],
            ]);

            if ($res['ok']) {
                $sentCount++;
                $sentToday++;
                $this->syncLeadAfterOutbound($db, $lead, $gtmUserId, $body, $res['delivery_status']);
            } else {
                $failedCount++;
            }
        }

        $modeLabel = ! empty($cfg['dry_run']) ? 'Mode Simulasi' : 'Meta Cloud API';
        $summary   = "Batch Outreach ({$modeLabel}) selesai: {$sentCount} terkirim, {$skippedCount} dilewati (opt-out/tanpa WA/cap), {$failedCount} gagal.";

        return redirect()->to('/gtm/chat?tab=outreach')->with($sentCount > 0 ? 'success' : 'error', $summary);
    }

    /**
     * Mengubah status AI Auto-Reply (Human Takeover) atau reset status Opt-Out.
     */
    public function toggleAutoReply(int $leadId)
    {
        $db   = \Config\Database::connect();
        $lead = $db->table('gtm_leads')->where('id', $leadId)->get()->getRowArray();
        if (! $lead) {
            return redirect()->to('/gtm/chat')->with('error', 'Lead sekolah tidak ditemukan.');
        }

        $ownerId = isset($lead['assigned_gtm_user_id']) ? (int) $lead['assigned_gtm_user_id'] : null;
        if (! GtmAccessGuard::canAccessOwned($ownerId)) {
            return redirect()->to('/gtm/chat')->with('error', 'Anda tidak memiliki akses ke lead ini.');
        }

        $current = (int) ($lead['wa_auto_reply'] ?? 1);
        $next    = $current === 1 ? 0 : 1;

        $update = [
            'wa_auto_reply' => $next,
            'updated_at'    => date('Y-m-d H:i:s'),
        ];
        if ($next === 1 && $this->request->getPost('clear_opt_out') === '1') {
            $update['wa_opt_out'] = 0;
        }

        $db->table('gtm_leads')->where('id', $leadId)->update($update);

        $msg = $next === 1
            ? 'AI Auto-Reply 24/7 diaktifkan kembali untuk sekolah ini.'
            : 'Mode Human Takeover aktif — AI Auto-Reply dijeda agar tim sales bisa membalas manual.';

        return redirect()->to('/gtm/chat?tab=inbox&lead_id=' . $leadId)->with('success', $msg);
    }

    /**
     * Simulator Pesan Masuk dari Sekolah untuk uji coba lokal 24/7 AI Auto-Reply tanpa akun Meta.
     */
    public function simulateInbound(int $leadId)
    {
        $db   = \Config\Database::connect();
        $lead = $db->table('gtm_leads')->where('id', $leadId)->get()->getRowArray();
        if (! $lead) {
            return redirect()->to('/gtm/chat')->with('error', 'Lead sekolah tidak ditemukan.');
        }

        $ownerId = isset($lead['assigned_gtm_user_id']) ? (int) $lead['assigned_gtm_user_id'] : null;
        if (! GtmAccessGuard::canAccessOwned($ownerId)) {
            return redirect()->to('/gtm/chat')->with('error', 'Anda tidak memiliki akses ke lead ini.');
        }

        $incoming = trim((string) ($this->request->getPost('incoming_text') ?? ''));
        $redirect = '/gtm/chat?tab=inbox&lead_id=' . $leadId;
        if ($incoming === '') {
            return redirect()->to($redirect)->with('error', 'Ketik contoh pesan masuk dari sekolah terlebih dahulu.');
        }

        $result = self::handleInboundPipeline($db, $lead, $incoming, 'sim_in_' . bin2hex(random_bytes(5)), true);

        if (! $result['auto_replied']) {
            return redirect()->to($redirect)->with('success', 'Simulasi pesan masuk dicatat. AI Auto-Reply sedang dijeda (Human Takeover), silakan balas manual.');
        }

        $extra = '';
        if ($result['opt_out']) {
            $extra = ' Deteksi Opt-Out -> stage diperbarui ke TIDAK_TERTARIK.';
        } elseif ($result['demo_intent']) {
            $extra = ' Deteksi Minat Demo/Trial -> stage diperbarui ke DEMO_15_MENIT!';
        } elseif ($result['needs_human']) {
            $extra = ' Deteksi Eskalasi Sales -> disarankan tindak lanjut tim Partnership.';
        }

        return redirect()->to($redirect)->with('success', 'Simulasi inbound selesai & dibalas AI (' . $result['source'] . ').' . $extra);
    }

    /**
     * Menyimpan Knowledge Base produk Anjana yang menjadi acuan AI saat membalas sekolah.
     */
    public function saveKnowledgeBase()
    {
        if (! GtmAccessGuard::isLead()) {
            return redirect()->to('/gtm/chat?tab=kb')->with('error', 'Hanya GTM Lead yang dapat mengubah Knowledge Base global.');
        }

        $kb = trim((string) ($this->request->getPost('knowledge_base') ?? ''));
        if ($kb === '') {
            return redirect()->to('/gtm/chat?tab=kb')->with('error', 'Knowledge Base tidak boleh kosong.');
        }

        $waService = new GtmWhatsappService();
        $waService->saveConfig(['gtm_wa_knowledge_base' => $kb]);

        return redirect()->to('/gtm/chat?tab=kb')->with('success', 'Knowledge Base AI Anjana berhasil disimpan.');
    }

    /**
     * Menyimpan pengaturan Meta WhatsApp Cloud API, mode Simulasi, dan pilihan AI Engine.
     */
    public function saveSettings()
    {
        if (! GtmAccessGuard::isLead()) {
            return redirect()->to('/gtm/chat?tab=settings')->with('error', 'Hanya GTM Lead yang dapat mengubah pengaturan WhatsApp API & AI Engine.');
        }

        $waService = new GtmWhatsappService();
        $existing  = $waService->getConfig();

        $aiProvider = strtolower(trim((string) ($this->request->getPost('ai_provider') ?? 'ollama')));
        if (! in_array($aiProvider, ['ollama', 'gemini', 'hybrid'], true)) {
            $aiProvider = 'ollama';
        }

        $ollamaUrl   = rtrim(trim((string) ($this->request->getPost('ollama_url') ?? 'http://127.0.0.1:11434')), '/');
        $ollamaModel = trim((string) ($this->request->getPost('ollama_model') ?? 'qwen3:8b'));
        $apiVersion  = trim((string) ($this->request->getPost('api_version') ?? 'v21.0'));
        $dailyCap    = max(1, min(1000, (int) ($this->request->getPost('daily_cap') ?? 80)));

        $newToken  = trim((string) ($this->request->getPost('access_token') ?? ''));
        $newSecret = trim((string) ($this->request->getPost('app_secret') ?? ''));

        $pairs = [
            'gtm_wa_dry_run'               => $this->request->getPost('dry_run') === '1' ? '1' : '0',
            'gtm_wa_ai_provider'           => $aiProvider,
            'gtm_wa_ollama_url'            => $ollamaUrl !== '' ? $ollamaUrl : 'http://127.0.0.1:11434',
            'gtm_wa_ollama_model'          => $ollamaModel !== '' ? $ollamaModel : 'qwen3:8b',
            'gtm_wa_phone_number_id'       => trim((string) ($this->request->getPost('phone_number_id') ?? '')),
            'gtm_wa_verify_token'          => trim((string) ($this->request->getPost('verify_token') ?? '')) ?: 'anjana_verify_2026',
            'gtm_wa_api_version'           => preg_match('/^v[0-9]+(\.[0-9]+)?$/', $apiVersion) === 1 ? $apiVersion : 'v21.0',
            'gtm_wa_default_template'      => trim((string) ($this->request->getPost('default_template') ?? '')) ?: 'anjana_school_intro',
            'gtm_wa_default_template_lang' => trim((string) ($this->request->getPost('default_template_lang') ?? '')) ?: 'id',
            'gtm_wa_daily_cap'             => (string) $dailyCap,
            'gtm_wa_notify_telegram'       => $this->request->getPost('notify_telegram') === '1' ? '1' : '0',
            'gtm_wa_sales_name'            => trim((string) ($this->request->getPost('sales_name') ?? '')) ?: 'Tim Partnership Anjana',
            'gtm_wa_demo_url'              => trim((string) ($this->request->getPost('demo_url') ?? '')) ?: 'https://anjana.sch.id/daftar-sekolah?plan=trial',
        ];

        if ($this->request->getPost('clear_access_token') === '1') {
            $pairs['gtm_wa_access_token'] = '';
        } elseif ($newToken !== '') {
            $pairs['gtm_wa_access_token'] = $newToken;
        } else {
            $pairs['gtm_wa_access_token'] = (string) $existing['access_token'];
        }

        if ($this->request->getPost('clear_app_secret') === '1') {
            $pairs['gtm_wa_app_secret'] = '';
        } elseif ($newSecret !== '') {
            $pairs['gtm_wa_app_secret'] = $newSecret;
        } else {
            $pairs['gtm_wa_app_secret'] = (string) $existing['app_secret'];
        }

        $waService->saveConfig($pairs);

        return redirect()->to('/gtm/chat?tab=settings')->with('success', 'Pengaturan WhatsApp AI & Meta Cloud API berhasil disimpan.');
    }

    /**
     * Pipeline terpusat pemrosesan pesan masuk (dipakai baik oleh Webhook Meta maupun Simulator Lokal).
     *
     * @param \CodeIgniter\Database\BaseConnection $db
     * @param array<string, mixed>                 $lead
     *
     * @return array{auto_replied:bool, opt_out:bool, demo_intent:bool, needs_human:bool, source:string, reply:?string}
     */
    public static function handleInboundPipeline(
        \CodeIgniter\Database\BaseConnection $db,
        array $lead,
        string $incomingText,
        string $waMessageId = '',
        bool $forceDryRunSend = false
    ): array {
        $waService = new GtmWhatsappService($db);
        $aiService = new GtmWhatsappAiService($waService);
        $cfg       = $waService->getConfig();
        if ($forceDryRunSend) {
            $cfg['dry_run'] = true;
        }

        $leadId = (int) $lead['id'];
        $toWa   = (string) ($lead['telepon_wa'] ?? '');
        $now    = date('Y-m-d H:i:s');

        // 1. Catat pesan masuk dari sekolah
        $waService->logMessage([
            'lead_id'         => $leadId,
            'nomor_wa'        => $toWa,
            'direction'       => 'inbound',
            'sender_type'     => 'school',
            'body'            => $incomingText,
            'wa_message_id'   => $waMessageId,
            'delivery_status' => 'received',
            'ai_source'       => 'school',
            'created_at'      => $now,
        ]);

        $db->table('gtm_leads')->where('id', $leadId)->update([
            'last_wa_inbound_at' => $now,
            'updated_at'         => $now,
        ]);

        // 2. Cek apakah AI Auto-Reply aktif
        if ((int) ($lead['wa_auto_reply'] ?? 1) !== 1) {
            return [
                'auto_replied' => false,
                'opt_out'      => false,
                'demo_intent'  => GtmWhatsappAiService::detectDemoIntent($incomingText),
                'needs_human'  => GtmWhatsappAiService::detectHumanHandoff($incomingText),
                'source'       => 'paused',
                'reply'        => null,
            ];
        }

        // 3. Ambil riwayat percakapan sebelumnya (tidak termasuk pesan terakhir yang baru saja dimasukkan)
        $history = $db->table('gtm_wa_messages')
            ->where('lead_id', $leadId)
            ->orderBy('created_at', 'DESC')
            ->orderBy('id', 'DESC')
            ->limit(10)
            ->get()
            ->getResultArray();
        $history = array_reverse($history);
        if ($history !== []) {
            array_pop($history);
        }

        // 4. Hasilkan balasan AI
        $aiRes = $aiService->generateInboundReply($lead, $history, $incomingText, $cfg);

        // 5. Kirim balasan via Meta Cloud API (atau simulasi saat Dry-Run)
        $sendRes = $waService->sendText($toWa, $aiRes['reply'], $cfg);

        $waService->logMessage([
            'lead_id'         => $leadId,
            'nomor_wa'        => $toWa,
            'direction'       => 'outbound',
            'sender_type'     => 'ai',
            'body'            => $aiRes['reply'],
            'wa_message_id'   => $sendRes['wa_message_id'],
            'delivery_status' => $sendRes['delivery_status'],
            'ai_source'       => $aiRes['source'],
            'error_detail'    => $sendRes['error'],
        ]);

        // 6. Perbarui pipeline CRM & log aktivitas
        $leadUpdate = [
            'last_contacted_at' => $now,
            'updated_at'        => $now,
        ];
        if ($aiRes['opt_out']) {
            $leadUpdate['wa_opt_out']     = 1;
            $leadUpdate['wa_auto_reply']  = 0;
            $leadUpdate['pipeline_stage'] = 'TIDAK_TERTARIK';
        } elseif ($aiRes['suggest_stage'] !== null) {
            $leadUpdate['pipeline_stage'] = $aiRes['suggest_stage'];
        }
        $db->table('gtm_leads')->where('id', $leadId)->update($leadUpdate);

        if ($db->tableExists('gtm_lead_logs')) {
            $db->table('gtm_lead_logs')->insert([
                'lead_id'     => $leadId,
                'gtm_user_id' => null,
                'channel'     => 'WA',
                'note'        => '[WA Inbound] ' . mb_strimwidth($incomingText, 0, 140, '...')
                    . ' => [AI Auto-Reply/' . $aiRes['source'] . '] ' . mb_strimwidth($aiRes['reply'], 0, 160, '...'),
                'created_at'  => $now,
            ]);
        }

        // 7. Notifikasi Telegram ke Owner bila terdeteksi Hot Lead (Minat Demo / Butuh Sales)
        if (! $forceDryRunSend && ! empty($cfg['notify_telegram']) && ($aiRes['demo_intent'] || $aiRes['needs_human'])) {
            try {
                $tag = $aiRes['demo_intent'] ? 'HOT LEAD DEMO / TRIAL' : 'BUTUH FOLLOW-UP SALES';
                $notifier = new TelegramNotifier($db);
                $notifier->sendMessage(
                    "🔥 <b>[GTM WA AI] {$tag}</b>\n"
                    . "🏫 <b>Sekolah:</b> " . htmlspecialchars((string) ($lead['nama_sekolah'] ?? '-'), ENT_QUOTES, 'UTF-8') . "\n"
                    . "📱 <b>WA:</b> " . htmlspecialchars($toWa, ENT_QUOTES, 'UTF-8') . "\n"
                    . "💬 <b>Pesan Sekolah:</b> " . htmlspecialchars(mb_strimwidth($incomingText, 0, 260, '...'), ENT_QUOTES, 'UTF-8') . "\n"
                    . "🤖 <b>Balasan AI:</b> " . htmlspecialchars(mb_strimwidth($aiRes['reply'], 0, 260, '...'), ENT_QUOTES, 'UTF-8')
                );
            } catch (\Throwable $e) {
                log_message('warning', '[GtmWhatsappChat] Gagal kirim alert Telegram: ' . $e->getMessage());
            }
        }

        return [
            'auto_replied' => true,
            'opt_out'      => $aiRes['opt_out'],
            'demo_intent'  => $aiRes['demo_intent'],
            'needs_human'  => $aiRes['needs_human'],
            'source'       => $aiRes['source'],
            'reply'        => $aiRes['reply'],
        ];
    }

    /**
     * Sinkronisasi status pipeline & timeline gtm_lead_logs setelah pengiriman outbound WA.
     *
     * @param \CodeIgniter\Database\BaseConnection $db
     * @param array<string, mixed>                 $lead
     */
    private function syncLeadAfterOutbound(
        \CodeIgniter\Database\BaseConnection $db,
        array $lead,
        int $gtmUserId,
        string $body,
        string $deliveryStatus
    ): void {
        $now    = date('Y-m-d H:i:s');
        $leadId = (int) $lead['id'];

        $update = [
            'last_contacted_at' => $now,
            'next_follow_up_at' => date('Y-m-d H:i:s', strtotime('+3 days')),
            'updated_at'        => $now,
        ];
        if (($lead['pipeline_stage'] ?? '') === 'BELUM_DIHUBUNGI') {
            $update['pipeline_stage'] = 'DIHUBUNGI';
        }

        $db->table('gtm_leads')->where('id', $leadId)->update($update);

        if ($db->tableExists('gtm_lead_logs')) {
            $tag = $deliveryStatus === 'simulated' ? '[WA AI Simulasi]' : '[WA AI Terkirim]';
            $db->table('gtm_lead_logs')->insert([
                'lead_id'     => $leadId,
                'gtm_user_id' => $gtmUserId > 0 ? $gtmUserId : null,
                'channel'     => 'WA',
                'note'        => $tag . ' ' . mb_strimwidth($body, 0, 220, '...'),
                'created_at'  => $now,
            ]);
        }
    }
}
