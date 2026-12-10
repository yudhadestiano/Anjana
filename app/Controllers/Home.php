<?php

namespace App\Controllers;

use App\Libraries\AnjanaCms;
use App\Libraries\TenantContext;
use App\Models\PlanModel;
use App\Models\SchoolModel;

class Home extends BaseController
{
    public function index()
    {
        $plans = (new PlanModel())->getPublicPlans();
        $cms   = AnjanaCms::getHomepagePayload();
        $brand = $cms['sections']['header_footer']['brand_name'] ?? 'Anjana';

        return view('landing/index', [
            'title'               => $brand . ' — Platform SaaS Manajemen Sekolah Terpadu',
            'plans'               => $plans,
            'cms'                 => $cms,
            'activeSessionSchool' => TenantContext::activeSessionSummary(),
        ]);
    }

    public function portal()
    {
        return view('landing/portal', [
            'title'               => 'Masuk Portal Sekolah — Anjana',
            'activeSessionSchool' => TenantContext::activeSessionSummary(),
            'crossSchoolBlock'    => session()->getFlashdata('cross_school_block'),
        ]);
    }

    public function enterPortal()
    {
        $input = trim((string) $this->request->getPost('school_slug'));
        if ($input === '' || mb_strlen($input) > 150) {
            return redirect()->back()->withInput()->with('error', 'Masukkan nama sekolah yang valid.');
        }

        $school = (new SchoolModel())->findActiveByIdentifier($input);
        if (! $school) {
            return redirect()->back()->withInput()->with('error', 'Sekolah "' . $input . '" tidak ditemukan atau sedang dinonaktifkan.');
        }

        $active = TenantContext::activeSessionSummary();
        if ($active !== null) {
            if ((int) $school['id'] === (int) $active['school_id']) {
                return redirect()->to($active['dashboard_url']);
            }

            return redirect()->to(site_url('masuk'))
                ->with('cross_school_block', [
                    'from_name'     => $active['nama_sekolah'],
                    'from_role'     => $active['role'],
                    'dashboard_url' => $active['dashboard_url'],
                    'to_name'       => (string) $school['nama_sekolah'],
                    'to_slug'       => (string) $school['slug'],
                ])
                ->with('error', 'Tidak dapat masuk ke sekolah "' . $school['nama_sekolah'] . '" karena Anda masih berstatus login di sekolah "' . $active['nama_sekolah'] . '". Silakan logout terlebih dahulu.');
        }

        return redirect()->to(site_url('s/' . $school['slug'] . '/login'));
    }
}
