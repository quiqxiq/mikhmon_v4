@if ($print_script !== '')
    {!! $print_script !!}
@endif

@if ($error !== '')
    <div class="pd-10">
        <div class="bg-danger pd-10"><i class="fa fa-exclamation-triangle"></i> {{ $error }}</div>
        <p></p>
        <a class="btn bg-warning" href="{{ $back_url }}"> <i class="fa fa-close"></i> {{ t('_close') }}</a>
    </div>
@else
    <div class="pd-10" style="text-align:center;">
        <a class="btn bg-secondary" title="Print" href="{{ $print_links['default'] }}" target="_blank"> <i class="fa fa-print"></i> {{ t('_print_default') }}</a>
        <a class="btn bg-danger" title="Print QR" href="{{ $print_links['qr'] }}" target="_blank"> <i class="fa fa-qrcode"></i> {{ t('_print_qr') }}</a>
        <a class="btn bg-info" title="Print Small" href="{{ $print_links['small'] }}" target="_blank"> <i class="fa fa-print"></i> {{ t('_print_small') }}</a>
        <a class="btn bg-green" title="Print New" href="{{ $print_links['new'] }}" target="_blank"> <i class="fa fa-print"></i> {{ t('_print_new') }}</a>
    </div>

    <script>
        window.mmQuickUserConfig = {
            user: {!! json_encode($user_param, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!},
            qr: {!! json_encode($qr, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!},
            session: {!! json_encode($session, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}
        };

        $(document).ready(function () {
            var w = window.innerWidth;
            if (w < 800) {
                sendToQuickPrinterChrome();
            } else if (w > 800) {
                window.open('./voucher/print.php?user=' + encodeURIComponent(window.mmQuickUserConfig.user)
                    + '&qr=' + encodeURIComponent(window.mmQuickUserConfig.qr)
                    + '&session=' + encodeURIComponent(window.mmQuickUserConfig.session), '_blank', 'width=310,height=450').print();
            }
        });
    </script>
@endif
