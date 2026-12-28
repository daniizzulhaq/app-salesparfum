<?php

namespace App\Actions\Sales;

use App\Actions\Attendances\RecordAttendanceAction;
use App\Enums\PaymentMethod;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CreateSaleAction
{
    public function __construct(
        private readonly BuildSaleItems $buildItems,
        private readonly GenerateInvoiceNumber $generateInvoiceNumber,
        private readonly RecordAttendanceAction $recordAttendance,
    ) {}

    /** @param array<string, mixed> $data Data tervalidasi dari SaveSaleRequest. */
    public function handle(User $seller, array $data): Sale
    {
        return DB::transaction(function () use ($seller, $data): Sale {
            $items = $this->buildItems->handle($data['items']);
            $soldAt = now();

            $sale = Sale::create([
                ...$this->buildItems->totals($items, (int) ($data['discount'] ?? 0)),
                'invoice_no' => $this->generateInvoiceNumber->handle($soldAt),
                'user_id' => $seller->id,
                'sold_at' => $soldAt,
                'buyer_name' => $data['buyer_name'] ?? null,
                'buyer_phone' => $data['buyer_phone'] ?? null,
                'payment_method' => PaymentMethod::from($data['payment_method']),
                'note' => $data['note'] ?? null,
            ]);

            $sale->items()->saveMany($items);
            $this->recordAttendance->handle($seller, $soldAt);

            return $sale;
        }, attempts: 3);
    }
}
