<?php

namespace App\Controllers\Gtm;

use App\Controllers\BaseController;
use App\Libraries\GtmAccessGuard;
use App\Libraries\GtmLeadService;
use App\Libraries\GtmProspectService;

class Prospek extends BaseController
{
    public function index()
    {
        $db             = \Config\Database::connect();
        $q              = trim((string) ($this->request->getGet('q') ?? ''));
        $prioritasLevel = strtoupper(trim((string) ($this->request->getGet('prioritas_level') ?? '')));
        $statusProspek  = strtolower(trim((string) ($this->request->getGet('status_prospek') ?? '')));
        $isLead         = GtmAccessGuard::isLead();
        $userId         = GtmAccessGuard::userId();

        $builder = $db->table('gtm_prospects p')
            ->select('p.*, u.nama as pic_sales_nama')
            ->join('gtm_users u', 'u.id = p.assigned_gtm_user_id', 'left');

        if (! $isLead) {
            $builder->where('p.assigned_gtm_user_id', $userId);
        }

        if ($q !== '') {
            $builder->groupStart()
                ->like('p.nama_sekolah', $q)
                ->orLike('p.kota_kecamatan', $q)
                ->orLike('p.nama_kontak', $q)
                ->orLike('p.jabatan_kontak', $q)
                ->orLike('p.no_wa', $q)
                ->orLike('p.email', $q)
                ->orLike('p.sudut_pesan', $q)
                ->orLike('p.npsn', $q)
                ->groupEnd();
        }
        if (array_key_exists($prioritasLevel, GtmProspectService::PRIORITY_LEVELS)) {
            $builder->where('p.prioritas_level', $prioritasLevel);
        } else {
            $prioritasLevel = '';
        }
        if (array_key_exists($statusProspek, GtmProspectService::PROSPECT_STATUSES)) {
            $builder->where('p.status_prospek', $statusProspek);
        } else {
            $statusProspek = '';
        }

        $prospects = $builder
            ->orderBy('p.skor_total', 'DESC')
            ->orderBy('p.updated_at', 'DESC')
            ->get()
            ->getResultArray();

        $countsBuilder = $db->table('gtm_prospects')->select('prioritas_level');
        if (! $isLead) {
            $countsBuilder->where('assigned_gtm_user_id', $userId);
        }
        $allCountsRows = $countsBuilder->get()->getResultArray();

        $summary = [
            'total'       => count($allCountsRows),
            'PRIORITAS_1' => 0,
            'PRIORITAS_2' => 0,
            'PRIORITAS_3' => 0,
        ];
        foreach ($allCountsRows as $r) {
            $lvl = (string) ($r['prioritas_level'] ?? 'PRIORITAS_3');
            if (isset($summary[$lvl])) {
                $summary[$lvl]++;
            }
        }

        $draftsById = [];
        foreach ($prospects as $row) {
            $draftsById[(int) $row['id']] = GtmProspectService::buildOutreachDrafts($row);
        }

        return view('gtm/prospek/index', [
            'title'      => 'Antrean Prospek GTM Berbasis Skor Prioritas',
            'activeMenu' => 'prospek',
            'prospects'  => $prospects,
            'summary'    => $summary,
            'draftsById' => $draftsById,
            'isLead'     => $isLead,
            'filters'    => [
                'q'               => $q,
                'prioritas_level' => $prioritasLevel,
                'status_prospek'  => $statusProspek,
            ],
        ]);
    }

