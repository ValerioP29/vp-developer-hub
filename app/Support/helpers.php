<?php

use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

function hub_today(): CarbonImmutable
{
    return CarbonImmutable::now(config('hub.timezone'))->startOfDay();
}

function hub_money(int $cents): string
{
    return number_format($cents / 100, 2, ',', '.').' €';
}

/** Valore per i campi importo: 1500,50 */
function hub_amount(int $cents): string
{
    return number_format($cents / 100, 2, ',', '');
}

/** Accetta 1500 · 1500,50 · 1500.50 · 1.500 · 1.500,50 */
function hub_cents(?string $value, string $field): int
{
    $value = str_replace(['€', ' ', "\u{a0}"], '', (string) $value);
    if (str_contains($value, ',') || preg_match('/^\d{1,3}(\.\d{3})+$/', $value)) {
        $value = str_replace(',', '.', str_replace('.', '', $value));
    }
    if (! preg_match('/^\d{1,8}(\.\d{1,2})?$/', $value) || (float) $value <= 0) {
        throw ValidationException::withMessages([$field => 'Inserisci un importo valido, per esempio 1.500,00.']);
    }
    [$whole, $decimal] = array_pad(explode('.', $value, 2), 2, '');

    return (int) $whole * 100 + (int) str_pad($decimal, 2, '0');
}

function hub_hours(?int $minutes): string
{
    return $minutes ? intdiv($minutes, 60).'h'.($minutes % 60 ? ' '.($minutes % 60).'m' : '') : '—';
}

function hub_percent(float $ratio): string
{
    return number_format($ratio * 100, 0, ',', '.').'%';
}
