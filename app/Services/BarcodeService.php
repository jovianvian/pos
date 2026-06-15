<?php

namespace App\Services;

use InvalidArgumentException;

class BarcodeService
{
    private const PATTERNS = [
        '212222', '222122', '222221', '121223', '121322', '131222', '122213', '122312', '132212', '221213',
        '221312', '231212', '112232', '122132', '122231', '113222', '123122', '123221', '223211', '221132',
        '221231', '213212', '223112', '312131', '311222', '321122', '321221', '312212', '322112', '322211',
        '212123', '212321', '232121', '111323', '131123', '131321', '112313', '132113', '132311', '211313',
        '231113', '231311', '112133', '112331', '132131', '113123', '113321', '133121', '313121', '211331',
        '231131', '213113', '213311', '213131', '311123', '311321', '331121', '312113', '312311', '332111',
        '314111', '221411', '431111', '111224', '111422', '121124', '121421', '141122', '141221', '112214',
        '112412', '122114', '122411', '142112', '142211', '241211', '221114', '413111', '241112', '134111',
        '111242', '121142', '121241', '114212', '124112', '124211', '411212', '421112', '421211', '212141',
        '214121', '412121', '111143', '111341', '131141', '114113', '114311', '411113', '411311', '113141',
        '114131', '311141', '411131', '211412', '211214', '211232', '2331112',
    ];

    public function code128Svg(string $value, int $height = 76, int $moduleWidth = 2): string
    {
        $value = trim($value);

        if ($value === '') {
            throw new InvalidArgumentException('Barcode value cannot be empty.');
        }

        $codes = [104];
        $checksum = 104;

        foreach (str_split($value) as $position => $char) {
            $ascii = ord($char);

            if ($ascii < 32 || $ascii > 127) {
                throw new InvalidArgumentException('Code 128 barcode only supports printable ASCII text.');
            }

            $code = $ascii - 32;
            $codes[] = $code;
            $checksum += $code * ($position + 1);
        }

        $codes[] = $checksum % 103;
        $codes[] = 106;

        $x = 10;
        $bars = '';

        foreach ($codes as $code) {
            foreach (str_split(self::PATTERNS[$code]) as $index => $width) {
                $barWidth = ((int) $width) * $moduleWidth;

                if ($index % 2 === 0) {
                    $bars .= sprintf(
                        '<rect x="%d" y="0" width="%d" height="%d" fill="#0f172a"/>',
                        $x,
                        $barWidth,
                        $height
                    );
                }

                $x += $barWidth;
            }
        }

        $svgWidth = $x + 10;
        $safeText = e($value);

        return <<<SVG
<svg class="barcode-svg" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {$svgWidth} 112" role="img" aria-label="Barcode {$safeText}">
    <rect width="100%" height="112" fill="#ffffff"/>
    {$bars}
    <text x="50%" y="102" text-anchor="middle" font-family="monospace" font-size="13" fill="#0f172a">{$safeText}</text>
</svg>
SVG;
    }
}

