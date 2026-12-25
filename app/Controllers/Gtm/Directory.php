<?php

namespace App\Controllers\Gtm;

use App\Controllers\BaseController;
use App\Libraries\GtmLeadService;
use App\Libraries\GtmSchoolDirectoryService;
use App\Libraries\GtmSpreadsheetReader;

class Directory extends BaseController
{
    public function index(?string $presetJenjang = null)
    {
        $lockedJenjang = strtoupper(trim((string) $presetJenjang));
        if (! in_array($lockedJenjang, ['SD', 'SMP', 'SMA', 'SMK'], true)) {
            $lockedJenjang = '';
        }

        $jenjangParam = $lockedJenjang !== ''
            ? $lockedJenjang
            : strtoupper(trim((string) ($this->request->getGet('jenjang') ?? 'ALL')));

        $dir     = new GtmSchoolDirectoryService();
        $filters = [
            'provinsi'    => trim((string) ($this->request->getGet('provinsi') ?? '')),
            'kota'        => trim((string) ($this->request->getGet('kota') ?? '')),
            'jenjang'     => $jenjangParam,
            'status'      => strtoupper(trim((string) ($this->request->getGet('status') ?? 'S'))),
            'has_contact' => trim((string) ($this->request->getGet('has_contact') ?? '')),
            'data_source' => strtolower(trim((string) ($this->request->getGet('data_source') ?? ''))),
            'q'           => trim((string) ($this->request->getGet('q') ?? '')),
        ];
        $page = max(1, (int) ($this->request->getGet('page') ?? 1));

        $result    = $dir->isAvailable() ? $dir->search($filters, $page, 25) : ['rows' => [], 'total' => 0, 'page' => 1, 'per_page' => 25, 'total_pages' => 1];
        $stats     = $dir->isAvailable()
            ? $dir->getStats($lockedJenjang !== '' ? $lockedJenjang : null)
            : ['total' => 0, 'swasta' => 0, 'negeri' => 0, 'with_wa' => 0, 'with_email' => 0, 'with_any_contact' => 0, 'swasta_with_wa' => 0, 'swasta_with_email' => 0, 'with_students' => 0];
        $provinces = $dir->isAvailable() ? $dir->getProvinces() : [];

        // Gabungkan status CRM + fallback kontak terbaru dari gtm_leads bila sudah masuk CRM
        $existingMap = [];
        if ($result['rows'] !== []) {
            $npsnList = array_values(array_filter(array_column($result['rows'], 'npsn')));
            if ($npsnList !== []) {
                $dbRows = \Config\Database::connect()
                    ->table('gtm_leads')
                    ->select('id, npsn, telepon_wa, email, nama_kontak, jabatan, jumlah_siswa')
                    ->whereIn('npsn', $npsnList)
                    ->get()
                    ->getResultArray();
                foreach ($dbRows as $dr) {
                    $existingMap[(string) $dr['npsn']] = $dr;
                }
            }

            foreach ($result['rows'] as &$row) {
                $crm = $existingMap[(string) ($row['npsn'] ?? '')] ?? null;
                if ($crm !== null) {
                    if (trim((string) ($row['telepon_wa'] ?? '')) === '' && ! empty($crm['telepon_wa'])) {
                        $row['telepon_wa'] = $crm['telepon_wa'];
                    }
                    if (trim((string) ($row['email'] ?? '')) === '' && ! empty($crm['email'])) {
                        $row['email'] = $crm['email'];
                    }
                    if (trim((string) ($row['nama_kontak'] ?? '')) === '' && ! empty($crm['nama_kontak'])) {
                        $row['nama_kontak'] = $crm['nama_kontak'];
                    }
                    if (trim((string) ($row['jabatan'] ?? '')) === '' && ! empty($crm['jabatan'])) {
                        $row['jabatan'] = $crm['jabatan'];
                    }
                    if (empty($row['jumlah_siswa']) && ! empty($crm['jumlah_siswa'])) {
                        $row['jumlah_siswa'] = $crm['jumlah_siswa'];
                    }
                }
            }
            unset($row);
        }

        $menuMap = [
            'SD'  => ['menu' => 'dir_sd',  'route' => 'gtm/database/sd',  'title' => 'Database Sekolah SD (Seluruh Indonesia)'],
            'SMP' => ['menu' => 'dir_smp', 'route' => 'gtm/database/smp', 'title' => 'Database Sekolah SMP (Seluruh Indonesia)'],
            'SMA' => ['menu' => 'dir_sma', 'route' => 'gtm/database/sma', 'title' => 'Database Sekolah SMA (Seluruh Indonesia)'],
            'SMK' => ['menu' => 'dir_smk', 'route' => 'gtm/database/smk', 'title' => 'Database Sekolah SMK (Seluruh Indonesia)'],
        ];
        $meta = $menuMap[$lockedJenjang] ?? [
            'menu'  => 'directory',
            'route' => 'gtm/database',
            'title' => 'Database Sekolah Seluruh Indonesia',
        ];

        return view('gtm/directory', [
            'title'         => $meta['title'],
            'activeMenu'    => $meta['menu'],
            'baseRoute'     => $meta['route'],
            'lockedJenjang' => $lockedJenjang,
            'available'     => $dir->isAvailable(),
            'dirError'      => $dir->getError(),
            'stats'         => $stats,
            'provinces'     => $provinces,
            'filters'       => $filters,
            'result'        => $result,
            'existingMap'   => $existingMap,
        ]);
    }

