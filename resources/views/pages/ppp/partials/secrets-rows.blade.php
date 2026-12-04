@forelse ($rows as $row)
    <tr>
        <td style="text-align:center;">
            <i class="fa fa-minus-square text-danger pointer" onclick="{{ $row['remove_js'] }}" title="Remove {{ $row['name'] }}"></i>&nbsp;&nbsp;&nbsp;
            <a title="Open secret by profil {{ $row['profile'] }}" href="{{ $row['profile_url'] }}"><i class="fa fa-users"></i></a>&nbsp;&nbsp;&nbsp;
            <span class="{{ $row['toggle_class'] }}" title="{{ $row['toggle_title'] }}" onclick="{{ $row['toggle_js'] }}"><i class="fa {{ $row['toggle_icon'] }} "></i></span>
        </td>
        <td><a title="Open User secret {{ $row['name'] }}" href="{{ $row['edit_url'] }}"><i class="fa fa-edit"></i> {{ $row['name'] }}</a></td>
        <td>{{ $row['password'] }}</td>
        <td>{{ $row['service'] }}</td>
        <td>{{ $row['caller_id'] }}</td>
        <td>{{ $row['profile'] }}</td>
        <td>{{ $row['local_address'] }}</td>
        <td>{{ $row['remote_address'] }}</td>
        <td>{{ $row['last_logged_out'] }}</td>
    </tr>
@empty
    <tr>
        <td colspan="9" class="text-center">Belum ada PPP secret untuk filter ini.</td>
    </tr>
@endforelse
