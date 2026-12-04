<div class="row">
    <div class="col-12">
        <div class="card box-bordered">
            <div class="card-header">
                <h3><i class="fa fa-plus"></i> Add PPP Secrets <small id="loader" style="display: none;"><i><i class='fa fa-circle-o-notch fa-spin'></i> Processing... </i></small></h3>
            </div>
            <div class="card-body">
                @if ($form_error !== '')
                    <div class="alert bg-danger text-white" style="margin-bottom:10px;">
                        <b><i class="fa fa-exclamation-triangle"></i> Gagal menyimpan PPP Secret:</b> {{ $form_error }}
                    </div>
                @endif
                @if ($load_error !== '')
                    <div class="alert bg-warning" style="margin-bottom:10px;">
                        <b><i class="fa fa-exclamation-triangle"></i> Sebagian data router gagal dimuat:</b> {{ $load_error }}
                    </div>
                @endif
                @include('pages.ppp.partials.secret-form')
            </div>
        </div>
    </div>
</div>
@include('pages.ppp.partials.rem-space-script')
