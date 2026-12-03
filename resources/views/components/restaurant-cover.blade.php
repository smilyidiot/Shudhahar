@props(['category' => '', 'height' => 'h-28', 'image' => null])

@php
    $icon = match (true) {
        str_contains(strtolower($category), 'chinese') => 'chinese',
        str_contains(strtolower($category), 'malvani'), str_contains(strtolower($category), 'coastal'), str_contains(strtolower($category), 'seafood') => 'seafood',
        str_contains(strtolower($category), 'cafe') => 'cafe',
        str_contains(strtolower($category), 'south indian') => 'south-indian',
        str_contains(strtolower($category), 'maharashtrian') => 'maharashtrian',
        str_contains(strtolower($category), 'street food') => 'street-food',
        str_contains(strtolower($category), 'north indian') => 'north-indian',
        str_contains(strtolower($category), 'bakery') => 'bakery',
        default => 'generic',
    };
@endphp

<div {{ $attributes->merge(['class' => "relative $height w-full overflow-hidden rounded-t-2xl bg-stone-100"]) }}>
    @if ($image)
        <img src="{{ $image }}" alt="{{ $category }}" class="absolute inset-0 w-full h-full object-cover" loading="lazy">
    @else
    <svg class="absolute inset-0 w-full h-full" preserveAspectRatio="xMidYMid slice" viewBox="0 0 400 140" xmlns="http://www.w3.org/2000/svg">
        <defs>
            <pattern id="cover-dots-{{ $icon }}" width="28" height="28" patternUnits="userSpaceOnUse">
                <circle cx="2" cy="2" r="1.4" fill="#D9BC6F" opacity="0.35" />
            </pattern>
        </defs>
        <rect width="400" height="140" fill="#F5F4F1" />
        <rect width="400" height="140" fill="url(#cover-dots-{{ $icon }})" />
        <path d="M0 110 Q 100 80 200 105 T 400 95 V140 H0 Z" fill="#E7E5E4" opacity="0.6" />

        @switch($icon)
            @case('chinese')
                <g transform="translate(200,70)" stroke="#78716C" stroke-width="2.5" fill="none" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M-26 -6 a26 18 0 1 0 52 0 z" />
                    <path d="M-20 -6 Q0 -22 20 -6" />
                    <line x1="-4" y1="-30" x2="8" y2="-2" />
                    <line x1="10" y1="-30" x2="-2" y2="-2" />
                </g>
                @break
            @case('seafood')
                <g transform="translate(200,70)" stroke="#78716C" stroke-width="2.5" fill="none" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M-28 0 Q-10 -16 14 0 Q-10 16 -28 0 Z" />
                    <circle cx="4" cy="0" r="1.6" fill="#78716C" stroke="none" />
                    <path d="M14 0 L28 -8 M14 0 L28 8" />
                </g>
                @break
            @case('cafe')
                <g transform="translate(200,70)" stroke="#78716C" stroke-width="2.5" fill="none" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M-18 -10 h32 v18 a16 14 0 0 1 -32 0 Z" />
                    <path d="M14 -6 q12 0 12 8 t-12 8" />
                    <path d="M-10 -18 q3 -6 0 -10 M0 -18 q3 -6 0 -10" />
                </g>
                @break
            @case('south-indian')
            @case('maharashtrian')
                <g transform="translate(200,70)" stroke="#78716C" stroke-width="2.5" fill="none" stroke-linecap="round" stroke-linejoin="round">
                    <ellipse cx="0" cy="4" rx="30" ry="12" />
                    <ellipse cx="0" cy="2" rx="16" ry="6" />
                    <path d="M-30 4 Q0 -14 30 4" />
                </g>
                @break
            @case('street-food')
                <g transform="translate(200,70)" stroke="#78716C" stroke-width="2.5" fill="none" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="-30" y1="6" x2="30" y2="-8" />
                    <circle cx="-14" cy="2" r="8" />
                    <circle cx="2" cy="-2" r="8" />
                    <circle cx="18" cy="-6" r="8" />
                </g>
                @break
            @case('north-indian')
                <g transform="translate(200,70)" stroke="#78716C" stroke-width="2.5" fill="none" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M-26 8 Q-22 -12 -2 -14 Q24 -16 27 6 Q14 18 -4 17 Q-20 16 -26 8 Z" />
                    <circle cx="-6" cy="-2" r="1.4" fill="#78716C" stroke="none" />
                    <circle cx="9" cy="4" r="1.4" fill="#78716C" stroke="none" />
                    <circle cx="-12" cy="6" r="1.4" fill="#78716C" stroke="none" />
                </g>
                @break
            @case('bakery')
                <g transform="translate(200,70)" stroke="#78716C" stroke-width="2.5" fill="none" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M-16 6 H16 L12 22 Q0 26 -12 22 Z" />
                    <path d="M-16 6 Q-16 -10 0 -10 Q16 -10 16 6 Z" />
                    <path d="M0 -10 Q3 -18 -2 -23" />
                </g>
                @break
            @default
                <g transform="translate(200,70)" stroke="#78716C" stroke-width="2.5" fill="none" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="-14" y1="-20" x2="-14" y2="20" />
                    <path d="M-20 -20 v14 a6 6 0 0 0 12 0 v-14" />
                    <path d="M14 -20 q-6 10 0 16 v24" />
                </g>
        @endswitch
    </svg>
    @endif
</div>
