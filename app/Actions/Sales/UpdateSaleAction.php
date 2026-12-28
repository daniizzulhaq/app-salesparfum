<?php

namespace App\Actions\Sales;

use App\Enums\PaymentMethod;
use App\Models\Sale;
use Illuminate\Support\Facades\DB;

class UpdateSaleAction
{
    public function __construct(private readonly BuildSaleItems $buildItems) {}

    /** @param array<string, mixed> $data Data tervalidasi dari SaveSaleRequest. */
    public function handle(Sale $sale, array $data): Sale
    {
        return DB::transaction(function () use ($sale, $data): Sale {
            $sale = Sale::query()->lockForUpdate()->findOrFail($sale->id);
            $items = $this->buildItems->handle($data['items'], $sale);

            $sale->update([
                ...$this->buildItems->totals($items, (int) ($data['discount'] ?? 0)),
                'buyer_name' => $data['buyer_name'] ?? null,
                'buyer_phone' => $data['buyer_phone'] ?? null,
                'payment_method' => PaymentMethod::from($data['payment_method']),
                'note' => $data['note'] ?? null,
            ]);

            $sale->items()->delete();
            $sale->items()->saveMany($items);

            return $sale;
        }, attempts: 3);
    }
}
