<?php

namespace App\Controllers\Platform;

use App\Controllers\BaseController;
use App\Libraries\PlatformAuditLogger;
use App\Libraries\ResendMailer;
use App\Libraries\SubscriptionService;
use App\Libraries\TrialEmailService;
use App\Models\PlanModel;

class Dashboard extends BaseController
{
    public function index()
    {
        $db    = \Config\Database::connect();
        $plans = (new PlanModel())->orderBy('sort_order', 'ASC')->findAll();

        $search       = trim((string) ($this->request->getGet('q') ?? ''));
        $statusFilter = strtolower(trim((string) ($this->request->getGet('status_filter') ?? '')));
        $planFilter   = strtolower(trim((string) ($this->request->getGet('plan_filter') ?? '')));
        $stopOnly     = ($this->request->getGet('stop_only') ?? '') === '1';
        $schoolPage   = max(1, (int) ($this->request->getGet('page') ?? 1));
        $perPage      = 20;

        // Ringkasan cepat seluruh tenant
        $allSchoolsForCounts = $db->table('schools')
            ->select('id, status, plan, subscription_status, trial_ends_at, current_period_end, subscription_notes')
            ->get()
            ->getResultArray();

        $counts = [
            'total'          => count($allSchoolsForCounts),
            'active'         => 0,
            'trial'          => 0,
            'past_due'       => 0,
            'expired'        => 0,
            'pending_verif'  => 0,
            'stop_requests'  => 0,
            'pdp_pending'    => 0,
            'due_reminders'  => 0,
        ];

        $planCountMap = [];
        $trialSvc     = new TrialEmailService(null, $db);
        foreach ($allSchoolsForCounts as $scMeta) {
            $eval = SubscriptionService::evaluate($scMeta);
            $eff  = $eval['effective_status'];
            if (isset($counts[$eff])) {
                $counts[$eff]++;
            }
            $planCodeKey                = strtolower(trim((string) ($scMeta['plan'] ?? 'trial'))) ?: 'trial';
            $planCountMap[$planCodeKey] = ($planCountMap[$planCodeKey] ?? 0) + 1;
            if (($scMeta['status'] ?? '') === 'pending_verification') {
                $counts['pending_verif']++;
            }
            if (stripos((string) ($scMeta['subscription_notes'] ?? ''), '[PERMINTAAN BERHENTI]') !== false) {
                $counts['stop_requests']++;
            }
            if ($trialSvc->determineDueStage($scMeta) !== null) {
                $counts['due_reminders']++;
            }
        }

        $planNameMap = [];
        foreach ($plans as $plRow) {
            $planNameMap[strtolower((string) $plRow['code'])] = (string) $plRow['name'];
        }
        $planDistribution = [];
        $totalSchoolsInt  = max(1, (int) $counts['total']);
        foreach ($planCountMap as $pCode => $pCnt) {
            $planDistribution[] = [
                'code'    => strtoupper($pCode),
                'name'    => $planNameMap[$pCode] ?? strtoupper($pCode),
                'count'   => $pCnt,
                'percent' => (int) round(($pCnt / $totalSchoolsInt) * 100),
            ];
        }
        usort($planDistribution, static fn (array $a, array $b): int => $b['count'] <=> $a['count']);

        // Filter daftar sekolah dengan pagination
        $schoolBuilder = $db->table('schools');
        if ($search !== '') {
            $schoolBuilder->groupStart()
                ->like('nama_sekolah', $search)
                ->orLike('slug', $search)
                ->orLike('kode_sekolah', $search)
                ->orLike('email_sekolah', $search)
                ->groupEnd();
        }
        if ($statusFilter !== '' && in_array($statusFilter, ['aktif', 'trial', 'pending_verification', 'suspended'], true)) {
            $schoolBuilder->where('status', $statusFilter);
        }
        if ($planFilter !== '') {
            $schoolBuilder->where('plan', $planFilter);
        }
        if ($stopOnly) {
            $schoolBuilder->like('subscription_notes', '[PERMINTAAN BERHENTI]');
        }

        $totalFilteredSchools = (int) $schoolBuilder->countAllResults(false);
        $totalSchoolPages     = max(1, (int) ceil($totalFilteredSchools / $perPage));
        $schoolPage           = min($schoolPage, $totalSchoolPages);
        $offset               = ($schoolPage - 1) * $perPage;

        $schools = $schoolBuilder
            ->orderBy('id', 'DESC')
            ->limit($perPage, $offset)
            ->get()
            ->getResultArray();

        $schoolIds = array_map(static fn (array $s): int => (int) $s['id'], $schools);
        $siswaCounts = [];
        $guruCounts  = [];
        $ppdbAdminCounts = [];
        $ppdbAppCounts   = [];

        if ($schoolIds !== []) {
            foreach ($db->table('siswa')->select('school_id, COUNT(*) AS cnt')->whereIn('school_id', $schoolIds)->where('status', 'aktif')->groupBy('school_id')->get()->getResultArray() as $r) {
                $siswaCounts[(int) $r['school_id']] = (int) $r['cnt'];
            }
            foreach ($db->table('guru')->select('school_id, COUNT(*) AS cnt')->whereIn('school_id', $schoolIds)->where('status', 'aktif')->groupBy('school_id')->get()->getResultArray() as $r) {
                $guruCounts[(int) $r['school_id']] = (int) $r['cnt'];
            }
            foreach ($db->table('users')->select('school_id, COUNT(*) AS cnt')->whereIn('school_id', $schoolIds)->where('role', 'ppdb_admin')->groupBy('school_id')->get()->getResultArray() as $r) {
                $ppdbAdminCounts[(int) $r['school_id']] = (int) $r['cnt'];
            }
            if ($db->tableExists('ppdb_applicants')) {
                foreach ($db->table('ppdb_applicants')->select('school_id, COUNT(*) AS cnt')->whereIn('school_id', $schoolIds)->groupBy('school_id')->get()->getResultArray() as $r) {
                    $ppdbAppCounts[(int) $r['school_id']] = (int) $r['cnt'];
                }
            }
        }

        foreach ($schools as &$sc) {
            $eval = SubscriptionService::evaluate($sc);
            $sc['_eval']             = $eval;
            $sc['_siswa_count']      = $siswaCounts[(int) $sc['id']] ?? 0;
            $sc['_guru_count']       = $guruCounts[(int) $sc['id']] ?? 0;
            $sc['_ppdb_admin_count'] = $ppdbAdminCounts[(int) $sc['id']] ?? 0;
            $sc['_ppdb_count']       = $ppdbAppCounts[(int) $sc['id']] ?? 0;
        }
        unset($sc);

        // Order langganan dengan filter status & pagination
        $orderStatusFilter = strtolower(trim((string) ($this->request->getGet('orders_status') ?? '')));
        $orderPage         = max(1, (int) ($this->request->getGet('orders_page') ?? 1));
        $orderPerPage      = 20;

        $pendingOrderCount = (int) $db->table('subscription_orders')->where('status', 'pending')->countAllResults();
        $approvedRevRow    = $db->table('subscription_orders')->selectSum('amount')->where('status', 'approved')->get()->getRowArray();
        $approvedRevenue   = (float) ($approvedRevRow['amount'] ?? 0);

        $orderBuilder = $db->table('subscription_orders o')
            ->select('o.*, sc.nama_sekolah, sc.slug, sc.email_sekolah')
            ->join('schools sc', 'sc.id = o.school_id', 'inner');
        if ($orderStatusFilter !== '' && in_array($orderStatusFilter, ['pending', 'approved', 'rejected', 'trial_active', 'cancelled'], true)) {
            $orderBuilder->where('o.status', $orderStatusFilter);
        }
        $totalOrders      = (int) $orderBuilder->countAllResults(false);
        $totalOrderPages  = max(1, (int) ceil($totalOrders / $orderPerPage));
        $orderPage        = min($orderPage, $totalOrderPages);
        $orders = $orderBuilder
            ->orderBy("FIELD(o.status, 'pending', 'trial_active', 'approved', 'rejected', 'cancelled')", '', false)
            ->orderBy('o.id', 'DESC')
            ->limit($orderPerPage, ($orderPage - 1) * $orderPerPage)
            ->get()
            ->getResultArray();

        // Permohonan UU PDP
        $pdpRequests = [];
        if ($db->tableExists('uu_pdp_requests')) {
            $counts['pdp_pending'] = (int) $db->table('uu_pdp_requests')->where('status', 'pending')->countAllResults();
            $pdpRequests = $db->table('uu_pdp_requests r')
                ->select('r.*, sc.nama_sekolah, sc.slug')
                ->join('schools sc', 'sc.id = r.school_id', 'left')
                ->orderBy("FIELD(r.status, 'pending', 'completed', 'rejected')", '', false)
                ->orderBy('r.id', 'DESC')
                ->limit(30)
                ->get()
                ->getResultArray();
        }

        return view('platform/dashboard', [
            'title'               => 'Dashboard Platform Anjana',
            'activeMenu'          => 'dashboard',
            'schools'             => $schools,
            'plans'               => $plans,
            'counts'              => $counts,
            'planDistribution'    => $planDistribution,
            'approvedRevenue'     => $approvedRevenue,
            'orders'              => $orders,
            'pendingOrderCount'   => $pendingOrderCount,
            'pdpRequests'         => $pdpRequests,
            'filters'             => [
                'q'             => $search,
                'status_filter' => $statusFilter,
                'plan_filter'   => $planFilter,
                'stop_only'     => $stopOnly,
                'orders_status' => $orderStatusFilter,
            ],
            'schoolPage'          => $schoolPage,
            'totalSchoolPages'    => $totalSchoolPages,
            'totalFilteredSchools' => $totalFilteredSchools,
            'orderPage'           => $orderPage,
            'totalOrderPages'     => $totalOrderPages,
            'totalOrders'         => $totalOrders,
        ]);
    }

