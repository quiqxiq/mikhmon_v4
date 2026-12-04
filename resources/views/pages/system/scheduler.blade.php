<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h3><i class="fa fa-clock-o"></i> System Scheduler {{ $count }} {{ $count === 1 ? 'item' : 'items' }}
                    &nbsp;&nbsp; | &nbsp;&nbsp;<i onclick="location.reload();" class="fa fa-refresh pointer" title="Reload data"></i>
                </h3>
            </div>
            <div class="card-body">
                <div class="w-6">
                    <input id="filterTable" type="text" class="form-control" placeholder="Search..">
                </div>
                <div class="overflow box-bordered mr-t-10" style="max-height: 75vh">
                    <table id="dataTable" class="table table-bordered table-hover text-nowrap">
                        <thead>
                            <tr>
                                <th style="width: 90px;"></th>
                                <th><i class="fa fa-sort"></i> Name</th>
                                <th><i class="fa fa-sort"></i> Start Date</th>
                                <th><i class="fa fa-sort"></i> Start Time</th>
                                <th><i class="fa fa-sort"></i> Interval</th>
                                <th><i class="fa fa-sort"></i> Next Run</th>
                                <th><i class="fa fa-sort"></i> Run Count</th>
                                <th><i class="fa fa-sort"></i> Status</th>
                                <th><i class="fa fa-sort"></i> Comment</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($schedulers as $scheduler)
                                <tr>
                                    <td style="text-align:center;">
                                        <i class="fa fa-trash-o text-danger pointer" title="Remove {{ $scheduler['name'] }}"
                                           onclick="if(confirm('Are you sure to delete scheduler ({{ $scheduler['name'] }})?')){loadpage('./?remove-scheduler={{ $scheduler['id'] }}&session={{ $session }}')}"></i>
                                    </td>
                                    <td>{{ $scheduler['name'] }}</td>
                                    <td>{{ $scheduler['start_date'] }}</td>
                                    <td>{{ $scheduler['start_time'] }}</td>
                                    <td>{{ $scheduler['interval'] }}</td>
                                    <td>{{ $scheduler['next_run'] }}</td>
                                    <td>{{ $scheduler['run_count'] }}</td>
                                    @if ($scheduler['disabled'])
                                        <td><span class="text-warning pointer" title="Enable Scheduler {{ $scheduler['name'] }}" onclick="loadpage('./?enable-scheduler={{ $scheduler['id'] }}&session={{ $session }}')"><i class="fa fa-play"></i> Disabled</span></td>
                                    @else
                                        <td><span class="text-success pointer" title="Disable Scheduler {{ $scheduler['name'] }}" onclick="loadpage('./?disable-scheduler={{ $scheduler['id'] }}&session={{ $session }}')"><i class="fa fa-pause"></i> Active</span></td>
                                    @endif
                                    <td>{{ $scheduler['comment'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer">
                <small>Scheduler yang dimuat dari RouterOS</small>
            </div>
        </div>
    </div>
</div>
