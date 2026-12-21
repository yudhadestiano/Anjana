<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Sinkronisasi data paket publik (3 kartu bersih: Trial 14 Hari, Sekolah Hemat Rp 50rb/bln kuota 500 siswa/50 guru,
 * dan Pro Unlimited Rp 99rb/bln) serta perbaikan deskripsi CMS fitur landing page untuk peluncuran.
 */
class SyncPlansAndCmsForLaunch extends Migration
{
    public function up()
    {
        $now = date('Y-m-d H:i:s');

        if ($this->db->tableExists('plans')) {
            // Sembunyikan kartu Demo Sandbox dari grid paket berbayar (dialihkan ke tombol Coba Demo 8 Role di Hero)
            $this->db->table('plans')
                ->where('code', 'trial')
                ->update([
                    'is_public'  => 0,
                    'updated_at' => $now,
                ]);

            // Selaraskan kuota Sekolah Hemat Rp 50rb/bln -> 500 Siswa & 50 Guru sesuai Kalkulator ROI, FAQ & Proposal
            $this->db->table('plans')
                ->where('code', 'hemat')
                ->update([
                    'max_students'  => 500,
                    'max_teachers'  => 50,
                    'features_text' => implode("\n", [
                        'Semua modul inti: Akademik, Jadwal & PPDB',
                        'Maksimal 500 Siswa & 50 Guru Aktif',
                        '8 Peran: Admin, Kepsek/Yayasan, Finance, PPDB, Guru, BK, Wali & Siswa',
                        'SPP QRIS 0% Fee, Kuitansi Resmi, Tagih WA & Slip Gaji A4',
                        'Presensi QR Kamera, Izin Online Ortu, Kartu Pelajar & Kartu Ujian',
                        'Rapor KKTP A4, Leger Nilai, Cetak Massal 1 Kelas & Surat TU A4',
                    ]),
                    'updated_at' => $now,
                ]);

            $this->db->table('plans')
                ->where('code', 'pro')
                ->update([
                    'features_text' => implode("\n", [
                        'Semua fitur Paket Sekolah Hemat (lengkap 8 peran)',
                        'Siswa & Guru Unlimited (Tanpa Batas Kuota)',
                        'Laporan Eksekutif Yayasan A4 & Arus Kas Bendahara CSV/PDF',
                        'Portal Khusus Guru BK Privat + Radar Alpa & Surat Panggilan A4',
                        'Audit Trail Penuh & Backup Data Format Dapodik (UU PDP)',
                        'Prioritas Pendampingan Migrasi Excel Sekolah',
                    ]),
                    'updated_at' => $now,
                ]);
        }

        if ($this->db->tableExists('cms_items')) {
            $cardUpdates = [
                'PPDB Online & Konversi NIS' => 'Atur biaya formulir per gelombang, terima upload berkas, verifikasi bukti transfer, dan pantau cicilan uang gedung hingga konversi otomatis jadi siswa aktif ber-NIS.',
                'SPP QRIS 0% Fee & Tagih WA' => 'Kelola tagihan SPP & arus kas, cetak kuitansi resmi & slip gaji guru A4, terima upload bukti transfer wali murid, serta kirim tagihan WhatsApp 1-klik 0% fee.',
                'Presensi QR & Kartu Pelajar' => 'Cetak Kartu Pelajar QR & Kartu Ujian (cek bebas tunggakan SPP), scan absen lewat kamera HP, serta terima pengajuan izin/sakit online wali langsung masuk rekap bulanan.',
                'Rapor KKTP A4 & TTD Digital' => 'Input nilai Kurikulum Merdeka, susun Leger Nilai & Peringkat otomatis, lalu cetak Rapor PDF A4 massal 1 kelas lengkap dengan cap PNG & TTD digital guru.',
                'Jurnal Guru & Jadwal Anti-Bentrok' => 'Susun jadwal Senin–Jumat anti-bentrok, pantau jurnal mengajar & presensi GPS guru (ekspor CSV/A4), serta pisahkan Portal Guru BK privat dari Guru Mapel.',
                'PWA Sekolah & Ekspor Dapodik' => 'Pasang portal berlogo sekolah di HP untuk 8 peran (termasuk Kepsek/Yayasan, Wali & Siswa), dilengkapi generator Surat Aktif/Mutasi A4 & backup UU PDP.',
            ];

            foreach ($cardUpdates as $title => $desc) {
                $this->db->table('cms_items')
                    ->where('section_key', 'fitur_cards')
                    ->where('title', $title)
                    ->update([
                        'description' => $desc,
                        'updated_at'  => $now,
                    ]);
            }
        }
    }

    public function down()
    {
        $now = date('Y-m-d H:i:s');

        if ($this->db->tableExists('plans')) {
            $this->db->table('plans')->where('code', 'trial')->update(['is_public' => 1, 'updated_at' => $now]);
            $this->db->table('plans')->where('code', 'hemat')->update([
                'max_students' => 250,
                'max_teachers' => 25,
                'updated_at'   => $now,
            ]);
        }
    }
}
