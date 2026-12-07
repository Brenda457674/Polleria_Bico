<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Generador autónomo de códigos QR (ISO/IEC 18004, modo Byte, corrección M).
 * Permite generar y descargar códigos QR en SVG sin depender de internet ni librerías externas.
 */
class QrCodeSvg
{
    /**
     * Capacidades para nivel de corrección M (versiones 1..10):
     * [dataBytesMax, numBlocksG1, dataPerBlockG1, numBlocksG2, dataPerBlockG2, ecPerBlock]
     */
    private const VERSION_SPECS = [
        1 => [14, 1, 16, 0, 0, 10],
        2 => [26, 1, 28, 0, 0, 16],
        3 => [42, 1, 44, 0, 0, 26],
        4 => [62, 2, 32, 0, 0, 18],
        5 => [84, 2, 43, 0, 0, 24],
        6 => [106, 4, 27, 0, 0, 16],
        7 => [122, 4, 31, 0, 0, 18],
        8 => [152, 2, 38, 2, 39, 22],
        9 => [180, 3, 36, 2, 37, 22],
        10 => [213, 4, 43, 1, 44, 26],
    ];

    private const ALIGNMENT_POSITIONS = [
        1 => [],
        2 => [6, 18],
        3 => [6, 22],
        4 => [6, 26],
        5 => [6, 30],
        6 => [6, 34],
        7 => [6, 22, 38],
        8 => [6, 24, 42],
        9 => [6, 26, 46],
        10 => [6, 28, 50],
    ];

    // Tabla precalculada de los 8 patrones de máscara para nivel M (5 bits formato + BCH 10 bits ^ 0x5412)
    private const FORMAT_INFO_M = [
        0 => 0x5412 ^ 0x0000, // No usado directo; calculado dinámicamente con BCH(15,5)
    ];

