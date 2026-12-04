@php($rateField = $is_edit ? 'ratelimit' : 'retelimit')
<table class="table">
    <tr>
        <td class="align-middle">{{ t('_name') }}</td>
        <td><input class="form-control" type="text" onchange="remSpace();" autocomplete="off" name="name" value="{{ $profile['name'] }}" required="1" @if (! $is_edit) autofocus @endif></td>
    </tr>
    <tr>
        <td class="align-middle">Local Address</td>
        <td><input class="form-control" type="text" required="1" size="4" value="{{ $profile['local_address'] }}" autocomplete="off" name="localaddress"></td>
    </tr>
    <tr>
        <td class="align-middle">Remote Address</td>
        <td>
            @if ($is_edit)
                <input class="form-control" type="text" required="1" size="4" value="{{ $profile['remote_address'] }}" autocomplete="off" name="remoteaddress">
            @else
                <select class="form-control " name="remoteaddress" required="1">
                    <option value="">==Pilih==</option>
                    @foreach ($pools as $pool)
                        <option value="{{ $pool }}" @selected($profile['remote_address'] === $pool)>{{ $pool }}</option>
                    @endforeach
                </select>
            @endif
        </td>
    </tr>
    @if (count($bridges) !== 0)
        <tr>
            <td class="align-middle">Bridge</td>
            <td>
                <select class="form-control " name="bridge">
                    <option value="">==Pilih==</option>
                    @foreach ($bridges as $bridgeName)
                        <option value="{{ $bridgeName }}" @selected($profile['bridge'] === $bridgeName)>{{ $bridgeName }}</option>
                    @endforeach
                </select>
            </td>
        </tr>
    @endif
    <tr>
        <td class="align-middle">Incoming Filter</td>
        <td>
            <select class="form-control" id="incomingfilter" name="incomingfilter">
                <option value="">== Pilih ==</option>
                <option value="input" @selected($profile['incoming_filter'] === 'input')>input</option>
                <option value="forward" @selected($profile['incoming_filter'] === 'forward')>forward</option>
                <option value="output" @selected($profile['incoming_filter'] === 'output')>output</option>
            </select>
        </td>
    </tr>
    <tr>
        <td class="align-middle">Outgoing Filter</td>
        <td>
            <select class="form-control" id="outgoingfilter" name="outgoingfilter">
                <option value="">== Pilih ==</option>
                <option value="input" @selected($profile['outgoing_filter'] === 'input')>input</option>
                <option value="forward" @selected($profile['outgoing_filter'] === 'forward')>forward</option>
                <option value="output" @selected($profile['outgoing_filter'] === 'output')>output</option>
            </select>
        </td>
    </tr>
    <tr>
        <td class="align-middle">Address List</td>
        <td><input class="form-control" type="text" size="4" value="{{ $profile['address_list'] }}" autocomplete="off" name="addresslist"></td>
    </tr>
    <tr>
        <td class="align-middle">DNS Server</td>
        <td><input class="form-control" type="text" size="4" value="{{ $profile['dns_server'] }}" autocomplete="off" name="dnsserver"></td>
    </tr>
    <tr>
        <td class="align-middle">WINS Server</td>
        <td><input class="form-control" type="text" size="4" value="{{ $profile['wins_server'] }}" autocomplete="off" name="winsserver"></td>
    </tr>
    <tr>
        <td class="align-middle">Change TCP MSS</td>
        <td>
            <select class="form-control" id="changetcp" name="changetcp">
                <option value="default" @selected($profile['change_tcp'] === 'default')>default</option>
                <option value="no" @selected($profile['change_tcp'] === 'no')>no</option>
                <option value="yes" @selected($profile['change_tcp'] === 'yes')>yes</option>
            </select>
        </td>
    </tr>
    <tr>
        <td class="align-middle">Use UPnP</td>
        <td>
            <select class="form-control" id="useupnp" name="useupnp">
                <option value="default" @selected($profile['use_upnp'] === 'default')>default</option>
                <option value="no" @selected($profile['use_upnp'] === 'no')>no</option>
                <option value="yes" @selected($profile['use_upnp'] === 'yes')>yes</option>
            </select>
        </td>
    </tr>
    <tr>
        <td class="align-middle">Rate Limit</td>
        <td><input class="form-control" type="text" required="1" value="{{ $profile['rate_limit'] }}" size="4" autocomplete="off" name="{{ $rateField }}" placeholder="example: rx/tx"></td>
    </tr>
    <tr>
        <td class="align-middle">Only One</td>
        <td>
            <select class="form-control" id="onlyone" name="onlyone">
                <option value="default" @selected($profile['only_one'] === 'default')>default</option>
                <option value="no" @selected($profile['only_one'] === 'no')>no</option>
                <option value="yes" @selected($profile['only_one'] === 'yes')>yes</option>
            </select>
        </td>
    </tr>
    @if ($is_edit)
        <tr>
            <td colspan="2" style="background-color: #f0f0f0; padding: 10px;">
                <strong><i class="fa fa-shield"></i> Auto Isolir Settings</strong>
            </td>
        </tr>
    @endif
    <tr>
        <td class="align-middle">Enable Auto Isolir</td>
        <td>
            <label>
                <input type="checkbox" name="enable_isolir" id="enable_isolir" @checked($profile['enable_isolir']) onchange="toggleIsolirFields()">
                Aktifkan fitur auto isolir (otomatis ganti profile setelah interval)
            </label>
        </td>
    </tr>
    <tr id="isolir_profile_row" style="display: {{ $profile['enable_isolir'] ? '' : 'none' }};">
        <td class="align-middle">Profile ISOLIR</td>
        <td>
            <select class="form-control" name="isolir_profile" id="isolir_profile">
                <option value="">== Pilih Profile ISOLIR ==</option>
                @foreach ($profiles as $profileName)
                    <option value="{{ $profileName }}" @selected($profile['isolir_profile'] === $profileName)>{{ $profileName }}</option>
                @endforeach
            </select>
            <small class="text-muted">Pilih profile yang akan digunakan saat isolir</small>
        </td>
    </tr>
    <tr id="isolir_interval_row" style="display: {{ $profile['enable_isolir'] ? '' : 'none' }};">
        <td class="align-middle">Interval Scheduler</td>
        <td>
            <input class="form-control" type="text" name="isolir_interval" id="isolir_interval" value="{{ $profile['isolir_interval'] }}" placeholder="Contoh: 1h, 30m, 2d">
            <small class="text-muted">Format: 1h (1 jam), 30m (30 menit), 2d (2 hari), atau 00:30:00 (jam:menit:detik)</small>
        </td>
    </tr>
    @if ($is_edit)
        <tr>
            <td colspan="2" style="background-color: #f0f0f0; padding: 10px;">
                <strong><i class="fa fa-code"></i> Script (On-Up)</strong>
            </td>
        </tr>
    @endif
    <tr>
        <td class="align-middle" style="vertical-align: top;">Script</td>
        <td>
            <textarea class="form-control" name="profile_script" id="profile_script" rows="8" style="font-family: monospace; font-size: 12px;" placeholder="Script akan otomatis di-generate jika Auto Isolir diaktifkan">{{ $profile['profile_script'] }}</textarea>
            <small class="text-muted">Script ini akan dijalankan saat user PPPoE login. Variable yang tersedia: <code>$user</code> (username), <code>$interface</code> (interface name)</small>
        </td>
    </tr>
</table>
