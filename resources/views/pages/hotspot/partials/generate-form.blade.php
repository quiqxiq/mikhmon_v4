<form autocomplete="off" method="post" action="">
    {!! $csrf_field !!}
    <div>
        <a class="btn bg-warning" href="{{ $close_url }}"> <i class="fa fa-close"></i> {{ t('_close') }}</a>
        <a class="btn bg-pink" title="Open User List by Profile {{ $list_profile }}" href="{{ $user_list_url }}">
            <i class="fa fa-users"></i> {{ t('_user_list') }}
        </a>
        <button type="submit" name="save" onclick="loader()" class="btn bg-primary" title="Generate User">
            <i class="fa fa-save"></i> {{ t('_generate') }}
        </button>
        <a class="btn bg-secondary" title="Print" href="{{ $print_links['default'] }}" target="_blank">
            <i class="fa fa-print"></i> {{ t('_print_default') }}
        </a>
        <a class="btn bg-danger" title="Print QR" href="{{ $print_links['qr'] }}" target="_blank">
            <i class="fa fa-qrcode"></i> {{ t('_print_qr') }}
        </a>
        <a class="btn bg-info" title="Print Small" href="{{ $print_links['small'] }}" target="_blank">
            <i class="fa fa-print"></i> {{ t('_print_small') }}
        </a>
        <a class="btn bg-green" title="Print New" href="{{ $print_links['new'] }}" target="_blank">
            <i class="fa fa-print"></i> {{ t('_print_new') }}
        </a>
    </div>
    <table class="table">
        <tr>
            <td class="align-middle">{{ t('_qty') }}</td>
            <td><div><input class="form-control " type="number" name="qty" min="1" max="500" value="1" required="1"></div></td>
        </tr>
        <tr>
            <td class="align-middle">Server</td>
            <td>
                <select class="form-control " name="server" required="1">
                    <option>all</option>
                    @foreach ($servers as $server)
                        <option>{{ $server }}</option>
                    @endforeach
                </select>
            </td>
        </tr>
        <tr>
            <td class="align-middle">{{ t('_user_mode') }}</td>
            <td>
                <select class="form-control " onchange="defUserl();" id="user" name="user" required="1">
                    <option value="up">{{ t('_user_pass') }}</option>
                    <option value="vc">{{ t('_user_user') }}</option>
                </select>
            </td>
        </tr>
        <tr>
            <td class="align-middle">{{ t('_user_length') }}</td>
            <td>
                <select class="form-control " id="userl" name="userl" required="1">
                    <option>4</option>
                    <option>3</option>
                    <option>4</option>
                    <option>5</option>
                    <option>6</option>
                    <option>7</option>
                    <option>8</option>
                </select>
            </td>
        </tr>
        <tr>
            <td class="align-middle">{{ t('_prefix') }}</td>
            <td><input class="form-control " type="text" size="6" maxlength="6" autocomplete="off" name="prefix" value=""></td>
        </tr>
        <tr>
            <td class="align-middle">{{ t('_character') }}</td>
            <td>
                <select class="form-control " name="char" required="1">
                    <option id="lower" style="display:block;" value="lower">{{ t('_random') }} abcd</option>
                    <option id="upper" style="display:block;" value="upper">{{ t('_random') }} ABCD</option>
                    <option id="upplow" style="display:block;" value="upplow">{{ t('_random') }} aBcD</option>
                    <option id="lower1" style="display:none;" value="lower">{{ t('_random') }} abcd2345</option>
                    <option id="upper1" style="display:none;" value="upper">{{ t('_random') }} ABCD2345</option>
                    <option id="upplow1" style="display:none;" value="upplow">{{ t('_random') }} aBcD2345</option>
                    <option id="mix" style="display:block;" value="mix">{{ t('_random') }} 5ab2c34d</option>
                    <option id="mix1" style="display:block;" value="mix1">{{ t('_random') }} 5AB2C34D</option>
                    <option id="mix2" style="display:block;" value="mix2">{{ t('_random') }} 5aB2c34D</option>
                    <option id="num" style="display:none;" value="num">{{ t('_random') }} 1234</option>
                </select>
            </td>
        </tr>
        <tr>
            <td class="align-middle">{{ t('_profile') }}</td>
            <td>
                <select class="form-control " onchange="GetVP();" id="uprof" name="profile" required="1">
                    @if ($genprof !== '')
                        <option>{{ $genprof }}</option>
                    @endif
                    @foreach ($profiles as $profile)
                        <option>{{ $profile }}</option>
                    @endforeach
                </select>
            </td>
        </tr>
        <tr>
            <td class="align-middle">{{ t('_time_limit') }}</td>
            <td><input class="form-control " type="text" size="4" autocomplete="off" name="timelimit" value=""></td>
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
                            <option value=1048576>MB</option>
                            <option value=1073741824>GB</option>
                        </select>
                    </div>
                </div>
            </td>
        </tr>
        <tr>
            <td class="align-middle">{{ t('_comment') }}</td>
            <td><input class="form-control " type="text" title="No special characters" id="comment" autocomplete="off" name="adcomment" value=""></td>
        </tr>
        <tr>
            <td colspan="4" class="align-middle w-12" id="GetValidPrice">{!! $genprof_preview !!}</td>
        </tr>
    </table>
</form>
