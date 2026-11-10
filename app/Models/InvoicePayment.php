<?php

namespace App\Models;

class InvoicePayment extends TenantModel
{
    protected function casts(): array
    {
        return ['paid_on' => 'date', 'voided_at' => 'datetime', 'amount_cents' => 'integer', 'version' => 'integer'];
    }

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }
}
