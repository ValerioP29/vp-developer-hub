<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Client extends Model
{
    // La tabella conserva il nome storico: i dati della versione precedente restano validi.
    protected $table = 'tenants';

    protected $attributes = ['status' => 'active'];

    protected $fillable = ['name', 'vat_number', 'tax_code', 'email', 'phone', 'address', 'contact_name', 'status'];

    protected static function booted(): void
    {
        static::creating(fn (Client $client) => $client->slug = Str::limit(Str::slug($client->name), 80, '').'-'.Str::lower(Str::random(6)));
    }

    public function invoices()
    {
        return $this->hasMany(Invoice::class, 'tenant_id');
    }

    public function workLogs()
    {
        return $this->hasMany(WorkLog::class, 'tenant_id');
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}
