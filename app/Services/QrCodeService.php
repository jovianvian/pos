<?php

namespace App\Services;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

class QrCodeService
{
    public function svg(string $value, int $size = 320): string
    {
        $size = max(120, min(640, $size));

        $renderer = new ImageRenderer(
            new RendererStyle($size, 12),
            new SvgImageBackEnd()
        );

        return (new Writer($renderer))->writeString($value);
    }
}
