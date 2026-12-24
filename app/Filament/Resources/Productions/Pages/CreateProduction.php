<?php

namespace App\Filament\Resources\Productions\Pages;

use App\Filament\Resources\FinishedGoodRestocks\FinishedGoodRestockResource;
use App\Filament\Resources\Productions\ProductionResource;
use App\Models\FinishedGoodRestock;
use App\Models\FinishedGoodStock;
use App\Models\Production;
use App\Support\MaterialStockAvailability;
use App\Support\NumericFormInput;
use App\Support\ActivityLogger;
use App\Support\ProductionCodeGenerator;
use App\Support\ProductionFlow;
use App\Support\ProductionPriceRecommendation;
use App\Support\RoleNotifier;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class CreateProduction extends CreateRecord
{
    protected static string $resource = ProductionResource::class;

    protected static ?string $title = 'Ajukan Produksi Baru';

    /** @var array<int, array<string, mixed>> */
    protected array $pendingItems = [];

    protected ?int $pendingRestockId = null;

    protected bool $isRestockProduction = false;

    public function mount(): void
    {
        parent::mount();

        $restockId = request()->integer('finished_good_restock_id');

        if ($restockId < 1) {
            return;
        }

        $restock = FinishedGoodRestock::query()
            ->with('finishedGoodStock')
            ->find($restockId);

        if (! $restock?->canStartProduction()) {
            return;
        }

        $referenceItems = ProductionFlow::referenceItemsForFinishedGoodStock(
            $restock->finished_good_stock_id,
        );

        if ($referenceItems === []) {
            Notification::make()
                ->title('Komposisi bahan tidak ditemukan')
                ->body('Barang jadi ini belum pernah diproduksi. Buat produksi awal terlebih dahulu dari menu Produksi Barang Jadi.')
                ->danger()
                ->send();

            $this->redirect(FinishedGoodRestockResource::getUrl('index'));

            return;
        }

        $this->pendingRestockId = $restock->id;
        $this->pendingItems = $referenceItems;
        $this->isRestockProduction = true;

        static::$title = 'Proses Restock Barang Jadi';

        $sharedQty = NumericFormInput::normalizeDecimal($referenceItems[0]['quantity_per_unit'] ?? null);

        $this->form->fill([
            'is_restock_production' => true,
            'product_name' => $restock->finishedGoodStock?->product_name,
            'quantity' => $restock->quantity_needed,
            'quantity_per_unit' => $sharedQty,
            'unit_selling_price' => $restock->unit_selling_price
                ?? $restock->finishedGoodStock?->unit_selling_price,
            'items' => $referenceItems,
            'recommended_unit_price' => ProductionPriceRecommendation::fromItems($referenceItems),
        ]);
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (! $this->isRestockProduction) {
            $sharedQty = NumericFormInput::normalizeDecimal($data['quantity_per_unit'] ?? null) ?? 0;

            $this->pendingItems = collect($data['items'] ?? [])
                ->map(function (mixed $item) use ($sharedQty): ?array {
                    if (! is_array($item) || blank($item['material_stock_id'] ?? null)) {
                        return null;
                    }

                    return [
                        'material_stock_id' => (int) $item['material_stock_id'],
                        'quantity_per_unit' => $sharedQty,
                    ];
                })
                ->filter()
                ->values()
                ->all();
        }

        unset(
            $data['items'],
            $data['is_restock_production'],
            $data['recommended_unit_price'],
            $data['quantity_per_unit'],
        );

        $data['recommended_unit_price'] = ProductionPriceRecommendation::fromItems($this->pendingItems);
        $data['unit_selling_price'] = $this->isRestockProduction
            ? (float) ($data['unit_selling_price'] ?? $data['recommended_unit_price'])
            : $data['recommended_unit_price'];
        $data['code'] = ProductionCodeGenerator::generate();

        if ($this->pendingRestockId) {
            $restock = FinishedGoodRestock::query()
                ->with('finishedGoodStock')
                ->find($this->pendingRestockId);

            if ($restock) {
                $data['finished_good_restock_id'] = $restock->id;
                $data['finished_good_stock_id'] = $restock->finished_good_stock_id;
            }
        } elseif (filled($data['product_name'])) {
            $stock = FinishedGoodStock::query()
                ->where('product_name', $data['product_name'])
                ->first();

            if ($stock) {
                $data['finished_good_stock_id'] = $stock->id;
            }
        }

        $data['status'] = Production::STATUS_PENDING;
        $data['submitted_by'] = Auth::id();

        return $data;
    }

    protected function beforeCreate(): void
    {
        $quantity = max(1, (int) ($this->data['quantity'] ?? 1));

        try {
            MaterialStockAvailability::validate($this->pendingItems, $quantity);
        } catch (ValidationException $exception) {
            $message = collect($exception->errors())->flatten()->first()
                ?? MaterialStockAvailability::failureMessage($this->pendingItems, $quantity);

            Notification::make()
                ->title('Stok bahan tidak mencukupi')
                ->body($message)
                ->danger()
                ->persistent()
                ->send();

            throw $exception;
        }
    }

    protected function afterCreate(): void
    {
        try {
            ProductionFlow::attachPlannedItems($this->getRecord(), $this->pendingItems);
            $report = ProductionFlow::submitReport($this->getRecord(), $this->getRecord()->notes);
            ProductionFlow::approveRequestReport($report, Auth::id());
        } catch (ValidationException $exception) {
            $this->getRecord()->delete();

            Notification::make()
                ->title('Stok bahan tidak mencukupi')
                ->body(collect($exception->errors())->flatten()->first() ?? 'Periksa komposisi bahan dan stok tersedia.')
                ->danger()
                ->persistent()
                ->send();

            throw $exception;
        }

        RoleNotifier::toBagianProduksi(
            'Produksi masuk antrian',
            "{$this->getRecord()->product_name} ({$this->getRecord()->code}) siap dikerjakan.",
        );

        ActivityLogger::logProduction(
            ActivityLogger::PRODUCTION_CREATED,
            $this->getRecord(),
            "Produksi {$this->getRecord()->product_name} diajukan ({$this->getRecord()->quantity} unit).",
        );

        Notification::make()
            ->title('Produksi dikirim ke Bagian Produksi')
            ->body("Produksi {$this->getRecord()->product_name} langsung masuk antrian pengerjaan.")
            ->success()
            ->send();
    }
}
