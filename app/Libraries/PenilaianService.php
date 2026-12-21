<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;

/**
 * Domain service modul Penilaian Siswa multi-tenant Anjana.
 * Menjamin isolasi `school_id` pada konfigurasi bobot, kalkulasi nilai,
 * predikat berbasis KKTP/KKM, deskripsi capaian, rekap sikap/kehadiran/ekskul,
 * penguncian periode (draft/final), serta payload Rapor A4 & JSON.
 */
class PenilaianService
{
    public const DEFAULT_CONFIG = [
        'bobot_formatif' => 40,
        'bobot_sumatif'  => 40,
        'bobot_proyek'   => 20,
        'kkm'            => 75,
        'pembulatan'     => 'bulat',
        'gaya_predikat'  => 'keduanya',
    ];

    public const ROUNDING_MODES = [
        'bulat'        => 'Bulat Terdekat (0 desimal)',
        'satu_desimal' => '1 Desimal',
        'dua_desimal'  => '2 Desimal',
        'atas'         => 'Pembulatan ke Atas',
        'bawah'        => 'Pembulatan ke Bawah',
    ];

    public const PREDICATE_STYLES = [
        'keduanya'  => 'Huruf & Predikat (cth: A - Sangat Baik)',
        'huruf'     => 'Huruf Saja (A / B / C / D)',
        'deskripsi' => 'Predikat Saja (Sangat Baik / Baik / Cukup / Perlu Bimbingan)',
    ];

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? \Config\Database::connect();
    }

    public function getSchoolDefaultConfig(int $schoolId): array
    {
        $row = $this->db->table('penilaian_konfigurasi')
            ->where('school_id', $schoolId)
            ->where('scope_key', 'SCHOOL')
            ->get()
            ->getRowArray();

        if (! $row) {
            return array_merge(self::DEFAULT_CONFIG, [
                'id'        => null,
                'school_id' => $schoolId,
                'mapel_id'  => null,
                'scope_key' => 'SCHOOL',
                'source'    => 'system_default',
            ]);
        }

        return $this->normalizeConfigRow($row, 'school');
    }

    /**
     * Ambil seluruh baris konfigurasi per sekolah (terindeks scope_key) untuk menghindari query N+1.
     */
    public function getAllConfigsIndexed(int $schoolId): array
    {
        $rows = $this->db->table('penilaian_konfigurasi')
            ->where('school_id', $schoolId)
            ->get()
            ->getResultArray();

        $indexed = [];
        foreach ($rows as $row) {
            $scopeKey = (string) $row['scope_key'];
            $indexed[$scopeKey] = $this->normalizeConfigRow(
                $row,
                ($scopeKey === 'SCHOOL' || str_ends_with($scopeKey, '_SCHOOL')) ? 'school' : 'mapel'
            );
        }

        return $indexed;
    }

    /**
     * Ambil konfigurasi efektif untuk suatu mapel pada school_id (dan opsional tahun_ajaran_id) tertentu.
     */
    public function getEffectiveConfig(int $schoolId, ?int $mapelId = null, ?array $preloadedConfigs = null, ?int $mapelTableKkm = null, ?int $tahunAjaranId = null): array
    {
        $configs = $preloadedConfigs ?? $this->getAllConfigsIndexed($schoolId);

        $taSchoolKey = ($tahunAjaranId !== null && $tahunAjaranId > 0) ? ('TA_' . $tahunAjaranId . '_SCHOOL') : '';
        $schoolCfg   = ($taSchoolKey !== '' && isset($configs[$taSchoolKey]))
            ? $configs[$taSchoolKey]
            : ($configs['SCHOOL'] ?? array_merge(self::DEFAULT_CONFIG, [
                'id'        => null,
                'school_id' => $schoolId,
                'mapel_id'  => null,
                'scope_key' => 'SCHOOL',
                'source'    => 'system_default',
            ]));

        if ($mapelId !== null && $mapelId > 0) {
            if ($tahunAjaranId !== null && $tahunAjaranId > 0) {
                $taMapelKey = 'TA_' . $tahunAjaranId . '_MAPEL_' . $mapelId;
                if (isset($configs[$taMapelKey])) {
                    return $configs[$taMapelKey];
                }
            }

            $mapelKey = 'MAPEL_' . $mapelId;
            if (isset($configs[$mapelKey])) {
                return $configs[$mapelKey];
            }

            if ($mapelTableKkm === null) {
                $mpl = $this->db->table('mata_pelajaran')
                    ->select('kkm')
                    ->where('id', $mapelId)
                    ->where('school_id', $schoolId)
                    ->get()
                    ->getRowArray();
                if ($mpl && $mpl['kkm'] !== null) {
                    $mapelTableKkm = (int) $mpl['kkm'];
                }
            }

            if ($mapelTableKkm !== null && $taSchoolKey === '') {
                $schoolCfg['kkm'] = $mapelTableKkm;
            }
        }

        return $schoolCfg;
    }

    /**
     * @return array{ok: bool, error?: string}
     */
    public function saveConfig(
        int $schoolId,
        ?int $mapelId,
        int $bobotFormatif,
        int $bobotSumatif,
        int $bobotProyek,
        int $kkm,
        string $pembulatan,
        string $gayaPredikat,
        ?int $tahunAjaranId = null
    ): array {
        if ($bobotFormatif < 0 || $bobotSumatif < 0 || $bobotProyek < 0) {
            return ['ok' => false, 'error' => 'Bobot komponen tidak boleh bernilai negatif.'];
        }
        if (($bobotFormatif + $bobotSumatif + $bobotProyek) !== 100) {
            return ['ok' => false, 'error' => 'Total bobot Formatif + Sumatif + Proyek wajib tepat 100%.'];
        }
        if ($kkm < 0 || $kkm > 100) {
            return ['ok' => false, 'error' => 'Batas KKTP/KKM harus antara 0 hingga 100.'];
        }
        if (! array_key_exists($pembulatan, self::ROUNDING_MODES)) {
            return ['ok' => false, 'error' => 'Mode pembulatan tidak valid.'];
        }
        if (! array_key_exists($gayaPredikat, self::PREDICATE_STYLES)) {
            return ['ok' => false, 'error' => 'Format predikat tidak valid.'];
        }

        $taPrefix      = ($tahunAjaranId !== null && $tahunAjaranId > 0) ? ('TA_' . $tahunAjaranId . '_') : '';
        $scopeKey      = $taPrefix . 'SCHOOL';
        $targetMapelId = null;

        if ($mapelId !== null && $mapelId > 0) {
            $ownedMapel = $this->db->table('mata_pelajaran')
                ->where('id', $mapelId)
                ->where('school_id', $schoolId)
                ->get()
                ->getRowArray();
            if (! $ownedMapel) {
                return ['ok' => false, 'error' => 'Mata pelajaran tidak ditemukan di sekolah Anda.'];
            }
            $scopeKey      = $taPrefix . 'MAPEL_' . $mapelId;
            $targetMapelId = $mapelId;
        }

        $now     = date('Y-m-d H:i:s');
        $payload = [
            'school_id'       => $schoolId,
            'tahun_ajaran_id' => ($tahunAjaranId !== null && $tahunAjaranId > 0) ? $tahunAjaranId : null,
            'mapel_id'        => $targetMapelId,
            'scope_key'       => $scopeKey,
            'bobot_formatif'  => $bobotFormatif,
            'bobot_sumatif'   => $bobotSumatif,
            'bobot_proyek'    => $bobotProyek,
            'kkm'             => $kkm,
            'pembulatan'      => $pembulatan,
            'gaya_predikat'   => $gayaPredikat,
            'updated_at'      => $now,
        ];

        $existing = $this->db->table('penilaian_konfigurasi')
            ->where('school_id', $schoolId)
            ->where('scope_key', $scopeKey)
            ->get()
            ->getRowArray();

        $this->db->transBegin();
        if ($existing) {
            $this->db->table('penilaian_konfigurasi')
                ->where('id', (int) $existing['id'])
                ->where('school_id', $schoolId)
                ->update($payload);
        } else {
            $payload['created_at'] = $now;
            $this->db->table('penilaian_konfigurasi')->insert($payload);
        }

        if ($targetMapelId !== null) {
            $this->db->table('mata_pelajaran')
                ->where('id', $targetMapelId)
                ->where('school_id', $schoolId)
                ->update(['kkm' => $kkm]);
        }

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();

            return ['ok' => false, 'error' => 'Gagal menyimpan konfigurasi penilaian.'];
        }
        $this->db->transCommit();

        return ['ok' => true];
    }

    public function deleteMapelOverride(int $schoolId, int $mapelId): bool
    {
        if ($mapelId <= 0) {
            return false;
        }

        return (bool) $this->db->table('penilaian_konfigurasi')
            ->where('school_id', $schoolId)
            ->where('scope_key', 'MAPEL_' . $mapelId)
            ->delete();
    }

    /**
     * @return float|false|null false jika format tidak valid / di luar 0-100, null jika kosong
     */
    public function parseScore(mixed $raw): float|false|null
    {
        if ($raw === null) {
            return null;
        }
        $str = trim(str_replace(',', '.', (string) $raw));
        if ($str === '' || $str === '-') {
            return null;
        }
        if (! is_numeric($str)) {
            return false;
        }
        $val = round((float) $str, 2);
        if ($val < 0.0 || $val > 100.0) {
            return false;
        }

        return $val;
    }

    public function applyRounding(float $val, string $mode): float
    {
        return match ($mode) {
            'bulat'        => round($val, 0),
            'satu_desimal' => round($val, 1),
            'dua_desimal'  => round($val, 2),
            'atas'         => (float) ceil($val),
            'bawah'        => (float) floor($val),
            default        => round($val, 0),
        };
    }

    /**
     * Menentukan predikat (A/B/C/D & label deskriptif) berbasis KKTP/KKM.
     * Rentang tuntas [KKM..100] dibagi menjadi 3 interval setara (C, B, A); nilai < KKM = D (Perlu Bimbingan).
     *
     * @return array{huruf: ?string, label: ?string, tuntas: ?bool}
     */
    public function determinePredicate(?float $score, int $kkm = 75): array
    {
        if ($score === null) {
            return ['huruf' => null, 'label' => null, 'tuntas' => null];
        }

        $kkm = max(0, min(100, $kkm));
        if ($score < (float) $kkm) {
            return ['huruf' => 'D', 'label' => 'Perlu Bimbingan', 'tuntas' => false];
        }

        if ($kkm >= 100) {
            return ['huruf' => 'A', 'label' => 'Sangat Baik', 'tuntas' => true];
        }

        $step = (100 - $kkm) / 3;
        $bMin = round($kkm + $step);
        $aMin = round($kkm + ($step * 2));

        if ($score >= $aMin) {
            return ['huruf' => 'A', 'label' => 'Sangat Baik', 'tuntas' => true];
        }
        if ($score >= $bMin) {
            return ['huruf' => 'B', 'label' => 'Baik', 'tuntas' => true];
        }

        return ['huruf' => 'C', 'label' => 'Cukup', 'tuntas' => true];
    }

    public function formatPredicateDisplay(?string $huruf, ?string $label, string $gaya = 'keduanya'): string
    {
        if ($huruf === null && $label === null) {
            return '-';
        }
        $hurufStr = $huruf ?? '-';
        $labelStr = $label ?? match ($hurufStr) {
            'A'     => 'Sangat Baik',
            'B'     => 'Baik',
            'C'     => 'Cukup',
            'D'     => 'Perlu Bimbingan',
            default => '-',
        };

        return match ($gaya) {
            'huruf'     => $hurufStr,
            'deskripsi' => $labelStr,
            default     => $hurufStr . ' — ' . $labelStr,
        };
    }

    /**
     * Menghitung nilai akhir berbobot dengan penanganan komponen kosong secara transparan.
     * Komponen bernilai bobot > 0 wajib terisi agar `is_lengkap = true`.
     * Jika baru sebagian terisi, nilai akhir dihitung proporsional atas bobot komponen yang terisi
     * dengan status `sebagian` agar nilai kosong tidak dianggap 0.
     *
     * @return array{
     *     nilai_akhir: ?float,
     *     predikat: ?string,
     *     predikat_label: ?string,
     *     tuntas: ?bool,
     *     is_lengkap: bool,
     *     status_kelengkapan: string,
     *     missing_components: list<string>,
     *     kkm: int,
     *     pembulatan: string
     * }
     */
    public function calculateFinalScore(?float $formatif, ?float $sumatif, ?float $proyek, array $config): array
    {
        $wF   = max(0, (int) ($config['bobot_formatif'] ?? 40));
        $wS   = max(0, (int) ($config['bobot_sumatif'] ?? 40));
        $wP   = max(0, (int) ($config['bobot_proyek'] ?? 20));
        $kkm  = (int) ($config['kkm'] ?? 75);
        $mode = (string) ($config['pembulatan'] ?? 'bulat');

        $components = [
            ['label' => 'Formatif', 'val' => $formatif, 'weight' => $wF],
            ['label' => 'Sumatif', 'val' => $sumatif, 'weight' => $wS],
            ['label' => 'Proyek', 'val' => $proyek, 'weight' => $wP],
        ];

        $missing        = [];
        $weightedSum    = 0.0;
        $filledWeight   = 0;
        $fallbackFilled = [];

        foreach ($components as $comp) {
            if ($comp['val'] !== null) {
                $fallbackFilled[] = $comp['val'];
            }
            if ($comp['weight'] <= 0) {
                continue;
            }
            if ($comp['val'] === null) {
                $missing[] = $comp['label'];
            } else {
                $weightedSum  += $comp['val'] * $comp['weight'];
                $filledWeight += $comp['weight'];
            }
        }

        if ($filledWeight === 0 && $fallbackFilled === []) {
            return [
                'nilai_akhir'        => null,
                'predikat'           => null,
                'predikat_label'     => null,
                'tuntas'             => null,
                'is_lengkap'         => false,
                'status_kelengkapan' => 'kosong',
                'missing_components' => $missing,
                'kkm'                => $kkm,
                'pembulatan'         => $mode,
            ];
        }

        if ($filledWeight > 0) {
            $rawFinal = $weightedSum / $filledWeight;
        } else {
            $rawFinal = array_sum($fallbackFilled) / count($fallbackFilled);
        }

        $finalScore = $this->applyRounding($rawFinal, $mode);
        $predInfo   = $this->determinePredicate($finalScore, $kkm);
        $isComplete = ($missing === []);

        return [
            'nilai_akhir'        => $finalScore,
            'predikat'           => $predInfo['huruf'],
            'predikat_label'     => $predInfo['label'],
            'tuntas'             => $predInfo['tuntas'],
            'is_lengkap'         => $isComplete,
            'status_kelengkapan' => $isComplete ? 'lengkap' : 'sebagian',
            'missing_components' => $missing,
            'kkm'                => $kkm,
            'pembulatan'         => $mode,
        ];
    }

    /**
     * Sinkronkan nilai komponen legacy (tugas/uts/uas) dan modern (formatif/sumatif/proyek).
     *
     * @return array{
     *     formatif: ?float,
     *     sumatif: ?float,
     *     proyek: ?float,
     *     tugas: ?float,
     *     uts: ?float,
     *     uas: ?float
     * }
     */
    public function normalizeIncomingComponents(array $input, bool $hasLegacyInputs = false): array
    {
        $formatif = $this->parseScore($input['formatif'] ?? null);
        $sumatif  = $this->parseScore($input['sumatif'] ?? null);
        $proyek   = $this->parseScore($input['proyek'] ?? null);

        $tugas = $this->parseScore($input['tugas'] ?? null);
        $uts   = $this->parseScore($input['uts'] ?? null);
        $uas   = $this->parseScore($input['uas'] ?? null);

        if ($hasLegacyInputs) {
            if ($formatif === null && $tugas !== null && $tugas !== false) {
                $formatif = $tugas;
            }
            if ($sumatif === null && ($uts !== null || $uas !== null) && $uts !== false && $uas !== false) {
                if ($uts !== null && $uas !== null) {
                    $sumatif = round(($uts + $uas) / 2, 2);
                } else {
                    $sumatif = $uas ?? $uts;
                }
            }
        }

        if ($tugas === null && $formatif !== null && $formatif !== false) {
            $tugas = $formatif;
        }
        if ($uts === null && $uas === null && $sumatif !== null && $sumatif !== false) {
            $uts = $sumatif;
            $uas = $sumatif;
        }

        return [
            'formatif' => $formatif,
            'sumatif'  => $sumatif,
            'proyek'   => $proyek,
            'tugas'    => $tugas,
            'uts'      => $uts,
            'uas'      => $uas,
        ];
    }

    public function buildCombinedCatatan(?string $keunggulan, ?string $peningkatan, ?string $manual = null): ?string
    {
        $keunggulan  = trim((string) $keunggulan);
        $peningkatan = trim((string) $peningkatan);
        $manual      = trim((string) $manual);

        if ($manual !== '') {
            return mb_substr($manual, 0, 255);
        }

        $parts = [];
        if ($keunggulan !== '') {
            $parts[] = $keunggulan;
        }
        if ($peningkatan !== '') {
            $parts[] = $peningkatan;
        }
        if ($parts === []) {
            return null;
        }

        return mb_substr(implode(' ', $parts), 0, 255);
    }

    /**
     * Template bantuan kalimat deskripsi capaian kompetensi berdasarkan predikat (A/B/C/D).
     *
     * @return array<string, array{keunggulan: list<string>, peningkatan: list<string>}>
     */
    public function getDescriptionTemplates(): array
    {
        return [
            'A' => [
                'keunggulan' => [
                    'Menunjukkan penguasaan sangat baik dan mendalam pada seluruh kompetensi dasar {mapel}, mampu menyelesaikan proyek/evaluasi secara mandiri serta kreatif.',
                    'Sangat menonjol dalam pemahaman konsep {mapel}, aktif berdiskusi di kelas, dan konsisten memperoleh hasil di atas KKTP.',
                ],
                'peningkatan' => [
                    'Pertahankan semangat belajar serta terus eksplorasi soal pengayaan dan studi kasus lanjutan pada mata pelajaran {mapel}.',
                    'Terus kembangkan kemampuan analisis kritis dan berbagi pemahaman bersama teman sebaya.',
                ],
            ],
            'B' => [
                'keunggulan' => [
                    'Menunjukkan penguasaan yang baik pada sebagian besar materi inti {mapel} dan tertib menyelesaikan tugas formatif.',
                    'Mampu memahami konsep utama {mapel} dengan baik serta berpartisipasi aktif dalam aktivitas praktik/kelas.',
                ],
                'peningkatan' => [
                    'Tingkatkan ketelitian saat mengerjakan evaluasi sumatif agar seluruh materi {mapel} dapat dikuasai secara maksimal.',
                    'Perbanyak latihan soal aplikasi pada bab {mapel} yang memerlukan penalaran bertahap.',
                ],
            ],
            'C' => [
                'keunggulan' => [
                    'Cukup baik dalam memahami konsep dasar mata pelajaran {mapel} dan menyelesaikan latihan terstruktur dengan arahan guru.',
                    'Menunjukkan kemajuan pada kompetensi dasar {mapel} terutama pada tugas harian dan aktivitas kelas.',
                ],
                'peningkatan' => [
                    'Perlu lebih konsisten mengulang materi {mapel} secara mandiri dan menanyakan bagian yang belum dipahami sebelum evaluasi sumatif.',
                    'Disarankan meningkatkan fokus dalam penyelesaian tugas proyek dan latihan pemecahan masalah.',
                ],
            ],
            'D' => [
                'keunggulan' => [
                    'Mulai mengenali konsep awal pada mata pelajaran {mapel} dengan pendampingan langsung selama pembelajaran di kelas.',
                ],
                'peningkatan' => [
                    'Membutuhkan bimbingan intensif dan program remedial pada kompetensi fundamental {mapel} agar mencapai batas ketuntasan KKTP.',
                    'Perlu kedisiplinan dalam mengumpulkan tugas formatif tepat waktu serta latihan bertahap bersama guru dan orang tua.',
                ],
            ],
        ];
    }

    public function getPeriodStatus(int $schoolId, int $taId): array
    {
        $row = null;
        if ($taId > 0) {
            $row = $this->db->table('penilaian_periode_status ps')
                ->select('ps.*, u.username as locked_by_name')
                ->join('users u', 'u.id = ps.locked_by_user_id', 'left')
                ->where('ps.school_id', $schoolId)
                ->where('ps.tahun_ajaran_id', $taId)
                ->get()
                ->getRowArray();
        }

        $status = $row['status'] ?? 'draft';

        return [
            'status'         => $status,
            'is_locked'      => $status === 'final',
            'locked_at'      => $row['locked_at'] ?? null,
            'locked_by_name' => $row['locked_by_name'] ?? null,
            'unlocked_at'    => $row['unlocked_at'] ?? null,
            'catatan_kunci'  => $row['catatan_kunci'] ?? null,
        ];
    }

    /**
     * @return array{ok: bool, error?: string, incomplete_count?: int}
     */
    public function setPeriodStatus(
        int $schoolId,
        int $taId,
        string $status,
        int $userId,
        ?string $catatan = null,
        bool $allowWithIncomplete = true
    ): array {
        if (! in_array($status, ['draft', 'final'], true)) {
            return ['ok' => false, 'error' => 'Status periode penilaian tidak valid.'];
        }

        $ta = $this->db->table('tahun_ajaran')
            ->where('id', $taId)
            ->where('school_id', $schoolId)
            ->get()
            ->getRowArray();
        if (! $ta) {
            return ['ok' => false, 'error' => 'Tahun ajaran tidak ditemukan pada sekolah ini.'];
        }

        $incompleteCount = (int) $this->db->table('nilai_siswa')
            ->where('school_id', $schoolId)
            ->where('tahun_ajaran_id', $taId)
            ->where('is_lengkap', 0)
            ->countAllResults();

        if ($status === 'final' && ! $allowWithIncomplete && $incompleteCount > 0) {
            return [
                'ok'               => false,
                'incomplete_count' => $incompleteCount,
                'error'            => "Masih terdapat {$incompleteCount} baris nilai yang komponennya belum lengkap.",
            ];
        }

        $now     = date('Y-m-d H:i:s');
        $note    = trim((string) $catatan) !== '' ? mb_substr(trim((string) $catatan), 0, 255) : null;
        $existing = $this->db->table('penilaian_periode_status')
            ->where('school_id', $schoolId)
            ->where('tahun_ajaran_id', $taId)
            ->get()
            ->getRowArray();

        $data = [
            'school_id'       => $schoolId,
            'tahun_ajaran_id' => $taId,
            'status'          => $status,
            'catatan_kunci'   => $note,
            'updated_at'      => $now,
        ];

        if ($status === 'final') {
            $data['locked_at']         = $now;
            $data['locked_by_user_id'] = $userId;
        } else {
            $data['unlocked_at']         = $now;
            $data['unlocked_by_user_id'] = $userId;
        }

        $this->db->transBegin();
        if ($existing) {
            $this->db->table('penilaian_periode_status')
                ->where('id', (int) $existing['id'])
                ->where('school_id', $schoolId)
                ->update($data);
        } else {
            $data['created_at'] = $now;
            $this->db->table('penilaian_periode_status')->insert($data);
        }

        $this->db->table('nilai_siswa')
            ->where('school_id', $schoolId)
            ->where('tahun_ajaran_id', $taId)
            ->update(['status_nilai' => $status, 'updated_at' => $now]);

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();

            return ['ok' => false, 'error' => 'Gagal memperbarui status periode penilaian.'];
        }
        $this->db->transCommit();

        return ['ok' => true, 'incomplete_count' => $incompleteCount];
    }

    public function getSiswaPeriodeRecap(int $schoolId, int $siswaId, int $taId): array
    {
        $recap = $this->db->table('nilai_periode_siswa')
            ->where('school_id', $schoolId)
            ->where('siswa_id', $siswaId)
            ->where('tahun_ajaran_id', $taId)
            ->get()
            ->getRowArray();

        $ekskul = $this->db->table('nilai_ekstrakurikuler')
            ->where('school_id', $schoolId)
            ->where('siswa_id', $siswaId)
            ->where('tahun_ajaran_id', $taId)
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        return [
            'sakit'              => (int) ($recap['sakit'] ?? 0),
            'izin'               => (int) ($recap['izin'] ?? 0),
            'tanpa_keterangan'   => (int) ($recap['tanpa_keterangan'] ?? 0),
            'sikap_spiritual'    => (string) ($recap['sikap_spiritual'] ?? 'Baik'),
            'sikap_sosial'       => (string) ($recap['sikap_sosial'] ?? 'Baik'),
            'catatan_sikap'      => (string) ($recap['catatan_sikap'] ?? ''),
            'kokurikuler'        => (string) ($recap['kokurikuler'] ?? ''),
            'catatan_wali_kelas' => (string) ($recap['catatan_wali_kelas'] ?? ''),
            'keputusan_periode'  => (string) ($recap['keputusan_periode'] ?? ''),
            'tanggapan_ortu'     => (string) ($recap['tanggapan_ortu'] ?? ''),
            'ekstrakurikuler'    => $ekskul,
        ];
    }

    public function getKelasPeriodeRecaps(int $schoolId, int $taId, array $siswaIds): array
    {
        if ($siswaIds === [] || $taId <= 0) {
            return [];
        }

        $recapRows = $this->db->table('nilai_periode_siswa')
            ->where('school_id', $schoolId)
            ->where('tahun_ajaran_id', $taId)
            ->whereIn('siswa_id', $siswaIds)
            ->get()
            ->getResultArray();

        $ekskulRows = $this->db->table('nilai_ekstrakurikuler')
            ->where('school_id', $schoolId)
            ->where('tahun_ajaran_id', $taId)
            ->whereIn('siswa_id', $siswaIds)
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        $map = [];
        foreach ($siswaIds as $sid) {
            $map[(int) $sid] = [
                'sakit'              => 0,
                'izin'               => 0,
                'tanpa_keterangan'   => 0,
                'sikap_spiritual'    => 'Baik',
                'sikap_sosial'       => 'Baik',
                'catatan_sikap'      => '',
                'kokurikuler'        => '',
                'catatan_wali_kelas' => '',
                'keputusan_periode'  => '',
                'tanggapan_ortu'     => '',
                'ekstrakurikuler'    => [],
            ];
        }

        foreach ($recapRows as $row) {
            $sid = (int) $row['siswa_id'];
            if (! isset($map[$sid])) {
                continue;
            }
            $map[$sid]['sakit']              = (int) $row['sakit'];
            $map[$sid]['izin']               = (int) $row['izin'];
            $map[$sid]['tanpa_keterangan']   = (int) $row['tanpa_keterangan'];
            $map[$sid]['sikap_spiritual']    = (string) ($row['sikap_spiritual'] ?? 'Baik');
            $map[$sid]['sikap_sosial']       = (string) ($row['sikap_sosial'] ?? 'Baik');
            $map[$sid]['catatan_sikap']      = (string) ($row['catatan_sikap'] ?? '');
            $map[$sid]['kokurikuler']        = (string) ($row['kokurikuler'] ?? '');
            $map[$sid]['catatan_wali_kelas'] = (string) ($row['catatan_wali_kelas'] ?? '');
            $map[$sid]['keputusan_periode']  = (string) ($row['keputusan_periode'] ?? '');
            $map[$sid]['tanggapan_ortu']     = (string) ($row['tanggapan_ortu'] ?? '');
        }

        foreach ($ekskulRows as $ek) {
            $sid = (int) $ek['siswa_id'];
            if (isset($map[$sid])) {
                $map[$sid]['ekstrakurikuler'][] = $ek;
            }
        }

        return $map;
    }

    /**
     * @return array{ok: bool, error?: string}
     */
    public function saveSiswaPeriodeRecap(
        int $schoolId,
        int $taId,
        int $siswaId,
        ?int $kelasId,
        array $data,
        int $userId
    ): array {
        $siswa = $this->db->table('siswa')
            ->select('id')
            ->where('id', $siswaId)
            ->where('school_id', $schoolId)
            ->get()
            ->getRowArray();
        if (! $siswa) {
            return ['ok' => false, 'error' => 'Siswa tidak ditemukan pada sekolah ini.'];
        }

        $ta = $this->db->table('tahun_ajaran')
            ->select('id')
            ->where('id', $taId)
            ->where('school_id', $schoolId)
            ->get()
            ->getRowArray();
        if (! $ta) {
            return ['ok' => false, 'error' => 'Tahun ajaran tidak ditemukan pada sekolah ini.'];
        }

        $sakit = max(0, (int) ($data['sakit'] ?? 0));
        $izin  = max(0, (int) ($data['izin'] ?? 0));
        $alpa  = max(0, (int) ($data['tanpa_keterangan'] ?? 0));

        $sikapSpiritual = mb_substr(trim((string) ($data['sikap_spiritual'] ?? '')), 0, 50) ?: null;
        $sikapSosial    = mb_substr(trim((string) ($data['sikap_sosial'] ?? '')), 0, 50) ?: null;
        $catatanSikap   = trim((string) ($data['catatan_sikap'] ?? '')) ?: null;
        $kokurikuler    = trim((string) ($data['kokurikuler'] ?? '')) ?: null;
        $catatanWali    = trim((string) ($data['catatan_wali_kelas'] ?? '')) ?: null;
        $keputusan      = mb_substr(trim((string) ($data['keputusan_periode'] ?? '')), 0, 100) ?: null;
        $tanggapanOrtu  = trim((string) ($data['tanggapan_ortu'] ?? '')) ?: null;

        $now      = date('Y-m-d H:i:s');
        $existing = $this->db->table('nilai_periode_siswa')
            ->where('school_id', $schoolId)
            ->where('siswa_id', $siswaId)
            ->where('tahun_ajaran_id', $taId)
            ->get()
            ->getRowArray();

        $row = [
            'school_id'          => $schoolId,
            'tahun_ajaran_id'    => $taId,
            'kelas_id'           => $kelasId,
            'siswa_id'           => $siswaId,
            'sakit'              => $sakit,
            'izin'               => $izin,
            'tanpa_keterangan'   => $alpa,
            'sikap_spiritual'    => $sikapSpiritual,
            'sikap_sosial'       => $sikapSosial,
            'catatan_sikap'      => $catatanSikap,
            'kokurikuler'        => $kokurikuler,
            'catatan_wali_kelas' => $catatanWali,
            'keputusan_periode'  => $keputusan,
            'tanggapan_ortu'     => $tanggapanOrtu,
            'updated_by_user_id' => $userId,
            'updated_at'         => $now,
        ];

        $this->db->transBegin();
        if ($existing) {
            $this->db->table('nilai_periode_siswa')
                ->where('id', (int) $existing['id'])
                ->where('school_id', $schoolId)
                ->update($row);
        } else {
            $row['created_at'] = $now;
            $this->db->table('nilai_periode_siswa')->insert($row);
        }

        if (array_key_exists('ekstrakurikuler', $data) && is_array($data['ekstrakurikuler'])) {
            $this->db->table('nilai_ekstrakurikuler')
                ->where('school_id', $schoolId)
                ->where('siswa_id', $siswaId)
                ->where('tahun_ajaran_id', $taId)
                ->delete();

            foreach ($data['ekstrakurikuler'] as $item) {
                if (! is_array($item)) {
                    continue;
                }
                $nama = mb_substr(trim((string) ($item['nama_ekskul'] ?? '')), 0, 100);
                if ($nama === '') {
                    continue;
                }
                $pred = mb_substr(trim((string) ($item['predikat'] ?? 'Baik')), 0, 40) ?: 'Baik';
                $ket  = mb_substr(trim((string) ($item['keterangan'] ?? '')), 0, 255) ?: null;

                $this->db->table('nilai_ekstrakurikuler')->insert([
                    'school_id'       => $schoolId,
                    'tahun_ajaran_id' => $taId,
                    'siswa_id'        => $siswaId,
                    'nama_ekskul'     => $nama,
                    'predikat'        => $pred,
                    'keterangan'      => $ket,
                    'created_at'      => $now,
                    'updated_at'      => $now,
                ]);
            }
        }

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();

            return ['ok' => false, 'error' => 'Gagal menyimpan rekap kehadiran, sikap, & ekstrakurikuler siswa.'];
        }
        $this->db->transCommit();

        return ['ok' => true];
    }

    /**
     * Bangun payload lengkap Rapor Siswa (akademik, deskripsi capaian, kehadiran, sikap, ekskul, catatan wali, status kunci)
     * untuk dikonsumsi oleh cetak Rapor PDF A4 maupun endpoint JSON.
     */
    public function buildRaporPayload(int $schoolId, int $siswaId, int $taId): ?array
    {
        $siswa = $this->db->table('siswa')
            ->where('id', $siswaId)
            ->where('school_id', $schoolId)
            ->get()
            ->getRowArray();
        if (! $siswa) {
            return null;
        }

        $school = $this->db->table('schools')
            ->select('id, nama_sekolah, kode_sekolah, jenjang, alamat_sekolah, no_telp, email_sekolah')
            ->where('id', $schoolId)
            ->get()
            ->getRowArray();

        $tahunCetak = $taId > 0
            ? $this->db->table('tahun_ajaran')->where('id', $taId)->where('school_id', $schoolId)->get()->getRowArray()
            : $this->db->table('tahun_ajaran')->where('school_id', $schoolId)->where('is_aktif', 1)->get()->getRowArray();

        $effectiveTaId = (int) ($tahunCetak['id'] ?? $taId);

        $kelasAktif = null;
        if ($effectiveTaId > 0) {
            $kelasAktif = $this->db->table('penempatan_kelas pk')
                ->select('pk.kelas_id, k.nama_kelas, k.fase, g.id as wali_guru_id, g.nama as wali_kelas, g.nip as wali_nip, g.ttd_digital as wali_ttd, g.updated_at as wali_updated_at')
                ->join('kelas k', 'k.id = pk.kelas_id AND k.school_id = pk.school_id', 'inner')
                ->join('guru g', 'g.id = k.wali_kelas_guru_id AND g.school_id = pk.school_id', 'left')
                ->where('pk.school_id', $schoolId)
                ->where('pk.siswa_id', $siswaId)
                ->where('pk.tahun_ajaran_id', $effectiveTaId)
                ->get()
                ->getRowArray();
        }
        if ($kelasAktif) {
            $kelasAktif['fase_efektif'] = trim((string) ($kelasAktif['fase'] ?? '')) !== ''
                ? trim((string) $kelasAktif['fase'])
                : $this->inferFase((string) ($kelasAktif['nama_kelas'] ?? ''), (string) ($school['jenjang'] ?? ''));
        }

        $nilaiBuilder = $this->db->table('nilai_siswa n')
            ->select('n.*, m.kode_mapel, m.nama_mapel, m.kategori, m.kkm, g.nama as nama_guru')
            ->join('mata_pelajaran m', 'm.id = n.mapel_id AND m.school_id = n.school_id', 'inner')
            ->join('guru g', 'g.id = n.guru_id AND g.school_id = n.school_id', 'left')
            ->where('n.school_id', $schoolId)
            ->where('n.siswa_id', $siswaId)
            ->orderBy('m.kategori', 'ASC')
            ->orderBy('m.nama_mapel', 'ASC');

        if ($effectiveTaId > 0) {
            $nilaiBuilder->where('n.tahun_ajaran_id', $effectiveTaId);
        }

        $rawNilai   = $nilaiBuilder->get()->getResultArray();
        $allConfigs = $this->getAllConfigsIndexed($schoolId);

        $nilaiList        = [];
        $totalNilai       = 0.0;
        $countNilai       = 0;
        $incompleteCount  = 0;

        foreach ($rawNilai as $row) {
            $mapelId = (int) $row['mapel_id'];
            $cfg     = $this->getEffectiveConfig($schoolId, $mapelId, $allConfigs, $row['kkm'] !== null ? (int) $row['kkm'] : null, $effectiveTaId);

            // Hormati snapshot KKM & bobot yang tersimpan di nilai_siswa agar rapor final tidak berubah retroaktif
            if (isset($row['snapshot_kkm']) && $row['snapshot_kkm'] !== null) {
                $cfg['kkm']            = (int) $row['snapshot_kkm'];
                $cfg['bobot_formatif'] = (int) ($row['snapshot_bobot_formatif'] ?? $cfg['bobot_formatif']);
                $cfg['bobot_sumatif']  = (int) ($row['snapshot_bobot_sumatif'] ?? $cfg['bobot_sumatif']);
                $cfg['bobot_proyek']   = (int) ($row['snapshot_bobot_proyek'] ?? $cfg['bobot_proyek']);
                if (! empty($row['snapshot_gaya_predikat'])) {
                    $cfg['gaya_predikat'] = (string) $row['snapshot_gaya_predikat'];
                }
            }

            $formatif = $row['nilai_formatif'] !== null ? (float) $row['nilai_formatif'] : ($row['nilai_tugas'] !== null ? (float) $row['nilai_tugas'] : null);
            $sumatif  = $row['nilai_sumatif'] !== null ? (float) $row['nilai_sumatif'] : ($row['nilai_uas'] !== null ? (float) $row['nilai_uas'] : ($row['nilai_uts'] !== null ? (float) $row['nilai_uts'] : null));
            $proyek   = $row['nilai_proyek'] !== null ? (float) $row['nilai_proyek'] : null;

            $calc = $this->calculateFinalScore($formatif, $sumatif, $proyek, $cfg);

            $nilaiAkhir = $row['nilai_akhir'] !== null ? (float) $row['nilai_akhir'] : $calc['nilai_akhir'];
            $dynPred    = $this->determinePredicate($nilaiAkhir, (int) $cfg['kkm']);
            $predHuruf  = $dynPred['huruf'] ?? ($row['predikat'] ?: $calc['predikat']);
            $predLabel  = $dynPred['label'] ?? ($row['predikat_label'] ?: $calc['predikat_label']);
            $isLengkap  = ($calc['missing_components'] === []) && (! isset($row['is_lengkap']) || (int) $row['is_lengkap'] === 1);

            if (! $isLengkap) {
                $incompleteCount++;
            }
            if ($nilaiAkhir !== null) {
                $totalNilai += $nilaiAkhir;
                $countNilai++;
            }

            $keunggulan  = trim((string) ($row['deskripsi_keunggulan'] ?? ''));
            $peningkatan = trim((string) ($row['deskripsi_peningkatan'] ?? ''));
            $catatan     = trim((string) ($row['catatan'] ?? ''));

            $row['kkm_efektif']           = (int) $cfg['kkm'];
            $row['bobot_efektif']         = [
                'formatif' => (int) $cfg['bobot_formatif'],
                'sumatif'  => (int) $cfg['bobot_sumatif'],
                'proyek'   => (int) $cfg['bobot_proyek'],
            ];
            $row['nilai_formatif']        = $formatif;
            $row['nilai_sumatif']         = $sumatif;
            $row['nilai_proyek']          = $proyek;
            $row['nilai_akhir']           = $nilaiAkhir;
            $row['predikat']              = $predHuruf;
            $row['predikat_label']        = $predLabel;
            $row['predikat_tampil']       = $this->formatPredicateDisplay($predHuruf, $predLabel, (string) $cfg['gaya_predikat']);
            $row['is_lengkap']            = $isLengkap ? 1 : 0;
            $row['missing_components']    = $calc['missing_components'];
            $row['deskripsi_keunggulan']  = $keunggulan;
            $row['deskripsi_peningkatan'] = $peningkatan;
            $row['deskripsi_rapor']       = $this->buildRaporDescription($keunggulan, $peningkatan, $catatan);

            $nilaiList[] = $row;
        }

        $rataRata     = $countNilai > 0 ? round($totalNilai / $countNilai, 2) : null;
        $schoolDefCfg = $this->getSchoolDefaultConfig($schoolId);
        $avgPred      = $this->determinePredicate($rataRata, (int) $schoolDefCfg['kkm']);
        $periodeStat  = $this->getPeriodStatus($schoolId, $effectiveTaId);
        $recap        = $effectiveTaId > 0
            ? $this->getSiswaPeriodeRecap($schoolId, $siswaId, $effectiveTaId)
            : [
                'sakit'              => 0,
                'izin'               => 0,
                'tanpa_keterangan'   => 0,
                'sikap_spiritual'    => 'Baik',
                'sikap_sosial'       => 'Baik',
                'catatan_sikap'      => '',
                'kokurikuler'        => '',
                'catatan_wali_kelas' => '',
                'keputusan_periode'  => '',
                'tanggapan_ortu'     => '',
                'ekstrakurikuler'    => [],
            ];

        return [
            'school'         => $school,
            'siswa'          => $siswa,
            'tahun_ajaran'   => $tahunCetak,
            'kelas'          => $kelasAktif,
            'periode_status' => $periodeStat,
            'konfigurasi'    => $schoolDefCfg,
            'nilai_mapel'    => $nilaiList,
            'ringkasan'      => [
                'jumlah_mapel'         => count($nilaiList),
                'jumlah_dinilai'       => $countNilai,
                'jumlah_belum_lengkap' => $incompleteCount,
                'total_nilai'          => round($totalNilai, 2),
                'rata_rata'            => $rataRata,
                'predikat_rata'        => $avgPred['huruf'],
                'predikat_rata_label'  => $avgPred['label'],
            ],
            'kehadiran' => [
                'sakit'            => $recap['sakit'],
                'izin'             => $recap['izin'],
                'tanpa_keterangan' => $recap['tanpa_keterangan'],
            ],
            'sikap' => [
                'spiritual' => $recap['sikap_spiritual'],
                'sosial'    => $recap['sikap_sosial'],
                'catatan'   => $recap['catatan_sikap'],
            ],
            'kokurikuler'        => $recap['kokurikuler'],
            'ekstrakurikuler'    => $recap['ekstrakurikuler'],
            'catatan_wali_kelas' => $recap['catatan_wali_kelas'],
            'keputusan_periode'  => $recap['keputusan_periode'],
            'tanggapan_ortu'     => $recap['tanggapan_ortu'],
            'generated_at'       => date('c'),
        ];
    }

    public function inferFase(string $namaKelas, string $jenjang = ''): string
    {
        $j = strtoupper(trim($jenjang));
        if ($j === 'TK' || $j === 'PAUD') {
            return 'Fondasi';
        }

        $norm = strtoupper(trim($namaKelas));
        if (preg_match('/\b(12|11|XII|XI)\b/', $norm)) {
            return 'F';
        }
        if (preg_match('/\b(10|X)\b/', $norm) || str_starts_with($norm, 'X-') || str_starts_with($norm, 'X ')) {
            return 'E';
        }
        if (preg_match('/\b(7|8|9|VII|VIII|IX)\b/', $norm)) {
            return 'D';
        }
        if (preg_match('/\b(5|6|V|VI)\b/', $norm)) {
            return 'C';
        }
        if (preg_match('/\b(3|4|III|IV)\b/', $norm)) {
            return 'B';
        }
        if (preg_match('/\b(1|2|I|II)\b/', $norm)) {
            return 'A';
        }

        return match ($j) {
            'SD'  => 'A',
            'SMP' => 'D',
            'SMA', 'SMK' => 'E',
            default => '-',
        };
    }

    private function normalizeConfigRow(array $row, string $source): array
    {
        return [
            'id'             => (int) $row['id'],
            'school_id'      => (int) $row['school_id'],
            'mapel_id'       => $row['mapel_id'] !== null ? (int) $row['mapel_id'] : null,
            'scope_key'      => (string) $row['scope_key'],
            'bobot_formatif' => (int) $row['bobot_formatif'],
            'bobot_sumatif'  => (int) $row['bobot_sumatif'],
            'bobot_proyek'   => (int) $row['bobot_proyek'],
            'kkm'            => (int) $row['kkm'],
            'pembulatan'     => (string) $row['pembulatan'],
            'gaya_predikat'  => (string) $row['gaya_predikat'],
            'source'         => $source,
        ];
    }

    private function buildRaporDescription(string $keunggulan, string $peningkatan, string $catatan): string
    {
        $parts = [];
        if ($keunggulan !== '') {
            $parts[] = 'Capaian Unggul: ' . $keunggulan;
        }
        if ($peningkatan !== '') {
            $parts[] = 'Perlu Ditingkatkan: ' . $peningkatan;
        }
        if ($parts !== []) {
            return implode("\n", $parts);
        }

        return $catatan !== '' ? $catatan : '-';
    }

    /**
     * Leger Nilai 1 Kelas: matriks Siswa × Mata Pelajaran + total, rata-rata, peringkat & rekap absensi.
     *
     * @return array{
     *     kelas: array<string, mixed>|null,
     *     tahun_ajaran: array<string, mixed>|null,
     *     subjects: list<array<string, mixed>>,
     *     students: list<array<string, mixed>>,
     *     class_avg: ?float,
     *     tuntas_pct: ?float
     * }
     */
    public function getClassLedger(int $schoolId, int $taId, int $kelasId): array
    {
        if ($taId <= 0 || $kelasId <= 0) {
            return ['kelas' => null, 'tahun_ajaran' => null, 'subjects' => [], 'students' => [], 'class_avg' => null, 'tuntas_pct' => null];
        }

        $kelas = $this->db->table('kelas k')
            ->select('k.*, g.nama as wali_kelas, g.nip as wali_nip')
            ->join('guru g', 'g.id = k.wali_kelas_guru_id AND g.school_id = k.school_id', 'left')
            ->where('k.id', $kelasId)
            ->where('k.school_id', $schoolId)
            ->where('k.tahun_ajaran_id', $taId)
            ->get()
            ->getRowArray();

        $ta = $this->db->table('tahun_ajaran')
            ->where('id', $taId)
            ->where('school_id', $schoolId)
            ->get()
            ->getRowArray();

        if (! $kelas || ! $ta) {
            return ['kelas' => $kelas, 'tahun_ajaran' => $ta, 'subjects' => [], 'students' => [], 'class_avg' => null, 'tuntas_pct' => null];
        }

        $studentsRaw = $this->db->table('penempatan_kelas pk')
            ->select('s.id as siswa_id, s.nis, s.nisn, s.nama, s.jenis_kelamin')
            ->join('siswa s', 's.id = pk.siswa_id AND s.school_id = pk.school_id', 'inner')
            ->where('pk.school_id', $schoolId)
            ->where('pk.tahun_ajaran_id', $taId)
            ->where('pk.kelas_id', $kelasId)
            ->where('s.status', 'aktif')
            ->orderBy('s.nama', 'ASC')
            ->get()
            ->getResultArray();

        if ($studentsRaw === []) {
            return ['kelas' => $kelas, 'tahun_ajaran' => $ta, 'subjects' => [], 'students' => [], 'class_avg' => null, 'tuntas_pct' => null];
        }

        $siswaIds = array_map(static fn (array $r): int => (int) $r['siswa_id'], $studentsRaw);

        // Ambil mapel dari penugasan kelas + mapel yang sudah punya nilai siswa
        $pgSubjects = $this->db->table('pengajaran p')
            ->select('m.id, m.kode_mapel, m.nama_mapel, m.kategori, m.kkm')
            ->join('mata_pelajaran m', 'm.id = p.mapel_id AND m.school_id = p.school_id', 'inner')
            ->where('p.school_id', $schoolId)
            ->where('p.tahun_ajaran_id', $taId)
            ->where('p.kelas_id', $kelasId)
            ->get()
            ->getResultArray();

        $nilaiRows = $this->db->table('nilai_siswa n')
            ->select('n.siswa_id, n.mapel_id, n.nilai_akhir, n.predikat, n.is_lengkap, m.kode_mapel, m.nama_mapel, m.kategori, m.kkm')
            ->join('mata_pelajaran m', 'm.id = n.mapel_id AND m.school_id = n.school_id', 'inner')
            ->where('n.school_id', $schoolId)
            ->where('n.tahun_ajaran_id', $taId)
            ->whereIn('n.siswa_id', $siswaIds)
            ->get()
            ->getResultArray();

        $subjectMap = [];
        foreach ($pgSubjects as $sub) {
            $subjectMap[(int) $sub['id']] = $sub;
        }
        $scoreMap = [];
        foreach ($nilaiRows as $nr) {
            $mid = (int) $nr['mapel_id'];
            if (! isset($subjectMap[$mid])) {
                $subjectMap[$mid] = [
                    'id'         => $mid,
                    'kode_mapel' => $nr['kode_mapel'],
                    'nama_mapel' => $nr['nama_mapel'],
                    'kategori'   => $nr['kategori'],
                    'kkm'        => $nr['kkm'],
                ];
            }
            $scoreMap[(int) $nr['siswa_id']][$mid] = [
                'nilai_akhir' => $nr['nilai_akhir'] !== null ? (float) $nr['nilai_akhir'] : null,
                'predikat'    => (string) ($nr['predikat'] ?? '-'),
                'is_lengkap'  => (int) ($nr['is_lengkap'] ?? 1) === 1,
            ];
        }

        $subjects = array_values($subjectMap);
        usort($subjects, static function (array $a, array $b): int {
            $catA = strtolower((string) ($a['kategori'] ?? 'wajib'));
            $catB = strtolower((string) ($b['kategori'] ?? 'wajib'));
            if ($catA !== $catB) {
                return $catA === 'wajib' ? -1 : 1;
            }

            return strcmp((string) $a['nama_mapel'], (string) $b['nama_mapel']);
        });

        $absenMap = [];
        if ($this->db->tableExists('nilai_periode_siswa')) {
            $recRows = $this->db->table('nilai_periode_siswa')
                ->select('siswa_id, sakit, izin, tanpa_keterangan, sikap_spiritual, sikap_sosial')
                ->where('school_id', $schoolId)
                ->where('tahun_ajaran_id', $taId)
                ->whereIn('siswa_id', $siswaIds)
                ->get()
                ->getResultArray();
            foreach ($recRows as $rr) {
                $absenMap[(int) $rr['siswa_id']] = $rr;
            }
        }

        $students      = [];
        $rankingPool   = [];
        $sumClassAvg   = 0.0;
        $countClassAvg = 0;

        foreach ($studentsRaw as $sr) {
            $sid    = (int) $sr['siswa_id'];
            $scores = [];
            $total  = 0.0;
            $cnt    = 0;

            foreach ($subjects as $sub) {
                $mid  = (int) $sub['id'];
                $cell = $scoreMap[$sid][$mid] ?? null;
                $scores[$mid] = $cell;
                if ($cell && $cell['nilai_akhir'] !== null) {
                    $total += $cell['nilai_akhir'];
                    $cnt++;
                }
            }

            $avg = $cnt > 0 ? round($total / $cnt, 2) : null;
            if ($avg !== null) {
                $sumClassAvg += $avg;
                $countClassAvg++;
                $rankingPool[] = ['siswa_id' => $sid, 'avg' => $avg, 'total' => $total];
            }

            $ab = $absenMap[$sid] ?? ['sakit' => 0, 'izin' => 0, 'tanpa_keterangan' => 0, 'sikap_spiritual' => 'Baik', 'sikap_sosial' => 'Baik'];
            $students[] = [
                'siswa_id' => $sid,
                'nis'      => $sr['nis'],
                'nisn'     => $sr['nisn'],
                'nama'     => $sr['nama'],
                'scores'   => $scores,
                'total'    => round($total, 2),
                'count'    => $cnt,
                'rata_rata'=> $avg,
                'ranking'  => null,
                'sakit'    => (int) ($ab['sakit'] ?? 0),
                'izin'     => (int) ($ab['izin'] ?? 0),
                'alpa'     => (int) ($ab['tanpa_keterangan'] ?? 0),
                'sikap'    => ($ab['sikap_spiritual'] ?? 'Baik') . ' / ' . ($ab['sikap_sosial'] ?? 'Baik'),
            ];
        }

        usort($rankingPool, static function (array $a, array $b): int {
            if ($a['avg'] === $b['avg']) {
                return $b['total'] <=> $a['total'];
            }

            return $b['avg'] <=> $a['avg'];
        });

        $rankMap  = [];
        $pos      = 0;
        $prevKey  = null;
        $curRank  = 0;
        foreach ($rankingPool as $item) {
            $pos++;
            $key = $item['avg'] . ':' . $item['total'];
            if ($key !== $prevKey) {
                $curRank = $pos;
                $prevKey = $key;
            }
            $rankMap[$item['siswa_id']] = $curRank;
        }

        foreach ($students as &$st) {
            $st['ranking'] = $rankMap[$st['siswa_id']] ?? null;
        }
        unset($st);

        return [
            'kelas'        => $kelas,
            'tahun_ajaran' => $ta,
            'subjects'     => $subjects,
            'students'     => $students,
            'class_avg'    => $countClassAvg > 0 ? round($sumClassAvg / $countClassAvg, 2) : null,
            'tuntas_pct'   => null,
        ];
    }

    /**
     * Kumpulan payload rapor lengkap untuk 1 kelas (Cetak Rapor Massal A4).
     *
     * @return list<array<string, mixed>>
     */
    public function buildBatchRaporPayloads(int $schoolId, int $taId, int $kelasId): array
    {
        if ($taId <= 0 || $kelasId <= 0) {
            return [];
        }

        $rows = $this->db->table('penempatan_kelas pk')
            ->select('s.id as siswa_id')
            ->join('siswa s', 's.id = pk.siswa_id AND s.school_id = pk.school_id', 'inner')
            ->where('pk.school_id', $schoolId)
            ->where('pk.tahun_ajaran_id', $taId)
            ->where('pk.kelas_id', $kelasId)
            ->where('s.status', 'aktif')
            ->orderBy('s.nama', 'ASC')
            ->get()
            ->getResultArray();

        $out = [];
        foreach ($rows as $r) {
            $rapor = $this->buildRaporPayload($schoolId, (int) $r['siswa_id'], $taId);
            if (! $rapor) {
                continue;
            }
            $ka     = $rapor['kelas'] ?? [];
            $signer = [
                'id'          => $ka['wali_guru_id'] ?? null,
                'nama'        => $ka['wali_kelas'] ?? '-',
                'nip'         => $ka['wali_nip'] ?? '-',
                'ttd_digital' => $ka['wali_ttd'] ?? null,
                'updated_at'  => $ka['wali_updated_at'] ?? null,
            ];
            $out[] = [
                'rapor'         => $rapor,
                'signer'        => $signer,
                'jabatanSigner' => trim('Wali Kelas ' . ($ka['nama_kelas'] ?? '')),
            ];
        }

        return $out;
    }

    /**
     * Bangun CSV Leger Nilai Kelas siap buka di Excel (UTF-8 BOM + delimiter koma).
     */
    public function buildLedgerCsv(array $ledger): string
    {
        $subjects = $ledger['subjects'] ?? [];
        $students = $ledger['students'] ?? [];

        $fh = fopen('php://temp', 'r+');
        if ($fh === false) {
            return '';
        }
        fwrite($fh, "\xEF\xBB\xBF");

        $header = ['No', 'NIS', 'Nama Siswa'];
        foreach ($subjects as $sub) {
            $header[] = (string) ($sub['nama_mapel'] ?? 'Mapel');
        }
        array_push($header, 'Jumlah', 'Rata-Rata', 'Peringkat', 'Sakit', 'Izin', 'Alpa');
        fputcsv($fh, $header);

        foreach ($students as $i => $st) {
            $row = [$i + 1, (string) ($st['nis'] ?? ''), (string) ($st['nama'] ?? '')];
            foreach ($subjects as $sub) {
                $cell  = $st['scores'][(int) $sub['id']] ?? null;
                $row[] = ($cell && $cell['nilai_akhir'] !== null) ? number_format((float) $cell['nilai_akhir'], 0, '.', '') : '';
            }
            $row[] = $st['count'] > 0 ? number_format((float) $st['total'], 0, '.', '') : '';
            $row[] = $st['rata_rata'] !== null ? number_format((float) $st['rata_rata'], 2, '.', '') : '';
            $row[] = $st['ranking'] !== null ? (int) $st['ranking'] : '';
            $row[] = (int) ($st['sakit'] ?? 0);
            $row[] = (int) ($st['izin'] ?? 0);
            $row[] = (int) ($st['alpa'] ?? 0);
            fputcsv($fh, $row);
        }

        rewind($fh);
        $csv = (string) stream_get_contents($fh);
        fclose($fh);

        return $csv;
    }
}
