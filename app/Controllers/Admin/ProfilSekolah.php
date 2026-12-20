<?php

namespace App\Controllers\Admin;

use App\Libraries\ActivityAuditService;
use App\Libraries\SubscriptionService;

class ProfilSekolah extends BaseAdminController
{
    private const ALLOWED_MIMES = ['image/jpeg', 'image/png', 'image/webp'];

    private function uploadDir(): string
    {
        return WRITEPATH . 'uploads/' . $this->schoolId . '/sekolah';
    }

    public function index()
    {
        $profil          = profil_sekolah(true);
        $tahunAjaranList = $this->db->table('tahun_ajaran')
            ->where('school_id', $this->schoolId)
            ->orderBy('is_aktif', 'DESC')
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();
        $tahunAktif = $this->getActiveTahunAjaran();

        $auditLogs = [];
        if ($this->db->tableExists('activity_audit_logs')) {
            $auditLogs = $this->db->table('activity_audit_logs')
                ->where('school_id', $this->schoolId)
                ->orderBy('id', 'DESC')
                ->limit(25)
                ->get()
                ->getResultArray();
        }

        return view('admin/profil_sekolah/index', [
            'title'           => 'Pengaturan Dasar & Profil Sekolah',
            'activeMenu'      => 'profil-sekolah',
            'profil'          => $profil,
            'tahunAjaranList' => $tahunAjaranList,
            'tahunAktif'      => $tahunAktif,
            'subscription'    => SubscriptionService::evaluate($profil),
            'auditLogs'       => $auditLogs,
        ]);
    }

