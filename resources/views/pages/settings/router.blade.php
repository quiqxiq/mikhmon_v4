<form autocomplete="off" method="post" action="" name="settings">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title"><i class="fa fa-gear"></i> {{ t('_session_settings') }} &nbsp; | &nbsp;&nbsp;<i onclick="location.reload();" class="fa fa-refresh pointer " title="Reload data"></i></h3>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-6">
                            <div class="col-12">
                                <div class="card">
                                    <div class="card-header">
                                        <h3 class="card-title">{{ t('_session') }}</h3>
                                    </div>
                                    <div class="card-body">
                                        <table class="table">
                                            <tr>
                                                <td>{{ t('_session_name') }}</td>
                                                <td><input class="form-control" id="sessname" type="text" name="sessname" title="Session Name" value="{{ $sessname_value }}" required="1"/></td>
                                            </tr>
                                        </table>
                                    </div>
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="card">
                                    <div class="card-header">
                                        <h3 class="card-title">MikroTik {!! $connect_html !!}</h3>
                                    </div>
                                    <div class="card-body">
                                        <table class="table table-sm">
                                            <tr>
                                                <td class="align-middle">IP MikroTik </td>
                                                <td><input class="form-control" type="text" size="15" name="ipmik" title="IP MikroTik / IP Cloud MikroTik" value="{{ $iphost }}" required="1"/></td>
                                            </tr>
                                            <tr>
                                                <td class="align-middle">Username  </td>
                                                <td><input class="form-control" id="usermk" type="text" size="10" name="usermik" title="User MikroTik" value="{{ $userhost }}" required="1"/></td>
                                            </tr>
                                            <tr>
                                                <td class="align-middle">Password  </td>
                                                <td>
                                                    <div class="input-group">
                                                        <div class="input-group-11 col-box-10">
                                                            <input class="group-item group-item-l" id="passmk" type="password" name="passmik" title="Password MikroTik" value="{{ $passwd }}" required="1"/>
                                                        </div>
                                                        <div class="input-group-1 col-box-2">
                                                            <div class="group-item group-item-r pd-2p5 text-center align-middle">
                                                                <input title="Show/Hide Password" type="checkbox" onclick="PassMk()">
                                                            </div>
                                                        </div>
                                                    </div>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td colspan="2">
                                                    <input type="hidden" name="connect_after_save" id="connectAfterSave" value="0"/>
                                                    <div class="input-group-4">
                                                        <input class="group-item group-item-md" type="submit" style="cursor: pointer;" name="save" value="{{ t('_save') }}" onclick="document.getElementById('connectAfterSave').value='0';"/>
                                                    </div>
                                                    <div class="input-group-4">
                                                        <span class="pointer group-item group-item-md pd-2p5 text-center align-middle" onclick="saveAndConnect()" title="Save and test connection">Connect</span>
                                                    </div>
                                                    <div class="input-group-3">
                                                        <span class="pointer group-item group-item-md pd-2p5 text-center align-middle" id="ping_test">Ping</span>
                                                    </div>
                                                    <div class="input-group-1">
                                                        <div style="cursor: pointer;" class="group-item group-item-r pd-2p5 text-center" onclick="location.reload();" title="Reload Data"><i class="fa fa-refresh"></i></div>
                                                    </div>
                                                </td>
                                            </tr>
                                        </table>
                                    </div>
                                </div>
                                <div id="ping">
                                </div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="col-12">
                                <div class="card">
                                    <div class="card-header">
                                        <h3 class="card-title">App Data</h3>
                                    </div>
                                    <div class="card-body">
                                        <table class="table table-sm">
                                            <tr>
                                                <td class="align-middle">{{ t('_hotspot_name') }}  </td>
                                                <td><input class="form-control" type="text" size="15" maxlength="50" name="hotspotname" title="Hotspot Name" value="{{ $hotspotname }}" required="1"/></td>
                                            </tr>
                                            <tr>
                                                <td class="align-middle">{{ t('_dns_name') }}  </td>
                                                <td><input class="form-control" type="text" size="15" maxlength="500" name="dnsname" title="DNS Name [IP->Hotspot->Server Profiles->DNS Name]" value="{{ $dnsname }}" required="1"/></td>
                                            </tr>
                                            <tr>
                                                <td class="align-middle">{{ t('_currency') }}  </td>
                                                <td><input class="form-control" type="text" size="3" maxlength="4" name="currency" title="currency" value="{{ $currency }}" required="1"/></td>
                                            </tr>
                                            <tr>
                                                <td class="align-middle">{{ t('_auto_reload') }}</td>
                                                <td>
                                                    <div class="input-group">
                                                        <div class="input-group-10">
                                                            <input class="group-item group-item-l" type="number" min="10" max="3600" name="areload" title="Auto Reload in sec [min 10]" value="{{ $areload }}" required="1"/>
                                                        </div>
                                                        <div class="input-group-2">
                                                            <span class="group-item group-item-r pd-2p5 text-center align-middle">{{ t('_sec') }}</span>
                                                        </div>
                                                    </div>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td class="align-middle">{{ t('_idle_timeout') }}</td>
                                                <td>
                                                    <div class="input-group">
                                                        <div class="input-group-9">
                                                            <select class="group-item group-item-l" name="idleto" required="1">
                                                                <option value="{{ $idleto }}">{{ $idleto }}</option>
                                                                <option value="5">5</option>
                                                                <option value="10">10</option>
                                                                <option value="30">30</option>
                                                                <option value="60">60</option>
                                                                <option value="disable">disable</option>
                                                            </select>
                                                        </div>
                                                        <div class="input-group-3">
                                                            <span class="group-item group-item-r pd-3p5 text-center align-middle">{{ t('_min') }}</span>
                                                        </div>
                                                    </div>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td class="align-middle">{{ t('_traffic_interface') }}</td>
                                                <td><input class="form-control" type="number" min="1" max="99" name="iface" title="Traffic Interface" value="{{ $iface }}" required="1"/></td>
                                            </tr>
                                            @if ($show_livereport)
                                                <tr>
                                                    <td>{{ t('_live_report') }}</td>
                                                    <td>
                                                        <select class="form-control" name="livereport">
                                                            <option value="{{ $livereport }}">{{ ucfirst($livereport) }}</option>
                                                            <option value="enable">Enable</option>
                                                            <option value="disable">Disable</option>
                                                        </select>
                                                    </td>
                                                </tr>
                                            @endif
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>
<script>
    window.mmSettingsRouterConfig = {
        session: {!! json_encode($session, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}
    };
</script>
<script src="js/settings-router.js"></script>
