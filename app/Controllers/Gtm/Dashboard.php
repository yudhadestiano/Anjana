<?php

namespace App\Controllers\Gtm;

use App\Controllers\BaseController;
use App\Libraries\GtmAccessGuard;
use App\Libraries\GtmLeadService;
use App\Libraries\GtmSchoolDirectoryService;
use App\Libraries\GtmSpreadsheetReader;

class Dashboard extends BaseController
{
    public function index()
    {
        $db            = \Config\Database::connect();
        $q             = trim((string) ($this->request->getGet('q') ?? ''));
        $prioritas     = strtoupper(trim((string) ($this->request->getGet('prioritas') ?? '')));
        $stage         = strtoupper(trim((string) ($this->request->getGet('stage') ?? '')));
        $persona       = strtoupper(trim((string) ($this->request->getGet('persona') ?? '')));
        $statusSekolah = trim((string) ($this->request->getGet('status_sekolah') ?? ''));
        $isLead        = GtmAccessGuard::isLead();
        $userId        = GtmAccessGuard::userId();

        $builder = $db->table('gtm_leads l')
            ->select('l.*, u.nama as pic_sales_nama')
            ->join('gtm_users u', 'u.id = l.assigned_gtm_user_id', 'left');

        if (! $isLead) {
            $builder->where('l.assigned_gtm_user_id', $userId);
        }

        if ($q !== '') {
            $builder->groupStart()
                ->like('l.nama_sekolah', $q)
                ->orLike('l.kota', $q)
                ->orLike('l.npsn', $q)
                ->orLike('l.nama_kontak', $q)
                ->groupEnd();
        }
        if (in_array($prioritas, ['HIGH', 'MEDIUM', 'LOW'], true)) {
            $builder->where('l.prioritas', $prioritas);
        }
        if (array_key_exists($stage, GtmLeadService::PIPELINE_STAGES)) {
            $builder->where('l.pipeline_stage', $stage);
        }
        if (array_key_exists($persona, GtmLeadService::PERSONA_LABELS)) {
            $builder->where('l.persona', $persona);
        }
        if (in_array(strtolower($statusSekolah), ['swasta', 'negeri'], true)) {
            $statusSekolah = ucfirst(strtolower($statusSekolah));
            $builder->where('l.status_sekolah', $statusSekolah);
        } else {
            $statusSekolah = '';
        }

        $leads = $builder
            ->orderBy('l.skor', 'DESC')
            ->orderBy('l.updated_at', 'DESC')
            ->limit(250)
            ->get()
            ->getResultArray();

        $statsBuilder = $db->table('gtm_leads')
            ->select('prioritas, pipeline_stage, status_sekolah');
        if (! $isLead) {
            $statsBuilder->where('assigned_gtm_user_id', $userId);
        }
        $allStatsRows = $statsBuilder->get()->getResultArray();

        $counts = [
            'total'      => count($allStatsRows),
            'high'       => 0,
            'demo_trial' => 0,
            'closed'     => 0,
            'swasta'     => 0,
            'negeri'     => 0,
        ];
        foreach ($allStatsRows as $st) {
            if (($st['prioritas'] ?? '') === 'HIGH') {
                $counts['high']++;
            }
            if (in_array($st['pipeline_stage'] ?? '', ['DEMO_15_MENIT', 'TRIAL_AKTIF'], true)) {
                $counts['demo_trial']++;
            }
            if (($st['pipeline_stage'] ?? '') === 'PRO_CLOSED') {
                $counts['closed']++;
            }
            if (strcasecmp((string) ($st['status_sekolah'] ?? 'Swasta'), 'Negeri') === 0) {
                $counts['negeri']++;
            } else {
                $counts['swasta']++;
            }
        }

        $dir      = new GtmSchoolDirectoryService();
        $dirStats = $dir->isAvailable()
            ? $dir->getStats()
            : ['total' => 0, 'swasta' => 0, 'negeri' => 0, 'with_wa' => 0, 'with_email' => 0, 'with_any_contact' => 0, 'swasta_with_wa' => 0, 'swasta_with_email' => 0, 'with_students' => 0];

        return view('gtm/dashboard', [
            'title'      => 'Dashboard Pipeline GTM Sales',
            'activeMenu' => 'dashboard',
            'leads'      => $leads,
            'counts'     => $counts,
            'dirStats'   => $dirStats,
            'isLead'     => $isLead,
            'filters'    => [
                'q'              => $q,
                'prioritas'      => $prioritas,
                'stage'          => $stage,
                'persona'        => $persona,
                'status_sekolah' => $statusSekolah,
            ],
            'salesUsers' => $db->table('gtm_users')->where('is_active', 1)->orderBy('nama', 'ASC')->get()->getResultArray(),
        ]);
    }

