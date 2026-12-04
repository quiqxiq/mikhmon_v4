{{--
    Voucher cards list. $vouchers holds complete card HTML produced by the
    legacy voucher/template*.php includes (app-generated helper markup), so it
    is printed unescaped; every value inside those cards is escaped by
    VoucherTemplateRenderer before the include.
--}}
<div id="mm-voucher-list">
    @foreach (($vouchers ?? []) as $voucher)
        {!! $voucher !!}
    @endforeach
</div>
