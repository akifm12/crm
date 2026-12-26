<?php
// app/Models/ClientTransaction.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClientTransaction extends Model
{
    public const PAYMENT_METHODS = [
        'cash'              => 'Cash',
        'usd'               => 'USD',
        'uae_bank_transfer' => 'UAE bank transfer',
    ];

    public const DPMSR_THRESHOLD = 55000;

    protected $fillable = [
        'bullion_client_id', 'tenant_id', 'visit_date',
        'invoice_number', 'invoice_amount', 'transaction_type', 'payment_method',
        'notes', 'created_by',
    ];

    protected $casts = [
        'visit_date'       => 'date',
        'invoice_amount'   => 'decimal:2',
    ];

    /**
     * A DPMSR is due at AED 55,000 or more, unless it was paid by UAE bank transfer.
     * Older rows with no payment method recorded stay reportable.
     */
    public function needsDpmsr(): bool
    {
        return $this->invoice_amount >= self::DPMSR_THRESHOLD && $this->payment_method !== 'uae_bank_transfer';
    }

    public function paymentLabel(): ?string
    {
        return self::PAYMENT_METHODS[$this->payment_method] ?? null;
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(BullionClient::class, 'bullion_client_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
