<?php

namespace App\Controllers\Admin;

class Guru extends BaseAdminController
{
    public function index()
    {
        $q      = trim((string) ($this->request->getGet('q') ?? ''));
        $status = (string) ($this->request->getGet('status') ?? 'semua');
        $page   = max(1, (int) ($this->request->getGet('page') ?? 1));
        $limit  = 15;
        $offset = ($page - 1) * $limit;

        $builder = $this->buildGuruQuery($q, $status);
        $total   = $builder->countAllResults(false);
        $items   = $builder->orderBy('g.nama', 'ASC')
            ->limit($limit, $offset)
            ->get()
            ->getResultArray();

        $totalPages = max(1, (int) ceil($total / $limit));

        return view('admin/guru/index', [
            'title'      => 'Master Data Guru',
            'activeMenu' => 'guru',
            'items'      => $items,
            'q'          => $q,
            'status'     => $status,
            'page'       => $page,
            'totalPages' => $totalPages,
            'total'      => $total,
        ]);
    }

    public function search()
    {
        $q      = trim((string) ($this->request->getGet('q') ?? ''));
        $status = (string) ($this->request->getGet('status') ?? 'aktif');

        $builder = $this->db->table('guru g')
            ->select('g.id, g.nip, g.nama, g.no_hp, g.status')
            ->where('g.school_id', $this->schoolId);

        if (in_array($status, ['aktif', 'nonaktif'], true)) {
            $builder->where('g.status', $status);
        }

        if ($q !== '') {
            $builder->groupStart()
                ->like('g.nama', $q)
                ->orLike('g.nip', $q)
                ->orLike('g.no_hp', $q)
                ->groupEnd();
        }

        $items = $builder->orderBy('g.nama', 'ASC')->limit(25)->get()->getResultArray();

        return $this->response->setJSON([
            'status'  => 'success',
            'message' => 'Data guru berhasil dimuat.',
            'data'    => ['items' => $items],
        ]);
    }

    public function edit(int $id)
    {
        $guru = $this->db->table('guru g')
            ->select('g.*, u.username')
            ->join('users u', 'u.id = g.user_id', 'left')
            ->where('g.id', $id)
            ->where('g.school_id', $this->schoolId)
            ->get()
            ->getRowArray();

        if (! $guru) {
            return redirect()->to(site_url('admin/guru'))->with('error', 'Data guru tidak ditemukan.');
        }

        return view('admin/guru/edit', [
            'title'      => 'Profil, Bank, Gaji & CV Guru',
            'activeMenu' => 'guru',
            'guru'       => $guru,
        ]);
    }

