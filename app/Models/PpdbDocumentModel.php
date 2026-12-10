<?php

namespace App\Models;

use App\Models\Traits\TenantScopedTrait;
use CodeIgniter\Model;

class PpdbDocumentModel extends Model
{
    use TenantScopedTrait;

    protected $table         = 'ppdb_documents';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'school_id',
        'applicant_id',
        'jenis_dokumen',
        'nama_file_asli',
        'file_path',
        'mime_type',
        'file_size',
        'status_verifikasi',
        'catatan_verifikasi',
        'verified_by_user_id',
        'verified_at',
    ];
}
