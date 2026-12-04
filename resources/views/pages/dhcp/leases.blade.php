<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h3><i class="fa fa-sitemap"></i> DHCP Leases {{ $count }} {{ $count === 1 ? 'item' : 'items' }}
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
                                <th></th>
                                <th class="pointer" title="Click to sort"><i class="fa fa-sort"></i> Address</th>
                                <th class="pointer" title="Click to sort"><i class="fa fa-sort"></i> MAC Address</th>
                                <th class="pointer" title="Click to sort"><i class="fa fa-sort"></i> Server</th>
                                <th class="pointer" title="Click to sort"><i class="fa fa-sort"></i> Active Address</th>
                                <th class="pointer" title="Click to sort"><i class="fa fa-sort"></i> Active MAC Address</th>
                                <th class="pointer" title="Click to sort"><i class="fa fa-sort"></i> Active Host Name</th>
                                <th class="pointer" title="Click to sort"><i class="fa fa-sort"></i> Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($leases as $lease)
                                <tr>
                                    <td style="text-align:center;">
                                        @if ($lease['dynamic'])
                                            <b title="D - dynamic">D</b>
                                        @else
                                            <b title="S - static">S</b>
                                        @endif
                                    </td>
                                    <td>{{ $lease['address'] }}</td>
                                    <td>{{ $lease['mac'] }}</td>
                                    <td>{{ $lease['server'] }}</td>
                                    <td>{{ $lease['active_address'] }}</td>
                                    <td>{{ $lease['active_mac'] }}</td>
                                    <td>{{ $lease['host_name'] }}</td>
                                    <td>{{ $lease['status'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
