<?php

namespace App\Controllers\Admin;

use App\Libraries\ActivityAuditService;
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

        $pendingOrder = $this->db->table('subscription_orders')
            ->where('school_id', $this->schoolId)
            ->where('status', 'pending')
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();

        return view('admin/langganan/index', [
            'title'          => 'Paket & Langganan Sekolah',
            'activeMenu'     => 'langganan',
            'profil'         => $profil,
            'subscription'   => $subscription,
            'studentQuota'   => $studentQuota,
            'teacherQuota'   => $teacherQuota,
            'plans'          => $plans,
            'orders'         => $orders,
            'pendingOrder'   => $pendingOrder,
            'hasGatewayKey'  => trim((string) env('PAYMENT_GATEWAY_SERVER_KEY', '')) !== '',
        ]);
    }

    public function requestUpgrade()
    {
        $planCode       = strtolower(trim((string) $this->request->getPost('plan_code')));
        $billingCycle   = strtolower(trim((string) ($this->request->getPost('billing_cycle') ?? 'monthly')));
        $paymentChannel = strtolower(trim((string) ($this->request->getPost('payment_channel') ?? 'qris')));
        $notes          = trim((string) ($this->request->getPost('notes') ?? ''));

        if (! in_array($billingCycle, ['monthly', 'yearly'], true)) {
            $billingCycle = 'monthly';
        }
        if (! in_array($paymentChannel, ['qris', 'va_bca', 'va_bni', 'va_mandiri', 'transfer_manual'], true)) {
            $paymentChannel = 'qris';
        }

        // Cegah penumpukan order pending ganda (GAP P2-10)
        $existingPending = $this->db->table('subscription_orders')
            ->where('school_id', $this->schoolId)
            ->where('status', 'pending')
            ->get()
            ->getRowArray();
        if ($existingPending) {
            return redirect()->to(site_url('admin/langganan'))
                ->with('error', 'Anda masih memiliki tagihan order pending (' . $existingPending['order_code'] . '). Silakan selesaikan pembayaran atau batalkan order tersebut terlebih dahulu.');
        }

        $plan = (new PlanModel())->findByCode($planCode);
        if (! $plan || (int) ($plan['is_active'] ?? 0) !== 1 || $plan['code'] === 'trial') {
            return redirect()->back()->with('error', 'Pilih paket berbayar aktif yang valid untuk diajukan.');
        }

        $amount = $billingCycle === 'yearly'
            ? (float) ($plan['price_yearly'] ?? 0)
            : (float) ($plan['price_monthly'] ?? 0);

        $orderCode     = 'ORD-' . strtoupper(bin2hex(random_bytes(4)));
        $paymentMethod = $paymentChannel === 'transfer_manual' ? 'manual_transfer' : 'gateway_instant';
        $gatewayRef    = 'PAY-' . strtoupper(bin2hex(random_bytes(5)));
        $now           = date('Y-m-d H:i:s');

        $this->db->table('subscription_orders')->insert([
            'school_id'         => $this->schoolId,
            'order_code'        => $orderCode,
            'plan_code'         => $plan['code'],
            'billing_cycle'     => $billingCycle,
            'amount'            => $amount,
            'payment_method'    => $paymentMethod,
            'payment_channel'   => $paymentChannel,
            'gateway_reference' => $gatewayRef,
            'checkout_url'      => site_url('admin/langganan?pay_order=' . $orderCode),
            'status'            => 'pending',
            'notes'             => $notes !== '' ? mb_substr($notes, 0, 250) : ('Pengajuan paket ' . $plan['name'] . ' via ' . strtoupper($paymentChannel)),
            'created_at'        => $now,
            'updated_at'        => $now,
        ]);

        ActivityAuditService::log(
            $this->schoolId,
            'langganan',
            'subscription_orders',
            (int) $this->db->insertID(),
            'create_order',
            'Membuat order paket ' . $plan['code'] . ' (' . $orderCode . ') Rp' . number_format($amount, 0, ',', '.'),
            null,
            ['order_code' => $orderCode, 'plan_code' => $plan['code'], 'channel' => $paymentChannel],
            null,
            null,
            $this->db
        );

        return redirect()->to(site_url('admin/langganan'))
            ->with('success', 'Order ' . $orderCode . ' dibuat (Rp ' . number_format($amount, 0, ',', '.') . '). Selesaikan pembayaran instan atau unggah bukti transfer di bawah ini.');
    }

    /**
     * Pembayaran Instan (Mode Sandbox/Simulasi bila kredensial PG live belum diset, atau redirect/konfirmasi PG).
     */
    public function payInstant(int $orderId)
    {
        $order = $this->db->table('subscription_orders')
            ->where('id', $orderId)
            ->where('school_id', $this->schoolId)
            ->get()
            ->getRowArray();

        if (! $order || $order['status'] !== 'pending') {
            return redirect()->to(site_url('admin/langganan'))->with('error', 'Order tidak ditemukan atau tidak lagi berstatus pending.');
        }

        // Bila nominal 0 atau mode sandbox PG aktif (tidak ada PAYMENT_GATEWAY_SERVER_KEY live), aktifkan langsung secara transaksional
        $serverKey = trim((string) env('PAYMENT_GATEWAY_SERVER_KEY', ''));
        if ($serverKey !== '' && (float) $order['amount'] > 0) {
            return redirect()->to(site_url('admin/langganan'))
                ->with('info', 'Mode Payment Gateway Live aktif: silakan selesaikan pembayaran pada channel ' . strtoupper((string) ($order['payment_channel'] ?? 'QRIS')) . ' dengan referensi ' . ($order['gateway_reference'] ?? $order['order_code']) . '. Paket otomatis aktif saat webhook diterima.');
        }

        $activated = $this->activateOrderTransactionally($order, 'Sandbox Instant Gateway (' . strtoupper((string) ($order['payment_channel'] ?? 'QRIS')) . ')');
        if (! $activated) {
            return redirect()->to(site_url('admin/langganan'))->with('error', 'Gagal memproses pembayaran paket.');
        }

        return redirect()->to(site_url('admin/langganan'))
            ->with('success', 'Pembayaran order ' . $order['order_code'] . ' terkonfirmasi! Paket ' . strtoupper((string) $order['plan_code']) . ' langsung aktif tanpa kehilangan data.');
    }

    public function uploadProof(int $orderId)
    {
        $order = $this->db->table('subscription_orders')
            ->where('id', $orderId)
            ->where('school_id', $this->schoolId)
            ->get()
            ->getRowArray();

        if (! $order || $order['status'] !== 'pending') {
            return redirect()->to(site_url('admin/langganan'))->with('error', 'Order tidak ditemukan atau sudah diproses.');
        }

        $file = $this->request->getFile('bukti_bayar');
        if (! $file || ! $file->isValid()) {
            return redirect()->back()->with('error', 'Pilih file bukti transfer (JPG/PNG/PDF maks. 2 MB).');
        }
        $ext = strtolower((string) $file->getClientExtension());
        if (! in_array($ext, ['jpg', 'jpeg', 'png', 'pdf'], true) || $file->getSize() > 2 * 1024 * 1024) {
            return redirect()->back()->with('error', 'Format bukti transfer harus JPG, PNG, atau PDF maksimal 2 MB.');
        }

        $dir = WRITEPATH . 'uploads/' . $this->schoolId . '/langganan';
        if (! is_dir($dir) && ! mkdir($dir, 0755, true) && ! is_dir($dir)) {
            return redirect()->back()->with('error', 'Direktori penyimpanan bukti bayar gagal dibuat.');
        }
        $newName = $file->getRandomName();
        if (! $file->move($dir, $newName)) {
            return redirect()->back()->with('error', 'Gagal menyimpan file bukti transfer.');
        }

        $this->db->table('subscription_orders')
            ->where('id', $orderId)
            ->where('school_id', $this->schoolId)
            ->update([
                'payment_method'   => 'manual_transfer',
                'bukti_bayar_path' => $newName,
                'notes'            => 'Bukti transfer diunggah oleh Admin Sekolah pada ' . date('Y-m-d H:i'),
                'updated_at'       => date('Y-m-d H:i:s'),
            ]);

        // Kirim foto/PDF bukti transfer & rincian order ke Telegram Owner (non-blocking)
        try {
            $schoolRow = $this->db->table('schools')->where('id', $this->schoolId)->get()->getRowArray() ?: profil_sekolah(true);
            (new \App\Libraries\TelegramNotifier($this->db))->notifyPaymentProofUploaded(
                $schoolRow,
                $order,
                $dir . DIRECTORY_SEPARATOR . $newName
            );
        } catch (\Throwable $e) {
            log_message('warning', '[Langganan] Telegram uploadProof notify error: ' . $e->getMessage());
        }

        return redirect()->to(site_url('admin/langganan'))
            ->with('success', 'Bukti transfer untuk ' . $order['order_code'] . ' berhasil diunggah. Tim Anjana akan segera memverifikasi.');
    }

    public function cancelOrder(int $orderId)
    {
        $order = $this->db->table('subscription_orders')
            ->where('id', $orderId)
            ->where('school_id', $this->schoolId)
            ->get()
            ->getRowArray();

        if (! $order || $order['status'] !== 'pending') {
            return redirect()->to(site_url('admin/langganan'))->with('error', 'Hanya order berstatus pending yang dapat dibatalkan.');
        }

        $this->db->table('subscription_orders')
            ->where('id', $orderId)
            ->where('school_id', $this->schoolId)
            ->update([
                'status'     => 'cancelled',
                'notes'      => 'Dibatalkan oleh Admin Sekolah pada ' . date('Y-m-d H:i'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

        ActivityAuditService::log($this->schoolId, 'langganan', 'subscription_orders', $orderId, 'cancel_order', 'Membatalkan order ' . $order['order_code'], null, null, null, null, $this->db);

        return redirect()->to(site_url('admin/langganan'))->with('success', 'Order ' . $order['order_code'] . ' telah dibatalkan.');
    }

    public function cancelSubscription()
    {
        $reason = trim((string) ($this->request->getPost('cancel_reason') ?? ''));
        if (mb_strlen($reason) < 5) {
            return redirect()->to(site_url('admin/langganan'))->with('error', 'Tuliskan alasan singkat pembatalan langganan (minimal 5 karakter).');
        }

        $school = $this->db->table('schools')->where('id', $this->schoolId)->get()->getRowArray();
        if (! $school) {
            return redirect()->to(site_url('admin/langganan'))->with('error', 'Data sekolah tidak ditemukan.');
        }

        $now = date('Y-m-d H:i:s');
        $this->db->table('schools')->where('id', $this->schoolId)->update([
            'subscription_notes' => '[PERMINTAAN BERHENTI] ' . mb_substr($reason, 0, 180) . ' (' . $now . '). Silakan ekspor data sebelum masa retensi 90 hari berakhir.',
            'updated_at'         => $now,
        ]);

        if ($this->db->tableExists('uu_pdp_requests')) {
            $this->db->table('uu_pdp_requests')->insert([
                'school_id'            => $this->schoolId,
                'requester_type'       => 'admin',
                'requester_name'       => (string) (session()->get('display_name') ?? 'Admin Sekolah'),
                'requester_contact'    => (string) ($school['email_sekolah'] ?? ''),
                'request_type'         => 'ekspor_data',
                'target_entity'        => 'subscription_cancellation',
                'target_id'            => $this->schoolId,
                'reason'               => $reason,
                'status'               => 'pending',
                'created_at'           => $now,
                'updated_at'           => $now,
            ]);
        }

        ActivityAuditService::log($this->schoolId, 'langganan', 'schools', $this->schoolId, 'cancel_subscription', 'Mengajukan penghentian langganan: ' . $reason, null, null, null, null, $this->db);

        return redirect()->to(site_url('admin/langganan'))
            ->with('success', 'Permintaan penghentian perpanjangan telah dicatat. Anda tetap dapat menggunakan paket hingga akhir masa aktif dan mengunduh seluruh backup data di menu Ekspor & Backup.');
    }

    /**
     * Endpoint Webhook Payment Gateway (verifikasi tanda tangan HMAC SHA-256).
     */
    public function webhook()
    {
        $rawBody   = (string) $this->request->getBody();
        $secret    = trim((string) env('PAYMENT_WEBHOOK_SECRET', ''));
        $signature = trim((string) ($this->request->getHeaderLine('X-Callback-Signature') ?: $this->request->getHeaderLine('X-Signature')));

        if ($secret === '' || $signature === '' || ! hash_equals(hash_hmac('sha256', $rawBody, $secret), $signature)) {
            return $this->response->setStatusCode(403)->setJSON(['ok' => false, 'message' => 'Signature webhook tidak valid.']);
        }

        $payload   = json_decode($rawBody, true);
        $orderCode = is_array($payload) ? trim((string) ($payload['order_code'] ?? '')) : '';
        $status    = is_array($payload) ? strtolower(trim((string) ($payload['status'] ?? ''))) : '';

        if ($orderCode === '' || ! in_array($status, ['paid', 'settlement', 'captured'], true)) {
            return $this->response->setStatusCode(400)->setJSON(['ok' => false, 'message' => 'Payload tidak valid atau belum lunas.']);
        }

        $order = $this->db->table('subscription_orders')->where('order_code', $orderCode)->get()->getRowArray();
        if (! $order) {
            return $this->response->setStatusCode(404)->setJSON(['ok' => false, 'message' => 'Order tidak ditemukan.']);
        }
        if ($order['status'] === 'approved') {
            return $this->response->setStatusCode(200)->setJSON(['ok' => true, 'message' => 'Idempotent: sudah aktif.']);
        }

        $ok = $this->activateOrderTransactionally($order, 'Payment Gateway Webhook (' . $orderCode . ')');

        return $this->response->setStatusCode($ok ? 200 : 500)->setJSON(['ok' => $ok]);
    }

    /**
     * @param array<string, mixed> $order
     */
    private function activateOrderTransactionally(array $order, string $sourceNote): bool
    {
        $schoolId = (int) $order['school_id'];
        $school   = $this->db->table('schools')->where('id', $schoolId)->get()->getRowArray();
        if (! $school) {
            return false;
        }

        $baseTs              = time();
        $isSamePlanOrRenewal = strtolower((string) ($school['plan'] ?? '')) === strtolower((string) ($order['plan_code'] ?? ''));
        if ($isSamePlanOrRenewal && ! empty($school['current_period_end']) && strtotime((string) $school['current_period_end']) > $baseTs && ($school['subscription_status'] ?? '') === 'active') {
            $baseTs = (int) strtotime((string) $school['current_period_end']);
        }
        $extendSpan = ($order['billing_cycle'] ?? 'monthly') === 'yearly' ? '+1 year' : '+1 month';
        $newEnd     = date('Y-m-d H:i:s', strtotime($extendSpan, $baseTs));
        $now        = date('Y-m-d H:i:s');

        $this->db->transBegin();
        $this->db->table('subscription_orders')
            ->where('id', (int) $order['id'])
            ->where('status', 'pending')
            ->update([
                'status'     => 'approved',
                'paid_at'    => $now,
                'notes'      => $sourceNote,
                'updated_at' => $now,
            ]);

        if ($this->db->affectedRows() !== 1) {
            $this->db->transRollback();

            return false;
        }

        $this->db->table('schools')->where('id', $schoolId)->update([
            'status'              => 'aktif',
            'plan'                => $order['plan_code'],
            'paket_langganan'     => $order['plan_code'],
            'subscription_status' => SubscriptionService::STATUS_ACTIVE,
            'current_period_end'  => $newEnd,
            'subscription_notes'  => 'Aktif via ' . $sourceNote . ' s.d. ' . $newEnd,
            'updated_at'          => $now,
        ]);

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();

            return false;
        }
        $this->db->transCommit();

        ActivityAuditService::log($schoolId, 'langganan', 'schools', $schoolId, 'activate_subscription', 'Paket ' . $order['plan_code'] . ' aktif s.d. ' . $newEnd . ' via ' . $sourceNote, null, ['plan' => $order['plan_code'], 'current_period_end' => $newEnd], null, null, $this->db);

        try {
            (new \App\Libraries\TelegramNotifier($this->db))->notifyOrderPaid($school, $order, $sourceNote, $newEnd);
        } catch (\Throwable $e) {
            log_message('warning', '[Langganan] Telegram orderPaid notify error: ' . $e->getMessage());
        }

        return true;
    }
}
