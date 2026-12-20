<?php

namespace App\Controllers\Platform;

use App\Controllers\BaseController;
use App\Libraries\SubscriptionService;
use App\Models\PlanModel;

class Dashboard extends BaseController
{
    public function index()
    {
        $db      = \Config\Database::connect();
        $schools = $db->table('schools')->orderBy('id', 'DESC')->get()->getResultArray();
        $plans   = (new PlanModel())->orderBy('sort_order', 'ASC')->findAll();

        $counts = [
            'total'    => count($schools),
            'active'   => 0,
            'trial'    => 0,
            'past_due' => 0,
            'expired'  => 0,
        ];

        $siswaCounts = [];
        foreach ($db->query('SELECT school_id, COUNT(*) AS cnt FROM siswa GROUP BY school_id')->getResultArray() as $r) {
            $siswaCounts[(int) $r['school_id']] = (int) $r['cnt'];
        }
        $guruCounts = [];
        foreach ($db->query('SELECT school_id, COUNT(*) AS cnt FROM guru GROUP BY school_id')->getResultArray() as $r) {
            $guruCounts[(int) $r['school_id']] = (int) $r['cnt'];
        }
        $ppdbAdminCounts = [];
        foreach ($db->query("SELECT school_id, COUNT(*) AS cnt FROM users WHERE role = 'ppdb_admin' GROUP BY school_id")->getResultArray() as $r) {
            $ppdbAdminCounts[(int) $r['school_id']] = (int) $r['cnt'];
        }
        $ppdbAppCounts = [];
        try {
            foreach ($db->query('SELECT school_id, COUNT(*) AS cnt FROM ppdb_applicants GROUP BY school_id')->getResultArray() as $r) {
                $ppdbAppCounts[(int) $r['school_id']] = (int) $r['cnt'];
            }
        } catch (\Throwable $e) {
        }

        foreach ($schools as &$sc) {
            $eval = SubscriptionService::evaluate($sc);
            $sc['_eval']             = $eval;
            $sc['_siswa_count']      = $siswaCounts[(int) $sc['id']] ?? 0;
            $sc['_guru_count']       = $guruCounts[(int) $sc['id']] ?? 0;
            $sc['_ppdb_admin_count'] = $ppdbAdminCounts[(int) $sc['id']] ?? 0;
            $sc['_ppdb_count']       = $ppdbAppCounts[(int) $sc['id']] ?? 0;
            $eff                     = $eval['effective_status'];
            if (isset($counts[$eff])) {
                $counts[$eff]++;
            }
        }
        unset($sc);

        $orders = $db->table('subscription_orders o')
            ->select('o.*, sc.nama_sekolah, sc.slug')
            ->join('schools sc', 'sc.id = o.school_id', 'inner')
            ->orderBy("FIELD(o.status, 'pending', 'trial_active', 'approved', 'rejected', 'cancelled')", '', false)
            ->orderBy('o.id', 'DESC')
            ->limit(30)
            ->get()
            ->getResultArray();

        return view('platform/dashboard', [
            'title'      => 'Dashboard Platform Anjana',
            'activeMenu' => 'dashboard',
            'schools'    => $schools,
            'plans'      => $plans,
            'counts'     => $counts,
            'orders'     => $orders,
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
        $notes        = trim((string) ($this->request->getPost('subscription_notes') ?? ''));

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

        $updateSchool = [
            'status'              => $tenantStatus,
            'plan'                => $plan['code'],
            'paket_langganan'     => $plan['code'],
            'subscription_status' => $subStatus,
            'current_period_end'  => $periodEnd,
            'subscription_notes'  => $notes !== '' ? mb_substr($notes, 0, 250) : null,
            'updated_at'          => date('Y-m-d H:i:s'),
        ];

        if ($subStatus === SubscriptionService::STATUS_TRIAL) {
            $updateSchool['trial_ends_at'] = $periodEnd;
        }

        $db->table('schools')->where('id', $id)->update($updateSchool);

        return redirect()->to(site_url('platform/dashboard'))
            ->with('success', 'Langganan sekolah "' . $school['nama_sekolah'] . '" diperbarui (Paket: ' . $plan['name'] . ', Status: ' . $subStatus . ').');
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

        $baseTs = time();
        $isSamePlanOrRenewal = strtolower((string) ($school['plan'] ?? '')) === strtolower((string) ($order['plan_code'] ?? ''));
        if ($isSamePlanOrRenewal && ! empty($school['current_period_end']) && strtotime((string) $school['current_period_end']) > $baseTs && ($school['subscription_status'] ?? '') === 'active') {
            $baseTs = (int) strtotime((string) $school['current_period_end']);
        }
        $extendSpan = ($order['billing_cycle'] ?? 'monthly') === 'yearly' ? '+1 year' : '+1 month';
        $newEnd     = date('Y-m-d H:i:s', strtotime($extendSpan, $baseTs));
        $now        = date('Y-m-d H:i:s');

        $db->transBegin();
        $db->table('subscription_orders')->where('id', $orderId)->update([
            'status'      => 'approved',
            'paid_at'     => $order['paid_at'] ?? $now,
            'reviewed_by' => (int) session()->get('platform_user_id'),
            'reviewed_at' => $now,
            'updated_at'  => $now,
        ]);

        $db->table('schools')->where('id', (int) $order['school_id'])->update([
            'status'              => 'aktif',
            'plan'                => $order['plan_code'],
            'paket_langganan'     => $order['plan_code'],
            'subscription_status' => SubscriptionService::STATUS_ACTIVE,
            'current_period_end'  => $newEnd,
            'subscription_notes'  => 'Disetujui oleh Anjana (' . $order['order_code'] . ').',
            'updated_at'          => $now,
        ]);

        if ($db->transStatus() === false) {
            $db->transRollback();

            return redirect()->back()->with('error', 'Gagal memproses persetujuan order.');
        }

        $db->transCommit();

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

        $now = date('Y-m-d H:i:s');
        $db->table('subscription_orders')->where('id', $orderId)->update([
            'status'      => 'rejected',
            'reviewed_by' => (int) session()->get('platform_user_id'),
            'reviewed_at' => $now,
            'updated_at'  => $now,
        ]);

        return redirect()->to(site_url('platform/dashboard'))
            ->with('success', 'Order ' . $order['order_code'] . ' ditolak.');
    }
}
