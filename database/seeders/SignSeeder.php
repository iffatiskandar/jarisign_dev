<?php

namespace Database\Seeders;

use App\Enums\SignCategory;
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
                'category' => SignCategory::Alphabet->value,
                'model_class' => $letter,
                'is_active' => true,
            ]);
        }

        foreach (range(0, 10) as $number) {
            Sign::updateOrCreate(['code' => (string) $number], [
                'name' => "Number {$number}",
                'gloss' => (string) $number,
                'category' => SignCategory::Number->value,
                'model_class' => (string) $number,
                'is_active' => true,
            ]);
        }
    }
}