    public function update()
    {
        $rules = [
            'nama_sekolah'          => 'required|max_length[150]',
            'jenjang'               => 'permit_empty|in_list[TK,SD,SMP,SMA,SMK,Lainnya]',
            'tahun_ajaran_aktif_id' => 'permit_empty|is_natural_no_zero',
            'alamat_sekolah'        => 'permit_empty|max_length[1000]',
            'no_telp'        => [
                'rules'  => 'permit_empty|max_length[30]|regex_match[/^[0-9+\-\s()]*$/]',
                'errors' => [
                    'regex_match' => 'No. telp sekolah hanya boleh berisi angka, spasi, +, -, dan tanda kurung.',
                ],
            ],
            'email_sekolah'  => [
                'rules'  => 'permit_empty|valid_email|max_length[120]',
                'errors' => [
                    'valid_email' => 'Format email sekolah tidak valid.',
                ],
            ],
            'latitude'              => 'permit_empty|decimal',
            'longitude'             => 'permit_empty|decimal',
            'radius_meter'          => 'permit_empty|is_natural_no_zero|less_than_equal_to[5000]',
            'jam_masuk_guru'        => 'permit_empty|regex_match[/^([01]\d|2[0-3]):[0-5]\d$/]',
            'jam_pulang_guru'       => 'permit_empty|regex_match[/^([01]\d|2[0-3]):[0-5]\d$/]',
            'login_judul_hero'      => 'permit_empty|max_length[120]',
            'login_deskripsi_hero'  => 'permit_empty|max_length[1000]',
            'login_footer'          => 'permit_empty|max_length[150]',
            'login_judul_form'      => 'permit_empty|max_length[100]',
            'login_subjudul_form'   => 'permit_empty|max_length[220]',
            'login_teks_tombol'     => 'permit_empty|max_length[50]',
            'login_catatan_bantuan' => 'permit_empty|max_length[220]',
            'warna_tema'            => 'permit_empty|regex_match[/^#[0-9a-fA-F]{6}$/]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $namaSekolah         = trim((string) $this->request->getPost('nama_sekolah'));
        $jenjang             = (string) ($this->request->getPost('jenjang') ?? 'SMA');
        $tahunAjaranAktifId  = (int) ($this->request->getPost('tahun_ajaran_aktif_id') ?? 0);
        $alamatSekolah       = trim((string) $this->request->getPost('alamat_sekolah'));
        $noTelp              = trim((string) $this->request->getPost('no_telp'));
        $emailSekolah        = trim((string) $this->request->getPost('email_sekolah'));
        $latRaw              = trim((string) ($this->request->getPost('latitude') ?? ''));
        $lngRaw              = trim((string) ($this->request->getPost('longitude') ?? ''));
        $radiusMeter         = max(25, min(5000, (int) ($this->request->getPost('radius_meter') ?: 150)));
        $jamMasukGuru        = trim((string) ($this->request->getPost('jam_masuk_guru') ?: '07:00'));
        $jamPulangGuru       = trim((string) ($this->request->getPost('jam_pulang_guru') ?: '15:00'));
        $loginJudulHero      = trim((string) $this->request->getPost('login_judul_hero'));
        $loginDeskripsiHero  = trim((string) $this->request->getPost('login_deskripsi_hero'));
        $loginFooter         = trim((string) $this->request->getPost('login_footer'));
        $loginJudulForm      = trim((string) $this->request->getPost('login_judul_form'));
        $loginSubjudulForm   = trim((string) $this->request->getPost('login_subjudul_form'));
        $loginTeksTombol     = trim((string) $this->request->getPost('login_teks_tombol'));
        $loginCatatanBantuan = trim((string) $this->request->getPost('login_catatan_bantuan'));
        $warnaTema           = trim((string) ($this->request->getPost('warna_tema') ?? ''));
        if (preg_match('/^#[0-9a-fA-F]{6}$/', $warnaTema) !== 1) {
            $warnaTema = '#19377D';
        }

        if ($namaSekolah === '') {
            return redirect()->back()->withInput()->with('error', 'Nama sekolah wajib diisi.');
        }

        $lat = $latRaw !== '' ? (float) $latRaw : null;
        $lng = $lngRaw !== '' ? (float) $lngRaw : null;
        if (($lat !== null && ($lat < -90 || $lat > 90)) || ($lng !== null && ($lng < -180 || $lng > 180))) {
            return redirect()->back()->withInput()->with('error', 'Koordinat Latitude (-90..90) atau Longitude (-180..180) tidak valid.');
        }

        if ($tahunAjaranAktifId > 0 && ! $this->existsOwned('tahun_ajaran', $tahunAjaranAktifId)) {
            return redirect()->back()->withInput()->with('error', 'Tahun ajaran yang dipilih tidak valid untuk sekolah ini.');
        }

        $logoUpload = $this->handleLogoUpload('logo', 'logo sekolah');
        if (! $logoUpload['ok']) {
            return redirect()->back()->withInput()->with('error', $logoUpload['message']);
        }

        $faviconUpload = $this->handleLogoUpload('favicon', 'favicon sekolah', 'fav_');
        if (! $faviconUpload['ok']) {
            $this->removeLogoFile($logoUpload['filename']);

            return redirect()->back()->withInput()->with('error', $faviconUpload['message']);
        }

        $capUpload = $this->handleCapUpload();
        if (! $capUpload['ok']) {
            $this->removeLogoFile($logoUpload['filename']);
            $this->removeLogoFile($faviconUpload['filename']);

            return redirect()->back()->withInput()->with('error', $capUpload['message']);
        }

        $qrisUpload = $this->handleLogoUpload('qris_image', 'gambar QRIS sekolah', 'qris_');
        if (! $qrisUpload['ok']) {
            $this->removeLogoFile($logoUpload['filename']);
            $this->removeLogoFile($faviconUpload['filename']);
            $this->removeLogoFile($capUpload['filename']);

            return redirect()->back()->withInput()->with('error', $qrisUpload['message']);
        }

        $existing   = $this->db->table('schools')->where('id', $this->schoolId)->get()->getRowArray();
        $oldLogo    = $existing['logo'] ?? null;
        $oldFavicon = $existing['favicon'] ?? null;
        $oldCap     = $existing['cap_sekolah'] ?? null;
        $oldQris    = $existing['qris_image_path'] ?? null;
        $jenjang    = trim((string) $this->request->getPost('jenjang')) !== ''
            ? trim((string) $this->request->getPost('jenjang'))
            : (string) ($existing['jenjang'] ?? 'SMA');

        $bankNama     = mb_substr(trim((string) ($this->request->getPost('bank_nama') ?? '')), 0, 80);
        $bankRekening = mb_substr(trim((string) ($this->request->getPost('bank_rekening') ?? '')), 0, 60);
        $bankAtasNama = mb_substr(trim((string) ($this->request->getPost('bank_atas_nama') ?? '')), 0, 120);

        $payload = [
            'nama_sekolah'          => $namaSekolah,
            'jenjang'               => $jenjang,
            'alamat_sekolah'        => $alamatSekolah !== '' ? $alamatSekolah : null,
            'no_telp'               => $noTelp !== '' ? $noTelp : null,
            'email_sekolah'         => $emailSekolah !== '' ? $emailSekolah : null,
            'logo'                  => $logoUpload['filename'] ?? $oldLogo,
            'favicon'               => $faviconUpload['filename'] ?? $oldFavicon,
            'cap_sekolah'           => $capUpload['filename'] ?? $oldCap,
            'qris_image_path'       => $qrisUpload['filename'] ?? $oldQris,
            'bank_nama'             => $bankNama !== '' ? $bankNama : null,
            'bank_rekening'         => $bankRekening !== '' ? $bankRekening : null,
            'bank_atas_nama'        => $bankAtasNama !== '' ? $bankAtasNama : null,
            'latitude'              => $lat,
            'longitude'             => $lng,
            'radius_meter'          => $radiusMeter,
            'jam_masuk_guru'        => $jamMasukGuru,
            'jam_pulang_guru'       => $jamPulangGuru,
            'warna_tema'            => $warnaTema,
            'login_judul_hero'      => $loginJudulHero !== '' ? $loginJudulHero : null,
            'login_deskripsi_hero'  => $loginDeskripsiHero !== '' ? $loginDeskripsiHero : null,
            'login_footer'          => $loginFooter !== '' ? $loginFooter : null,
            'login_judul_form'      => $loginJudulForm !== '' ? $loginJudulForm : null,
            'login_subjudul_form'   => $loginSubjudulForm !== '' ? $loginSubjudulForm : null,
            'login_teks_tombol'     => $loginTeksTombol !== '' ? $loginTeksTombol : null,
            'login_catatan_bantuan' => $loginCatatanBantuan !== '' ? $loginCatatanBantuan : null,
            'updated_at'            => date('Y-m-d H:i:s'),
        ];

        $this->db->transBegin();

        if ($existing) {
            $this->db->table('schools')->where('id', $this->schoolId)->update($payload);
        }

        $psRow = $this->db->table('profil_sekolah')->where('school_id', $this->schoolId)->get()->getRowArray();
        if ($psRow) {
            $this->db->table('profil_sekolah')->where('school_id', $this->schoolId)->update($payload);
        } else {
            $this->db->table('profil_sekolah')->insert(array_merge(['school_id' => $this->schoolId], $payload));
        }

        if ($tahunAjaranAktifId > 0) {
            $this->db->table('tahun_ajaran')->where('school_id', $this->schoolId)->update(['is_aktif' => 0]);
            $this->db->table('tahun_ajaran')
                ->where('id', $tahunAjaranAktifId)
                ->where('school_id', $this->schoolId)
                ->update(['is_aktif' => 1]);
        }

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();
            $this->removeLogoFile($logoUpload['filename']);
            $this->removeLogoFile($faviconUpload['filename']);
            $this->removeLogoFile($capUpload['filename']);
            $this->removeLogoFile($qrisUpload['filename']);

            return redirect()->back()->withInput()->with('error', 'Gagal menyimpan profil sekolah.');
        }

        $this->db->transCommit();

        if ($logoUpload['filename'] !== null && ! empty($oldLogo) && $oldLogo !== $logoUpload['filename']) {
            $this->removeLogoFile($oldLogo);
        }
        if ($faviconUpload['filename'] !== null && ! empty($oldFavicon) && $oldFavicon !== $faviconUpload['filename']) {
            $this->removeLogoFile($oldFavicon);
        }
        if ($capUpload['filename'] !== null && ! empty($oldCap) && $oldCap !== $capUpload['filename']) {
            $this->removeLogoFile($oldCap);
        }
        if ($qrisUpload['filename'] !== null && ! empty($oldQris) && $oldQris !== $qrisUpload['filename']) {
            $this->removeLogoFile($oldQris);
        }

        ActivityAuditService::log(
            $this->schoolId,
            'profil_sekolah',
            'schools',
            $this->schoolId,
            'update_profil',
            'Memperbarui profil, branding, dan geofencing GPS sekolah (' . $namaSekolah . ')',
            $existing ? ['nama_sekolah' => $existing['nama_sekolah'], 'latitude' => $existing['latitude'] ?? null, 'longitude' => $existing['longitude'] ?? null] : null,
            ['nama_sekolah' => $namaSekolah, 'latitude' => $lat, 'longitude' => $lng, 'radius_meter' => $radiusMeter],
            null,
            null,
            $this->db
        );

        return redirect()->to(site_url('admin/profil-sekolah'))->with('success', 'Profil sekolah berhasil diperbarui.');
    }

