<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h3><i class="fa fa-align-justify"></i> {{ t('_hotspot_log') }} &nbsp; | &nbsp;&nbsp;
                    <i onclick="location.reload();" class="fa fa-refresh pointer" title="Reload data"></i>
                </h3>
            </div>
            <div class="card-body">
                <div style="max-width: 350px;">
                    <input id="filterTable" type="text" class="form-control" placeholder="Search..">
                </div>
                <div style="padding: 5px; max-height: 75vh;" class="mr-t-10 overflow">
                    <table class="table table-sm table-bordered table-hover" id="dataTable">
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
</div>
