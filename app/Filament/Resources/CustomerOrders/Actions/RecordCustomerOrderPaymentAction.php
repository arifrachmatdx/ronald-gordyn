<?php

namespace App\Filament\Resources\CustomerOrders\Actions;

use App\Models\CustomerOrder;
use App\Support\CustomerOrderAccess;
use App\Support\CustomerOrderPayment;
use App\Support\CustomerOrderReceipt;
use App\Support\ProductionPriceRecommendation;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class RecordCustomerOrderPaymentAction
{
    /** Aksi Filament untuk mencatat pelunasan cicilan (tanpa unggah bukti). */
    public static function make(): Action
    {
        return Action::make('recordPayment')
            ->label('Catat Pelunasan')
            ->icon('heroicon-o-banknotes')
            ->color('success')
            ->visible(function (Action $action): bool {
                $record = $action->getRecord();

                return $record instanceof CustomerOrder
                    && CustomerOrderAccess::canManage(Auth::user())
                    && $record->hasOutstandingPayment()
                    && $record->status !== CustomerOrder::STATUS_CANCELLED;
            })
            ->modalHeading('Catat Pelunasan')
            ->modalDescription(function (Action $action): string {
                /** @var CustomerOrder $record */
                $record = $action->getRecord();

                return 'Sisa pembayaran: ' . ProductionPriceRecommendation::formatRupiah($record->remaining_amount)
                    . '. Setelah dicatat, langsung cetak bon pelunasan (tanpa unggah bukti).';
            })
            ->modalSubmitActionLabel('Catat & Cetak Bon')
            ->schema(function (Action $action): array {
                /** @var CustomerOrder $record */
                $record = $action->getRecord();

                return [
                    Placeholder::make('payment_amount_display')
                        ->label('Jumlah Pelunasan')
                        ->content(ProductionPriceRecommendation::formatRupiah($record->remaining_amount))
                        ->helperText('Jumlah mengikuti sisa tagihan.'),
                    Hidden::make('payment_amount')
                        ->default($record->remaining_amount)
                        ->dehydrated(),
                    Textarea::make('notes')
                        ->label('Catatan')
                        ->rows(2)
                        ->helperText('Opsional.'),
                ];
            })
            ->action(function (Action $action, array $data): void {
                /** @var CustomerOrder $record */
                $record = $action->getRecord();

                try {
                    CustomerOrderPayment::recordPayment(
                        $record,
                        (float) $data['payment_amount'],
                        null,
                        Auth::id(),
                        $data['notes'] ?? null,
                    );

                    $fresh = $record->fresh();

                    $notification = Notification::make()
                        ->title('Pelunasan berhasil dicatat')
                        ->success();

                    if (CustomerOrderPayment::isFullyPaid($fresh)) {
                        $notification
                            ->body('Pesanan sudah lunas. Bon/resi siap dicetak.')
                            ->actions([
                                \Filament\Actions\Action::make('printReceipt')
                                    ->label('Cetak Bon / Resi')
                                    ->icon('heroicon-o-printer')
                                    ->url(CustomerOrderReceipt::url($fresh))
                                    ->openUrlInNewTab(),
                            ]);
                    } else {
                        $notification->body('Sisa: ' . ProductionPriceRecommendation::formatRupiah($fresh->remaining_amount));
                    }

                    $notification->send();
                } catch (ValidationException $exception) {
                    Notification::make()
                        ->title('Gagal mencatat pembayaran')
                        ->body(collect($exception->errors())->flatten()->first())
                        ->danger()
                        ->send();
                }
            });
    }
}
