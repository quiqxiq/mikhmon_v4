@forelse ($rows as $row)
    <tr>
        <td style="text-align:center;"><i class="fa fa-minus-square text-danger pointer" onclick="{{ $row['remove_js'] }}" title="Remove {{ $row['name'] }}"></i></td>
        <td>{{ $row['name'] }}</td>
        <td>{{ $row['service'] }}</td>
        <td>{{ $row['caller_id'] }}</td>
        <td>{{ $row['encoding'] }}</td>
        <td>{{ $row['address'] }}</td>
        <td>{{ $row['uptime'] }}</td>
    </tr>
@empty
    <tr>
        <td colspan="7" class="text-center">Tidak ada PPP active.</td>
    </tr>
@endforelse
