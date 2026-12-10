<?php

namespace App\Controllers\Finance;

use App\Controllers\BaseController;
use CodeIgniter\Database\BaseConnection;

abstract class BaseFinanceController extends BaseController
{
    protected BaseConnection $db;
    protected int $schoolId = 0;

    public function initController(
        \CodeIgniter\HTTP\RequestInterface $request,
        \CodeIgniter\HTTP\ResponseInterface $response,
        \Psr\Log\LoggerInterface $logger
    ) {
        parent::initController($request, $response, $logger);
        $this->db       = \Config\Database::connect();
        $this->schoolId = $this->currentSchoolId();
    }

    protected function getActiveTahunAjaran(): ?array
    {
        $row = $this->db->table('tahun_ajaran')
            ->where('school_id', $this->schoolId)
            ->where('is_aktif', 1)
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    protected function findOwned(string $table, int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        $row = $this->db->table($table)
            ->where('id', $id)
            ->where('school_id', $this->schoolId)
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    protected function existsOwned(string $table, int $id): bool
    {
        if ($id <= 0) {
            return false;
        }

        return $this->db->table($table)
            ->where('id', $id)
            ->where('school_id', $this->schoolId)
            ->countAllResults() > 0;
    }
}
