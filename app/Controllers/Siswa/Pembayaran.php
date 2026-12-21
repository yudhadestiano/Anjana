<?php

namespace App\Controllers\Siswa;

use App\Controllers\BaseController;
use App\Libraries\FinanceSppProofService;

class Pembayaran extends BaseController
{
    public function index()
    {
        $db       = \Config\Database::connect();
        $userId   = (int) session()->get('user_id');
        $schoolId = $this->currentSchoolId();

        $siswa = $db->table('siswa')->where('user_id', $userId)->where('school_id', $schoolId)->get()->getRowArray();

        $tagihan     = [];
        $transaksi   = [];
        $penerimaan  = [];
        $summary     = ['total_tagihan' => 0.0, 'total_terbayar' => 0.0];

        if ($siswa) {
            $siswaId = (int) $siswa['id'];

            $tagihan = $db->table('tagihan_siswa t')
                ->select('t.*, ta.nama as ta_nama, ta.semester as ta_semester')
                ->join('tahun_ajaran ta', 'ta.id = t.tahun_ajaran_id', 'inner')
                ->where('t.school_id', $schoolId)
                ->where('t.siswa_id', $siswaId)
                ->where('t.status_pembayaran !=', 'dibatalkan')
                ->orderBy("FIELD(t.status_pembayaran, 'belum_bayar', 'sebagian', 'lunas')", '', false)
                ->orderBy('t.id', 'DESC')
                ->get()
                ->getResultArray();

            foreach ($tagihan as $row) {
                $summary['total_tagihan']  += (float) $row['nominal_tagihan'];
                $summary['total_terbayar'] += (float) $row['total_terbayar'];
            }

            $transaksi = $db->table('pembayaran_transaksi p')
                ->select('p.*, t.keterangan, t.jenis')
                ->join('tagihan_siswa t', 't.id = p.tagihan_id', 'inner')
                ->where('p.school_id', $schoolId)
                ->where('p.siswa_id', $siswaId)
                ->orderBy('p.id', 'DESC')
                ->limit(30)
                ->get()
                ->getResultArray();

            if ($db->tableExists('pembayaran_penerimaan')) {
                $penerimaan = $db->table('pembayaran_penerimaan')
                    ->where('school_id', $schoolId)
                    ->where('siswa_id', $siswaId)
                    ->orderBy('id', 'DESC')
                    ->limit(20)
                    ->get()
                    ->getResultArray();
            }
        }

        return view('siswa/pembayaran/index', [
            'title'      => 'Tagihan & Pembayaran Saya',
            'activeMenu' => 'pembayaran',
            'siswa'      => $siswa,
            'tagihan'    => $tagihan,
            'transaksi'  => $transaksi,
            'penerimaan' => $penerimaan,
            'summary'    => $summary,
            'profil'     => profil_sekolah(),
            'qrisUrl'    => sekolah_qris_url(),
        ]);
    }

    public function uploadBukti()
    {
        $db       = \Config\Database::connect();
        $userId   = (int) session()->get('user_id');
        $schoolId = $this->currentSchoolId();

        $siswa = $db->table('siswa')->where('user_id', $userId)->where('school_id', $schoolId)->get()->getRowArray();
        if (! $siswa) {
            return redirect()->to(site_url('siswa/pembayaran'))->with('error', 'Data profil siswa tidak ditemukan.');
        }

        $res = FinanceSppProofService::submitTransferProof(
            $schoolId,
            (int) $siswa['id'],
            (int) ($this->request->getPost('tagihan_id') ?? 0),
            (float) ($this->request->getPost('nominal') ?? 0),
            (string) ($this->request->getPost('metode') ?? 'transfer'),
            trim((string) ($this->request->getPost('referensi_eksternal') ?? '')) ?: null,
            trim((string) ($this->request->getPost('catatan') ?? '')) ?: null,
            $this->request->getFile('bukti_bayar'),
            $userId,
            'siswa'
        );

        return redirect()->to(site_url('siswa/pembayaran'))
            ->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function cetakKuitansi(int $penerimaanId)
    {
        $db       = \Config\Database::connect();
        $userId   = (int) session()->get('user_id');
        $schoolId = $this->currentSchoolId();

        $siswa = $db->table('siswa')->where('user_id', $userId)->where('school_id', $schoolId)->get()->getRowArray();
        if (! $siswa) {
            return redirect()->to(site_url('siswa/pembayaran'))->with('error', 'Profil siswa tidak ditemukan.');
        }

        $payload = (new \App\Libraries\FinanceBillingService($db))->getReceiptPayload($schoolId, $penerimaanId);
        if (! $payload || (int) $payload['penerimaan']['siswa_id'] !== (int) $siswa['id'] || ($payload['penerimaan']['status_verifikasi'] ?? '') !== 'verified') {
            return redirect()->to(site_url('siswa/pembayaran'))->with('error', 'Kuitansi tidak ditemukan atau belum terverifikasi.');
        }

        return view('finance/pembayaran/kuitansi_cetak', [
            'title'   => 'Kuitansi ' . ($payload['penerimaan']['kode_kuitansi'] ?? ''),
            'profil'  => profil_sekolah(),
            'capUrl'  => sekolah_cap_url(),
            'receipt' => $payload,
            'backUrl' => site_url('siswa/pembayaran'),
        ]);
    }
}
