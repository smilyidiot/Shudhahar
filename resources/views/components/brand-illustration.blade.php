<svg viewBox="0 0 400 460" xmlns="http://www.w3.org/2000/svg" class="w-full max-w-sm mx-auto" role="img" aria-label="Illustration of a verified restaurant storefront">
    <style>
        .ba-twinkle { animation: ba-twinkle 3.2s ease-in-out infinite; }
        .ba-twinkle:nth-child(2) { animation-delay: 0.8s; }
        .ba-twinkle:nth-child(3) { animation-delay: 1.6s; }
        .ba-twinkle:nth-child(4) { animation-delay: 2.4s; }
        @keyframes ba-twinkle {
            0%, 100% { opacity: 0.25; }
            50% { opacity: 0.8; }
        }
        .ba-ping {
            transform-origin: 272px 252px;
            animation: ba-ping 3s cubic-bezier(0, 0, 0.2, 1) infinite;
        }
        @keyframes ba-ping {
            0% { transform: scale(1); opacity: 0.6; }
            75%, 100% { transform: scale(1.35); opacity: 0; }
        }
        .ba-check {
            stroke-dasharray: 48;
            stroke-dashoffset: 48;
            animation: ba-check 3s ease-in-out infinite;
        }
        @keyframes ba-check {
            0% { stroke-dashoffset: 48; }
            35%, 100% { stroke-dashoffset: 0; }
        }
        @media (prefers-reduced-motion: reduce) {
            .ba-twinkle, .ba-ping, .ba-check { animation: none; }
        }
    </style>

    <!-- decorative texture -->
    <circle class="ba-twinkle" cx="40" cy="60" r="2" fill="#D9BC6F" />
    <circle class="ba-twinkle" cx="360" cy="90" r="2" fill="#D9BC6F" />
    <circle class="ba-twinkle" cx="350" cy="380" r="2" fill="#D9BC6F" />
    <circle class="ba-twinkle" cx="35" cy="400" r="2" fill="#D9BC6F" />
    <path d="M60 50 Q 200 20 340 50" stroke="#44403C" stroke-width="1" fill="none" opacity="0.6" stroke-dasharray="2 6" />
    <path d="M60 410 Q 200 440 340 410" stroke="#44403C" stroke-width="1" fill="none" opacity="0.6" stroke-dasharray="2 6" />

    <!-- storefront -->
    <g stroke="#E7E5E4" stroke-width="2" fill="none" stroke-linejoin="round" stroke-linecap="round">
        <!-- awning -->
        <path d="M90 150 L200 110 L310 150 L310 170 L90 170 Z" fill="#292524" />
        <path d="M100 170 L100 150 M130 170 L130 148 M160 170 L160 146 M190 170 L190 145 M220 170 L220 146 M250 170 L250 148 M280 170 L280 150"
              stroke="#CCA64A" stroke-width="2" opacity="0.8" />

        <!-- building -->
        <rect x="90" y="170" width="220" height="190" rx="4" fill="#1C1917" />

        <!-- windows -->
        <rect x="112" y="196" width="60" height="70" rx="3" />
        <rect x="228" y="196" width="60" height="70" rx="3" />

        <!-- door -->
        <rect x="178" y="230" width="44" height="130" rx="3" />
        <circle cx="210" cy="296" r="2.5" fill="#E7E5E4" stroke="none" />
    </g>

    <!-- verification badge -->
    <circle class="ba-ping" cx="272" cy="252" r="46" fill="none" stroke="#CCA64A" stroke-width="2" />
    <g transform="translate(272, 252)">
        <circle cx="0" cy="0" r="46" fill="#1C1917" stroke="#CCA64A" stroke-width="2.5" />
        <path class="ba-check" d="M-18 1 L-5 14 L20 -16" stroke="#CCA64A" stroke-width="5" fill="none" stroke-linecap="round" stroke-linejoin="round" />
    </g>
</svg>
