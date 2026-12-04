<div class="row">
    @if ($error !== '')
        <div class="col-12">
            <div class="bg-danger pd-10"><i class="fa fa-exclamation-triangle"></i> {{ $error }}</div>
        </div>
    @endif

    <div class="col-8">
        <div class="card box-bordered">
            <div class="card-header">
                <h3>
                    <i class="fa fa-user-plus"></i> {{ t('_generate_user') }}
                    <small id="loader" style="display: none;">
                        <i><i class="fa fa-circle-o-notch fa-spin"></i> {{ t('_processing') }}</i>
                    </small>
                </h3>
            </div>
            <div class="card-body">
                @include('pages.hotspot.partials.generate-form')
            </div>
        </div>
    </div>

    <div class="col-4">
        @include('pages.hotspot.partials.generate-last')
    </div>

    <script>
        // get valid & price
        function GetVP() {
            var prof = document.getElementById('uprof').value;
            var session = {!! json_encode($session, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!};
            $('#GetValidPrice').load('./process/getvalidprice.php?name=' + encodeURIComponent(prof)
                + '&session=' + encodeURIComponent(session) + ' #getdata');
        }
    </script>
</div>