    public function showSchool(int $id)
    {
        $db     = \Config\Database::connect();
        $school = $db->table('schools')->where('id', $id)->get()->getRowArray();
        if (! $school) {
            return redirect()->to(site_url('platform/dashboard'))->with('error', 'Sekolah tidak ditemukan.');
        }

        $eval        = SubscriptionService::evaluate($school);
        $siswaAktif  = (int) $db->table('siswa')->where('school_id', $id)->where('status', 'aktif')->countAllResults();
        $guruAktif   = (int) $db->table('guru')->where('school_id', $id)->where('status', 'aktif')->countAllResults();
        $admins      = $db->table('users')->select('id, username, nama_lengkap, email, is_active, created_at')->where('school_id', $id)->where('role', 'admin')->orderBy('id', 'ASC')->get()->getResultArray();
        $orders      = $db->table('subscription_orders')->where('school_id', $id)->orderBy('id', 'DESC')->limit(20)->get()->getResultArray();
        $pdpRequests = $db->tableExists('uu_pdp_requests')
            ? $db->table('uu_pdp_requests')->where('school_id', $id)->orderBy('id', 'DESC')->get()->getResultArray()
            : [];
        $plans = (new PlanModel())->orderBy('sort_order', 'ASC')->findAll();

        return view('platform/school_detail', [
            'title'       => 'Detail Sekolah — ' . $school['nama_sekolah'],
            'activeMenu'  => 'dashboard',
            'school'      => $school,
            'eval'        => $eval,
            'siswaAktif'  => $siswaAktif,
            'guruAktif'   => $guruAktif,
            'admins'      => $admins,
            'orders'      => $orders,
            'pdpRequests' => $pdpRequests,
            'plans'       => $plans,
        ]);
    }

