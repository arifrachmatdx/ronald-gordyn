<?php

namespace App\Filament\Resources\Concerns;

trait HasResourceBoardPage
{
    public function getHeaderWidgetsColumns(): int | array
    {
        return 1;
    }

    public function getSubheading(): ?string
    {
        return null;
    }
}
