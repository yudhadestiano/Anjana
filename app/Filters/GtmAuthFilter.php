<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Guard ketat khusus Portal Divisi GTM / Tim Sales Anjana.
 * Menolak sesi sekolah, sesi platform owner, maupun akun GTM non-aktif atau di luar role yang diizinkan.
 */
class GtmAuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $session = session();
        $userId  = (int) $session->get('gtm_user_id');

        if ($session->get('gtmLoggedIn') !== true || $userId <= 0) {
            if ($request->isAJAX()) {
                return service('response')
                    ->setStatusCode(401)
                    ->setJSON([
                        'status'  => 'error',
                        'message' => 'Sesi GTM Team telah berakhir. Silakan login terlebih dahulu.',
                    ]);
            }

            return redirect()->to(site_url('gtm/login'))->with('error', 'Silakan login sebagai GTM Sales Team terlebih dahulu.');
        }

        $db   = \Config\Database::connect();
        $user = $db->table('gtm_users')
            ->where('id', $userId)
            ->where('is_active', 1)
            ->get()
            ->getRowArray();

        $allowedRoles = ['sales', 'gtm_lead'];
        if (! $user || ! in_array((string) ($user['role'] ?? ''), $allowedRoles, true)) {
            $session->remove(['gtmLoggedIn', 'gtm_user_id', 'gtm_username', 'gtm_nama', 'gtm_role']);
            if ($request->isAJAX()) {
                return service('response')
                    ->setStatusCode(401)
                    ->setJSON([
                        'status'  => 'error',
                        'message' => 'Akun GTM Team tidak aktif atau tidak sah.',
                    ]);
            }

            return redirect()->to(site_url('gtm/login'))->with('error', 'Akun GTM Team Anda tidak aktif.');
        }

        $role = (string) $user['role'];
        $session->set('gtm_role', $role);
        $session->set('gtm_nama', (string) $user['nama']);

        if (! empty($arguments) && ! in_array($role, $arguments, true)) {
            if ($request->isAJAX()) {
                return service('response')
                    ->setStatusCode(403)
                    ->setJSON([
                        'status'  => 'error',
                        'message' => 'Akses ditolak: fitur ini khusus untuk peran GTM terkait.',
                    ]);
            }

            return service('response')
                ->setStatusCode(403)
                ->setBody(view('errors/forbidden_gtm', ['role' => 'GTM (' . $role . ')']));
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
