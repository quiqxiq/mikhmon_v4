{{--
    Printable voucher sheet. Each card is HTML rendered by
    App\Services\Voucher\VoucherTemplateRenderer from the user-editable
    voucher/template*.php files (application/template output, not request data).
--}}
@include('pages.voucher.partials.voucher-list', ['vouchers' => $vouchers ?? []])
