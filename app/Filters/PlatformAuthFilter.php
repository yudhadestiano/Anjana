<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class PlatformAuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $session = session();
        $userId  = (int) $session->get('platform_user_id');

        if ($session->get('platformLoggedIn') !== true || $userId <= 0) {
            return redirect()->to(site_url('platform/login'))->with('error', 'Silakan login sebagai Platform Owner Anjana terlebih dahulu.');
        }

        $db   = \Config\Database::connect();
        $user = $db->table('platform_users')
            ->where('id', $userId)
            ->where('is_active', 1)
            ->get()
            ->getRowArray();

        if (! $user) {
            $session->remove(['platformLoggedIn', 'platform_user_id', 'platform_username', 'platform_nama']);

            return redirect()->to(site_url('platform/login'))->with('error', 'Akun Platform Owner tidak aktif.');
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
