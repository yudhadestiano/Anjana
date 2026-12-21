<?php

namespace App\Controllers\Admin;

use App\Libraries\GtmSpreadsheetReader;
use App\Libraries\SiswaImportService;

class Siswa extends BaseAdminController
{
    public function index()
    {
        $tahunAktif = $this->getActiveTahunAjaran();
        $taId       = $tahunAktif ? (int) $tahunAktif['id'] : 0;

        $q       = trim((string) ($this->request->getGet('q') ?? ''));
        $status  = (string) ($this->request->getGet('status') ?? 'semua');
        $kelasId = (int) ($this->request->getGet('kelas_id') ?? 0);
        $page    = max(1, (int) ($this->request->getGet('page') ?? 1));
        $limit   = 15;
        $offset  = ($page - 1) * $limit;

        $builder = $this->buildSiswaQuery($taId, $q, $status, $kelasId);
        $total   = $builder->countAllResults(false);
        $items   = $builder->orderBy('s.nama', 'ASC')
            ->limit($limit, $offset)
            ->get()
            ->getResultArray();

        $kelasList = [];
        if ($taId > 0) {
            $kelasList = $this->db->table('kelas')
                ->where('school_id', $this->schoolId)
                ->where('tahun_ajaran_id', $taId)
                ->orderBy('nama_kelas', 'ASC')
                ->get()
                ->getResultArray();
        }

        $totalPages = max(1, (int) ceil($total / $limit));

        // Ringkasan pembayaran per siswa (read-only) untuk visibilitas Admin
        $paymentMap = [];
        $siswaIds   = array_map(static fn ($r) => (int) $r['id'], $items);
        if ($siswaIds !== []) {
            $today   = date('Y-m-d');
            $aggRows = $this->db->table('tagihan_siswa')
                ->select('siswa_id, COUNT(*) as jml_tagihan, SUM(nominal_tagihan) as total_tagihan, SUM(total_terbayar) as total_terbayar')
                ->select("SUM(CASE WHEN status_pembayaran IN ('belum_bayar','sebagian') AND jatuh_tempo IS NOT NULL AND jatuh_tempo < " . $this->db->escape($today) . " THEN 1 ELSE 0 END) as jml_overdue", false)
                ->where('school_id', $this->schoolId)
                ->where('status_pembayaran !=', 'dibatalkan')
                ->whereIn('siswa_id', $siswaIds)
                ->groupBy('siswa_id')
                ->get()
                ->getResultArray();

            foreach ($aggRows as $ar) {
                $paymentMap[(int) $ar['siswa_id']] = [
                    'jml_tagihan'   => (int) $ar['jml_tagihan'],
                    'total_tagihan' => (float) $ar['total_tagihan'],
                    'total_terbayar'=> (float) $ar['total_terbayar'],
                    'sisa'          => max(0.0, round((float) $ar['total_tagihan'] - (float) $ar['total_terbayar'], 2)),
                    'jml_overdue'   => (int) $ar['jml_overdue'],
                ];
            }
        }

        return view('admin/siswa/index', [
            'title'      => 'Master Siswa & Penempatan Kelas',
            'activeMenu' => 'siswa',
            'items'      => $items,
            'paymentMap' => $paymentMap,
            'tahunAktif' => $tahunAktif,
            'kelasList'  => $kelasList,
            'q'          => $q,
            'status'     => $status,
            'kelasId'    => $kelasId,
            'page'       => $page,
            'totalPages' => $totalPages,
            'total'      => $total,
        ]);
    }

    public function search()
    {
        $tahunAktif = $this->getActiveTahunAjaran();
        $taId       = $tahunAktif ? (int) $tahunAktif['id'] : 0;
        $q          = trim((string) ($this->request->getGet('q') ?? ''));
        $status     = (string) ($this->request->getGet('status') ?? 'aktif');
        $kelasId    = (int) ($this->request->getGet('kelas_id') ?? 0);

        $items = $this->buildSiswaQuery($taId, $q, $status, $kelasId)
            ->orderBy('s.nama', 'ASC')
            ->limit(25)
            ->get()
            ->getResultArray();

        return $this->response->setJSON([
            'status'  => 'success',
            'message' => 'Data siswa berhasil dimuat.',
            'data'    => ['items' => $items],
        ]);
    }

