@foreach ($users as $user)
    <tr>
        <td style="text-align:center;">
            <i class="fa fa-minus-square text-danger pointer" data-mm-load data-mm-confirm="Are you sure to delete username ({{ $user['name'] }})?" data-mm-url="{{ $user['remove_url'] }}" title="Remove {{ $user['name'] }}"></i>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
            @if ($user['disabled'])
                <span class="text-warning pointer" title="Enable User {{ $user['name'] }}" data-mm-load data-mm-url="{{ $user['toggle_url'] }}"><i class="fa fa-lock"></i></span>
            @else
                <span class="pointer" title="Disable User {{ $user['name'] }}" data-mm-load data-mm-url="{{ $user['toggle_url'] }}"><i class="fa fa-unlock"></i></span>
            @endif
        </td>
        <td>{{ $user['server'] }}</td>
        <td><a title="Open User {{ $user['name'] }}" href="{{ $user['edit_url'] }}"><i class="fa fa-edit"></i> {{ $user['name'] }} </a></td>
        <td class="text-center"><a title="Print {{ $user['name'] }}" href="{{ $user['print_url'] }}"><i class="fa fa-print"></i></a> &nbsp; <a title="Print {{ $user['name'] }}" href="{{ $user['print_qr_url'] }}"><i class="fa fa-qrcode"></i></a></td>
        <td>{{ $user['profile'] }}</td>
        <td style="text-align:left">{{ $user['mac'] }}</td>
        <td style="text-align:right">{{ $user['uptime'] }}</td>
        <td style="text-align:right">{{ $user['bytes_in'] }}</td>
        <td style="text-align:right">{{ $user['bytes_out'] }}</td>
        <td>
            @if ($user['is_default_trial'])
            @elseif ($user['filter_comment'] || $user['expired'])
                <a href="{{ $user['comment_url'] }}" title="{{ $user['filter_comment'] ? 'Filter by ' . $user['comment'] : 'Filter by expired' }}"><i class="fa fa-search"></i> {{ $user['comment'] }} {{ $user['data_limit'] }} {{ $user['time_limit'] }}</a>
            @else
                {{ $user['comment'] }}
            @endif
        </td>
    </tr>
@endforeach
@if (count($users) === 0 && !$progressive)
    <tr>
        <td colspan="10" class="mm-muted">{{ $users_error !== '' ? 'Gagal memuat data pengguna dari MikroTik.' : 'Tidak ada user.' }}</td>
    </tr>
@endif
