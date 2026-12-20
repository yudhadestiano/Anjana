<?php

namespace App\Controllers;

class Media extends BaseController
{
    private const IMAGE_MIMES = ['image/jpeg', 'image/png', 'image/webp'];

    public function siswaFoto(int $siswaId)
    {
        return $this->servePhoto('siswa', $siswaId, 'siswa', 'uploads/siswa', '#dbeafe', '#1d4ed8');
    }

    public function guruFoto(int $guruId)
    {
        return $this->servePhoto('guru', $guruId, 'guru', 'uploads/guru/foto', '#dcfce7', '#15803d');
    }

    public function ppdbBerkas(int $docId)
    {
        $db       = \Config\Database::connect();
        $schoolId = $this->currentSchoolId();

        $doc = $db->table('ppdb_documents')
            ->where('id', $docId)
            ->where('school_id', $schoolId)
            ->get()
            ->getRowArray();

        if (! $doc) {
            return $this->response->setStatusCode(404)->setBody('Berkas PPDB tidak ditemukan.');
        }

        $fileName = basename((string) ($doc['file_path'] ?? ''));
        $filePath = WRITEPATH . 'uploads/ppdb/' . $schoolId . '/' . $fileName;

        return $this->streamPrivatePpdbFile($fileName, $filePath, (string) ($doc['nama_file_asli'] ?? $fileName), 'Berkas PPDB');
    }

    public function ppdbPembayaran(int $paymentId)
    {
        $db       = \Config\Database::connect();
        $schoolId = $this->currentSchoolId();

        $pay = $db->table('ppdb_re_registration_payments')
            ->where('id', $paymentId)
            ->where('school_id', $schoolId)
            ->get()
            ->getRowArray();

        if (! $pay || empty($pay['bukti_file_path'])) {
            return $this->response->setStatusCode(404)->setBody('Bukti pembayaran PPDB tidak ditemukan.');
        }

        $fileName = basename((string) $pay['bukti_file_path']);
        $filePath = WRITEPATH . 'uploads/ppdb/' . $schoolId . '/payments/' . $fileName;

        return $this->streamPrivatePpdbFile($fileName, $filePath, (string) ($pay['bukti_nama_asli'] ?? $fileName), 'Bukti pembayaran PPDB');
    }

    private function streamPrivatePpdbFile(string $fileName, string $filePath, string $origName, string $label)
    {
        if ($fileName === '' || ! is_file($filePath)) {
            return $this->response->setStatusCode(404)->setBody('File ' . strtolower($label) . ' tidak tersedia.');
        }

        $mime = $this->detectMime($filePath);
        if (! in_array($mime, ['application/pdf', 'image/jpeg', 'image/png'], true)) {
            return $this->response->setStatusCode(415)->setBody('Tipe file ' . strtolower($label) . ' tidak diizinkan.');
        }

        $downloadName = str_replace('"', '', basename($origName));

        return $this->response
            ->setHeader('Content-Type', $mime)
            ->setHeader('Content-Disposition', 'inline; filename="' . $downloadName . '"')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Cache-Control', 'private, max-age=600')
            ->setBody((string) file_get_contents($filePath));
    }

