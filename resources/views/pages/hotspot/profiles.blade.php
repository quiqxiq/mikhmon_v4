<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header align-middle">
                <h3><i class=" fa fa-pie-chart"></i> User Profile
                    &nbsp; | &nbsp; <a href="./?user-profile=add&session={{ $session }}" title="Add User"><i class="fa fa-user-plus"></i> Add</a>
                </h3>
            </div>
            <!-- /.card-header -->
            <div class="card-body">
                @if ($profile_error !== '')
                    <div class="alert bg-danger text-white" style="margin-bottom:10px;">
                        <b><i class="fa fa-exclamation-triangle"></i> Gagal memuat User Profile:</b> {{ $profile_error }}
                    </div>
                @endif
                <div class="overflow box-bordered" style="max-height: 75vh">
                    <table id="tFilter" class="table table-bordered table-hover text-nowrap">
                        <thead>
                            <tr>
                                <th style="min-width:50px;" class="text-center">
                                    @if ($count < 2)
                                        {{ $count }} item
                                    @elseif ($count > 1)
                                        {{ $count }} items
                                    @endif
                                </th>
                                <th class="align-middle">{{ t('_name') }}</th>
                                <th class="align-middle">Shared<br>Users</th>
                                <th class="align-middle">Rate<br>Limit</th>
                                <th class="align-middle">{{ t('_expired_mode') }}</th>
                                <th class="align-middle">{{ t('_validity') }}</th>
                                <th class="text-right align-middle">{{ t('_price') }} {{ $currency }}</th>
                                <th class="text-right align-middle">{{ t('_selling_price') }} {{ $currency }}</th>
                                <th class="align-middle">{{ t('_lock_user') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($rows as $row)
                                <tr>
                                    <td style="text-align:center;">
                                        <i class="fa fa-minus-square text-danger pointer" title="Remove {{ $row['name'] }}"
                                           onclick="if(confirm('Are you sure to delete profile ({{ $row['name'] }})?')){loadpage('./?remove-user-profile={{ $row['id'] }}&pname={{ $row['name'] }}&session={{ $session }}')}else{}"></i>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                                        <a title="Open User by profile {{ $row['name'] }}" href="./?hotspot=users&profile={{ rawurlencode($row['name']) }}&session={{ rawurlencode($session) }}"><i class="fa fa-users"></i></a>
                                    </td>
                                    <td><a title="Open User Profile {{ $row['name'] }}" href="./?user-profile={{ $row['id'] }}&session={{ $session }}"><i class="fa fa-edit"></i> <i class="fa fa-ci fa-circle text-muted" data-sched-profile="{{ $row['name'] }}"></i> {{ $row['name'] }}</a></td>
                                    <td>{{ $row['shared_users'] }}</td>
                                    <td>{{ $row['rate_limit'] }}</td>
                                    <td>{{ $row['expiry_mode'] }}</td>
                                    <td>{{ $row['validity'] }}</td>
                                    <td style="text-align:right;">{{ $row['price'] }}</td>
                                    <td style="text-align:right;">{{ $row['selling_price'] }}</td>
                                    <td>{{ $row['lock_user'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    {!! $pager_html !!}
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    window.mmHotspotProfilesConfig = {
        session: {!! json_encode($session, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}
    };
    (function () {
        var nodes = document.querySelectorAll('[data-sched-profile]');
        if (!nodes.length) { return; }
        fetch('./process/profile_schedulers.php?session=' + encodeURIComponent(window.mmHotspotProfilesConfig.session), {credentials: 'same-origin'})
            .then(function (r) { if (!r.ok) { throw new Error('HTTP ' + r.status); } return r.json(); })
            .then(function (payload) {
                if (!payload || !payload.ok || !payload.data) { return; }
                nodes.forEach(function (node) {
                    var key = node.getAttribute('data-sched-profile');
                    var row = payload.data[key];
                    node.className = 'fa fa-ci fa-circle ' + ((!row || !row.name || row.disabled === 'true') ? 'text-orange' : 'text-green');
                });
            })
            .catch(function () { /* keep muted state; profile data is still usable */ });
    })();
</script>
