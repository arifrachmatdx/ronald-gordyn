<?php

namespace App\Filament\Resources\CustomerOrders\Pages;

use App\Filament\Resources\CustomerOrders\CustomerOrderResource;
use App\Filament\Resources\CustomerOrders\Schemas\CustomerOrderForm;
use App\Models\CustomerOrder;
use App\Support\CustomerOrderCodeGenerator;
use App\Support\CustomerOrderFlow;
use App\Support\CustomerOrderPayment;
use App\Support\CustomerOrderReceipt;
use App\Support\ActivityLogger;
use App\Support\ProductionPriceRecommendation;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class CreateCustomerOrder extends CreateRecord
{
    protected static string $resource = CustomerOrderResource::class;

    protected static ?string $title = 'Buat Pesanan Baru';

    public function getSubheading(): ?string
    {
        return 'Ikuti urutan: pelanggan → jenis pesanan → detail → pembayaran. Setelah simpan, bon langsung siap dicetak (tanpa unggah bukti).';
    }

    /** @var array<int, array<string, mixed>> */
    protected array $pendingReadyMadeItems = [];

    /** @var array<int, array<string, mixed>> */
    protected array $pendingReadyMadeAddons = [];

    /** @var array<int, array<string, mixed>> */
    protected array $pendingCustomItems = [];

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->pendingReadyMadeItems = $data['ready_made_items'] ?? [];
        $this->pendingReadyMadeAddons = $data['ready_made_addons'] ?? [];
        unset($data['ready_made_items'], $data['ready_made_addons'], $data['custom_items'], $data['payment_proof']);

        $data['code'] = CustomerOrderCodeGenerator::generate();
        $data['status'] = CustomerOrder::STATUS_PENDING;
        $data['created_by'] = Auth::id();

        if (($data['order_type'] ?? null) === CustomerOrder::TYPE_READY_MADE) {
            $data['product_name'] = null;
            $data['quantity'] = null;
            $data['window_dimensions'] = null;
            $data['recommended_unit_price'] = null;
            $data['unit_selling_price'] = null;
            $data['payment_type'] = CustomerOrder::PAYMENT_TYPE_FULL;
            $this->pendingCustomItems = [];
            $finishedTotal = collect($this->pendingReadyMadeItems)->sum(
                fn (array $item): float => (int) ($item['quantity'] ?? 0) * (\App\Support\NumericFormInput::normalizeMoney($item['unit_selling_price'] ?? null) ?? 0),
            );
            $addonTotal = collect($this->pendingReadyMadeAddons)->sum(function (array $item): float {
                $qty = \App\Support\NumericFormInput::normalizeDecimal($item['quantity'] ?? null) ?? 0;

                return $qty * (\App\Support\NumericFormInput::normalizeMoney($item['unit_selling_price'] ?? null) ?? 0);
            });
            $data['total_amount'] = round((float) $finishedTotal + (float) $addonTotal, 2);
        } else {
            $rawWindows = $data['window_dimensions'] ?? [];
            $windows = CustomerOrderForm::normalizeWindowDimensions($rawWindows);
            $count = count($windows);

            if ($count < 1) {
                throw ValidationException::withMessages([
                    'window_dimensions' => 'Langkah 3: isi lebar minimal 1 jendela.',
                ]);
            }

            foreach ($windows as $index => $window) {
                if (($window['width'] ?? 0) <= 0) {
                    throw ValidationException::withMessages([
                        "window_dimensions.{$index}.width" => 'Langkah 3: isi lebar jendela ' . ($index + 1) . '.',
                    ]);
                }

                if (($window['materials'] ?? []) === []) {
                    throw ValidationException::withMessages([
                        "window_dimensions.{$index}.materials" => 'Langkah 3: jendela ' . ($index + 1) . ' belum punya bahan. Tambah minimal 1 bahan.',
                    ]);
                }
            }

            CustomerOrderForm::assertWindowMaterialUsages($rawWindows);
            $this->pendingCustomItems = CustomerOrderForm::materialRowsFromWindows($rawWindows);

            if ($this->pendingCustomItems === []) {
                throw ValidationException::withMessages([
                    'window_dimensions' => 'Langkah 3: setiap jendela harus punya minimal satu bahan yang valid.',
                ]);
            }

            $data['window_dimensions'] = collect($windows)
                ->map(fn (array $window): array => [
                    'width' => $window['width'],
                    'height' => $window['height'],
                ])
                ->all();
            $data['quantity'] = $count;
            $flattened = CustomerOrderForm::flattenMaterialsFromWindows($windows);
            $materialCost = ProductionPriceRecommendation::fromItems($flattened);
            $data['recommended_unit_price'] = ProductionPriceRecommendation::recommendedPricePerMeter(
                $flattened,
                $data['quantity'],
            );
            $data['unit_selling_price'] = $data['recommended_unit_price'];
            $data['total_amount'] = $materialCost;
        }

        return CustomerOrderPayment::normalizeForSave($data, (float) $data['total_amount']);
    }

    protected function afterCreate(): void
    {
        try {
            if ($this->getRecord()->isReadyMade()) {
                CustomerOrderFlow::attachReadyMadeItems(
                    $this->getRecord(),
                    $this->pendingReadyMadeItems,
                    $this->pendingReadyMadeAddons,
                );
            } else {
                CustomerOrderFlow::attachCustomMaterialItems(
                    $this->getRecord(),
                    $this->pendingCustomItems,
                );
            }

            CustomerOrderPayment::recordInitialPayment(
                $this->getRecord(),
                null,
                Auth::id(),
            );

            $order = $this->getRecord()->fresh(['customer']);
            $typeLabel = $order->isReadyMade() ? 'barang jadi' : 'custom';

            ActivityLogger::log(
                ActivityLogger::ORDER_CREATED,
                "Membuat pesanan {$typeLabel} {$order->code}"
                    . ($order->customer?->name ? " untuk {$order->customer->name}" : '') . '.',
                $order,
                $order,
                [
                    'order_type' => $order->order_type,
                    'total_amount' => (float) $order->total_amount,
                ],
            );
        } catch (ValidationException $exception) {
            $this->getRecord()->delete();

            throw $exception;
        }

        $order = $this->getRecord()->fresh();
        $isDp = CustomerOrderReceipt::canPrintDownPayment($order);

        Notification::make()
            ->title('Pesanan berhasil dibuat')
            ->body($isDp
                ? 'Bon DP siap dicetak.'
                : 'Bon/resi siap dicetak.')
            ->success()
            ->actions([
                \Filament\Actions\Action::make('printReceipt')
                    ->label($isDp ? 'Cetak Bon DP' : 'Cetak Bon / Resi')
                    ->icon('heroicon-o-printer')
                    ->url($isDp
                        ? CustomerOrderReceipt::url($order, CustomerOrderReceipt::KIND_DOWN_PAYMENT)
                        : CustomerOrderReceipt::url($order))
                    ->openUrlInNewTab(),
            ])
            ->send();
    }

    protected function getRedirectUrl(): string
    {
        $order = $this->getRecord();

        if (CustomerOrderReceipt::canPrintDownPayment($order)) {
            return CustomerOrderReceipt::url($order, CustomerOrderReceipt::KIND_DOWN_PAYMENT);
        }

        if (CustomerOrderReceipt::canPrint($order)) {
            return CustomerOrderReceipt::url($order);
        }

        return CustomerOrderResource::getUrl('view', ['record' => $order]);
    }

    protected function getCreatedNotification(): ?Notification
    {
        return null;
    }
}