    public function deleteCap()
    {
        $existing = $this->db->table('schools')->where('id', $this->schoolId)->get()->getRowArray();
        if (! $existing || empty($existing['cap_sekolah'])) {
            return redirect()->to(site_url('admin/profil-sekolah'))->with('error', 'Tidak ada cap sekolah untuk dihapus.');
        }

        $oldCap = (string) $existing['cap_sekolah'];
        $now    = date('Y-m-d H:i:s');

        $this->db->table('schools')->where('id', $this->schoolId)->update(['cap_sekolah' => null, 'updated_at' => $now]);
        $this->db->table('profil_sekolah')->where('school_id', $this->schoolId)->update(['cap_sekolah' => null, 'updated_at' => $now]);
        $this->removeLogoFile($oldCap);

        return redirect()->to(site_url('admin/profil-sekolah'))->with('success', 'Cap sekolah (PNG) berhasil dihapus.');
    }

    public function deleteLogo()
    {
        $existing = $this->db->table('schools')->where('id', $this->schoolId)->get()->getRowArray();
        if (! $existing || empty($existing['logo'])) {
            return redirect()->to(site_url('admin/profil-sekolah'))->with('error', 'Tidak ada logo sekolah untuk dihapus.');
        }

        $oldLogo = (string) $existing['logo'];
        $now     = date('Y-m-d H:i:s');

        $this->db->table('schools')->where('id', $this->schoolId)->update(['logo' => null, 'updated_at' => $now]);
        $this->db->table('profil_sekolah')->where('school_id', $this->schoolId)->update(['logo' => null, 'updated_at' => $now]);
        $this->removeLogoFile($oldLogo);

        return redirect()->to(site_url('admin/profil-sekolah'))->with('success', 'Logo sekolah berhasil dihapus dan dikembalikan ke ikon bawaan.');
    }

