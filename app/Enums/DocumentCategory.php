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

    /**
     * Plain-language explanation of why this category is checked, plus the
     * requirements an officer looks for — shown to the owner alongside
     * their upload so a rejection or a pending status makes sense.
     *
     * @return array{why: string, rules: list<string>}
     */
    public function guidance(): array
    {
        return match ($this) {
            self::Cleanliness => [
                'why' => 'Clean premises prevent cross-contamination and pest infestation, directly affecting food safety and customer health.',
                'rules' => [
                    'Floors, walls and surfaces must be washable and free of visible dirt or grime',
                    'Garbage must be stored in covered bins and removed daily',
                    'A documented cleaning schedule should be maintained and displayed',
                ],
            ],
            self::KitchenHygiene => [
                'why' => 'Poor kitchen hygiene is the leading cause of foodborne illness outbreaks in commercial kitchens.',
                'rules' => [
                    'Separate cutting boards and utensils for raw and cooked food',
                    'Hand-washing stations must be stocked and accessible to all staff',
                    'Cooking surfaces sanitized before and after each use',
                ],
            ],
            self::FoodAuthenticity => [
                'why' => 'Verifying ingredient sourcing protects customers from adulterated, mislabeled or unsafe raw materials.',
                'rules' => [
                    'Invoices from licensed suppliers must be retained for at least 1 year',
                    'No use of banned colors, additives or preservatives',
                    'Meat and dairy sourced only from FSSAI-licensed vendors',
                ],
            ],
            self::PestControl => [
                'why' => 'An unmanaged pest problem is one of the fastest ways for a kitchen to contaminate food and fail an inspection.',
                'rules' => [
                    'Pest control treatment must be renewed at least every 3 months',
                    'Certificate must be issued by a licensed pest control operator',
                    'Entry points such as drains, vents and doors must be pest-proofed',
                ],
            ],
            self::StaffHealth => [
                'why' => 'Food handlers who are ill or untested can transmit infections directly through the food they prepare or serve.',
                'rules' => [
                    'All food-handling staff require an annual medical fitness certificate',
                    'Staff with a communicable illness must be excluded from food handling',
                    'Certificates must be issued by a registered medical practitioner',
                ],
            ],
            self::WaterQuality => [
                'why' => 'Water used in cooking, washing and ice directly affects food safety — contaminated water is a major source of illness.',
                'rules' => [
                    'Potable water source must be tested at least twice a year',
                    'Report must confirm water is free of E. coli and coliform bacteria',
                    'Storage tanks must be cleaned periodically and records kept',
                ],
            ],
            self::FireSafety => [
                'why' => 'Commercial kitchens use open flames and gas — a valid fire safety clearance protects staff, customers and the premises.',
                'rules' => [
                    'No-Objection Certificate issued by the local fire department',
                    'Functional fire extinguishers placed at accessible points',
                    'Emergency exits must be unobstructed and clearly marked',
                ],
            ],
            self::WasteDisposal => [
                'why' => 'Improper waste disposal attracts pests and creates unsanitary conditions that can contaminate food preparation areas.',
                'rules' => [
                    'Wet and dry waste must be segregated at source',
                    'Proof of a contract with an authorized waste collector',
                    'Waste storage area kept separate from food preparation and storage zones',
                ],
            ],
        };
    }
}
