<?php

namespace App\Controllers\Guru;

use App\Controllers\BaseController;
use App\Libraries\ActivityAuditService;

class Presensi extends BaseController
{
    public function index()
    {
        $db       = \Config\Database::connect();
        $userId   = (int) session()->get('user_id');
        $schoolId = $this->currentSchoolId();

        $guru = $db->table('guru')
            ->where('user_id', $userId)
            ->where('school_id', $schoolId)
            ->get()
            ->getRowArray();

        if (! $guru) {
            return redirect()->to(site_url('guru/dashboard'))->with('error', 'Profil guru tidak ditemukan untuk akun Anda.');
        }

        $school = $db->table('schools')->where('id', $schoolId)->get()->getRowArray() ?: [];
        $today  = date('Y-m-d');
        $bulan  = max(1, min(12, (int) ($this->request->getGet('bulan') ?? date('n'))));
        $tahun  = max(2020, min(2100, (int) ($this->request->getGet('tahun') ?? date('Y'))));
        $guruId = (int) $guru['id'];

        $todayRow = $db->table('presensi_guru')
            ->where('school_id', $schoolId)
            ->where('guru_id', $guruId)
            ->where('tanggal', $today)
            ->get()
            ->getRowArray();

        $startDate = sprintf('%04d-%02d-01', $tahun, $bulan);
        $endDate   = date('Y-m-t', strtotime($startDate));

        $history = $db->table('presensi_guru')
            ->where('school_id', $schoolId)
            ->where('guru_id', $guruId)
            ->where('tanggal >=', $startDate)
            ->where('tanggal <=', $endDate)
            ->orderBy('tanggal', 'DESC')
            ->get()
            ->getResultArray();

        $izinList = $db->table('presensi_guru_izin')
            ->where('school_id', $schoolId)
            ->where('guru_id', $guruId)
            ->orderBy('id', 'DESC')
            ->limit(15)
            ->get()
            ->getResultArray();

        $summary = ['hadir' => 0, 'terlambat' => 0, 'izin' => 0, 'sakit' => 0, 'dinas_luar' => 0];
        foreach ($history as $h) {
            $st = (string) ($h['status'] ?? '');
            if (isset($summary[$st])) {
                $summary[$st]++;
            }
        }

        return view('guru/presensi/index', [
            'title'      => 'Presensi Lokasi Guru (GPS)',
            'activeMenu' => 'presensi',
            'guru'       => $guru,
            'school'     => $school,
            'today'      => $today,
            'todayRow'   => $todayRow,
            'history'    => $history,
            'izinList'   => $izinList,
            'summary'    => $summary,
            'bulan'      => $bulan,
            'tahun'      => $tahun,
        ]);
    }

    public function clock()
    {
        $db       = \Config\Database::connect();
        $userId   = (int) session()->get('user_id');
        $schoolId = $this->currentSchoolId();

        $guru = $db->table('guru')->where('user_id', $userId)->where('school_id', $schoolId)->get()->getRowArray();
        if (! $guru) {
            return redirect()->to(site_url('guru/presensi'))->with('error', 'Profil guru tidak ditemukan.');
        }

        $school = $db->table('schools')->where('id', $schoolId)->get()->getRowArray() ?: [];
        if ($school['latitude'] === null || $school['longitude'] === null) {
            return redirect()->to(site_url('guru/presensi'))->with('error', 'Koordinat lokasi sekolah belum diatur oleh Admin di menu Profil Sekolah.');
        }

        $mode       = (string) ($this->request->getPost('mode') ?? 'checkin');
        $latRaw     = trim((string) ($this->request->getPost('latitude') ?? ''));
        $lngRaw     = trim((string) ($this->request->getPost('longitude') ?? ''));
        $accRaw     = trim((string) ($this->request->getPost('accuracy') ?? ''));
        $mockFlag   = $this->request->getPost('is_mock_detected') === '1';

        if (! is_numeric($latRaw) || ! is_numeric($lngRaw)) {
            return redirect()->to(site_url('guru/presensi'))->with('error', 'Koordinat GPS tidak terbaca. Pastikan izin lokasi browser aktif.');
        }

        $lat = (float) $latRaw;
        $lng = (float) $lngRaw;
        $acc = is_numeric($accRaw) ? (int) round((float) $accRaw) : null;

        if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180 || (abs($lat) < 0.0001 && abs($lng) < 0.0001)) {
            return redirect()->to(site_url('guru/presensi'))->with('error', 'Koordinat GPS tidak valid.');
        }

