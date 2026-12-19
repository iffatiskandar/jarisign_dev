<?php

namespace Database\Seeders;

use App\Models\Module;
use App\Models\Sign;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ModuleSeeder extends Seeder
{
    /** L1 starter modules over the model-covered signs only. */
    public function run(): void
    {
        $modules = [
            ['slug' => 'l1-fingerspelling-az', 'title' => 'Fingerspelling A–Z', 'codes' => range('A', 'Z'), 'position' => 1],
            ['slug' => 'l1-numbers-0-10', 'title' => 'Numbers 0–10', 'codes' => array_map('strval', range(0, 10)), 'position' => 2],
        ];

        foreach ($modules as $definition) {
            $signs = Sign::whereIn('code', $definition['codes'])->get()->keyBy('code');

            DB::transaction(function () use ($definition, $signs) {
                $module = Module::updateOrCreate(['slug' => $definition['slug']], [
                    'level' => 'L1',
                    'title' => $definition['title'],
                    'description' => 'Static signs: '.implode(', ', $definition['codes']).'.',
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
