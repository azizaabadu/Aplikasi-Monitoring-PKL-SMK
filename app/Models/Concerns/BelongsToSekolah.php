<?php

namespace App\Models\Concerns;

use App\Models\Penempatan;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

trait BelongsToSekolah
{
    public static function bootBelongsToSekolah(): void
    {
        static::addGlobalScope('sekolah', function (Builder $builder): void {
            $sekolahId = app(TenantContext::class)->sekolahId();

            if ($sekolahId !== null) {
                $builder->where($builder->getModel()->qualifyColumn('sekolah_id'), $sekolahId);
            }
        });

        static::creating(function (Model $model): void {
            $sekolahId = app(TenantContext::class)->sekolahId();

            if ($sekolahId !== null) {
                $model->setAttribute('sekolah_id', $sekolahId);
            }
        });
    }

    public function scopeForDudi(Builder $query, int $dudiId): Builder
    {
        return $query->forDudis([$dudiId]);
    }

    /** @param array<int, int> $dudiIds */
    public function scopeForDudis(Builder $query, array $dudiIds): Builder
    {
        if ($dudiIds === []) {
            return $query->whereRaw('1 = 0');
        }

        $model = $query->getModel();
        $table = $model->getTable();

        if ($model instanceof Penempatan) {
            return $query->whereIn($model->qualifyColumn('dudi_id'), $dudiIds)
                ->whereExists(fn ($partnership) => $partnership->selectRaw('1')
                    ->from('dudi_sekolah')
                    ->join('sekolahs', 'sekolahs.id', '=', 'dudi_sekolah.sekolah_id')
                    ->whereColumn('dudi_sekolah.sekolah_id', $table.'.sekolah_id')
                    ->whereColumn('dudi_sekolah.dudi_id', $table.'.dudi_id')
                    ->whereIn('dudi_sekolah.dudi_id', $dudiIds)
                    ->where('dudi_sekolah.status', 'aktif')
                    ->where('sekolahs.aktif', true));
        }

        return $query->whereExists(fn ($partnership) => $partnership->selectRaw('1')
            ->from('dudi_sekolah')
            ->join('sekolahs', 'sekolahs.id', '=', 'dudi_sekolah.sekolah_id')
            ->whereColumn('dudi_sekolah.sekolah_id', $table.'.sekolah_id')
            ->whereIn('dudi_sekolah.dudi_id', $dudiIds)
            ->where('dudi_sekolah.status', 'aktif')
            ->where('sekolahs.aktif', true));
    }
}
