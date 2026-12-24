<?php

namespace App\Filament\Resources\Materials\Pages;

use App\Filament\Resources\Materials\MaterialResource;
use App\Support\MaterialCodeGenerator;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditMaterial extends EditRecord
{
    protected static string $resource = MaterialResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $parsed = MaterialCodeGenerator::parse(
            (string) $this->getRecord()->code,
            (int) $this->getRecord()->material_category_id,
        );

        $data['code_middle'] = $parsed['middle'] ?? null;
        $data['code_sequence'] = $parsed['sequence'] ?? null;
        $data['id'] = $this->getRecord()->id;

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $record = $this->getRecord();
        $parsed = MaterialCodeGenerator::parse(
            (string) $record->code,
            (int) $record->material_category_id,
        );

        $sequence = (int) $record->material_category_id === (int) $data['material_category_id']
            ? ($parsed['sequence'] ?? null)
            : null;

        $data['code'] = MaterialCodeGenerator::build(
            categoryId: (int) $data['material_category_id'],
            middle: (string) ($data['code_middle'] ?? ''),
            sequence: $sequence,
            ignoreMaterialId: $record->id,
        );

        unset($data['code_middle'], $data['code_sequence'], $data['id']);

        return $data;
    }
}