    public function updateSchool(int $id)
    {
        $db     = \Config\Database::connect();
        $school = $db->table('schools')->where('id', $id)->get()->getRowArray();
        if (! $school) {
            return redirect()->back()->with('error', 'Sekolah tidak ditemukan.');
        }

        $planCode     = strtolower(trim((string) $this->request->getPost('plan')));
        $subStatus    = strtolower(trim((string) $this->request->getPost('subscription_status')));
        $tenantStatus = strtolower(trim((string) $this->request->getPost('status')));
        $periodInput  = trim((string) ($this->request->getPost('current_period_end') ?? ''));
        $notes        = trim((string) ($this->request->getPost('subscription_notes') ?? ($school['subscription_notes'] ?? '')));

        $plan = (new PlanModel())->findByCode($planCode);
        if (! $plan) {
            return redirect()->back()->with('error', 'Kode paket "' . $planCode . '" tidak ditemukan pada Master Paket.');
        }

        if (! in_array($subStatus, SubscriptionService::VALID_STATUSES, true)) {
            return redirect()->back()->with('error', 'Status langganan tidak valid.');
        }

        if (! in_array($tenantStatus, ['aktif', 'suspended', 'trial', 'pending_verification'], true)) {
            $tenantStatus = $school['status'] ?? 'aktif';
        }

        $periodEnd = null;
        if ($periodInput !== '') {
            $ts = strtotime(str_replace('T', ' ', $periodInput));
            if ($ts === false) {
                return redirect()->back()->with('error', 'Format tanggal berakhir masa aktif tidak valid.');
            }
            $periodEnd = date('Y-m-d H:i:s', $ts);
        }

        $now          = date('Y-m-d H:i:s');
        $updateSchool = [
            'status'              => $tenantStatus,
            'plan'                => $plan['code'],
            'paket_langganan'     => $plan['code'],
            'subscription_status' => $subStatus,
            'current_period_end'  => $periodEnd,
            'subscription_notes'  => $notes !== '' ? mb_substr($notes, 0, 250) : null,
            'updated_at'          => $now,
        ];

        if ($subStatus === SubscriptionService::STATUS_TRIAL) {
            $updateSchool['trial_ends_at'] = $periodEnd;
        }

        $wasPending = ($school['status'] ?? '') === 'pending_verification';
        if ($wasPending && $tenantStatus === 'aktif') {
            $updateSchool['verification_token']            = null;
            $updateSchool['verification_token_expires_at'] = null;
            if (empty($school['email_verified_at'])) {
                $updateSchool['email_verified_at'] = $now;
            }
        }

        $db->transBegin();
        $db->table('schools')->where('id', $id)->update($updateSchool);

        if ($wasPending && $tenantStatus === 'aktif') {
            $db->table('users')
                ->where('school_id', $id)
                ->where('role', 'admin')
                ->where('is_active', 0)
                ->update([
                    'is_active'  => 1,
                    'updated_at' => $now,
                ]);
        }

        if ($db->transStatus() === false) {
            $db->transRollback();

            return redirect()->back()->with('error', 'Gagal memperbarui status sekolah.');
        }
        $db->transCommit();

        PlatformAuditLogger::record(
            'school_updated',
            'school',
            $id,
            'Memperbarui langganan sekolah "' . $school['nama_sekolah'] . '" -> Paket: ' . $plan['code'] . ', Sub: ' . $subStatus . ', Tenant: ' . $tenantStatus . '.',
            [
                'before' => [
                    'status'              => $school['status'] ?? null,
                    'plan'                => $school['plan'] ?? null,
                    'subscription_status' => $school['subscription_status'] ?? null,
                    'current_period_end'  => $school['current_period_end'] ?? null,
                ],
                'after'  => $updateSchool,
            ],
            (string) ($this->request->getIPAddress() ?: '')
        );

        $this->notifySchoolByEmail(
            $school,
            'Pembaruan Status Langganan ' . $school['nama_sekolah'] . ' — Anjana',
            'Halo Tim ' . $school['nama_sekolah'] . ',<br><br>Pengelola Anjana telah memperbarui akun sekolah Anda:<br>'
            . '<ul><li><strong>Paket:</strong> ' . esc($plan['name']) . '</li>'
            . '<li><strong>Status Langganan:</strong> ' . esc(strtoupper($subStatus)) . '</li>'
            . '<li><strong>Status Tenant:</strong> ' . esc(strtoupper($tenantStatus)) . '</li>'
            . '<li><strong>Berakhir:</strong> ' . esc($periodEnd ?? 'Tidak dibatasi') . '</li></ul>'
            . '<br>Login portal sekolah: <a href="' . esc(site_url('s/' . $school['slug'] . '/login')) . '">' . esc(site_url('s/' . $school['slug'] . '/login')) . '</a>'
        );

        return redirect()->back()
            ->with('success', 'Langganan sekolah "' . $school['nama_sekolah'] . '" diperbarui (Paket: ' . $plan['name'] . ', Status: ' . $subStatus . ').');
    }

