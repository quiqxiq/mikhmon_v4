<div class="row">
    <div class="col-8">
        <div class="card box-bordered">
            <div class="card-header">
                <h3><i class="fa fa-user-plus"></i> {{ t('_add_user') }} <small id="loader" style="display: none;"><i><i class="fa fa-circle-o-notch fa-spin"></i> {{ t('_processing') }}</i></small></h3>
            </div>
            <div class="card-body">
                <form autocomplete="off" method="post" action="">
                    <div>
                        <a class="btn bg-warning" href="{{ $close_url }}"><i class="fa fa-close"></i> {{ t('_close') }}</a>
                        <button type="submit" onclick="loader()" class="btn bg-primary" name="save"><i class="fa fa-save"></i> {{ t('_save') }}</button>
                    </div>
                    <table class="table">
                        <tr>
                            <td class="align-middle">Server</td>
                            <td>
                                <select class="form-control" name="server" required="1">
                                    <option>all</option>
                                    @foreach ($servers as $server)
                                        <option>{{ $server }}</option>
                                    @endforeach
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <td class="align-middle">{{ t('_name') }}</td>
                            <td><input class="form-control" type="text" autocomplete="off" name="name" value="" required="1" autofocus></td>
                        </tr>
                        <tr>
                            <td class="align-middle">{{ t('_password') }}</td>
                            <td>
                                <div class="input-group">
                                    <div class="input-group-11 col-box-10">
                                        <input class="group-item group-item-l" id="passUser" type="password" name="pass" autocomplete="new-password" value="" required="1">
                                    </div>
                                    <div class="input-group-1 col-box-2">
                                        <div class="group-item group-item-r pd-2p5 text-center">
                                            <input title="Show/Hide Password" type="checkbox" onclick="PassUser()">
                                        </div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td class="align-middle">{{ t('_profile') }}</td>
                            <td>
                                <select class="form-control" onchange="GetVP();" id="uprof" name="profile" required="1">
                                    @foreach ($profiles as $profile)
                                        <option>{{ $profile }}</option>
                                    @endforeach
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <td class="align-middle">{{ t('_time_limit') }}</td>
                            <td><input class="form-control" type="text" autocomplete="off" name="timelimit" value=""></td>
                        </tr>
                        <tr>
                            <td class="align-middle">{{ t('_data_limit') }}</td>
                            <td>
                                <div class="input-group">
                                    <div class="input-group-10 col-box-9">
                                        <input class="group-item group-item-l" type="number" min="0" max="9999" name="datalimit" value="">
                                    </div>
                                    <div class="input-group-2 col-box-3">
                                        <select style="padding:4.2px;" class="group-item group-item-r" name="mbgb" required="1">
                                            <option value="1048576">MB</option>
                                            <option value="1073741824">GB</option>
                                        </select>
                                    </div>
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td class="align-middle">{{ t('_comment') }}</td>
                            <td><input class="form-control" type="text" title="No special characters" id="comment" autocomplete="off" name="comment" value=""></td>
                        </tr>
                        <tr>
                            <td colspan="4" class="align-middle" id="GetValidPrice"></td>
                        </tr>
                    </table>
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
                <table>
                    <tr>
                        <td colspan="2">
                            <p style="padding:0px 5px;">{!! t('_format_time_limit') !!}</p>
                            <p style="padding:0px 5px;">{!! t('_details_add_user') !!}</p>
                        </td>
                    </tr>
                </table>
            </div>
        </div>
    </div>
</div>
<script>
    function PassUser() {
        var input = document.getElementById('passUser');
        if (!input) { return; }
        input.type = input.type === 'password' ? 'text' : 'password';
    }

    function GetVP() {
        var prof = document.getElementById('uprof').value;
        $('#GetValidPrice').load('./process/getvalidprice.php?name=' + encodeURIComponent(prof) + '&session=' + encodeURIComponent({!! json_encode($session, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}) + ' #getdata');
    }
</script>
@if ($show_disable_sci && $disable_sci !== '')
    {!! $disable_sci !!}
@endif
