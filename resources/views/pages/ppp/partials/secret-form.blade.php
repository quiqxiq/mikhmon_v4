<form autocomplete="off" method="post" action="">
    <div>
        <a class="btn bg-warning" href="{{ $close_url }}"> <i class="fa fa-close btn-mrg"></i> {{ t('_close') }}</a>
        <button type="submit" name="save" class="btn bg-primary btn-mrg"><i class="fa fa-save btn-mrg"></i> {{ t('_save') }}</button>
    </div>
    <table class="table">
        <tr>
            <td class="align-middle">{{ t('_name') }}</td>
            <td><input class="form-control" type="text" onchange="remSpace();" autocomplete="off" name="name" value="{{ $secret['name'] }}" required="1" @if (! $is_edit) autofocus placeholder="Username" @endif></td>
        </tr>
        <tr>
            <td class="align-middle">Password</td>
            <td><input class="form-control" type="text" autocomplete="off" name="password" value="{{ $secret['password'] }}" placeholder="Password"></td>
        </tr>
        <tr>
            <td class="align-middle">Service</td>
            <td>
                <select class="form-control" name="service" required="1">
                    @foreach ($services as $service)
                        <option value="{{ $service }}" @selected($secret['service'] === $service)>{{ $service }}</option>
                    @endforeach
                </select>
            </td>
        </tr>
        <tr>
            <td class="align-middle">Caller ID</td>
            <td><input class="form-control" type="text" autocomplete="off" name="callerid" value="{{ $secret['caller_id'] }}" placeholder="Caller ID"></td>
        </tr>
        <tr>
            <td class="align-middle">Profile</td>
            <td>
                <select class="form-control" name="profile" required="1">
                    @foreach ($profiles as $profileName)
                        <option value="{{ $profileName }}" @selected($secret['profile'] === $profileName)>{{ $profileName }}</option>
                    @endforeach
                </select>
            </td>
        </tr>
        @if ($is_edit)
            <tr>
                <input type="hidden" name="schid" value="{{ $scheduler_id }}">
                <td class="align-middle">Interval</td>
                <td><input class="form-control" value="{{ $interval }}" type="text" size="4" autocomplete="off" name="interval"></td>
            </tr>
        @else
            <hr />
            <tr>
                <td class="align-middle">Interval</td>
                <td><input class="form-control" placeholder="Contoh: 1h, 30m, 2d" type="text" autocomplete="off" name="interval"></td>
            </tr>
        @endif
    </table>
</form>