    public function manualVerifySchool(int $id)
    {
        $db     = \Config\Database::connect();
        $school = $db->table('schools')->where('id', $id)->get()->getRowArray();
        if (! $school) {
            return redirect()->back()->with('error', 'Sekolah tidak ditemukan.');
        }

        $now = date('Y-m-d H:i:s');
        $db->transBegin();
        $db->table('schools')->where('id', $id)->update([
            'status'                        => 'aktif',
            'verification_token'            => null,
            'verification_token_expires_at' => null,
            'email_verified_at'             => $school['email_verified_at'] ?: $now,
            'updated_at'                    => $now,
        ]);
        $db->table('users')
            ->where('school_id', $id)
            ->where('role', 'admin')
            ->update([
                'is_active'  => 1,
                'updated_at' => $now,
            ]);

        if ($db->transStatus() === false) {
            $db->transRollback();

            return redirect()->back()->with('error', 'Gagal memverifikasi sekolah secara manual.');
        }
        $db->transCommit();

        PlatformAuditLogger::record(
            'school_manual_verified',
            'school',
            $id,
            'Verifikasi manual akun sekolah "' . $school['nama_sekolah'] . '" dan mengaktifkan user admin.',
            null,
            (string) ($this->request->getIPAddress() ?: '')
        );

        $this->notifySchoolByEmail(
            $school,
            'Akun Sekolah ' . $school['nama_sekolah'] . ' Telah Diaktifkan — Anjana',
            'Halo Tim ' . $school['nama_sekolah'] . ',<br><br>Akun sekolah Anda telah diverifikasi dan diaktifkan oleh tim Anjana.<br>'
            . 'Silakan masuk ke portal sekolah Anda melalui: <a href="' . esc(site_url('s/' . $school['slug'] . '/login')) . '">' . esc(site_url('s/' . $school['slug'] . '/login')) . '</a>'
        );

        return redirect()->back()->with('success', 'Sekolah "' . $school['nama_sekolah'] . '" & akun adminnya berhasil diaktifkan secara manual.');
    }

