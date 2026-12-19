<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['key', 'version', 'task', 'vocabulary', 'model', 'quant', 'path', 'sha256', 'size_bytes', 'temperature', 'metrics', 'is_default', 'published_at'])]
class ModelRegistry extends Model
{
    use Auditable;

    protected $table = 'model_registry';

    protected function casts(): array
    {
        return [
            'metrics' => 'array',
            'is_default' => 'boolean',
            'published_at' => 'datetime',
        ];
    }
}
