<?php

namespace App\Enums;

enum DocumentCategory: string
{
    case Cleanliness = 'cleanliness';
    case KitchenHygiene = 'kitchen_hygiene';
    case FoodAuthenticity = 'food_authenticity';
    case PestControl = 'pest_control';
    case StaffHealth = 'staff_health';
    case WaterQuality = 'water_quality';
    case FireSafety = 'fire_safety';
    case WasteDisposal = 'waste_disposal';

    public function label(): string
    {
        return match ($this) {
            self::Cleanliness => 'Premises Cleanliness',
            self::KitchenHygiene => 'Kitchen Hygiene',
            self::FoodAuthenticity => 'Food Authenticity / Sourcing',
            self::PestControl => 'Pest Control Certificate',
            self::StaffHealth => 'Staff Health Certificates',
            self::WaterQuality => 'Water Quality Certificate',
            self::FireSafety => 'Fire Safety NOC',
            self::WasteDisposal => 'Waste Disposal Proof',
        };
    }
}