    public function resendVerification(int $id)
    {
        $db     = \Config\Database::connect();
        $school = $db->table('schools')->where('id', $id)->get()->getRowArray();
        if (! $school) {
            return redirect()->back()->with('error', 'Sekolah tidak ditemukan.');
        }

        $email = trim((string) ($school['email_sekolah'] ?? ''));
        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return redirect()->back()->with('error', 'Email sekolah kosong atau tidak valid.');
        }

        $newToken  = bin2hex(random_bytes(32));
        $expiresAt = date('Y-m-d H:i:s', strtotime('+24 hours'));
        $db->table('schools')->where('id', $id)->update([
            'verification_token'            => $newToken,
            'verification_token_expires_at' => $expiresAt,
            'updated_at'                    => date('Y-m-d H:i:s'),
        ]);

        $planMeta  = SubscriptionService::getPlanMeta((string) ($school['plan'] ?? 'trial'));
        $planName  = (string) ($planMeta['name'] ?? 'Trial (14 Hari)');
        $trialDays = max(1, (int) ($planMeta['trial_days'] ?? SubscriptionService::DEFAULT_TRIAL_DAYS));
        $verifyUrl = site_url('auth/verify?token=' . urlencode($newToken));

        $html   = view('emails/verify_school', [
            'namaSekolah' => (string) $school['nama_sekolah'],
            'slug'        => (string) $school['slug'],
            'planName'    => $planName,
            'trialDays'   => $trialDays,
            'verifyUrl'   => $verifyUrl,
        ]);
        $res = (new ResendMailer())->send(
            $email,
            'Aktivasi Akun Sekolah ' . $school['nama_sekolah'] . ' — Anjana',
            $html,
            ['text' => "Klik tautan berikut untuk mengaktifkan sekolah Anda (berlaku 24 jam): {$verifyUrl}"]
        );

        PlatformAuditLogger::record(
            'school_verification_resent',
            'school',
            $id,
            'Mengirim ulang tautan verifikasi untuk "' . $school['nama_sekolah'] . '" ke ' . $email . ' (' . (! empty($res['ok']) ? 'terkirim' : 'gagal') . ').',
            ['email' => $email, 'ok' => ! empty($res['ok'])],
            (string) ($this->request->getIPAddress() ?: '')
        );

