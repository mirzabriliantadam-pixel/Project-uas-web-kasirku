<?php

namespace App\Http\Controllers;

use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Generator QR Code per meja: dicetak & ditempel di meja, mengarah ke /meja/{nomor}. */
class QrController extends Controller
{
    public function index(Request $request): View
    {
        $max = max(1, (int) config('kasirku.max_tables', 20));
        $requested = (int) $request->query('tables', $max);
        $count = max(1, min($max, $requested));

        $writer = new Writer(new ImageRenderer(
            new RendererStyle(220, 2),
            new SvgImageBackEnd()
        ));

        $tables = [];
        for ($i = 1; $i <= $count; $i++) {
            $url = route('customer.table', ['table' => $i]);
            $svg = $writer->writeString($url, 'UTF-8', ErrorCorrectionLevel::M());
            $svg = preg_replace('/<\?xml.*?\?>\s*/s', '', $svg);

            $tables[] = [
                'number' => $i,
                'url' => $url,
                'svg' => $svg,
            ];
        }

        return view('qr.index', [
            'tables' => $tables,
            'count' => $count,
            'maxTables' => $max,
            'store' => config('kasirku.store'),
        ]);
    }
}
