<div class="row">
    <div class="col-8">
        <div class="card">
            <div class="card-header">
                <h3><i class="fa fa-edit"></i> {{ t('_edit') }} {{ t('_user_profile') }} {{ $profile['name'] }}</h3>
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
                        <b><i class="fa fa-exclamation-triangle"></i> Gagal menyimpan User Profile:</b> {{ $form_error }}
                    </div>
                @endif
                <form autocomplete="off" method="post" action="">
                    <div>
                        <a class="btn bg-warning" href="./?hotspot=user-profiles&session={{ $session }}"> <i class="fa fa-close"></i> {{ t('_close') }}</a>
                        <button type="submit" name="save" class="btn bg-primary" ><i class="fa fa-save"></i> {{ t('_save') }}</button>
                    </div>
                    @include('pages.hotspot.partials.profile-form')
                </form>
            </div>
        </div>
    </div>
    <div class="col-4">
        <div class="card">
            <div class="card-header">
                <h3><i class="fa fa-book"></i> {{ t('_readme') }}</h3>
            </div>
            <div class="card-body">
                <table class="table">
                    <tr>
                        <td colspan="2">
                            <p style="padding:0px 5px;">
                                {{ t('_details_user_profile') }}
                            </p>
                            <p style="padding:0px 5px;">
                                {{ t('_format_validity') }}
                            </p>
                        </td>
                    </tr>
                </table>
            </div>
        </div>
    </div>
</div>
@include('pages.hotspot.partials.rem-space-script')
