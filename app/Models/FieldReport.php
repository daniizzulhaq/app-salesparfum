<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FieldReport extends Model
{
    protected $fillable = [
        'user_id', 'report_date', 'status', 'payload', 'prices', 'bottle_credit_rate', 'summary',
        'review_note', 'reviewed_by', 'sale_id', 'submitted_at', 'reviewed_at', 'format_version',
    ];

    protected $attributes = ['format_version' => 2027];

    protected function casts(): array
    {
        return [
            'user_id' => 'integer', 'reviewed_by' => 'integer', 'sale_id' => 'integer', 'bottle_credit_rate' => 'integer',
            'payload' => 'array', 'prices' => 'array', 'summary' => 'array', 'format_version' => 'integer',
            'submitted_at' => 'datetime', 'reviewed_at' => 'datetime',
        ];
    }

    protected function reportDate(): Attribute
    {
        return Attribute::make(
            get: fn (string $value): CarbonImmutable => CarbonImmutable::parse($value),
            set: fn ($value): string => CarbonImmutable::parse($value)->toDateString(),
        );
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function editable(): bool
    {
        return in_array($this->status, ['draft', 'revision'], true);
    }

    public function bonusYearToDate(): int
    {
        $previous = self::query()->where('user_id', $this->user_id)->where('status', 'approved')
            ->where('report_date', '>=', $this->report_date->startOfYear()->toDateString())
            ->where('report_date', '<=', $this->report_date->toDateString())
            ->whereKeyNot($this->id)->get(['summary'])
            ->sum(fn (self $report): int => (int) ($report->summary['types']['R8']['bonus'] ?? 0));

        return (int) $previous + (int) ($this->summary['types']['R8']['bonus'] ?? 0);
    }

    public function statusLabel(): string
    {
        return ['draft' => 'Draf', 'submitted' => 'Menunggu owner', 'revision' => 'Perlu perbaikan', 'approved' => 'Disetujui'][$this->status];
    }

    public function statusTone(): string
    {
        return ['draft' => 'muted', 'submitted' => 'amber', 'revision' => 'rose', 'approved' => 'sage'][$this->status];
    }
}
