{{--
    Single sample voucher shown by the voucher template editor preview
    (opened as voucher/vpreview.php?...). Cards are rendered by
    App\Services\Voucher\VoucherTemplateRenderer from voucher/template*.php.
--}}
@include('pages.voucher.partials.voucher-list', ['vouchers' => $vouchers ?? []])
