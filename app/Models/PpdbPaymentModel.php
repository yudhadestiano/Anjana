<?php

namespace App\Models;

use App\Models\Traits\TenantScopedTrait;
use CodeIgniter\Model;

class PpdbPaymentModel extends Model
{
    use TenantScopedTrait;

    protected $table         = 'ppdb_re_registration_payments';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'school_id',
        'applicant_id',
        'period_id',
        'nominal',
        'status',
        'metode_bayar',
        'nama_pengirim',
        'tanggal_bayar',
        'catatan_pendaftar',
        'bukti_nama_asli',
        'bukti_file_path',
        'bukti_mime_type',
        'bukti_file_size',
        'catatan_admin',
        'verified_by_user_id',
        'verified_at',
    ];
}
