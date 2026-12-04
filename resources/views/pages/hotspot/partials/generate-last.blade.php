<div class="card">
    <div class="card-header">
        <h3><i class="fa fa-ticket"></i> {{ t('_last_generate') }}</h3>
    </div>
    <div class="card-body">
        <table class="table table-bordered">
            <tr>
                <td>{{ t('_generate_code') }}</td><td>{{ $last['code'] }}</td>
            </tr>
            <tr>
                <td>{{ t('_date') }}</td><td>{{ $last['date'] }}</td>
            </tr>
            <tr>
                <td>{{ t('_profile') }}</td><td>{{ $last['profile'] }}</td>
            </tr>
            <tr>
                <td>{{ t('_validity') }}</td><td>{{ $last['validity'] }}</td>
            </tr>
            <tr>
                <td>{{ t('_time_limit') }}</td><td>{{ $last['timelimit'] }}</td>
            </tr>
            <tr>
                <td>{{ t('_data_limit') }}</td><td>{{ $last['datalimit'] }}</td>
            </tr>
            <tr>
                <td>{{ t('_price') }}</td><td>{{ $last['price'] }}</td>
            </tr>
            <tr>
                <td>{{ t('_selling_price') }}</td><td>{{ $last['selling_price'] }}</td>
            </tr>
            <tr>
                <td>{{ t('_lock_user') }}</td><td>{{ $last['lock'] }}</td>
            </tr>
            <tr>
                <td colspan="2">
                    {{-- Language strings that intentionally contain <br> markup. --}}
                    <p style="padding:0px 5px;">{!! t('_format_time_limit') !!}</p>
                    <p style="padding:0px 5px;">{!! t('_details_add_user') !!}</p>
                </td>
            </tr>
        </table>
    </div>
</div>
