@if (! $active_ok)
    <div class="alert bg-danger text-white" role="alert"><b><i class="fa fa-exclamation-triangle"></i> Gagal memuat hotspot aktif.</b> Data terakhir dipertahankan. Periksa koneksi router.</div>
@endif
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h3><i class="fa fa-wifi"></i> {{ t('_hotspot_active') }}
                    @if ($serveractive !== '')
                        {{ $serveractive }}
                    @endif
                    @if ($count < 2)
                        {{ $count }} item
                    @elseif ($count > 1)
                        {{ $count }} items
                    @endif
                    @if ($serveractive !== '')
                        | <a href="./?hotspot=active&session={{ $session }}"> <i class="fa fa-search"></i> Show all</a>
                    @endif
                </h3>
            </div>
            <div class="card-body overflow" data-active-ok="{{ $active_ok ? '1' : '0' }}">
                <table id="tFilter" class="table table-bordered table-hover text-nowrap">
                    <thead>
                        <tr>
                            <th></th>
                            <th>Server</th>
                            <th>User</th>
                            <th>Address</th>
                            <th>Mac Address</th>
                            <th class="text-right">Uptime</th>
                            <th class="text-right">Bytes In</th>
                            <th class="text-right">Bytes Out</th>
                            <th class="text-right">Time Left</th>
                            <th>Login By</th>
                            <th>{{ t('_comment') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $row)
                            <tr>
                                <td style="text-align:center;"><span class="pointer" title="Remove {{ $row['user'] }}" onclick="loadpage('./?remove-user-active={{ $row['id'] }}&session={{ $session }}')"><i class="fa fa-minus-square text-danger"></i></span></td>
                                <td><a title="filter {{ $row['server'] }}" href="./?hotspot=active&server={{ $row['server'] }}&session={{ $session }}"><i class="fa fa-server"></i> {{ $row['server'] }}</a></td>
                                <td><a title="Open User {{ $row['user'] }}" href="./?hotspot-user={{ $row['user'] }}&session={{ $session }}"><i class="fa fa-edit"></i> {{ $row['user'] }}</a></td>
                                <td>{{ $row['address'] }}</td>
                                <td>{{ $row['mac'] }}</td>
                                <td style="text-align:right;">{{ $row['uptime'] }}</td>
                                <td style="text-align:right;">{{ $row['bytes_in'] }}</td>
                                <td style="text-align:right;">{{ $row['bytes_out'] }}</td>
                                <td style="text-align:right;">{{ $row['time_left'] }}</td>
                                <td>{{ $row['login_by'] }}</td>
                                <td>{{ $row['comment'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {!! $pager_html !!}
        </div>
    </div>
</div>
