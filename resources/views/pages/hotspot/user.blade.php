<div class="row">
    <div class="col-12"></div>
    <div class="card">
        <div class="card-header">
            <h3><i class="fa fa-edit"></i> {{ t('_edit_user') }} {{ $user['name'] }} @if ($user['is_expired']) {{ t('_expired') }}@endif</h3>
        </div>
        <div class="card-body">
            <form autocomplete="new-password" method="post" action="">
                <div>
                    <a class="btn bg-warning" href="{{ $close_url }}"><i class="fa fa-close"></i> {{ t('_close') }}</a>
                    <button type="submit" name="save" class="btn bg-primary"><i class="fa fa-save"></i> {{ t('_save') }}</button>
                    <div class="btn bg-danger" data-mm-load data-mm-confirm="Are you sure to delete username ({{ $user['name'] }})?" data-mm-url="{{ $remove_url }}" title="Remove {{ $user['name'] }}"><i class="fa fa-minus-square"></i> {{ t('_remove') }}</div>
                    <a class="btn bg-secondary" title="Print" href="{{ $print_urls['default'] }}"><i class="fa fa-print"></i> {{ t('_print_default') }}</a>
                    <a class="btn bg-danger" title="Print QR" href="{{ $print_urls['qr'] }}"><i class="fa fa-qrcode"></i> {{ t('_print_qr') }}</a>
                    <a class="btn bg-info" title="Print Small" href="{{ $print_urls['small'] }}"><i class="fa fa-print"></i> {{ t('_print_small') }}</a>
                    <a class="btn bg-green" title="Print New" href="{{ $print_urls['new'] }}"><i class="fa fa-print"></i> {{ t('_print_new') }}</a>
                    @if ($reset_url !== '')
                        <a class="btn bg-info" href="{{ $reset_url }}"><i class="fa fa-retweet"></i> Reset</a>
                    @endif
                    <a id="shareWA" class="btn bg-green" title="Share WhatsApp" href="whatsapp://send?text={{ $share_wa }}"><i class="fa fa-whatsapp"></i> {{ t('_share') }}</a>
                    <div id="shareWA" class="btn bg-blue" onclick="sendToQuickPrinterChrome()" title="Print Bluetooth"><i class="fa fa-bluetooth"></i> {{ t('_print') }} BT</div><br>
                </div>
                <table class="table">
                    <tr>
                        <td class="align-middle">Enabled</td>
                        <td>
                            <select class="form-control" name="disabled" required="1">
                                <option value="{{ $user['disabled'] ? 'true' : 'false' }}">{{ $user['disabled'] ? 'No' : 'Yes' }}</option>
                                <option value="no">Yes</option>
                                <option value="yes">No</option>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <td class="align-middle">Server</td>
                        <td>
                            <select class="form-control" name="server" required="1">
                                <option>{{ $user['server'] === '' ? 'all' : $user['server'] }}</option>
                                <option>all</option>
                                @foreach ($servers as $server)
                                    <option>{{ $server }}</option>
                                @endforeach
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <td class="align-middle">{{ t('_name') }}</td>
                        <td><input id="name" class="form-control" type="text" autocomplete="off" name="name" value="{{ $user['name'] }}"></td>
                    </tr>
                    <tr>
                        <td class="align-middle">{{ t('_password') }}</td>
                        <td>
                            <div class="input-group">
                                <div class="input-group-11 col-box-10">
                                    <input class="group-item group-item-l" id="passUser" type="password" name="pass" autocomplete="new-password" value="{{ $user['password'] }}">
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
                            <select class="form-control" name="profile" required="1">
                                <option>{{ $user['profile'] }}</option>
                                @foreach ($profiles as $profile)
                                    <option>{{ $profile }}</option>
                                @endforeach
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <td class="align-middle">Mac Address</td>
                        <td><input class="form-control" type="text" value="{{ $user['mac'] }}"></td>
                    </tr>
                    <tr>
                        <td class="align-middle">Uptime</td>
                        <td><input class="form-control" type="text" value="{{ $user['uptime'] }}" disabled></td>
                    </tr>
                    <tr>
                        <td class="align-middle">Bytes In / Out</td>
                        <td><input class="form-control" type="text" value="{{ $user['show_bytes'] ? $user['bytes_in'] . ' / ' . $user['bytes_out'] : '' }}" disabled></td>
                    </tr>
                    <tr>
                        <td class="align-middle">{{ t('_time_limit') }}</td>
                        <td><input id="timelimit" class="form-control" type="text" size="4" autocomplete="off" name="timelimit" value="{{ $user['time_limit'] }}"></td>
                    </tr>
                    <tr>
                        <td class="align-middle">{{ t('_data_limit') }}</td>
                        <td>
                            <div class="input-group">
                                <div class="input-group-10 col-box-9">
                                    <input class="group-item group-item-l" type="number" min="0" max="9999" id="datalimit" name="datalimit" value="{{ $user['data_limit_value'] }}">
                                </div>
                                <div class="input-group-2 col-box-3">
                                    <select style="padding: 4.2px;" class="group-item group-item-r" id="mbgb" name="mbgb" required="1">
                                        <option value="{{ $user['data_limit_unit'] === 'MB' ? '1048576' : ($user['data_limit_unit'] === 'GB' ? '1073741824' : '') }}">{{ $user['data_limit_unit'] }}</option>
                                        <option value="1048576">MB</option>
                                        <option value="1073741824">GB</option>
                                    </select>
                                </div>
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td class="align-middle">{{ $user['comment_disabled'] ? t('_expired') : t('_comment') }}</td>
                        <td>
                            <input class="form-control" type="text" id="comment" autocomplete="off" name="comment" title="No special characters" value="{{ $user['comment'] }}" @if ($user['comment_disabled']) disabled @endif>
                            <input type="hidden" name="h_comment" value="{{ $user['comment'] }}">
                        </td>
                    </tr>
                    <tr @if (!$user['comment2_visible']) style="display:none" @endif>
                        <td class="align-middle">{{ $user['comment2_visible'] ? t('_comment') : '' }}</td>
                        <td><input class="form-control" type="{{ $user['comment2_visible'] ? 'text' : 'hidden' }}" id="comment2" autocomplete="off" name="comment2" title="No special characters" value="{{ $user['comment2'] }}"></td>
                    </tr>
                    <tr>
                        <td class="align-middle">{{ t('_price') }}</td>
                        <td><input class="form-control" id="price" type="text" value="{{ $price['price'] }}" disabled></td>
                    </tr>
                    <tr>
                        <td class="align-middle">{{ t('_selling_price') }}</td>
                        <td><input class="form-control" id="price" type="text" value="{{ $price['selling'] }}" disabled></td>
                    </tr>
                    @if ($price['validity'] !== '')
                        <tr>
                            <td class="align-middle">{{ t('_validity') }}</td>
                            <td><input class="form-control" type="text" id="validity" value="{{ $price['validity'] }}" disabled></td>
                        </tr>
                    @endif
                    <tr>
                        <td colspan="2">
                            <p style="padding:0px 5px;">{!! t('_format_time_limit') !!}</p>
                        </td>
                    </tr>
                </table>
            </form>
        </div>
    </div>