    public function edit(int $id)
    {
        $tahunAktif = $this->getActiveTahunAjaran();
        $taId       = $tahunAktif ? (int) $tahunAktif['id'] : 0;

        $siswa = $this->db->table('siswa s')
            ->select('s.*, pk.kelas_id, k.nama_kelas, u.username')
            ->join('penempatan_kelas pk', 'pk.siswa_id = s.id AND pk.school_id = s.school_id AND pk.tahun_ajaran_id = ' . (int) $taId, 'left')
            ->join('kelas k', 'k.id = pk.kelas_id AND k.school_id = s.school_id', 'left')
            ->join('users u', 'u.id = s.user_id', 'left')
            ->where('s.id', $id)
            ->where('s.school_id', $this->schoolId)
            ->get()
            ->getRowArray();

        if (! $siswa) {
            return redirect()->to(site_url('admin/siswa'))->with('error', 'Data siswa tidak ditemukan.');
        }

        $kelasList = [];
        if ($taId > 0) {
            $kelasList = $this->db->table('kelas')
                ->where('school_id', $this->schoolId)
                ->where('tahun_ajaran_id', $taId)
                ->orderBy('nama_kelas', 'ASC')
                ->get()
                ->getResultArray();
        }

        // Data tagihan & riwayat pembayaran siswa (read-only bagi Admin)
        $tagihanRows = $this->db->table('tagihan_siswa t')
            ->select('t.*, ta.nama as ta_nama')
            ->join('tahun_ajaran ta', 'ta.id = t.tahun_ajaran_id', 'left')
            ->where('t.school_id', $this->schoolId)
            ->where('t.siswa_id', $id)
            ->where('t.status_pembayaran !=', 'dibatalkan')
            ->orderBy('t.jatuh_tempo', 'DESC')
            ->orderBy('t.id', 'DESC')
            ->get()
            ->getResultArray();

        $paySummary = ['total_tagihan' => 0.0, 'total_terbayar' => 0.0, 'total_sisa' => 0.0];
        $today      = date('Y-m-d');
        foreach ($tagihanRows as &$tr) {
            $tr['lifecycle']             = \App\Libraries\FinanceBillingService::computeTagihanLifecycle($tr, $today);
            $paySummary['total_tagihan']  += (float) $tr['nominal_tagihan'];
            $paySummary['total_terbayar'] += (float) $tr['total_terbayar'];
        }
        unset($tr);
        $paySummary['total_sisa'] = max(0.0, round($paySummary['total_tagihan'] - $paySummary['total_terbayar'], 2));

        $penerimaanRows = $this->db->table('pembayaran_penerimaan pp')
            ->select('pp.*, u.username as operator_username')
            ->join('users u', 'u.id = pp.dibuat_oleh_user_id', 'left')
            ->where('pp.school_id', $this->schoolId)
            ->where('pp.siswa_id', $id)
            ->orderBy('pp.tanggal_bayar', 'DESC')
            ->orderBy('pp.id', 'DESC')
            ->limit(15)
            ->get()
            ->getResultArray();

        $depRow = $this->db->table('siswa_saldo_kredit')
            ->where('school_id', $this->schoolId)
            ->where('siswa_id', $id)
            ->get()
            ->getRowArray();

        return view('admin/siswa/edit', [
            'title'          => 'Detail & Edit Biodata Siswa',
            'activeMenu'     => 'siswa',
            'siswa'          => $siswa,
            'tahunAktif'     => $tahunAktif,
            'kelasList'      => $kelasList,
            'tagihanRows'    => $tagihanRows,
            'paySummary'     => $paySummary,
            'penerimaanRows' => $penerimaanRows,
            'depositSaldo'   => (float) ($depRow['saldo'] ?? 0),
        ]);
    }

    public function importForm()
    {
        if ($this->request->getGet('reset') === '1') {
            $this->clearStagedImportPayload('siswa_import');

            return redirect()->to(site_url('admin/siswa/import'))
                ->with('success', 'Preview import siswa dibatalkan.');
        }

        $tahunAktif = $this->getActiveTahunAjaran();
        $staged     = $this->loadStagedImportPayload('siswa_import');
        $preview    = null;
        $detect     = null;
        $headers    = [];
        $fileName   = '';

        if ($staged !== null) {
            $headers  = $staged['headers'] ?? [];
            $fileName = (string) ($staged['filename'] ?? '');
            $detect   = $staged['detect'] ?? SiswaImportService::detectColumnMapping($headers);
            $preview  = $staged['preview'] ?? null;
        }

        return view('admin/siswa/import', [
            'title'           => 'Import Data Siswa (Excel / CSV)',
            'activeMenu'      => 'siswa',
            'tahunAktif'      => $tahunAktif,
            'headers'         => $headers,
            'fileName'        => $fileName,
            'detect'          => $detect,
            'preview'         => $preview,
            'importSummary'   => session()->getFlashdata('import_summary'),
            'hasFailedExport' => $this->loadStagedImportPayload('siswa_import_failed') !== null,
        ]);
    }

    public function downloadImportTemplate()
    {
        $format = strtolower(trim((string) ($this->request->getGet('format') ?? 'xlsx')));
        if ($format === 'csv') {
            $csv = SiswaImportService::buildCsvTemplate();

            return $this->response
                ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
                ->setHeader('Content-Disposition', 'attachment; filename="template_import_siswa_anjana.csv"')
                ->setBody($csv);
        }

        $xlsx = SiswaImportService::buildXlsxTemplate();
        if ($xlsx === null) {
            $csv = SiswaImportService::buildCsvTemplate();

            return $this->response
                ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
                ->setHeader('Content-Disposition', 'attachment; filename="template_import_siswa_anjana.csv"')
                ->setBody($csv);
        }

        return $this->response
            ->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->setHeader('Content-Disposition', 'attachment; filename="template_import_siswa_anjana.xlsx"')
            ->setBody($xlsx);
    }

