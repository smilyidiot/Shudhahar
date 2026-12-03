<?php

namespace App\Livewire;

use App\Enums\RestaurantStatus;
use App\Models\Restaurant;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class RestaurantDirectory extends Component
{
    use WithPagination;

    public string $search = '';

    public string $category = '';

    /** @var 'all'|'verified'|'unverified' */
    #[Url(as: 'status')]
    public string $tab = 'all';

    public ?int $selectedRestaurantId = null;

    public function updating(string $name): void
    {
        if (in_array($name, ['search', 'category', 'tab'])) {
            $this->resetPage();
        }
    }

    public function selectRestaurant(int $restaurantId): void
    {
        $this->authorize('view', Restaurant::findOrFail($restaurantId));

        $this->selectedRestaurantId = $restaurantId;
    }

    public function closeDrawer(): void
    {
        $this->selectedRestaurantId = null;
    }

    public function getSelectedRestaurantProperty(): ?Restaurant
    {
        return $this->selectedRestaurantId
            ? Restaurant::with('owner')->find($this->selectedRestaurantId)
            : null;
    }

    public function render()
    {
        $restaurants = Restaurant::with('owner')
            ->when($this->tab === 'verified', fn ($q) => $q->where('status', RestaurantStatus::Verified))
            ->when($this->tab === 'unverified', fn ($q) => $q->where('status', '!=', RestaurantStatus::Verified->value))
            ->when($this->search !== '', fn ($q) => $q->where('name', 'like', "%{$this->search}%"))
            ->when($this->category !== '', fn ($q) => $q->where('category', $this->category))
            ->latest()
            ->paginate(10);

        return view('livewire.restaurant-directory', [
            'restaurants' => $restaurants,
            'categories' => Restaurant::distinct()->pluck('category')->filter()->sort()->values(),
        ]);
    }
}
