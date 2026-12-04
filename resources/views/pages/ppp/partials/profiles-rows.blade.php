@forelse ($rows as $row)
    <tr>
        <td style="text-align:center;">
            <i class="fa fa-minus-square text-danger pointer" onclick="{{ $row['remove_js'] }}" title="Remove {{ $row['name'] }}"></i>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
        </td>
        <td><a title="Open User Profile {{ $row['name'] }}" href="{{ $row['edit_url'] }}"><i class="fa fa-edit"></i> {{ $row['name'] }}</a></td>
        <td>{{ $row['local_address'] }}</td>
        <td>{{ $row['remote_address'] }}</td>
        <td>{{ $row['bridge'] }}</td>
        <td>{{ $row['rate_limit'] }}</td>
        <td>{{ $row['only_one'] }}</td>
    </tr>
@empty
    <tr>
        <td colspan="7" class="text-center">Belum ada PPP profile.</td>
    </tr>
@endforelse
