<?php

namespace App\Http\Controllers;

use App\Models\Restaurant;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Streams a downloadable QR code for a verified restaurant's public
 * profile — open to anyone, no auth, since it only encodes a URL that's
 * already public. SVG rather than PNG (see RegisterRestaurant::downloadQr
 * for why). Unverified restaurants 404, matching RestaurantProfile::mount.
 */
class RestaurantQrCodeController extends Controller
{
    public function __invoke(Restaurant $restaurant): StreamedResponse
    {
        abort_unless($restaurant->status->value === 'verified', 404);

        $svg = QrCode::format('svg')->size(600)->generate(route('restaurants.show', $restaurant));

        return response()->streamDownload(
            fn () => print($svg),
            str($restaurant->name)->slug().'-qr-code.svg',
            ['Content-Type' => 'image/svg+xml']
        );
    }
}
