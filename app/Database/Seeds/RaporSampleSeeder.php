<?php

namespace App\Database\Seeds;

use App\Libraries\PenilaianService;
use CodeIgniter\Database\Seeder;

/**
 * Mengisi data contoh Rapor Kurikulum Merdeka lengkap untuk semua mata pelajaran aktif
 * pada sekolah default (`school_id = 1`) tahun ajaran aktif, termasuk:
 * - Pengajaran & nilai lengkap Formatif/Sumatif/Proyek (`is_lengkap = 1`) di semua mapel
 * - Pengelompokan mapel Wajib & Pilihan (`INF-01`, `MTK-02`)
 * - Deskripsi capaian kompetensi spesifik tiap mata pelajaran
 * - Kokurikuler (P5), 2 Ekstrakurikuler bernarasi, Ketidakhadiran, Sikap & Catatan Wali Kelas
 */
class RaporSampleSeeder extends Seeder
{
    public function run()
    {
        $schoolId = 1;
        $ta       = $this->db->table('tahun_ajaran')
            ->where('school_id', $schoolId)
            ->where('is_aktif', 1)
            ->orderBy('id', 'ASC')
            ->get()
            ->getRowArray();

        if (! $ta) {
            return;
        }
        $taId = (int) $ta['id'];

        // Idempotent guard: jika sampel kokurikuler + kelengkapan penuh sudah terisi untuk siswa pertama, lewati
        $alreadySeeded = $this->db->table('nilai_periode_siswa')
            ->where('school_id', $schoolId)
            ->where('tahun_ajaran_id', $taId)
            ->where('kokurikuler IS NOT NULL', null, false)
            ->countAllResults();

        $completeRowsCount = $this->db->table('nilai_siswa')
            ->where('school_id', $schoolId)
            ->where('tahun_ajaran_id', $taId)
            ->where('nilai_proyek IS NOT NULL', null, false)
            ->where('is_lengkap', 1)
            ->countAllResults();

        if ($alreadySeeded >= 10 && $completeRowsCount >= 100) {
            return;
        }

        // 1. Set kelompok mata pelajaran Pilihan untuk variasi autentik Rapor Kurikulum Merdeka
        $this->db->table('mata_pelajaran')
            ->where('school_id', $schoolId)
            ->whereIn('kode_mapel', ['INF-01', 'MTK-02'])
            ->update(['kategori' => 'pilihan']);

        $mapelList = $this->db->table('mata_pelajaran')
            ->where('school_id', $schoolId)
            ->where('status', 'aktif')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        $guruRows = $this->db->table('guru')
            ->where('school_id', $schoolId)
            ->where('status', 'aktif')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        $kelasRows = $this->db->table('kelas')
            ->where('school_id', $schoolId)
            ->where('tahun_ajaran_id', $taId)
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        if ($mapelList === [] || $guruRows === [] || $kelasRows === []) {
            return;
        }

        $guruIds = array_map(static fn ($g) => (int) $g['id'], $guruRows);
        $now     = date('Y-m-d H:i:s');

        // 2. Pastikan seluruh mata pelajaran aktif memiliki pengajaran di kelas X-IPA-1 & X-IPS-1 (agar guru bisa edit)
        $pengampuMap = []; // "kelasId::mapelId" => guruId
        foreach ($kelasRows as $kl) {
            $klId = (int) $kl['id'];
            foreach ($mapelList as $mIdx => $mp) {
                $mpId = (int) $mp['id'];
                $exPg = $this->db->table('pengajaran')
                    ->where('school_id', $schoolId)
                    ->where('tahun_ajaran_id', $taId)
                    ->where('kelas_id', $klId)
                    ->where('mapel_id', $mpId)
                    ->get()
                    ->getRowArray();

                if ($exPg) {
                    $pengampuMap["{$klId}::{$mpId}"] = (int) $exPg['guru_id'];
                } else {
                    $assignedGuru = $guruIds[$mIdx % count($guruIds)];
                    $this->db->table('pengajaran')->insert([
                        'school_id'       => $schoolId,
                        'tahun_ajaran_id' => $taId,
                        'kelas_id'        => $klId,
                        'mapel_id'        => $mpId,
                        'guru_id'         => $assignedGuru,
                        'created_at'      => $now,
                    ]);
                    $pengampuMap["{$klId}::{$mpId}"] = $assignedGuru;
                }
            }
        }

        // 3. Deskripsi capaian kompetensi spesifik untuk 16 mata pelajaran
        $descCatalog = [
            'MTK-01' => [
                'unggul'  => 'Mencapai kompetensi dengan sangat baik dalam menyelesaikan operasi aljabar, persamaan linear, serta pemodelan soal kontekstual.',
                'tingkat' => 'Perlu peningkatan dalam ketelitian memeriksa ulang langkah pembuktian konsep fungsi dan grafik.',
            ],
            'IND-01' => [
                'unggul'  => 'Mencapai kompetensi dengan baik dalam mengidentifikasi gagasan utama teks eksposisi, struktur kalimat efektif, dan menulis tanggapan kritis.',
                'tingkat' => 'Tingkatkan ketelitian penggunaan EYD dan pengembangan argumen dalam karangan persuasif.',
            ],
            'ING-01' => [
                'unggul'  => 'Mampu memahami bacaan teks deskriptif dan naratif berbahasa Inggris serta menyusun kalimat percakapan sehari-hari dengan percaya diri.',
                'tingkat' => 'Perbanyak latihan kosakata akademik dan penggunaan tata bahasa bentuk lampau secara konsisten.',
            ],
            'MTK-02' => [
                'unggul'  => 'Menunjukkan pemahaman kuat pada konsep eksponen, logaritma, dan penalaran vektor dalam pemecahan masalah tingkat lanjut.',
                'tingkat' => 'Latih kecepatan penyelesaian soal aplikasi multi-langkah pada topik fungsi kuadrat.',
            ],
            'FIS-01' => [
                'unggul'  => 'Menguasai konsep pengukuran, besaran satuan, dan kinematika gerak lurus serta terampil menganalisis hasil praktikum laboratorium.',
                'tingkat' => 'Tingkatkan ketelitian konversi satuan dan analisis grafik hubungan kecepatan terhadap waktu.',
            ],
            'KIM-01' => [
                'unggul'  => 'Memahami struktur atom, sistem periodik unsur, serta tata nama senyawa kimia dasar dengan sangat baik.',
                'tingkat' => 'Perlu pendalaman pada penyetaraan persamaan reaksi sederhana dan perhitungan stoikiometri dasar.',
            ],
            'BIO-01' => [
                'unggul'  => 'Mampu menjelaskan keanekaragaman hayati, klasifikasi makhluk hidup, dan peran ekosistem melalui laporan observasi lapangan.',
                'tingkat' => 'Tingkatkan penguasaan istilah ilmiah pada struktur sel dan mekanisme kerja enzim.',
            ],
            'SEJ-01' => [
                'unggul'  => 'Menganalisis kronologi peristiwa sejarah Indonesia serta nilai keteladanan tokoh bangsa dengan runtut dan kritis.',
                'tingkat' => 'Kembangkan kemampuan menghubungkan latar belakang peristiwa sejarah dengan kondisi sosial masa kini.',
            ],
            'GEO-01' => [
                'unggul'  => 'Terampil membaca peta tematik, menginterpretasikan data litosfer dan atmosfer, serta memahami mitigasi bencana lingkungan.',
                'tingkat' => 'Perkuat latihan analisis fenomena keruangan menggunakan studi kasus wilayah sekitar.',
            ],
            'EKO-01' => [
                'unggul'  => 'Memahami konsep kelangkaan, perilaku konsumen dan produsen, serta mekanisme keseimbangan pasar dengan baik.',
                'tingkat' => 'Perbanyak latihan membaca kurva permintaan-penawaran dan perhitungan indeks harga sederhana.',
            ],
            'SOS-01' => [
                'unggul'  => 'Peka dalam mengamati fenomena interaksi sosial, nilai dan norma masyarakat, serta menyusun laporan observasi sosial secara objektif.',
                'tingkat' => 'Tingkatkan kedalaman analisis faktor penyebab konflik dan integrasi sosial di masyarakat.',
            ],
            'PKN-01' => [
                'unggul'  => 'Mencapai kompetensi dengan sangat baik dalam memahami nilai-nilai Pancasila, konstitusi negara, serta menerapkannya dalam sikap toleransi di sekolah.',
                'tingkat' => 'Tingkatkan partisipasi aktif dalam diskusi penyelesaian studi kasus hak dan kewajiban warga negara.',
            ],
            'PAI-01' => [
                'unggul'  => 'Mampu memahami makna ayat pilihan Al-Qur\'an, adab pergaulan mulia, serta menjalankan praktik ibadah wajib dengan tertib.',
                'tingkat' => 'Perlu konsistensi dalam penerapan hukum bacaan tajwid dan pendalaman sejarah peradaban Islam.',
            ],
            'INF-01' => [
                'unggul'  => 'Terampil menyusun algoritma pemecahan masalah, logika pemrograman dasar, serta mengolah data menggunakan spreadsheet secara efisien.',
                'tingkat' => 'Kembangkan ketelitian dalam menguji alur logika percabangan dan validasi input program.',
            ],
            'PJK-01' => [
                'unggul'  => 'Menunjukkan kebugaran jasmani yang baik, sportivitas tinggi, serta penguasaan teknik dasar permainan bola besar dan atletik.',
                'tingkat' => 'Tingkatkan konsistensi pemanasan teratur dan koordinasi gerak pada materi senam irama.',
            ],
            'SNB-01' => [
                'unggul'  => 'Kreatif dalam mengeksplorasi unsur rupa, harmoni warna, dan penyajian karya seni rupa dua dimensi maupun pertunjukan.',
                'tingkat' => 'Perdalam teknik penyusunan komposisi karya dan apresiasi terhadap karya seni nusantara.',
            ],
        ];

        // 4. Ambil seluruh siswa aktif yang sudah ditempatkan di kelas pada TA aktif
        $placedStudents = $this->db->table('penempatan_kelas pk')
            ->select('pk.siswa_id, pk.kelas_id, s.nama')
            ->join('siswa s', 's.id = pk.siswa_id AND s.school_id = pk.school_id', 'inner')
            ->where('pk.school_id', $schoolId)
            ->where('pk.tahun_ajaran_id', $taId)
            ->where('s.status', 'aktif')
            ->orderBy('pk.kelas_id', 'ASC')
            ->orderBy('s.id', 'ASC')
            ->get()
            ->getResultArray();

        $svc        = new PenilaianService($this->db);
        $allConfigs = $svc->getAllConfigsIndexed($schoolId);

        $ekskulPool = [
            [
                ['nama' => 'Pramuka', 'pred' => 'Sangat Baik', 'ket' => 'Ananda menunjukkan sikap disiplin, ceria, peduli sesama anggota, dan mampu menyelesaikan tugas kelompok dengan mandiri.'],
                ['nama' => 'Futsal', 'pred' => 'Baik', 'ket' => 'Menunjukkan antusiasme tinggi, sportivitas, serta penguasaan teknik dasar passing, control, dan kerja sama tim dengan baik.'],
            ],
            [
                ['nama' => 'Pramuka', 'pred' => 'Baik', 'ket' => 'Aktif mengikuti kegiatan kepramukaan rutin, tertib baris-berbaris, dan bertanggung jawab menjaga kerapian regu.'],
                ['nama' => 'Karya Ilmiah Remaja', 'pred' => 'Sangat Baik', 'ket' => 'Terampil menyusun kerangka penelitian sederhana serta aktif mempresentasikan gagasan ilmiah di forum klub sekolah.'],
            ],
            [
                ['nama' => 'Pencak Silat', 'pred' => 'Baik', 'ket' => 'Menguasai jurus dasar beladiri dengan koordinasi gerak yang baik serta menjunjung tinggi etika dan sportivitas.'],
                ['nama' => 'English Club', 'pred' => 'Sangat Baik', 'ket' => 'Percaya diri berlatih percakapan bahasa Inggris dan aktif berpartisipasi dalam kegiatan storytelling sekolah.'],
            ],
        ];

        $kokurikulerPool = [
            'Pada semester ini, ananda menunjukkan capaian yang sangat baik dalam penguatan profil lulusan (Kokurikuler P5), yang ditunjukkan melalui kolaborasi aktif menjaga kebersihan lingkungan, kreativitas proyek kelas, serta sikap gotong royong yang konsisten.',
            'Ananda berkembang dengan baik dalam dimensi kemandirian, bernalar kritis, dan kepedulian sosial melalui kegiatan kokurikuler bertema gaya hidup berkelanjutan dan kewirausahaan sekolah.',
        ];

        $waliNotesPool = [
            'Ananda aktif dalam pembelajaran, berani mengemukakan pendapat, dan percaya diri menyelesaikan tugas. Pertahankan semangat belajar serta terus tingkatkan ketelitian pada evaluasi.',
            'Perkembangan akademik dan karakter ananda selama semester ini sangat membanggakan. Terus jaga kedisiplinan, kebiasaan membaca, dan kerja sama dengan teman sekelas.',
        ];

        foreach ($placedStudents as $sIdx => $st) {
            $siswaId = (int) $st['siswa_id'];
            $kelasId = (int) $st['kelas_id'];

            foreach ($mapelList as $mIdx => $mp) {
                $mapelId = (int) $mp['id'];
                $kode    = (string) $mp['kode_mapel'];
                $cfg     = $svc->getEffectiveConfig($schoolId, $mapelId, $allConfigs, $mp['kkm'] !== null ? (int) $mp['kkm'] : null);
                $guruId  = $pengampuMap["{$kelasId}::{$mapelId}"] ?? $guruIds[0];

                // Variasi skor deterministik realistis (78 - 96) agar seluruh komponen terisi lengkap
                $seed     = (($sIdx * 7) + ($mIdx * 11)) % 17;
                $formatif = (float) (79 + $seed);
                $sumatif  = (float) (78 + (($seed + 3) % 18));
                $proyek   = (float) (81 + (($seed + 5) % 16));

                $calc = $svc->calculateFinalScore($formatif, $sumatif, $proyek, $cfg);

                $desc    = $descCatalog[$kode] ?? [
                    'unggul'  => 'Menguasai kompetensi inti pada mata pelajaran ' . $mp['nama_mapel'] . ' dengan baik.',
                    'tingkat' => 'Tingkatkan ketelitian dalam mengerjakan soal evaluasi.',
                ];
                $catatan = $svc->buildCombinedCatatan($desc['unggul'], $desc['tingkat'], null);

                $dataNilai = [
                    'school_id'             => $schoolId,
                    'tahun_ajaran_id'       => $taId,
                    'kelas_id'              => $kelasId,
                    'mapel_id'              => $mapelId,
                    'siswa_id'              => $siswaId,
                    'guru_id'               => $guruId,
                    'nilai_tugas'           => $formatif,
                    'nilai_uts'             => $sumatif,
                    'nilai_uas'             => $sumatif,
                    'nilai_formatif'        => $formatif,
                    'nilai_sumatif'         => $sumatif,
                    'nilai_proyek'          => $proyek,
                    'nilai_akhir'           => $calc['nilai_akhir'],
                    'predikat'              => $calc['predikat'],
                    'predikat_label'        => $calc['predikat_label'],
                    'catatan'               => $catatan,
                    'deskripsi_keunggulan'  => $desc['unggul'],
                    'deskripsi_peningkatan' => $desc['tingkat'],
                    'is_lengkap'            => 1,
                    'status_nilai'          => 'draft',
                    'updated_at'            => $now,
                ];

                $exNilai = $this->db->table('nilai_siswa')
                    ->where('school_id', $schoolId)
                    ->where('siswa_id', $siswaId)
                    ->where('mapel_id', $mapelId)
                    ->where('tahun_ajaran_id', $taId)
                    ->get()
                    ->getRowArray();

                if ($exNilai) {
                    // Hanya lengkapi jika komponen belum lengkap (tidak menimpa nilai lengkap yang sudah diubah manual)
                    if ((int) ($exNilai['is_lengkap'] ?? 0) !== 1 || $exNilai['nilai_proyek'] === null) {
                        $this->db->table('nilai_siswa')
                            ->where('id', (int) $exNilai['id'])
                            ->where('school_id', $schoolId)
                            ->update($dataNilai);
                    }
                } else {
                    $dataNilai['created_at'] = $now;
                    $this->db->table('nilai_siswa')->insert($dataNilai);
                }
            }

            // Rekap Kehadiran, Sikap, Kokurikuler, Ekstrakurikuler & Catatan Wali
            $exRecap = $this->db->table('nilai_periode_siswa')
                ->where('school_id', $schoolId)
                ->where('siswa_id', $siswaId)
                ->where('tahun_ajaran_id', $taId)
                ->get()
                ->getRowArray();

            if (! $exRecap || empty($exRecap['kokurikuler'])) {
                $eksSet = $ekskulPool[$sIdx % count($ekskulPool)];
                $recPayload = [
                    'sakit'              => $sIdx % 3,
                    'izin'               => ($sIdx + 1) % 2,
                    'tanpa_keterangan'   => 0,
                    'sikap_spiritual'    => ($sIdx % 2 === 0) ? 'Sangat Baik' : 'Baik',
                    'sikap_sosial'       => 'Sangat Baik',
                    'kokurikuler'        => $kokurikulerPool[$sIdx % count($kokurikulerPool)],
                    'catatan_wali_kelas' => $waliNotesPool[$sIdx % count($waliNotesPool)],
                    'keputusan_periode'  => '',
                    'ekstrakurikuler'    => [
                        [
                            'nama_ekskul' => $eksSet[0]['nama'],
                            'predikat'    => $eksSet[0]['pred'],
                            'keterangan'  => $eksSet[0]['ket'],
                        ],
                        [
                            'nama_ekskul' => $eksSet[1]['nama'],
                            'predikat'    => $eksSet[1]['pred'],
                            'keterangan'  => $eksSet[1]['ket'],
                        ],
                    ],
                ];
                $svc->saveSiswaPeriodeRecap($schoolId, $taId, $siswaId, $kelasId, $recPayload, 1);
            }
        }
    }
}
