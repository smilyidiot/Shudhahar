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
     * Plain-language explanation of why this category is checked, the
     * requirements an officer looks for, and a link to the official
     * source it's drawn from — shown to the owner alongside their upload
     * so a rejection or a pending status makes sense, and so the rule
     * can be checked independently rather than taken on faith.
     *
     * Seven of the eight categories are grounded in Schedule 4 of the
     * FSS (Licensing and Registration of Food Businesses) Regulations,
     * 2011 — read directly from the official PDF, Part II (general
     * requirements for all licensed food business operators) and Part V
     * (catering/food service establishments specifically, which names
     * "Restaurants & Hotels" and "Eating Houses"). Fire Safety is the
     * one exception: it is not an FSSAI requirement at all (Schedule 4
     * only requires a chimney/exhaust for open-fire cooking), so it's
     * sourced and framed honestly as a separate fire-department/
     * municipal requirement instead.
     *
     * @return array{why: string, rules: list<string>, source: array{label: string, url: string}}
     */
    public function guidance(): array
    {
        $fssaiSource = [
            'label' => 'FSS (Licensing & Registration) Regulations, 2011 — Schedule 4',
            'url' => 'https://jaivikbharat.fssai.gov.in/pdf/Licensing_Regulations.pdf',
        ];

        return match ($this) {
            self::Cleanliness => [
                'why' => 'Schedule 4, Part II requires premises to be sited and built so they can\'t contaminate the food prepared in them — this is one of the first things an FSSAI inspection checks.',
                'rules' => [
                    'Premises must be sited away from pollution, open drains, and other sources of contamination (Part II, §1)',
                    'Floors, walls and ceilings must be smooth, impervious and easy to clean, with proper drainage and insect-proof screens on doors and windows (Part II, §2)',
                    'A written cleaning and sanitation schedule must be maintained, naming what is cleaned, how often, and how (Part II, §9.1.1)',
                ],
                'source' => $fssaiSource,
            ],
            self::KitchenHygiene => [
                'why' => 'Most foodborne illness outbreaks trace back to cross-contamination or poor equipment hygiene in the kitchen itself, which is why Schedule 4 covers it separately from general premises cleanliness.',
                'rules' => [
                    'Equipment and utensils touching food must be corrosion-free, kept clean, and used for no other purpose (Part II, §3.1–3.2)',
                    'Raw and cooked food preparation must be kept separate to avoid cross-contamination (Part V, Good Food Hygiene Practices)',
                    'A chimney or exhaust with adequate suction must be installed wherever open-fire cooking or frying is done (Part V, §I.1)',
                ],
                'source' => $fssaiSource,
            ],
            self::FoodAuthenticity => [
                'why' => 'Schedule 4, Part II requires traceable sourcing so adulterated, contaminated or non-compliant ingredients never make it onto a customer\'s plate.',
                'rules' => [
                    'Raw materials must be bought from known, reliable suppliers and rejected if contaminated, adulterated or decomposed (Part II, §5.1.1)',
                    'All raw materials and additives must conform to FSS Act standards (Part II, §5.1.2)',
                    'A register recording each raw material and its source of procurement must be maintained for inspection (Part II, §5.1.3)',
                ],
                'source' => $fssaiSource,
            ],
            self::PestControl => [
                'why' => 'Schedule 4, Part II treats pest control as a continuous system, not a one-time fix — an active infestation is one of the fastest ways for a kitchen to fail an inspection.',
                'rules' => [
                    'Entry points such as drains, holes and openings must be sealed, screened or otherwise pest-proofed (Part II, §9.2.1)',
                    'Any infestation must be treated immediately with permitted pesticides or agents (Part II, §9.2.3)',
                    'A dated record of every pesticide/insecticide treatment and its frequency must be kept for inspection (Part II, §9.2.3)',
                ],
                'source' => $fssaiSource,
            ],
            self::StaffHealth => [
                'why' => 'Food handlers are a direct transmission route for infectious disease — this is one of the few Schedule 4 clauses with an explicit, hard frequency requirement.',
                'rules' => [
                    'Every food handler must be medically examined at least once a year, confirming freedom from infectious or communicable disease (Part II, §10.1.2)',
                    'The examination record must be signed by a registered medical practitioner and kept for inspection (Part II, §10.1.2)',
                    'Staff must be vaccinated against enteric diseases (e.g. typhoid) per the recommended schedule, with records kept (Part II, §10.1.3)',
                ],
                'source' => $fssaiSource,
            ],
            self::WaterQuality => [
                'why' => 'Water goes directly into food, drinks, ice and washing — an unsafe source silently contaminates everything downstream of it.',
                'rules' => [
                    'Only potable water may be used in processing, cooking or as an ingredient (Part II, §4.1.1)',
                    'Water storage tanks must be cleaned periodically, with each cleaning logged in a register (Part II, §4.1.3)',
                    'Where there\'s no in-house testing facility, water should be tested through an FSSAI-accredited or notified laboratory (Part II, §7.3)',
                ],
                'source' => $fssaiSource,
            ],
            self::FireSafety => [
                'why' => 'This isn\'t an FSSAI requirement — Schedule 4 only requires a chimney/exhaust for open-fire cooking. A Fire NOC comes from the local Fire Department or Municipal Corporation, and is tracked here because it\'s required alongside the FSSAI license to legally run an eating house.',
                'rules' => [
                    'A No-Objection Certificate must be obtained from the local fire department before operating',
                    'Functional fire extinguishers must be placed at accessible points in the kitchen and dining area',
                    'Emergency exits must stay unobstructed and clearly marked',
                ],
                'source' => [
                    'label' => 'National Building Code of India, Part 4 (Fire & Life Safety) — Bureau of Indian Standards',
                    'url' => 'https://bis.gov.in/others/national-building-code/',
                ],
            ],
            self::WasteDisposal => [
                'why' => 'Schedule 4, Part II treats waste as a contamination risk, not just a cleanliness issue — left unmanaged, it attracts pests and can contaminate food-prep areas directly.',
                'rules' => [
                    'Waste must be collected in covered bins, emptied and disinfected daily (Part II, §4.5.1)',
                    'Waste storage must be kept apart from food preparation and storage areas (Part II, §4.5.3)',
                    'Disposal of solid and liquid waste must follow local Pollution Control Board and municipal rules (Part II, §4.5.2, §4.5.4)',
                ],
                'source' => $fssaiSource,
            ],
        };
    }
}
