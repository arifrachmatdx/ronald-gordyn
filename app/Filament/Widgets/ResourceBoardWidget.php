<?php

namespace App\Filament\Widgets;

use Filament\Widgets\Concerns\CanPoll;
use Filament\Widgets\Widget;

abstract class ResourceBoardWidget extends Widget
{
    use CanPoll;

    protected string $view = 'filament.widgets.resource-board';

    protected int | string | array $columnSpan = 'full';

    protected static ?int $sort = -1;

    protected ?string $pollingInterval = '5s';

    abstract protected function getBoardTitle(): string;

    abstract protected function getBoardDescription(): string;

    /**
     * @return list<array{label: string, value: int|string, meta?: string|null, tone?: string}>
     */
    abstract protected function getBoardCards(): array;

    public function getTitle(): string
    {
        return $this->getBoardTitle();
    }

    public function getDescription(): string
    {
        return $this->getBoardDescription();
    }

    /**
     * @return list<array{label: string, value: int|string, meta: string|null, tone: string}>
     */
    public function getCards(): array
    {
        return array_map(
            function (array $card): array {
                return [
                    'label' => $card['label'],
                    'value' => $card['value'],
                    'meta' => $card['meta'] ?? null,
                    'tone' => $card['tone'] ?? 'primary',
                ];
            },
            $this->getBoardCards(),
        );
    }
}
