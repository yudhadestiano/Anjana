<?php

namespace App\Models;

use App\Models\Traits\TenantScopedTrait;
use CodeIgniter\Model;

class PpdbPeriodModel extends Model
{
    use TenantScopedTrait;

    protected $table         = 'ppdb_periods';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'school_id',
        'tahun_ajaran_id',
        'nama_periode',
        'jalur',
        'public_code',
        'tanggal_mulai',
        'tanggal_selesai',
        'kuota',
        'biaya_pendaftaran',
        'is_re_registration_paid',
        'biaya_daftar_ulang',
        'is_aktif',
        'is_announced',
        'announced_at',
        're_registration_instructions',
        're_registration_payment_instructions',
        're_registration_deadline',
        'keterangan',
    ];
}
