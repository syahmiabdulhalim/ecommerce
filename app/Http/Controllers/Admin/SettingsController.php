<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Services\ImageStore;
use App\Support\CurrentStore;
use App\Support\Money;
use App\Support\Phone;
use App\Support\Theme;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class SettingsController extends Controller
{
    public const SECTIONS = ['general', 'theme', 'payments', 'checkout'];

    public function show(string $section = 'general')
    {
        $store = app(CurrentStore::class)->get();
        $s = $store->settings;
        $data = match ($section) {
            'general' => ['values' => $s->only(['business_name', 'tagline', 'email', 'phone', 'whatsapp_number', 'address', 'plus_code', 'opening_hours', 'hero_text', 'currency_code', 'currency_symbol', 'currency_format', 'currency_display_decimals']),
                'logo' => $s->logo_path ? url(Storage::disk('public')->url($s->logo_path)) : null],
            'theme' => ['values' => $this->themeValues($s->theme), 'presets' => Theme::PRESETS, 'ink' => Theme::INK, 'min' => Theme::MIN, 'shopName' => $store->name, 'prices' => [Money::format(8500, $s), Money::format(10000, $s)]],
            'payments' => ['values' => collect($s->payment_methods ?? [])->map(fn ($m) => ['key' => $m['key'], 'label' => $m['label'], 'enabled' => (bool) $m['enabled'], 'holder_name' => $m['holder_name'] ?? '', 'account_number' => $m['account_number'] ?? ''])->all()],
            'checkout' => ['values' => ['min_order' => $s->min_order_minor === null ? '' : Money::toMajor($s->min_order_minor),
                'free_delivery_threshold' => $s->free_delivery_threshold_minor === null ? '' : Money::toMajor($s->free_delivery_threshold_minor),
                'tax_rate' => rtrim(rtrim(number_format($s->tax_rate_bp / 100, 2, '.', ''), '0'), '.'), 'prices_include_tax' => $s->prices_include_tax]],
        };

        return Inertia::render('Settings/'.ucfirst($section), $data + [
            'section' => $section,
            'tabs' => collect(self::SECTIONS)->map(fn ($k) => ['key' => $k, 'url' => $k === 'general' ? route('admin.settings.index') : route('admin.settings.show', $k)])->all(),
            'saveUrl' => route('admin.settings.update', $section),
        ]);
    }

    public function update(Request $request, ImageStore $images, string $section)
    {
        $store = app(CurrentStore::class)->get();
        $s = $store->settings;
        $data = $this->{'validate'.ucfirst($section)}($request);
        $logoPath = null;

        if ($section === 'general') {
            $data['phone'] = filled($data['phone'] ?? null) ? Phone::normalize($data['phone'], $s->phone_country_code) : null;
            $data['whatsapp_number'] = filled($data['whatsapp_number'] ?? null) ? Phone::normalize($data['whatsapp_number'], $s->phone_country_code) : null;
            if ($request->hasFile('logo')) {
                try {
                    $logoPath = $images->storeProductImage($request->file('logo'), $store, "stores/{$store->id}/logo")['md'];
                } catch (ValidationException) {
                    throw ValidationException::withMessages(['logo' => __('images.invalid')]);
                }
                $data['logo_path'] = $logoPath;
            } elseif ($request->boolean('remove_logo')) {
                $data['logo_path'] = null;
            }
            unset($data['logo'], $data['remove_logo']);
        }

        $old = $s->only(array_keys($data));
        DB::transaction(function () use ($s, $store, $data, $section, $old) {
            $s->update($section === 'payments' ? ['payment_methods' => $data['payment_methods']] : $data);
            if ($section === 'general') {
                $store->update(['name' => $data['business_name']]); // the storefront header reads stores.name
            }
            AuditLog::record("settings.{$section}_updated", $s, $old, $s->fresh()->only(array_keys($data)));
        });
        if (array_key_exists('logo_path', $data) && ($old['logo_path'] ?? null)) {
            Storage::disk('public')->delete(array_map(fn ($k) => str_replace('_md.', "_$k.", $old['logo_path']), ['sm', 'md', 'lg']));
        }

        return back()->with('success', __('admin.settings.saved'));
    }

    private function validateGeneral(Request $request): array
    {
        $cc = app(CurrentStore::class)->get()->settings->phone_country_code;
        $phone = fn ($attr, $v, $fail) => Phone::normalize((string) $v, $cc) === null ? $fail(__('admin.settings.phone_invalid')) : null;

        return $request->validate([
            'business_name' => ['required', 'string', 'max:120'],
            'tagline' => ['nullable', 'string', 'max:160'],
            'email' => ['nullable', 'email', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30', $phone],
            'whatsapp_number' => ['nullable', 'string', 'max:30', $phone],
            'address' => ['nullable', 'string', 'max:255'],
            'plus_code' => ['nullable', 'string', 'max:40'],
            'opening_hours' => ['nullable', 'string', 'max:500'],
            'hero_text' => ['nullable', 'string', 'max:160'],
            'currency_code' => ['required', 'regex:/^[A-Z]{2,8}$/'],
            'currency_symbol' => ['required', 'string', 'max:8'],
            'currency_format' => ['required', 'string', 'max:32', 'regex:/\{amount\}/'],
            'currency_display_decimals' => ['required', 'integer', 'between:0,2'],
            'logo' => ['nullable', 'file', 'max:5120'],
            'remove_logo' => ['nullable', 'boolean'],
        ]);
    }

    /** The form shows a text colour as "Auto" ('') when it is the one the server would pick anyway. */
    private function themeValues(?array $theme): array
    {
        $t = Theme::resolve($theme);
        foreach (['primary', 'accent'] as $k) {
            $t[$k.'_text'] = $t[$k.'_text'] === Theme::textFor($t[$k]) ? '' : $t[$k.'_text'];
        }

        return $t;
    }

    private function validateTheme(Request $request): array
    {
        $colours = array_keys(Theme::DEFAULTS);
        // '2e7d32', '#2e7' and ' #2E7D32 ' are all the same colour: normalise before the rules see them.
        $request->merge(collect($colours)->mapWithKeys(fn ($k) => [$k => Theme::hex($request->input($k)) ?? $request->input($k)])->all());
        $hex = ['required', 'string', 'regex:/^#[0-9A-F]{6}$/'];
        $text = ['nullable', Rule::in(['white', 'black'])];
        $d = $request->validate(
            ['primary' => $hex, 'accent' => $hex, 'background' => $hex, 'primary_text' => $text, 'accent_text' => $text],
            collect($colours)->mapWithKeys(fn ($k) => ["$k.regex" => __('admin.settings.hex_invalid')])->all(),
        );
        foreach (['primary', 'accent'] as $k) {
            $d[$k.'_text'] = ($d[$k.'_text'] ?? null) ?: Theme::textFor($d[$k]);
        }
        $errors = [];
        foreach (Theme::failures($d) as $k => $ratio) {
            $errors[$k] = __("admin.settings.contrast_$k", [
                'ratio' => number_format(floor($ratio * 10) / 10, 1),
                'min' => Theme::MIN[$k],
                'text' => mb_strtolower(__('admin.settings.'.($d[$k.'_text'] ?? 'white'))),
            ]);
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        return ['theme' => array_intersect_key($d, array_flip([...$colours, 'primary_text', 'accent_text']))];
    }

    private function validatePayments(Request $request): array
    {
        $current = collect(app(CurrentStore::class)->get()->settings->payment_methods ?? []);
        $request->validate(['methods' => ['required', 'array', 'max:20']]);
        $rules = ['methods.*.key' => ['required', Rule::in($current->pluck('key')->all())]];
        foreach ((array) $request->input('methods') as $i => $m) {
            $needsAccount = ($m['enabled'] ?? false) && ($m['key'] ?? null) !== 'cod';
            $rules["methods.$i.enabled"] = ['required', 'boolean'];
            $rules["methods.$i.holder_name"] = [$needsAccount ? 'required' : 'nullable', 'string', 'max:100'];
            $rules["methods.$i.account_number"] = [$needsAccount ? 'required' : 'nullable', 'string', 'max:40'];
        }
        $posted = collect($request->validate($rules)['methods'])->keyBy('key');

        return ['payment_methods' => $current->map(function ($m) use ($posted) {
            $p = $posted->get($m['key']);

            return $p ? array_merge($m, ['enabled' => (bool) $p['enabled'], 'holder_name' => $p['holder_name'] ?? null, 'account_number' => $p['account_number'] ?? null]) : $m;
        })->all()];
    }

    private function validateCheckout(Request $request): array
    {
        $d = $request->validate([
            'min_order' => ['nullable', Money::rule()],
            'free_delivery_threshold' => ['nullable', Money::rule()],
            'tax_rate' => ['required', 'regex:/^\d{1,3}(\.\d{1,2})?$/', 'numeric', 'between:0,100'],
            'prices_include_tax' => ['boolean'],
        ]);

        return [
            'min_order_minor' => filled($d['min_order'] ?? null) ? Money::toMinor($d['min_order']) : null,
            'free_delivery_threshold_minor' => filled($d['free_delivery_threshold'] ?? null) ? Money::toMinor($d['free_delivery_threshold']) : null,
            'tax_rate_bp' => Money::toMinor($d['tax_rate']), // percent has the same 2-decimal shape: 15 -> 1500 bp
            'prices_include_tax' => $request->boolean('prices_include_tax'),
        ];
    }
}
