<?php

namespace App\Console\Commands;

use App\Models\Jurnal;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

#[Signature('app:secure-legacy-logbook-photos {--dry-run}')]
#[Description('Pindahkan foto logbook lama dari disk publik ke penyimpanan privat per sekolah.')]
class SecureLegacyLogbookPhotos extends Command
{
    public function handle(): int
    {
        $moved = 0;
        $skipped = 0;

        Jurnal::withoutGlobalScopes()
            ->whereNotNull('foto')
            ->where('foto', 'like', 'logbook/%')
            ->orderBy('id')
            ->lazyById()
            ->each(function (Jurnal $jurnal) use (&$moved, &$skipped): void {
                $oldPath = $jurnal->foto;
                $filename = basename($oldPath);

                if (
                    $jurnal->sekolah_id === null
                    || $filename === ''
                    || $filename === '.'
                    || $filename === '..'
                    || ! Storage::disk('public')->exists($oldPath)
                ) {
                    $skipped++;

                    return;
                }

                $newPath = 'sekolah_'.$jurnal->sekolah_id.'/logbook/'.$filename;

                if (! $this->option('dry-run')) {
                    if (! Storage::disk('local')->exists($newPath)) {
                        Storage::disk('local')->put($newPath, Storage::disk('public')->get($oldPath));
                    }

                    $jurnal->forceFill(['foto' => $newPath])->saveQuietly();
                    Storage::disk('public')->delete($oldPath);
                }

                $moved++;
            });

        $this->components->info(($this->option('dry-run') ? 'Akan dipindahkan: ' : 'Dipindahkan: ').$moved);
        $this->components->info('Dilewati: '.$skipped);

        return self::SUCCESS;
    }
}
