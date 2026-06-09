<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WelcomeVoucherTransaction extends Model
{
    protected $table = 'welcome_voucher_transactions';

    protected $fillable = [
        'customer_id',
        'customer_crm_id',
        'advocado_vouchers',
        'multicommit_id',
        'advocado_response',
        'void_response',
        'void_status',
        'voided_at',
        'void_reason',
        'status',
        'error_message',
        'processed_at'
    ];

    protected $casts = [
        'advocado_vouchers' => 'array',
        'advocado_response' => 'array',
        'void_response' => 'array',
        'processed_at' => 'datetime',
        'voided_at' => 'datetime',
    ];

    /**
     * Get the customer that owns the transaction
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * Check if a customer has already received welcome vouchers
     *
     * @param int $customerId
     * @return bool
     */
    public static function hasReceivedWelcomeVouchers(int $customerId): bool
    {
        return self::where('customer_id', $customerId)
            ->where('status', 'success')
            ->exists();
    }

    /**
     * Check if a customer has a pending welcome voucher transaction
     *
     * @param int $customerId
     * @return bool
     */
    public static function hasPendingWelcomeVouchers(int $customerId): bool
    {
        return self::where('customer_id', $customerId)
            ->where('status', 'pending')
            ->exists();
    }

    /**
     * Get pending transaction for a customer
     *
     * @param int $customerId
     * @return WelcomeVoucherTransaction|null
     */
    public static function getPendingTransaction(int $customerId): ?self
    {
        return self::where('customer_id', $customerId)
            ->where('status', 'pending')
            ->first();
    }

    /**
     * Clean up old pending transactions (older than specified minutes)
     *
     * @param int $minutes
     * @return int Number of transactions cleaned up
     */
    public static function cleanupOldPendingTransactions(int $minutes = 5): int
    {
        $cutoffTime = now()->subMinutes($minutes);
        
        return self::where('status', 'pending')
            ->where('created_at', '<', $cutoffTime)
            ->update([
                'status' => 'failed',
                'error_message' => "Transaction timeout - exceeded {$minutes} minutes",
                'processed_at' => now()
            ]);
    }

    /**
     * Mark transaction as successful
     *
     * @param array $advocadoResponse
     * @return bool
     */
    public function markAsSuccess(array $advocadoResponse): bool
    {
        return $this->update([
            'status' => 'success',
            'advocado_response' => $advocadoResponse,
            'processed_at' => now()
        ]);
    }

    /**
     * Mark transaction as failed
     *
     * @param string $errorMessage
     * @param array|null $advocadoResponse
     * @return bool
     */
    public function markAsFailed(string $errorMessage, array $advocadoResponse = null): bool
    {
        return $this->update([
            'status' => 'failed',
            'error_message' => $errorMessage,
            'advocado_response' => $advocadoResponse,
            'processed_at' => now()
        ]);
    }

    /**
     * Mark transaction as voided
     *
     * @param array $advocadoResponse
     * @param string|null $reason
     * @return bool
     */
    public function markAsVoided(array $advocadoResponse, string $reason = null): bool
    {
        // Enhance the response with additional metadata
        $enhancedResponse = array_merge($advocadoResponse, [
            'void_metadata' => [
                'voided_at' => now()->toISOString(),
                'reason' => $reason,
                'void_type' => 'manual_void'
            ]
        ]);

        return $this->update([
            'status' => 'voided',
            'advocado_response' => $enhancedResponse,
            'void_response' => $advocadoResponse,
            'void_status' => 'success',
            'voided_at' => now(),
            'void_reason' => $reason,
            'processed_at' => now()
        ]);
    }

    /**
     * Mark transaction as void failed
     *
     * @param array $voidResponse
     * @param string|null $reason
     * @return bool
     */
    public function markVoidFailed(array $voidResponse, string $reason = null): bool
    {
        return $this->update([
            'void_response' => $voidResponse,
            'void_status' => 'failed',
            'void_reason' => $reason,
            'processed_at' => now()
        ]);
    }

    /**
     * Mark transaction as void exception
     *
     * @param array $voidResponse
     * @param string|null $reason
     * @return bool
     */
    public function markVoidException(array $voidResponse, string $reason = null): bool
    {
        return $this->update([
            'void_response' => $voidResponse,
            'void_status' => 'exception',
            'void_reason' => $reason,
            'processed_at' => now()
        ]);
    }

    /**
     * Mark transaction as already redeemed (cannot be voided)
     *
     * @param array $voidResponse
     * @param string|null $reason
     * @return bool
     */
    public function markVoidRedeemed(array $voidResponse, string $reason = null): bool
    {
        return $this->update([
            'void_response' => $voidResponse,
            'void_status' => 'redeemed',
            'void_reason' => $reason,
            'processed_at' => now()
        ]);
    }

    /**
     * Get transactions by multicommit_id range
     *
     * @param array $multicommitIds
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public static function getByMulticommitIds(array $multicommitIds)
    {
        return self::whereIn('multicommit_id', $multicommitIds)
            ->where('status', 'success')
            ->whereNull('error_message') // Only include transactions without error messages
            ->where(function($query) {
                $query->whereNull('advocado_response')
                      ->orWhereJsonContains('advocado_response->status', 'success')
                      ->orWhereJsonContains('advocado_response->code', 200);
            })
            ->get();
    }

    /**
     * Get transactions by ID range
     *
     * @param int $startId
     * @param int $endId
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public static function getByIdRange(int $startId, int $endId)
    {
        return self::whereBetween('id', [$startId, $endId])
            ->where('status', 'success')
            ->whereNotNull('multicommit_id')
            ->whereNull('error_message') // Only include transactions without error messages
            ->where(function($query) {
                $query->whereNull('advocado_response')
                      ->orWhereJsonContains('advocado_response->status', 'success')
                      ->orWhereJsonContains('advocado_response->code', 200);
            })
            ->get();
    }

    /**
     * Get void response from the transaction
     *
     * @return array|null
     */
    public function getVoidResponse(): ?array
    {
        return $this->void_response;
    }

    /**
     * Check if transaction has been voided
     *
     * @return bool
     */
    public function isVoided(): bool
    {
        return $this->status === 'voided' && $this->void_status === 'success';
    }

    /**
     * Check if transaction void failed
     *
     * @return bool
     */
    public function isVoidFailed(): bool
    {
        return $this->void_status === 'failed';
    }

    /**
     * Check if transaction void had exception
     *
     * @return bool
     */
    public function isVoidException(): bool
    {
        return $this->void_status === 'exception';
    }

    /**
     * Check if transaction is already redeemed (cannot be voided)
     *
     * @return bool
     */
    public function isVoidRedeemed(): bool
    {
        return $this->void_status === 'redeemed';
    }

    /**
     * Get void metadata if available
     *
     * @return array|null
     */
    public function getVoidMetadata(): ?array
    {
        return $this->advocado_response['void_metadata'] ?? null;
    }

    /**
     * Get void reason
     *
     * @return string|null
     */
    public function getVoidReason(): ?string
    {
        return $this->void_reason;
    }

    /**
     * Get void status
     *
     * @return string|null
     */
    public function getVoidStatus(): ?string
    {
        return $this->void_status;
    }

}
