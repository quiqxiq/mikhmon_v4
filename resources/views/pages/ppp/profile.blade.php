<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h3><i class="fa fa-edit"></i> Edit PPP Profiles </h3>
            </div>
            <div class="card-body">
                @if ($not_found)
                    <div class="alert bg-danger text-white" style="margin-bottom:10px;">
                        <b><i class="fa fa-exclamation-triangle"></i> User Profile not found</b>
                    </div>
                @endif
                @if ($load_error !== '')
                    <div class="alert bg-danger text-white" style="margin-bottom:10px;">
                        <b><i class="fa fa-exclamation-triangle"></i> Gagal memuat detail profile:</b> {{ $load_error }}
                    </div>
                @endif
                @if ($form_error !== '')
                    <div class="alert bg-danger text-white" style="margin-bottom:10px;">
                        <b><i class="fa fa-exclamation-triangle"></i> Gagal menyimpan PPP Profile:</b> {{ $form_error }}
                    </div>
                @endif
                @if (! $not_found && $load_error === '')
                    <form autocomplete="off" method="post" action="">
                        <div>
                            <a class="btn bg-warning" href="{{ $close_url }}"> <i class="fa fa-close"></i> {{ t('_close') }}</a>
                            <button type="submit" name="save" class="btn bg-primary"><i class="fa fa-save"></i> {{ t('_save') }}</button>
                        </div>
                        @include('pages.ppp.partials.profile-form')
                    </form>
                @endif
            </div>
        </div>
    </div>
</div>
@include('pages.ppp.partials.profile-scripts')
