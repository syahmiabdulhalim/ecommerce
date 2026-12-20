<?php

namespace App\Support;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** A shop's colours: defaults, hex normalisation, the automatic text colour on each, and the starter palettes. */
class Theme
{
    /** --color-ink (oklch 19% 0.022 266) in sRGB: page text sits on the background. */
    public const INK = '#0F141E';

    public const MIN = ['primary' => 4.5, 'accent' => 3.0, 'background' => 4.5];

    public const DEFAULTS = ['primary' => '#2E7D32', 'accent' => '#C66B1B', 'background' => '#FFFFFF'];

    /** Grocery-friendly starting points; every one passes the rules (tests/Feature/Admin/ThemeTest). */
    public const PRESETS = [
        'market_green' => ['primary' => '#2E7D32', 'accent' => '#F2A007', 'background' => '#FFFFFF'],
        'ocean_blue' => ['primary' => '#1565C0', 'accent' => '#FFB300', 'background' => '#F5F9FF'],
        'sunset_orange' => ['primary' => '#B4430A', 'accent' => '#FFD54F', 'background' => '#FFF8F1'],
        'plum' => ['primary' => '#6A1B9A', 'accent' => '#F48FB1', 'background' => '#FFFFFF'],
        'charcoal_lime' => ['primary' => '#263238', 'accent' => '#C6FF00', 'background' => '#FFFFFF'],
        'clay' => ['primary' => '#8D4B32', 'accent' => '#E8B04A', 'background' => '#FBF6F1'],
    ];

    /** '2e7d32', '#2E7D32', '#2e7' all become '#2E7D32'; anything else is null. */
    public static function hex(mixed $v): ?string
    {
        if (! is_string($v) || ! preg_match('/^#?([0-9a-f]{3}|[0-9a-f]{6})$/i', trim($v), $m)) {
            return null;
        }
        $h = strlen($m[1]) === 3 ? preg_replace('/(.)/', '$1$1', $m[1]) : $m[1];

        return '#'.strtoupper($h);
    }

    /** The more readable of white or black on $hex (ties go to white, as in resources/js/admin/contrast.js). */
    public static function textFor(string $hex): string
    {
        return Contrast::ratio($hex, '#FFFFFF') >= Contrast::ratio($hex, '#000000') ? 'white' : 'black';
    }

    public static function textHex(string $text): string
    {
        return $text === 'black' ? '#000000' : '#FFFFFF';
    }

    /** A stored theme with defaults filled in. Themes saved before primary_text/accent_text carry one shared button_text. */
    public static function resolve(?array $theme): array
    {
        $theme ??= [];
        $out = [];
        foreach (self::DEFAULTS as $k => $d) {
            $out[$k] = self::hex($theme[$k] ?? null) ?? $d;
        }
        $legacy = in_array($theme['button_text'] ?? null, ['white', 'black'], true) ? $theme['button_text'] : null;
        foreach (['primary', 'accent'] as $k) {
            $t = $theme[$k.'_text'] ?? $legacy;
            $out[$k.'_text'] = in_array($t, ['white', 'black'], true) ? $t : self::textFor($out[$k]);
        }

        return $out;
    }

    /** Contrast failures for a resolved theme, as [key => ratio]. */
    public static function failures(array $t): array
    {
        $ratios = [
            'primary' => Contrast::ratio($t['primary'], self::textHex($t['primary_text'])),
            'accent' => Contrast::ratio($t['accent'], self::textHex($t['accent_text'])),
            'background' => Contrast::ratio($t['background'], self::INK),
        ];

        return array_filter($ratios, fn ($r, $k) => $r < self::MIN[$k], ARRAY_FILTER_USE_BOTH);
    }

    /**
     * The theme rules, shared by Settings › Theme (save) and the shop preview (draft): hex normalised first,
     * then format, then contrast. Returns the theme to store; throws ValidationException.
     */
    public static function validate(array $in): array
    {
        $colours = array_keys(self::DEFAULTS);
        // '2e7d32', '#2e7' and ' #2E7D32 ' are all the same colour: normalise before the rules see them.
        foreach ($colours as $k) {
            $in[$k] = self::hex($in[$k] ?? null) ?? ($in[$k] ?? null);
        }
        $hex = ['required', 'string', 'regex:/^#[0-9A-F]{6}$/'];
        $text = ['nullable', Rule::in(['white', 'black'])];
        $d = Validator::make(
            $in,
            ['primary' => $hex, 'accent' => $hex, 'background' => $hex, 'primary_text' => $text, 'accent_text' => $text],
            collect($colours)->mapWithKeys(fn ($k) => ["$k.regex" => __('admin.settings.hex_invalid')])->all(),
        )->validate();
        foreach (['primary', 'accent'] as $k) {
            $d[$k.'_text'] = ($d[$k.'_text'] ?? null) ?: self::textFor($d[$k]);
        }
        $errors = [];
        foreach (self::failures($d) as $k => $ratio) {
            $errors[$k] = __("admin.settings.contrast_$k", [
                'ratio' => number_format(floor($ratio * 10) / 10, 1),
                'min' => self::MIN[$k],
                'text' => mb_strtolower(__('admin.settings.'.($d[$k.'_text'] ?? 'white'))),
            ]);
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        return array_intersect_key($d, array_flip([...$colours, 'primary_text', 'accent_text']));
    }
}
