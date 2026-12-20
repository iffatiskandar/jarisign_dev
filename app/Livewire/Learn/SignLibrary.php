<?php

namespace App\Livewire\Learn;

use App\Models\Sign;
use App\Services\Assets\AssetUrl;
use Livewire\Component;

class SignLibrary extends Component
{
    public string $q = '';

    public string $category = '';

    public string $level = '';

    public function clearFilters(): void
    {
        $this->reset('q', 'category', 'level');
    }

    public function render()
    {
        $term = trim($this->q);

        $signs = Sign::query()
            ->where('is_active', true)
            ->when($term !== '', function ($query) use ($term) {
                $like = '%'.$term.'%';
                $query->where(fn ($inner) => $inner->whereLike('code', $like)->orWhereLike('name', $like));
            })
            ->when($this->category !== '', fn ($query) => $query->where('category', $this->category))
            ->when($this->level !== '', fn ($query) => $query->where('level', $this->level))
            ->with('assets')
            ->orderBy('category')
            ->orderByRaw('LENGTH(code), code')
            ->get();

        $media = $signs->mapWithKeys(fn (Sign $sign) => [
            $sign->id => $sign->assets->map(fn ($asset) => [
                'id' => $asset->id,
                'kind' => $asset->kind,
                'mime' => $asset->mime,
                'variant' => $asset->meta['variant'] ?? null,
                'url' => AssetUrl::signAsset($asset)['url'],
            ])->all(),
        ]);

        return view('livewire.learn.sign-library', [
            'signs' => $signs,
            'media' => $media,
            'categories' => Sign::where('is_active', true)->distinct()->orderBy('category')->pluck('category'),
            'levels' => Sign::where('is_active', true)->distinct()->orderBy('level')->pluck('level'),
        ])->layout('components.layouts.app', ['title' => 'Sign library — BIM Constellation']);
    }
}
