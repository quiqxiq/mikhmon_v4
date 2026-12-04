<div class="card">
    <div class="card-header"><h3><i class="fa fa-wifi"></i> Hotspot</h3></div>
    <div class="card-body">
        <div class="row">
            <div class="col-3 col-box-6">
                <div class="box bg-blue bmh-75">
                    <a onclick="cancelPage()" href="./?hotspot=active&session={{ urlencode($session) }}">
                        <h1>{{ $active['count'] }}
                            <span style="font-size: 15px;">{{ $active['unit'] }}</span>
                        </h1>
                        <div><i class="fa fa-laptop"></i> {{ t('_hotspot_active') }}</div>
                    </a>
                </div>
            </div>
            <div class="col-3 col-box-6">
                <div class="box bg-green bmh-75">
                    <a onclick="cancelPage()" href="./?hotspot=users&profile=all&session={{ urlencode($session) }}">
                        <h1>{{ $users['count'] }}
                            <span style="font-size: 15px;">{{ $users['unit'] }}</span>
                        </h1>
                        <div><i class="fa fa-users"></i> {{ t('_hotspot_users') }}</div>
                    </a>
                </div>
            </div>
            <div class="col-3 col-box-6">
                <div class="box bg-yellow bmh-75">
                    <a onclick="cancelPage()" href="./?hotspot-user=add&session={{ urlencode($session) }}">
                        <h1><i class="fa fa-user-plus"></i>
                            <span style="font-size: 15px;">{{ t('_add') }}</span>
                        </h1>
                        <div><i class="fa fa-user-plus"></i> {{ t('_hotspot_users') }}</div>
                    </a>
                </div>
            </div>
            <div class="col-3 col-box-6">
                <div class="box bg-red bmh-75">
                    <a onclick="cancelPage()" href="./?hotspot-user=generate&session={{ urlencode($session) }}">
                        <h1><i class="fa fa-user-plus"></i>
                            <span style="font-size: 15px;">{{ t('_generate') }}</span>
                        </h1>
                        <div><i class="fa fa-user-plus"></i> {{ t('_hotspot_users') }}</div>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
