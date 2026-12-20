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
            $x = $slot * ($i + 1) + random_int(-4, 4);
            $y = $height / 2 + random_int(-4, 4);
            $angle = random_int(-25, 25);
            $svg .= '<text x="' . round($x, 1) . '" y="' . round($y, 1) . '"'
                . ' font-family="' . (random_int(0, 1) === 0 ? 'sans-serif' : 'serif') . '"'
                . ' font-size="' . random_int(26, 32) . '"'
                . ' font-style="' . (random_int(0, 1) === 0 ? 'normal' : 'italic') . '"'
                . ' fill="' . self::color(110) . '"'
                . ' text-anchor="middle" dominant-baseline="middle"'
                . ' transform="rotate(' . $angle . ' ' . round($x, 1) . ' ' . round($y, 1) . ')">'
                . $code[$i] . '</text>';
        }

        return $svg . '</svg>';
    }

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
