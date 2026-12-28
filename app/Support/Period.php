<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/** Rentang waktu laporan, dari awal hari pertama sampai akhir hari terakhir (WIB). */
final readonly class Period
{
    public const OPTIONS = [
        'today' => 'Hari ini',
        'week' => 'Minggu ini',
        'month' => 'Bulan ini',
        'custom' => 'Custom',
    ];

    public function __construct(
        public CarbonImmutable $start,
        public CarbonImmutable $end,
        public string $key = 'custom',
    ) {}

    public static function today(): self
    {
        return new self(CarbonImmutable::now()->startOfDay(), CarbonImmutable::now()->endOfDay(), 'today');
    }

    public static function month(?CarbonImmutable $date = null): self
    {
        $date ??= CarbonImmutable::now();

        return new self($date->startOfMonth(), $date->endOfMonth(), 'month');
    }

    public static function make(string $key, ?string $from = null, ?string $to = null): self
    {
        $now = CarbonImmutable::now();

        return match ($key) {
            'week' => new self($now->startOfWeek(), $now->endOfWeek(), 'week'),
            'month' => self::month(),
            'custom' => new self(CarbonImmutable::parse($from)->startOfDay(), CarbonImmutable::parse($to)->endOfDay()),
            default => self::today(),
        };
    }

    public function label(): string
    {
        $start = $this->start->translatedFormat('j M Y');
        $end = $this->end->translatedFormat('j M Y');

        return $start === $end ? $start : "{$start} sampai {$end}";
    }
}
