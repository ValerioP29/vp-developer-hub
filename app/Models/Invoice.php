<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    public const KINDS = [
        'agency' => 'Agenzia web',
        'maintenance' => 'Manutenzione',
        'development' => 'Sviluppo una tantum',
    ];

    public const RECURRING = ['agency', 'maintenance'];

    protected $fillable = ['tenant_id', 'kind', 'number', 'issued_on', 'due_on', 'total_cents', 'description', 'admin_notes', 'series'];

    protected function casts(): array
    {
        return ['issued_on' => 'date', 'due_on' => 'date', 'total_cents' => 'integer'];
    }

    protected static function booted(): void
    {
        static::saving(function (Invoice $invoice) {
            $invoice->number = trim((string) $invoice->number) ?: null;
            $invoice->number_key = $invoice->number === null ? null : mb_strtolower($invoice->number);
            $invoice->issue_year = $invoice->issued_on->year;
        });
    }

    public function client()
    {
        return $this->belongsTo(Client::class, 'tenant_id');
    }

    /** Soltanto gli incassi validi: quelli annullati restano nel database ma non contano. */
    public function payments()
    {
        return $this->hasMany(Payment::class)->whereNull('voided_at')->orderBy('paid_on')->orderBy('id');
    }

    public function isRecurring(): bool
    {
        return in_array($this->kind, self::RECURRING, true);
    }

    public function kindLabel(): string
    {
        return self::KINDS[$this->kind] ?? $this->kind;
    }

    public function collectedCents(): int
    {
        return (int) $this->payments->sum('amount_cents');
    }

    public function remainingCents(): int
    {
        return $this->total_cents - $this->collectedCents();
    }

    public function expectedOn(): CarbonInterface
    {
        return $this->due_on ?? $this->issued_on;
    }

    public function status(): string
    {
        return match (true) {
            $this->remainingCents() <= 0 => 'paid',
            $this->expectedOn()->toDateString() < hub_today()->toDateString() => 'overdue',
            $this->collectedCents() > 0 => 'partial',
            default => 'open',
        };
    }

    public function statusLabel(): string
    {
        return ['paid' => 'Incassata', 'overdue' => 'Scaduta', 'partial' => 'Acconto', 'open' => 'Da incassare'][$this->status()];
    }
}
