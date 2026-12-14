<?php

namespace App\Support;

class TenantContext
{
    private ?int $sekolahId = null;

    public function sekolahId(): ?int
    {
        return $this->sekolahId;
    }

    public function setSekolahId(?int $sekolahId): void
    {
        $this->sekolahId = $sekolahId;
    }

    public function aktif(): bool
    {
        return $this->sekolahId !== null;
    }
}
