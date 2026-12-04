@forelse ($rows as $row)
    <tr>
        <td style="text-align:center;">
            <i class="fa fa-minus-square text-danger pointer" onclick="{{ $row['remove_js'] }}" title="Remove {{ $row['name'] }}"></i>
            &nbsp;
            <a title="Open profile {{ $row['profile'] }}" href="{{ $row['profile_url'] }}"><i class="fa fa-users"></i></a>
            &nbsp;
            @if ($row['disabled'])
                <span class="text-warning pointer" title="Enable User {{ $row['name'] }}" onclick="{{ $row['toggle_js'] }}"><i class="fa fa-lock"></i></span>
            @else
                <span class="pointer" title="Disable User {{ $row['name'] }}" onclick="{{ $row['toggle_js'] }}"><i class="fa fa-unlock"></i></span>
            @endif
        </td>
        <td><a title="Open User secret {{ $row['name'] }}" href="{{ $row['edit_url'] }}"><i class="fa fa-edit"></i> {{ $row['name'] }}</a></td>
        <td>
            @if ($row['disabled'])
                <span class="badge bg-warning">Disabled</span>
            @else
                <span class="badge bg-danger">Offline</span>
            @endif
        </td>
        <td>{{ $row['service'] }}</td>
        <td>{{ $row['caller_id'] }}</td>
        <td>{{ $row['profile'] }}</td>
        <td>{{ $row['local_address'] }}</td>
        <td>{{ $row['remote_address'] }}</td>
        <td>{{ $row['last_logged_out'] }}</td>
    </tr>
@empty
    <tr>
        <td colspan="9" class="text-center">Tidak ada PPP secret non-aktif untuk filter ini.</td>
    </tr>
@endforelse
