<?php

namespace Database\Seeders;

use App\Models\Sign;
use Illuminate\Database\Seeder;

class SignSeeder extends Seeder
{
    /** Trained static model vocabulary: A–Z and 0–10 (v1). */
    public function run(): void
    {
        foreach (range('A', 'Z') as $letter) {
            Sign::updateOrCreate(['code' => $letter], [
                'name' => "Letter {$letter}",
                'gloss' => $letter,
                'category' => 'alphabet',
                'level' => 'L1',
                'model_class' => $letter,
                'is_active' => true,
            ]);
        }

        foreach (range(0, 10) as $number) {
            Sign::updateOrCreate(['code' => (string) $number], [
                'name' => "Number {$number}",
                'gloss' => (string) $number,
                'category' => 'number',
                'level' => 'L1',
                'model_class' => (string) $number,
                'is_active' => true,
            ]);
        }
    }
}