    public function enrich()
    {
        $npsn = trim((string) $this->request->getPost('npsn'));
        if ($npsn === '') {
            return redirect()->back()->with('error', 'NPSN sekolah tidak valid.');
        }

        $students = max(0, (int) ($this->request->getPost('jumlah_siswa') ?? 0));
        $kontak   = trim((string) ($this->request->getPost('nama_kontak') ?? ''));
        $jabatan  = trim((string) ($this->request->getPost('jabatan') ?? ''));
        $phone    = GtmLeadService::normalizePhone((string) ($this->request->getPost('telepon_wa') ?? ''));
        $email    = strtolower(trim((string) ($this->request->getPost('email') ?? '')));

        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return redirect()->back()->with('error', 'Format email tidak valid.');
        }

        $dir = new GtmSchoolDirectoryService();
        $ok  = $dir->updateContactByNpsn($npsn, [
            'jumlah_siswa' => $students,
            'nama_kontak'  => $kontak,
            'jabatan'      => $jabatan,
            'telepon_wa'   => $phone,
            'email'        => $email,
        ]);

        if (! $ok) {
            return redirect()->back()->with('error', 'Gagal menyimpan data kontak ke database sekolah.');
        }

        // Sinkronkan juga jika NPSN sudah ada di gtm_leads CRM
        $db   = \Config\Database::connect();
        $lead = $db->table('gtm_leads')->where('npsn', $npsn)->get()->getRowArray();
        if ($lead) {
            $sqliteMatches = $dir->findByNpsns([$npsn]);
            $sqliteRow     = $sqliteMatches[0] ?? null;
            $statusSekolah = (string) ($lead['status_sekolah'] ?? ($sqliteRow['status_label'] ?? 'Swasta'));
            $scored        = GtmLeadService::scoreLead([
                'jenjang'        => (string) ($lead['jenjang'] ?? ($sqliteRow['jenjang'] ?? '')),
                'status_sekolah' => $statusSekolah,
                'jumlah_siswa'   => $students,
                'jabatan'        => $jabatan,
                'telepon_wa'     => $phone,
                'email'          => $email,
                'catatan_pain'   => (string) ($lead['catatan_pain'] ?? ''),
            ]);

            $db->table('gtm_leads')->where('id', (int) $lead['id'])->update([
                'jumlah_siswa' => $students > 0 ? $students : null,
                'nama_kontak'  => $kontak !== '' ? $kontak : null,
                'jabatan'      => $jabatan !== '' ? $jabatan : null,
                'persona'      => $scored['persona'],
                'telepon_wa'   => $phone !== '' ? $phone : null,
                'email'        => $email !== '' ? $email : null,
                'skor'         => $scored['skor'],
                'prioritas'    => $scored['prioritas'],
                'updated_at'   => date('Y-m-d H:i:s'),
            ]);
        }

