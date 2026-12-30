<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $table = 'invoice_payments';

    protected $fillable = ['tenant_id', 'invoice_id', 'amount_cents', 'paid_on', 'request_key'];

    protected function casts(): array
    {
        return ['paid_on' => 'date', 'voided_at' => 'datetime', 'amount_cents' => 'integer'];
    }
}
