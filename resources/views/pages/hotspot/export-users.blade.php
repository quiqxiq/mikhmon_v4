<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h3><i class="fa fa-users"></i> Export Hotspot Users | <strong class="pointer" onclick="exportTableToCSV('{{ $filename }}')" title="Download User List"><i class="fa fa-download"></i> Download</strong></h3>
            </div>
            <div class="card-body overflow">
                <table id="export" class="text-nowrap {{ $table_class }}">
                    @if ($export_type === 'script')
                        <tr>
                            <td>/ip hotspot user</td>
                        </tr>
                        @foreach ($rows as $row)
                            <tr>
                                <td>{{ $row['script'] }}</td>
                            </tr>
                        @endforeach
                    @elseif ($export_type === 'csv')
                        <tr>
                            <th>Username</th>
                            <th>Password</th>
                            <th>Profile</th>
                            <th>Time Limit</th>
                            <th>Data Limit</th>
                            <th>Comment</th>
                        </tr>
                        @foreach ($rows as $row)
                            <tr>
                                <td>{{ $row['name'] }}</td>
                                <td>{{ $row['password'] }}</td>
                                <td>{{ $row['profile'] }}</td>
                                <td>{{ $row['timelimit'] }}</td>
                                <td>{{ $row['datalimit'] }}</td>
                                <td>{{ $row['comment'] }}</td>
                            </tr>
                        @endforeach
                    @endif
                </table>
            </div>
        </div>
    </div>
</div>
<script>
    function downloadCSV(csv, filename) {
        var csvFile = new Blob([csv], {type: 'text/csv'});
        var downloadLink = document.createElement('a');
        downloadLink.download = filename;
        downloadLink.href = window.URL.createObjectURL(csvFile);
        downloadLink.style.display = 'none';
        document.body.appendChild(downloadLink);
        downloadLink.click();
    }

    function exportTableToCSV(filename) {
        var csv = [];
        var rows = document.querySelectorAll('#export tr');
        for (var i = 0; i < rows.length; i++) {
            var row = [], cols = rows[i].querySelectorAll('td, th');
            for (var j = 0; j < cols.length; j++) {
                row.push(cols[j].innerText);
            }
            csv.push(row.join(','));
        }
        downloadCSV(csv.join('\n'), filename);
    }
</script>
