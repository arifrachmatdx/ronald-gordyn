<?php

namespace App\Support;

use App\Models\CustomerOrder;
use App\Models\OrderPayment;
use Illuminate\Validation\ValidationException;

class CustomerOrderPayment
{
    public const INSTALLMENT_DOWN_PAYMENT_RATE = 0.5;

    public const PROOF_DIRECTORY = 'payment-proofs';

    /**
     * Menghitung jumlah uang muka yang wajib dibayar untuk pembayaran cicilan.
     */
    public static function requiredDownPayment(float $totalAmount): float
    {
        return round($totalAmount * self::INSTALLMENT_DOWN_PAYMENT_RATE, 2);
    }

    /**
     * Menghitung sisa pembayaran pesanan setelah dikurangi jumlah yang sudah dibayar.
     */
    public static function remainingAmount(CustomerOrder $order): float
    {
        return max(0, round((float) $order->total_amount - (float) $order->amount_paid, 2));
    }

    /**
     * Mengecek apakah pesanan sudah lunas dibayar sepenuhnya.
     */
    public static function isFullyPaid(CustomerOrder $order): bool
    {
        return self::remainingAmount($order) <= 0 && (float) $order->total_amount > 0;
    }

    /**
     * Menormalkan data pembayaran awal sesuai jenis pembayaran (lunas atau cicilan).
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function normalizeForSave(array $data, float $totalAmount): array
    {
        $paymentType = $data['payment_type'] ?? CustomerOrder::PAYMENT_TYPE_FULL;

        if (($data['order_type'] ?? null) === CustomerOrder::TYPE_READY_MADE) {
            $paymentType = CustomerOrder::PAYMENT_TYPE_FULL;
            $data['payment_type'] = CustomerOrder::PAYMENT_TYPE_FULL;
        }

        if ($paymentType === CustomerOrder::PAYMENT_TYPE_FULL) {
            $data['amount_paid'] = round($totalAmount, 2);
            $data['fully_paid_at'] = $totalAmount > 0 ? now() : null;

            return $data;
        }

        $data['amount_paid'] = self::requiredDownPayment($totalAmount);
        $data['fully_paid_at'] = null;

        return $data;
    }

    /**
     * Mengekstrak path bukti pembayaran dari berbagai format input unggahan.
     */
    public static function normalizeProofPath(mixed $proof): ?string
    {
        if (is_array($proof)) {
            $first = reset($proof);

            return is_string($first) ? $first : null;
        }

        return filled($proof) ? (string) $proof : null;
    }

    /**
     * Mencatat pembayaran awal (lunas atau uang muka). Bukti opsional.
     */
    public static function recordInitialPayment(CustomerOrder $order, ?string $proofPath, ?int $recordedBy): void
    {
        $kind = $order->payment_type === CustomerOrder::PAYMENT_TYPE_FULL
            ? OrderPayment::KIND_FULL
            : OrderPayment::KIND_DOWN_PAYMENT;

        $amount = $kind === OrderPayment::KIND_FULL
            ? (float) $order->total_amount
            : self::requiredDownPayment((float) $order->total_amount);

        OrderPayment::query()->create([
            'customer_order_id' => $order->id,
            'payment_kind' => $kind,
            'amount' => $amount,
            'proof_path' => filled($proofPath) ? $proofPath : null,
            'recorded_by' => $recordedBy,
            'paid_at' => now(),
        ]);

        $kindLabel = $kind === OrderPayment::KIND_FULL ? 'lunas' : 'DP';

        ActivityLogger::log(
            ActivityLogger::ORDER_PAYMENT,
            "Mencatat pembayaran {$kindLabel} "
                . ProductionPriceRecommendation::formatRupiah($amount)
                . " untuk pesanan {$order->code}.",
            $order,
            $order,
            [
                'payment_kind' => $kind,
                'amount' => $amount,
            ],
            $recordedBy,
        );
    }

    /**
     * Mencatat pembayaran cicilan/pelunasan dan memperbarui status pelunasan pesanan. Bukti opsional.
     */
    public static function recordPayment(CustomerOrder $order, float $paymentAmount, ?string $proofPath, ?int $recordedBy, ?string $notes = null): void
    {
        $remaining = self::remainingAmount($order);

        if ($paymentAmount <= 0) {
            throw ValidationException::withMessages([
                'payment_amount' => 'Jumlah pembayaran harus lebih dari 0.',
            ]);
        }

        if ($paymentAmount > $remaining) {
            throw ValidationException::withMessages([
                'payment_amount' => 'Jumlah melebihi sisa pembayaran: '
                    . ProductionPriceRecommendation::formatRupiah($remaining),
            ]);
        }

        OrderPayment::query()->create([
            'customer_order_id' => $order->id,
            'payment_kind' => OrderPayment::KIND_INSTALLMENT,
            'amount' => round($paymentAmount, 2),
            'proof_path' => filled($proofPath) ? $proofPath : null,
            'notes' => $notes,
            'recorded_by' => $recordedBy,
            'paid_at' => now(),
        ]);

        $newAmountPaid = round((float) $order->amount_paid + $paymentAmount, 2);

        $order->update([
            'amount_paid' => $newAmountPaid,
            'fully_paid_at' => $newAmountPaid >= (float) $order->total_amount ? now() : null,
        ]);

        ActivityLogger::log(
            ActivityLogger::ORDER_PAYMENT,
            'Mencatat cicilan/pelunasan '
                . ProductionPriceRecommendation::formatRupiah($paymentAmount)
                . " untuk pesanan {$order->code}.",
            $order,
            $order,
            [
                'payment_kind' => OrderPayment::KIND_INSTALLMENT,
                'amount' => round($paymentAmount, 2),
            ],
            $recordedBy,
        );
    }
}
