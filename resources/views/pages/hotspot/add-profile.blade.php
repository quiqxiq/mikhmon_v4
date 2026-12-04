<div class="row">
    <div class="col-8">
        <div class="card box-bordered">
            <div class="card-header">
                <h3><i class="fa fa-plus"></i> {{ t('_add') }} {{ t('_user_profile') }} <small id="loader" style="display: none;" ><i><i class="fa fa-circle-o-notch fa-spin"></i> Processing... </i></small></h3>
            </div>
            <div class="card-body">
                @if ($form_error !== '')
                    <div class="alert bg-danger text-white" style="margin-bottom:10px;">
                        <b><i class="fa fa-exclamation-triangle"></i> Gagal menyimpan User Profile:</b> {{ $form_error }}
                    </div>
                @endif
                @if ($load_error !== '')
                    <div class="alert bg-warning" style="margin-bottom:10px;">
                        <b><i class="fa fa-exclamation-triangle"></i> Sebagian data router gagal dimuat:</b> {{ $load_error }}
                    </div>
                @endif
                <form autocomplete="off" method="post" action="">
                    <div>
                        <a class="btn bg-warning" href="./?hotspot=user-profiles&session={{ $session }}"> <i class="fa fa-close btn-mrg"></i> {{ t('_close') }}</a>
                        <button type="submit" name="save" class="btn bg-primary btn-mrg" ><i class="fa fa-save btn-mrg"></i> {{ t('_save') }}</button>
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
