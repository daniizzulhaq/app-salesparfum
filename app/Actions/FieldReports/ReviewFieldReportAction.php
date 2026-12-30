<?php

namespace App\Actions\FieldReports;

use App\Actions\Attendances\RecordAttendanceAction;
use App\Actions\Sales\GenerateInvoiceNumber;
use App\Models\FieldReport;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReviewFieldReportAction
{
    public function __construct(
        private readonly GenerateInvoiceNumber $invoice,
        private readonly RecordAttendanceAction $attendance,
    ) {}

    public function handle(FieldReport $report, User $owner, string $decision, ?string $note): FieldReport
    {
        abort_unless($owner->isSuperAdmin(), 403);

        return DB::transaction(function () use ($report, $owner, $decision, $note): FieldReport {
            $report = FieldReport::query()->lockForUpdate()->findOrFail($report->id);
            if ($report->status !== 'submitted') {
                throw ValidationException::withMessages(['decision' => 'Laporan ini sudah diperiksa atau belum diajukan. Muat ulang halaman.']);
            }
            $saleId = null;
            if ($decision === 'approve') {
                $date = $report->report_date->setTimeFrom(now());
                if ($report->summary['bottles'] > 0) {
                    $sale = Sale::create([
                        'invoice_no' => $this->invoice->handle($date), 'user_id' => $report->user_id, 'sold_at' => $date,
                        'buyer_name' => 'Laporan titip jual '.$report->report_date->format('d/m/Y'),
                        'payment_method' => 'cash', 'subtotal' => $report->summary['sales_total'], 'discount' => 0,
                        'total' => $report->summary['sales_total'],
                        'note' => 'Rekap laporan lapangan #'.$report->id.'. Setoran setelah tukar botol: '.$report->summary['settlement'].'.',
                    ]);
                    foreach ($report->prices as $code => $type) {
                        $row = $report->summary['types'][$code];
                        if (! $row['sold'] && ! $row['cash_qty']) {
                            continue;
                        }
                        $product = Product::query()->firstOrCreate(['field_code' => $code], ['name' => $type['product_name'], 'category' => 'lainnya', 'is_active' => true]);
                        $variant = $product->variants()->firstOrCreate(['size_ml' => $type['size']], ['price' => $type['price'], 'is_active' => true]);
                        $groups = [];
                        foreach ($report->summary['visits'] as $visit) {
                            $line = $visit['lines'][$code];
                            $unitPrice = $line['unit_price'] ?? $type['price'];
                            $groups[$unitPrice] = ($groups[$unitPrice] ?? 0) + $line['sold'];
                        }
                        $groups[$type['cash_price']] = ($groups[$type['cash_price']] ?? 0) + $row['cash_qty'];
                        foreach ($groups as $price => $qty) {
                            if ($qty > 0) {
                                $sale->items()->create(['product_variant_id' => $variant->id, 'product_name' => $type['product_name'], 'size_ml' => $type['size'], 'qty' => $qty, 'price' => $price, 'subtotal' => $qty * $price]);
                            }
                        }
                    }
                    $saleId = $sale->id;
                }
                $this->attendance->handle($report->user, $date);
            }
            $report->update([
                'status' => $decision === 'approve' ? 'approved' : 'revision',
                'review_note' => $note, 'reviewed_by' => $owner->id, 'reviewed_at' => now(), 'sale_id' => $saleId,
            ]);

            return $report;
        }, attempts: 3);
    }
}
