<?php

namespace Database\Seeders;

use App\Models\Module;
use App\Models\Sign;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ModuleSeeder extends Seeder
{
    /** L1 starter modules in short 5-6 sign chunks over the model-covered signs only. */
    public function run(): void
    {
        $modules = [
            ['slug' => 'l1-alphabet-a-e', 'title' => 'Alphabet A–E', 'codes' => ['A', 'B', 'C', 'D', 'E'], 'position' => 1],
            ['slug' => 'l1-alphabet-f-j', 'title' => 'Alphabet F–J', 'codes' => ['F', 'G', 'H', 'I', 'J'], 'position' => 2],
            ['slug' => 'l1-alphabet-k-o', 'title' => 'Alphabet K–O', 'codes' => ['K', 'L', 'M', 'N', 'O'], 'position' => 3],
            ['slug' => 'l1-alphabet-p-t', 'title' => 'Alphabet P–T', 'codes' => ['P', 'Q', 'R', 'S', 'T'], 'position' => 4],
            ['slug' => 'l1-alphabet-u-z', 'title' => 'Alphabet U–Z', 'codes' => ['U', 'V', 'W', 'X', 'Y', 'Z'], 'position' => 5],
            ['slug' => 'l1-numbers-0-4', 'title' => 'Numbers 0–4', 'codes' => ['0', '1', '2', '3', '4'], 'position' => 6],
            ['slug' => 'l1-numbers-5-10', 'title' => 'Numbers 5–10', 'codes' => ['5', '6', '7', '8', '9', '10'], 'position' => 7],
        ];

        // Soft-delete the legacy whole-set modules so existing attempts keep their history.
        Module::whereIn('slug', ['l1-fingerspelling-az', 'l1-numbers-0-10'])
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
