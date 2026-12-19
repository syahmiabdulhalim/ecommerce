<?php

namespace App\Http\Requests\Admin;

use App\Rules\SalePriceBelowRegular;
use App\Support\Money;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/** Prices arrive in major units ("12.50"); prepareForValidation derives the *_minor values the rest of the app uses. */
class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('manage-catalog');
    }

    protected function prepareForValidation(): void
    {
        $variants = collect($this->input('variants', []))->map(fn ($v) => is_array($v)
            ? $v + ['price_minor' => filled($v['price'] ?? null) ? Money::toMinor($v['price']) : null]
            : $v)->all();

        $this->merge([
            'price_minor' => Money::toMinor($this->input('price')),
            'sale_price_minor' => filled($this->input('sale_price')) ? Money::toMinor($this->input('sale_price')) : null,
            'variants' => $variants,
        ]);
    }

    public function rules(): array
    {
        $money = ['regex:/^\d{1,9}(\.\d{1,2})?$/'];

        return [
            'name' => ['required', 'string', 'max:255'],
            'short_description' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:10000'],
            'sku' => ['nullable', 'string', 'max:100'],
            'unit_label' => ['nullable', 'string', 'max:100'],
            'weight_grams' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'price' => ['required', ...$money],
            'price_minor' => ['required', 'integer'],
            'sale_price' => ['nullable', ...$money],
            'sale_price_minor' => ['nullable', 'integer', new SalePriceBelowRegular],
            'sale_starts_at' => ['nullable', 'date'],
            'sale_ends_at' => ['nullable', 'date', 'after:sale_starts_at'],
            'status' => ['required', 'in:active,draft,archived'],
            'is_featured' => ['boolean'],
            'allow_preorder' => ['boolean'],
            'preorder_note' => ['nullable', 'string', 'max:255'],
            'categories' => ['array'],
            'categories.*' => ['integer'],
            'variants' => ['required', 'array', 'min:1', 'max:50'],
            'variants.*.id' => ['nullable', 'integer'],
            'variants.*.name' => ['required', 'string', 'max:255'],
            'variants.*.sku' => ['nullable', 'string', 'max:100'],
            'variants.*.price' => ['nullable', ...$money],
            'variants.*.stock' => ['required', 'integer', 'min:0', 'max:1000000'],
            'variants.*.stock_loaded' => ['required_with:variants.*.id', 'nullable', 'integer', 'min:0'],
            'variants.*.low_stock_threshold' => ['required', 'integer', 'min:0', 'max:1000000'],
            'images' => ['array', 'max:10'],
            'images.*' => ['file'], // ImageStore does the real type/size/dimension check
        ];
    }
}
