<div class="row">
    <div class="col-4">
        <div class="card box-bordered">
            <div class="card-header">
                <h3>
                    <i class="fa fa-ticket"></i> {{ $title }}
                    <small id="loader" style="display: none;">
                        <i><i class="fa fa-circle-o-notch fa-spin"></i> {{ t('_processing') }}</i>
                    </small>
                </h3>
            </div>
            <div class="card-body">
                @include('pages.hotspot.partials.quick-print-form')
            </div>
        </div>
    </div>

    <div class="col-8">
        @include('pages.hotspot.partials.quick-print-table')
    </div>

    <script>
        // get valid & price
        function GetVP() {
            var prof = document.getElementById('uprof').value;
            var url = './process/getvalidprice.php?name=';
            var session = '&session=' + encodeURIComponent({!! json_encode($session, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!});
            var getvalidprice = url + encodeURIComponent(prof) + session;
            $('#GetValidPrice').load(getvalidprice);
        }
    </script>
</div>
