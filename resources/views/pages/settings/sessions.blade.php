<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><i class="fa fa-gear"></i> {{ t('_admin_settings') }} &nbsp; | &nbsp;&nbsp;<i onclick="location.reload();" class="fa fa-refresh pointer " title="Reload data"></i></h3>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-6">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title"><i class="fa fa-server"></i> {{ t('_router_list') }}</h3>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    @foreach ($sessions as $sessionRow)
                                        <div class="col-12">
                                            <div class="box bmh-75 box-bordered {{ $sessionRow['color'] }}">
                                                <div class="box-group">
                                                    <div class="box-group-icon">
                                                        <span class="connect pointer" id="{{ $sessionRow['name'] }}">
                                                            <i class="fa fa-server"></i>
                                                        </span>
                                                    </div>
                                                    <div class="box-group-area">
                                                        <span>
                                                            {{ t('_hotspot_name') }} : {{ $sessionRow['hotspot_name'] }}<br>
                                                            {{ t('_session_name') }} : {{ $sessionRow['name'] }}<br>
                                                            <span class="connect pointer" id="{{ $sessionRow['name'] }}"><i class="fa fa-external-link"></i> {{ t('_open') }}</span>&nbsp;
                                                            <a href="./admin.php?id=settings&session={{ rawurlencode($sessionRow['name']) }}"><i class="fa fa-edit"></i> {{ t('_edit') }}</a>&nbsp;
                                                            <a href="javascript:void(0)" data-mm-session="{{ $sessionRow['name'] }}" data-mm-hotspot="{{ $sessionRow['hotspot_name'] }}" onclick="if(confirm('Are you sure to delete data ' + this.getAttribute('data-mm-session') + ' (' + this.getAttribute('data-mm-hotspot') + ')?')){loadpage('./admin.php?id=remove-session&session=' + encodeURIComponent(this.getAttribute('data-mm-session')))}else{}"><i class="fa fa-remove"></i> {{ t('_delete') }}</a>
                                                        </span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-6">
                        <form autocomplete="off" method="post" action="">
                            <div class="card">
                                <div class="card-header">
                                    <h3 class="card-title"><i class="fa fa-user-circle"></i> {{ t('_admin') }}</h3>
                                </div>
                                <div class="card-body">
                                    <table class="table table-sm">
                                        <tr>
                                            <td class="align-middle">{{ t('_user_name') }} </td>
                                            <td><input class="form-control" id="useradm" type="text" size="10" name="useradm" title="User Admin" value="{{ $useradm }}" required="1"/></td>
                                        </tr>
                                        <tr>
                                            <td class="align-middle">{{ t('_password') }} </td>
                                            <td>
                                                <div class="input-group">
                                                    <div class="input-group-11 col-box-10">
                                                        <input class="group-item group-item-l" id="passadm" type="password" size="10" name="passadm" title="Password Admin" value="{{ $passadm }}" required="1"/>
                                                    </div>
                                                    <div class="input-group-1 col-box-2">
                                                        <div class="group-item group-item-r pd-2p5 text-center align-middle">
                                                            <input title="Show/Hide Password" type="checkbox" onclick="Pass('passadm')">
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td class="align-middle">{{ t('_quick_print') }} QR</td>
                                            <td>
                                                <select class="form-control" name="qrbt">
                                                    <option>{{ $qrbt }}</option>
                                                    <option>enable</option>
                                                    <option>disable</option>
                                                </select>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td></td>
                                            <td class="text-right">
                                                <div class="input-group-4">
                                                    <input class="group-item group-item-l" type="submit" style="cursor: pointer;" name="save" value="{{ t('_save') }}"/>
                                                </div>
                                                <div class="input-group-2">
                                                    <div style="cursor: pointer;" class="group-item group-item-r pd-2p5 text-center" onclick="location.reload();" title="Reload Data"><i class="fa fa-refresh"></i></div>
                                                </div>
                                            </td>
                                        </tr>
                                    </table>
                                    <div id="loadV">v{{ $version }} </div>
                                    <div><b id="newVer" class="text-green"></b></div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="js/settings-sessions.js"></script>
