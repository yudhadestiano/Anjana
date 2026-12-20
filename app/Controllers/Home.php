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
            'title'                   => 'Masuk Portal Sekolah — Anjana',
            'activeSessionSchool'     => TenantContext::activeSessionSummary(),
            'crossSchoolBlock'        => session()->getFlashdata('cross_school_block'),
            'portalMatches'           => session()->getFlashdata('portal_matches') ?? [],
            'portalQuery'             => (string) (session()->getFlashdata('portal_query') ?? ''),
            'portalMode'              => (string) (session()->getFlashdata('portal_mode') ?? 'login'),
            'availableClaim'          => (string) (session()->getFlashdata('available_school_claim') ?? ''),
            'portalAlreadyRegistered' => session()->getFlashdata('portal_already_registered'),
        ]);
    }

    public function enterPortal()
    {
        $input  = trim((string) $this->request->getPost('school_slug'));
        $intent = strtolower(trim((string) ($this->request->getPost('intent') ?? 'login')));
        if (! in_array($intent, ['check', 'login'], true)) {
            $intent = 'login';
        }
        $source   = strtolower(trim((string) ($this->request->getPost('source_page') ?? 'portal')));
        $backUrl  = $source === 'home' ? (site_url('/') . '#portal-finder') : site_url('masuk');

        if ($input === '' || mb_strlen($input) < 3 || mb_strlen($input) > 150) {
            return redirect()->to($backUrl)
                ->withInput()
                ->with('portal_intent', $intent)
                ->with('error', 'Masukkan nama sekolah minimal 3 karakter.');
        }

        $schoolModel = new SchoolModel();
        $school      = $schoolModel->findActiveByIdentifier($input);
        $active      = TenantContext::activeSessionSummary();

        // Mode 1: Cek ketersediaan nama sekolah untuk Trial 14 Hari
        if ($intent === 'check') {
            if ($school) {
                return redirect()->to(site_url('masuk'))
                    ->withInput()
                    ->with('portal_already_registered', [
                        'nama_sekolah' => (string) $school['nama_sekolah'],
                        'slug'         => (string) $school['slug'],
                        'jenjang'      => (string) ($school['jenjang'] ?? 'Sekolah'),
                        'query'        => $input,
                    ]);
            }

            $matches = $schoolModel->searchActiveByName($input, 6);
            if ($matches !== []) {
                return redirect()->to(site_url('masuk'))
                    ->withInput()
                    ->with('portal_matches', $matches)
                    ->with('portal_query', $input)
                    ->with('portal_mode', 'check');
            }

            if ($active !== null) {
                return redirect()->to(site_url('masuk'))
                    ->withInput()
                    ->with('available_school_claim', $input);
            }

            return redirect()->to(site_url('daftar-sekolah?plan=starter&school_name=' . rawurlencode($input) . '&available=1'));
        }

        // Mode 2: Masuk sekolah terdaftar (aman dari typo wali murid/guru)
        if ($school) {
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

        $matches = $schoolModel->searchActiveByName($input, 6);
        if ($matches !== []) {
            return redirect()->to(site_url('masuk'))
                ->withInput()
                ->with('portal_matches', $matches)
                ->with('portal_query', $input)
                ->with('portal_mode', 'login');
        }

        return redirect()->to($backUrl)
            ->withInput()
            ->with('portal_intent', 'login')
            ->with('error', 'Sekolah "' . $input . '" belum ditemukan. Periksa kembali ejaan nama atau kode sekolah Anda.');
    }

    public function manifest(?string $slug = null)
    {
        $school = null;
        if ($slug !== null && trim($slug) !== '' && strtolower(trim($slug)) !== 'default') {
            $school = (new SchoolModel())->findActiveByIdentifier(trim($slug));
        }

        if (! $school) {
            $school = profil_sekolah();
        }

        $effectiveSlug = trim((string) ($school['slug'] ?? 'default')) ?: 'default';
        $nama          = trim((string) ($school['nama_sekolah'] ?? 'Portal Sekolah Anjana')) ?: 'Portal Sekolah Anjana';
        $shortName     = mb_substr($nama, 0, 24);
        $rawTheme      = trim((string) ($school['warna_tema'] ?? '#19377D'));
        $themeHex      = preg_match('/^#[0-9a-fA-F]{6}$/', $rawTheme) === 1 ? $rawTheme : '#19377D';
        $version       = ! empty($school['updated_at']) ? (string) $school['updated_at'] : '1';
        $logoUrl       = site_url('media/sekolah/logo') . '?v=' . rawurlencode($version)
            . ($effectiveSlug !== 'default' ? '&school=' . rawurlencode($effectiveSlug) : '');

        $startUrl = $effectiveSlug !== 'default'
            ? site_url('s/' . $effectiveSlug . '/login')
            : site_url('login');

        $manifest = [
            'name'             => $nama . ' — Portal Sekolah',
            'short_name'       => $shortName,
            'description'      => 'Portal akademik, presensi, rapor, dan pembayaran SPP ' . $nama . '.',
            'start_url'        => $startUrl,
            'scope'            => site_url('/'),
            'display'          => 'standalone',
            'orientation'      => 'portrait-primary',
            'theme_color'      => $themeHex,
            'background_color' => '#FFFFFF',
            'icons'            => [
                [
                    'src'     => $logoUrl,
                    'sizes'   => '192x192',
                    'type'    => 'image/png',
                    'purpose' => 'any maskable',
                ],
                [
                    'src'     => $logoUrl,
                    'sizes'   => '512x512',
                    'type'    => 'image/png',
                    'purpose' => 'any',
                ],
            ],
        ];

        return $this->response
            ->setStatusCode(200)
            ->setHeader('Content-Type', 'application/manifest+json; charset=utf-8')
            ->setHeader('Cache-Control', 'public, max-age=1800')
            ->setBody((string) json_encode($manifest, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    }

    public function proposal()
    {
        $students = (int) ($this->request->getGet('students') ?? 300);
        if ($students < 50) {
            $students = 50;
        } elseif ($students > 2000) {
            $students = 2000;
        }

        $cms   = AnjanaCms::getHomepagePayload();
        $plans = (new PlanModel())->getPublicPlans();

        return view('landing/proposal_pdf', [
            'title'    => 'Proposal Penawaran Resmi Anjana SaaS untuk Sekolah & Yayasan',
            'students' => $students,
            'cms'      => $cms,
            'plans'    => $plans,
        ]);
    }
}
