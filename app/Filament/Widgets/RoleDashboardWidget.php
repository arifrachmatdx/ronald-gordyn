<?php

namespace App\Filament\Widgets;

/**
 * Papan ringkasan dashboard per role: kartu angka + tip langkah berikutnya.
 */
abstract class RoleDashboardWidget extends ResourceBoardWidget
{
    protected string $view = 'filament.widgets.role-dashboard';

    protected static ?int $sort = -2;

    protected ?string $pollingInterval = '5s';

    /** Tip singkat di bawah kartu — apa yang sebaiknya dilakukan sekarang. */
    abstract protected function getBoardTip(): string;

    public function getTip(): string
    {
        return $this->getBoardTip();
    }
}
