<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Enums;

enum PricingStatus: string
{
    case Priced = 'priced';
    case Unpriced = 'unpriced';
    case MissingUsage = 'missing_usage';

    public function label(): string
    {
        return match ($this) {
            self::Priced => 'Priced',
            self::Unpriced => 'Unpriced',
            self::MissingUsage => 'Missing usage',
        };
    }
}
