<?php

namespace App\Models;

use App\Models\Traits\TenantScopedTrait;
use CodeIgniter\Model;

class ParentModel extends Model
{
    use TenantScopedTrait;

    protected $table         = 'parents';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'school_id',
        'nama',
        'hubungan',
        'no_hp',
        'email',
        'pekerjaan',
        'alamat',
    ];
}
