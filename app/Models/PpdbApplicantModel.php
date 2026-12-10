<?php

namespace App\Models;

use App\Models\Traits\TenantScopedTrait;
use CodeIgniter\Model;

class PpdbApplicantModel extends Model
{
    use TenantScopedTrait;

    protected $table         = 'ppdb_applicants';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'school_id',
        'period_id',
        'kode_pendaftaran',
        'access_token',
        'status_token_hash',
        'nama_lengkap',
        'nik',
        'nisn',
        'jenis_kelamin',
        'tempat_lahir',
        'tanggal_lahir',
        'agama',
        'asal_sekolah',
        'alamat',
        'nilai_rata_rapor',
        'nama_ortu',
        'hubungan_ortu',
        'no_hp_ortu',
        'email_ortu',
        'pekerjaan_ortu',
        'status',
        'catatan_panitia',
        'submitted_at',
        'reviewed_at',
        'converted_siswa_id',
        'converted_at',
    ];
}
