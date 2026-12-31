<?php

namespace App\Livewire\Learn;

use App\Enums\SignCategory;
use App\Models\Sign;
use Livewire\Component;

class SignLibrary extends Component
{
    public string $q = '';

    public string $category = '';

    public function clearFilters(): void
    {
        $this->reset('q', 'category');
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
            ->orderBy('category')
            ->orderByRaw('LENGTH(code), code')
            ->get();

        return view('livewire.learn.sign-library', [
            'signs' => $signs,
            'categories' => array_map(fn (SignCategory $category) => $category->value, SignCategory::cases()),
        ])->layout('components.layouts.app', ['title' => 'Sign library — JariSign']);
    }
}