    public static function generate(string $text, int $size = 240, int $margin = 2): string
    {
        $matrix = self::buildMatrix($text);
        $count = count($matrix);
        $totalModules = $count + ($margin * 2);

        $paths = [];
        for ($y = 0; $y < $count; $y++) {
            $runStart = null;
            for ($x = 0; $x <= $count; $x++) {
                $dark = $x < $count && $matrix[$y][$x] === 1;
                if ($dark && $runStart === null) {
                    $runStart = $x;
                } elseif (! $dark && $runStart !== null) {
                    $len = $x - $runStart;
                    $px = $runStart + $margin;
                    $py = $y + $margin;
                    $paths[] = "M{$px},{$py}h{$len}v1h-{$len}z";
                    $runStart = null;
                }
            }
        }

        $d = implode('', $paths);

        return sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 %1$d %1$d" width="%2$d" height="%2$d" shape-rendering="crispEdges" role="img" aria-label="Código QR">'
            . '<rect width="100%%" height="100%%" fill="#ffffff"/>'
            . '<path d="%3$s" fill="#1c110b"/>'
            . '</svg>',
            $totalModules,
            $size,
            $d
        );
    }

    /**
     * @return array<int, array<int, int>>
     */
    public static function buildMatrix(string $text): array
    {
        $bytes = array_values(unpack('C*', $text) ?: []);
        $len = count($bytes);

        $version = null;
        foreach (self::VERSION_SPECS as $ver => $spec) {
            if ($len <= $spec[0]) {
                $version = $ver;
                break;
            }
        }

        if ($version === null) {
            throw new InvalidArgumentException('El contenido excede la longitud máxima permitida para el código QR.');
        }

        $codewords = self::encodeCodewords($bytes, $version);
        $size = 17 + (4 * $version);

        $modules = array_fill(0, $size, array_fill(0, $size, -1));
        $isFunction = array_fill(0, $size, array_fill(0, $size, false));

        self::drawFinderPattern($modules, $isFunction, 0, 0);
        self::drawFinderPattern($modules, $isFunction, $size - 7, 0);
        self::drawFinderPattern($modules, $isFunction, 0, $size - 7);
        self::drawTimingPatterns($modules, $isFunction, $size);
        self::drawAlignmentPatterns($modules, $isFunction, $version);
        self::reserveFormatAndVersionAreas($modules, $isFunction, $size, $version);
        self::placeDataBits($modules, $isFunction, $size, $codewords);

        $bestMask = 0;
        $bestPenalty = PHP_INT_MAX;
        $bestMatrix = $modules;

        for ($mask = 0; $mask < 8; $mask++) {
            $candidate = $modules;
            self::applyMask($candidate, $isFunction, $size, $mask);
            self::drawFormatBits($candidate, $size, $mask);
            if ($version >= 7) {
                self::drawVersionBits($candidate, $size, $version);
            }

            $penalty = self::calculatePenalty($candidate, $size);
            if ($penalty < $bestPenalty) {
                $bestPenalty = $penalty;
                $bestMask = $mask;
                $bestMatrix = $candidate;
            }
        }

        unset($bestMask);

        return $bestMatrix;
    }

    private static function encodeCodewords(array $bytes, int $version): array
    {
        [, $b1Count, $b1Data, $b2Count, $b2Data, $ecCount] = self::VERSION_SPECS[$version];
        $totalDataCw = ($b1Count * $b1Data) + ($b2Count * $b2Data);
        $totalDataBits = $totalDataCw * 8;

        $bits = [];
        self::appendBits($bits, 0b0100, 4); // Modo Byte
        self::appendBits($bits, count($bytes), 8); // Versiones 1..9 usan 8 bits; V10 también usa 8? Wait: V10+ in Byte mode uses 16 bits!
        // Nota: ISO 18004 usa 8 bits para V1-V9 y 16 bits para V10+. Ajustamos abajo si version >= 10.
        if ($version >= 10) {
            $bits = [];
            self::appendBits($bits, 0b0100, 4);
            self::appendBits($bits, count($bytes), 16);
        }

        foreach ($bytes as $b) {
            self::appendBits($bits, $b, 8);
        }

        $terminatorLen = min(4, $totalDataBits - count($bits));
        self::appendBits($bits, 0, $terminatorLen);

        while (count($bits) % 8 !== 0) {
            $bits[] = 0;
        }

        $dataCodewords = [];
        for ($i = 0; $i < count($bits); $i += 8) {
            $val = 0;
            for ($j = 0; $j < 8; $j++) {
                $val = ($val << 1) | $bits[$i + $j];
            }
            $dataCodewords[] = $val;
        }

        $padToggle = true;
        while (count($dataCodewords) < $totalDataCw) {
            $dataCodewords[] = $padToggle ? 0xEC : 0x11;
            $padToggle = ! $padToggle;
        }

        // Dividir en bloques y calcular Reed-Solomon
        $blocksData = [];
        $blocksEc = [];
        $offset = 0;
        $rsDiv = self::reedSolomonDivisor($ecCount);

        for ($i = 0; $i < $b1Count + $b2Count; $i++) {
            $len = $i < $b1Count ? $b1Data : $b2Data;
            $block = array_slice($dataCodewords, $offset, $len);
            $offset += $len;
            $blocksData[] = $block;
            $blocksEc[] = self::reedSolomonRemainder($block, $rsDiv);
        }

        $result = [];
        $maxDataLen = max($b1Data, $b2Data);
        for ($i = 0; $i < $maxDataLen; $i++) {
            foreach ($blocksData as $block) {
                if (isset($block[$i])) {
                    $result[] = $block[$i];
                }
            }
        }

        for ($i = 0; $i < $ecCount; $i++) {
            foreach ($blocksEc as $ec) {
                $result[] = $ec[$i];
            }
        }

        return $result;
    }

    private static function appendBits(array &$bits, int $val, int $len): void
    {
        for ($i = $len - 1; $i >= 0; $i--) {
            $bits[] = ($val >> $i) & 1;
        }
    }

    private static function gfMultiply(int $x, int $y): int
    {
        $z = 0;
        for ($i = 7; $i >= 0; $i--) {
            $z = ($z << 1) ^ (($z >> 7) * 0x11D);
            $z ^= (($y >> $i) & 1) * $x;
        }

        return $z;
    }

    private static function reedSolomonDivisor(int $degree): array
    {
        $result = array_fill(0, $degree, 0);
        $result[$degree - 1] = 1;
        $root = 1;

        for ($i = 0; $i < $degree; $i++) {
            for ($j = 0; $j < $degree; $j++) {
                $result[$j] = self::gfMultiply($result[$j], $root);
                if ($j + 1 < $degree) {
                    $result[$j] ^= $result[$j + 1];
                }
            }
            $root = self::gfMultiply($root, 0x02);
        }

        return $result;
    }

    private static function reedSolomonRemainder(array $data, array $divisor): array
    {
        $degree = count($divisor);
        $result = array_fill(0, $degree, 0);

        foreach ($data as $b) {
            $factor = $b ^ array_shift($result);
            $result[] = 0;
            for ($i = 0; $i < $degree; $i++) {
                $result[$i] ^= self::gfMultiply($divisor[$i], $factor);
            }
        }

        return $result;
    }

    private static function setFunctionModule(array &$modules, array &$isFunction, int $x, int $y, int $val): void
    {
        $modules[$y][$x] = $val;
        $isFunction[$y][$x] = true;
    }

    private static function drawFinderPattern(array &$modules, array &$isFunction, int $x0, int $y0): void
    {
        $size = count($modules);
        for ($dy = -1; $dy <= 7; $dy++) {
            for ($dx = -1; $dx <= 7; $dx++) {
                $x = $x0 + $dx;
                $y = $y0 + $dy;
                if ($x < 0 || $y < 0 || $x >= $size || $y >= $size) {
                    continue;
                }
                $dist = max(abs($dx - 3), abs($dy - 3));
                $dark = ($dist !== 2 && $dist !== 4) ? 1 : 0;
                self::setFunctionModule($modules, $isFunction, $x, $y, $dark);
            }
        }
    }

    private static function drawTimingPatterns(array &$modules, array &$isFunction, int $size): void
    {
        for ($i = 8; $i < $size - 8; $i++) {
            $bit = ($i % 2 === 0) ? 1 : 0;
            if (! $isFunction[6][$i]) {
                self::setFunctionModule($modules, $isFunction, $i, 6, $bit);
            }
            if (! $isFunction[$i][6]) {
                self::setFunctionModule($modules, $isFunction, 6, $i, $bit);
            }
        }
    }

    private static function drawAlignmentPatterns(array &$modules, array &$isFunction, int $version): void
    {
        $pos = self::ALIGNMENT_POSITIONS[$version];
        $n = count($pos);

        for ($i = 0; $i < $n; $i++) {
            for ($j = 0; $j < $n; $j++) {
                if (($i === 0 && $j === 0) || ($i === 0 && $j === $n - 1) || ($i === $n - 1 && $j === 0)) {
                    continue;
                }
                $cx = $pos[$i];
                $cy = $pos[$j];
                for ($dy = -2; $dy <= 2; $dy++) {
                    for ($dx = -2; $dx <= 2; $dx++) {
                        $dark = (max(abs($dx), abs($dy)) !== 1) ? 1 : 0;
                        self::setFunctionModule($modules, $isFunction, $cx + $dx, $cy + $dy, $dark);
                    }
                }
            }
        }
    }

    private static function reserveFormatAndVersionAreas(array &$modules, array &$isFunction, int $size, int $version): void
    {
        for ($i = 0; $i < 9; $i++) {
            if ($i !== 6) {
                self::setFunctionModule($modules, $isFunction, 8, $i, 0);
                self::setFunctionModule($modules, $isFunction, $i, 8, 0);
            }
        }
        for ($i = $size - 8; $i < $size; $i++) {
            self::setFunctionModule($modules, $isFunction, 8, $i, 0);
            self::setFunctionModule($modules, $isFunction, $i, 8, 0);
        }
        // Módulo oscuro fijo
        self::setFunctionModule($modules, $isFunction, 8, $size - 8, 1);

        if ($version >= 7) {
            for ($i = 0; $i < 6; $i++) {
                for ($j = 0; $j < 3; $j++) {
                    self::setFunctionModule($modules, $isFunction, $size - 11 + $j, $i, 0);
                    self::setFunctionModule($modules, $isFunction, $i, $size - 11 + $j, 0);
                }
            }
        }
    }

    private static function placeDataBits(array &$modules, array $isFunction, int $size, array $codewords): void
    {
        $i = 0;
        $totalBits = count($codewords) * 8;

        for ($right = $size - 1; $right >= 1; $right -= 2) {
            if ($right === 6) {
                $right = 5;
            }
            for ($vert = 0; $vert < $size; $vert++) {
                for ($j = 0; $j < 2; $j++) {
                    $x = $right - $j;
                    $upward = (($right + 1) & 2) === 0;
                    $y = $upward ? ($size - 1 - $vert) : $vert;

                    if (! $isFunction[$y][$x] && $i < $totalBits) {
                        $byte = $codewords[$i >> 3];
                        $bit = ($byte >> (7 - ($i & 7))) & 1;
                        $modules[$y][$x] = $bit;
                        $i++;
                    } elseif (! $isFunction[$y][$x]) {
                        $modules[$y][$x] = 0;
                    }
                }
            }
        }
    }

    private static function applyMask(array &$modules, array $isFunction, int $size, int $mask): void
    {
        for ($y = 0; $y < $size; $y++) {
            for ($x = 0; $x < $size; $x++) {
                if ($isFunction[$y][$x]) {
                    continue;
                }
                $invert = match ($mask) {
                    0 => ($x + $y) % 2 === 0,
                    1 => $y % 2 === 0,
                    2 => $x % 3 === 0,
                    3 => ($x + $y) % 3 === 0,
                    4 => (intdiv($x, 3) + intdiv($y, 2)) % 2 === 0,
                    5 => (($x * $y) % 2 + ($x * $y) % 3) === 0,
                    6 => (($x * $y) % 2 + ($x * $y) % 3) % 2 === 0,
                    7 => (($x + $y) % 2 + ($x * $y) % 3) % 2 === 0,
                    default => false,
                };
                if ($invert) {
                    $modules[$y][$x] ^= 1;
                }
            }
        }
    }

    private static function drawFormatBits(array &$modules, int $size, int $mask): void
    {
        // Nivel M = 00 (0) + mask (3 bits)
        $data = (0 << 3) | $mask;
        $rem = $data;
        for ($i = 0; $i < 10; $i++) {
            $rem = ($rem << 1) ^ (($rem >> 9) * 0x537);
        }
        $bits = (($data << 10) | $rem) ^ 0x5412;

        for ($i = 0; $i <= 5; $i++) {
            $modules[$i][8] = ($bits >> $i) & 1;
        }
        $modules[7][8] = ($bits >> 6) & 1;
        $modules[8][8] = ($bits >> 7) & 1;
        $modules[8][7] = ($bits >> 8) & 1;
        for ($i = 9; $i < 15; $i++) {
            $modules[8][14 - $i] = ($bits >> $i) & 1;
        }

        for ($i = 0; $i < 8; $i++) {
            $modules[8][$size - 1 - $i] = ($bits >> $i) & 1;
        }
        for ($i = 8; $i < 15; $i++) {
            $modules[$size - 15 + $i][8] = ($bits >> $i) & 1;
        }
        $modules[$size - 8][8] = 1;
    }

    private static function drawVersionBits(array &$modules, int $size, int $version): void
    {
        $rem = $version;
        for ($i = 0; $i < 12; $i++) {
            $rem = ($rem << 1) ^ (($rem >> 11) * 0x1F25);
        }
        $bits = ($version << 12) | $rem;

        for ($i = 0; $i < 18; $i++) {
            $bit = ($bits >> $i) & 1;
            $a = $size - 11 + ($i % 3);
            $b = intdiv($i, 3);
            $modules[$b][$a] = $bit;
            $modules[$a][$b] = $bit;
        }
    }

    private static function calculatePenalty(array $modules, int $size): int
    {
        $penalty = 0;

        for ($y = 0; $y < $size; $y++) {
            $runColor = $modules[$y][0];
            $runLen = 1;
            for ($x = 1; $x < $size; $x++) {
                if ($modules[$y][$x] === $runColor) {
                    $runLen++;
                    if ($runLen === 5) {
                        $penalty += 3;
                    } elseif ($runLen > 5) {
                        $penalty += 1;
                    }
                } else {
                    $runColor = $modules[$y][$x];
                    $runLen = 1;
                }
            }
        }

        for ($x = 0; $x < $size; $x++) {
            $runColor = $modules[0][$x];
            $runLen = 1;
            for ($y = 1; $y < $size; $y++) {
                if ($modules[$y][$x] === $runColor) {
                    $runLen++;
                    if ($runLen === 5) {
                        $penalty += 3;
                    } elseif ($runLen > 5) {
                        $penalty += 1;
                    }
                } else {
                    $runColor = $modules[$y][$x];
                    $runLen = 1;
                }
            }
        }

        for ($y = 0; $y < $size - 1; $y++) {
            for ($x = 0; $x < $size - 1; $x++) {
                $c = $modules[$y][$x];
                if ($c === $modules[$y][$x + 1] && $c === $modules[$y + 1][$x] && $c === $modules[$y + 1][$x + 1]) {
                    $penalty += 3;
                }
            }
        }

        $dark = 0;
        for ($y = 0; $y < $size; $y++) {
            for ($x = 0; $x < $size; $x++) {
                $dark += $modules[$y][$x];
            }
        }
        $total = $size * $size;
        $k = intdiv(abs(($dark * 20) - ($total * 10)), $total);
        $penalty += $k * 10;

        return $penalty;
    }
}
