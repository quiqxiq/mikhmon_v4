<div id="r_3" class="row">
    <div class="card">
        <div class="card-header">
            <h3><a href="./?hotspot=log&session={{ urlencode($session) }}" title="Open Hotspot Log"><i class="fa fa-align-justify"></i> {{ t('_hotspot_log') }}</a></h3>
        </div>
        <div class="card-body">
            <div style="padding: 5px; height: {{ $log_height }};" class="mr-t-10 overflow">
                <table class="table table-sm table-bordered table-hover" style="font-size: 12px; td.padding:2px;">
                    <thead>
                        <tr>
                            <th>{{ t('_time') }}</th>
                            <th>{{ t('_users') }} (IP)</th>
                            <th>{{ t('_messages') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $row)
                            <tr>
                                <td>{{ $row['time'] }}</td>
                                <td>{{ $row['user'] }}</td>
                                <td>{{ $row['message'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
