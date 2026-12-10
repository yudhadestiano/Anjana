<?php

namespace App\Models;

use App\Models\Traits\TenantScopedTrait;
use CodeIgniter\Model;

class PpdbStatusLogModel extends Model
{
    use TenantScopedTrait;

    protected $table         = 'ppdb_status_logs';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = [
        'school_id',
        'applicant_id',
        'status_dari',
        'status_ke',
        'catatan',
        'actor_type',
        'actor_user_id',
        'actor_name',
        'created_at',
    ];
}
