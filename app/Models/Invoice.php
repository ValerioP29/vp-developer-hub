<?php

namespace App\Models;

class Invoice extends TenantModel
{
    protected $hidden = ['admin_notes', 'correction_reason'];

    protected function casts(): array
    {
        return ['issued_on' => 'date', 'due_on' => 'date', 'total_cents' => 'integer', 'version' => 'integer'];
    }

    public function summary()
    {
        return $this->belongsTo(Summary::class);
    }

    public function payments()
    {
        return $this->hasMany(InvoicePayment::class);
    }

    public function collectedCents(): int
    {
        return (int) (array_key_exists('payments_sum_amount_cents', $this->getAttributes()) ? $this->payments_sum_amount_cents : $this->payments()->whereNull('voided_at')->sum('amount_cents'));
    }

    public function remainingCents(): int
    {
        return $this->total_cents - $this->collectedCents();
    }

    public function paymentStatus(): string
    {
        return $this->remainingCents() === 0 ? 'paid' : ($this->collectedCents() > 0 ? 'partial' : 'unpaid');
    }

    public function overdue(): bool
    {
        return $this->remainingCents() > 0 && $this->due_on && $this->due_on->toDateString() < now(config('hub.timezone'))->toDateString();
    }

    public static function numberKey(string $number): string
    {
        return mb_strtolower(trim($number));
    }
}