    public function store()
    {
        $namaSekolah = trim((string) $this->request->getPost('nama_sekolah'));
        if ($namaSekolah === '') {
            return redirect()->back()->withInput()->with('error', 'Nama sekolah wajib diisi.');
        }

        $npsn = trim((string) ($this->request->getPost('npsn') ?? ''));
        $db   = \Config\Database::connect();
        if ($npsn !== '' && $db->table('gtm_leads')->where('npsn', $npsn)->countAllResults() > 0) {
            return redirect()->back()->withInput()->with('error', 'Prospek dengan NPSN "' . $npsn . '" sudah ada di CRM.');
        }

        $email = strtolower(trim((string) ($this->request->getPost('email') ?? '')));
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return redirect()->back()->withInput()->with('error', 'Format alamat email prospek tidak valid.');
        }

        $students      = max(0, (int) ($this->request->getPost('jumlah_siswa') ?? 0));
        $jabatan       = trim((string) ($this->request->getPost('jabatan') ?? ''));
        $phone         = GtmLeadService::normalizePhone((string) ($this->request->getPost('telepon_wa') ?? ''));
        $pain          = trim((string) ($this->request->getPost('catatan_pain') ?? ''));
        $jenjang       = strtoupper(trim((string) ($this->request->getPost('jenjang') ?? 'SMA'))) ?: 'SMA';
        $statusRaw     = strtoupper(trim((string) ($this->request->getPost('status_sekolah') ?? 'Swasta')));
        $statusSekolah = ($statusRaw === 'NEGERI' || $statusRaw === 'N') ? 'Negeri' : 'Swasta';

        $scored = GtmLeadService::scoreLead([
            'jenjang'        => $jenjang,
            'status_sekolah' => $statusSekolah,
            'jumlah_siswa'   => $students,
            'jabatan'        => $jabatan,
            'telepon_wa'     => $phone,
            'email'          => $email,
            'catatan_pain'   => $pain,
        ]);

        $schoolId = GtmLeadService::resolveMatchingSchoolId($db, $email, $phone, $namaSekolah);
        $now      = date('Y-m-d H:i:s');
        $db->table('gtm_leads')->insert([
            'npsn'                 => $npsn !== '' ? $npsn : null,
            'nama_sekolah'         => mb_substr($namaSekolah, 0, 180),
            'jenjang'              => mb_substr($jenjang, 0, 20),
            'status_sekolah'       => $statusSekolah,
            'provinsi'             => trim((string) ($this->request->getPost('provinsi') ?? '')) ?: null,
            'kota'                 => trim((string) ($this->request->getPost('kota') ?? '')) ?: null,
            'kecamatan'            => trim((string) ($this->request->getPost('kecamatan') ?? '')) ?: null,
            'alamat'               => trim((string) ($this->request->getPost('alamat') ?? '')) ?: null,
            'jumlah_siswa'         => $students > 0 ? $students : null,
            'nama_kontak'          => trim((string) ($this->request->getPost('nama_kontak') ?? '')) ?: null,
            'jabatan'              => $jabatan !== '' ? $jabatan : null,
            'persona'              => $scored['persona'],
            'telepon_wa'           => $phone !== '' ? $phone : null,
            'email'                => $email !== '' ? $email : null,
            'catatan_pain'         => $pain !== '' ? $pain : null,
            'skor'                 => $scored['skor'],
            'prioritas'            => $scored['prioritas'],
            'pipeline_stage'       => 'BELUM_DIHUBUNGI',
            'assigned_gtm_user_id' => GtmAccessGuard::userId(),
            'school_id'            => $schoolId,
            'created_at'           => $now,
            'updated_at'           => $now,
        ]);

