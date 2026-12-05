<?php

namespace App\Enums;

/**
 * Fixed daily-hygiene checklist — the same list for every restaurant on
 * the platform, so "last performed" is comparable across restaurants and
 * an owner can't quietly narrow their own checklist.
 */
enum HygieneActivityType: string
{
    case KitchenSurfaceCleaning = 'kitchen_surface_cleaning';
    case UtensilSanitization = 'utensil_sanitization';
    case WasteDisposal = 'waste_disposal';
    case PestControlCheck = 'pest_control_check';
    case WaterTankCleaning = 'water_tank_cleaning';
    case StaffHygieneCheck = 'staff_hygiene_check';

    public function label(): string
    {
        return match ($this) {
            self::KitchenSurfaceCleaning => 'Kitchen Surface Cleaning',
            self::UtensilSanitization => 'Utensil Sanitization',
            self::WasteDisposal => 'Waste Disposal',
            self::PestControlCheck => 'Pest Control Check',
            self::WaterTankCleaning => 'Water Tank Cleaning',
            self::StaffHygieneCheck => 'Staff Hygiene Check',
        };
    }

    /**
     * Which compliance category this daily activity's evidence belongs
     * under on the restaurant profile. Premises Cleanliness, Food
     * Authenticity and Fire Safety have no matching daily activity (they
     * stay document-only) — this is a presentation-layer mapping between
     * two independent enums, not a stored relationship.
     */
    public function documentCategory(): DocumentCategory
    {
        return match ($this) {
            self::KitchenSurfaceCleaning, self::UtensilSanitization => DocumentCategory::KitchenHygiene,
            self::WasteDisposal => DocumentCategory::WasteDisposal,
            self::PestControlCheck => DocumentCategory::PestControl,
            self::WaterTankCleaning => DocumentCategory::WaterQuality,
            self::StaffHygieneCheck => DocumentCategory::StaffHealth,
        };
    }
}
