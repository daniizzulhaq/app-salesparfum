<?php

namespace App\Enums;

enum ProductCategory: string
{
    case Floral = 'floral';
    case Woody = 'woody';
    case Fresh = 'fresh';
    case Oriental = 'oriental';
    case Gourmand = 'gourmand';
    case Lainnya = 'lainnya';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return array_combine(array_column(self::cases(), 'value'), array_map(fn (self $case) => $case->label(), self::cases()));
    }
}