    public function importPreview()
    {
        $tahunAktif = $this->getActiveTahunAjaran();
        $isRemap    = $this->request->getPost('action_remap') === '1';

        if ($isRemap) {
            $staged = $this->loadStagedImportPayload('siswa_import');
            if ($staged === null) {
                return redirect()->to(site_url('admin/siswa/import'))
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
                return redirect()->to(site_url('admin/siswa/import'))
                    ->with('error', 'Pilih file Excel (.xlsx/.xls) atau .csv terlebih dahulu.');
            }

            if ($file->getSize() > 5 * 1024 * 1024) {
                return redirect()->to(site_url('admin/siswa/import'))
                    ->with('error', 'Ukuran file maksimal 5 MB.');
            }

            $ext = strtolower((string) $file->getClientExtension());
            if (! in_array($ext, ['xlsx', 'xls', 'csv', 'tsv', 'txt'], true)) {
                return redirect()->to(site_url('admin/siswa/import'))
                    ->with('error', 'Format file harus .xlsx, .xls, atau .csv.');
            }

            $parsed = GtmSpreadsheetReader::readAssoc($file->getTempName(), $ext, 2000);
            if ($parsed['error'] !== null) {
                return redirect()->to(site_url('admin/siswa/import'))
                    ->with('error', $parsed['error']);
            }
            if ($parsed['rows'] === []) {
                return redirect()->to(site_url('admin/siswa/import'))
                    ->with('error', 'File tidak berisi baris data siswa untuk diimpor.');
            }

            $headers   = $parsed['headers'];
            $rawRows   = $parsed['rows'];
            $fileName  = (string) $file->getClientName();
            $overrides = [];
        }

        $detect  = SiswaImportService::detectColumnMapping($headers, $overrides);
        $preview = SiswaImportService::buildPreview(
            $this->db,
            $this->schoolId,
            $headers,
            $rawRows,
            $detect['mapping'],
            $tahunAktif
        );

        $this->saveStagedImportPayload('siswa_import', [
            'filename' => $fileName,
            'headers'  => $headers,
            'raw_rows' => $rawRows,
            'detect'   => $detect,
            'preview'  => $preview,
        ]);

        return redirect()->to(site_url('admin/siswa/import'));
    }

    public function importCommit()
    {
        $staged = $this->loadStagedImportPayload('siswa_import');
        if ($staged === null) {
            return redirect()->to(site_url('admin/siswa/import'))
                ->with('error', 'Data preview tidak ditemukan atau sudah kedaluwarsa. Unggah ulang file Anda.');
        }

        $detect  = $staged['detect'] ?? ['needsManualMapping' => true];
        $preview = $staged['preview'] ?? ['validRows' => [], 'invalidRows' => [], 'invalidCount' => 0, 'totalCount' => 0];
        if (! empty($detect['needsManualMapping'])) {
            return redirect()->to(site_url('admin/siswa/import'))
                ->with('error', 'Pilih kolom Nama Lengkap terlebih dahulu sebelum melakukan import.');
        }

        $validRows = $preview['validRows'] ?? [];
        if ($validRows === []) {
            return redirect()->to(site_url('admin/siswa/import'))
                ->with('error', 'Tidak ada baris valid untuk diimpor.');
        }

        $tahunAktif  = $this->getActiveTahunAjaran();
        $result      = SiswaImportService::executeBatchImport($this->db, $this->schoolId, $validRows, $tahunAktif);
        $failedRows  = array_merge((array) ($preview['invalidRows'] ?? []), (array) ($result['skippedRows'] ?? []));
        $totalSkip   = count($failedRows);

        $this->clearStagedImportPayload('siswa_import');

        if ($failedRows !== []) {
            $this->saveStagedImportPayload('siswa_import_failed', [
                'filename' => (string) ($staged['filename'] ?? ''),
                'rows'     => $failedRows,
            ]);
        } else {
            $this->clearStagedImportPayload('siswa_import_failed');
        }

        return redirect()->to(site_url('admin/siswa/import'))
            ->with('import_summary', [
                'filename'       => (string) ($staged['filename'] ?? ''),
                'total'          => (int) ($preview['totalCount'] ?? count($validRows)),
                'imported'       => (int) $result['imported'],
                'skipped'        => $totalSkip,
                'classesCreated' => (int) $result['classesCreated'],
                'errors'         => $result['errors'],
                'hasFailedRows'  => $failedRows !== [],
            ])
            ->with('success', 'Import selesai: ' . (int) $result['imported'] . ' siswa berhasil disimpan, ' . $totalSkip . ' baris dilewati.');
    }

    public function exportFailedImport()
    {
        $source = strtolower(trim((string) ($this->request->getGet('source') ?? 'commit')));
        $format = strtolower(trim((string) ($this->request->getGet('format') ?? 'xlsx')));

        $failedRows = [];
        if ($source === 'preview') {
            $staged     = $this->loadStagedImportPayload('siswa_import');
            $failedRows = (array) ($staged['preview']['invalidRows'] ?? []);
        } else {
            $staged     = $this->loadStagedImportPayload('siswa_import_failed');
            $failedRows = (array) ($staged['rows'] ?? []);
        }

        if ($failedRows === []) {
            return redirect()->to(site_url('admin/siswa/import'))
                ->with('error', 'Tidak ada data baris gagal yang tersedia untuk diekspor.');
        }

        $matrix = SiswaImportService::buildFailedRowsMatrix($failedRows);

        return $this->sendSpreadsheetDownload(
            $matrix,
            $format,
            'data_gagal_import_siswa_' . date('Ymd_His'),
            'Data Gagal Siswa'
        );
    }

