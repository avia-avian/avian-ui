<?php

declare(strict_types=1);

namespace AvianUi\AvianUi\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static \AvianUi\AvianUi\AvianUi toast(string $message, string $variant = 'success', ?string $title = null, ?int $duration = null, bool $now = false)
 * @method static list<array{variant: string, message: string, title: string|null, duration?: int}> flashedToasts()
 *
 * @see \AvianUi\AvianUi\AvianUi
 */
class AvianUi extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \AvianUi\AvianUi\AvianUi::class;
    }
}