    public function deleteFavicon()
    {
        $existing = $this->db->table('schools')->where('id', $this->schoolId)->get()->getRowArray();
        if (! $existing || empty($existing['favicon'])) {
            return redirect()->to(site_url('admin/profil-sekolah'))->with('error', 'Tidak ada favicon kustom untuk dihapus.');
        }

        $oldFav = (string) $existing['favicon'];
        $now    = date('Y-m-d H:i:s');

        $this->db->table('schools')->where('id', $this->schoolId)->update(['favicon' => null, 'updated_at' => $now]);
        $this->db->table('profil_sekolah')->where('school_id', $this->schoolId)->update(['favicon' => null, 'updated_at' => $now]);
        $this->removeLogoFile($oldFav);

        return redirect()->to(site_url('admin/profil-sekolah'))->with('success', 'Favicon kustom dihapus; browser akan memakai logo sekolah.');
    }

    public function deleteQris()
    {
        $existing = $this->db->table('schools')->where('id', $this->schoolId)->get()->getRowArray();
        if (! $existing || empty($existing['qris_image_path'])) {
            return redirect()->to(site_url('admin/profil-sekolah'))->with('error', 'Tidak ada gambar QRIS sekolah untuk dihapus.');
        }

        $oldQris = (string) $existing['qris_image_path'];
        $now     = date('Y-m-d H:i:s');

        $this->db->table('schools')->where('id', $this->schoolId)->update(['qris_image_path' => null, 'updated_at' => $now]);
        $this->db->table('profil_sekolah')->where('school_id', $this->schoolId)->update(['qris_image_path' => null, 'updated_at' => $now]);
        $this->removeLogoFile($oldQris);

        return redirect()->to(site_url('admin/profil-sekolah'))->with('success', 'Gambar QRIS sekolah berhasil dihapus.');
    }

