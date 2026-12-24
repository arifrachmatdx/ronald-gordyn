<?php

namespace App\Support;

use App\Models\CustomerOrder;

class CustomerOrderWhatsApp
{
    /** Menyusun teks pesan WhatsApp pemberitahuan pesanan siap diambil/selesai. */
    public static function buildMessage(CustomerOrder $order): string
    {
        $customer = $order->customer;
        $name = filled($customer?->name) ? $customer->name : 'Bapak/Ibu';

        $lines = [
            "Halo {$name},",
            '',
            'Kami dari PD Ronald Gordyn ingin menginformasikan:',
            "• No. Pesanan: {$order->code}",
            '• Pesanan custom Anda sudah selesai dikerjakan.',
            '• Barang siap diambil / diantar sesuai kesepakatan.',
        ];

        if (filled($order->product_name)) {
            $lines[] = "• Produk: {$order->product_name}";
        }

        $lines[] = '';
        $lines[] = 'Terima kasih.';

        return implode("\n", $lines);
    }

    /** Membuat URL WhatsApp ke nomor pelanggan, atau null jika nomor tidak valid. */
    public static function url(CustomerOrder $order): ?string
    {
        $phone = self::normalizePhone($order->customer?->phone);

        if (blank($phone)) {
            return null;
        }

        return 'https://wa.me/' . $phone . '?text=' . urlencode(self::buildMessage($order));
    }

    /** Menentukan apakah tombol WhatsApp boleh ditampilkan (hanya pesanan custom yang sudah selesai). */
    public static function canContact(CustomerOrder $order): bool
    {
        return $order->isCustom()
            && $order->status === CustomerOrder::STATUS_COMPLETED;
    }

    /** Menormalkan nomor telepon ke format internasional Indonesia (62...). */
    public static function normalizePhone(?string $phone): ?string
    {
        return ProcurementWhatsApp::normalizePhone($phone);
    }
}
