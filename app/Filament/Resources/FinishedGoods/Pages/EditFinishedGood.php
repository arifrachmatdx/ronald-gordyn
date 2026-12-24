<?php

namespace App\Filament\Resources\FinishedGoods\Pages;

use App\Filament\Resources\FinishedGoods\FinishedGoodResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditFinishedGood extends EditRecord
{
    protected static string $resource = FinishedGoodResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