    public function store()
    {
        $quota = \App\Libraries\SubscriptionService::checkEntityQuota($this->schoolId, 'siswa');
        if (! $quota['allowed']) {
            return redirect()->back()->withInput()->with('error', $quota['message']);
        }

        $rules = $this->biodataValidationRules();
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $payload = $this->extractBiodataPayload();
        if ($payload['nis'] === '' || $payload['nama'] === '') {
            return redirect()->back()->withInput()->with('error', 'NIS dan nama siswa wajib diisi.');
        }

        if ($this->db->table('siswa')->where('school_id', $this->schoolId)->where('nis', $payload['nis'])->countAllResults() > 0) {
            return redirect()->back()->withInput()->with('error', 'NIS sudah terdaftar.');
        }

        if ($payload['nisn'] !== null && $this->db->table('siswa')->where('school_id', $this->schoolId)->where('nisn', $payload['nisn'])->countAllResults() > 0) {
            return redirect()->back()->withInput()->with('error', 'NISN sudah terdaftar.');
        }

        $kelasRaw   = trim((string) $this->request->getPost('kelas_id'));
        $kelasId    = $kelasRaw !== '' ? (int) $kelasRaw : null;
        $tahunAktif = $this->getActiveTahunAjaran();

        if ($kelasId !== null) {
            if (! $tahunAktif) {
                return redirect()->back()->withInput()->with('error', 'Tidak ada tahun ajaran aktif untuk penempatan kelas.');
            }
            $validKelas = $this->db->table('kelas')
                ->where('id', $kelasId)
                ->where('school_id', $this->schoolId)
                ->where('tahun_ajaran_id', (int) $tahunAktif['id'])
                ->countAllResults();
            if ($validKelas === 0) {
                return redirect()->back()->withInput()->with('error', 'Kelas yang dipilih tidak sesuai tahun ajaran aktif.');
            }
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

        $fotoUpload = $this->handleFotoUpload();
        if (! $fotoUpload['ok']) {
            return redirect()->back()->withInput()->with('error', $fotoUpload['message']);
        }

        $now = date('Y-m-d H:i:s');
        $this->db->transBegin();

        $userId = null;
        if ($createAccount) {
            $this->db->table('users')->insert([
                'school_id'     => $this->schoolId,
                'username'      => $username,
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                'role'          => 'siswa',
                'is_active'     => $payload['status'] === 'aktif' ? 1 : 0,
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);
            $userId = (int) $this->db->insertID();
        }

        $payload['school_id']  = $this->schoolId;
        $payload['user_id']    = $userId;
        $payload['foto']       = $fotoUpload['filename'];
        $payload['created_at'] = $now;
        $payload['updated_at'] = $now;

        $this->db->table('siswa')->insert($payload);
        $siswaId = (int) $this->db->insertID();

        if ($kelasId !== null && $tahunAktif) {
            $this->db->table('penempatan_kelas')->insert([
                'school_id'       => $this->schoolId,
                'siswa_id'        => $siswaId,
                'kelas_id'        => $kelasId,
                'tahun_ajaran_id' => (int) $tahunAktif['id'],
            ]);
        }

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();
            $this->removeFotoFile($fotoUpload['filename']);

            return redirect()->back()->withInput()->with('error', 'Gagal menyimpan data siswa.');
        }

        $this->db->transCommit();

        return redirect()->to(site_url('admin/siswa'))->with('success', 'Data siswa berhasil ditambahkan.');
    }

    public function update(int $id)
    {
        $existing = $this->findOwned('siswa', $id);
        if (! $existing) {
            return redirect()->to(site_url('admin/siswa'))->with('error', 'Data siswa tidak ditemukan.');
        }

        $rules = $this->biodataValidationRules();
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $payload = $this->extractBiodataPayload();
        if ($payload['nis'] === '' || $payload['nama'] === '') {
            return redirect()->back()->withInput()->with('error', 'NIS dan nama siswa wajib diisi.');
        }

        if ($this->db->table('siswa')->where('school_id', $this->schoolId)->where('nis', $payload['nis'])->where('id !=', $id)->countAllResults() > 0) {
            return redirect()->back()->withInput()->with('error', 'NIS sudah digunakan oleh siswa lain.');
        }

        if ($payload['nisn'] !== null && $this->db->table('siswa')->where('school_id', $this->schoolId)->where('nisn', $payload['nisn'])->where('id !=', $id)->countAllResults() > 0) {
            return redirect()->back()->withInput()->with('error', 'NISN sudah digunakan oleh siswa lain.');
        }

        $kelasRaw   = trim((string) $this->request->getPost('kelas_id'));
        $kelasId    = $kelasRaw !== '' ? (int) $kelasRaw : null;
        $tahunAktif = $this->getActiveTahunAjaran();

        if ($kelasId !== null) {
            if (! $tahunAktif) {
                return redirect()->back()->withInput()->with('error', 'Tidak ada tahun ajaran aktif untuk penempatan kelas.');
            }
            $validKelas = $this->db->table('kelas')
                ->where('id', $kelasId)
                ->where('school_id', $this->schoolId)
                ->where('tahun_ajaran_id', (int) $tahunAktif['id'])
                ->countAllResults();
            if ($validKelas === 0) {
                return redirect()->back()->withInput()->with('error', 'Kelas yang dipilih tidak sesuai tahun ajaran aktif.');
            }
        }

        $fotoUpload = $this->handleFotoUpload();
        if (! $fotoUpload['ok']) {
            return redirect()->back()->withInput()->with('error', $fotoUpload['message']);
        }

        $now = date('Y-m-d H:i:s');
        $this->db->transBegin();

        if ($fotoUpload['filename'] !== null) {
            $payload['foto'] = $fotoUpload['filename'];
        }
        $payload['updated_at'] = $now;

        $this->db->table('siswa')->where('id', $id)->where('school_id', $this->schoolId)->update($payload);

        if ($tahunAktif) {
            $taId      = (int) $tahunAktif['id'];
            $placement = $this->db->table('penempatan_kelas')
                ->where('school_id', $this->schoolId)
                ->where('siswa_id', $id)
                ->where('tahun_ajaran_id', $taId)
                ->get()
                ->getRowArray();

            if ($kelasId !== null) {
                if ($placement) {
                    $oldKelasId = (int) $placement['kelas_id'];
                    if ($oldKelasId !== $kelasId) {
                        $this->db->table('penempatan_kelas')
                            ->where('id', (int) $placement['id'])
                            ->where('school_id', $this->schoolId)
                            ->update(['kelas_id' => $kelasId]);
                        if ($this->db->tableExists('penempatan_kelas_logs')) {
                            $this->db->table('penempatan_kelas_logs')->insert([
                                'school_id'          => $this->schoolId,
                                'siswa_id'           => $id,
                                'tahun_ajaran_id'    => $taId,
                                'from_kelas_id'      => $oldKelasId,
                                'to_kelas_id'        => $kelasId,
                                'action_type'        => 'mutasi_kelas',
                                'reason'             => 'Pindah kelas oleh Admin Sekolah',
                                'changed_by_user_id' => (int) session()->get('user_id'),
                                'created_at'         => $now,
                            ]);
                        }
                    }
                } else {
                    $this->db->table('penempatan_kelas')->insert([
                        'school_id'       => $this->schoolId,
                        'siswa_id'        => $id,
                        'kelas_id'        => $kelasId,
                        'tahun_ajaran_id' => $taId,
                    ]);
                    if ($this->db->tableExists('penempatan_kelas_logs')) {
                        $this->db->table('penempatan_kelas_logs')->insert([
                            'school_id'          => $this->schoolId,
                            'siswa_id'           => $id,
                            'tahun_ajaran_id'    => $taId,
                            'from_kelas_id'      => null,
                            'to_kelas_id'        => $kelasId,
                            'action_type'        => 'penempatan',
                            'reason'             => 'Penempatan kelas oleh Admin Sekolah',
                            'changed_by_user_id' => (int) session()->get('user_id'),
                            'created_at'         => $now,
                        ]);
                    }
                }
            } elseif ($placement) {
                $this->db->table('penempatan_kelas')
                    ->where('id', (int) $placement['id'])
                    ->where('school_id', $this->schoolId)
                    ->delete();
                if ($this->db->tableExists('penempatan_kelas_logs')) {
                    $this->db->table('penempatan_kelas_logs')->insert([
                        'school_id'          => $this->schoolId,
                        'siswa_id'           => $id,
                        'tahun_ajaran_id'    => $taId,
                        'from_kelas_id'      => (int) $placement['kelas_id'],
                        'to_kelas_id'        => null,
                        'action_type'        => 'lepas_kelas',
                        'reason'             => 'Pelepasan penempatan kelas oleh Admin Sekolah',
                        'changed_by_user_id' => (int) session()->get('user_id'),
                        'created_at'         => $now,
                    ]);
                }
            }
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
            $this->removeFotoFile($fotoUpload['filename']);

            return redirect()->back()->withInput()->with('error', 'Gagal memperbarui data siswa.');
        }

        $this->db->transCommit();

        \App\Libraries\ActivityAuditService::log(
            $this->schoolId,
            'civitas',
            'siswa',
            $id,
            'update_siswa',
            'Admin memperbarui biodata/status/kelas siswa ' . ($payload['nama'] ?? $existing['nama']),
            ['nama' => $existing['nama'], 'status' => $existing['status']],
            ['nama' => $payload['nama'], 'status' => $payload['status'], 'kelas_id' => $kelasId],
            null,
            null,
            $this->db
        );

        // Hapus file foto lama hanya setelah DB commit berhasil
        if ($fotoUpload['filename'] !== null && ! empty($existing['foto'])) {
            $this->removeFotoFile((string) $existing['foto']);
        }

        $redirectTo = $this->request->getPost('from_edit_page') === '1'
            ? site_url('admin/siswa/edit/' . $id)
            : site_url('admin/siswa');

        return redirect()->to($redirectTo)->with('success', 'Biodata & foto siswa berhasil diperbarui.');
    }

    public function deleteFoto(int $id)
    {
        $siswa = $this->findOwned('siswa', $id);
        if (! $siswa) {
            return redirect()->to(site_url('admin/siswa'))->with('error', 'Data siswa tidak ditemukan.');
        }

        $oldFoto = ! empty($siswa['foto']) ? (string) $siswa['foto'] : null;

        $this->db->table('siswa')->where('id', $id)->where('school_id', $this->schoolId)->update([
            'foto'       => null,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        $this->removeFotoFile($oldFoto);

        return redirect()->to(site_url('admin/siswa/edit/' . $id))->with('success', 'Foto siswa berhasil dihapus.');
    }

    public function toggleStatus(int $id)
    {
        $siswa = $this->findOwned('siswa', $id);
        if (! $siswa) {
            return redirect()->to(site_url('admin/siswa'))->with('error', 'Data siswa tidak ditemukan.');
        }

        $newStatus = $siswa['status'] === 'aktif' ? 'nonaktif' : 'aktif';
        $now       = date('Y-m-d H:i:s');

        $this->db->transBegin();

        $this->db->table('siswa')->where('id', $id)->where('school_id', $this->schoolId)->update([
            'status'     => $newStatus,
            'updated_at' => $now,
        ]);

        if (! empty($siswa['user_id'])) {
            $this->db->table('users')
                ->where('id', (int) $siswa['user_id'])
                ->where('school_id', $this->schoolId)
                ->update([
                    'is_active'  => $newStatus === 'aktif' ? 1 : 0,
                    'updated_at' => $now,
                ]);
        }

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();

            return redirect()->to(site_url('admin/siswa'))->with('error', 'Gagal mengubah status siswa.');
        }

        $this->db->transCommit();

        return redirect()->to(site_url('admin/siswa'))
            ->with('success', 'Status siswa "' . $siswa['nama'] . '" diubah menjadi ' . $newStatus . '.');
    }

    public function manageAccount(int $id)
    {
        $siswa = $this->findOwned('siswa', $id);
        if (! $siswa) {
            return redirect()->to(site_url('admin/siswa'))->with('error', 'Data siswa tidak ditemukan.');
        }

        $username = (string) $this->request->getPost('username');
        $password = (string) $this->request->getPost('password');

        $result = $this->saveLinkedAccount(
            'siswa',
            $id,
            'siswa',
            $username,
            $password,
            $siswa['status'] === 'aktif'
        );

        return redirect()->to(site_url('admin/siswa'))
            ->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function manageWaliAccount(int $id)
    {
        $siswa = $this->findOwned('siswa', $id);
        if (! $siswa) {
            return redirect()->to(site_url('admin/siswa'))->with('error', 'Data siswa tidak ditemukan.');
        }

        $username = trim((string) $this->request->getPost('wali_username'));
        $password = (string) $this->request->getPost('wali_password');
        if ($username === '' || ! preg_match('/^[a-zA-Z0-9._\-]{3,60}$/', $username)) {
            return redirect()->to(site_url('admin/siswa/edit/' . $id))->with('error', 'Username wali murid wajib 3-60 karakter (huruf, angka, titik, -, _).');
        }

        $now = date('Y-m-d H:i:s');
        $this->db->transBegin();

        $parentId = (int) ($siswa['parent_id'] ?? 0);
        if ($parentId <= 0) {
            $parentId = \App\Libraries\PpdbService::findOrCreateParentForSchool($this->db, $this->schoolId, [
                'nama_ortu'     => $siswa['nama_ortu'] ?: ('Wali ' . $siswa['nama']),
                'hubungan_ortu' => 'Wali',
                'no_hp_ortu'    => $siswa['no_hp_ortu'] ?: '-',
                'email_ortu'    => $siswa['email_ortu'] ?? null,
                'alamat'        => $siswa['alamat'] ?? null,
            ]);
            $this->db->table('siswa')->where('id', $id)->where('school_id', $this->schoolId)->update(['parent_id' => $parentId]);
        }

        $parentRow = $this->db->table('parents')->where('id', $parentId)->where('school_id', $this->schoolId)->get()->getRowArray();
        $waliUserId = (int) ($parentRow['user_id'] ?? 0);

        $dup = $this->db->table('users')
            ->where('school_id', $this->schoolId)
            ->where('username', $username)
            ->where('id !=', $waliUserId)
            ->countAllResults();
        if ($dup > 0) {
            $this->db->transRollback();

            return redirect()->to(site_url('admin/siswa/edit/' . $id))->with('error', 'Username "' . $username . '" sudah digunakan di sekolah ini.');
        }

        if ($waliUserId > 0) {
            $upd = ['username' => $username, 'role' => 'wali_murid', 'is_active' => 1, 'updated_at' => $now];
            if ($password !== '') {
                if (strlen($password) < 6) {
                    $this->db->transRollback();

                    return redirect()->to(site_url('admin/siswa/edit/' . $id))->with('error', 'Password baru wali murid minimal 6 karakter.');
                }
                $upd['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
            }
            $this->db->table('users')->where('id', $waliUserId)->where('school_id', $this->schoolId)->update($upd);
        } else {
            if (strlen($password) < 6) {
                $this->db->transRollback();

                return redirect()->to(site_url('admin/siswa/edit/' . $id))->with('error', 'Password akun wali murid minimal 6 karakter.');
            }
            $this->db->table('users')->insert([
                'school_id'     => $this->schoolId,
                'username'      => $username,
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                'role'          => 'wali_murid',
                'is_active'     => 1,
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);
            $waliUserId = (int) $this->db->insertID();
            $this->db->table('parents')->where('id', $parentId)->where('school_id', $this->schoolId)->update(['user_id' => $waliUserId]);
        }

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();

            return redirect()->to(site_url('admin/siswa/edit/' . $id))->with('error', 'Gagal menyimpan akun Wali Murid.');
        }
        $this->db->transCommit();

        return redirect()->to(site_url('admin/siswa/edit/' . $id))
            ->with('success', 'Akun Portal Wali Murid (@' . $username . ') berhasil ditautkan. Anak dengan wali/HP yang sama otomatis terlihat bersama.');
    }

    private function biodataValidationRules(): array
    {
        return [
            'nis'           => 'required|max_length[30]',
            'nisn'          => 'permit_empty|max_length[30]',
            'nama'          => 'required|max_length[120]',
            'jenis_kelamin' => 'required|in_list[L,P]',
            'tempat_lahir'  => 'permit_empty|max_length[80]',
            'tanggal_lahir' => 'permit_empty|valid_date[Y-m-d]',
            'agama'         => 'permit_empty|max_length[30]',
            'alamat'        => 'permit_empty|max_length[1000]',
            'nama_ortu'     => 'permit_empty|max_length[120]',
            'no_hp_ortu'    => 'permit_empty|max_length[20]',
            'email_ortu'    => 'permit_empty|valid_email|max_length[120]',
            'status'        => 'required|in_list[aktif,nonaktif,lulus,mutasi]',
        ];
    }

    private function extractBiodataPayload(): array
    {
        $nisn          = trim((string) $this->request->getPost('nisn'));
        $tempatLahir   = trim((string) $this->request->getPost('tempat_lahir'));
        $tanggalLahir  = trim((string) $this->request->getPost('tanggal_lahir'));
        $agama         = trim((string) $this->request->getPost('agama'));
        $alamat        = trim((string) $this->request->getPost('alamat'));
        $namaOrtu      = trim((string) $this->request->getPost('nama_ortu'));
        $noHpOrtu      = trim((string) $this->request->getPost('no_hp_ortu'));
        $emailOrtu     = trim((string) $this->request->getPost('email_ortu'));

        return [
            'nis'           => trim((string) $this->request->getPost('nis')),
            'nisn'          => $nisn !== '' ? $nisn : null,
            'nama'          => trim((string) $this->request->getPost('nama')),
            'jenis_kelamin' => (string) $this->request->getPost('jenis_kelamin'),
            'tempat_lahir'  => $tempatLahir !== '' ? $tempatLahir : null,
            'tanggal_lahir' => $tanggalLahir !== '' ? $tanggalLahir : null,
            'agama'         => $agama !== '' ? $agama : null,
            'alamat'        => $alamat !== '' ? $alamat : null,
            'nama_ortu'     => $namaOrtu !== '' ? $namaOrtu : null,
            'no_hp_ortu'    => $noHpOrtu !== '' ? $noHpOrtu : null,
            'email_ortu'    => $emailOrtu !== '' ? $emailOrtu : null,
            'status'        => (string) $this->request->getPost('status'),
        ];
    }

    /**
     * Validasi dan simpan file foto siswa secara aman ke writable/uploads/siswa/.
     *
     * @return array{ok: bool, filename: ?string, message: string}
     */
    private function handleFotoUpload(): array
    {
        $file = $this->request->getFile('foto');
        if (! $file || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return ['ok' => true, 'filename' => null, 'message' => ''];
        }

        $fotoValid = $this->validate([
            'foto' => [
                'label'  => 'Foto Siswa',
                'rules'  => 'uploaded[foto]|max_size[foto,2048]|is_image[foto]|mime_in[foto,image/jpg,image/jpeg,image/png,image/webp]',
                'errors' => [
                    'max_size' => 'Ukuran foto maksimal 2 MB.',
                    'is_image' => 'File yang diunggah harus berupa gambar yang valid.',
                    'mime_in'  => 'Format foto hanya mendukung JPG, PNG, atau WEBP.',
                ],
            ],
        ]);

        if (! $fotoValid) {
            $errors = $this->validator->getErrors();

            return ['ok' => false, 'filename' => null, 'message' => (string) reset($errors)];
        }

        $uploadDir = WRITEPATH . 'uploads/' . $this->schoolId . '/siswa';
        if (! is_dir($uploadDir) && ! mkdir($uploadDir, 0755, true) && ! is_dir($uploadDir)) {
            return ['ok' => false, 'filename' => null, 'message' => 'Direktori penyimpanan foto tidak dapat dibuat.'];
        }

        $newName = $file->getRandomName();
        if (! $file->move($uploadDir, $newName)) {
            return ['ok' => false, 'filename' => null, 'message' => 'Gagal menyimpan file foto siswa.'];
        }

        return ['ok' => true, 'filename' => $newName, 'message' => ''];
    }

    private function removeFotoFile(?string $filename): void
    {
        if ($filename === null || $filename === '') {
            return;
        }
        $safe = basename($filename);
        foreach ([
            WRITEPATH . 'uploads/' . $this->schoolId . '/siswa/' . $safe,
            WRITEPATH . 'uploads/siswa/' . $safe,
        ] as $safePath) {
            if (is_file($safePath)) {
                @unlink($safePath);
            }
        }
    }

    private function buildSiswaQuery(int $taId, string $q, string $status, int $kelasId)
    {
        $builder = $this->db->table('siswa s')
            ->select('s.*, pk.kelas_id, k.nama_kelas, u.username, u.is_active as user_active')
            ->join('penempatan_kelas pk', 'pk.siswa_id = s.id AND pk.school_id = s.school_id AND pk.tahun_ajaran_id = ' . (int) $taId, 'left')
            ->join('kelas k', 'k.id = pk.kelas_id AND k.school_id = s.school_id', 'left')
            ->join('users u', 'u.id = s.user_id', 'left')
            ->where('s.school_id', $this->schoolId);

        if (in_array($status, ['aktif', 'nonaktif', 'lulus', 'mutasi'], true)) {
            $builder->where('s.status', $status);
        }

        if ($kelasId > 0) {
            $builder->where('pk.kelas_id', $kelasId);
        }

        if ($q !== '') {
            $builder->groupStart()
                ->like('s.nis', $q)
                ->orLike('s.nisn', $q)
                ->orLike('s.nama', $q)
                ->groupEnd();
        }

        return $builder;
    }

    public function cetakSurat(int $id)
    {
        $siswa = $this->findOwned('siswa', $id);
        if (! $siswa) {
            return redirect()->to(site_url('admin/siswa'))->with('error', 'Data siswa tidak ditemukan.');
        }

        $jenisRaw = strtolower(trim((string) ($this->request->getGet('jenis') ?? 'aktif')));
        $jenis    = in_array($jenisRaw, ['aktif', 'pindah'], true) ? $jenisRaw : 'aktif';

        $tahunAktif = $this->getActiveTahunAjaran();
        $kelasRow   = $this->db->table('penempatan_kelas pk')
            ->select('k.nama_kelas')
            ->join('kelas k', 'k.id = pk.kelas_id AND k.school_id = pk.school_id', 'inner')
            ->join('tahun_ajaran ta', 'ta.id = pk.tahun_ajaran_id AND ta.school_id = pk.school_id', 'inner')
            ->where('pk.school_id', $this->schoolId)
            ->where('pk.siswa_id', $id)
            ->orderBy('ta.is_aktif', 'DESC')
            ->orderBy('ta.id', 'DESC')
            ->limit(1)
            ->get()
            ->getRowArray();

        $tglRaw    = trim((string) ($this->request->getGet('tanggal') ?? date('Y-m-d')));
        $tanggal   = preg_match('/^\d{4}-\d{2}-\d{2}$/', $tglRaw) === 1 ? $tglRaw : date('Y-m-d');
        $defaultNo = str_pad((string) $id, 3, '0', STR_PAD_LEFT) . ($jenis === 'pindah' ? '/SKP-TU/' : '/SKA-TU/') . date('m/Y');
        $nomor     = trim((string) ($this->request->getGet('nomor') ?? '')) ?: $defaultNo;

        return view('admin/siswa/surat_cetak', [
            'title'         => ($jenis === 'pindah' ? 'Surat Keterangan Pindah / Mutasi' : 'Surat Keterangan Siswa Aktif') . ' — ' . ($siswa['nama'] ?? ''),
            'profil'        => profil_sekolah(true),
            'capUrl'        => sekolah_cap_url(),
            'siswa'         => $siswa,
            'namaKelas'     => $kelasRow['nama_kelas'] ?? '-',
            'tahunAktif'    => $tahunAktif,
            'jenis'         => $jenis,
            'nomorSurat'    => $nomor,
            'tanggal'       => $tanggal,
            'keperluan'     => trim((string) ($this->request->getGet('keperluan') ?? 'persyaratan administrasi / beasiswa / perlombaan pelajar')),
            'tujuanSekolah' => trim((string) ($this->request->getGet('tujuan_sekolah') ?? '')),
            'alasanPindah'  => trim((string) ($this->request->getGet('alasan_pindah') ?? 'mengikuti kepindahan domisili orang tua/wali')),
            'backUrl'       => site_url('admin/siswa'),
        ]);
    }
}