    public function store()
    {
        $quota = \App\Libraries\SubscriptionService::checkEntityQuota($this->schoolId, 'guru');
        if (! $quota['allowed']) {
            return redirect()->back()->withInput()->with('error', $quota['message']);
        }

        if (! $this->validate($this->guruValidationRules())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $payload = $this->extractGuruPayload();
        if ($payload['nama'] === '') {
            return redirect()->back()->withInput()->with('error', 'Nama guru tidak boleh kosong.');
        }

        if ($payload['nip'] !== null && $this->db->table('guru')->where('school_id', $this->schoolId)->where('nip', $payload['nip'])->countAllResults() > 0) {
            return redirect()->back()->withInput()->with('error', 'NIP sudah terdaftar.');
        }

        $createAccount = $this->request->getPost('create_account') === '1';
        $username      = trim((string) $this->request->getPost('username'));
        $password      = (string) $this->request->getPost('password');

        if ($createAccount) {
            if ($username === '' || strlen($password) < 6) {
                return redirect()->back()->withInput()->with('error', 'Username wajib diisi dan password minimal 6 karakter.');
            }
            if ($this->db->table('users')->where('school_id', $this->schoolId)->where('username', $username)->countAllResults() > 0) {
                return redirect()->back()->withInput()->with('error', 'Username akun sudah digunakan.');
            }
        }

        $fotoUpload = $this->handleGuruFotoUpload();
        if (! $fotoUpload['ok']) {
            return redirect()->back()->withInput()->with('error', $fotoUpload['message']);
        }

        $cvUpload = $this->handleGuruCvUpload();
        if (! $cvUpload['ok']) {
            $this->removeUploadedFile('uploads/guru/foto', $fotoUpload['filename']);

            return redirect()->back()->withInput()->with('error', $cvUpload['message']);
        }

        $ttdUpload = $this->handleGuruTtdUpload();
        if (! $ttdUpload['ok']) {
            $this->removeUploadedFile('uploads/guru/foto', $fotoUpload['filename']);
            $this->removeUploadedFile('uploads/guru/cv', $cvUpload['filename']);

            return redirect()->back()->withInput()->with('error', $ttdUpload['message']);
        }

        $now = date('Y-m-d H:i:s');
        $this->db->transBegin();

        $userId = null;
        if ($createAccount) {
            $this->db->table('users')->insert([
                'school_id'     => $this->schoolId,
                'username'      => $username,
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                'role'          => 'guru',
                'is_active'     => $payload['status'] === 'aktif' ? 1 : 0,
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);
            $userId = (int) $this->db->insertID();
        }

        $payload['school_id']   = $this->schoolId;
        $payload['user_id']     = $userId;
        $payload['foto']        = $fotoUpload['filename'];
        $payload['cv_file']     = $cvUpload['filename'];
        $payload['ttd_digital'] = $ttdUpload['filename'];
        $payload['created_at']  = $now;
        $payload['updated_at']  = $now;

        $this->db->table('guru')->insert($payload);

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();
            $this->removeUploadedFile('uploads/guru/foto', $fotoUpload['filename']);
            $this->removeUploadedFile('uploads/guru/cv', $cvUpload['filename']);
            $this->removeUploadedFile('uploads/guru/ttd', $ttdUpload['filename']);

            return redirect()->back()->withInput()->with('error', 'Gagal menyimpan data guru.');
        }

        $this->db->transCommit();

        return redirect()->to(site_url('admin/guru'))->with('success', 'Data guru berhasil ditambahkan.');
    }

    public function update(int $id)
    {
        $existing = $this->findOwned('guru', $id);
        if (! $existing) {
            return redirect()->to(site_url('admin/guru'))->with('error', 'Data guru tidak ditemukan.');
        }

        if (! $this->validate($this->guruValidationRules())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $payload = $this->extractGuruPayload();
        if ($payload['nama'] === '') {
            return redirect()->back()->withInput()->with('error', 'Nama guru tidak boleh kosong.');
        }

        if ($payload['nip'] !== null && $this->db->table('guru')->where('school_id', $this->schoolId)->where('nip', $payload['nip'])->where('id !=', $id)->countAllResults() > 0) {
            return redirect()->back()->withInput()->with('error', 'NIP sudah digunakan oleh guru lain.');
        }

        $fotoUpload = $this->handleGuruFotoUpload();
        if (! $fotoUpload['ok']) {
            return redirect()->back()->withInput()->with('error', $fotoUpload['message']);
        }

        $cvUpload = $this->handleGuruCvUpload();
        if (! $cvUpload['ok']) {
            $this->removeUploadedFile('uploads/guru/foto', $fotoUpload['filename']);

            return redirect()->back()->withInput()->with('error', $cvUpload['message']);
        }

        $ttdUpload = $this->handleGuruTtdUpload();
        if (! $ttdUpload['ok']) {
            $this->removeUploadedFile('uploads/guru/foto', $fotoUpload['filename']);
            $this->removeUploadedFile('uploads/guru/cv', $cvUpload['filename']);

            return redirect()->back()->withInput()->with('error', $ttdUpload['message']);
        }

        $now = date('Y-m-d H:i:s');
        $this->db->transBegin();

        if ($fotoUpload['filename'] !== null) {
            $payload['foto'] = $fotoUpload['filename'];
        }
        if ($cvUpload['filename'] !== null) {
            $payload['cv_file'] = $cvUpload['filename'];
        }
        if ($ttdUpload['filename'] !== null) {
            $payload['ttd_digital'] = $ttdUpload['filename'];
        }
        $payload['updated_at'] = $now;

        $this->db->table('guru')->where('id', $id)->where('school_id', $this->schoolId)->update($payload);

        if (! empty($existing['user_id'])) {
            $this->db->table('users')
                ->where('id', (int) $existing['user_id'])
                ->where('school_id', $this->schoolId)
                ->update([
                    'is_active'  => $payload['status'] === 'aktif' ? 1 : 0,
                    'updated_at' => $now,
                ]);
        }

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();
            $this->removeUploadedFile('uploads/guru/foto', $fotoUpload['filename']);
            $this->removeUploadedFile('uploads/guru/cv', $cvUpload['filename']);
            $this->removeUploadedFile('uploads/guru/ttd', $ttdUpload['filename']);

            return redirect()->back()->withInput()->with('error', 'Gagal memperbarui data guru.');
        }

        $this->db->transCommit();

        if ($fotoUpload['filename'] !== null && ! empty($existing['foto'])) {
            $this->removeUploadedFile('uploads/guru/foto', (string) $existing['foto']);
        }
        if ($cvUpload['filename'] !== null && ! empty($existing['cv_file'])) {
            $this->removeUploadedFile('uploads/guru/cv', (string) $existing['cv_file']);
        }
        if ($ttdUpload['filename'] !== null && ! empty($existing['ttd_digital'])) {
            $this->removeUploadedFile('uploads/guru/ttd', (string) $existing['ttd_digital']);
        }

        $redirectTo = $this->request->getPost('from_edit_page') === '1'
            ? site_url('admin/guru/edit/' . $id)
            : site_url('admin/guru');

        return redirect()->to($redirectTo)->with('success', 'Data profil, bank, gaji & CV guru berhasil diperbarui.');
    }

    public function deleteFoto(int $id)
    {
        $guru = $this->findOwned('guru', $id);
        if (! $guru) {
            return redirect()->to(site_url('admin/guru'))->with('error', 'Data guru tidak ditemukan.');
        }

        $oldFoto = ! empty($guru['foto']) ? (string) $guru['foto'] : null;
        $this->db->table('guru')->where('id', $id)->where('school_id', $this->schoolId)->update([
            'foto'       => null,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        $this->removeUploadedFile('uploads/guru/foto', $oldFoto);

        return redirect()->to(site_url('admin/guru/edit/' . $id))->with('success', 'Foto guru berhasil dihapus.');
    }

    public function deleteCv(int $id)
    {
        $guru = $this->findOwned('guru', $id);
        if (! $guru) {
            return redirect()->to(site_url('admin/guru'))->with('error', 'Data guru tidak ditemukan.');
        }

        $oldCv = ! empty($guru['cv_file']) ? (string) $guru['cv_file'] : null;
        $this->db->table('guru')->where('id', $id)->where('school_id', $this->schoolId)->update([
            'cv_file'    => null,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        $this->removeUploadedFile('uploads/guru/cv', $oldCv);

        return redirect()->to(site_url('admin/guru/edit/' . $id))->with('success', 'Berkas CV PDF berhasil dihapus.');
    }

    public function deleteTtd(int $id)
    {
        $guru = $this->findOwned('guru', $id);
        if (! $guru) {
            return redirect()->to(site_url('admin/guru'))->with('error', 'Data guru tidak ditemukan.');
        }

        $oldTtd = ! empty($guru['ttd_digital']) ? (string) $guru['ttd_digital'] : null;
        $this->db->table('guru')->where('id', $id)->where('school_id', $this->schoolId)->update([
            'ttd_digital' => null,
            'updated_at'  => date('Y-m-d H:i:s'),
        ]);
        $this->removeUploadedFile('uploads/guru/ttd', $oldTtd);

        return redirect()->to(site_url('admin/guru/edit/' . $id))->with('success', 'TTD digital guru berhasil dihapus.');
    }

    public function toggleStatus(int $id)
    {
        $guru = $this->findOwned('guru', $id);
        if (! $guru) {
            return redirect()->to(site_url('admin/guru'))->with('error', 'Data guru tidak ditemukan.');
        }

        $newStatus = $guru['status'] === 'aktif' ? 'nonaktif' : 'aktif';
        $now       = date('Y-m-d H:i:s');

        $this->db->transBegin();

        $this->db->table('guru')->where('id', $id)->where('school_id', $this->schoolId)->update([
            'status'     => $newStatus,
            'updated_at' => $now,
        ]);

        if (! empty($guru['user_id'])) {
            $this->db->table('users')
                ->where('id', (int) $guru['user_id'])
                ->where('school_id', $this->schoolId)
                ->update([
                    'is_active'  => $newStatus === 'aktif' ? 1 : 0,
                    'updated_at' => $now,
                ]);
        }

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();

            return redirect()->to(site_url('admin/guru'))->with('error', 'Gagal mengubah status guru.');
        }

        $this->db->transCommit();

        return redirect()->to(site_url('admin/guru'))
            ->with('success', 'Status guru "' . $guru['nama'] . '" diubah menjadi ' . $newStatus . '.');
    }

    public function manageAccount(int $id)
    {
        $guru = $this->findOwned('guru', $id);
        if (! $guru) {
            return redirect()->to(site_url('admin/guru'))->with('error', 'Data guru tidak ditemukan.');
        }

        $username = (string) $this->request->getPost('username');
        $password = (string) $this->request->getPost('password');

        $result = $this->saveLinkedAccount(
            'guru',
            $id,
            'guru',
            $username,
            $password,
            $guru['status'] === 'aktif'
        );

        return redirect()->to(site_url('admin/guru'))
            ->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    private function guruValidationRules(): array
    {
        return [
            'nama'                => 'required|max_length[120]',
            'nip'                 => 'permit_empty|max_length[30]',
            'no_hp'               => 'permit_empty|max_length[20]',
            'alamat'              => 'permit_empty|max_length[1000]',
            'nama_bank'           => 'permit_empty|max_length[60]',
            'no_rekening'         => 'permit_empty|max_length[40]|regex_match[/^[0-9\-\s]*$/]',
            'gaji_pokok'          => 'permit_empty|numeric|greater_than_equal_to[0]',
            'pendidikan_terakhir' => 'permit_empty|max_length[100]',
            'ringkasan_cv'        => 'permit_empty|max_length[3000]',
            'status'              => 'required|in_list[aktif,nonaktif]',
        ];
    }

    private function extractGuruPayload(): array
    {
        $nip        = trim((string) $this->request->getPost('nip'));
        $noHp       = trim((string) $this->request->getPost('no_hp'));
        $alamat     = trim((string) $this->request->getPost('alamat'));
        $namaBank   = trim((string) $this->request->getPost('nama_bank'));
        $noRek      = trim((string) $this->request->getPost('no_rekening'));
        $gajiRaw    = trim((string) $this->request->getPost('gaji_pokok'));
        $pendidikan = trim((string) $this->request->getPost('pendidikan_terakhir'));
        $ringkasan  = trim((string) $this->request->getPost('ringkasan_cv'));

        return [
            'nip'                 => $nip !== '' ? $nip : null,
            'nama'                => trim((string) $this->request->getPost('nama')),
            'no_hp'               => $noHp !== '' ? $noHp : null,
            'alamat'              => $alamat !== '' ? $alamat : null,
            'nama_bank'           => $namaBank !== '' ? $namaBank : null,
            'no_rekening'         => $noRek !== '' ? $noRek : null,
            'gaji_pokok'          => $gajiRaw !== '' ? round((float) $gajiRaw, 2) : null,
            'pendidikan_terakhir' => $pendidikan !== '' ? $pendidikan : null,
            'ringkasan_cv'        => $ringkasan !== '' ? $ringkasan : null,
            'status'              => (string) $this->request->getPost('status'),
        ];
    }

    /**
     * @return array{ok: bool, filename: ?string, message: string}
     */
    private function handleGuruFotoUpload(): array
    {
        return $this->processUpload(
            'foto',
            'uploads/guru/foto',
            'uploaded[foto]|max_size[foto,2048]|is_image[foto]|mime_in[foto,image/jpg,image/jpeg,image/png,image/webp]',
            [
                'max_size' => 'Ukuran foto guru maksimal 2 MB.',
                'is_image' => 'File foto guru harus berupa gambar yang valid.',
                'mime_in'  => 'Format foto guru hanya mendukung JPG, PNG, atau WEBP.',
            ]
        );
    }

    /**
     * @return array{ok: bool, filename: ?string, message: string}
     */
    private function handleGuruCvUpload(): array
    {
        return $this->processUpload(
            'cv_file',
            'uploads/guru/cv',
            'uploaded[cv_file]|max_size[cv_file,5120]|ext_in[cv_file,pdf]|mime_in[cv_file,application/pdf]',
            [
                'max_size' => 'Ukuran berkas CV maksimal 5 MB.',
                'ext_in'   => 'Berkas CV hanya mendukung format PDF.',
                'mime_in'  => 'Berkas CV harus berupa file PDF yang valid.',
            ]
        );
    }

    /**
     * @return array{ok: bool, filename: ?string, message: string}
     */
    private function handleGuruTtdUpload(): array
    {
        return $this->processUpload(
            'ttd_digital',
            'uploads/guru/ttd',
            'uploaded[ttd_digital]|max_size[ttd_digital,1024]|is_image[ttd_digital]|mime_in[ttd_digital,image/jpg,image/jpeg,image/png,image/webp]',
            [
                'max_size' => 'Ukuran gambar TTD digital maksimal 1 MB.',
                'is_image' => 'File TTD digital harus berupa gambar yang valid.',
                'mime_in'  => 'Format TTD digital hanya mendukung PNG, JPG, atau WEBP.',
            ]
        );
    }

    /**
     * @return array{ok: bool, filename: ?string, message: string}
     */
    private function processUpload(string $field, string $subDir, string $rules, array $errors): array
    {
        $file = $this->request->getFile($field);
        if (! $file || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return ['ok' => true, 'filename' => null, 'message' => ''];
        }

        if (! $this->validate([$field => ['rules' => $rules, 'errors' => $errors]])) {
            $errs = $this->validator->getErrors();

            return ['ok' => false, 'filename' => null, 'message' => (string) reset($errs)];
        }

        $uploadDir = WRITEPATH . $subDir;
        if (! is_dir($uploadDir) && ! mkdir($uploadDir, 0755, true) && ! is_dir($uploadDir)) {
            return ['ok' => false, 'filename' => null, 'message' => 'Direktori penyimpanan unggahan tidak dapat dibuat.'];
        }

        $newName = $file->getRandomName();
        if (! $file->move($uploadDir, $newName)) {
            return ['ok' => false, 'filename' => null, 'message' => 'Gagal menyimpan file unggahan.'];
        }

        return ['ok' => true, 'filename' => $newName, 'message' => ''];
    }

    private function removeUploadedFile(string $subDir, ?string $filename): void
    {
        if ($filename === null || $filename === '') {
            return;
        }
        $safePath = WRITEPATH . $subDir . '/' . basename($filename);
        if (is_file($safePath)) {
            @unlink($safePath);
        }
    }

    private function buildGuruQuery(string $q, string $status)
    {
        $builder = $this->db->table('guru g')
            ->select('g.*, u.username, u.is_active as user_active')
            ->join('users u', 'u.id = g.user_id', 'left')
            ->where('g.school_id', $this->schoolId);

        if (in_array($status, ['aktif', 'nonaktif'], true)) {
            $builder->where('g.status', $status);
        }

        if ($q !== '') {
            $builder->groupStart()
                ->like('g.nama', $q)
                ->orLike('g.nip', $q)
                ->orLike('g.no_hp', $q)
                ->orLike('g.nama_bank', $q)
                ->groupEnd();
        }

        return $builder;
    }
}