    public function sekolahLogo()
    {
        $db       = \Config\Database::connect();
        $schoolId = $this->currentSchoolId();
        $row      = null;

        try {
            $row = $db->table('schools')
                ->select('nama_sekolah, logo')
                ->where('id', $schoolId)
                ->get()
                ->getRowArray();
            if (! $row) {
                $row = $db->table('profil_sekolah')
                    ->select('nama_sekolah, logo')
                    ->where('school_id', $schoolId)
                    ->get()
                    ->getRowArray();
            }
        } catch (\Throwable $e) {
            $row = null;
        }

        $logoName = ! empty($row['logo']) ? basename((string) $row['logo']) : '';
        $filePath = $logoName !== '' ? resolve_tenant_upload_path($schoolId, 'sekolah', $logoName) : null;

        if ($filePath !== null && is_file($filePath)) {
            $mime = $this->detectMime($filePath);
            if (in_array($mime, self::IMAGE_MIMES, true)) {
                return $this->response
                    ->setHeader('Content-Type', $mime)
                    ->setHeader('X-Content-Type-Options', 'nosniff')
                    ->setHeader('Cache-Control', 'public, max-age=3600')
                    ->setBody((string) file_get_contents($filePath));
            }
        }

        // Fallback emblem SVG sekolah bawaan yang aman bila logo belum diunggah
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="160" height="160" viewBox="0 0 160 160">'
            . '<defs>'
            . '<linearGradient id="schBg" x1="0%" y1="0%" x2="100%" y2="100%">'
            . '<stop offset="0%" stop-color="#1d4ed8"/>'
            . '<stop offset="100%" stop-color="#0f172a"/>'
            . '</linearGradient>'
            . '</defs>'
            . '<rect width="160" height="160" rx="28" fill="url(#schBg)"/>'
            . '<path d="M80 28L128 52V62H32V52L80 28Z" fill="#ffffff"/>'
            . '<rect x="42" y="68" width="14" height="44" rx="3" fill="#dbeafe"/>'
            . '<rect x="73" y="68" width="14" height="44" rx="3" fill="#dbeafe"/>'
            . '<rect x="104" y="68" width="14" height="44" rx="3" fill="#dbeafe"/>'
            . '<rect x="28" y="116" width="104" height="12" rx="4" fill="#93c5fd"/>'
            . '</svg>';

        return $this->response
            ->setHeader('Content-Type', 'image/svg+xml')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Cache-Control', 'public, max-age=3600')
            ->setBody($svg);
    }

    public function sekolahFavicon()
    {
        $db       = \Config\Database::connect();
        $schoolId = $this->currentSchoolId();
        $row      = null;

        try {
            $row = $db->table('schools')->select('favicon')->where('id', $schoolId)->get()->getRowArray();
            if (! $row || empty($row['favicon'])) {
                $row = $db->table('profil_sekolah')->select('favicon')->where('school_id', $schoolId)->get()->getRowArray();
            }
        } catch (\Throwable $e) {
            $row = null;
        }

        $favName  = ! empty($row['favicon']) ? basename((string) $row['favicon']) : '';
        $filePath = $favName !== '' ? resolve_tenant_upload_path($schoolId, 'sekolah', $favName) : null;

        if ($filePath !== null && is_file($filePath)) {
            $mime = $this->detectMime($filePath);
            if (in_array($mime, array_merge(self::IMAGE_MIMES, ['image/x-icon', 'image/vnd.microsoft.icon']), true)) {
                return $this->response
                    ->setHeader('Content-Type', $mime)
                    ->setHeader('X-Content-Type-Options', 'nosniff')
                    ->setHeader('Cache-Control', 'public, max-age=3600')
                    ->setBody((string) file_get_contents($filePath));
            }
        }

        return $this->sekolahLogo();
    }

    public function sekolahCap()
    {
        $db       = \Config\Database::connect();
        $schoolId = $this->currentSchoolId();
        $row      = null;

        try {
            $row = $db->table('schools')
                ->select('cap_sekolah')
                ->where('id', $schoolId)
                ->get()
                ->getRowArray();
            if (! $row) {
                $row = $db->table('profil_sekolah')
                    ->select('cap_sekolah')
                    ->where('school_id', $schoolId)
                    ->get()
                    ->getRowArray();
            }
        } catch (\Throwable $e) {
            $row = null;
        }

        $capName  = ! empty($row['cap_sekolah']) ? basename((string) $row['cap_sekolah']) : '';
        $filePath = $capName !== '' ? resolve_tenant_upload_path($schoolId, 'sekolah', $capName) : null;

        if ($capName === '' || $filePath === null || ! is_file($filePath)) {
            return $this->response->setStatusCode(404)->setBody('Cap sekolah belum diunggah.');
        }

        $mime = $this->detectMime($filePath);
        if ($mime !== 'image/png') {
            return $this->response->setStatusCode(415)->setBody('Format cap sekolah tidak valid.');
        }

        return $this->response
            ->setHeader('Content-Type', 'image/png')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Cache-Control', 'private, max-age=3600')
            ->setBody((string) file_get_contents($filePath));
    }

