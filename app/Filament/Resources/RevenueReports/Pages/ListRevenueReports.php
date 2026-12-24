<?php

namespace App\Filament\Resources\RevenueReports\Pages;

use App\Filament\Resources\RevenueReports\RevenueReportResource;
use App\Filament\Resources\RevenueReports\Widgets\RevenueReportOverview;
use App\Support\RevenueReport;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Exceptions\Halt;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;
use App\Filament\Resources\Concerns\HasResourceBoardPage;

class ListRevenueReports extends ListRecords
{
    use HasResourceBoardPage;
    protected static string $resource = RevenueReportResource::class;

    protected static ?string $title = 'Laporan Omzet';

    public function mount(): void
    {
        parent::mount();

        $default = RevenueReport::defaultPeriod();

        if ($default && blank(data_get($this->tableFilters, 'period.period'))) {
            $this->tableFilters['period'] = ['period' => $default];
        }
    }

    public function getSubheading(): ?string
    {
        if (RevenueReport::availablePeriodOptions() === []) {
            return 'Belum ada data pembayaran. Filter dan unduhan laporan akan tersedia setelah ada transaksi.';
        }

        return 'Pantau dan unduh laporan omzet berdasarkan pembayaran yang benar-benar diterima dari pelanggan.';
    }

    protected function getHeaderActions(): array
    {
        if (RevenueReport::availablePeriodOptions() === []) {
            return [];
        }

        return [
            Action::make('downloadReport')
                ->label('Unduh Laporan')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('success')
                ->modalHeading('Unduh Laporan Omzet')
                ->modalDescription('Pilih periode dan format laporan yang ingin diunduh.')
                ->modalSubmitActionLabel('Unduh Sekarang')
                ->form([
                    Select::make('period')
                        ->label('Periode Laporan')
                        ->options(fn (): array => RevenueReport::availablePeriodOptions())
                        ->default(fn (): ?string => data_get($this->tableFilters, 'period.period')
                            ?? RevenueReport::defaultPeriod())
                        ->required()
                        ->native(false)
                        ->helperText('Hanya periode yang sudah memiliki data pembayaran yang ditampilkan.'),
                    Select::make('format')
                        ->label('Format File')
                        ->options([
                            'html' => 'Laporan HTML (bisa dicetak / simpan PDF)',
                            'csv' => 'Excel / CSV (untuk analisis data)',
                        ])
                        ->default('html')
                        ->required()
                        ->native(false),
                ])
                ->action(function (array $data): StreamedResponse {
                    $period = $data['period'];

                    if (! RevenueReport::hasDataForPeriod($period)) {
                        Notification::make()
                            ->title('Periode tidak tersedia')
                            ->body('Belum ada data pembayaran pada periode yang dipilih.')
                            ->warning()
                            ->send();

                        throw new Halt;
                    }

                    return $data['format'] === 'csv'
                        ? $this->downloadCsv($period)
                        : $this->downloadHtml($period);
                }),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        if (RevenueReport::availablePeriodOptions() === []) {
            return [];
        }

        return [
            RevenueReportOverview::class,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function resolvePeriodFilters(?string $period = null): array
    {
        if ($period !== null) {
            return ['period' => $period];
        }

        return $this->tableFilters['period'] ?? (
            ($default = RevenueReport::defaultPeriod())
                ? ['period' => $default]
                : []
        );
    }

    protected function downloadCsv(?string $period = null): StreamedResponse
    {
        [$payments, $periodLabel, $summary] = $this->buildReportData($period);

        if ($payments->isEmpty()) {
            Notification::make()
                ->title('Tidak ada data')
                ->body('Belum ada pembayaran pada periode ini.')
                ->warning()
                ->send();

            throw new Halt;
        }

        $slug = $period ?? ($this->resolvePeriodFilters()['period'] ?? 'laporan');
        $filename = 'omzet-' . $slug . '-' . now()->format('Y-m-d-His') . '.csv';

        return response()->streamDownload(function () use ($payments, $periodLabel, $summary): void {
            echo "\xEF\xBB\xBF";
            echo RevenueReport::toCsv($payments, $periodLabel, $summary, Auth::user()?->name);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    protected function downloadHtml(?string $period = null): StreamedResponse
    {
        [$payments, $periodLabel, $summary] = $this->buildReportData($period);

        if ($payments->isEmpty()) {
            Notification::make()
                ->title('Tidak ada data')
                ->body('Belum ada pembayaran pada periode ini.')
                ->warning()
                ->send();

            throw new Halt;
        }

        $slug = $period ?? ($this->resolvePeriodFilters()['period'] ?? 'laporan');
        $filename = 'omzet-' . $slug . '-' . now()->format('Y-m-d-His') . '.html';

        return response()->streamDownload(function () use ($payments, $periodLabel, $summary): void {
            echo RevenueReport::toHtml($payments, $periodLabel, $summary, Auth::user()?->name);
        }, $filename, [
            'Content-Type' => 'text/html; charset=UTF-8',
        ]);
    }

    /**
     * @return array{0: \Illuminate\Support\Collection, 1: string, 2: array<string, mixed>}
     */
    protected function buildReportData(?string $period = null): array
    {
        $periodData = $this->resolvePeriodFilters($period);
        $activePeriod = $periodData['period'] ?? RevenueReport::defaultPeriod() ?? RevenueReport::PERIOD_THIS_MONTH;

        $payments = RevenueReport::paymentsForFilters($periodData);
        $summary = RevenueReport::summarize($payments);
        $periodLabel = RevenueReport::periodLabel($activePeriod);

        return [$payments, $periodLabel, $summary];
    }
}
