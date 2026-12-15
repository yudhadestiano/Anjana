<?php

namespace App\Models;

use CodeIgniter\Model;

class SchoolModel extends Model
{
    protected $table            = 'schools';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useAutoIncrement = true;
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';

    protected $allowedFields = [
        'slug',
        'kode_sekolah',
        'nama_sekolah',
        'jenjang',
        'alamat_sekolah',
        'no_telp',
        'email_sekolah',
        'logo',
        'cap_sekolah',
        'warna_tema',
        'login_judul_hero',
        'login_deskripsi_hero',
        'login_footer',
        'login_judul_form',
        'login_subjudul_form',
        'login_teks_tombol',
        'login_catatan_bantuan',
        'status',
        'paket_langganan',
        'plan',
        'subscription_status',
        'current_period_end',
        'trial_ends_at',
        'email_reminder_stage',
        'last_reminder_sent_at',
        'subscription_notes',
        'verification_token',
        'verification_token_expires_at',
        'email_verified_at',
    ];

    public function findActiveById(int $schoolId): ?array
    {
        if ($schoolId <= 0) {
            return null;
        }

        $row = $this->where('id', $schoolId)
            ->where('status !=', 'suspended')
            ->first();

        return is_array($row) ? $row : null;
    }

    public function findActiveBySlug(string $slug): ?array
    {
        $slug = strtolower(trim($slug));
        if ($slug === '') {
            return null;
        }

        $row = $this->where('slug', $slug)
            ->where('status !=', 'suspended')
            ->first();

        return is_array($row) ? $row : null;
    }

    public function findActiveBySlugOrCode(string $identifier): ?array
    {
        $clean = trim($identifier);
        if ($clean === '') {
            return null;
        }

        $row = $this->where('status !=', 'suspended')
            ->groupStart()
            ->where('UPPER(kode_sekolah)', strtoupper($clean))
            ->orWhere('LOWER(slug)', strtolower($clean))
            ->groupEnd()
            ->first();

        return is_array($row) ? $row : null;
    }

    /**
     * Cari sekolah aktif berdasarkan Nama Sekolah, Slug URL, maupun Kode Sekolah.
     */
    public function findActiveByIdentifier(string $identifier): ?array
    {
        $clean = trim($identifier);
        if ($clean === '') {
            return null;
        }

        $row = $this->where('status !=', 'suspended')
            ->groupStart()
            ->where('LOWER(nama_sekolah)', strtolower($clean))
            ->orWhere('LOWER(slug)', strtolower($clean))
            ->orWhere('UPPER(kode_sekolah)', strtoupper($clean))
            ->groupEnd()
            ->first();

        return is_array($row) ? $row : null;
    }

    public function findByVerificationToken(string $token): ?array
    {
        $clean = trim($token);
        if ($clean === '') {
            return null;
        }

        $row = $this->where('verification_token', $clean)->first();

        return is_array($row) ? $row : null;
    }

    public function getDefaultSchool(): ?array
    {
        $row = $this->where('status !=', 'suspended')
            ->orderBy('id', 'ASC')
            ->first();

        return is_array($row) ? $row : null;
    }
}