    public function sekolahQris()
    {
        $db       = \Config\Database::connect();
        $schoolId = $this->currentSchoolId();
        $row      = null;

        try {
            $row = $db->table('schools')->select('qris_image_path')->where('id', $schoolId)->get()->getRowArray();
            if (! $row || empty($row['qris_image_path'])) {
                $row = $db->table('profil_sekolah')->select('qris_image_path')->where('school_id', $schoolId)->get()->getRowArray();
            }
        } catch (\Throwable $e) {
            $row = null;
        }

        $qrisName = ! empty($row['qris_image_path']) ? basename((string) $row['qris_image_path']) : '';
        $filePath = $qrisName !== '' ? resolve_tenant_upload_path($schoolId, 'sekolah', $qrisName) : null;

        if ($qrisName === '' || $filePath === null || ! is_file($filePath)) {
            return $this->response->setStatusCode(404)->setBody('QRIS sekolah belum diunggah.');
        }

        $mime = $this->detectMime($filePath);
        if (! in_array($mime, self::IMAGE_MIMES, true)) {
            return $this->response->setStatusCode(415)->setBody('Format gambar QRIS tidak valid.');
        }

        return $this->response
            ->setHeader('Content-Type', $mime)
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Cache-Control', 'private, max-age=3600')
            ->setBody((string) file_get_contents($filePath));
    }

    public function sppBukti(int $penerimaanId)
    {
        $db       = \Config\Database::connect();
        $schoolId = $this->currentSchoolId();
        $role     = (string) session()->get('role');
        $userId   = (int) session()->get('user_id');

        $row = $db->table('pembayaran_penerimaan')
            ->where('id', $penerimaanId)
            ->where('school_id', $schoolId)
            ->get()
            ->getRowArray();

        if (! $row || empty($row['bukti_bayar_path'])) {
            return $this->response->setStatusCode(404)->setBody('Bukti transfer SPP tidak ditemukan.');
        }

        if ($role === 'siswa') {
            $siswa = $db->table('siswa')->select('id')->where('school_id', $schoolId)->where('user_id', $userId)->get()->getRowArray();
            if (! $siswa || (int) $siswa['id'] !== (int) $row['siswa_id']) {
                return $this->response->setStatusCode(403)->setBody('Forbidden');
            }
        } elseif ($role === 'wali_murid') {
            $parent = $db->table('parents')->select('id')->where('school_id', $schoolId)->where('user_id', $userId)->get()->getRowArray();
            $child  = $parent
                ? $db->table('siswa')->select('id')->where('school_id', $schoolId)->where('parent_id', (int) $parent['id'])->where('id', (int) $row['siswa_id'])->get()->getRowArray()
                : null;
            if (! $child) {
                return $this->response->setStatusCode(403)->setBody('Forbidden');
            }
        } elseif (! in_array($role, ['admin', 'finance'], true)) {
            return $this->response->setStatusCode(403)->setBody('Forbidden');
        }

        $safeName = basename((string) $row['bukti_bayar_path']);
        $filePath = resolve_tenant_upload_path($schoolId, 'spp_bukti', $safeName);
        if ($safeName === '' || $filePath === null || ! is_file($filePath)) {
            return $this->response->setStatusCode(404)->setBody('Berkas bukti bayar tidak tersedia di server.');
        }

        $mime = $this->detectMime($filePath);
        if (! in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'], true)) {
            return $this->response->setStatusCode(415)->setBody('Format bukti bayar tidak didukung.');
        }

        return $this->response
            ->setHeader('Content-Type', $mime)
            ->setHeader('Content-Disposition', 'inline; filename="' . $safeName . '"')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Cache-Control', 'private, max-age=600')
            ->setBody((string) file_get_contents($filePath));
    }

