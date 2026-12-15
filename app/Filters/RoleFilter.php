<?php

namespace App\Filters;

use App\Libraries\SubscriptionService;
use App\Libraries\TenantContext;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class RoleFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $session = session();

        if ($session->get('isLoggedIn') !== true || empty($session->get('user_id')) || (int) $session->get('school_id') <= 0) {
            if ($request->isAJAX()) {
                return service('response')
                    ->setStatusCode(401)
                    ->setJSON([
                        'status'  => 'error',
                        'message' => 'Sesi Anda telah berakhir. Silakan login kembali.',
                        'data'    => null,
                    ]);
            }

            return redirect()->to(site_url('login'))->with('error', 'Silakan login terlebih dahulu.');
        }

        $sessSchoolId = (int) $session->get('school_id');

        // Verifikasi user, school_id sesi, dan status aktif sekolah langsung terhadap DB server
        $db   = \Config\Database::connect();
        $user = $db->table('users u')
            ->select('u.id, u.school_id, u.role, u.is_active, sc.slug as school_slug, sc.status as school_status, sc.nama_sekolah, sc.plan, sc.paket_langganan, sc.subscription_status, sc.current_period_end, sc.subscription_notes')
            ->join('schools sc', 'sc.id = u.school_id', 'inner')
            ->where('u.id', (int) $session->get('user_id'))
            ->get()
            ->getRowArray();

        if (
            ! $user
            || (int) $user['is_active'] !== 1
            || (int) $user['school_id'] !== $sessSchoolId
            || in_array((string) ($user['school_status'] ?? 'suspended'), ['suspended', 'pending_verification'], true)
        ) {
            TenantContext::clear();
            $session->destroy();
            if ($request->isAJAX()) {
                return service('response')
                    ->setStatusCode(401)
                    ->setJSON([
                        'status'  => 'error',
                        'message' => 'Akun atau sekolah Anda tidak aktif. Silakan hubungi administrator.',
                        'data'    => null,
                    ]);
            }

            return redirect()->to(site_url('login'))->with('error', 'Sesi atau sekolah Anda tidak aktif.');
        }

        TenantContext::set((int) $user['school_id']);
        $role       = $user['role'];
        $schoolSlug = (string) ($user['school_slug'] ?? 'default');
        $session->set('role', $role);
        $session->set('school_slug', $schoolSlug);

        $incomingRequest = service('request');
        $requestedSlug   = trim((string) ($incomingRequest->getGet('school') ?? $incomingRequest->getPost('school_slug') ?? ''));
        if ($requestedSlug !== '' && strtolower($requestedSlug) !== strtolower($schoolSlug)) {
            if ($request->isAJAX()) {
                return service('response')
                    ->setStatusCode(403)
                    ->setJSON([
                        'status'  => 'error',
                        'message' => 'Akses lintas sekolah ditolak.',
                        'data'    => null,
                    ]);
            }

            return service('response')
                ->setStatusCode(403)
                ->setBody(view('errors/forbidden', ['role' => $role]));
        }

        if (! empty($arguments) && ! in_array($role, $arguments, true)) {
            if ($request->isAJAX()) {
                return service('response')
                    ->setStatusCode(403)
                    ->setJSON([
                        'status'  => 'error',
                        'message' => 'Anda tidak memiliki izin untuk mengakses resource ini.',
                        'data'    => null,
                    ]);
            }

            return service('response')
                ->setStatusCode(403)
                ->setBody(view('errors/forbidden', ['role' => $role]));
        }

        $subscription = SubscriptionService::evaluate([
            'status'              => $user['school_status'],
            'plan'                => $user['plan'] ?? null,
            'paket_langganan'     => $user['paket_langganan'] ?? null,
            'subscription_status' => $user['subscription_status'] ?? null,
            'current_period_end'  => $user['current_period_end'] ?? null,
            'subscription_notes'  => $user['subscription_notes'] ?? null,
        ]);

        if ($subscription['is_blocked']) {
            if ($request->isAJAX()) {
                return service('response')
                    ->setStatusCode(403)
                    ->setJSON([
                        'status'  => 'error',
                        'code'    => $subscription['block_code'] ?: 'SUBSCRIPTION_EXPIRED',
                        'message' => $subscription['block_reason'],
                        'data'    => [
                            'plan'                => $subscription['plan'],
                            'subscription_status' => $subscription['effective_status'],
                            'current_period_end'  => $subscription['current_period_end'],
                        ],
                    ]);
            }

            return service('response')
                ->setStatusCode(403)
                ->setBody(view('errors/subscription_expired', [
                    'schoolName'   => (string) ($user['nama_sekolah'] ?? 'Sekolah'),
                    'role'         => $role,
                    'subscription' => $subscription,
                ]));
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // No post-processing needed
    }
}
