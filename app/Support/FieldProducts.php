<?php

namespace App\Support;

use App\Models\Product;

final class FieldProducts
{
    /** Harga titip jual dan cash mengikuti MASTER SO yang diberikan owner. */
    public const TYPES = [
        'R8' => ['name' => 'Roll on 8 ML', 'product_name' => 'Roll on (R8)', 'size' => 8, 'price' => 7000, 'cash_price' => 5000],
        'SP20' => ['name' => 'Spray 20 ML', 'product_name' => 'Spray (SP20)', 'size' => 20, 'price' => 12000, 'cash_price' => 10000],
        'SP30' => ['name' => 'Spray 30 ML', 'product_name' => 'Spray (SP30)', 'size' => 30, 'price' => 20000, 'cash_price' => 15000],
    ];

    public const BOTTLE_CREDIT = 2000;

    public const PRICE_LIMITS = [
        'R8' => ['min' => 7000, 'max' => 8000],
        'SP20' => ['min' => 12000, 'max' => 15000],
        'SP30' => ['min' => 20000, 'max' => 22000],
    ];

    public const FORMAT_VERSION = 2027;

    public const MAX_VISITS = 30;

    public static function supports(string $code, string $field): bool
    {
        return match ($field) {
            'bonus' => $code === 'R8',
            'refill', 'empty_return' => $code !== 'R8',
            default => true,
        };
    }

    public static function visitFields(string $code): array
    {
        return ['store_qty', 'sold', 'drop', $code === 'R8' ? 'bonus' : 'refill'];
    }

    public static function normalizePayload(array $payload): array
    {
        foreach (array_keys(self::TYPES) as $code) {
            $payload['stocks'][$code] = array_map('intval', array_intersect_key($payload['stocks'][$code], array_flip(['initial', 'full_return', 'extra', 'cash_qty'])));
        }
        foreach ($payload['visits'] as &$visit) {
            foreach (array_keys(self::TYPES) as $code) {
                $visit['lines'][$code] = array_map('intval', array_intersect_key($visit['lines'][$code], array_flip([...self::visitFields($code), 'unit_price'])));
            }
        }

        return $payload;
    }

    public static function prices(): array
    {
        $types = self::TYPES;
        foreach (Product::query()->whereIn('field_code', array_keys($types))->with('variants')->get() as $product) {
            $code = $product->field_code;
            $variant = $product->variants->firstWhere('size_ml', $types[$code]['size']);
            if ($variant) {
                $types[$code]['price'] = $variant->price;
                $types[$code]['cash_price'] = $variant->cash_price ?? $types[$code]['cash_price'];
                $types[$code]['product_name'] = $product->name;
            }
        }

        return $types;
    }

    public static function emptyPayload(): array
    {
        $stocks = [];
        foreach (self::TYPES as $code => $type) {
            $stocks[$code] = ['initial' => 0, 'full_return' => 0, 'extra' => 0, 'cash_qty' => 0];
        }

        return ['date' => today()->toDateString(), 'stocks' => $stocks, 'visits' => [self::emptyVisit()], 'memo' => ''];
    }

    public static function emptyVisit(): array
    {
        $lines = [];
        foreach (array_keys(self::TYPES) as $code) {
            $lines[$code] = array_fill_keys(self::visitFields($code), 0);
        }

        return [
            'store_name' => '', 'note_no' => '', 'visit_type' => 'existing',
            'lines' => $lines,
        ];
    }
}
