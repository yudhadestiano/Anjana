<?php

namespace App\Controllers\Platform;

use App\Controllers\BaseController;
use App\Libraries\PlatformAuditLogger;
use App\Libraries\SubscriptionService;
use App\Models\PlanModel;

class Plans extends BaseController
{
    private const FEATURE_KEYS = ['ppdb', 'finance', 'presensi_gps', 'rapor_pdf', 'ekspor_penuh', 'portal_wali'];

    public function index()
    {
        $plans = (new PlanModel())
            ->orderBy('is_archived', 'ASC')
            ->orderBy('sort_order', 'ASC')
            ->orderBy('id', 'ASC')
            ->findAll();

        return view('platform/plans', [
            'title'      => 'Master Paket Langganan Anjana',
            'activeMenu' => 'plans',
            'plans'      => $plans,
        ]);
    }

    public function store()
    {
        $rules = [
            'code'          => 'required|min_length[2]|max_length[40]|alpha_dash|is_unique[plans.code]',
            'name'          => 'required|max_length[80]',
            'tagline'       => 'permit_empty|max_length[160]',
            'description'   => 'permit_empty|max_length[1000]',
            'price_monthly' => 'required|numeric|greater_than_equal_to[0]',
            'price_yearly'  => 'required|numeric|greater_than_equal_to[0]',
            'trial_days'    => 'required|is_natural',
            'max_students'  => 'permit_empty|is_natural_no_zero',
            'max_teachers'  => 'permit_empty|is_natural_no_zero',
            'features_text' => 'permit_empty|max_length[2000]',
            'sort_order'    => 'required|is_natural',
            'badge_label'   => 'permit_empty|max_length[40]',
            'cta_label'     => 'permit_empty|max_length[80]',
            'cta_url'       => 'permit_empty|max_length[255]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $code  = strtolower(trim((string) $this->request->getPost('code')));
        $model = new PlanModel();
        $model->insert([
            'code'                 => $code,
            'name'                 => trim((string) $this->request->getPost('name')),
            'tagline'              => trim((string) ($this->request->getPost('tagline') ?? '')) ?: null,
            'description'          => trim((string) ($this->request->getPost('description') ?? '')) ?: null,
            'price_monthly'        => (float) $this->request->getPost('price_monthly'),
            'price_yearly'         => (float) $this->request->getPost('price_yearly'),
            'trial_days'           => (int) $this->request->getPost('trial_days'),
            'max_students'         => trim((string) $this->request->getPost('max_students')) !== '' ? (int) $this->request->getPost('max_students') : null,
            'max_teachers'         => trim((string) $this->request->getPost('max_teachers')) !== '' ? (int) $this->request->getPost('max_teachers') : null,
            'features_text'        => trim((string) ($this->request->getPost('features_text') ?? '')) ?: null,
            'feature_flags'        => $this->extractFeatureFlagsJson(),
            'badge_label'          => trim((string) ($this->request->getPost('badge_label') ?? '')) ?: null,
            'cta_label'            => trim((string) ($this->request->getPost('cta_label') ?? '')) ?: null,
            'cta_url'              => trim((string) ($this->request->getPost('cta_url') ?? '')) ?: null,
            'sort_order'           => (int) $this->request->getPost('sort_order'),
            'is_active'            => $this->request->getPost('is_active') === '1' ? 1 : 0,
            'is_public'            => $this->request->getPost('is_public') === '1' ? 1 : 0,
            'show_on_registration' => $this->request->getPost('show_on_registration') === '1' ? 1 : 0,
            'is_archived'          => 0,
        ]);

        SubscriptionService::clearPlanCache();
        PlatformAuditLogger::record(
            'plan_created',
            'plan',
            (int) $model->getInsertID(),
            'Menambahkan master paket baru "' . $code . '".',
            ['code' => $code],
            (string) ($this->request->getIPAddress() ?: '')
        );

        return redirect()->to(site_url('platform/plans'))
            ->with('success', 'Master paket baru berhasil ditambahkan dan siap tampil.');
    }

    public function update(int $id)
    {
        $model = new PlanModel();
        $plan  = $model->find($id);
        if (! $plan) {
            return redirect()->back()->with('error', 'Master paket tidak ditemukan.');
        }

        $rules = [
            'name'          => 'required|max_length[80]',
            'tagline'       => 'permit_empty|max_length[160]',
            'description'   => 'permit_empty|max_length[1000]',
            'price_monthly' => 'required|numeric|greater_than_equal_to[0]',
            'price_yearly'  => 'required|numeric|greater_than_equal_to[0]',
            'trial_days'    => 'required|is_natural',
            'max_students'  => 'permit_empty|is_natural_no_zero',
            'max_teachers'  => 'permit_empty|is_natural_no_zero',
            'features_text' => 'permit_empty|max_length[2000]',
            'sort_order'    => 'required|is_natural',
            'badge_label'   => 'permit_empty|max_length[40]',
            'cta_label'     => 'permit_empty|max_length[80]',
            'cta_url'       => 'permit_empty|max_length[255]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $descPosted = $this->request->getPost('description');
        $description = $descPosted === null
            ? ($plan['description'] ?? null)
            : (trim((string) $descPosted) ?: null);

        $model->update($id, [
            'name'                 => trim((string) $this->request->getPost('name')),
            'tagline'              => trim((string) ($this->request->getPost('tagline') ?? '')) ?: null,
            'description'          => $description,
            'price_monthly'        => (float) $this->request->getPost('price_monthly'),
            'price_yearly'         => (float) $this->request->getPost('price_yearly'),
            'trial_days'           => (int) $this->request->getPost('trial_days'),
            'max_students'         => trim((string) $this->request->getPost('max_students')) !== '' ? (int) $this->request->getPost('max_students') : null,
            'max_teachers'         => trim((string) $this->request->getPost('max_teachers')) !== '' ? (int) $this->request->getPost('max_teachers') : null,
            'features_text'        => trim((string) ($this->request->getPost('features_text') ?? '')) ?: null,
            'feature_flags'        => $this->extractFeatureFlagsJson(),
            'badge_label'          => trim((string) ($this->request->getPost('badge_label') ?? '')) ?: null,
            'cta_label'            => trim((string) ($this->request->getPost('cta_label') ?? '')) ?: null,
            'cta_url'              => trim((string) ($this->request->getPost('cta_url') ?? '')) ?: null,
            'sort_order'           => (int) $this->request->getPost('sort_order'),
            'is_active'            => $this->request->getPost('is_active') === '1' ? 1 : 0,
            'is_public'            => $this->request->getPost('is_public') === '1' ? 1 : 0,
            'show_on_registration' => $this->request->getPost('show_on_registration') === '1' ? 1 : 0,
        ]);

        SubscriptionService::clearPlanCache();
        PlatformAuditLogger::record(
            'plan_updated',
            'plan',
            $id,
            'Memperbarui master paket "' . $plan['code'] . '".',
            ['code' => $plan['code']],
            (string) ($this->request->getIPAddress() ?: '')
        );

        return redirect()->to(site_url('platform/plans'))
            ->with('success', 'Master paket "' . $plan['code'] . '" berhasil disesuaikan. Perubahan harga, kuota, & masa trial langsung berlaku.');
    }

    public function archive(int $id)
    {
        $model = new PlanModel();
        $plan  = $model->find($id);
        if (! $plan) {
            return redirect()->back()->with('error', 'Master paket tidak ditemukan.');
        }

        if (strtolower((string) $plan['code']) === 'trial') {
            return redirect()->back()->with('error', 'Paket default "trial" tidak dapat diarsipkan.');
        }

        $newArchived = ((int) ($plan['is_archived'] ?? 0) === 1) ? 0 : 1;
        $updateData  = ['is_archived' => $newArchived];
        if ($newArchived === 1) {
            $updateData['is_active']            = 0;
            $updateData['is_public']            = 0;
            $updateData['show_on_registration'] = 0;
        }
        $model->update($id, $updateData);

        SubscriptionService::clearPlanCache();
        PlatformAuditLogger::record(
            $newArchived === 1 ? 'plan_archived' : 'plan_unarchived',
            'plan',
            $id,
            ($newArchived === 1 ? 'Mengarsipkan' : 'Memulihkan') . ' paket "' . $plan['code'] . '".',
            null,
            (string) ($this->request->getIPAddress() ?: '')
        );

        return redirect()->to(site_url('platform/plans'))
            ->with('success', 'Paket "' . $plan['code'] . '" berhasil ' . ($newArchived === 1 ? 'diarsipkan.' : 'dipulihkan dari arsip.'));
    }

    private function extractFeatureFlagsJson(): string
    {
        $posted = $this->request->getPost('feature_flags');
        if (! is_array($posted)) {
            // Jika seluruh checkbox dimatikan dan tidak ada array terkirim, seluruh fitur dinonaktifkan.
            return (string) json_encode(array_fill_keys(self::FEATURE_KEYS, false), JSON_UNESCAPED_SLASHES);
        }

        $out = [];
        foreach (self::FEATURE_KEYS as $k) {
            $out[$k] = isset($posted[$k]) && $posted[$k] === '1';
        }

        return (string) json_encode($out, JSON_UNESCAPED_SLASHES);
    }
}