    public function izinSiswa(int $izinId)
    {
        $db       = \Config\Database::connect();
        $schoolId = $this->currentSchoolId();
        $role     = (string) session()->get('role');
        $userId   = (int) session()->get('user_id');

        if (! $db->tableExists('presensi_siswa_izin')) {
            return $this->response->setStatusCode(404)->setBody('Berkas izin tidak ditemukan.');
        }

        $row = $db->table('presensi_siswa_izin')
            ->where('id', $izinId)
            ->where('school_id', $schoolId)
            ->get()
            ->getRowArray();

        if (! $row || empty($row['lampiran_path'])) {
            return $this->response->setStatusCode(404)->setBody('Lampiran izin siswa tidak ditemukan.');
        }

        if ($role === 'siswa') {
            $siswa = $db->table('siswa')->select('id')->where('school_id', $schoolId)->where('user_id', $userId)->get()->getRowArray();
            if (! $siswa || (int) $siswa['id'] !== (int) $row['siswa_id']) {
                return $this->response->setStatusCode(403)->setBody('Forbidden');
            }
        } elseif ($role === 'wali_murid') {
            $parent = $db->table('parents')->select('id')->where('school_id', $schoolId)->where('user_id', $userId)->get()->getRowArray();
            $child  = $parent
                ? $db->table('siswa')->select('id')->where('school_id', $schoolId)->where('parent_id', (int) $parent['id'])->where('id', (int) $row['siswa_id'])->get()->getRowArray()
                : null;
            if (! $child) {
                return $this->response->setStatusCode(403)->setBody('Forbidden');
            }
        } elseif (! in_array($role, ['admin', 'guru', 'guru_bk', 'kepala_sekolah', 'yayasan'], true)) {
            return $this->response->setStatusCode(403)->setBody('Forbidden');
        }

        $safeName = basename((string) $row['lampiran_path']);
        $filePath = resolve_tenant_upload_path($schoolId, 'izin_siswa', $safeName);
        if ($safeName === '' || $filePath === null || ! is_file($filePath)) {
            return $this->response->setStatusCode(404)->setBody('File lampiran izin tidak ditemukan.');
        }

        $mime = $this->detectMime($filePath);
        if (! in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'], true)) {
            return $this->response->setStatusCode(415)->setBody('Format lampiran izin tidak valid.');
        }

        return $this->response
            ->setHeader('Content-Type', $mime)
            ->setHeader('Content-Disposition', 'inline; filename="' . $safeName . '"')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Cache-Control', 'private, max-age=600')
            ->setBody((string) file_get_contents($filePath));
    }

    public function guruTtd(int $guruId)
    {
        $db       = \Config\Database::connect();
        $schoolId = $this->currentSchoolId();
        $role     = (string) session()->get('role');

        if ($role === 'guru' && ! $this->isOwnProfile($db, 'guru', $guruId, $schoolId)) {
            return $this->response->setStatusCode(403)->setBody('Forbidden');
        }

        $guru = $db->table('guru')
            ->select('id, ttd_digital')
            ->where('id', $guruId)
            ->where('school_id', $schoolId)
            ->get()
            ->getRowArray();

        if (! $guru || empty($guru['ttd_digital'])) {
            return $this->response->setStatusCode(404)->setBody('Tanda tangan digital tidak ditemukan.');
        }

        $safeName = basename((string) $guru['ttd_digital']);
        $filePath = resolve_tenant_upload_path($schoolId, 'guru/ttd', $safeName);
        if ($filePath === null || ! is_file($filePath)) {
            return $this->response->setStatusCode(404)->setBody('Tanda tangan digital tidak ditemukan.');
        }

        $mime = $this->detectMime($filePath);
        if (! in_array($mime, self::IMAGE_MIMES, true)) {
            return $this->response->setStatusCode(415)->setBody('Format tanda tangan tidak valid.');
        }

        return $this->response
            ->setHeader('Content-Type', $mime)
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Cache-Control', 'private, max-age=3600')
            ->setBody((string) file_get_contents($filePath));
    }

