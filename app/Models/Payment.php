<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\PaymentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * A course payment (FR-12), made through the SSLCommerz sandbox or the demo payment.
 * trx_id is SSLCommerz's bank transaction ID; no card or mobile banking details are ever stored.
 */
class Payment extends Model
{
    /** @use HasFactory<PaymentFactory> */
    use HasFactory;

    /** Checkout opened, waiting for the student to confirm or cancel. */
    public const STATUS_PENDING = 'pending';

    /** Confirmed: the enrollment is now active. */
    public const STATUS_SUCCESS = 'success';

    /** Cancelled by the student: the enrollment stays pending and they can try again. */
    public const STATUS_FAILED = 'failed';

    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_SUCCESS,
        self::STATUS_FAILED,
    ];

    protected $fillable = [
        'user_id',
        'course_id',
        'amount',
        'trx_id',
        'order_ref',
        'status',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isSuccessful(): bool
    {
        return $this->status === self::STATUS_SUCCESS;
    }

    /**
     * The invoice number is the order reference with an INV prefix: ORD-20270101-PB0JEH becomes INV-20270101-PB0JEH.
     */
    public function invoiceNumber(): string
    {
        return 'INV-'.Str::after($this->order_ref, 'ORD-');
    }

    /**
     * A successful payment is not changed again, so its last update is the moment it was paid.
     */
    public function paidAt(): ?CarbonInterface
    {
        return $this->isSuccessful() ? $this->updated_at : null;
    }

    /**
     * Demo payments get a TRX… code from StudyCove; every other transaction ID comes from SSLCommerz.
     */
    public function paymentMethodLabel(): string
    {
        return str_starts_with((string) $this->trx_id, 'TRX') ? 'Demo payment' : 'SSLCommerz';
    }

    public function formattedAmount(): string
    {
        return self::formatTaka((float) $this->amount);
    }

    /**
     * Show an amount in taka, with paisa only when there are any: ৳1,500 or ৳1,499.50.
     */
    public static function formatTaka(float $amount): string
    {
        return '৳'.number_format($amount, fmod($amount, 1.0) === 0.0 ? 0 : 2);
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_SUCCESS => 'Successful',
            self::STATUS_FAILED => 'Failed',
            default => 'Pending',
        };
    }

    /**
     * Bootstrap colour for the status badge.
     */
    public function statusColor(): string
    {
        return match ($this->status) {
            self::STATUS_SUCCESS => 'success',
            self::STATUS_FAILED => 'danger',
            default => 'warning',
        };
    }
}
