<?php

namespace App\Commands;

use App\Libraries\GtmLeadService;
use App\Libraries\GtmSchoolDirectoryService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Sinkronkan seluruh sekolah berkontak dari Database Nasional SQLite ke Dashboard GTM (`gtm_leads`).
 */
class SyncGtmLeads extends BaseCommand
{
    protected $group       = 'Anjana';
    protected $name        = 'anjana:sync-gtm-leads';
    protected $description = 'Sinkronkan sekolah yang sudah punya WA/Email dari sekolah_indonesia.db ke Dashboard GTM (gtm_leads).';
    protected $usage       = 'anjana:sync-gtm-leads [--kota Bekasi] [--jenjang ALL] [--limit 1000]';
    protected $options     = [
        '--kota'    => 'Filter substring kabupaten/kota (opsional).',
        '--jenjang' => 'Filter jenjang (SD/SMP/SMA/SMK/ALL).',
        '--limit'   => 'Maksimal baris yang disinkronkan (default: 1000).',
    ];

    public function run(array $params)
    {
        $kota    = (string) (CLI::getOption('kota') ?? '');
        $jenjang = strtoupper((string) (CLI::getOption('jenjang') ?? 'ALL'));
        $limit   = max(1, (int) (CLI::getOption('limit') ?? 1000));

        $dir = new GtmSchoolDirectoryService();
        if (! $dir->isAvailable()) {
            CLI::error($dir->getError());

            return EXIT_ERROR;
        }

        $schools = $dir->findAllContacted([
            'kota'    => $kota,
            'jenjang' => $jenjang,
            'status'  => 'ALL',
        ], $limit);

        $res = GtmLeadService::syncSchoolsToCrm($schools);

        CLI::write(
            sprintf(
                '[Anjana GTM Sync] Diperiksa=%d | Ditambahkan ke CRM=%d | Diperbarui=%d | Dilewati=%d',
                count($schools),
                $res['added'],
                $res['updated'],
                $res['skipped']
            ),
            'green'
        );

        return EXIT_SUCCESS;
    }
}
