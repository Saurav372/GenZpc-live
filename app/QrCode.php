<?php

namespace App;

use InvalidArgumentException;

class QrCode
{
    /**
     * ECC Level M block specs per version (1-12):
     * [ec_per_block, g1_blocks, g1_data, g2_blocks, g2_data].
     *
     * @var array<int, array{int, int, int, int, int}>
     */
    private const SPECS = [
        1 => [10, 1, 16, 0, 0],
        2 => [16, 1, 28, 0, 0],
        3 => [26, 1, 44, 0, 0],
        4 => [18, 2, 32, 0, 0],
        5 => [24, 2, 43, 0, 0],
        6 => [16, 4, 27, 0, 0],
        7 => [18, 4, 31, 0, 0],
        8 => [22, 2, 38, 2, 39],
        9 => [22, 3, 36, 2, 37],
        10 => [26, 4, 43, 1, 44],
        11 => [30, 1, 50, 4, 51],
        12 => [22, 6, 36, 2, 37],
    ];

    /**
     * Alignment pattern center coordinates per version (1-12).
     *
     * @var array<int, list<int>>
     */
    private const ALIGN = [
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
        11 => [6, 30, 54],
        12 => [6, 32, 58],
    ];

    /**
     * Render a UTF-8 string as a self-contained SVG QR code (ECC Level M).
     */
    public static function svg(string $text, int $size = 220): string
    {
        $bytes = array_values(unpack('C*', $text) ?: []);
        $version = self::pickVersion(count($bytes));
        $spec = self::SPECS[$version];
        $dataCap = $spec[1] * $spec[2] + $spec[3] * $spec[4];

        $bits = self::encodeBits($bytes, $version, $dataCap);
        $codewords = self::interleave($bits, $spec);

        $dim = $version * 4 + 17;
        [$grid, $reserved] = self::buildMatrix($version, $dim);
        self::placeData($grid, $reserved, $dim, $codewords);

        $bestMask = 0;
        $bestScore = PHP_INT_MAX;
        for ($m = 0; $m < 8; $m++) {
            $candidate = self::applyMask($grid, $reserved, $dim, $m);
            self::writeFormat($candidate, $dim, $m);
            $score = self::penalty($candidate, $dim);
            if ($score < $bestScore) {
                $bestScore = $score;
                $bestMask = $m;
            }
        }

        $final = self::applyMask($grid, $reserved, $dim, $bestMask);
        self::writeFormat($final, $dim, $bestMask);

        $paths = [];
        for ($y = 0; $y < $dim; $y++) {
            for ($x = 0; $x < $dim; $x++) {
                if ($final[$y][$x] === 1) {
                    $paths[] = 'M'.($x + 4).' '.($y + 4).'h1v1h-1z';
                }
            }
        }
        $vb = $dim + 8;

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 '.$vb.' '.$vb.'" width="'.$size.'" height="'.$size.'" role="img" aria-label="Authenticator QR code" shape-rendering="crispEdges"><rect width="'.$vb.'" height="'.$vb.'" fill="#fff"/><path fill="#000" d="'.implode('', $paths).'"/></svg>';
    }

    private static function pickVersion(int $byteLen): int
    {
        foreach (self::SPECS as $v => $s) {
            $cap = $s[1] * $s[2] + $s[3] * $s[4];
            $headerBits = 4 + ($v < 10 ? 8 : 16);
            if ($headerBits + $byteLen * 8 <= $cap * 8) {
                return $v;
            }
        }

        throw new InvalidArgumentException('QR payload exceeds supported length.');
    }

