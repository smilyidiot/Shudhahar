<?php

namespace App\Livewire\Owner;

use App\Models\Restaurant;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class RegisterRestaurant extends Component
{
    /**
     * Fixed category list — matches the factory's test data for consistency.
     *
     * @var list<string>
     */
    public const CATEGORIES = ['North Indian', 'South Indian', 'Chinese', 'Bakery', 'Street Food'];

    public string $name = '';

    public string $address = '';

    public string $fssai_license_no = '';

    public string $category = '';

    /**
     * The owner's existing restaurant, if they already registered one.
     */
    public ?Restaurant $existing = null;

    public function mount(): void
    {
        $this->existing = Restaurant::where('owner_id', Auth::id())->first();
    }

    public function register(): void
    {
        $this->authorize('create', Restaurant::class);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string', 'max:500'],
            'fssai_license_no' => ['required', 'digits:14'],
            'category' => ['required', 'string', 'in:'.implode(',', self::CATEGORIES)],
        ]);

        $validated['owner_id'] = Auth::id();

        // 'status' is intentionally not mass-assignable (transitions shouldn't
        // come from arbitrary input) — refresh() pulls the DB column
        // default ('draft') back onto the in-memory model.
        $this->existing = Restaurant::create($validated)->refresh();
    }

    public function render()
    {
        return view('livewire.owner.register-restaurant');
    }
}
