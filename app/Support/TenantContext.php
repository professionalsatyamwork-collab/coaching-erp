<?php

namespace App\Support;

use App\Models\Institute;

class TenantContext
{
    private ?Institute $institute = null;
    private bool $bypass = false;

    public function set(?Institute $institute, bool $bypass = false): void
    {
        $this->institute = $institute;
        $this->bypass = $bypass;
    }

    public function institute(): ?Institute
    {
        return $this->institute;
    }

    public function id(): ?int
    {
        return $this->institute?->id;
    }
    public function bypass(): bool
    {
        return $this->bypass;
    }
}
