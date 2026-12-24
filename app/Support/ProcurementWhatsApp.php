<?php

namespace App\Support;

use App\Models\ProcurementReport;

class ProcurementWhatsApp
{
    /** Menyusun teks pesan WhatsApp pemesanan bahan untuk laporan pengadaan. */
    public static function buildMessage(ProcurementReport $report): string
    {
        $material = $report->stockProcurement?->materialStock?->material;
        $unit = $material?->unit?->code ?? '';
        $supplier = $report->supplier;
        $contactName = filled($supplier?->contact_person)
            ? $supplier->contact_person
            : ($supplier?->name ?? 'Bapak/Ibu');

        $lines = [
            "Halo {$contactName},",
            '',
            'Kami dari Ronald Gordyn ingin memesan bahan berikut:',
            "• Bahan: {$material?->name} ({$material?->code})",
            "• Jumlah: {$report->quantity} {$unit}",
            "• No. Laporan: {$report->code}",
        ];

        if (filled($report->notes)) {
            $lines[] = "• Catatan: {$report->notes}";
        }

        $lines[] = '';
        $lines[] = 'Mohon konfirmasi ketersediaan dan harga. Terima kasih.';

        return implode("\n", $lines);
    }

    /** Membuat URL WhatsApp dengan pesan pemesanan bahan, atau null jika nomor supplier tidak valid. */
    public static function url(ProcurementReport $report): ?string
    {
        $phone = self::normalizePhone($report->supplier?->phone);

        if (blank($phone)) {
            return null;
        }

        return 'https://wa.me/' . $phone . '?text=' . urlencode(self::buildMessage($report));
    }

    /** Menormalkan nomor telepon ke format internasional Indonesia (62...) untuk WhatsApp. */
    public static function normalizePhone(?string $phone): ?string
    {
        if (blank($phone)) {
            return null;
        }

        $digits = preg_replace('/\D/', '', $phone);

        if (blank($digits)) {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            return '62' . substr($digits, 1);
        }

        if (str_starts_with($digits, '62')) {
            return $digits;
        }

        return $digits;
    }
}
