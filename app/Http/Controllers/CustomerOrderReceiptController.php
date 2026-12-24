<?php

namespace App\Http\Controllers;

use App\Models\CustomerOrder;
use App\Support\CustomerOrderReceipt;
use Illuminate\Http\Response;

class CustomerOrderReceiptController extends Controller
{
    /** Menampilkan bon/resi lunas pesanan. */
    public function full(CustomerOrder $customerOrder): Response
    {
        return $this->render($customerOrder, CustomerOrderReceipt::KIND_FULL);
    }

    /** Menampilkan resi khusus uang muka (DP). */
    public function downPayment(CustomerOrder $customerOrder): Response
    {
        return $this->render($customerOrder, CustomerOrderReceipt::KIND_DOWN_PAYMENT);
    }

    protected function render(CustomerOrder $customerOrder, string $kind): Response
    {
        abort_unless(
            CustomerOrderReceipt::canAccess(auth()->user(), $customerOrder, $kind),
            403,
            $kind === CustomerOrderReceipt::KIND_DOWN_PAYMENT
                ? 'Resi DP hanya tersedia untuk pesanan cicilan yang sudah membayar DP dan belum lunas.'
                : 'Bon/resi lunas hanya tersedia setelah pembayaran penuh.',
        );

        $html = CustomerOrderReceipt::toHtml($customerOrder, auth()->user()?->name, $kind);

        return response($html, 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
        ]);
    }
}
