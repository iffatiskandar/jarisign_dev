<?php

namespace Database\Seeders;

use App\Models\ModelRegistry;
use Illuminate\Database\Seeder;

class ModelRegistrySeeder extends Seeder
{
    /** Imports the P1 published model registry (storage/app/models/registry.json). */
    public function run(): void
    {
        $path = storage_path('app/models/registry.json');

        if (! is_file($path)) {
            $this->command?->warn('registry.json not found; skipping model registry seed.');

            return;
        }

        $registry = json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);

        foreach ($registry['entries'] as $entry) {
            ModelRegistry::updateOrCreate(['key' => $entry['id']], [
                'version' => $entry['version'],
                'task' => $entry['task'],
                'vocabulary' => $entry['vocabulary'] ?? null,
                'model' => $entry['model'],
                'quant' => $entry['quant'],
                'path' => $entry['file'],
                'sha256' => $entry['sha256'],
                'size_bytes' => $entry['size_bytes'],
                'temperature' => $entry['temperature'] ?? null,
                'metrics' => $entry['metrics'] ?? null,
                'is_default' => (bool) ($entry['recommended_default'] ?? false),
                'published_at' => $registry['published_at'] ?? null,
            ]);
        }
    }
}
