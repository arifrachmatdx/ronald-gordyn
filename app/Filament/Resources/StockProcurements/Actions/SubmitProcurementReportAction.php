<?php

namespace App\Filament\Resources\StockProcurements\Actions;

use App\Models\ProcurementReport;
use App\Models\StockProcurement;
use App\Models\Supplier;
use App\Support\PanelAccess;
use App\Support\ProcurementRecommendation;
use App\Support\ProcurementReportCodeGenerator;
use App\Support\NumericFormInput;
use Filament\Actions\Action;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Facades\Auth;

class SubmitProcurementReportAction
{
    /** Aksi Filament untuk mengajukan laporan pengadaan stok bahan ke owner. */
    public static function make(): Action
    {
        return Action::make('submitReport')
            ->label('Ajukan Laporan')
            ->icon('heroicon-o-document-plus')
            ->modalHeading('Ajukan Laporan Pengadaan')
            ->modalDescription('Isi jumlah pengadaan dan pilih supplier. Laporan akan dikirim ke menu Laporan Pengadaan untuk disetujui.')
            ->modalSubmitActionLabel('Kirim Laporan')
            ->visible(function (Action $action): bool {
                $record = $action->getRecord();

                return $record instanceof StockProcurement
                    && $record->canSubmitReport()
                    && (PanelAccess::isPegawai() || PanelAccess::isBagianProduksi());
            })
            ->schema(function (Action $action): array {
                /** @var StockProcurement $record */
                $record = $action->getRecord();
                $recommended = ProcurementRecommendation::forStockProcurement($record);
                $unit = $record->materialStock?->material?->unit?->code ?? '';

                return [
                    TextInput::make('quantity')
                        ->label('Jumlah Pengadaan')
                        ->default($recommended)
                        ->required()
                        ->positiveInteger()
                        ->suffix($unit)
                        ->live()
                        ->helperText("Terisi otomatis dari rekomendasi sistem ({$recommended} {$unit}). Ubah jika perlu."),
                    TextInput::make('purchase_price')
                        ->label('Harga Beli per Unit')
                        ->default((float) ($record->materialStock?->purchase_price ?? 0))
                        ->required()
                        ->nonNegativeMoney()
                        ->prefix('Rp')
                        ->live(),
                    Placeholder::make('total_purchase_price')
                        ->label('Total Harga Beli')
                        ->content(function (Get $get) use ($unit): string {
                            $quantity = max(0, (int) ($get('quantity') ?: 0));
                            $price = max(0, NumericFormInput::normalizeMoney($get('purchase_price')) ?? 0);
                            $total = $quantity * $price;

                            if ($quantity === 0 || $price === 0) {
                                return 'Masukkan jumlah dan harga untuk melihat total.';
                            }

                            $formattedPrice = number_format($price, 0, ',', '.');
                            $formattedTotal = number_format($total, 0, ',', '.');

                            return "Rp {$formattedTotal} ({$formattedPrice} × {$quantity} {$unit})";
                        }),
                    Select::make('supplier_id')
                        ->label('Supplier')
                        ->options(fn (): array => Supplier::query()
                            ->where('is_active', true)
                            ->orderBy('name')
                            ->pluck('name', 'id')
                            ->all())
                        ->searchable()
                        ->required()
                        ->native(false),
                    Textarea::make('notes')
                        ->label('Catatan')
                        ->rows(3),
                ];
            })
            ->action(function (Action $action, array $data): void {
                /** @var StockProcurement $record */
                $record = $action->getRecord();
                $recommended = ProcurementRecommendation::forStockProcurement($record);

                $report = ProcurementReport::query()->create([
                    'code' => ProcurementReportCodeGenerator::generate(),
                    'stock_procurement_id' => $record->id,
                    'supplier_id' => $data['supplier_id'],
                    'recommended_quantity' => $recommended,
                    'quantity' => (int) $data['quantity'],
                    'purchase_price' => NumericFormInput::normalizeMoney($data['purchase_price']) ?? 0,
                    'status' => ProcurementReport::STATUS_PENDING,
                    'notes' => $data['notes'] ?? null,
                    'submitted_by' => Auth::id(),
                ]);

                $record->update(['rejection_reason' => null]);

                Notification::make()
                    ->title('Laporan pengadaan diajukan')
                    ->body("Laporan {$report->code} menunggu persetujuan di menu Laporan Pengadaan.")
                    ->success()
                    ->send();
            });
    }
}