        if (! empty($res['ok'])) {
            return redirect()->back()->with('success', 'Email verifikasi baru telah dikirim ke ' . $email . '.');
        }

        return redirect()->back()->with('error', 'Token baru dibuat, namun pengiriman email gagal: ' . (string) ($res['error'] ?? 'SMTP/Resend belum dikonfigurasi.'));
    }

    public function viewOrderProof(int $orderId)
    {
        $db    = \Config\Database::connect();
        $order = $db->table('subscription_orders')->where('id', $orderId)->get()->getRowArray();
        if (! $order || empty($order['bukti_bayar_path'])) {
            return redirect()->back()->with('error', 'Bukti transfer untuk order ini belum tersedia.');
        }

        $safeName = basename((string) $order['bukti_bayar_path']);
        if ($safeName === '' || $safeName === '.' || $safeName === '..') {
            return redirect()->back()->with('error', 'Nama file bukti bayar tidak valid.');
        }

        $baseDir = realpath(rtrim(WRITEPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . (int) $order['school_id'] . DIRECTORY_SEPARATOR . 'langganan');
        if ($baseDir === false) {
            return redirect()->back()->with('error', 'Direktori bukti transfer sekolah tidak ditemukan.');
        }

        $fullPath = realpath($baseDir . DIRECTORY_SEPARATOR . $safeName);
        if ($fullPath === false || ! str_starts_with($fullPath, $baseDir . DIRECTORY_SEPARATOR) || ! is_file($fullPath)) {
            return redirect()->back()->with('error', 'Berkas bukti transfer tidak ditemukan di server.');
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime  = $finfo ? strtolower((string) finfo_file($finfo, $fullPath)) : 'application/octet-stream';
        if ($finfo) {
            finfo_close($finfo);
        }

        $allowed = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];
        if (! in_array($mime, $allowed, true)) {
            $mime = 'application/octet-stream';
        }

        $bytes = @file_get_contents($fullPath);
        if ($bytes === false) {
            return redirect()->back()->with('error', 'Gagal membaca berkas bukti bayar.');
        }

        return $this->response
            ->setStatusCode(200)
            ->setHeader('Content-Type', $mime)
            ->setHeader('Content-Disposition', 'inline; filename="' . $safeName . '"')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setBody($bytes);
    }

    public function approveOrder(int $orderId)
    {
        $db    = \Config\Database::connect();
        $order = $db->table('subscription_orders')->where('id', $orderId)->get()->getRowArray();
        if (! $order || $order['status'] !== 'pending') {
            return redirect()->back()->with('error', 'Order tidak ditemukan atau sudah diproses.');
        }

        $school = $db->table('schools')->where('id', (int) $order['school_id'])->get()->getRowArray();
        if (! $school) {
            return redirect()->back()->with('error', 'Sekolah terkait order tidak ditemukan.');
        }

        $baseTs              = time();
        $isSamePlanOrRenewal = strtolower((string) ($school['plan'] ?? '')) === strtolower((string) ($order['plan_code'] ?? ''));
        if ($isSamePlanOrRenewal && ! empty($school['current_period_end']) && strtotime((string) $school['current_period_end']) > $baseTs && ($school['subscription_status'] ?? '') === 'active') {
            $baseTs = (int) strtotime((string) $school['current_period_end']);
        }
        $extendSpan = ($order['billing_cycle'] ?? 'monthly') === 'yearly' ? '+1 year' : '+1 month';
        $newEnd     = date('Y-m-d H:i:s', strtotime($extendSpan, $baseTs));
        $now        = date('Y-m-d H:i:s');

        $db->transBegin();
        $db->table('subscription_orders')
            ->where('id', $orderId)
            ->where('status', 'pending')
            ->update([
                'status'      => 'approved',
                'paid_at'     => $order['paid_at'] ?? $now,
                'reviewed_by' => (int) session()->get('platform_user_id'),
                'reviewed_at' => $now,
                'updated_at'  => $now,
            ]);

        if ($db->affectedRows() !== 1) {
            $db->transRollback();

            return redirect()->back()->with('error', 'Order sudah diproses sebelumnya oleh proses atau admin lain.');
        }

        $schoolUpdate = [
            'status'              => 'aktif',
            'plan'                => $order['plan_code'],
            'paket_langganan'     => $order['plan_code'],
            'subscription_status' => SubscriptionService::STATUS_ACTIVE,
            'current_period_end'  => $newEnd,
            'subscription_notes'  => 'Disetujui oleh Anjana (' . $order['order_code'] . ').',
            'updated_at'          => $now,
        ];
        if (empty($school['email_verified_at'])) {
            $schoolUpdate['email_verified_at']             = $now;
            $schoolUpdate['verification_token']            = null;
            $schoolUpdate['verification_token_expires_at'] = null;
        }
        $db->table('schools')->where('id', (int) $order['school_id'])->update($schoolUpdate);
        $db->table('users')
            ->where('school_id', (int) $order['school_id'])
            ->where('role', 'admin')
            ->where('is_active', 0)
            ->update(['is_active' => 1, 'updated_at' => $now]);

        if ($db->transStatus() === false) {
            $db->transRollback();

            return redirect()->back()->with('error', 'Gagal memproses persetujuan order.');
        }

        $db->transCommit();

        PlatformAuditLogger::record(
            'order_approved',
            'subscription_order',
            $orderId,
            'Menyetujui order ' . $order['order_code'] . ' untuk sekolah "' . $school['nama_sekolah'] . '" hingga ' . $newEnd . '.',
            ['plan_code' => $order['plan_code'], 'amount' => $order['amount'], 'new_end' => $newEnd],
            (string) ($this->request->getIPAddress() ?: '')
        );

        $this->notifySchoolByEmail(
            $school,
            'Pembayaran Order ' . $order['order_code'] . ' Disetujui — Anjana',
            'Halo Tim ' . $school['nama_sekolah'] . ',<br><br>Pembayaran order <strong>' . esc($order['order_code']) . '</strong> telah kami verifikasi dan setujui.<br>'
            . 'Paket <strong>' . esc(strtoupper((string) $order['plan_code'])) . '</strong> kini aktif hingga <strong>' . esc($newEnd) . '</strong>.<br>'
            . 'Portal Sekolah: <a href="' . esc(site_url('s/' . $school['slug'] . '/login')) . '">' . esc(site_url('s/' . $school['slug'] . '/login')) . '</a>'
        );

        try {
            (new \App\Libraries\TelegramNotifier($db))->notifyOrderPaid(
                $school,
                $order,
                'Disetujui Owner Anjana (' . $order['order_code'] . ')',
                $newEnd
            );
        } catch (\Throwable $e) {
            log_message('warning', '[PlatformDashboard] Telegram approveOrder notify error: ' . $e->getMessage());
        }

        return redirect()->to(site_url('platform/dashboard'))
            ->with('success', 'Order ' . $order['order_code'] . ' disetujui. Paket sekolah aktif hingga ' . $newEnd . '.');
    }

    public function rejectOrder(int $orderId)
    {
        $db    = \Config\Database::connect();
        $order = $db->table('subscription_orders')->where('id', $orderId)->get()->getRowArray();
        if (! $order || $order['status'] !== 'pending') {
            return redirect()->back()->with('error', 'Order tidak ditemukan atau sudah diproses.');
        }

        $reason = trim((string) ($this->request->getPost('rejection_reason') ?? ''));
        if ($reason === '') {
            $reason = 'Bukti pembayaran belum sesuai atau belum terverifikasi.';
        }
        $reason = mb_substr($reason, 0, 250);

        $now = date('Y-m-d H:i:s');
        $db->table('subscription_orders')
            ->where('id', $orderId)
            ->where('status', 'pending')
            ->update([
                'status'           => 'rejected',
                'rejection_reason' => $reason,
                'notes'            => 'Ditolak: ' . $reason,
                'reviewed_by'      => (int) session()->get('platform_user_id'),
                'reviewed_at'      => $now,
                'updated_at'       => $now,
            ]);

        if ($db->affectedRows() !== 1) {
            return redirect()->back()->with('error', 'Order sudah diproses sebelumnya.');
        }

        $school = $db->table('schools')->where('id', (int) $order['school_id'])->get()->getRowArray();

        PlatformAuditLogger::record(
            'order_rejected',
            'subscription_order',
            $orderId,
            'Menolak order ' . $order['order_code'] . ' dengan alasan: ' . $reason,
            ['reason' => $reason],
            (string) ($this->request->getIPAddress() ?: '')
        );

        if ($school) {
            $this->notifySchoolByEmail(
                $school,
                'Pembayaran Order ' . $order['order_code'] . ' Ditolak — Anjana',
                'Halo Tim ' . $school['nama_sekolah'] . ',<br><br>Pengajuan pembayaran order <strong>' . esc($order['order_code']) . '</strong> belum dapat disetujui dengan alasan:<br>'
                . '<blockquote>' . esc($reason) . '</blockquote>'
                . '<br>Silakan unggah ulang bukti transfer yang sesuai melalui menu Langganan di portal sekolah.'
            );
        }

        return redirect()->to(site_url('platform/dashboard'))
            ->with('success', 'Order ' . $order['order_code'] . ' ditolak.');
    }

    public function updatePdpRequest(int $requestId)
    {
        $db = \Config\Database::connect();
        if (! $db->tableExists('uu_pdp_requests')) {
            return redirect()->back()->with('error', 'Tabel uu_pdp_requests belum tersedia.');
        }

        $req = $db->table('uu_pdp_requests')->where('id', $requestId)->get()->getRowArray();
        if (! $req) {
            return redirect()->back()->with('error', 'Permohonan UU PDP tidak ditemukan.');
        }

        $newStatus = strtolower(trim((string) $this->request->getPost('status')));
        if (! in_array($newStatus, ['completed', 'rejected', 'pending'], true)) {
            return redirect()->back()->with('error', 'Status permohonan UU PDP tidak valid.');
        }

        $now = date('Y-m-d H:i:s');
        $db->table('uu_pdp_requests')->where('id', $requestId)->update([
            'status'               => $newStatus,
            'processed_by_user_id' => (int) session()->get('platform_user_id'),
            'processed_at'         => $newStatus === 'pending' ? null : $now,
            'updated_at'           => $now,
        ]);

        PlatformAuditLogger::record(
            'uu_pdp_request_updated',
            'uu_pdp_request',
            $requestId,
            'Mengubah status permohonan UU PDP #' . $requestId . ' (' . $req['request_type'] . ') menjadi ' . strtoupper($newStatus) . '.',
            ['school_id' => $req['school_id'], 'status' => $newStatus],
            (string) ($this->request->getIPAddress() ?: '')
        );

        return redirect()->to(site_url('platform/dashboard'))
            ->with('success', 'Permohonan UU PDP #' . $requestId . ' diperbarui ke status ' . strtoupper($newStatus) . '.');
    }

    public function runTrialReminders()
    {
        $db      = \Config\Database::connect();
        $service = new TrialEmailService(null, $db);
        $summary = $service->processDueReminders(false);

        PlatformAuditLogger::record(
            'trial_reminders_executed',
            'system',
            null,
            'Menjalankan pengingat email trial manual: ' . $summary['due'] . ' jatuh tempo, ' . $summary['sent'] . ' terkirim, ' . $summary['failed'] . ' gagal.',
            $summary,
            (string) ($this->request->getIPAddress() ?: '')
        );

        return redirect()->to(site_url('platform/dashboard'))
            ->with('success', sprintf(
                'Pemeriksaan trial selesai: %d sekolah diperiksa, %d jatuh tempo, %d terkirim, %d dilewati, %d gagal.',
                $summary['checked'],
                $summary['due'],
                $summary['sent'],
                $summary['skipped'],
                $summary['failed']
            ));
    }

    /**
     * @param array<string, mixed> $school
     */
    private function notifySchoolByEmail(array $school, string $subject, string $html): void
    {
        $email = trim((string) ($school['email_sekolah'] ?? ''));
        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return;
        }

        try {
            $mailer = new ResendMailer();
            if ($mailer->isConfigured()) {
                $mailer->send($email, $subject, $html);
            }
        } catch (\Throwable $e) {
            log_message('error', '[Platform] Gagal mengirim email notifikasi ke ' . $email . ': ' . $e->getMessage());
        }
    }
}
