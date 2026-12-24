<?php

namespace App\Filament\Resources\Materials\Pages;

use App\Filament\Resources\Materials\MaterialResource;
use App\Models\MaterialStock;
use App\Support\MaterialCodeGenerator;
use App\Support\NumericFormInput;
use Filament\Resources\Pages\CreateRecord;

class CreateMaterial extends CreateRecord
{
    protected static string $resource = MaterialResource::class;

    /** @var array{purchase_price: float|int|string, selling_price: float|int|string, stock: int|string, minimum_stock: int|string}|null */
    protected ?array $initialStockData = null;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['code'] = MaterialCodeGenerator::build(
            categoryId: (int) $data['material_category_id'],
            middle: (string) ($data['code_middle'] ?? ''),
        );

        $this->initialStockData = [
            'purchase_price' => NumericFormInput::normalizeMoney($data['initial_purchase_price'] ?? null) ?? 0,
            'selling_price' => NumericFormInput::normalizeMoney($data['initial_selling_price'] ?? null) ?? 0,
            'stock' => NumericFormInput::normalizeDecimal($data['initial_stock'] ?? null) ?? 0,
            'minimum_stock' => NumericFormInput::normalizeDecimal($data['initial_minimum_stock'] ?? null) ?? 0,
        ];

        unset(
            $data['code_middle'],
            $data['code_sequence'],
            $data['initial_purchase_price'],
            $data['initial_selling_price'],
            $data['initial_stock'],
            $data['initial_minimum_stock'],
        );

        return $data;
    }

    protected function afterCreate(): void
    {
        if ($this->initialStockData === null) {
            return;
        }

        MaterialStock::query()->updateOrCreate(
            ['material_id' => $this->record->getKey()],
            $this->initialStockData,
        );
    }
}