        return redirect()->to(site_url('gtm/dashboard'))
            ->with('success', 'Prospek "' . $namaSekolah . '" ditambahkan (Skor ' . $scored['skor'] . ' • ' . $scored['prioritas'] . ').');
    }

    public function show(int $id)
    {
        $db   = \Config\Database::connect();
        $lead = $db->table('gtm_leads')->where('id', $id)->get()->getRowArray();
        if (! $lead) {
            return redirect()->to(site_url('gtm/dashboard'))->with('error', 'Data prospek tidak ditemukan.');
        }

        if (! GtmAccessGuard::canAccessOwned((int) ($lead['assigned_gtm_user_id'] ?? 0))) {
            return redirect()->to(site_url('gtm/dashboard'))->with('error', 'Anda tidak memiliki akses ke prospek milik sales lain.');
        }

        $logs = $db->table('gtm_lead_logs l')
            ->select('l.*, u.nama as user_nama')
            ->join('gtm_users u', 'u.id = l.gtm_user_id', 'left')
            ->where('l.lead_id', $id)
            ->orderBy('l.id', 'DESC')
            ->get()
            ->getResultArray();

        $linkedSchool = null;
        if (! empty($lead['school_id'])) {
            $linkedSchool = $db->table('schools')
                ->select('id, nama_sekolah, slug, plan, subscription_status, status')
                ->where('id', (int) $lead['school_id'])
                ->get()
                ->getRowArray();
        }

        return view('gtm/lead_detail', [
            'title'        => 'Detail Prospek — ' . $lead['nama_sekolah'],
            'activeMenu'   => 'dashboard',
            'lead'         => $lead,
            'logs'         => $logs,
            'linkedSchool' => $linkedSchool,
            'isLead'       => GtmAccessGuard::isLead(),
            'scored'       => GtmLeadService::scoreLead($lead),
            'drafts'       => GtmLeadService::buildOutreachDrafts($lead),
            'salesUsers'   => $db->table('gtm_users')->where('is_active', 1)->orderBy('nama', 'ASC')->get()->getResultArray(),
        ]);
    }

    public function update(int $id)
    {
        $db   = \Config\Database::connect();
        $lead = $db->table('gtm_leads')->where('id', $id)->get()->getRowArray();
        if (! $lead) {
            return redirect()->to(site_url('gtm/dashboard'))->with('error', 'Data prospek tidak ditemukan.');
        }

        if (! GtmAccessGuard::canAccessOwned((int) ($lead['assigned_gtm_user_id'] ?? 0))) {
            return redirect()->to(site_url('gtm/dashboard'))->with('error', 'Anda tidak memiliki hak mengubah prospek milik sales lain.');
        }

        $namaSekolah = trim((string) $this->request->getPost('nama_sekolah'));
        if ($namaSekolah === '') {
            return redirect()->back()->with('error', 'Nama sekolah tidak boleh kosong.');
        }

        $email = strtolower(trim((string) ($this->request->getPost('email') ?? '')));
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return redirect()->back()->withInput()->with('error', 'Format alamat email prospek tidak valid.');
        }

        $stage = strtoupper(trim((string) ($this->request->getPost('pipeline_stage') ?? $lead['pipeline_stage'])));
        if (! array_key_exists($stage, GtmLeadService::PIPELINE_STAGES)) {
            $stage = (string) $lead['pipeline_stage'];
        }

        $students      = max(0, (int) ($this->request->getPost('jumlah_siswa') ?? 0));
        $jabatan       = trim((string) ($this->request->getPost('jabatan') ?? ''));
        $phone         = GtmLeadService::normalizePhone((string) ($this->request->getPost('telepon_wa') ?? ''));
        $pain          = trim((string) ($this->request->getPost('catatan_pain') ?? ''));
        $jenjang       = strtoupper(trim((string) ($this->request->getPost('jenjang') ?? $lead['jenjang']))) ?: 'SMA';
        $statusRaw     = strtoupper(trim((string) ($this->request->getPost('status_sekolah') ?? ($lead['status_sekolah'] ?? 'Swasta'))));
        $statusSekolah = ($statusRaw === 'NEGERI' || $statusRaw === 'N') ? 'Negeri' : 'Swasta';

        $scored = GtmLeadService::scoreLead([
            'jenjang'        => $jenjang,
            'status_sekolah' => $statusSekolah,
            'jumlah_siswa'   => $students,
            'jabatan'        => $jabatan,
            'telepon_wa'     => $phone,
            'email'          => $email,
            'catatan_pain'   => $pain,
        ]);

        $followDate = trim((string) ($this->request->getPost('next_follow_up_at') ?? ''));
        $assignedTo = (int) ($lead['assigned_gtm_user_id'] ?? 0);
        if (GtmAccessGuard::isLead()) {
            $postedAssigned = (int) ($this->request->getPost('assigned_gtm_user_id') ?? 0);
            if ($postedAssigned > 0 && $postedAssigned !== $assignedTo) {
                $targetUser = $db->table('gtm_users')->where('id', $postedAssigned)->where('is_active', 1)->get()->getRowArray();
                if (! $targetUser) {
                    return redirect()->back()->withInput()->with('error', 'PIC sales tujuan tidak valid atau tidak aktif.');
                }
                $assignedTo = $postedAssigned;
            }
        }

        $schoolId = ! empty($lead['school_id'])
            ? (int) $lead['school_id']
            : GtmLeadService::resolveMatchingSchoolId($db, $email, $phone, $namaSekolah);

        $updateData = [
            'nama_sekolah'         => mb_substr($namaSekolah, 0, 180),
            'jenjang'              => mb_substr($jenjang, 0, 20),
            'status_sekolah'       => $statusSekolah,
            'kota'                 => trim((string) ($this->request->getPost('kota') ?? '')) ?: null,
            'provinsi'             => trim((string) ($this->request->getPost('provinsi') ?? '')) ?: null,
            'jumlah_siswa'         => $students > 0 ? $students : null,
            'nama_kontak'          => trim((string) ($this->request->getPost('nama_kontak') ?? '')) ?: null,
            'jabatan'              => $jabatan !== '' ? $jabatan : null,
            'persona'              => $scored['persona'],
            'telepon_wa'           => $phone !== '' ? $phone : null,
            'email'                => $email !== '' ? $email : null,
            'catatan_pain'         => $pain !== '' ? $pain : null,
            'skor'                 => $scored['skor'],
            'prioritas'            => $scored['prioritas'],
            'pipeline_stage'       => $stage,
            'assigned_gtm_user_id' => $assignedTo,
            'school_id'            => $schoolId,
            'next_follow_up_at'    => ($followDate !== '' && strtotime($followDate) !== false) ? date('Y-m-d', strtotime($followDate)) : null,
            'updated_at'           => date('Y-m-d H:i:s'),
        ];

        $db->table('gtm_leads')->where('id', $id)->update($updateData);

        if (! empty($lead['npsn'])) {
            (new GtmSchoolDirectoryService())->updateContactByNpsn((string) $lead['npsn'], [
                'jumlah_siswa' => $students,
                'nama_kontak'  => trim((string) ($this->request->getPost('nama_kontak') ?? '')),
                'jabatan'      => $jabatan,
                'telepon_wa'   => $phone,
                'email'        => $email,
            ]);
        }

        $msg = 'Prospek diperbarui. Skor otomatis: ' . $scored['skor'] . ' (' . $scored['prioritas'] . ').';
        if (in_array($stage, ['TRIAL_AKTIF', 'PRO_CLOSED'], true) && $schoolId === null) {
            $msg .= ' Catatan: tenant sekolah belum ditemukan di tabel schools (pastikan email/no. telp cocok saat mendaftar).';
        }

        return redirect()->to(site_url('gtm/leads/' . $id))->with('success', $msg);
    }

    public function addLog(int $id)
    {
        $db   = \Config\Database::connect();
        $lead = $db->table('gtm_leads')->where('id', $id)->get()->getRowArray();
        if (! $lead) {
            return redirect()->to(site_url('gtm/dashboard'))->with('error', 'Prospek tidak ditemukan.');
        }

        if (! GtmAccessGuard::canAccessOwned((int) ($lead['assigned_gtm_user_id'] ?? 0))) {
            return redirect()->to(site_url('gtm/dashboard'))->with('error', 'Anda tidak memiliki akses ke log prospek sales lain.');
        }

        $channel = strtoupper(trim((string) ($this->request->getPost('channel') ?? 'CATATAN')));
        if (! array_key_exists($channel, GtmLeadService::CHANNELS)) {
            $channel = 'CATATAN';
        }

        $note = trim((string) ($this->request->getPost('note') ?? ''));
        if ($note === '') {
            return redirect()->back()->with('error', 'Catatan aktivitas follow-up wajib diisi.');
        }

        $now = date('Y-m-d H:i:s');
        $db->table('gtm_lead_logs')->insert([
            'lead_id'     => $id,
            'gtm_user_id' => GtmAccessGuard::userId(),
            'channel'     => $channel,
            'note'        => $note,
            'created_at'  => $now,
        ]);

        $newStage = trim((string) ($this->request->getPost('pipeline_stage') ?? ''));
        $leadUpd  = ['last_contacted_at' => $now, 'updated_at' => $now];
        if ($newStage !== '' && array_key_exists($newStage, GtmLeadService::PIPELINE_STAGES)) {
            $leadUpd['pipeline_stage'] = $newStage;
        }
        $db->table('gtm_leads')->where('id', $id)->update($leadUpd);

        return redirect()->to(site_url('gtm/leads/' . $id))
            ->with('success', 'Aktivitas follow-up (' . $channel . ') dicatat.');
    }

    public function delete(int $id)
    {
        if (! GtmAccessGuard::isLead()) {
            return redirect()->to(site_url('gtm/dashboard'))->with('error', 'Hanya GTM Lead yang dapat menghapus prospek dari CRM.');
        }

        $db = \Config\Database::connect();
        $db->table('gtm_leads')->where('id', $id)->delete();

        return redirect()->to(site_url('gtm/dashboard'))->with('success', 'Prospek dihapus dari pipeline sales.');
    }

    public function importCsv()
    {
        $file = $this->request->getFile('csv_file');
        if (! $file || ! $file->isValid()) {
            return redirect()->back()->with('error', 'Pilih file Excel (.xlsx) atau CSV (.csv) yang valid untuk diimpor.');
        }

        $parsed = GtmSpreadsheetReader::readAssoc($file->getTempName(), $file->getClientExtension(), 500);
        if ($parsed['error'] !== null) {
            return redirect()->back()->with('error', $parsed['error']);
        }

        $db       = \Config\Database::connect();
        $salesId  = GtmAccessGuard::userId();
        $now      = date('Y-m-d H:i:s');
        $inserted = 0;
        $skipped  = 0;

        foreach ($parsed['rows'] as $assoc) {
            $school = trim((string) ($assoc['nama_sekolah'] ?? $assoc['sekolah'] ?? ''));
            if ($school === '') {
                $skipped++;
                continue;
            }

            $npsn = trim((string) ($assoc['npsn'] ?? ''));
            if ($npsn !== '' && $db->table('gtm_leads')->where('npsn', $npsn)->countAllResults() > 0) {
                $skipped++;
                continue;
            }

            $kota     = trim((string) ($assoc['kota'] ?? $assoc['kabupaten'] ?? $assoc['kabupaten_kota'] ?? ''));
            $jenjang  = strtoupper(trim((string) ($assoc['jenjang'] ?? 'SMA'))) ?: 'SMA';
            $students = max(0, (int) preg_replace('/\D+/', '', (string) ($assoc['jumlah_siswa'] ?? $assoc['siswa'] ?? $assoc['peserta_didik'] ?? $assoc['jml_pd'] ?? '')));
            $jabatan  = trim((string) ($assoc['jabatan'] ?? $assoc['jabatan_asli'] ?? $assoc['peran'] ?? ''));
            $phone    = GtmLeadService::normalizePhone((string) ($assoc['telepon_wa'] ?? $assoc['telepon'] ?? $assoc['wa'] ?? $assoc['no_hp'] ?? ''));
            $email    = strtolower(trim((string) ($assoc['email'] ?? $assoc['surel'] ?? '')));
            if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                $email = '';
            }
            $pain     = trim((string) ($assoc['catatan_pain'] ?? $assoc['catatan'] ?? ''));
            $statusSk = trim((string) ($assoc['status_sekolah'] ?? 'Swasta')) ?: 'Swasta';

            $scored = GtmLeadService::scoreLead([
                'jenjang'        => $jenjang,
                'status_sekolah' => $statusSk,
                'jumlah_siswa'   => $students,
                'jabatan'        => $jabatan,
                'telepon_wa'     => $phone,
                'email'          => $email,
                'catatan_pain'   => $pain,
            ]);

            $db->table('gtm_leads')->insert([
                'npsn'                 => $npsn !== '' ? $npsn : null,
                'nama_sekolah'         => mb_substr($school, 0, 180),
                'jenjang'              => mb_substr($jenjang, 0, 20),
                'status_sekolah'       => $statusSk,
                'provinsi'             => trim((string) ($assoc['provinsi'] ?? '')) ?: null,
                'kota'                 => $kota !== '' ? $kota : null,
                'kecamatan'            => trim((string) ($assoc['kecamatan'] ?? '')) ?: null,
                'alamat'               => trim((string) ($assoc['alamat'] ?? '')) ?: null,
                'jumlah_siswa'         => $students > 0 ? $students : null,
                'nama_kontak'          => trim((string) ($assoc['nama_kontak'] ?? $assoc['kontak'] ?? '')) ?: null,
                'jabatan'              => $jabatan !== '' ? $jabatan : null,
                'persona'              => $scored['persona'],
                'telepon_wa'           => $phone !== '' ? $phone : null,
                'email'                => $email !== '' ? $email : null,
                'catatan_pain'         => $pain !== '' ? $pain : null,
                'skor'                 => $scored['skor'],
                'prioritas'            => $scored['prioritas'],
                'pipeline_stage'       => 'BELUM_DIHUBUNGI',
                'assigned_gtm_user_id' => $salesId,
                'created_at'           => $now,
                'updated_at'           => $now,
            ]);
            $inserted++;
        }

        return redirect()->to(site_url('gtm/dashboard'))
            ->with('success', "Import file selesai: {$inserted} prospek masuk ke CRM, {$skipped} baris dilewati.");
    }

    public function exportCsv()
    {
        if (! GtmAccessGuard::isLead()) {
            return redirect()->to(site_url('gtm/dashboard'))->with('error', 'Ekspor seluruh data CRM hanya diizinkan untuk GTM Lead.');
        }

        $db   = \Config\Database::connect();
        $rows = $db->table('gtm_leads')->orderBy('skor', 'DESC')->get()->getResultArray();

        $fp = fopen('php://temp', 'w+b');
        fputcsv($fp, [
            'npsn', 'nama_sekolah', 'jenjang', 'status_sekolah', 'provinsi', 'kota',
            'jumlah_siswa', 'nama_kontak', 'jabatan', 'persona', 'telepon_wa',
            'email', 'skor', 'prioritas', 'pipeline_stage', 'catatan_pain',
        ]);

        foreach ($rows as $r) {
            fputcsv($fp, [
                self::safeCsvCell((string) ($r['npsn'] ?? '')),
                self::safeCsvCell((string) $r['nama_sekolah']),
                self::safeCsvCell((string) ($r['jenjang'] ?? '')),
                self::safeCsvCell((string) ($r['status_sekolah'] ?? '')),
                self::safeCsvCell((string) ($r['provinsi'] ?? '')),
                self::safeCsvCell((string) ($r['kota'] ?? '')),
                $r['jumlah_siswa'] ?? '',
                self::safeCsvCell((string) ($r['nama_kontak'] ?? '')),
                self::safeCsvCell((string) ($r['jabatan'] ?? '')),
                self::safeCsvCell((string) ($r['persona'] ?? '')),
                self::safeCsvCell((string) ($r['telepon_wa'] ?? '')),
                self::safeCsvCell((string) ($r['email'] ?? '')),
                (int) ($r['skor'] ?? 0),
                self::safeCsvCell((string) ($r['prioritas'] ?? 'LOW')),
                self::safeCsvCell((string) ($r['pipeline_stage'] ?? 'BELUM_DIHUBUNGI')),
                self::safeCsvCell((string) ($r['catatan_pain'] ?? '')),
            ]);
        }

        rewind($fp);
        $csvContent = stream_get_contents($fp);
        fclose($fp);

        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=utf-8')
            ->setHeader('Content-Disposition', 'attachment; filename="gtm_leads_anjana_' . date('Ymd') . '.csv"')
            ->setBody((string) $csvContent);
    }

    private static function safeCsvCell(string $value): string
    {
        if ($value !== '' && preg_match('/^[\s\t\r]*[=+\-@]/', $value) === 1) {
            return "'" . $value;
        }

        return $value;
    }

    public function recalculateScores()
    {
        if (! GtmAccessGuard::isLead()) {
            return redirect()->to(site_url('gtm/dashboard'))->with('error', 'Hanya GTM Lead yang dapat menghitung ulang skor seluruh CRM.');
        }

        $db   = \Config\Database::connect();
        $rows = $db->table('gtm_leads')->get()->getResultArray();
        $now  = date('Y-m-d H:i:s');

        foreach ($rows as $r) {
            $scored = GtmLeadService::scoreLead($r);
            $db->table('gtm_leads')->where('id', (int) $r['id'])->update([
                'skor'       => $scored['skor'],
                'prioritas'  => $scored['prioritas'],
                'persona'    => $scored['persona'],
                'updated_at' => $now,
            ]);
        }

        return redirect()->to(site_url('gtm/dashboard'))
            ->with('success', 'Skor & prioritas seluruh ' . count($rows) . ' prospek CRM berhasil dihitung ulang.');
    }
}