    /**
     * @return array{ok: bool, filename: ?string, message: string}
     */
    private function handleLogoUpload(string $fieldName = 'logo', string $label = 'logo sekolah', string $prefix = ''): array
    {
        $file = $this->request->getFile($fieldName);
        if (! $file || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return ['ok' => true, 'filename' => null, 'message' => ''];
        }

        $rules = [
            $fieldName => [
                'rules'  => "uploaded[{$fieldName}]|max_size[{$fieldName},2048]|is_image[{$fieldName}]|mime_in[{$fieldName},image/jpg,image/jpeg,image/png,image/webp,image/x-icon,image/vnd.microsoft.icon]",
                'errors' => [
                    'max_size' => 'Ukuran ' . $label . ' maksimal 2 MB.',
                    'is_image' => 'File ' . $label . ' harus berupa gambar yang valid.',
                    'mime_in'  => 'Format ' . $label . ' hanya mendukung JPG, PNG, atau WEBP.',
                ],
            ],
        ];

        if (! $this->validate($rules)) {
            $errs = $this->validator->getErrors();

            return ['ok' => false, 'filename' => null, 'message' => (string) reset($errs)];
        }

        $uploadDir = $this->uploadDir();
        if (! is_dir($uploadDir) && ! mkdir($uploadDir, 0755, true) && ! is_dir($uploadDir)) {
            return ['ok' => false, 'filename' => null, 'message' => 'Direktori penyimpanan ' . $label . ' tidak dapat dibuat.'];
        }

        $newName = $prefix . $file->getRandomName();
        if (! $file->move($uploadDir, $newName)) {
            return ['ok' => false, 'filename' => null, 'message' => 'Gagal menyimpan file ' . $label . '.'];
        }

        $savedPath = $uploadDir . '/' . basename($newName);
        $finfo     = finfo_open(FILEINFO_MIME_TYPE);
        $realMime  = $finfo ? (string) finfo_file($finfo, $savedPath) : '';
        if ($finfo) {
            finfo_close($finfo);
        }

        if (! in_array($realMime, self::ALLOWED_MIMES, true)) {
            @unlink($savedPath);

            return ['ok' => false, 'filename' => null, 'message' => 'Konten file ' . $label . ' tidak valid (hanya JPG, PNG, atau WEBP).'];
        }

        return ['ok' => true, 'filename' => $newName, 'message' => ''];
    }

    /**
     * @return array{ok: bool, filename: ?string, message: string}
     */
    private function handleCapUpload(): array
    {
        $file = $this->request->getFile('cap_sekolah');
        if (! $file || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return ['ok' => true, 'filename' => null, 'message' => ''];
        }

        $rules = [
            'cap_sekolah' => [
                'rules'  => 'uploaded[cap_sekolah]|max_size[cap_sekolah,2048]|ext_in[cap_sekolah,png]|mime_in[cap_sekolah,image/png]',
                'errors' => [
                    'max_size' => 'Ukuran cap sekolah maksimal 2 MB.',
                    'ext_in'   => 'Cap sekolah wajib menggunakan format PNG (.png).',
                    'mime_in'  => 'Cap sekolah wajib berupa file gambar PNG yang valid.',
                ],
            ],
        ];

        if (! $this->validate($rules)) {
            $errs = $this->validator->getErrors();

            return ['ok' => false, 'filename' => null, 'message' => (string) reset($errs)];
        }

        $uploadDir = $this->uploadDir();
        if (! is_dir($uploadDir) && ! mkdir($uploadDir, 0755, true) && ! is_dir($uploadDir)) {
            return ['ok' => false, 'filename' => null, 'message' => 'Direktori penyimpanan cap sekolah tidak dapat dibuat.'];
        }

        $newName = 'cap_' . $file->getRandomName();
        if (! $file->move($uploadDir, $newName)) {
            return ['ok' => false, 'filename' => null, 'message' => 'Gagal menyimpan file cap sekolah.'];
        }

        $savedPath = $uploadDir . '/' . basename($newName);
        $finfo     = finfo_open(FILEINFO_MIME_TYPE);
        $realMime  = $finfo ? (string) finfo_file($finfo, $savedPath) : '';
        if ($finfo) {
            finfo_close($finfo);
        }

        if ($realMime !== 'image/png') {
            @unlink($savedPath);

            return ['ok' => false, 'filename' => null, 'message' => 'Konten file cap sekolah wajib berformat PNG asli.'];
        }

        return ['ok' => true, 'filename' => $newName, 'message' => ''];
    }

    private function removeLogoFile(?string $filename): void
    {
        if ($filename === null || $filename === '') {
            return;
        }
        $safe = basename($filename);
        foreach ([
            $this->uploadDir() . '/' . $safe,
            WRITEPATH . 'uploads/sekolah/' . $safe,
        ] as $path) {
            if (is_file($path)) {
                @unlink($path);
            }
        }
    }
}
