<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h3><i class="fa fa-users"></i> {{ t('_vouchers') }} &nbsp;&nbsp; | &nbsp;&nbsp;<i onclick="location.reload();" class="fa fa-refresh pointer" title="Reload data"></i></h3>
            </div>
            <div class="card-body">
                <div class="overflow" style="max-height: 80vh">
                    <div class="row">
                        <div class="col-4">
                            <div class="box bmh-75 box-bordered {{ $total_color }}">
                                <div class="box-group">
                                    <div class="box-group-icon">
                                        <a title="Open User by profile all" href="{{ $all_url }}"><i class="fa fa-ticket"></i></a>
                                    </div>
                                    <div class="box-group-area">
                                        <h3>Profile : all<br>{{ $total_label }}</h3>
                                        <a title="Open User by profile all" href="{{ $all_url }}"><i class="fa fa-external-link"></i> {{ t('_open') }}</a>&nbsp;
                                        <a title="Generate User by profile all" href="{{ $all_generate_url }}"><i class="fa fa-users"></i> {{ t('_generate') }}</a>&nbsp;
                                    </div>
                                </div>
                            </div>
                        </div>
                        @foreach ($profiles as $profile)
                            <div class="col-4">
                                <div class="box bmh-75 box-bordered {{ $profile['color'] }}">
                                    <div class="box-group">
                                        <div class="box-group-icon">
                                            <a title="Open User by profile {{ $profile['name'] }}" href="{{ $profile['users_url'] }}"><i class="fa fa-ticket"></i></a>
                                        </div>
                                        <div class="box-group-area">
                                            <h3>Profile : {{ $profile['name'] }}<br>{{ $profile['count_label'] }}</h3>
                                            <a title="Open User by profile {{ $profile['name'] }}" href="{{ $profile['users_url'] }}"><i class="fa fa-external-link"></i> {{ t('_open') }}</a>&nbsp;
                                            <a title="Generate User by profile {{ $profile['name'] }}" href="{{ $profile['generate_url'] }}"><i class="fa fa-users"></i> {{ t('_generate') }}</a>&nbsp;
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
