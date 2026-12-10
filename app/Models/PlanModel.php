<?php

namespace App\Models;

use CodeIgniter\Model;

class PlanModel extends Model
{
    protected $table            = 'plans';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useAutoIncrement = true;
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';

    protected $allowedFields = [
        'code',
        'name',
        'tagline',
        'description',
        'price_monthly',
        'price_yearly',
        'trial_days',
        'max_students',
        'max_teachers',
        'features_text',
        'badge_label',
        'cta_label',
        'cta_url',
        'sort_order',
        'is_active',
        'is_public',
    ];

    /**
     * Daftar paket aktif yang tampil di homepage publik Anjana.
     *
     * @return list<array<string, mixed>>
     */
    public function getPublicPlans(): array
    {
        return $this->where('is_active', 1)
            ->where('is_public', 1)
            ->orderBy('sort_order', 'ASC')
            ->orderBy('id', 'ASC')
            ->findAll();
    }

    /**
     * Daftar paket aktif untuk dropdown/pemilihan paket.
     *
     * @return list<array<string, mixed>>
     */
    public function getActivePlans(): array
    {
        return $this->where('is_active', 1)
            ->orderBy('sort_order', 'ASC')
            ->orderBy('id', 'ASC')
            ->findAll();
    }

    /**
     * Cari paket berdasarkan kode uniknya.
     *
     * @return array<string, mixed>|null
     */
    public function findByCode(string $code): ?array
    {
        $code = strtolower(trim($code));
        if ($code === '') {
            return null;
        }

        $row = $this->where('code', $code)->first();

        return is_array($row) ? $row : null;
    }

    /**
     * @return list<string>
     */
    public static function parseFeatures(?string $text): array
    {
        $lines = preg_split('/\r\n|\r|\n/', (string) $text) ?: [];
        $out   = [];
        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed !== '') {
                $out[] = $trimmed;
            }
        }

        return $out;
    }
}