    public function store()
    {
        $res = GtmProspectService::validateAndPrepare((array) $this->request->getPost());
        if (! $res['ok']) {
            return redirect()->back()->withInput()->with('error', $res['error'] ?? 'Input prospek tidak valid.');
        }

        $db      = \Config\Database::connect();
        $payload = $res['data'];

        // Cek duplikasi di gtm_prospects & gtm_leads (berdasarkan NPSN atau nama+WA/email)
        if (! empty($payload['npsn'])) {
            if ($db->table('gtm_prospects')->where('npsn', $payload['npsn'])->countAllResults() > 0) {
                return redirect()->back()->withInput()->with('error', 'Prospek dengan NPSN "' . $payload['npsn'] . '" sudah tercatat di Antrean Prospek.');
            }
            $linkedLead = $db->table('gtm_leads')->select('id')->where('npsn', $payload['npsn'])->get()->getRowArray();
            if ($linkedLead) {
                $payload['gtm_lead_id'] = (int) $linkedLead['id'];
            }
        } else {
            $dupQ = $db->table('gtm_prospects')->where('nama_sekolah', $payload['nama_sekolah']);
            if (! empty($payload['no_wa'])) {
                $dupQ->where('no_wa', $payload['no_wa']);
            } elseif (! empty($payload['email'])) {
                $dupQ->where('email', $payload['email']);
            }
            if ($dupQ->countAllResults() > 0) {
                return redirect()->back()->withInput()->with('error', 'Prospek "' . $payload['nama_sekolah'] . '" sudah tercatat sebelumnya.');
            }
        }

        $now                             = date('Y-m-d H:i:s');
        $payload['assigned_gtm_user_id'] = GtmAccessGuard::userId() ?: null;
        $payload['school_id']            = GtmLeadService::resolveMatchingSchoolId($db, $payload['email'], $payload['no_wa'], $payload['nama_sekolah']);
        $payload['created_at']           = $now;
        $payload['updated_at']           = $now;

        $db->table('gtm_prospects')->insert($payload);

        $lvlLabel = GtmProspectService::PRIORITY_LEVELS[$payload['prioritas_level']]['label'] ?? $payload['prioritas_level'];

        return redirect()->to(site_url('gtm/prospek'))->with(
            'success',
            "Prospek \"{$payload['nama_sekolah']}\" disimpan dengan Skor Total {$payload['skor_total']}/100 ({$lvlLabel})."
        );
    }

    public function edit(int $id)
    {
        $db       = \Config\Database::connect();
        $prospect = $db->table('gtm_prospects')->where('id', $id)->get()->getRowArray();
        if (! $prospect) {
            return redirect()->to(site_url('gtm/prospek'))->with('error', 'Data prospek tidak ditemukan.');
        }

        if (! GtmAccessGuard::canAccessOwned((int) ($prospect['assigned_gtm_user_id'] ?? 0))) {
            return redirect()->to(site_url('gtm/prospek'))->with('error', 'Anda tidak memiliki akses ke prospek milik sales lain.');
        }

        return view('gtm/prospek/edit', [
            'title'      => 'Edit Prospek — ' . $prospect['nama_sekolah'],
            'activeMenu' => 'prospek',
            'prospect'   => $prospect,
            'isLead'     => GtmAccessGuard::isLead(),
            'salesUsers' => $db->table('gtm_users')->where('is_active', 1)->orderBy('nama', 'ASC')->get()->getResultArray(),
            'drafts'     => GtmProspectService::buildOutreachDrafts($prospect),
        ]);
    }

    public function update(int $id)
    {
        $db       = \Config\Database::connect();
        $existing = $db->table('gtm_prospects')->where('id', $id)->get()->getRowArray();
        if (! $existing) {
            return redirect()->to(site_url('gtm/prospek'))->with('error', 'Data prospek tidak ditemukan.');
        }

        if (! GtmAccessGuard::canAccessOwned((int) ($existing['assigned_gtm_user_id'] ?? 0))) {
            return redirect()->to(site_url('gtm/prospek'))->with('error', 'Anda tidak memiliki hak mengubah prospek milik sales lain.');
        }

        $res = GtmProspectService::validateAndPrepare((array) $this->request->getPost());
        if (! $res['ok']) {
            return redirect()->back()->withInput()->with('error', $res['error'] ?? 'Input pembaruan prospek tidak valid.');
        }

        $payload = $res['data'];
        if (GtmAccessGuard::isLead()) {
            $postedPic = (int) ($this->request->getPost('assigned_gtm_user_id') ?? 0);
            if ($postedPic > 0) {
                $targetUser = $db->table('gtm_users')->where('id', $postedPic)->where('is_active', 1)->get()->getRowArray();
                if (! $targetUser) {
                    return redirect()->back()->withInput()->with('error', 'PIC sales tujuan tidak valid atau tidak aktif.');
                }
                $payload['assigned_gtm_user_id'] = $postedPic;
            }
        }

        $payload['school_id'] = ! empty($existing['school_id'])
            ? (int) $existing['school_id']
            : GtmLeadService::resolveMatchingSchoolId($db, $payload['email'], $payload['no_wa'], $payload['nama_sekolah']);
        $payload['updated_at'] = date('Y-m-d H:i:s');

        $db->table('gtm_prospects')->where('id', $id)->update($payload);
        $this->syncLinkedLeadStage($db, $existing, $payload['status_prospek']);

        $lvlLabel = GtmProspectService::PRIORITY_LEVELS[$payload['prioritas_level']]['label'] ?? $payload['prioritas_level'];

        return redirect()->to(site_url('gtm/prospek/edit/' . $id))->with(
            'success',
            "Prospek diperbarui. Skor Total: {$payload['skor_total']}/100 ({$lvlLabel})."
        );
    }

