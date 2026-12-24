<?php

namespace App\Support;

use App\Filament\Resources\CustomerOrders\CustomerOrderResource;
use App\Models\CustomerOrder;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

class CustomerOrderReceipt
{
    public const KIND_FULL = 'full';

    public const KIND_DOWN_PAYMENT = 'dp';

    /**
     * Bon/resi lunas: hanya setelah pembayaran penuh.
     */
    public static function canPrint(CustomerOrder $order): bool
    {
        return CustomerOrderPayment::isFullyPaid($order);
    }

    /**
     * Resi DP: cicilan yang sudah bayar DP tapi belum lunas.
     */
    public static function canPrintDownPayment(CustomerOrder $order): bool
    {
        return $order->isInstallment()
            && (float) $order->amount_paid > 0
            && ! CustomerOrderPayment::isFullyPaid($order);
    }

    /**
     * Apakah user boleh membuka halaman cetak sesuai jenis dokumen.
     */
    public static function canAccess(?Authenticatable $user, CustomerOrder $order, string $kind = self::KIND_FULL): bool
    {
        if (! $user) {
            return false;
        }

        if (method_exists($user, 'hasRole') && $user->hasRole('Bagian Produksi')) {
            return false;
        }

        if (! Gate::forUser($user)->allows('view', $order)) {
            return false;
        }

        return match ($kind) {
            self::KIND_DOWN_PAYMENT => self::canPrintDownPayment($order),
            default => self::canPrint($order),
        };
    }

    public static function receiptNumber(CustomerOrder $order, string $kind = self::KIND_FULL): string
    {
        return $kind === self::KIND_DOWN_PAYMENT
            ? 'RESI-DP-' . $order->code
            : 'RESI-' . $order->code;
    }

    public static function bonNumber(CustomerOrder $order, string $kind = self::KIND_FULL): string
    {
        return $kind === self::KIND_DOWN_PAYMENT
            ? 'BON-DP-' . $order->code
            : 'BON-' . $order->code;
    }

    public static function resiNumber(CustomerOrder $order, string $kind = self::KIND_FULL): string
    {
        return self::receiptNumber($order, $kind);
    }

    public static function url(CustomerOrder $order, string $kind = self::KIND_FULL): string
    {
        if ($kind === self::KIND_DOWN_PAYMENT) {
            return route('customer-orders.receipt.dp', $order);
        }

        return route('customer-orders.receipt', $order);
    }

    /**
     * @return list<array{label: string, quantity: float|int, unit_price: float, subtotal: float, quantity_unit?: string}>
     */
    public static function lineItems(CustomerOrder $order): array
    {
        if ($order->isReadyMade()) {
            $finished = $order->items
                ->map(fn ($item): array => [
                    'label' => $item->finishedGoodStock?->product_name ?? 'Barang jadi',
                    'quantity' => (int) $item->quantity,
                    'unit_price' => (float) $item->unit_selling_price,
                    'subtotal' => (float) $item->subtotal,
                    'quantity_unit' => 'unit',
                ]);

            $addons = $order->materialItems
                ->map(function ($item): array {
                    $material = $item->materialStock?->material;
                    $unit = $material?->unit?->code ?? '';
                    $category = $material?->category?->name;
                    $name = $material?->name ?? 'Bahan tambahan';
                    $qty = (float) $item->quantity_total;
                    $unitPrice = (float) ($item->unit_selling_price ?? $item->materialStock?->selling_price ?? 0);

                    return [
                        'label' => filled($category) ? "{$category}: {$name}" : $name,
                        'quantity' => $qty,
                        'unit_price' => $unitPrice,
                        'subtotal' => round($qty * $unitPrice, 2),
                        'quantity_unit' => $unit !== '' ? $unit : 'unit',
                    ];
                });

            return $finished->concat($addons)->values()->all();
        }

        return [[
            'label' => $order->product_name ?? 'Pesanan custom',
            'quantity' => (int) $order->quantity,
            'unit_price' => (float) $order->unit_selling_price,
            'subtotal' => (float) $order->total_amount,
            'quantity_unit' => 'jendela',
        ]];
    }

    /**
     * @return Collection<int, \App\Models\OrderPayment>
     */
    public static function payments(CustomerOrder $order): Collection
    {
        return $order->orderPayments->sortBy('paid_at')->values();
    }

    public static function toHtml(CustomerOrder $order, ?string $printedBy = null, string $kind = self::KIND_FULL): string
    {
        $order->loadMissing([
            'customer',
            'createdBy',
            'items.finishedGoodStock',
            'materialItems.materialStock.material.unit',
            'materialItems.materialStock.material.category',
            'orderPayments.recordedBy',
        ]);

        $view = $kind === self::KIND_DOWN_PAYMENT
            ? 'reports.customer-order-dp-receipt'
            : 'reports.customer-order-receipt';

        return view($view, [
            'order' => $order,
            'receiptKind' => $kind,
            'receiptNumber' => self::receiptNumber($order, $kind),
            'bonNumber' => self::bonNumber($order, $kind),
            'resiNumber' => self::resiNumber($order, $kind),
            'lineItems' => self::lineItems($order),
            'payments' => self::payments($order),
            'printedAt' => now()->translatedFormat('d/m/Y H:i'),
            'printedBy' => $printedBy ?? 'Sistem',
            'amountPaid' => (float) $order->amount_paid,
            'remainingAmount' => CustomerOrderPayment::remainingAmount($order),
            'downPaymentAmount' => CustomerOrderPayment::requiredDownPayment((float) $order->total_amount),
            'returnUrl' => CustomerOrderResource::getUrl(
                'view',
                ['record' => $order],
            ),
        ])->render();
    }
}
