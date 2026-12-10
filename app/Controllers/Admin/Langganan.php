<?php

namespace App\Controllers\Admin;

use App\Libraries\SubscriptionService;
use App\Models\PlanModel;

class Langganan extends BaseAdminController
{
    public function index()
    {
        $profil       = profil_sekolah(true);
        $subscription = SubscriptionService::evaluate($profil);
        $studentQuota = SubscriptionService::checkEntityQuota($this->schoolId, 'siswa', $profil);
        $teacherQuota = SubscriptionService::checkEntityQuota($this->schoolId, 'guru', $profil);
        $plans        = (new PlanModel())->getActivePlans();

        $orders = $this->db->table('subscription_orders')
            ->where('school_id', $this->schoolId)
            ->orderBy('id', 'DESC')
            ->limit(20)
            ->get()
            ->getResultArray();

        return view('admin/langganan/index', [
            'title'        => 'Paket & Langganan Sekolah',
            'activeMenu'   => 'langganan',
            'profil'       => $profil,
            'subscription' => $subscription,
            'studentQuota' => $studentQuota,
            'teacherQuota' => $teacherQuota,
            'plans'        => $plans,
            'orders'       => $orders,
        ]);
    }

    public function requestUpgrade()
    {
        $planCode     = strtolower(trim((string) $this->request->getPost('plan_code')));
        $billingCycle = strtolower(trim((string) ($this->request->getPost('billing_cycle') ?? 'monthly')));
        $notes        = trim((string) ($this->request->getPost('notes') ?? ''));

        if (! in_array($billingCycle, ['monthly', 'yearly'], true)) {
            $billingCycle = 'monthly';
        }

        $plan = (new PlanModel())->findByCode($planCode);
        if (! $plan || (int) ($plan['is_active'] ?? 0) !== 1 || $plan['code'] === 'trial') {
            return redirect()->back()->with('error', 'Pilih paket berbayar aktif yang valid untuk diajukan.');
        }

        $amount = $billingCycle === 'yearly'
            ? (float) ($plan['price_yearly'] ?? 0)
            : (float) ($plan['price_monthly'] ?? 0);

        $orderCode = 'ORD-' . strtoupper(bin2hex(random_bytes(4)));
        $now       = date('Y-m-d H:i:s');

        $this->db->table('subscription_orders')->insert([
            'school_id'     => $this->schoolId,
            'order_code'    => $orderCode,
            'plan_code'     => $plan['code'],
            'billing_cycle' => $billingCycle,
            'amount'        => $amount,
            'status'        => 'pending',
            'notes'         => $notes !== '' ? mb_substr($notes, 0, 250) : ('Pengajuan paket ' . $plan['name'] . ' oleh admin sekolah.'),
            'created_at'    => $now,
            'updated_at'    => $now,
        ]);

        return redirect()->to(site_url('admin/langganan'))
            ->with('success', 'Pengajuan paket "' . $plan['name'] . '" berhasil dicatat (Kode Order: ' . $orderCode . '). Tim Anjana akan memverifikasi aktivasi paket Anda.');
    }
}