        $schoolLat    = (float) $school['latitude'];
        $schoolLng    = (float) $school['longitude'];
        $maxRadius    = max(25, (int) ($school['radius_meter'] ?? 150));
        $distanceM    = (int) round(self::haversineMeters($schoolLat, $schoolLng, $lat, $lng));

        // Heuristik deteksi lokasi palsu (mock location)
        $suspicious       = false;
        $suspiciousReason = [];
        if ($mockFlag) {
            $suspicious         = true;
            $suspiciousReason[] = 'Flag mock/anomali terdeteksi pada perangkat';
        }
        if ($acc !== null && ($acc === 0 || $acc > 1000)) {
            $suspicious         = true;
            $suspiciousReason[] = 'Akurasi GPS mencurigakan (' . $acc . ' m)';
        }

        if ($distanceM > $maxRadius) {
            return redirect()->to(site_url('guru/presensi'))
                ->with('error', "Di luar area sekolah! Jarak Anda {$distanceM} meter dari titik sekolah (batas radius {$maxRadius} m). Gunakan pengajuan Dinas Luar / Izin jika bertugas di luar lokasi.");
        }

        $today  = date('Y-m-d');
        $now    = date('Y-m-d H:i:s');
        $guruId = (int) $guru['id'];

        $existing = $db->table('presensi_guru')
            ->where('school_id', $schoolId)
            ->where('guru_id', $guruId)
            ->where('tanggal', $today)
            ->get()
            ->getRowArray();

        if ($mode === 'checkout') {
            if (! $existing || empty($existing['jam_masuk'])) {
                return redirect()->to(site_url('guru/presensi'))->with('error', 'Anda belum melakukan Absen Masuk hari ini.');
            }
            if (! empty($existing['jam_pulang'])) {
                return redirect()->to(site_url('guru/presensi'))->with('error', 'Absen Pulang hari ini sudah tercatat.');
            }

            $db->table('presensi_guru')
                ->where('id', (int) $existing['id'])
                ->where('school_id', $schoolId)
                ->update([
                    'jam_pulang'             => $now,
                    'lat_pulang'             => $lat,
                    'lng_pulang'             => $lng,
                    'jarak_pulang_meter'     => $distanceM,
                    'akurasi_pulang_meter'   => $acc,
                    'is_suspicious_location' => ($suspicious || ! empty($existing['is_suspicious_location'])) ? 1 : 0,
                    'suspicious_reason'      => $suspiciousReason !== [] ? implode('; ', $suspiciousReason) : ($existing['suspicious_reason'] ?? null),
                    'updated_at'             => $now,
                ]);

            ActivityAuditService::log($schoolId, 'presensi_guru', 'presensi_guru', (int) $existing['id'], 'checkout', 'Absen pulang guru ' . $guru['nama'] . ' (' . $distanceM . ' m)', null, ['jarak_m' => $distanceM], $userId, 'guru', $db);

            return redirect()->to(site_url('guru/presensi'))
                ->with('success', "Absen Pulang berhasil dicatat pada " . date('H:i') . " (jarak {$distanceM} m dari sekolah).");
        }

        if ($existing && ! empty($existing['jam_masuk'])) {
            return redirect()->to(site_url('guru/presensi'))->with('error', 'Absen Masuk hari ini sudah tercatat pada ' . substr((string) $existing['jam_masuk'], 11, 5) . '.');
        }

        $cutoffTime = trim((string) ($school['jam_masuk_guru'] ?? '07:00'));
        $status     = date('H:i') > $cutoffTime ? 'terlambat' : 'hadir';

        $payload = [
            'school_id'              => $schoolId,
            'guru_id'                => $guruId,
            'tanggal'                => $today,
            'jam_masuk'              => $now,
            'lat_masuk'              => $lat,
            'lng_masuk'              => $lng,
            'jarak_masuk_meter'      => $distanceM,
            'akurasi_masuk_meter'    => $acc,
            'status'                 => $status,
            'is_suspicious_location' => $suspicious ? 1 : 0,
            'suspicious_reason'      => $suspiciousReason !== [] ? implode('; ', $suspiciousReason) : null,
            'updated_at'             => $now,
        ];

