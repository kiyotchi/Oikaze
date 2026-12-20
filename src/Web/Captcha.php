<?php

declare(strict_types=1);

namespace Oikaze\Web;

use Oikaze\Web\Session\SessionStoreInterface;

/**
 * GD-free CAPTCHA helper (M26). Renders an inline SVG with a distorted code
 * and stores the expected answer in the session (or a per-process store when
 * no session is available, e.g. CLI tests).
 *
 * In a view:
 *
 *   <?= \Oikaze\Web\Captcha::svg() ?>
 *   <?= $form->field($model, 'captcha')->textInput() ?>
 *
 * With the matching rule `['captcha', 'captcha']` in the model.
 */
final class Captcha
{
    public const SESSION_PREFIX = '__oikaze.captcha.';

    /** ambiguous characters (0/O/1/I/l) are excluded */
    private const ALPHABET = '23456789abcdefghjkmnpqrstuvwxyz';

    /** @var array<string, string> fallback store when no session is running */
    private static array $fallback = [];

    /**
     * Generates a new code, stores it and returns the inline SVG.
     */
    public static function svg(string $key = 'default', int $length = 5, int $width = 150, int $height = 50): string
    {
        $code = self::randomCode($length);
        self::store($key, $code);

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="' . $width . '" height="' . $height
            . '" viewBox="0 0 ' . $width . ' ' . $height . '" role="img" aria-label="CAPTCHA">';
        $svg .= '<rect width="100%" height="100%" fill="#f1f5f9"/>';

        // noise: polylines and dots
        for ($i = 0; $i < 4; $i++) {
            $points = [];
            for ($p = 0; $p <= 3; $p++) {
                $points[] = random_int(0, $width) . ',' . random_int(0, $height);
            }
            $svg .= '<polyline points="' . implode(' ', $points) . '" fill="none" stroke="'
                . self::color(80) . '" stroke-width="' . random_int(1, 2) . '"/>';
        }
        for ($i = 0; $i < 60; $i++) {
            $svg .= '<circle cx="' . random_int(0, $width) . '" cy="' . random_int(0, $height)
                . '" r="' . (random_int(1, 4) / 4 + 0.75) . '" fill="' . self::color(60) . '"/>';
        }

        // distorted characters, drawn one by one
        $slot = $width / ($length + 1);
        for ($i = 0; $i < $length; $i++) {
            $char = $code[$i];
            $glyph = self::GLYPHS[$char] ?? null;
            $x = $slot * ($i + 1) + random_int(-4, 4) - 5;
            $y = $height / 2 + random_int(-4, 4) - 7;
            $angle = random_int(-25, 25);
            $scale = random_int(24, 30) / 10; // glyph box is 10x14 units
            $lines = [];
            if ($glyph === null) {
                // 未知文字のフォールバックのみ <text>(ALPHABET は全て GLYPHS 定義済み)
                $lines[] = '<text x="'
                    . round($slot * ($i + 1), 1) . '" y="' . round($height / 2, 1)
                    . '" font-size="30" text-anchor="middle" dominant-baseline="middle"'
                    . ' fill="' . self::color(110) . '">' . $char . '</text>';
            } else {
                foreach ($glyph as $polyline) {
                    $path = '';
                    foreach (preg_split('/\s+/', trim($polyline)) ?: [] as $point) {
                        [$gx, $gy] = array_map('intval', explode(',', $point));
                        $path .= ($path === '' ? 'M' : 'L') . $gx . ' ' . $gy . ' ';
                    }
                    $lines[] = '<path d="' . trim($path) . '" fill="none" stroke="' . self::color(110)
                        . '" stroke-width="2" stroke-linecap="round" transform="'
                        . 'translate(' . round($x, 1) . ' ' . round($y, 1) . ') '
                        . 'rotate(' . $angle . ') scale(' . round($scale, 2) . ')"/>';
                }
            }
            $svg .= implode('', $lines);
        }

        return $svg . '</svg>';
    }