</div>
<script>
    window.mmHotspotUserConfig = {
        bt: {
            hotspotname: {!! json_encode($bt['hotspotname'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!},
            dnsname: {!! json_encode($bt['dnsname'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!},
            uname: {!! json_encode($bt['uname'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!},
            upass: {!! json_encode($bt['upass'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!},
            isVoucher: {{ $bt['is_voucher'] ? 'true' : 'false' }},
            getvalid: {!! json_encode($bt['getvalid'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!},
            validity: {!! json_encode($bt['validity'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!},
            utimelimit: {!! json_encode($bt['utimelimit'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!},
            timelimit: {!! json_encode($bt['timelimit'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!},
            udatalimit: {!! json_encode($bt['udatalimit'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!},
            unit: {!! json_encode($bt['unit'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!},
            getprice: {!! json_encode($bt['getprice'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!},
            pricebt: {!! json_encode($bt['pricebt'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!},
            printedAt: {!! json_encode($bt['printed_at'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!},
            labels: {
                voucherCode: {!! json_encode(t('_voucher_code'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!},
                userName: {!! json_encode(t('_user_name'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!},
                password: {!! json_encode(t('_password'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!},
                validity: {!! json_encode(t('_validity'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!},
                timeLimit: {!! json_encode(t('_time_limit'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!},
                dataLimit: {!! json_encode(t('_data_limit'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!},
                price: {!! json_encode(t('_price'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}
            }
        }
    };
</script>
<script src="./js/hotspot-user.js"></script>
