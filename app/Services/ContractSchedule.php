<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ContractSchedule
{
    public static function validate(?int $weeklyMinutes, ?array $schedule, string $model): void
    {
        Validator::make(['schedule' => $schedule], [
            'schedule' => 'nullable|array:1,2,3,4,5,6,7',
            'schedule.*' => 'nullable|integer|min:0|max:1440',
        ])->validate();
        $total = array_sum($schedule ?? []);
        if (($weeklyMinutes && ($weeklyMinutes < 1 || $weeklyMinutes > 10080 || $total !== $weeklyMinutes || $model === 'payg')) || (! $weeklyMinutes && $total > 0)) {
            throw ValidationException::withMessages(['weekly_minutes' => 'Il monte settimanale deve coincidere con la somma dei giorni (massimo 168 ore); non è disponibile a consuntivo.']);
        }
    }

    public static function monthlyMinutes(CarbonImmutable $month, array $schedule): int
    {
        $total = 0;
        for ($day = $month; $day->month === $month->month; $day = $day->addDay()) {
            $total += (int) ($schedule[$day->isoWeekday()] ?? 0);
        }

        return $total;
    }

    public static function packages(array $packages): array
    {
        Validator::make(['extra_packages' => $packages], ['extra_packages' => 'array|max:10', 'extra_packages.*' => 'array'])->validate();
        $packages = array_values(array_filter($packages, fn ($p) => is_array($p) && ! empty(array_filter($p, fn ($v) => $v !== null && $v !== ''))));
        Validator::make(['extra_packages' => $packages], [
            'extra_packages' => 'array|max:10',
            'extra_packages.*' => 'array:name,minutes,price_cents',
            'extra_packages.*.name' => 'required|string|max:180',
            'extra_packages.*.minutes' => 'required|integer|min:1|max:100000',
            'extra_packages.*.price_cents' => 'required|integer|min:1|max:100000000',
        ])->validate();

        return array_map(fn ($p) => ['name' => $p['name'], 'minutes' => (int) $p['minutes'], 'price_cents' => (int) $p['price_cents']], $packages);
    }

    public static function packagesFromForm(array $packages): array
    {
        Validator::make(['extra_packages' => $packages], [
            'extra_packages' => 'array|max:10',
            'extra_packages.*' => 'array:name,minutes,price',
        ])->validate();
        $packages = array_values(array_filter($packages, fn ($p) => ! empty(array_filter($p, fn ($v) => $v !== null && $v !== ''))));
        Validator::make(['extra_packages' => $packages], [
            'extra_packages.*.name' => 'required|string|max:180',
            'extra_packages.*.minutes' => 'required|integer|min:1|max:100000',
            'extra_packages.*.price' => 'required|regex:/^\d+(\.\d{1,2})?$/|numeric|min:0.01|max:1000000',
        ])->validate();

        return self::packages(array_map(fn ($p) => ['name' => $p['name'], 'minutes' => $p['minutes'], 'price_cents' => Invoicing::cents((string) $p['price'])], $packages));
    }
}