    /**
     * @param  list<int>  $bytes
     * @return list<int>
     */
    private static function encodeBits(array $bytes, int $version, int $dataCap): array
    {
        $bits = [];
        $push = static function (int $val, int $len) use (&$bits): void {
            for ($i = $len - 1; $i >= 0; $i--) {
                $bits[] = ($val >> $i) & 1;
            }
        };

        $push(0b0100, 4);
        $push(count($bytes), $version < 10 ? 8 : 16);
        foreach ($bytes as $b) {
            $push($b, 8);
        }

        $maxBits = $dataCap * 8;
        $term = min(4, $maxBits - count($bits));
        for ($i = 0; $i < $term; $i++) {
            $bits[] = 0;
        }
        while (count($bits) % 8 !== 0) {
            $bits[] = 0;
        }

        $padBytes = [0xEC, 0x11];
        $p = 0;
        while (count($bits) < $maxBits) {
            $push($padBytes[$p % 2], 8);
            $p++;
        }

        $out = [];
        for ($i = 0; $i < count($bits); $i += 8) {
            $byte = 0;
            for ($j = 0; $j < 8; $j++) {
                $byte = ($byte << 1) | $bits[$i + $j];
            }
            $out[] = $byte;
        }

        return $out;
    }

    /**
     * @param  list<int>  $data
     * @param  array{int, int, int, int, int}  $spec
     * @return list<int>
     */
    private static function interleave(array $data, array $spec): array
    {
        [$ecLen, $g1Count, $g1Len, $g2Count, $g2Len] = $spec;
        $dataBlocks = [];
        $ecBlocks = [];
        $offset = 0;

        for ($i = 0; $i < $g1Count + $g2Count; $i++) {
            $len = $i < $g1Count ? $g1Len : $g2Len;
            $block = array_slice($data, $offset, $len);
            $offset += $len;
            $dataBlocks[] = $block;
            $ecBlocks[] = self::reedSolomon($block, $ecLen);
        }

        $result = [];
        $maxData = max($g1Len, $g2Len);
        for ($col = 0; $col < $maxData; $col++) {
            foreach ($dataBlocks as $block) {
                if (isset($block[$col])) {
                    $result[] = $block[$col];
                }
            }
        }
        for ($col = 0; $col < $ecLen; $col++) {
            foreach ($ecBlocks as $block) {
                $result[] = $block[$col];
            }
        }

        return $result;
    }

    /**
     * @param  list<int>  $data
     * @return list<int>
     */
    private static function reedSolomon(array $data, int $ecLen): array
    {
        $gen = [1];
        for ($i = 0; $i < $ecLen; $i++) {
            $gen = self::polyMul($gen, [1, self::gfPow($i)]);
        }

        $rem = array_merge($data, array_fill(0, $ecLen, 0));
        $dataLen = count($data);
        for ($i = 0; $i < $dataLen; $i++) {
            $factor = $rem[$i];
            if ($factor === 0) {
                continue;
            }
            for ($j = 0; $j < count($gen); $j++) {
                $rem[$i + $j] ^= self::gfMul($gen[$j], $factor);
            }
        }

        return array_slice($rem, $dataLen);
    }

    /**
     * @param  list<int>  $a
     * @param  list<int>  $b
     * @return list<int>
     */
    private static function polyMul(array $a, array $b): array
    {
        $res = array_fill(0, count($a) + count($b) - 1, 0);
        foreach ($a as $i => $va) {
            foreach ($b as $j => $vb) {
                $res[$i + $j] ^= self::gfMul($va, $vb);
            }
        }

        return $res;
    }

    private static function gfPow(int $exp): int
    {
        $val = 1;
        for ($i = 0; $i < $exp; $i++) {
            $val <<= 1;
            if ($val >= 256) {
                $val ^= 0x11D;
            }
        }

        return $val;
    }

    private static function gfMul(int $a, int $b): int
    {
        $res = 0;
        while ($b > 0) {
            if ($b & 1) {
                $res ^= $a;
            }
            $a <<= 1;
            if ($a >= 256) {
                $a ^= 0x11D;
            }
            $b >>= 1;
        }

        return $res;
    }

