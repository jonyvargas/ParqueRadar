<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class Payment extends Model
{
    use HasUuids;

    protected $table = 'payments';

    protected $primaryKey = 'id';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'order_id',
        'provider',
        'status',
        'payment_method',
        'mp_preference_id',
        'mp_payment_id',
        'mp_merchant_order_id',
        'qr_code_base64',
        'pix_copia_cola',
        'paid_at',
        'refunded_at',
        'raw_response',
        'webhook_payload',
    ];

    protected $casts = [
        'paid_at' => 'datetime',
        'refunded_at' => 'datetime',
        'raw_response' => 'array',
        'webhook_payload' => 'array',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function isApproved(): bool
    {
        return $this->status === 'APROVADO';
    }

    public function isRefunded(): bool
    {
        return $this->status === 'ESTORNADO';
    }
}
