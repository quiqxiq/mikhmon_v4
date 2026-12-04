<div class="card">
    <div class="card-header">
        <h3><i class="fa fa-ticket"></i> {{ t('_package') }} {{ t('_quick_print') }}</h3>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="overflow box-bordered">
                <table class="table table-bordered table-hover text-nowrap">
                    <tr>
                        <th></th>
                        <th>{{ t('_package') }}</th>
                        <th>Server</th>
                        <th>{{ t('_user_mode') }}</th>
                        <th>{{ t('_user_length') }}</th>
                        <th>{{ t('_prefix') }}</th>
                        <th>{{ t('_profile') }}</th>
                        <th>{{ t('_time_limit') }}</th>
                        <th>{{ t('_data_limit') }}</th>
                        <th>{{ t('_validity') }}</th>
                        <th>{{ t('_price') }}</th>
                        <th>{{ t('_selling_price') }}</th>
                        <th>{{ t('_lock_user') }}</th>
                        <th>{{ t('_comment') }}</th>
                    </tr>
                    @foreach ($rows as $row)
                        <tr>
                            <td>
                                <i class="fa fa-minus-square text-danger pointer"
                                   onclick="if(confirm({{ json_encode('Are you sure to delete (' . $row['package'] . ')?') }})){loadpage({{ json_encode($row['remove_url']) }})}else{}"
                                   title="Remove {{ $row['package'] }}"></i>&nbsp
                            </td>
                            <td>
                                <a title="Edit {{ t('_package') }} {{ $row['package'] }}" href="{{ $row['edit_url'] }}">
                                    <i class="fa fa-edit"></i> {{ $row['package'] }}
                                </a>
                            </td>
                            <td>{{ $row['server'] }}</td>
                            <td>{{ $row['usermode'] }}</td>
                            <td>{{ $row['userlength'] }}</td>
                            <td>{{ $row['prefix'] }}</td>
                            <td>{{ $row['profile'] }}</td>
                            <td>{{ $row['timelimit'] }}</td>
                            <td>{{ $row['datalimit'] }}</td>
                            <td>{{ $row['validity'] }}</td>
                            <td>{{ $row['price'] }}</td>
                            <td>{{ $row['selling_price'] }}</td>
                            <td>{{ $row['lock'] }}</td>
                            <td>{{ $row['comment'] }}</td>
                        </tr>
                    @endforeach
                </table>
            </div>
        </div>
    </div>
</div>
