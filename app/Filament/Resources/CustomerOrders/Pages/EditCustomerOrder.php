<?php

namespace App\Filament\Resources\CustomerOrders\Pages;

use App\Filament\Resources\CustomerOrders\CustomerOrderResource;
use App\Filament\Resources\CustomerOrders\Schemas\CustomerOrderForm;
use App\Models\CustomerOrder;
use App\Support\ActivityLogger;
use App\Support\CustomerOrderFlow;
use App\Support\CustomerOrderPayment;
use App\Support\ProductionPriceRecommendation;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Validation\ValidationException;

class EditCustomerOrder extends EditRecord
{
    protected static string $resource = CustomerOrderResource::class;

    /** @var array<int, array<string, mixed>> */
    protected array $pendingReadyMadeItems = [];

    /** @var array<int, array<string, mixed>> */
    protected array $pendingReadyMadeAddons = [];

    /** @var array<int, array<string, mixed>> */
    protected array $pendingCustomItems = [];

    public function mount(int | string $record): void
    {
        parent::mount($record);

        if (! $this->getRecord()->isEditable()) {
            $this->redirect($this->getResource()::getUrl('view', ['record' => $this->getRecord()]));
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        if ($this->getRecord()->isReadyMade()) {
            $data['ready_made_items'] = $this->getRecord()->items->map(fn ($item): array => [
                'finished_good_stock_id' => $item->finished_good_stock_id,
                'quantity' => $item->quantity,
                'unit_selling_price' => $item->unit_selling_price,
            ])->all();

            $this->getRecord()->loadMissing('materialItems.materialStock.material');
            $data['ready_made_addons'] = $this->getRecord()->materialItems->map(fn ($item): array => [
                'material_stock_id' => $item->material_stock_id,
                'quantity' => $item->quantity_total,
                'unit_selling_price' => $item->unit_selling_price
                    ?? $item->materialStock?->selling_price
                    ?? 0,
            ])->all();
        } else {
            $data['window_dimensions'] = CustomerOrderForm::windowsFormStateFromOrder($this->getRecord());
        }

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->pendingReadyMadeItems = $data['ready_made_items'] ?? [];
        $this->pendingReadyMadeAddons = $data['ready_made_addons'] ?? [];
        unset($data['ready_made_items'], $data['ready_made_addons'], $data['custom_items'], $data['payment_proof']);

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

        if (! $this->getRecord()->isPending()) {
            $data['payment_type'] = $this->getRecord()->payment_type;
            $data['amount_paid'] = min(
                (float) $this->getRecord()->amount_paid,
                (float) $data['total_amount'],
            );
            $data['fully_paid_at'] = $data['amount_paid'] >= (float) $data['total_amount'] && (float) $data['total_amount'] > 0
                ? ($this->getRecord()->fully_paid_at ?? now())
                : null;

            return $data;
        }

        return CustomerOrderPayment::normalizeForSave($data, (float) $data['total_amount']);
    }

    protected function afterSave(): void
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

            if ($this->getRecord()->isPending()
                && ! $this->getRecord()->orderPayments()->exists()) {
                CustomerOrderPayment::recordInitialPayment(
                    $this->getRecord(),
                    null,
                    auth()->id(),
                );
            }

            $order = $this->getRecord()->fresh();

            ActivityLogger::log(
                ActivityLogger::ORDER_UPDATED,
                "Mengubah pesanan {$order->code}.",
                $order,
                $order,
            );
        } catch (ValidationException $exception) {
            throw $exception;
        }
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