    /**
     * @return array{list<list<int>>, list<list<bool>>}
     */
    private static function buildMatrix(int $version, int $dim): array
    {
        $grid = array_fill(0, $dim, array_fill(0, $dim, 0));
        $reserved = array_fill(0, $dim, array_fill(0, $dim, false));

        $set = static function (int $x, int $y, int $v) use (&$grid, &$reserved, $dim): void {
            if ($x >= 0 && $y >= 0 && $x < $dim && $y < $dim) {
                $grid[$y][$x] = $v;
                $reserved[$y][$x] = true;
            }
        };

        foreach ([[0, 0], [$dim - 7, 0], [0, $dim - 7]] as [$fx, $fy]) {
            for ($dy = -1; $dy <= 7; $dy++) {
                for ($dx = -1; $dx <= 7; $dx++) {
                    $on = $dx >= 0 && $dx <= 6 && $dy >= 0 && $dy <= 6
                        && ($dx === 0 || $dx === 6 || $dy === 0 || $dy === 6 || ($dx >= 2 && $dx <= 4 && $dy >= 2 && $dy <= 4));
                    $set($fx + $dx, $fy + $dy, $on ? 1 : 0);
                }
            }
        }

        for ($i = 8; $i < $dim - 8; $i++) {
            $v = ($i % 2 === 0) ? 1 : 0;
            $set($i, 6, $v);
            $set(6, $i, $v);
        }

        $coords = self::ALIGN[$version];
        foreach ($coords as $cy) {
            foreach ($coords as $cx) {
                if (($cx < 9 && $cy < 9) || ($cx > $dim - 10 && $cy < 9) || ($cx < 9 && $cy > $dim - 10)) {
                    continue;
                }
                for ($dy = -2; $dy <= 2; $dy++) {
                    for ($dx = -2; $dx <= 2; $dx++) {
                        $on = abs($dx) === 2 || abs($dy) === 2 || ($dx === 0 && $dy === 0);
                        $set($cx + $dx, $cy + $dy, $on ? 1 : 0);
                    }
                }
            }
        }

        $set(8, $dim - 8, 1);

        // Reserve format info strips.
        for ($i = 0; $i < 9; $i++) {
            if ($i !== 6) {
                $reserved[8][$i] = true;
                $reserved[$i][8] = true;
            }
        }
        for ($i = $dim - 8; $i < $dim; $i++) {
            $reserved[8][$i] = true;
            $reserved[$i][8] = true;
        }

        if ($version >= 7) {
            $verBits = self::bchVersion($version);
            for ($i = 0; $i < 18; $i++) {
                $bit = ($verBits >> $i) & 1;
                $r = intdiv($i, 3);
                $c = $dim - 11 + ($i % 3);
                $set($c, $r, $bit);
                $set($r, $c, $bit);
            }
        }

        return [$grid, $reserved];
    }

    private static function bchVersion(int $version): int
    {
        $d = $version << 12;
        for ($i = 5; $i >= 0; $i--) {
            if (($d >> ($i + 12)) & 1) {
                $d ^= 0x1F25 << $i;
            }
        }

        return ($version << 12) | $d;
    }

    /**
     * @param  list<list<int>>  $grid
     * @param  list<list<bool>>  $reserved
     * @param  list<int>  $codewords
     */
    private static function placeData(array &$grid, array $reserved, int $dim, array $codewords): void
    {
        $bitIndex = 0;
        $totalBits = count($codewords) * 8;
        $up = true;

        for ($right = $dim - 1; $right >= 1; $right -= 2) {
            if ($right === 6) {
                $right = 5;
            }
            for ($step = 0; $step < $dim; $step++) {
                $y = $up ? ($dim - 1 - $step) : $step;
                for ($dx = 0; $dx < 2; $dx++) {
                    $x = $right - $dx;
                    if ($reserved[$y][$x]) {
                        continue;
                    }
                    $bit = 0;
                    if ($bitIndex < $totalBits) {
                        $byte = $codewords[intdiv($bitIndex, 8)];
                        $bit = ($byte >> (7 - ($bitIndex % 8))) & 1;
                        $bitIndex++;
                    }
                    $grid[$y][$x] = $bit;
                }
            }
            $up = ! $up;
        }
    }

