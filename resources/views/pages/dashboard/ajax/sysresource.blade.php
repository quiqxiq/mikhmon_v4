<div id="r_1" class="row">
    <div class="col-4">
        <div class="box bmh-75 box-bordered">
            <div class="box-group">
                <div class="box-group-icon"><i class="fa fa-calendar"></i></div>
                <div class="box-group-area">
                    <span>{{ t('_system_date_time') }}<br>
                        {{ ucfirst($clock['date']) }} {{ $clock['time'] }}<br>
                        {{ t('_uptime') }} : {{ $clock['uptime'] }}
                    </span>
                </div>
            </div>
        </div>
    </div>
    <div class="col-4">
        <div class="box bmh-75 box-bordered">
            <div class="box-group">
                <div class="box-group-icon"><i class="fa fa-info-circle"></i></div>
                <div class="box-group-area">
                    <span>
                        {{ t('_board_name') }} : {{ $resource['board_name'] }}<br>
                        {{ t('_model') }} : {{ $resource['model'] }}<br>
                        Router OS : {{ $resource['version'] }}
                    </span>
                </div>
            </div>
        </div>
    </div>
    <div class="col-4">
        <div class="box bmh-75 box-bordered">
            <div class="box-group">
                <div class="box-group-icon"><i class="fa fa-server"></i></div>
                <div class="box-group-area">
                    <span>
                        {{ t('_cpu_load') }} : {{ $resource['cpu_load'] }}%<br>
                        {{ t('_free_memory') }} : {{ $resource['free_memory'] }}<br>
                        {{ t('_free_hdd') }} : {{ $resource['free_hdd'] }}
                    </span>
                </div>
            </div>
        </div>
    </div>
</div>
