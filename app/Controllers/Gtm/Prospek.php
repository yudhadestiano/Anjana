<?php

namespace App\Controllers\Gtm;

use App\Controllers\BaseController;
use App\Libraries\GtmProspectService;

class Prospek extends BaseController
{
    public function index()
    {
        $db              = \Config\Database::connect();
        $q               = trim((string) ($this->request->getGet('q') ?? ''));
        $prioritasLevel  = strtoupper(trim((string) ($this->request->getGet('prioritas_level') ?? '')));
        $statusProspek   = strtolower(trim((string) ($this->request->getGet('status_prospek') ?? '')));

        $builder = $db->table('gtm_prospects p')
            ->select('p.*, u.nama as pic_sales_nama')
            ->join('gtm_users u', 'u.id = p.assigned_gtm_user_id', 'left');

        if ($q !== '') {
            $builder->groupStart()
                ->like('p.nama_sekolah', $q)
                ->orLike('p.kota_kecamatan', $q)
                ->orLike('p.nama_kontak', $q)
                ->orLike('p.jabatan_kontak', $q)
                ->orLike('p.no_wa', $q)
                ->orLike('p.email', $q)
                ->orLike('p.sudut_pesan', $q)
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

        $allCountsRows = $db->table('gtm_prospects')
            ->select('prioritas_level')
            ->get()
            ->getResultArray();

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

        $db  = \Config\Database::connect();
        $now = date('Y-m-d H:i:s');

        $payload                         = $res['data'];
        $payload['assigned_gtm_user_id'] = (int) session()->get('gtm_user_id') ?: null;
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

        return view('gtm/prospek/edit', [
            'title'      => 'Edit Prospek — ' . $prospect['nama_sekolah'],
            'activeMenu' => 'prospek',
            'prospect'   => $prospect,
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

        $res = GtmProspectService::validateAndPrepare((array) $this->request->getPost());
        if (! $res['ok']) {
            return redirect()->back()->withInput()->with('error', $res['error'] ?? 'Input pembaruan prospek tidak valid.');
        }

        $payload               = $res['data'];
        $payload['updated_at'] = date('Y-m-d H:i:s');

        $db->table('gtm_prospects')->where('id', $id)->update($payload);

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

        $status = strtolower(trim((string) ($this->request->getPost('status_prospek') ?? '')));
        if (! array_key_exists($status, GtmProspectService::PROSPECT_STATUSES)) {
            return redirect()->to(site_url('gtm/prospek'))->with('error', 'Status prospek tidak valid.');
        }

        $db->table('gtm_prospects')->where('id', $id)->update([
            'status_prospek' => $status,
            'updated_at'     => date('Y-m-d H:i:s'),
        ]);

        return redirect()->back()->with(
            'success',
            'Status prospek "' . $existing['nama_sekolah'] . '" diubah menjadi ' . GtmProspectService::PROSPECT_STATUSES[$status] . '.'
        );
    }

    public function delete(int $id)
    {
        $db       = \Config\Database::connect();
        $existing = $db->table('gtm_prospects')->where('id', $id)->get()->getRowArray();
        if (! $existing) {
            return redirect()->to(site_url('gtm/prospek'))->with('error', 'Data prospek tidak ditemukan.');
        }

        $db->table('gtm_prospects')->where('id', $id)->delete();

        return redirect()->to(site_url('gtm/prospek'))->with('success', 'Prospek "' . $existing['nama_sekolah'] . '" berhasil dihapus.');
    }
}