        if ($existing) {
            $db->table('presensi_guru')->where('id', (int) $existing['id'])->where('school_id', $schoolId)->update($payload);
            $recId = (int) $existing['id'];
        } else {
            $payload['created_at'] = $now;
            $db->table('presensi_guru')->insert($payload);
            $recId = (int) $db->insertID();
        }

        ActivityAuditService::log($schoolId, 'presensi_guru', 'presensi_guru', $recId, 'checkin', 'Absen masuk guru ' . $guru['nama'] . ' (' . $status . ', ' . $distanceM . ' m)', null, ['status' => $status, 'jarak_m' => $distanceM, 'suspicious' => $suspicious], $userId, 'guru', $db);

        return redirect()->to(site_url('guru/presensi'))
            ->with('success', 'Absen Masuk tercatat (' . strtoupper($status) . ') pada ' . date('H:i') . " — jarak {$distanceM} m dari titik sekolah.");
    }

    public function requestLeave()
    {
        $db       = \Config\Database::connect();
        $userId   = (int) session()->get('user_id');
        $schoolId = $this->currentSchoolId();

        $guru = $db->table('guru')->where('user_id', $userId)->where('school_id', $schoolId)->get()->getRowArray();
        if (! $guru) {
            return redirect()->to(site_url('guru/presensi'))->with('error', 'Profil guru tidak ditemukan.');
        }

        $jenis   = (string) ($this->request->getPost('jenis') ?? 'izin');
        $mulai   = trim((string) ($this->request->getPost('tanggal_mulai') ?? ''));
        $selesai = trim((string) ($this->request->getPost('tanggal_selesai') ?? ''));
        $alasan  = trim((string) ($this->request->getPost('alasan') ?? ''));

        if (! in_array($jenis, ['izin', 'sakit', 'dinas_luar'], true)) {
            return redirect()->back()->with('error', 'Jenis pengajuan tidak valid.');
        }
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $mulai) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $selesai) || $selesai < $mulai) {
            return redirect()->back()->with('error', 'Rentang tanggal mulai dan selesai tidak valid.');
        }
        if (mb_strlen($alasan) < 5) {
            return redirect()->back()->with('error', 'Tuliskan alasan/keterangan pengajuan (minimal 5 karakter).');
        }

        $lampiranName = null;
        $file         = $this->request->getFile('lampiran');
        if ($file && $file->getError() !== UPLOAD_ERR_NO_FILE) {
            $ext = strtolower((string) $file->getClientExtension());
            if (! in_array($ext, ['pdf', 'jpg', 'jpeg', 'png'], true) || $file->getSize() > 2 * 1024 * 1024) {
                return redirect()->back()->with('error', 'Lampiran surat izin/tugas harus PDF/JPG/PNG maksimal 2 MB.');
            }
            $dir = WRITEPATH . 'uploads/' . $schoolId . '/presensi';
            if (! is_dir($dir) && ! mkdir($dir, 0755, true) && ! is_dir($dir)) {
                return redirect()->back()->with('error', 'Gagal menyiapkan direktori lampiran presensi.');
            }
            $lampiranName = 'izin_' . $file->getRandomName();
            $file->move($dir, $lampiranName);
        }

        $now = date('Y-m-d H:i:s');
        $db->table('presensi_guru_izin')->insert([
            'school_id'       => $schoolId,
            'guru_id'         => (int) $guru['id'],
            'jenis'           => $jenis,
            'tanggal_mulai'   => $mulai,
            'tanggal_selesai' => $selesai,
            'alasan'          => $alasan,
            'lampiran_path'   => $lampiranName,
            'status'          => 'pending',
            'created_at'      => $now,
            'updated_at'      => $now,
        ]);

        return redirect()->to(site_url('guru/presensi'))
            ->with('success', 'Pengajuan ' . strtoupper(str_replace('_', ' ', $jenis)) . " ({$mulai} s.d. {$selesai}) berhasil dikirim untuk disetujui.");
    }

    public static function haversineMeters(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371000.0;
        $dLat        = deg2rad($lat2 - $lat1);
        $dLon        = deg2rad($lon2 - $lon1);
        $a           = sin($dLat / 2) * sin($dLat / 2)
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) * sin($dLon / 2);
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $earthRadius * $c;
    }
}
