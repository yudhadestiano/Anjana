<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;

/**
 * Layanan terpusat siklus tagihan & pembayaran biaya pendidikan sekolah (multi-tenant).
 * Menangani generate tagihan per periode/multi-bulan, diskon/beasiswa,
 * pembayaran parsial & multi-bulan, status verifikasi (pending/verified/rejected/reversed),
 * status tagihan UNPAID/PARTIAL/PAID/OVERDUE/VOID, serta jejak audit imutabel.
 */
class FinanceBillingService
{
    public const BULAN_NAMES = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    public const JENIS_LABELS = [
        'uang_masuk'   => 'Uang Masuk / Pangkal',
        'spp'          => 'SPP Bulanan',
        'kegiatan'     => 'Biaya Kegiatan',
        'daftar_ulang' => 'Daftar Ulang',
        'lainnya'      => 'Biaya Lainnya',
    ];

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? \Config\Database::connect();
    }

    /**
     * Hitung state siklus tagihan (UNPAID / PARTIAL / PAID / OVERDUE / VOID) secara konsisten.
     *
     * @param array<string, mixed> $row
     * @return array{code:string,label:string,short_label:string,badge_class:string,sisa:float,is_overdue:bool,days_overdue:int}
     */
    public static function computeTagihanLifecycle(array $row, ?string $today = null): array
    {
        $today   = $today ?? date('Y-m-d');
        $dbStat  = (string) ($row['status_pembayaran'] ?? 'belum_bayar');
        $netto   = round((float) ($row['nominal_tagihan'] ?? 0), 2);
        $paid    = round((float) ($row['total_terbayar'] ?? 0), 2);
        $sisa    = max(0.0, round($netto - $paid, 2));
        $due     = trim((string) ($row['jatuh_tempo'] ?? ''));

        if ($dbStat === 'dibatalkan') {
            return [
                'code'         => 'VOID',
                'label'        => 'VOID • Dibatalkan',
                'short_label'  => 'Dibatalkan',
                'badge_class'  => 'badge-muted',
                'sisa'         => 0.0,
                'is_overdue'   => false,
                'days_overdue' => 0,
            ];
        }

        if ($sisa <= 0.009 || $dbStat === 'lunas') {
            return [
                'code'         => 'PAID',
                'label'        => 'PAID • Lunas',
                'short_label'  => 'Lunas',
                'badge_class'  => 'badge-success',
                'sisa'         => 0.0,
                'is_overdue'   => false,
                'days_overdue' => 0,
            ];
        }

        $isOverdue   = false;
        $daysOverdue = 0;
        if ($due !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $due) === 1 && $due < $today) {
            $isOverdue   = true;
            $daysOverdue = max(1, (int) floor((strtotime($today) - strtotime($due)) / 86400));
        }

        if ($isOverdue) {
            return [
                'code'         => 'OVERDUE',
                'label'        => 'OVERDUE • Telat ' . $daysOverdue . ' hr',
                'short_label'  => 'Jatuh Tempo',
                'badge_class'  => 'badge-danger',
                'sisa'         => $sisa,
                'is_overdue'   => true,
                'days_overdue' => $daysOverdue,
            ];
        }

        if ($paid > 0.0) {
            return [
                'code'         => 'PARTIAL',
                'label'        => 'PARTIAL • Sebagian',
                'short_label'  => 'Sebagian',
                'badge_class'  => 'badge-warning',
                'sisa'         => $sisa,
                'is_overdue'   => false,
                'days_overdue' => 0,
            ];
        }

        return [
            'code'         => 'UNPAID',
            'label'        => 'UNPAID • Belum Bayar',
            'short_label'  => 'Belum Bayar',
            'badge_class'  => 'badge-info',
            'sisa'         => $sisa,
            'is_overdue'   => false,
            'days_overdue' => 0,
        ];
    }

    /**
     * Generate tagihan per periode (mendukung rentang multi-bulan untuk SPP).
     *
     * @return array{ok:bool,message:string,created:int,skipped:int}
     */
    public function generateTagihanPeriode(
        int $schoolId,
        int $tarifId,
        string $targetType,
        int $kelasId,
        int $siswaId,
        int $bulanDari,
        int $bulanSampai,
        int $tahun,
        string $jatuhTempoManual,
        int $actorUserId
    ): array {
        $tarif = $this->db->table('tarif_pembayaran')
            ->where('id', $tarifId)
            ->where('school_id', $schoolId)
            ->where('is_aktif', 1)
            ->get()
            ->getRowArray();

        if (! $tarif) {
            return ['ok' => false, 'message' => 'Tarif pembayaran tidak ditemukan atau nonaktif.', 'created' => 0, 'skipped' => 0];
        }

        $taId  = (int) $tarif['tahun_ajaran_id'];
        $jenis = (string) $tarif['jenis'];

        $periodsToGenerate = [];
        if ($jenis === 'spp') {
            if ($bulanDari < 1 || $bulanDari > 12 || $bulanSampai < 1 || $bulanSampai > 12 || $tahun < 2020 || $tahun > 2100) {
                return ['ok' => false, 'message' => 'Rentang bulan (1-12) dan tahun SPP wajib valid.', 'created' => 0, 'skipped' => 0];
            }
            if ($bulanSampai < $bulanDari) {
                return ['ok' => false, 'message' => 'Bulan akhir tidak boleh lebih kecil dari bulan awal.', 'created' => 0, 'skipped' => 0];
            }
            for ($m = $bulanDari; $m <= $bulanSampai; $m++) {
                $dueDate = $jatuhTempoManual !== ''
                    ? $jatuhTempoManual
                    : sprintf('%04d-%02d-10', $tahun, $m);
                $periodsToGenerate[] = [
                    'bulan'       => $m,
                    'tahun'       => $tahun,
                    'keterangan'  => 'SPP ' . (self::BULAN_NAMES[$m] ?? $m) . ' ' . $tahun,
                    'jatuh_tempo' => $dueDate,
                ];
            }
        } else {
            $periodsToGenerate[] = [
                'bulan'       => null,
                'tahun'       => null,
                'keterangan'  => (string) $tarif['nama_tarif'],
                'jatuh_tempo' => $jatuhTempoManual !== '' ? $jatuhTempoManual : null,
            ];
        }

        $siswaBuilder = $this->db->table('siswa s')
            ->select('s.id')
            ->where('s.school_id', $schoolId)
            ->where('s.status', 'aktif');

        if ($targetType === 'per_kelas') {
            if ($kelasId <= 0) {
                return ['ok' => false, 'message' => 'Pilih kelas target yang valid terlebih dahulu.', 'created' => 0, 'skipped' => 0];
            }
            $siswaBuilder->join('penempatan_kelas pk', 'pk.siswa_id = s.id AND pk.school_id = s.school_id AND pk.tahun_ajaran_id = ' . $taId, 'inner')
                ->where('pk.kelas_id', $kelasId);
        } elseif ($targetType === 'satu_siswa') {
            if ($siswaId <= 0) {
                return ['ok' => false, 'message' => 'Pilih siswa target terlebih dahulu.', 'created' => 0, 'skipped' => 0];
            }
            $siswaBuilder->where('s.id', $siswaId);
        }

        $targets = $siswaBuilder->get()->getResultArray();
        if ($targets === []) {
            return ['ok' => false, 'message' => 'Tidak ada siswa aktif yang cocok dengan target yang dipilih.', 'created' => 0, 'skipped' => 0];
        }

        $now     = date('Y-m-d H:i:s');
        $created = 0;
        $skipped = 0;
        $nominal = round((float) $tarif['nominal'], 2);

        $this->db->transBegin();

        foreach ($targets as $t) {
            $sid = (int) $t['id'];
            foreach ($periodsToGenerate as $p) {
                $dup = $this->db->table('tagihan_siswa')
                    ->where('school_id', $schoolId)
                    ->where('siswa_id', $sid)
                    ->where('tahun_ajaran_id', $taId)
                    ->where('jenis', $jenis)
                    ->where('tarif_id', $tarifId)
                    ->where('status_pembayaran !=', 'dibatalkan');

                if ($jenis === 'spp') {
                    $dup->where('bulan', $p['bulan'])->where('tahun', $p['tahun']);
                }

                if ($dup->countAllResults() > 0) {
                    $skipped++;
                    continue;
                }

                // Hapus/hindari tabrakan unique index jika pernah ada baris dibatalkan di slot yang sama
                $voidCheck = $this->db->table('tagihan_siswa')
                    ->where('school_id', $schoolId)
                    ->where('siswa_id', $sid)
                    ->where('tahun_ajaran_id', $taId)
                    ->where('jenis', $jenis)
                    ->where('tarif_id', $tarifId)
                    ->where('status_pembayaran', 'dibatalkan');
                if ($jenis === 'spp') {
                    $voidCheck->where('bulan', $p['bulan'])->where('tahun', $p['tahun']);
                }
                $existingVoid = $voidCheck->get()->getRowArray();

                if ($existingVoid) {
                    $this->db->table('tagihan_siswa')
                        ->where('id', (int) $existingVoid['id'])
                        ->update([
                            'keterangan'        => $p['keterangan'],
                            'nominal_bruto'     => $nominal,
                            'total_potongan'    => 0.00,
                            'nominal_tagihan'   => $nominal,
                            'total_terbayar'    => 0.00,
                            'status_pembayaran' => 'belum_bayar',
                            'jatuh_tempo'       => $p['jatuh_tempo'],
                            'updated_at'        => $now,
                        ]);
                } else {
                    $this->db->table('tagihan_siswa')->insert([
                        'school_id'         => $schoolId,
                        'siswa_id'          => $sid,
                        'tahun_ajaran_id'   => $taId,
                        'tarif_id'          => $tarifId,
                        'jenis'             => $jenis,
                        'bulan'             => $p['bulan'],
                        'tahun'             => $p['tahun'],
                        'keterangan'        => $p['keterangan'],
                        'nominal_bruto'     => $nominal,
                        'total_potongan'    => 0.00,
                        'nominal_tagihan'   => $nominal,
                        'total_terbayar'    => 0.00,
                        'status_pembayaran' => 'belum_bayar',
                        'jatuh_tempo'       => $p['jatuh_tempo'],
                        'created_at'        => $now,
                        'updated_at'        => $now,
                    ]);
                }
                $created++;
            }
        }

        if ($created > 0) {
            $this->logAudit($schoolId, 'tagihan_batch', $tarifId, 'generate', 'Generate tagihan ' . $tarif['nama_tarif'], null, [
                'created' => $created,
                'skipped' => $skipped,
                'target'  => $targetType,
            ], $actorUserId);
        }

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();
            return ['ok' => false, 'message' => 'Gagal menyimpan tagihan ke database.', 'created' => 0, 'skipped' => 0];
        }

        $this->db->transCommit();
        return [
            'ok'      => true,
            'message' => "Berhasil membuat {$created} tagihan baru ({$skipped} dilewati karena sudah ada).",
            'created' => $created,
            'skipped' => $skipped,
        ];
    }

    /**
     * Terapkan potongan / beasiswa / keringanan pada satu tagihan dengan proteksi sisa belum dibayar.
     *
     * @return array{ok:bool,message:string}
     */
    public function applyDiscount(
        int $schoolId,
        int $tagihanId,
        string $jenisKeringanan,
        string $tipeNilai,
        float $nilaiInput,
        string $alasan,
        int $actorUserId
    ): array {
        $alasan = trim($alasan);
        if ($alasan === '') {
            return ['ok' => false, 'message' => 'Alasan pemberian diskon/beasiswa wajib diisi untuk jejak audit.'];
        }
        if ($nilaiInput <= 0) {
            return ['ok' => false, 'message' => 'Nilai potongan harus lebih besar dari 0.'];
        }
        if ($tipeNilai === 'persen' && $nilaiInput > 100) {
            return ['ok' => false, 'message' => 'Persentase diskon tidak boleh melebihi 100%.'];
        }

        $this->db->transBegin();

        $tagihan = $this->db->query(
            'SELECT * FROM tagihan_siswa WHERE id = ? AND school_id = ? FOR UPDATE',
            [$tagihanId, $schoolId]
        )->getRowArray();

        if (! $tagihan) {
            $this->db->transRollback();
            return ['ok' => false, 'message' => 'Tagihan tidak ditemukan.'];
        }

        if ((string) $tagihan['status_pembayaran'] === 'dibatalkan') {
            $this->db->transRollback();
            return ['ok' => false, 'message' => 'Tagihan yang sudah dibatalkan tidak dapat diberi potongan.'];
        }

        $bruto          = round((float) ($tagihan['nominal_bruto'] > 0 ? $tagihan['nominal_bruto'] : $tagihan['nominal_tagihan']), 2);
        $totalPotongan  = round((float) ($tagihan['total_potongan'] ?? 0), 2);
        $totalTerbayar  = round((float) ($tagihan['total_terbayar'] ?? 0), 2);
        $maksTambahan   = max(0.0, round($bruto - $totalPotongan - $totalTerbayar, 2));

        if ($maksTambahan <= 0) {
            $this->db->transRollback();
            return ['ok' => false, 'message' => 'Tagihan ini sudah lunas atau sisa tagihan Rp 0, sehingga tidak ada sisa yang dapat dipotong.'];
        }

        $nominalPotongan = $tipeNilai === 'persen'
            ? round($bruto * ($nilaiInput / 100), 0)
            : round($nilaiInput, 2);

        if ($nominalPotongan <= 0) {
            $this->db->transRollback();
            return ['ok' => false, 'message' => 'Hasil perhitungan nominal potongan harus lebih dari Rp 0.'];
        }

        if ($nominalPotongan > $maksTambahan) {
            $this->db->transRollback();
            return [
                'ok'      => false,
                'message' => 'Nominal potongan (Rp ' . number_format($nominalPotongan, 0, ',', '.') . ') melebihi sisa tagihan yang belum terbayar (maks. Rp ' . number_format($maksTambahan, 0, ',', '.') . ').',
            ];
        }

        $now = date('Y-m-d H:i:s');
        $this->db->table('tagihan_potongan')->insert([
            'school_id'           => $schoolId,
            'tagihan_id'          => $tagihanId,
            'siswa_id'            => (int) $tagihan['siswa_id'],
            'jenis_keringanan'    => $jenisKeringanan,
            'tipe_nilai'          => $tipeNilai,
            'nilai_input'         => round($nilaiInput, 2),
            'nominal_potongan'    => $nominalPotongan,
            'alasan'              => $alasan,
            'status'              => 'aktif',
            'dibuat_oleh_user_id' => $actorUserId,
            'created_at'          => $now,
            'updated_at'          => $now,
        ]);
        $potonganId = (int) $this->db->insertID();

        $after = $this->recalculateTagihanLocked($schoolId, $tagihanId);
        $this->logAudit($schoolId, 'tagihan_siswa', $tagihanId, 'apply_discount', $alasan, [
            'nominal_tagihan' => $tagihan['nominal_tagihan'],
            'total_potongan'  => $tagihan['total_potongan'],
        ], [
            'potongan_id'     => $potonganId,
            'nominal_tagihan' => $after['nominal_tagihan'],
            'total_potongan'  => $after['total_potongan'],
        ], $actorUserId);

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();
            return ['ok' => false, 'message' => 'Gagal menyimpan potongan tagihan.'];
        }

        $this->db->transCommit();
        return ['ok' => true, 'message' => 'Potongan sebesar Rp ' . number_format($nominalPotongan, 0, ',', '.') . ' berhasil diterapkan.'];
    }

    /**
     * Batalkan potongan/beasiswa aktif dan hitung ulang tagihan.
     *
     * @return array{ok:bool,message:string}
     */
    public function revokeDiscount(int $schoolId, int $potonganId, string $reason, int $actorUserId): array
    {
        $reason = trim($reason);
        if ($reason === '') {
            return ['ok' => false, 'message' => 'Alasan pembatalan potongan wajib diisi.'];
        }

        $this->db->transBegin();

        $pot = $this->db->query(
            'SELECT * FROM tagihan_potongan WHERE id = ? AND school_id = ? FOR UPDATE',
            [$potonganId, $schoolId]
        )->getRowArray();

        if (! $pot || $pot['status'] !== 'aktif') {
            $this->db->transRollback();
            return ['ok' => false, 'message' => 'Data potongan aktif tidak ditemukan.'];
        }

        $tagihan = $this->db->query(
            'SELECT * FROM tagihan_siswa WHERE id = ? AND school_id = ? FOR UPDATE',
            [(int) $pot['tagihan_id'], $schoolId]
        )->getRowArray();

        if (! $tagihan || $tagihan['status_pembayaran'] === 'dibatalkan') {
            $this->db->transRollback();
            return ['ok' => false, 'message' => 'Tagihan induk tidak ditemukan atau sudah dibatalkan.'];
        }

        $now = date('Y-m-d H:i:s');
        $this->db->table('tagihan_potongan')->where('id', $potonganId)->update([
            'status'                  => 'dibatalkan',
            'dibatalkan_oleh_user_id' => $actorUserId,
            'updated_at'              => $now,
        ]);

        $after = $this->recalculateTagihanLocked($schoolId, (int) $pot['tagihan_id']);
        $this->logAudit($schoolId, 'tagihan_potongan', $potonganId, 'revoke_discount', $reason, $pot, $after, $actorUserId);

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();
            return ['ok' => false, 'message' => 'Gagal membatalkan potongan.'];
        }

        $this->db->transCommit();
        return ['ok' => true, 'message' => 'Potongan berhasil dibatalkan dan tagihan dihitung ulang.'];
    }

    /**
     * Catat pembayaran tunggal, parsial, maupun multi-bulan (1 kuitansi -> N tagihan).
     *
     * @param list<int> $tagihanIds
     * @return array{ok:bool,message:string,penerimaan_id?:int,kode_kuitansi?:string}
     */
    public function recordPayment(
        int $schoolId,
        int $siswaId,
        array $tagihanIds,
        float $jumlahBayar,
        string $metode,
        string $tanggalBayar,
        string $verifikasiMode,
        ?string $referensiEksternal,
        ?string $catatan,
        ?string $idempotencyKey,
        bool $simpanKelebihanDeposit,
        int $actorUserId
    ): array {
        $jumlahBayar = round($jumlahBayar, 2);
        if ($jumlahBayar <= 0) {
            return ['ok' => false, 'message' => 'Jumlah pembayaran harus lebih besar dari Rp 0.'];
        }

        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $tagihanIds), static fn ($v) => $v > 0)));
        if ($cleanIds === []) {
            return ['ok' => false, 'message' => 'Pilih minimal satu tagihan yang akan dibayar.'];
        }

        if (! in_array($metode, ['tunai', 'transfer', 'qris', 'virtual_account'], true)) {
            return ['ok' => false, 'message' => 'Metode pembayaran tidak valid.'];
        }

        $statusVerif = ($metode === 'tunai' || $verifikasiMode === 'verified')
            ? 'verified'
            : 'pending_verification';

        $idemp = $idempotencyKey !== null && trim($idempotencyKey) !== '' ? substr(trim($idempotencyKey), 0, 80) : null;
        $ref   = $referensiEksternal !== null && trim($referensiEksternal) !== '' ? substr(trim($referensiEksternal), 0, 100) : null;
        $note  = $catatan !== null && trim($catatan) !== '' ? substr(trim($catatan), 0, 255) : null;

        $this->db->transBegin();

        // 1. Guard idempotency agar double-click tidak mencatat dua kali
        if ($idemp !== null) {
            $dupIdemp = $this->db->query(
                'SELECT id, kode_kuitansi FROM pembayaran_penerimaan WHERE school_id = ? AND idempotency_key = ? FOR UPDATE',
                [$schoolId, $idemp]
            )->getRowArray();
            if ($dupIdemp) {
                $this->db->transRollback();
                return ['ok' => false, 'message' => 'Permintaan pembayaran duplikat terdeteksi (kuitansi ' . $dupIdemp['kode_kuitansi'] . '). Tidak dicatat ulang.'];
            }
        }

        // 2. Lock seluruh baris tagihan secara terurut (ID ASC) untuk menghindari deadlock
        $lockIds = $cleanIds;
        sort($lockIds, SORT_NUMERIC);
        $placeholders = implode(',', array_fill(0, count($lockIds), '?'));
        $params       = array_merge($lockIds, [$schoolId, $siswaId]);
        $lockedRows   = $this->db->query(
            "SELECT * FROM tagihan_siswa WHERE id IN ({$placeholders}) AND school_id = ? AND siswa_id = ? ORDER BY id ASC FOR UPDATE",
            $params
        )->getResultArray();

        if (count($lockedRows) !== count($lockIds)) {
            $this->db->transRollback();
            return ['ok' => false, 'message' => 'Sebagian tagihan tidak ditemukan atau tidak dimiliki siswa tersebut.'];
        }

        $byId = [];
        foreach ($lockedRows as $lr) {
            if ((string) $lr['status_pembayaran'] === 'dibatalkan') {
                $this->db->transRollback();
                return ['ok' => false, 'message' => 'Tagihan "' . $lr['keterangan'] . '" sudah dibatalkan dan tidak bisa dibayar.'];
            }
            $byId[(int) $lr['id']] = $lr;
        }

        // 3. Alokasikan nominal sesuai urutan tagihan yang dipilih (FIFO / pilihan kasir)
        $remainingCash   = $jumlahBayar;
        $allocations     = [];
        $totalSisaTagihan = 0.0;

        foreach ($cleanIds as $tid) {
            $row  = $byId[$tid];
            $sisa = max(0.0, round((float) $row['nominal_tagihan'] - (float) $row['total_terbayar'], 2));
            $totalSisaTagihan = round($totalSisaTagihan + $sisa, 2);

            if ($sisa <= 0 || $remainingCash <= 0) {
                continue;
            }

            $alloc = round(min($sisa, $remainingCash), 2);
            if ($alloc > 0) {
                $allocations[] = [
                    'tagihan_id'      => $tid,
                    'nominal_alokasi' => $alloc,
                    'keterangan'      => (string) $row['keterangan'],
                ];
                $remainingCash = round($remainingCash - $alloc, 2);
            }
        }

        if ($allocations === []) {
            $this->db->transRollback();
            return ['ok' => false, 'message' => 'Seluruh tagihan yang dipilih sudah berstatus lunas.'];
        }

        // 4. Penanganan edge case kelebihan bayar (overpayment)
        $nominalKeDeposit = 0.0;
        if ($remainingCash > 0) {
            if (! $simpanKelebihanDeposit) {
                $this->db->transRollback();
                return [
                    'ok'      => false,
                    'message' => 'Jumlah bayar (Rp ' . number_format($jumlahBayar, 0, ',', '.') . ') melebihi sisa tagihan terpilih (Rp ' . number_format($totalSisaTagihan, 0, ',', '.') . '). Kurangi nominal atau centang opsi simpan kelebihan ke deposit siswa.',
                ];
            }
            $nominalKeDeposit = $remainingCash;
        }

        $totalDialokasikan = round($jumlahBayar - $nominalKeDeposit, 2);
        $now               = date('Y-m-d H:i:s');
        $kodeKuitansi      = 'KWT-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));

        // 5. Simpan header penerimaan
        $this->db->table('pembayaran_penerimaan')->insert([
            'school_id'                 => $schoolId,
            'siswa_id'                  => $siswaId,
            'kode_kuitansi'             => $kodeKuitansi,
            'idempotency_key'           => $idemp,
            'tanggal_bayar'             => $tanggalBayar,
            'metode_bayar'              => $metode,
            'referensi_eksternal'       => $ref,
            'total_diterima'            => $jumlahBayar,
            'total_dialokasikan'        => $totalDialokasikan,
            'nominal_ke_deposit'        => $nominalKeDeposit,
            'status_verifikasi'         => $statusVerif,
            'catatan'                   => $note,
            'dibuat_oleh_user_id'       => $actorUserId,
            'diverifikasi_oleh_user_id' => $statusVerif === 'verified' ? $actorUserId : null,
            'verified_at'               => $statusVerif === 'verified' ? $now : null,
            'created_at'                => $now,
            'updated_at'                => $now,
        ]);
        $penerimaanId = (int) $this->db->insertID();

        // 6. Simpan rincian alokasi & sinkronisasi ke pembayaran_transaksi (kompatibilitas modul Dashboard/Siswa)
        $urutan = 1;
        foreach ($allocations as $al) {
            $this->db->table('pembayaran_alokasi')->insert([
                'school_id'       => $schoolId,
                'penerimaan_id'   => $penerimaanId,
                'tagihan_id'      => $al['tagihan_id'],
                'siswa_id'        => $siswaId,
                'nominal_alokasi' => $al['nominal_alokasi'],
                'urutan'          => $urutan++,
                'status'          => 'aktif',
                'created_at'      => $now,
            ]);

            $kodeTrx = 'TRX-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
            $this->db->table('pembayaran_transaksi')->insert([
                'school_id'           => $schoolId,
                'penerimaan_id'       => $penerimaanId,
                'kode_transaksi'      => $kodeTrx,
                'tagihan_id'          => $al['tagihan_id'],
                'siswa_id'            => $siswaId,
                'tanggal_bayar'       => $tanggalBayar,
                'jumlah_bayar'        => $al['nominal_alokasi'],
                'metode_bayar'        => $metode,
                'catatan'             => $note,
                'dibuat_oleh_user_id' => $actorUserId,
                'status'              => $statusVerif === 'verified' ? 'valid' : 'pending',
                'created_at'          => $now,
            ]);
        }

        // 7. Hanya jika sudah verified: perbarui total_terbayar & saldo deposit siswa
        if ($statusVerif === 'verified') {
            foreach ($allocations as $al) {
                $this->recalculateTagihanLocked($schoolId, $al['tagihan_id']);
            }
            if ($nominalKeDeposit > 0) {
                $this->adjustStudentDeposit($schoolId, $siswaId, $nominalKeDeposit);
            }
        }

        $this->logAudit($schoolId, 'pembayaran_penerimaan', $penerimaanId, 'record_payment', $note, null, [
            'kode_kuitansi'     => $kodeKuitansi,
            'status_verifikasi' => $statusVerif,
            'total_diterima'    => $jumlahBayar,
            'alokasi'           => $allocations,
            'deposit'           => $nominalKeDeposit,
        ], $actorUserId);

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();
            return ['ok' => false, 'message' => 'Gagal mencatat transaksi pembayaran ke database.'];
        }

        $this->db->transCommit();
        $msg = $statusVerif === 'verified'
            ? "Pembayaran {$kodeKuitansi} sebesar Rp " . number_format($jumlahBayar, 0, ',', '.') . ' berhasil dicatat & terkonfirmasi.'
            : "Pembayaran {$kodeKuitansi} sebesar Rp " . number_format($jumlahBayar, 0, ',', '.') . ' dicatat sebagai Menunggu Verifikasi Mutasi.';

        return [
            'ok'            => true,
            'message'       => $msg,
            'penerimaan_id' => $penerimaanId,
            'kode_kuitansi' => $kodeKuitansi,
        ];
    }

    /**
     * Verifikasi penerimaan yang berstatus pending_verification (transfer/QRIS/VA).
     *
     * @return array{ok:bool,message:string}
     */
    public function verifyPayment(int $schoolId, int $penerimaanId, int $actorUserId, ?string $referensiEksternal = null): array
    {
        $this->db->transBegin();

        $penerimaan = $this->db->query(
            'SELECT * FROM pembayaran_penerimaan WHERE id = ? AND school_id = ? FOR UPDATE',
            [$penerimaanId, $schoolId]
        )->getRowArray();

        if (! $penerimaan) {
            $this->db->transRollback();
            return ['ok' => false, 'message' => 'Data penerimaan pembayaran tidak ditemukan.'];
        }

        if ($penerimaan['status_verifikasi'] !== 'pending_verification') {
            $this->db->transRollback();
            return ['ok' => false, 'message' => 'Transaksi ini tidak berada dalam status menunggu verifikasi.'];
        }

        $allocs = $this->db->table('pembayaran_alokasi')
            ->where('school_id', $schoolId)
            ->where('penerimaan_id', $penerimaanId)
            ->where('status', 'aktif')
            ->orderBy('tagihan_id', 'ASC')
            ->get()
            ->getResultArray();

        // Proteksi race condition: pastikan tagihan belum lunas oleh pembayaran lain selama status masih pending
        foreach ($allocs as $al) {
            $tagihan = $this->db->query(
                'SELECT * FROM tagihan_siswa WHERE id = ? AND school_id = ? FOR UPDATE',
                [(int) $al['tagihan_id'], $schoolId]
            )->getRowArray();

            if (! $tagihan || $tagihan['status_pembayaran'] === 'dibatalkan') {
                $this->db->transRollback();
                return ['ok' => false, 'message' => 'Salah satu tagihan target telah dibatalkan. Tolak verifikasi ini.'];
            }

            $sisa = max(0.0, round((float) $tagihan['nominal_tagihan'] - (float) $tagihan['total_terbayar'], 2));
            if ((float) $al['nominal_alokasi'] > $sisa + 0.01) {
                $this->db->transRollback();
                return [
                    'ok'      => false,
                    'message' => 'Tagihan "' . $tagihan['keterangan'] . '" sudah terbayar oleh transaksi lain (sisa kini Rp ' . number_format($sisa, 0, ',', '.') . '). Tolak pengajuan ini dan input ulang sesuai sisa terbaru.',
                ];
            }
        }

        $now = date('Y-m-d H:i:s');
        $upd = [
            'status_verifikasi'         => 'verified',
            'diverifikasi_oleh_user_id' => $actorUserId,
            'verified_at'               => $now,
            'updated_at'                => $now,
        ];
        if ($referensiEksternal !== null && trim($referensiEksternal) !== '') {
            $upd['referensi_eksternal'] = substr(trim($referensiEksternal), 0, 100);
        }

        $this->db->table('pembayaran_penerimaan')->where('id', $penerimaanId)->update($upd);
        $this->db->table('pembayaran_transaksi')
            ->where('school_id', $schoolId)
            ->where('penerimaan_id', $penerimaanId)
            ->update(['status' => 'valid']);

        foreach ($allocs as $al) {
            $this->recalculateTagihanLocked($schoolId, (int) $al['tagihan_id']);
        }

        $dep = round((float) ($penerimaan['nominal_ke_deposit'] ?? 0), 2);
        if ($dep > 0) {
            $this->adjustStudentDeposit($schoolId, (int) $penerimaan['siswa_id'], $dep);
        }

        $this->logAudit($schoolId, 'pembayaran_penerimaan', $penerimaanId, 'verify_payment', 'Verifikasi mutasi pembayaran', [
            'status_verifikasi' => 'pending_verification',
        ], [
            'status_verifikasi'   => 'verified',
            'referensi_eksternal' => $upd['referensi_eksternal'] ?? $penerimaan['referensi_eksternal'],
        ], $actorUserId);

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();
            return ['ok' => false, 'message' => 'Gagal memverifikasi pembayaran.'];
        }

        $this->db->transCommit();
        return ['ok' => true, 'message' => 'Kuitansi ' . $penerimaan['kode_kuitansi'] . ' berhasil diverifikasi dan tagihan diperbarui.'];
    }

    /**
     * Koreksi / batalkan / tolak transaksi pembayaran tanpa menghapus riwayat mentah (audit trail).
     *
     * @return array{ok:bool,message:string}
     */
    public function reverseOrRejectPayment(int $schoolId, int $penerimaanId, string $reason, int $actorUserId): array
    {
        $reason = trim($reason);
        if ($reason === '') {
            $reason = 'Dibatalkan oleh petugas Finance';
        }

        $this->db->transBegin();

        $penerimaan = $this->db->query(
            'SELECT * FROM pembayaran_penerimaan WHERE id = ? AND school_id = ? FOR UPDATE',
            [$penerimaanId, $schoolId]
        )->getRowArray();

        if (! $penerimaan) {
            $this->db->transRollback();
            return ['ok' => false, 'message' => 'Transaksi pembayaran tidak ditemukan.'];
        }

        $oldStatus = (string) $penerimaan['status_verifikasi'];
        if (in_array($oldStatus, ['reversed', 'rejected'], true)) {
            $this->db->transRollback();
            return ['ok' => false, 'message' => 'Transaksi ini sudah dibatalkan/ditolak sebelumnya.'];
        }

        $dep = round((float) ($penerimaan['nominal_ke_deposit'] ?? 0), 2);
        if ($oldStatus === 'verified' && $dep > 0) {
            $depRow = $this->db->query(
                'SELECT saldo FROM siswa_saldo_kredit WHERE school_id = ? AND siswa_id = ? FOR UPDATE',
                [$schoolId, (int) $penerimaan['siswa_id']]
            )->getRowArray();
            $saldoSaatIni = round((float) ($depRow['saldo'] ?? 0), 2);
            if ($saldoSaatIni < $dep) {
                $this->db->transRollback();
                return ['ok' => false, 'message' => 'Tidak dapat membatalkan transaksi karena saldo deposit kelebihan bayar sudah terpakai sebagian.'];
            }
            $this->adjustStudentDeposit($schoolId, (int) $penerimaan['siswa_id'], -$dep);
        }

        $newStatus = $oldStatus === 'pending_verification' ? 'rejected' : 'reversed';
        $now       = date('Y-m-d H:i:s');

        $this->db->table('pembayaran_penerimaan')->where('id', $penerimaanId)->update([
            'status_verifikasi'   => $newStatus,
            'alasan_batal'        => substr($reason, 0, 255),
            'reversed_by_user_id' => $actorUserId,
            'reversed_at'         => $now,
            'updated_at'          => $now,
        ]);

        $this->db->table('pembayaran_alokasi')
            ->where('school_id', $schoolId)
            ->where('penerimaan_id', $penerimaanId)
            ->update(['status' => 'reversed']);

        $this->db->table('pembayaran_transaksi')
            ->where('school_id', $schoolId)
            ->where('penerimaan_id', $penerimaanId)
            ->update(['status' => 'batal']);

        $allocs = $this->db->table('pembayaran_alokasi')
            ->where('school_id', $schoolId)
            ->where('penerimaan_id', $penerimaanId)
            ->orderBy('tagihan_id', 'ASC')
            ->get()
            ->getResultArray();

        foreach ($allocs as $al) {
            $this->recalculateTagihanLocked($schoolId, (int) $al['tagihan_id']);
        }

        $this->logAudit($schoolId, 'pembayaran_penerimaan', $penerimaanId, $newStatus === 'rejected' ? 'reject_payment' : 'reverse_payment', $reason, [
            'status_verifikasi' => $oldStatus,
        ], [
            'status_verifikasi' => $newStatus,
            'alasan_batal'      => $reason,
        ], $actorUserId);

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();
            return ['ok' => false, 'message' => 'Gagal membatalkan transaksi pembayaran.'];
        }

        $this->db->transCommit();
        return [
            'ok'      => true,
            'message' => 'Kuitansi ' . $penerimaan['kode_kuitansi'] . ' berhasil ' . ($newStatus === 'rejected' ? 'ditolak' : 'dibatalkan (reversal)') . ' dan status tagihan dihitung ulang.',
        ];
    }

    /**
     * Batalkan tagihan yang belum terbayar & tidak memiliki transaksi pending.
     *
     * @return array{ok:bool,message:string}
     */
    public function cancelTagihan(int $schoolId, int $tagihanId, string $reason, int $actorUserId): array
    {
        $reason = trim($reason);
        if ($reason === '') {
            return ['ok' => false, 'message' => 'Alasan pembatalan tagihan wajib diisi.'];
        }

        $this->db->transBegin();

        $tagihan = $this->db->query(
            'SELECT * FROM tagihan_siswa WHERE id = ? AND school_id = ? FOR UPDATE',
            [$tagihanId, $schoolId]
        )->getRowArray();

        if (! $tagihan) {
            $this->db->transRollback();
            return ['ok' => false, 'message' => 'Tagihan tidak ditemukan.'];
        }
        if ((string) $tagihan['status_pembayaran'] === 'dibatalkan') {
            $this->db->transRollback();
            return ['ok' => false, 'message' => 'Tagihan sudah berstatus dibatalkan.'];
        }
        if ((float) $tagihan['total_terbayar'] > 0) {
            $this->db->transRollback();
            return ['ok' => false, 'message' => 'Tagihan yang sudah memiliki pembayaran valid tidak boleh dibatalkan langsung. Lakukan reversal pembayaran terlebih dahulu.'];
        }

        $pendingCount = $this->db->table('pembayaran_alokasi pa')
            ->join('pembayaran_penerimaan pp', 'pp.id = pa.penerimaan_id', 'inner')
            ->where('pa.school_id', $schoolId)
            ->where('pa.tagihan_id', $tagihanId)
            ->where('pa.status', 'aktif')
            ->where('pp.status_verifikasi', 'pending_verification')
            ->countAllResults();

        if ($pendingCount > 0) {
            $this->db->transRollback();
            return ['ok' => false, 'message' => 'Tagihan masih memiliki pembayaran berstatus Menunggu Verifikasi. Tolak transaksi tersebut terlebih dahulu.'];
        }

        $this->db->table('tagihan_siswa')->where('id', $tagihanId)->update([
            'status_pembayaran' => 'dibatalkan',
            'updated_at'        => date('Y-m-d H:i:s'),
        ]);

        $this->logAudit($schoolId, 'tagihan_siswa', $tagihanId, 'void_tagihan', $reason, $tagihan, ['status_pembayaran' => 'dibatalkan'], $actorUserId);

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();
            return ['ok' => false, 'message' => 'Gagal membatalkan tagihan.'];
        }

        $this->db->transCommit();
        return ['ok' => true, 'message' => 'Tagihan berhasil dibatalkan (VOID).'];
    }

    /**
     * Hitung ulang total_potongan, nominal_tagihan (netto), total_terbayar (verified), dan status_pembayaran.
     * Harus dipanggil di dalam DB transaction setelah row tagihan dikunci FOR UPDATE.
     *
     * @return array<string, mixed>
     */
    public function recalculateTagihanLocked(int $schoolId, int $tagihanId): array
    {
        $tagihan = $this->db->table('tagihan_siswa')
            ->where('id', $tagihanId)
            ->where('school_id', $schoolId)
            ->get()
            ->getRowArray();

        if (! $tagihan) {
            return [];
        }

        $bruto = round((float) ($tagihan['nominal_bruto'] > 0 ? $tagihan['nominal_bruto'] : $tagihan['nominal_tagihan']), 2);

        $potRow = $this->db->table('tagihan_potongan')
            ->selectSum('nominal_potongan', 'total')
            ->where('school_id', $schoolId)
            ->where('tagihan_id', $tagihanId)
            ->where('status', 'aktif')
            ->get()
            ->getRowArray();
        $totalPotongan = round((float) ($potRow['total'] ?? 0), 2);
        $nominalNetto  = max(0.0, round($bruto - $totalPotongan, 2));

        $payRow = $this->db->table('pembayaran_alokasi pa')
            ->selectSum('pa.nominal_alokasi', 'total')
            ->join('pembayaran_penerimaan pp', 'pp.id = pa.penerimaan_id', 'inner')
            ->where('pa.school_id', $schoolId)
            ->where('pa.tagihan_id', $tagihanId)
            ->where('pa.status', 'aktif')
            ->where('pp.status_verifikasi', 'verified')
            ->get()
            ->getRowArray();
        $totalTerbayar = round((float) ($payRow['total'] ?? 0), 2);

        $statusBaru = (string) $tagihan['status_pembayaran'] === 'dibatalkan'
            ? 'dibatalkan'
            : ($totalTerbayar <= 0 && $nominalNetto > 0
                ? 'belum_bayar'
                : ($totalTerbayar >= $nominalNetto ? 'lunas' : 'sebagian'));

        $payload = [
            'nominal_bruto'     => $bruto,
            'total_potongan'    => $totalPotongan,
            'nominal_tagihan'   => $nominalNetto,
            'total_terbayar'    => $totalTerbayar,
            'status_pembayaran' => $statusBaru,
            'updated_at'        => date('Y-m-d H:i:s'),
        ];

        $this->db->table('tagihan_siswa')->where('id', $tagihanId)->where('school_id', $schoolId)->update($payload);

        return array_merge($tagihan, $payload);
    }

    private function adjustStudentDeposit(int $schoolId, int $siswaId, float $delta): void
    {
        $row = $this->db->query(
            'SELECT id, saldo FROM siswa_saldo_kredit WHERE school_id = ? AND siswa_id = ? FOR UPDATE',
            [$schoolId, $siswaId]
        )->getRowArray();

        $now = date('Y-m-d H:i:s');
        if ($row) {
            $newSaldo = max(0.0, round((float) $row['saldo'] + $delta, 2));
            $this->db->table('siswa_saldo_kredit')->where('id', (int) $row['id'])->update([
                'saldo'      => $newSaldo,
                'updated_at' => $now,
            ]);
        } else {
            $this->db->table('siswa_saldo_kredit')->insert([
                'school_id'  => $schoolId,
                'siswa_id'   => $siswaId,
                'saldo'      => max(0.0, round($delta, 2)),
                'updated_at' => $now,
            ]);
        }
    }

    private function logAudit(
        int $schoolId,
        string $entityType,
        int $entityId,
        string $action,
        ?string $reason,
        ?array $before,
        ?array $after,
        ?int $actorUserId
    ): void {
        $this->db->table('finance_audit_logs')->insert([
            'school_id'     => $schoolId,
            'entity_type'   => $entityType,
            'entity_id'     => $entityId,
            'action'        => $action,
            'reason'        => $reason !== null ? substr($reason, 0, 255) : null,
            'before_json'   => $before !== null ? json_encode($before, JSON_UNESCAPED_UNICODE) : null,
            'after_json'    => $after !== null ? json_encode($after, JSON_UNESCAPED_UNICODE) : null,
            'actor_user_id' => $actorUserId,
            'created_at'    => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Data lengkap Kuitansi Pembayaran Resmi (anti-IDOR per school_id).
     *
     * @return array<string, mixed>|null
     */
    public function getReceiptPayload(int $schoolId, int $penerimaanId): ?array
    {
        if ($penerimaanId <= 0 || ! $this->db->tableExists('pembayaran_penerimaan')) {
            return null;
        }

        $penerimaan = $this->db->table('pembayaran_penerimaan pp')
            ->select('pp.*, s.nis, s.nisn, s.nama as nama_siswa, s.nama_ortu, s.no_hp_ortu, u1.username as operator_username, u2.username as verifier_username')
            ->join('siswa s', 's.id = pp.siswa_id AND s.school_id = pp.school_id', 'inner')
            ->join('users u1', 'u1.id = pp.dibuat_oleh_user_id', 'left')
            ->join('users u2', 'u2.id = pp.diverifikasi_oleh_user_id', 'left')
            ->where('pp.id', $penerimaanId)
            ->where('pp.school_id', $schoolId)
            ->get()
            ->getRowArray();

        if (! $penerimaan) {
            return null;
        }

        $kelas = $this->db->table('penempatan_kelas pk')
            ->select('k.nama_kelas')
            ->join('kelas k', 'k.id = pk.kelas_id AND k.school_id = pk.school_id', 'inner')
            ->join('tahun_ajaran ta', 'ta.id = pk.tahun_ajaran_id AND ta.school_id = pk.school_id', 'inner')
            ->where('pk.school_id', $schoolId)
            ->where('pk.siswa_id', (int) $penerimaan['siswa_id'])
            ->orderBy('ta.is_aktif', 'DESC')
            ->orderBy('ta.id', 'DESC')
            ->limit(1)
            ->get()
            ->getRowArray();

        $allocs = $this->db->table('pembayaran_alokasi pa')
            ->select('pa.*, t.keterangan, t.jenis, t.nominal_tagihan, t.total_terbayar')
            ->join('tagihan_siswa t', 't.id = pa.tagihan_id AND t.school_id = pa.school_id', 'inner')
            ->where('pa.school_id', $schoolId)
            ->where('pa.penerimaan_id', $penerimaanId)
            ->where('pa.status', 'aktif')
            ->orderBy('pa.urutan', 'ASC')
            ->get()
            ->getResultArray();

        return [
            'penerimaan' => $penerimaan,
            'nama_kelas' => $kelas['nama_kelas'] ?? '-',
            'allocations'=> $allocs,
            'terbilang'  => self::terbilang((float) ($penerimaan['total_diterima'] ?? 0)),
        ];
    }

    /**
     * Daftar ringkasan tunggakan per siswa aktif untuk halaman penagihan & 1-klik WA.
     *
     * @return list<array<string, mixed>>
     */
    public function getArrearsByStudent(int $schoolId, int $kelasId = 0, bool $onlyOverdue = false): array
    {
        if (! $this->db->tableExists('tagihan_siswa')) {
            return [];
        }

        $today   = date('Y-m-d');
        $builder = $this->db->table('tagihan_siswa t')
            ->select(
                't.siswa_id, s.nis, s.nama as nama_siswa, s.nama_ortu, s.no_hp_ortu, '
                . 'MAX(k.nama_kelas) as nama_kelas, '
                . 'COUNT(t.id) as jml_tagihan, '
                . 'SUM(GREATEST(0, t.nominal_tagihan - t.total_terbayar)) as total_sisa, '
                . "SUM(CASE WHEN t.jatuh_tempo IS NOT NULL AND t.jatuh_tempo < " . $this->db->escape($today) . " THEN 1 ELSE 0 END) as jml_overdue, "
                . 'MIN(t.jatuh_tempo) as jatuh_tempo_awal',
                false
            )
            ->join('siswa s', 's.id = t.siswa_id AND s.school_id = t.school_id', 'inner')
            ->join('penempatan_kelas pk', 'pk.siswa_id = s.id AND pk.school_id = s.school_id AND pk.tahun_ajaran_id = t.tahun_ajaran_id', 'left')
            ->join('kelas k', 'k.id = pk.kelas_id AND k.school_id = t.school_id', 'left')
            ->where('t.school_id', $schoolId)
            ->where('s.status', 'aktif')
            ->whereIn('t.status_pembayaran', ['belum_bayar', 'sebagian'])
            ->where('(t.nominal_tagihan - t.total_terbayar) >', 0.01);

        if ($kelasId > 0) {
            $builder->where('pk.kelas_id', $kelasId);
        }
        if ($onlyOverdue) {
            $builder->where('t.jatuh_tempo IS NOT NULL', null, false)
                ->where('t.jatuh_tempo <', $today);
        }

        $rows = $builder
            ->groupBy('t.siswa_id, s.nis, s.nama, s.nama_ortu, s.no_hp_ortu')
            ->orderBy('total_sisa', 'DESC', false)
            ->orderBy('s.nama', 'ASC')
            ->get()
            ->getResultArray();

        if ($rows === []) {
            return [];
        }

        $siswaIds = array_map(static fn (array $r): int => (int) $r['siswa_id'], $rows);
        $detailRows = $this->db->table('tagihan_siswa')
            ->select('siswa_id, keterangan, nominal_tagihan, total_terbayar, jatuh_tempo')
            ->where('school_id', $schoolId)
            ->whereIn('siswa_id', $siswaIds)
            ->whereIn('status_pembayaran', ['belum_bayar', 'sebagian'])
            ->orderBy('jatuh_tempo', 'ASC')
            ->get()
            ->getResultArray();

        $itemMap = [];
        foreach ($detailRows as $dr) {
            $sisa = max(0.0, (float) $dr['nominal_tagihan'] - (float) $dr['total_terbayar']);
            if ($sisa <= 0.01) {
                continue;
            }
            $itemMap[(int) $dr['siswa_id']][] = [
                'keterangan'  => (string) $dr['keterangan'],
                'sisa'        => $sisa,
                'jatuh_tempo' => $dr['jatuh_tempo'] ?: '-',
            ];
        }

        foreach ($rows as &$r) {
            $r['items'] = $itemMap[(int) $r['siswa_id']] ?? [];
        }
        unset($r);

        return $rows;
    }

    /**
     * Payload Surat Tagihan Tunggakan A4 untuk 1 siswa.
     *
     * @return array<string, mixed>|null
     */
    public function getStudentArrearsPayload(int $schoolId, int $siswaId): ?array
    {
        $siswa = $this->db->table('siswa')
            ->where('id', $siswaId)
            ->where('school_id', $schoolId)
            ->get()
            ->getRowArray();
        if (! $siswa) {
            return null;
        }

        $kelas = $this->db->table('penempatan_kelas pk')
            ->select('k.nama_kelas')
            ->join('kelas k', 'k.id = pk.kelas_id AND k.school_id = pk.school_id', 'inner')
            ->join('tahun_ajaran ta', 'ta.id = pk.tahun_ajaran_id AND ta.school_id = pk.school_id', 'inner')
            ->where('pk.school_id', $schoolId)
            ->where('pk.siswa_id', $siswaId)
            ->orderBy('ta.is_aktif', 'DESC')
            ->orderBy('ta.id', 'DESC')
            ->limit(1)
            ->get()
            ->getRowArray();

        $rows = $this->db->table('tagihan_siswa')
            ->where('school_id', $schoolId)
            ->where('siswa_id', $siswaId)
            ->whereIn('status_pembayaran', ['belum_bayar', 'sebagian'])
            ->orderBy('jatuh_tempo', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        $items     = [];
        $totalSisa = 0.0;
        foreach ($rows as $r) {
            $sisa = max(0.0, round((float) $r['nominal_tagihan'] - (float) $r['total_terbayar'], 2));
            if ($sisa <= 0.01) {
                continue;
            }
            $r['sisa']  = $sisa;
            $items[]    = $r;
            $totalSisa += $sisa;
        }

        return [
            'siswa'      => $siswa,
            'nama_kelas' => $kelas['nama_kelas'] ?? '-',
            'items'      => $items,
            'total_sisa' => round($totalSisa, 2),
        ];
    }

    public static function terbilang(float $angka): string
    {
        $n = (int) round(abs($angka));
        if ($n === 0) {
            return 'Nol Rupiah';
        }

        $words = self::terbilangSegment($n);

        return trim(preg_replace('/\s+/', ' ', $words)) . ' Rupiah';
    }

    private static function terbilangSegment(int $n): string
    {
        $satuan = ['', 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima', 'Enam', 'Tujuh', 'Delapan', 'Sembilan', 'Sepuluh', 'Sebelas'];

        if ($n < 12) {
            return $satuan[$n];
        }
        if ($n < 20) {
            return self::terbilangSegment($n - 10) . ' Belas';
        }
        if ($n < 100) {
            return self::terbilangSegment(intdiv($n, 10)) . ' Puluh ' . self::terbilangSegment($n % 10);
        }
        if ($n < 200) {
            return 'Seratus ' . self::terbilangSegment($n - 100);
        }
        if ($n < 1000) {
            return self::terbilangSegment(intdiv($n, 100)) . ' Ratus ' . self::terbilangSegment($n % 100);
        }
        if ($n < 2000) {
            return 'Seribu ' . self::terbilangSegment($n - 1000);
        }
        if ($n < 1000000) {
            return self::terbilangSegment(intdiv($n, 1000)) . ' Ribu ' . self::terbilangSegment($n % 1000);
        }
        if ($n < 1000000000) {
            return self::terbilangSegment(intdiv($n, 1000000)) . ' Juta ' . self::terbilangSegment($n % 1000000);
        }

        return self::terbilangSegment(intdiv($n, 1000000000)) . ' Miliar ' . self::terbilangSegment($n % 1000000000);
    }

    /**
     * Payload Slip Gaji Guru Resmi (untuk Bendahara Finance & Portal Guru, terisolasi per school_id).
     *
     * @return array<string, mixed>|null
     */
    public function getTeacherPayslipPayload(int $schoolId, int $slipId): ?array
    {
        if ($slipId <= 0 || ! $this->db->tableExists('penggajian_guru')) {
            return null;
        }

        $slip = $this->db->table('penggajian_guru pg')
            ->select('pg.*, g.nip, g.nama as nama_guru, g.pendidikan_terakhir, g.nama_bank, g.no_rekening, u.username as operator_username')
            ->join('guru g', 'g.id = pg.guru_id AND g.school_id = pg.school_id', 'inner')
            ->join('users u', 'u.id = pg.dibuat_oleh_user_id', 'left')
            ->where('pg.id', $slipId)
            ->where('pg.school_id', $schoolId)
            ->get()
            ->getRowArray();

        if (! $slip) {
            return null;
        }

        $bulan = (int) ($slip['bulan'] ?? date('n'));
        $tahun = (int) ($slip['tahun'] ?? date('Y'));
        $att   = ['hadir' => 0, 'terlambat' => 0, 'izin' => 0, 'sakit' => 0, 'dinas_luar' => 0];

        if ($this->db->tableExists('presensi_guru')) {
            $startDate = sprintf('%04d-%02d-01', $tahun, $bulan);
            $endDate   = date('Y-m-t', strtotime($startDate));
            $rows      = $this->db->table('presensi_guru')
                ->select('status, COUNT(*) as cnt')
                ->where('school_id', $schoolId)
                ->where('guru_id', (int) $slip['guru_id'])
                ->where('tanggal >=', $startDate)
                ->where('tanggal <=', $endDate)
                ->groupBy('status')
                ->get()
                ->getResultArray();
            foreach ($rows as $r) {
                $st = (string) ($r['status'] ?? '');
                if (isset($att[$st])) {
                    $att[$st] = (int) $r['cnt'];
                }
            }
        }

        return [
            'slip'        => $slip,
            'bulan_label' => (self::BULAN_NAMES[$bulan] ?? (string) $bulan) . ' ' . $tahun,
            'attendance'  => $att,
            'terbilang'   => self::terbilang((float) ($slip['total_dibayar'] ?? 0)),
        ];
    }

    /**
     * Laporan Arus Kas & Rekap Pemasukan-Pengeluaran Bendahara per Tahun Kalender (Jan-Des).
     *
     * @return array<string, mixed>
     */
    public function getCashflowSummaryReport(int $schoolId, int $taId, int $tahunKal): array
    {
        $payBuilder = $this->db->table('tagihan_siswa')
            ->where('school_id', $schoolId)
            ->where('status_pembayaran !=', 'dibatalkan');
        if ($taId > 0) {
            $payBuilder->where('tahun_ajaran_id', $taId);
        }
        $payAgg         = $payBuilder->selectSum('nominal_tagihan', 'total_tagihan')->selectSum('total_terbayar', 'total_terbayar')->get()->getRowArray();
        $totalTagihan   = (float) ($payAgg['total_tagihan'] ?? 0);
        $totalPemasukan = (float) ($payAgg['total_terbayar'] ?? 0);
        $totalTunggakan = max(0.0, $totalTagihan - $totalPemasukan);

        $monthlyIn   = array_fill(1, 12, 0.0);
        $monthlyGaji = array_fill(1, 12, 0.0);
        $monthlyOpex = array_fill(1, 12, 0.0);
        $monthlyCap  = array_fill(1, 12, 0.0);

        $inRows = $this->db->table('pembayaran_transaksi')
            ->select('MONTH(tanggal_bayar) as bln, SUM(jumlah_bayar) as total')
            ->where('school_id', $schoolId)
            ->where('status', 'valid')
            ->where('YEAR(tanggal_bayar)', $tahunKal)
            ->groupBy('MONTH(tanggal_bayar)')
            ->get()
            ->getResultArray();
        foreach ($inRows as $r) {
            $m = (int) $r['bln'];
            if ($m >= 1 && $m <= 12) {
                $monthlyIn[$m] += (float) $r['total'];
            }
        }

        $gajiRows = $this->db->table('penggajian_guru')
            ->select('bulan as bln, SUM(total_dibayar) as total')
            ->where('school_id', $schoolId)
            ->where('status', 'dibayar')
            ->where('tahun', $tahunKal)
            ->groupBy('bulan')
            ->get()
            ->getResultArray();
        foreach ($gajiRows as $r) {
            $m = (int) $r['bln'];
            if ($m >= 1 && $m <= 12) {
                $monthlyGaji[$m] += (float) $r['total'];
            }
        }

        $expRows = $this->db->table('pengeluaran_sekolah')
            ->select('MONTH(tanggal_transaksi) as bln, kategori, SUM(nominal) as total')
            ->where('school_id', $schoolId)
            ->where('status', 'valid')
            ->where('YEAR(tanggal_transaksi)', $tahunKal)
            ->groupBy('MONTH(tanggal_transaksi), kategori')
            ->get()
            ->getResultArray();
        foreach ($expRows as $r) {
            $m = (int) $r['bln'];
            if ($m < 1 || $m > 12) {
                continue;
            }
            if (($r['kategori'] ?? '') === 'capex') {
                $monthlyCap[$m] += (float) $r['total'];
            } else {
                $monthlyOpex[$m] += (float) $r['total'];
            }
        }

        $months       = [];
        $sumInYear    = 0.0;
        $sumGajiYear  = 0.0;
        $sumOpexYear  = 0.0;
        $sumCapexYear = 0.0;
        $running      = 0.0;

        for ($m = 1; $m <= 12; $m++) {
            $in      = round($monthlyIn[$m], 2);
            $gaji    = round($monthlyGaji[$m], 2);
            $opex    = round($monthlyOpex[$m], 2);
            $capex   = round($monthlyCap[$m], 2);
            $out     = round($gaji + $opex + $capex, 2);
            $selisih = round($in - $out, 2);
            $running = round($running + $selisih, 2);

            $sumInYear    += $in;
            $sumGajiYear  += $gaji;
            $sumOpexYear  += $opex;
            $sumCapexYear += $capex;

            $months[] = [
                'bulan'           => $m,
                'nama_bulan'      => self::BULAN_NAMES[$m] ?? (string) $m,
                'pemasukan_spp'   => $in,
                'gaji_guru'       => $gaji,
                'opex'            => $opex,
                'capex'           => $capex,
                'total_keluar'    => $out,
                'selisih'         => $selisih,
                'saldo_kumulatif' => $running,
            ];
        }

        $totalOutYear = round($sumGajiYear + $sumOpexYear + $sumCapexYear, 2);

        return [
            'tahun'                => $tahunKal,
            'total_tagihan_ta'     => round($totalTagihan, 2),
            'total_pemasukan_ta'   => round($totalPemasukan, 2),
            'total_tunggakan_ta'   => round($totalTunggakan, 2),
            'total_pemasukan_year' => round($sumInYear, 2),
            'total_gaji_year'      => round($sumGajiYear, 2),
            'total_opex_year'      => round($sumOpexYear, 2),
            'total_capex_year'     => round($sumCapexYear, 2),
            'total_keluar_year'    => $totalOutYear,
            'net_cashflow_year'    => round($sumInYear - $totalOutYear, 2),
            'months'               => $months,
        ];
    }

    public function buildCashflowCsv(array $report): string
    {
        $fh = fopen('php://temp', 'r+');
        if ($fh === false) {
            return '';
        }
        fwrite($fh, "\xEF\xBB\xBF");
        fputcsv($fh, ['Bulan', 'Pemasukan SPP/Pendidikan', 'Gaji Guru', 'OPEX', 'CAPEX', 'Total Pengeluaran', 'Surplus/Defisit', 'Saldo Kumulatif']);

        foreach ($report['months'] ?? [] as $m) {
            fputcsv($fh, [
                $m['nama_bulan'] . ' ' . (int) ($report['tahun'] ?? date('Y')),
                number_format((float) $m['pemasukan_spp'], 0, '.', ''),
                number_format((float) $m['gaji_guru'], 0, '.', ''),
                number_format((float) $m['opex'], 0, '.', ''),
                number_format((float) $m['capex'], 0, '.', ''),
                number_format((float) $m['total_keluar'], 0, '.', ''),
                number_format((float) $m['selisih'], 0, '.', ''),
                number_format((float) $m['saldo_kumulatif'], 0, '.', ''),
            ]);
        }

        rewind($fh);
        $csv = (string) stream_get_contents($fh);
        fclose($fh);

        return $csv;
    }
}
