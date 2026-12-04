<table class="table">
    <tr>
        <td class="align-middle">{{ t('_name') }}
            @if ($is_edit)
                <i class="fa fa-ci fa-circle {{ $mon_color }}"></i>
            @endif
        </td>
        <td><input class="form-control" type="text" onchange="remSpace();" autocomplete="off" name="name" value="{{ $profile['name'] }}" required="1" autofocus></td>
    </tr>
    <tr>
        <td class="align-middle">Address Pool</td>
        <td>
            <select class="form-control " name="ppool">
                @if ($is_edit)
                    <option>{{ $profile['pool'] }}</option>
                @endif
                <option>none</option>
                @foreach ($pools as $pool)
                    <option>{{ $pool }}</option>
                @endforeach
            </select>
        </td>
    </tr>
    <tr>
        <td class="align-middle">Shared Users</td>
        <td><input class="form-control" type="text" size="4" autocomplete="off" name="sharedusers" value="{{ $profile['shared_users'] }}" required="1"></td>
    </tr>
    <tr>
        <td class="align-middle">Rate limit [up/down]</td>
        <td><input class="form-control" type="text" name="ratelimit" autocomplete="off" value="{{ $profile['rate_limit'] }}" placeholder="Example : 512k/1M" ></td>
    </tr>
    <tr>
        <td class="align-middle">{{ t('_expired_mode') }}</td>
        <td>
            <select class="form-control" onchange="RequiredV();" id="expmode" name="expmode" required="1">
                @if ($is_edit)
                    <option value="{{ $profile['exp_mode'] }}">{{ $profile['exp_mode_label'] }}</option>
                @else
                    <option value="">Select...</option>
                @endif
                <option value="0">None</option>
                <option value="rem">Remove</option>
                <option value="ntf">Notice</option>
                <option value="remc">Remove & Record</option>
                <option value="ntfc">Notice & Record</option>
            </select>
        </td>
    </tr>
    <tr id="validity" @if ($is_edit && $profile['exp_mode_label'] === 'None') style="display:none;" @elseif (! $is_edit) style="display:none;" @endif>
        <td class="align-middle">{{ t('_validity') }}</td>
        <td><input class="form-control" type="text" id="validi" size="4" autocomplete="off" name="validity" value="{{ $profile['validity'] }}" required="1"></td>
    </tr>
    @if (! $is_edit)
        <tr id="graceperiod" style="display:none;">
            <td class="align-middle">{{ t('_grace_period') }}</td>
            <td><input class="form-control" type="text" id="gracepi" size="4" autocomplete="off" name="graceperiod" placeholder="5m" value="5m" required="1"></td>
        </tr>
    @endif
    <tr>
        <td class="align-middle">{{ t('_price') }} {{ $currency }}</td>
        <td><input class="form-control" type="text" @if (! $is_edit) size="10" @endif min="0" name="price" value="{{ $profile['price'] }}" ></td>
    </tr>
    <tr>
        <td class="align-middle">{{ t('_selling_price') }} {{ $currency }}</td>
        <td><input class="form-control" type="text" @if (! $is_edit) size="10" @endif min="0" name="sprice" value="{{ $profile['selling_price'] }}" ></td>
    </tr>
    <tr>
        <td>{{ t('_lock_user') }}</td>
        <td>
            <select class="form-control" id="lockunlock" name="lockunlock" required="1">
                @if ($is_edit)
                    <option value="{{ $profile['lock_user'] }}">{{ $profile['lock_user'] }}</option>
                @else
                    <option value="Disable">Disable</option>
                @endif
                <option value="Enable">Enable</option>
                @if ($is_edit)
                    <option value="Disable">Disable</option>
                @endif
            </select>
        </td>
    </tr>
    <tr>
        <td class="align-middle">Parent Queue</td>
        <td>
            <select class="form-control " name="parent">
                @if ($is_edit)
                    <option>{{ $profile['parent'] }}</option>
                @endif
                <option>none</option>
                @foreach ($queues as $queue)
                    <option>{{ $queue }}</option>
                @endforeach
            </select>
        </td>
    </tr>
</table>