    /**
     * @param  list<list<int>>  $grid
     * @param  list<list<bool>>  $reserved
     * @return list<list<int>>
     */
    private static function applyMask(array $grid, array $reserved, int $dim, int $mask): array
    {
        $out = $grid;
        for ($y = 0; $y < $dim; $y++) {
            for ($x = 0; $x < $dim; $x++) {
                if ($reserved[$y][$x]) {
                    continue;
                }
                $flip = match ($mask) {
                    0 => ($y + $x) % 2 === 0,
                    1 => $y % 2 === 0,
                    2 => $x % 3 === 0,
                    3 => ($y + $x) % 3 === 0,
                    4 => (intdiv($y, 2) + intdiv($x, 3)) % 2 === 0,
                    5 => (($y * $x) % 2) + (($y * $x) % 3) === 0,
                    6 => ((($y * $x) % 2) + (($y * $x) % 3)) % 2 === 0,
                    default => ((($y + $x) % 2) + (($y * $x) % 3)) % 2 === 0,
                };
                if ($flip) {
                    $out[$y][$x] ^= 1;
                }
            }
        }

        return $out;
    }

    /**
     * @param  list<list<int>>  $grid
     */
    private static function writeFormat(array &$grid, int $dim, int $mask): void
    {
        // ECC Level M = 00
        $data = (0b00 << 3) | $mask;
        $d = $data << 10;
        for ($i = 4; $i >= 0; $i--) {
            if (($d >> ($i + 10)) & 1) {
                $d ^= 0x537 << $i;
            }
        }
        $fmt = (($data << 10) | $d) ^ 0x5412;

        for ($i = 0; $i < 15; $i++) {
            $bit = ($fmt >> $i) & 1;
            if ($i < 6) {
                $grid[$i][8] = $bit;
            } elseif ($i < 8) {
                $grid[$i + 1][8] = $bit;
            } else {
                $grid[$dim - 15 + $i][8] = $bit;
            }

            if ($i < 8) {
                $grid[8][$dim - 1 - $i] = $bit;
            } elseif ($i < 9) {
                $grid[8][7] = $bit;
            } else {
                $grid[8][14 - $i] = $bit;
            }
        }
    }

    /**
     * @param  list<list<int>>  $grid
     */
    private static function penalty(array $grid, int $dim): int
    {
        $score = 0;
        $dark = 0;

        for ($y = 0; $y < $dim; $y++) {
            $rowRun = 1;
            $colRun = 1;
            for ($x = 0; $x < $dim; $x++) {
                $dark += $grid[$y][$x];
                if ($x > 0) {
                    if ($grid[$y][$x] === $grid[$y][$x - 1]) {
                        $rowRun++;
                    } else {
                        if ($rowRun >= 5) {
                            $score += $rowRun - 2;
                        }
                        $rowRun = 1;
                    }
                    if ($grid[$x][$y] === $grid[$x - 1][$y]) {
                        $colRun++;
                    } else {
                        if ($colRun >= 5) {
                            $score += $colRun - 2;
                        }
                        $colRun = 1;
                    }
                }
            }
            if ($rowRun >= 5) {
                $score += $rowRun - 2;
            }
            if ($colRun >= 5) {
                $score += $colRun - 2;
            }
        }

        for ($y = 0; $y < $dim - 1; $y++) {
            for ($x = 0; $x < $dim - 1; $x++) {
                $v = $grid[$y][$x];
                if ($v === $grid[$y][$x + 1] && $v === $grid[$y + 1][$x] && $v === $grid[$y + 1][$x + 1]) {
                    $score += 3;
                }
            }
        }

        $total = $dim * $dim;
        $pct = intdiv($dark * 100, $total);
        $score += intdiv(min(abs($pct - ($pct % 5) - 50), abs($pct - ($pct % 5) + 5 - 50)), 5) * 10;

        return $score;
    }
}
