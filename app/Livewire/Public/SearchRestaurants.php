<?php

namespace App\Livewire\Public;

use App\Models\Restaurant;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.public')]
class SearchRestaurants extends Component
{
    use WithPagination;

    public string $search = '';

    public string $category = '';

    public function updating(string $name): void
    {
        if (in_array($name, ['search', 'category'])) {
            $this->resetPage();
        }
    }

    public function render()
    {
        $restaurants = Restaurant::verified()
            ->with('owner')
            ->when($this->search !== '', fn ($query) => $query->where('name', 'like', "%{$this->search}%"))
            ->when($this->category !== '', fn ($query) => $query->where('category', $this->category))
            ->orderByDesc('rating')
            ->paginate(9);

        return view('livewire.public.search-restaurants', [
            'restaurants' => $restaurants,
            'categories' => Restaurant::verified()->distinct()->pluck('category')->filter()->sort()->values(),
        ]);
    }
}
