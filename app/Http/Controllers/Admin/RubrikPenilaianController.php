<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RubrikPenilaian;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RubrikPenilaianController extends Controller
{
    public function index(): View
    {
        $rubrikPenilaian = RubrikPenilaian::query()
            ->orderBy('nilai_min')
            ->get()
            ->groupBy('komponen');

        return view('admin.rubrik-penilaian', [
            'komponenRubrik' => RubrikPenilaian::COMPONENTS,
            'rubrikPenilaian' => $rubrikPenilaian,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $rules = ['rubrik' => ['required', 'array']];

        foreach (RubrikPenilaian::COMPONENTS as $component => $label) {
            $rules["rubrik.{$component}"] = ['required', 'array', 'size:4'];
            $rules["rubrik.{$component}.*.nilai_min"] = ['required', 'integer', 'between:0,100'];
            $rules["rubrik.{$component}.*.nilai_max"] = ['required', 'integer', 'between:0,100'];
            $rules["rubrik.{$component}.*.deskripsi"] = ['required', 'string', 'max:1000'];
        }

        $data = $request->validate($rules);
        $validatedRubrics = [];
        $errors = [];

        foreach (RubrikPenilaian::COMPONENTS as $component => $label) {
            $ranges = collect($data['rubrik'][$component])
                ->map(fn (array $range): array => [
                    'nilai_min' => (int) $range['nilai_min'],
                    'nilai_max' => (int) $range['nilai_max'],
                    'deskripsi' => $range['deskripsi'],
                ])
                ->sortBy('nilai_min')
                ->values();
            $expectedMinimum = 0;

            foreach ($ranges as $range) {
                $minimum = (int) $range['nilai_min'];
                $maximum = (int) $range['nilai_max'];

                if ($minimum !== $expectedMinimum || $maximum < $minimum) {
                    $errors["rubrik.{$component}"] = "Rentang {$label} harus mencakup nilai 0–100 tanpa celah atau tumpang tindih.";

                    break;
                }

                $expectedMinimum = $maximum + 1;
            }

            if ($expectedMinimum !== 101) {
                $errors["rubrik.{$component}"] = "Rentang {$label} harus mencakup nilai 0–100 tanpa celah atau tumpang tindih.";
            }

            $validatedRubrics[$component] = $ranges->all();
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        DB::transaction(function () use ($validatedRubrics): void {
            foreach ($validatedRubrics as $component => $ranges) {
                RubrikPenilaian::query()->where('komponen', $component)->delete();

                foreach ($ranges as $range) {
                    RubrikPenilaian::query()->create([
                        'komponen' => $component,
                        'nilai_min' => $range['nilai_min'],
                        'nilai_max' => $range['nilai_max'],
                        'deskripsi' => $range['deskripsi'],
                    ]);
                }
            }
        });

        return to_route('admin.rubrik-penilaian')
            ->with('status', 'Rubrik penilaian berhasil diperbarui.');
    }
}
