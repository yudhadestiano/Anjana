<?php

namespace App\Models\Traits;

trait TenantScopedTrait
{
    public function forSchool(int $schoolId)
    {
        return $this->where($this->table . '.school_id', $schoolId);
    }

    public function findOwned(int $schoolId, int $id): ?array
    {
        if ($schoolId <= 0 || $id <= 0) {
            return null;
        }

        $row = $this->where($this->table . '.id', $id)
            ->where($this->table . '.school_id', $schoolId)
            ->first();

        return is_array($row) ? $row : null;
    }
}