    /**
     * Stick-glyph definitions (監査修正: `<text>` に平文で回答を埋め込むとボットが
     * DOM パースだけで解けるため、文字情報を持たないパスデータで描画する)。
     * Each glyph is a list of polylines in a 10×14 box ("x,y" pairs).
     */
    private const GLYPHS = [
        '2' => ['1,3 3,1 8,1 8,4 1,10', '1,13 9,13'],
        '3' => ['2,2 7,2 8,4 5,6', '5,6 8,8 7,12 2,13'],
        '4' => ['6,1 1,9 9,9', '6,1 6,13'],
        '5' => ['8,1 2,1 2,6 7,6 8,9 7,12 2,13'],
        '6' => ['8,2 3,2 1,7 1,10 3,13 8,13 8,8 3,8'],
        '7' => ['1,1 9,1 4,13'],
        '8' => ['5,6 7,4 7,2 5,1 3,2 3,4 5,6 8,7 8,10 6,13 2,13 2,9 5,6'],
        '9' => ['2,13 1,9 2,2 7,1 9,3 9,7 2,7'],
        'a' => ['1,5 1,13 3,7 5,5 9,5 9,7 9,13', '1,9 9,9'],
        'b' => ['2,1 2,13', '2,5 6,5 8,7 6,9 2,9'],
        'c' => ['8,4 5,3 3,4 2,7 3,11 5,13 8,12'],
        'd' => ['8,1 8,13', '8,5 5,5 2,7 4,9 8,9'],
        'e' => ['2,7 9,7 8,11 4,13 2,10 2,4 4,2 8,1 9,3'],
        'f' => ['7,1 5,1 3,3 3,13', '1,6 6,6'],
        'g' => ['8,5 8,12 6,13 3,13 2,10 2,7 9,7'],
        'h' => ['2,1 2,13', '2,6 5,4 8,6 8,13'],
        'j' => ['9,1 9,10 7,13 4,13 2,11'],
        'k' => ['2,1 2,13', '8,4 2,9', '4,7 8,13'],
        'm' => ['1,13 1,4 4,6 5,7 6,6 9,4 9,13'],
        'n' => ['1,13 1,5 6,3 9,6 9,13'],
        'p' => ['2,14 2,3 6,3 8,5 6,8 2,8'],
        'q' => ['8,14 8,3 5,3 2,5 3,8 6,8 9,12'],
        'r' => ['2,13 2,4 7,4 9,7'],
        's' => ['8,4 5,3 2,4 2,6 5,8 7,10 7,12 4,13 2,12'],
        't' => ['5,1 5,11 4,13 2,13', '1,4 9,4'],
        'u' => ['1,5 1,11 4,13 8,11 8,5'],
        'v' => ['1,4 5,13 9,4'],
        'w' => ['1,4 2,11 5,8 8,11 9,4'],
        'x' => ['2,4 8,12', '8,4 2,12'],
        'y' => ['2,4 5,9 8,4', '5,9 4,12 1,13'],
        'z' => ['2,4 8,4 2,12 8,12'],
    ];

    /**
     * Current expected code (null when none was generated for the key).
     */
    public static function code(string $key = 'default'): ?string
    {
        $session = self::session();
        if ($session !== null) {
            $value = $session->get(self::SESSION_PREFIX . $key);

            return is_string($value) ? $value : null;
        }

        return self::$fallback[$key] ?? null;
    }

    /**
     * Verifies the input against the stored code; the code is consumed on
     * success (single use, like Yii2's testLimit = 1).
     */
    public static function verify(string $input, string $key = 'default', bool $caseSensitive = false): bool
    {
        $expected = self::code($key);
        if ($expected === null || $input === '') {
            return false;
        }

        if (!$caseSensitive) {
            $input = mb_strtolower($input);
            $expected = mb_strtolower($expected);
        }

        if (hash_equals($expected, $input)) {
            self::store($key, '');

            return true;
        }

        // 監査修正: 失敗時にコードを消費する(同一コードへの無制限再試行を防ぐ)。
        // 次の再試行には新しいコードが必要になる
        self::store($key, '');

        return false;
    }

    private static function randomCode(int $length): string
    {
        $max = strlen(self::ALPHABET) - 1;
        $code = '';
        for ($i = 0; $i < $length; $i++) {
            $code .= self::ALPHABET[random_int(0, $max)];
        }

        return $code;
    }

    private static function color(int $maxShade): string
    {
        return sprintf('rgb(%d,%d,%d)', random_int(0, $maxShade), random_int(0, $maxShade), random_int(0, $maxShade));
    }

    private static function session(): ?SessionStoreInterface
    {
        $request = Request::getCurrent();
        $session = $request === null ? null : $request->getAttribute('session');

        return $session instanceof SessionStoreInterface ? $session : null;
    }

    private static function store(string $key, string $code): void
    {
        $session = self::session();
        if ($session !== null) {
            $session->set(self::SESSION_PREFIX . $key, $code);

            return;
        }

        if ($code === '') {
            unset(self::$fallback[$key]);

            return;
        }
        self::$fallback[$key] = $code;
    }
}