    public function guruCv(int $guruId)
    {
        $db       = \Config\Database::connect();
        $schoolId = $this->currentSchoolId();
        $role     = (string) session()->get('role');

        if ($role === 'guru' && ! $this->isOwnProfile($db, 'guru', $guruId, $schoolId)) {
            return $this->response->setStatusCode(403)->setBody('Forbidden');
        }

        $guru = $db->table('guru')
            ->select('id, nama, cv_file')
            ->where('id', $guruId)
            ->where('school_id', $schoolId)
            ->get()
            ->getRowArray();

        if (! $guru || empty($guru['cv_file'])) {
            return $this->response->setStatusCode(404)->setBody('Berkas CV tidak ditemukan.');
        }

        $safeName = basename((string) $guru['cv_file']);
        $filePath = resolve_tenant_upload_path($schoolId, 'guru/cv', $safeName);
        if ($filePath === null || ! is_file($filePath)) {
            return $this->response->setStatusCode(404)->setBody('Berkas CV tidak ditemukan.');
        }

        $mime = $this->detectMime($filePath);
        if ($mime !== 'application/pdf') {
            return $this->response->setStatusCode(415)->setBody('Format berkas tidak valid.');
        }

        $downloadName = 'CV_' . preg_replace('/[^a-zA-Z0-9_-]+/', '_', (string) $guru['nama']) . '.pdf';

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'inline; filename="' . $downloadName . '"')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Cache-Control', 'private, max-age=3600')
            ->setBody((string) file_get_contents($filePath));
    }

    private function servePhoto(
        string $table,
        int $recordId,
        string $ownerRole,
        string $subDir,
        string $avatarBg,
        string $avatarFg
    ) {
        $db       = \Config\Database::connect();
        $schoolId = $this->currentSchoolId();
        $role     = (string) session()->get('role');

        // Anti-IDOR & Anti-Cross-Tenant: owner hanya boleh foto miliknya, admin/finance terbatas di school_id-nya
        if ($role === $ownerRole && ! $this->isOwnProfile($db, $table, $recordId, $schoolId)) {
            return $this->response->setStatusCode(403)->setBody('Forbidden');
        }

        $row = $db->table($table)
            ->select('id, nama, foto')
            ->where('id', $recordId)
            ->where('school_id', $schoolId)
            ->get()
            ->getRowArray();

        if (! $row) {
            return $this->response->setStatusCode(404);
        }

        $fotoName = ! empty($row['foto']) ? basename((string) $row['foto']) : '';
        $relDir   = preg_replace('#^uploads/#', '', trim($subDir, '/')) ?? $subDir;
        $filePath = $fotoName !== '' ? resolve_tenant_upload_path($schoolId, $relDir, $fotoName) : null;

        if ($filePath !== null && is_file($filePath)) {
            $mime = $this->detectMime($filePath);
            if (in_array($mime, self::IMAGE_MIMES, true)) {
                return $this->response
                    ->setHeader('Content-Type', $mime)
                    ->setHeader('X-Content-Type-Options', 'nosniff')
                    ->setHeader('Cache-Control', 'private, max-age=3600')
                    ->setBody((string) file_get_contents($filePath));
            }
        }

        $initials = $this->extractInitials((string) ($row['nama'] ?? 'U'));
        $svg      = '<svg xmlns="http://www.w3.org/2000/svg" width="160" height="160" viewBox="0 0 160 160">'
            . '<rect width="160" height="160" rx="16" fill="' . $avatarBg . '"/>'
            . '<text x="80" y="92" text-anchor="middle" font-family="Segoe UI, sans-serif" font-size="54" font-weight="700" fill="' . $avatarFg . '">'
            . htmlspecialchars($initials, ENT_XML1 | ENT_QUOTES, 'UTF-8')
            . '</text></svg>';

        return $this->response
            ->setHeader('Content-Type', 'image/svg+xml')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setBody($svg);
    }

    private function isOwnProfile($db, string $table, int $recordId, int $schoolId): bool
    {
        $own = $db->table($table)
            ->select('id')
            ->where('user_id', (int) session()->get('user_id'))
            ->where('school_id', $schoolId)
            ->get()
            ->getRowArray();

        return $own && (int) $own['id'] === $recordId;
    }

    private function detectMime(string $filePath): string
    {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime  = $finfo ? (string) finfo_file($finfo, $filePath) : '';
        if ($finfo) {
            finfo_close($finfo);
        }

        return $mime;
    }

    private function extractInitials(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name)) ?: [];
        $out   = '';
        foreach (array_slice($parts, 0, 2) as $p) {
            if ($p !== '') {
                $out .= strtoupper(substr($p, 0, 1));
            }
        }

        return $out !== '' ? $out : 'U';
    }
}
