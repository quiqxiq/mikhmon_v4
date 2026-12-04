<div class="row">
    <div class="col-8">
        <div class="card">
            <div class="card-header">
                <h3><i class="fa fa-edit"></i> Edit PPP Secret </h3>
            </div>
            <div class="card-body">
                @if ($not_found)
                    <div class="alert bg-danger text-white" style="margin-bottom:10px;">
                        <b><i class="fa fa-exclamation-triangle"></i> Secrets not found</b>
                    </div>
                @endif
                @if ($load_error !== '')
                    <div class="alert bg-danger text-white" style="margin-bottom:10px;">
                        <b><i class="fa fa-exclamation-triangle"></i> Gagal memuat detail secret:</b> {{ $load_error }}
                    </div>
                @endif
                @if ($form_error !== '')
                    <div class="alert bg-danger text-white" style="margin-bottom:10px;">
                        <b><i class="fa fa-exclamation-triangle"></i> Gagal menyimpan PPP Secret:</b> {{ $form_error }}
                    </div>
                @endif
                @if (! $not_found && $load_error === '')
                    @include('pages.ppp.partials.secret-form')
                @endif
            </div>
        </div>
    </div>
</div>
@include('pages.ppp.partials.rem-space-script')
