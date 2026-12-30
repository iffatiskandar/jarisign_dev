<?php

namespace Database\Seeders;

use App\Models\Module;
use App\Models\Sign;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ModuleSeeder extends Seeder
{
    /** L1 starter modules: one module per letter A–Z and per number 0–10, each holding a single sign. */
    public function run(): void
    {
        $modules = [];
        foreach (range('A', 'Z') as $i => $letter) {
            $modules[] = [
                'slug' => 'l1-alphabet-'.strtolower($letter),
                'title' => "Letter {$letter}",
                'codes' => [$letter],
                'position' => $i + 1,
            ];
        }
        foreach (range(0, 10) as $number) {
            $modules[] = [
                'slug' => "l1-numbers-{$number}",
                'title' => "Number {$number}",
                'codes' => [(string) $number],
                'position' => 27 + $number,
            ];
        }

        // Soft-delete the legacy whole-set and chunked modules so existing attempts keep their history.
        Module::whereIn('slug', [
            'l1-fingerspelling-az', 'l1-numbers-0-10',
            'l1-alphabet-a-e', 'l1-alphabet-f-j', 'l1-alphabet-k-o', 'l1-alphabet-p-t', 'l1-alphabet-u-z',
            'l1-numbers-0-4', 'l1-numbers-5-10',
        ])
            ->whereNull('deleted_at')
            ->get()
            ->each
            ->delete();

        foreach ($modules as $definition) {
            $signs = Sign::whereIn('code', $definition['codes'])->get()->keyBy('code');

            DB::transaction(function () use ($definition, $signs) {
                $module = Module::updateOrCreate(['slug' => $definition['slug']], [
                    'level' => 'L1',
                    'title' => $definition['title'],
                    'description' => 'Static sign: '.implode(', ', $definition['codes']).'.',
                    'position' => $definition['position'],
                    'unlock_threshold' => 80,
                    'is_published' => true,
                ]);

                $module->items()->delete();

                foreach ($definition['codes'] as $position => $code) {
                    $module->items()->create([
                        'sign_id' => $signs[$code]->id,
                        'position' => $position + 1,
                    ]);
                }
            });
        }
    }
}