    public function updateStatus(int $id)
    {
        $db       = \Config\Database::connect();
        $existing = $db->table('gtm_prospects')->where('id', $id)->get()->getRowArray();
        if (! $existing) {
            return redirect()->to(site_url('gtm/prospek'))->with('error', 'Data prospek tidak ditemukan.');
        }

        if (! GtmAccessGuard::canAccessOwned((int) ($existing['assigned_gtm_user_id'] ?? 0))) {
            return redirect()->to(site_url('gtm/prospek'))->with('error', 'Anda tidak memiliki hak mengubah status prospek milik sales lain.');
        }

        $status = strtolower(trim((string) ($this->request->getPost('status_prospek') ?? '')));
        if (! array_key_exists($status, GtmProspectService::PROSPECT_STATUSES)) {
            return redirect()->to(site_url('gtm/prospek'))->with('error', 'Status prospek tidak valid.');
        }

        $schoolId = ! empty($existing['school_id'])
            ? (int) $existing['school_id']
            : GtmLeadService::resolveMatchingSchoolId($db, $existing['email'] ?? null, $existing['no_wa'] ?? null, (string) ($existing['nama_sekolah'] ?? ''));

        $db->table('gtm_prospects')->where('id', $id)->update([
            'status_prospek' => $status,
            'school_id'      => $schoolId,
            'updated_at'     => date('Y-m-d H:i:s'),
        ]);
        $this->syncLinkedLeadStage($db, $existing, $status);

        return redirect()->back()->with(
            'success',
            'Status prospek "' . $existing['nama_sekolah'] . '" diubah menjadi ' . GtmProspectService::PROSPECT_STATUSES[$status] . '.'
        );
    }

    public function delete(int $id)
    {
        if (! GtmAccessGuard::isLead()) {
            return redirect()->to(site_url('gtm/prospek'))->with('error', 'Hanya GTM Lead yang dapat menghapus prospek.');
        }

        $db       = \Config\Database::connect();
        $existing = $db->table('gtm_prospects')->where('id', $id)->get()->getRowArray();
        if (! $existing) {
            return redirect()->to(site_url('gtm/prospek'))->with('error', 'Data prospek tidak ditemukan.');
        }

        $db->table('gtm_prospects')->where('id', $id)->delete();

        return redirect()->to(site_url('gtm/prospek'))->with('success', 'Prospek "' . $existing['nama_sekolah'] . '" berhasil dihapus.');
    }

    /**
     * Menjaga sinkronisasi tahap pipeline ketika `gtm_prospects` terhubung ke `gtm_leads`.
     *
     * @param array<string, mixed> $prospect
     */
    private function syncLinkedLeadStage(\CodeIgniter\Database\BaseConnection $db, array $prospect, string $prospectStatus): void
    {
        $stageMap = [
            'baru'         => 'BELUM_DIHUBUNGI',
            'dihubungi'    => 'DIHUBUNGI',
            'trial_aktif'  => 'TRIAL_AKTIF',
            'konversi_pro' => 'PRO_CLOSED',
            'tunda'        => 'TIDAK_TERTARIK',
        ];
        if (! isset($stageMap[$prospectStatus])) {
            return;
        }

        $leadId = ! empty($prospect['gtm_lead_id']) ? (int) $prospect['gtm_lead_id'] : 0;
        if ($leadId <= 0 && ! empty($prospect['npsn'])) {
            $row    = $db->table('gtm_leads')->select('id')->where('npsn', $prospect['npsn'])->get()->getRowArray();
            $leadId = (int) ($row['id'] ?? 0);
        }
        if ($leadId > 0) {
            $db->table('gtm_leads')->where('id', $leadId)->update([
                'pipeline_stage' => $stageMap[$prospectStatus],
                'updated_at'     => date('Y-m-d H:i:s'),
            ]);
        }
    }
}
