<?php

namespace App\Filament\Resources\FinishedGoodRestocks\Actions;

use App\Models\FinishedGoodRestockReport;
use App\Models\FinishedGoodRestock;
use App\Support\FinishedGoodRestockMaterialFlow;
use App\Support\FinishedGoodRestockRecommendation;
use App\Support\FinishedGoodRestockReportCodeGenerator;
use App\Support\ActivityLogger;
use App\Support\NumericFormInput;
use App\Support\PanelAccess;
use Filament\Actions\Action;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class SubmitFinishedGoodRestockReportAction
{
    /** Aksi Filament untuk mengajukan laporan restock barang jadi ke owner. */
    public static function make(): Action
    {
        return Action::make('submitReport')
            ->label('Ajukan Laporan')
            ->icon('heroicon-o-document-plus')
            ->modalHeading('Ajukan Laporan Restock')
            ->modalDescription('Isi jumlah produksi yang dibutuhkan. Laporan akan dikirim ke menu Laporan Restock Barang Jadi untuk disetujui.')
            ->modalSubmitActionLabel('Kirim Laporan')
            ->visible(function (Action $action): bool {
                $record = $action->getRecord();

                return $record instanceof FinishedGoodRestock
                    && $record->canSubmitReport()
                    && (PanelAccess::isPegawai() || PanelAccess::isBagianProduksi());
            })
            ->schema(function (Action $action): array {
                /** @var FinishedGoodRestock $record */
                $record = $action->getRecord();
                $recommended = FinishedGoodRestockRecommendation::forRestock($record);
                $defaultPrice = (float) ($record->finishedGoodStock?->unit_selling_price ?? 0);

                return [
                    TextInput::make('quantity')
                        ->label('Jumlah Produksi')
                        ->default($recommended)
                        ->required()
                        ->positiveInteger()
                        ->suffix('unit')
                        ->live()
                        ->helperText("Terisi otomatis dari rekomendasi sistem ({$recommended} unit). Ubah jika perlu."),
                    View::make('filament.components.material-shortage-alert')
                        ->viewData(function (Get $get) use ($record, $recommended): array {
                            return [
                                'shortfalls' => FinishedGoodRestockMaterialFlow::shortfalls(
                                    $record,
                                    max(1, (int) ($get('quantity') ?: $recommended)),
                                ),
                            ];
                        })
                        ->key(fn (Get $get): string => 'fg-shortage-' . md5(json_encode([$get('quantity')]))),
                    TextInput::make('unit_selling_price')
                        ->label('Harga Jual per Unit')
                        ->default($defaultPrice)
                        ->required()
                        ->nonNegativeMoney()
                        ->prefix('Rp')
                        ->live(),
                    Placeholder::make('total_selling_price')
                        ->label('Total Harga Jual')
                        ->content(function (Get $get): string {
                            $quantity = max(0, (int) ($get('quantity') ?: 0));
                            $price = max(0, NumericFormInput::normalizeMoney($get('unit_selling_price')) ?? 0);
                            $total = $quantity * $price;

                            if ($quantity === 0 || $price === 0) {
                                return 'Masukkan jumlah dan harga untuk melihat total.';
                            }

                            return 'Rp ' . number_format($total, 0, ',', '.')
                                . ' (' . number_format($price, 0, ',', '.') . " × {$quantity} unit)";
                        }),
                    Textarea::make('notes')
                        ->label('Catatan')
                        ->rows(3),
                ];
            })
            ->action(function (Action $action, array $data): void {
                /** @var FinishedGoodRestock $record */
                $record = $action->getRecord();

                if (! $record->canSubmitReport()) {
                    Notification::make()
                        ->title('Laporan sudah diajukan')
                        ->body('Restock ini sudah memiliki laporan aktif atau tidak dapat diajukan lagi.')
                        ->warning()
                        ->send();

                    return;
                }

                $recommended = FinishedGoodRestockRecommendation::forRestock($record);
                $quantity = (int) $data['quantity'];

                try {
                    FinishedGoodRestockMaterialFlow::ensureHasComposition($record);
                    FinishedGoodRestockMaterialFlow::validateAvailability($record, $quantity);
                } catch (ValidationException $exception) {
                    $message = collect($exception->errors())->flatten()->first()
                        ?? 'Stok bahan tidak mencukupi. Restock bahan terlebih dahulu.';

                    Notification::make()
                        ->title('Stok bahan tidak mencukupi')
                        ->body($message)
                        ->danger()
                        ->persistent()
                        ->send();

                    return;
                }

                $report = FinishedGoodRestockReport::query()->create([
                    'code' => FinishedGoodRestockReportCodeGenerator::generate(),
                    'type' => FinishedGoodRestockReport::TYPE_REQUEST,
                    'finished_good_restock_id' => $record->id,
                    'recommended_quantity' => $recommended,
                    'quantity' => $quantity,
                    'unit_selling_price' => NumericFormInput::normalizeMoney($data['unit_selling_price']) ?? 0,
                    'status' => FinishedGoodRestockReport::STATUS_PENDING,
                    'notes' => $data['notes'] ?? null,
                    'submitted_by' => Auth::id(),
                ]);

                $record->update(['rejection_reason' => null]);

                ActivityLogger::logRestock(
                    ActivityLogger::RESTOCK_SUBMITTED,
                    $report,
                    "Pengajuan restock {$report->code} dikirim ({$quantity} unit).",
                );

                Notification::make()
                    ->title('Laporan restock diajukan')
                    ->body("Laporan {$report->code} menunggu persetujuan di menu Laporan Restock Barang Jadi.")
                    ->success()
                    ->send();
            });
    }
}