        return redirect()->back()->with('success', 'Kontak & email sekolah (NPSN ' . $npsn . ') berhasil disimpan.');
    }

    public function pull()
    {
        $npsns = $this->request->getPost('npsns');
        if (! is_array($npsns) || $npsns === []) {
            $single = trim((string) ($this->request->getPost('npsn') ?? ''));
            if ($single !== '') {
                $npsns = [$single];
            }
        }

        if (! is_array($npsns) || $npsns === []) {
            return redirect()->back()->with('error', 'Pilih minimal satu sekolah untuk ditarik ke Pipeline Sales.');
        }

        $dir     = new GtmSchoolDirectoryService();
        $schools = $dir->findByNpsns(array_slice($npsns, 0, 100));
        if ($schools === []) {
            return redirect()->back()->with('error', 'Data sekolah tidak ditemukan di database nasional.');
        }

        $res = GtmLeadService::syncSchoolsToCrm($schools, (int) session()->get('gtm_user_id'));

        return redirect()->back()->with(
            'success',
            "{$res['added']} sekolah ditambahkan ke Dashboard GTM"
            . ($res['updated'] > 0 ? ", {$res['updated']} diperbarui" : '')
            . ($res['skipped'] > 0 ? " ({$res['skipped']} sudah ada)." : '.')
        );
    }

    public function pullContacted()
    {
        $dir = new GtmSchoolDirectoryService();
        if (! $dir->isAvailable()) {
            return redirect()->back()->with('error', $dir->getError());
        }

        $filters = [
            'provinsi'    => trim((string) ($this->request->getPost('provinsi') ?? '')),
            'kota'        => trim((string) ($this->request->getPost('kota') ?? '')),
            'jenjang'     => strtoupper(trim((string) ($this->request->getPost('jenjang') ?? 'ALL'))),
            'status'      => strtoupper(trim((string) ($this->request->getPost('status') ?? 'ALL'))),
            'data_source' => strtolower(trim((string) ($this->request->getPost('data_source') ?? ''))),
            'q'           => trim((string) ($this->request->getPost('q') ?? '')),
        ];

        $offset         = max(0, (int) ($this->request->getPost('sync_offset') ?? 0));
        $totalContacted = $dir->countContacted($filters);
        $schools        = $dir->findAllContacted($filters, 1000, $offset);
        if ($schools === []) {
            return redirect()->back()->with('error', 'Belum ada sekolah (atau batch offset sudah habis) yang memiliki Email / No. WhatsApp sesuai filter tersebut.');
        }

        $res      = GtmLeadService::syncSchoolsToCrm($schools, (int) session()->get('gtm_user_id'));
        $nextInfo = ($offset + count($schools) < $totalContacted)
            ? ' Gunakan sync_offset=' . ($offset + 1000) . ' atau filter provinsi untuk menarik batch berikutnya (total berkontak: ' . $totalContacted . ').'
            : '';

        return redirect()->back()->with(
            'success',
            "Sinkronisasi ke Dashboard GTM selesai: {$res['added']} prospek baru masuk CRM"
            . ($res['updated'] > 0 ? ", {$res['updated']} diperbarui" : '')
            . ' (batch ' . ($offset + 1) . '–' . ($offset + count($schools)) . ' dari ' . $totalContacted . ' sekolah berkontak).' . $nextInfo
        );
    }

    public function importEnrich()
    {
        $file = $this->request->getFile('csv_file');
        if (! $file || ! $file->isValid()) {
            return redirect()->back()->with('error', 'Pilih file Excel (.xlsx) atau CSV (.csv) yang valid.');
        }

        $parsed = GtmSpreadsheetReader::readAssoc($file->getTempName(), $file->getClientExtension(), 5000);
        if ($parsed['error'] !== null) {
            return redirect()->back()->with('error', $parsed['error']);
        }

        $rowsToUpdate = [];
        foreach ($parsed['rows'] as $assoc) {
            $npsn   = trim((string) ($assoc['npsn'] ?? ''));
            $school = trim((string) ($assoc['nama_sekolah'] ?? $assoc['sekolah'] ?? $assoc['satuan_pendidikan'] ?? ''));
            if ($npsn === '' && $school === '') {
                continue;
            }

            $studentsRaw = $assoc['jumlah_siswa'] ?? $assoc['siswa'] ?? $assoc['peserta_didik'] ?? $assoc['jml_pd'] ?? $assoc['jumlah_pd'] ?? $assoc['pd'] ?? '';
            $students    = max(0, (int) preg_replace('/\D+/', '', (string) $studentsRaw));
            $phone       = GtmLeadService::normalizePhone((string) ($assoc['telepon_wa'] ?? $assoc['telepon'] ?? $assoc['wa'] ?? $assoc['no_wa'] ?? $assoc['no_telp'] ?? $assoc['no_hp'] ?? $assoc['hp'] ?? ''));
            $email       = strtolower(trim((string) ($assoc['email'] ?? $assoc['surel'] ?? '')));
            if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                $email = '';
            }

            $rowsToUpdate[] = [
                'npsn'         => $npsn,
                'nama_sekolah' => $school,
                'kota'         => trim((string) ($assoc['kota'] ?? $assoc['kabupaten'] ?? $assoc['kabupaten_kota'] ?? '')),
                'jumlah_siswa' => $students > 0 ? $students : null,
                'nama_kontak'  => trim((string) ($assoc['nama_kontak'] ?? $assoc['kontak'] ?? $assoc['pic'] ?? $assoc['kepala_sekolah'] ?? '')),
                'jabatan'      => trim((string) ($assoc['jabatan'] ?? $assoc['peran'] ?? '')),
                'telepon_wa'   => $phone,
                'email'        => $email,
            ];
        }

        $dir = new GtmSchoolDirectoryService();
        if (! $dir->isAvailable()) {
            return redirect()->back()->with('error', $dir->getError());
        }

        $res = $dir->bulkEnrichRows($rowsToUpdate);

        // Sinkronkan juga ke gtm_leads MySQL yang NPSN-nya cocok
        $crmSynced = 0;
        if ($res['matched_npsns'] !== []) {
            $sqliteSchools = $dir->findByNpsns($res['matched_npsns']);
            $byNpsn        = [];
            foreach ($sqliteSchools as $ss) {
                $byNpsn[(string) $ss['npsn']] = $ss;
            }

            $db       = \Config\Database::connect();
            $crmLeads = $db->table('gtm_leads')->whereIn('npsn', $res['matched_npsns'])->get()->getResultArray();
            $now      = date('Y-m-d H:i:s');
            foreach ($crmLeads as $cl) {
                $ss = $byNpsn[(string) $cl['npsn']] ?? null;
                if (! $ss) {
                    continue;
                }
                $scored = GtmLeadService::scoreLead([
                    'jenjang'        => (string) ($cl['jenjang'] ?? $ss['jenjang'] ?? ''),
                    'status_sekolah' => (string) ($cl['status_sekolah'] ?? $ss['status_label'] ?? 'Swasta'),
                    'jumlah_siswa'   => (int) ($ss['jumlah_siswa'] ?? 0),
                    'jabatan'        => (string) ($ss['jabatan'] ?? ''),
                    'telepon_wa'     => (string) ($ss['telepon_wa'] ?? ''),
                    'email'          => (string) ($ss['email'] ?? ''),
                    'catatan_pain'   => (string) ($cl['catatan_pain'] ?? ''),
                ]);
                $db->table('gtm_leads')->where('id', (int) $cl['id'])->update([
                    'jumlah_siswa' => ! empty($ss['jumlah_siswa']) ? (int) $ss['jumlah_siswa'] : null,
                    'nama_kontak'  => trim((string) ($ss['nama_kontak'] ?? '')) ?: null,
                    'jabatan'      => trim((string) ($ss['jabatan'] ?? '')) ?: null,
                    'persona'      => $scored['persona'],
                    'telepon_wa'   => trim((string) ($ss['telepon_wa'] ?? '')) ?: null,
                    'email'        => trim((string) ($ss['email'] ?? '')) ?: null,
                    'skor'         => $scored['skor'],
                    'prioritas'    => $scored['prioritas'],
                    'updated_at'   => $now,
                ]);
                $crmSynced++;
            }
        }

        return redirect()->back()->with(
            'success',
            "Import update massal selesai: {$res['updated']} sekolah diperbarui di Database Nasional"
            . ($crmSynced > 0 ? " ({$crmSynced} tersinkron ke CRM)" : '')
            . ", {$res['skipped']} baris tidak cocok/dilewati."
        );
    }
}
