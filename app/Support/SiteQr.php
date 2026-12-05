<?php

namespace App\Support;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

class SiteQr
{
    public static function svg(string $url): string
    {
        $writer = new Writer(new ImageRenderer(
            new RendererStyle(88, 2),
            new SvgImageBackEnd,
        ));

        $svg = $writer->writeString($url);
        $svg = preg_replace('/^<\?xml[^>]*>\s*/', '', $svg) ?? $svg;

        return str_replace('<svg ', '<svg class="install-qr-svg" role="img" aria-label="QR code that opens EJAM on a phone" ', $svg);
    }
}
