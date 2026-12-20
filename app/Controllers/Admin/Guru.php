<?php

namespace App\Controllers\Admin;

use App\Libraries\GtmSpreadsheetReader;
use App\Libraries\GuruCatalog;
use App\Libraries\GuruImportService;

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
            'title'        => 'Master Data Guru',
            'activeMenu'   => 'guru',
            'items'        => $items,
            'q'            => $q,
            'status'       => $status,
            'page'         => $page,
            'totalPages'   => $totalPages,
            'total'        => $total,
            'bankGroups'   => GuruCatalog::bankGroups(),
            'educations'   => GuruCatalog::educations(),
            'teacherTypes' => GuruCatalog::teacherTypes(),
            'nipPrefix'    => GuruCatalog::schoolNipPrefix($this->db, $this->schoolId),
            'nipPreview'   => GuruCatalog::generateNextNip($this->db, $this->schoolId),
            'defaultTahun' => (int) date('Y'),
        ]);
    }

    public function previewNip()
    {
        $tahun       = GuruCatalog::normalizeTahunMasuk($this->request->getGet('tahun_masuk'));
        $kodeTipe    = GuruCatalog::normalizeKodeTipe($this->request->getGet('kode_tipe'));
        $kodeSekolah = GuruCatalog::sanitizeKodeSekolah($this->request->getGet('kode_sekolah'), $this->db, $this->schoolId);
        $excludeId   = max(0, (int) ($this->request->getGet('exclude_id') ?? 0));

        return $this->response->setJSON([
            'ok'           => true,
            'kode_sekolah' => $kodeSekolah,
            'tahun'        => $tahun,
            'kode_tipe'    => $kodeTipe,
            'nip'          => GuruCatalog::generateNextNip($this->db, $this->schoolId, $tahun, $kodeTipe, $kodeSekolah, $excludeId),
        ]);
    }

    public function checkNip()
    {
        $nip       = trim((string) ($this->request->getGet('nip') ?? ''));
        $excludeId = max(0, (int) ($this->request->getGet('exclude_id') ?? 0));

        if ($nip === '') {
            return $this->response->setJSON([
                'available' => true,
                'message'   => '',
            ]);
        }

        $exists = $this->isDuplicateNip($nip, $excludeId);

        return $this->response->setJSON([
            'available' => ! $exists,
            'message'   => $exists ? 'NIK/NIP "' . $nip . '" sudah terdaftar di sekolah ini.' : 'NIK/NIP tersedia.',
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

        $defaultPrefix = GuruCatalog::schoolNipPrefix($this->db, $this->schoolId);
        $defaultTahun  = ! empty($guru['tahun_masuk']) ? (int) $guru['tahun_masuk'] : (int) date('Y');
        $defaultTipe   = (string) ($guru['kode_tipe'] ?? '');

        return view('admin/guru/edit', [
            'title'        => 'Profil, Bank, Gaji & CV Guru',
            'activeMenu'   => 'guru',
            'guru'         => $guru,
            'bankGroups'   => GuruCatalog::bankGroups(),
            'educations'   => GuruCatalog::educations(),
            'teacherTypes' => GuruCatalog::teacherTypes(),
            'nipPrefix'    => $defaultPrefix,
            'nipPreview'   => GuruCatalog::generateNextNip($this->db, $this->schoolId, $defaultTahun, $defaultTipe, $defaultPrefix, (int) $guru['id']),
            'defaultTahun' => $defaultTahun,
            'selectedBank' => GuruCatalog::normalizeSelectedBank($guru['nama_bank'] ?? ''),
        ]);
    }

    public function importForm()
    {
        if ($this->request->getGet('reset') === '1') {
            $this->clearStagedImportPayload('guru_import');

            return redirect()->to(site_url('admin/guru/import'))
                ->with('success', 'Preview import guru dibatalkan.');
        }

        $staged   = $this->loadStagedImportPayload('guru_import');
        $headers  = [];
        $fileName = '';
        $detect   = null;
        $preview  = null;

        if ($staged !== null) {
            $headers  = $staged['headers'] ?? [];
            $fileName = (string) ($staged['filename'] ?? '');
            $detect   = $staged['detect'] ?? GuruImportService::detectColumnMapping($headers);
            $preview  = $staged['preview'] ?? null;
        }

        return view('admin/guru/import', [
            'title'           => 'Import Data Guru (Excel / CSV)',
            'activeMenu'      => 'guru',
            'headers'         => $headers,
            'fileName'        => $fileName,
            'detect'          => $detect,
            'preview'         => $preview,
            'importSummary'   => session()->getFlashdata('guru_import_summary'),
            'hasFailedExport' => $this->loadStagedImportPayload('guru_import_failed') !== null,
        ]);
    }

    public function downloadImportTemplate()
    {
        $format = strtolower(trim((string) ($this->request->getGet('format') ?? 'xlsx')));

        if ($format === 'csv') {
            $csv = GuruImportService::buildCsvTemplate();

            return $this->response
                ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
                ->setHeader('Content-Disposition', 'attachment; filename="template_import_guru_anjana.csv"')
                ->setBody($csv);
        }

        $xlsx = GuruImportService::buildXlsxTemplate();
        if ($xlsx === null) {
            $csv = GuruImportService::buildCsvTemplate();

            return $this->response
                ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
                ->setHeader('Content-Disposition', 'attachment; filename="template_import_guru_anjana.csv"')
                ->setBody($csv);
        }

        return $this->response
            ->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->setHeader('Content-Disposition', 'attachment; filename="template_import_guru_anjana.xlsx"')
            ->setBody($xlsx);
    }

    public function importPreview()
    {
        $isRemap = $this->request->getPost('action_remap') === '1';

        if ($isRemap) {
            $staged = $this->loadStagedImportPayload('guru_import');
            if ($staged === null) {
                return redirect()->to(site_url('admin/guru/import'))
                    ->with('error', 'Sesi preview import sudah berakhir. Silakan unggah ulang file Excel/CSV Anda.');
            }

            $headers   = $staged['headers'] ?? [];
            $rawRows   = $staged['raw_rows'] ?? [];
            $fileName  = (string) ($staged['filename'] ?? '');
            $overrides = $this->request->getPost('map');
            $overrides = is_array($overrides) ? $overrides : [];
        } else {
            $file = $this->request->getFile('file_import');
            if (! $file || ! $file->isValid() || $file->getError() === UPLOAD_ERR_NO_FILE) {
                return redirect()->to(site_url('admin/guru/import'))
                    ->with('error', 'Pilih file Excel (.xlsx/.xls) atau .csv terlebih dahulu.');
            }

            if ($file->getSize() > 5 * 1024 * 1024) {
                return redirect()->to(site_url('admin/guru/import'))
                    ->with('error', 'Ukuran file maksimal 5 MB.');
            }

            $ext = strtolower((string) $file->getClientExtension());
            if (! in_array($ext, ['xlsx', 'xls', 'csv', 'tsv', 'txt'], true)) {
                return redirect()->to(site_url('admin/guru/import'))
                    ->with('error', 'Format file harus .xlsx, .xls, atau .csv.');
            }

            $parsed = GtmSpreadsheetReader::readAssoc($file->getTempName(), $ext, 2000);
            if ($parsed['error'] !== null) {
                return redirect()->to(site_url('admin/guru/import'))
                    ->with('error', $parsed['error']);
            }
            if ($parsed['rows'] === []) {
                return redirect()->to(site_url('admin/guru/import'))
                    ->with('error', 'File tidak berisi baris data guru untuk diimpor.');
            }

            $headers   = $parsed['headers'];
            $rawRows   = $parsed['rows'];
            $fileName  = (string) $file->getClientName();
            $overrides = [];
        }

        $detect  = GuruImportService::detectColumnMapping($headers, $overrides);
        $preview = GuruImportService::buildPreview(
            $this->db,
            $this->schoolId,
            $headers,
            $rawRows,
            $detect['mapping']
        );

        $this->saveStagedImportPayload('guru_import', [
            'filename' => $fileName,
            'headers'  => $headers,
            'raw_rows' => $rawRows,
            'detect'   => $detect,
            'preview'  => $preview,
        ]);

        return redirect()->to(site_url('admin/guru/import'));
    }

    public function importCommit()
    {
        $staged = $this->loadStagedImportPayload('guru_import');
        if ($staged === null) {
            return redirect()->to(site_url('admin/guru/import'))
                ->with('error', 'Data preview tidak ditemukan atau sudah kedaluwarsa. Unggah ulang file Anda.');
        }

        $detect  = $staged['detect'] ?? ['needsManualMapping' => true];
        $preview = $staged['preview'] ?? ['validRows' => [], 'invalidCount' => 0, 'totalCount' => 0];
        if (! empty($detect['needsManualMapping'])) {
            return redirect()->to(site_url('admin/guru/import'))
                ->with('error', 'Pilih kolom Nama Lengkap Guru terlebih dahulu sebelum melakukan import.');
        }

        $validRows = $preview['validRows'] ?? [];
        if ($validRows === []) {
            return redirect()->to(site_url('admin/guru/import'))
                ->with('error', 'Tidak ada baris valid untuk diimpor.');
        }

        $result     = GuruImportService::executeBatchImport($this->db, $this->schoolId, $validRows);
        $failedRows = array_merge((array) ($preview['invalidRows'] ?? []), (array) ($result['skippedRows'] ?? []));
        $totalSkip  = count($failedRows);

        $this->clearStagedImportPayload('guru_import');

        if ($failedRows !== []) {
            $this->saveStagedImportPayload('guru_import_failed', [
                'filename' => (string) ($staged['filename'] ?? ''),
                'rows'     => $failedRows,
            ]);
        } else {
            $this->clearStagedImportPayload('guru_import_failed');
        }

        return redirect()->to(site_url('admin/guru/import'))
            ->with('guru_import_summary', [
                'filename'      => (string) ($staged['filename'] ?? ''),
                'total'         => (int) ($preview['totalCount'] ?? count($validRows)),
                'imported'      => (int) $result['imported'],
                'skipped'       => $totalSkip,
                'errors'        => $result['errors'],
                'hasFailedRows' => $failedRows !== [],
            ])
            ->with('success', 'Import selesai: ' . (int) $result['imported'] . ' guru berhasil disimpan, ' . $totalSkip . ' baris dilewati.');
    }

    public function exportFailedImport()
    {
        $source = strtolower(trim((string) ($this->request->getGet('source') ?? 'commit')));
        $format = strtolower(trim((string) ($this->request->getGet('format') ?? 'xlsx')));

        $failedRows = [];
        if ($source === 'preview') {
            $staged     = $this->loadStagedImportPayload('guru_import');
            $failedRows = (array) ($staged['preview']['invalidRows'] ?? []);
        } else {
            $staged     = $this->loadStagedImportPayload('guru_import_failed');
            $failedRows = (array) ($staged['rows'] ?? []);
        }

        if ($failedRows === []) {
            return redirect()->to(site_url('admin/guru/import'))
                ->with('error', 'Tidak ada data baris gagal yang tersedia untuk diekspor.');
        }

        $matrix = GuruImportService::buildFailedRowsMatrix($failedRows);

        return $this->sendSpreadsheetDownload(
            $matrix,
            $format,
            'data_gagal_import_guru_' . date('Ymd_His'),
            'Data Gagal Guru'
        );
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

        $nipResolved = $this->resolveGuruNip($payload);
        if (! $nipResolved['ok']) {
            return redirect()->back()->withInput()->with('error', $nipResolved['message']);
        }
        $payload = $nipResolved['payload'];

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

        try {
            $this->db->table('guru')->insert($payload);
        } catch (\Throwable $e) {
            $this->db->transRollback();
            $this->removeUploadedFile('uploads/guru/foto', $fotoUpload['filename']);
            $this->removeUploadedFile('uploads/guru/cv', $cvUpload['filename']);
            $this->removeUploadedFile('uploads/guru/ttd', $ttdUpload['filename']);

            return redirect()->back()->withInput()->with('error', 'NIK/NIP guru bentrok atau gagal disimpan. Silakan coba lagi.');
        }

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

        $nipResolved = $this->resolveGuruNip($payload, $id);
        if (! $nipResolved['ok']) {
            return redirect()->back()->withInput()->with('error', $nipResolved['message']);
        }
        $payload = $nipResolved['payload'];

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

        try {
            $this->db->table('guru')->where('id', $id)->where('school_id', $this->schoolId)->update($payload);
        } catch (\Throwable $e) {
            $this->db->transRollback();
            $this->removeUploadedFile('uploads/guru/foto', $fotoUpload['filename']);
            $this->removeUploadedFile('uploads/guru/cv', $cvUpload['filename']);
            $this->removeUploadedFile('uploads/guru/ttd', $ttdUpload['filename']);

            return redirect()->back()->withInput()->with('error', 'NIK/NIP guru sudah digunakan oleh guru lain di sekolah ini.');
        }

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

    private function isDuplicateNip(string $nip, int $excludeId = 0): bool
    {
        $builder = $this->db->table('guru')
            ->where('school_id', $this->schoolId)
            ->where('nip', $nip);
        if ($excludeId > 0) {
            $builder->where('id !=', $excludeId);
        }

        return $builder->countAllResults() > 0;
    }

    /**
     * Memproses pengisian NIK/ID Guru (mode auto-generate atau input manual) dengan isolasi unik per tenant.
     *
     * @return array{ok: bool, payload: array<string, mixed>, message: string}
     */
    private function resolveGuruNip(array $payload, int $excludeId = 0): array
    {
        $nipMode = strtolower(trim((string) ($this->request->getPost('nip_mode') ?? '')));

        if ($nipMode === 'auto') {
            $kodeSekolah            = GuruCatalog::sanitizeKodeSekolah($this->request->getPost('kode_sekolah'), $this->db, $this->schoolId);
            $tahunMasuk             = GuruCatalog::normalizeTahunMasuk($this->request->getPost('tahun_masuk'));
            $kodeTipe               = GuruCatalog::normalizeKodeTipe($this->request->getPost('kode_tipe'));
            $payload['nip']         = GuruCatalog::generateNextNip($this->db, $this->schoolId, $tahunMasuk, $kodeTipe, $kodeSekolah, $excludeId);
            $payload['kode_tipe']   = $kodeTipe !== '' ? $kodeTipe : null;
            $payload['tahun_masuk'] = $tahunMasuk;

            return ['ok' => true, 'payload' => $payload, 'message' => ''];
        }

        if ($nipMode === 'manual' && $payload['nip'] === null) {
            return ['ok' => false, 'payload' => $payload, 'message' => 'NIK / NIP Guru wajib diisi jika memilih Mode Input Manual.'];
        }

        if ($payload['nip'] !== null && $this->isDuplicateNip((string) $payload['nip'], $excludeId)) {
            return ['ok' => false, 'payload' => $payload, 'message' => 'NIK/NIP "' . $payload['nip'] . '" sudah terdaftar di sekolah ini.'];
        }

        $payload['kode_tipe']   = null;
        $payload['tahun_masuk'] = null;

        return ['ok' => true, 'payload' => $payload, 'message' => ''];
    }

    private function guruValidationRules(): array
    {
        return [
            'nama'                => 'required|max_length[120]',
            'nip'                 => 'permit_empty|max_length[50]',
            'kode_sekolah'        => 'permit_empty|max_length[15]',
            'kode_tipe'           => 'permit_empty|max_length[15]',
            'tahun_masuk'         => 'permit_empty|integer|greater_than_equal_to[1970]|less_than_equal_to[2099]',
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

        $relSubDir = preg_replace('#^uploads/#', '', trim($subDir, '/')) ?? $subDir;
        $uploadDir = WRITEPATH . 'uploads/' . $this->schoolId . '/' . $relSubDir;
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
        $safe      = basename($filename);
        $relSubDir = preg_replace('#^uploads/#', '', trim($subDir, '/')) ?? $subDir;
        foreach ([
            WRITEPATH . 'uploads/' . $this->schoolId . '/' . $relSubDir . '/' . $safe,
            WRITEPATH . $subDir . '/' . $safe,
        ] as $safePath) {
            if (is_file($safePath)) {
                @unlink($safePath);
            }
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
