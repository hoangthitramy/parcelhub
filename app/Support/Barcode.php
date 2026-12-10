<?php

namespace App\Support;

/**
 * Sinh mã vạch Code 128 (bộ B) dạng SVG để in lên phiếu gửi.
 * Không cần thư viện ngoài; máy quét cầm tay đọc được mã vận đơn.
 */
class Barcode
{
    /** Độ rộng vạch/khoảng trắng của 106 ký tự + ký tự dừng, theo chuẩn ISO/IEC 15417. */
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
        '114131', '311141', '411131', '211412', '211214', '211232',
    ];

    private const START_B = 104;

    private const STOP = '2331112';

    public static function svg(string $text, int $height = 56, float $module = 1.6): string
    {
        $values = array_map(fn (string $c) => ord($c) - 32, str_split($text));
        $checksum = self::START_B;
        foreach ($values as $i => $v) {
            $checksum += ($i + 1) * $v;
        }

        $widths = self::PATTERNS[self::START_B];
        foreach ($values as $v) {
            $widths .= self::PATTERNS[$v];
        }
        $widths .= self::PATTERNS[$checksum % 103].self::STOP;

        $x = 10 * $module; // vùng trắng hai bên
        $rects = '';
        foreach (str_split($widths) as $i => $w) {
            $width = (int) $w * $module;
            if ($i % 2 === 0) {
                $rects .= sprintf('<rect x="%.2f" y="0" width="%.2f" height="%d"/>', $x, $width, $height);
            }
            $x += $width;
        }
        $total = $x + 10 * $module;

        return sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 %.2f %d" width="%.0f" height="%d" role="img" aria-label="%s">%s</svg>',
            $total, $height, $total, $height, e($text), $rects
        );
    }
}
