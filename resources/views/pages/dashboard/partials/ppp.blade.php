<div id="r_ppp" class="row">
    <div class="card">
        <div class="card-header"><h3><i class="fa fa-wifi"></i> PPP</h3></div>
        <div class="card-body">
            <div class="row">
                <div class="col-3 col-box-6">
                    <div class="box bg-blue bmh-75">
                        <a onclick="cancelPage()" href="./?ppp=active&session={{ urlencode($session) }}">
                            <h1>{{ $ppp['active'] }}
                                <span style="font-size: 15px;">{{ $ppp['active_unit'] }}</span>
                            </h1>
                            <div><i class="fa fa-laptop"></i> {{ t('_ppp_active') }}</div>
                        </a>
                    </div>
                </div>
                <div class="col-3 col-box-6">
                    <div class="box bg-red bmh-75">
                        <a onclick="cancelPage()" href="./?ppp=nonactive&session={{ urlencode($session) }}">
                            <h1>{{ $ppp['nonactive'] }}
                                <span style="font-size: 15px;">{{ $ppp['nonactive_unit'] }}</span>
                            </h1>
                            <div><i class="fa fa-user-times"></i> {{ t('_ppp_nonactive') }}</div>
                        </a>
                    </div>
                </div>
                <div class="col-3 col-box-6">
                    <div class="box bg-green bmh-75">
                        <a onclick="cancelPage()" href="./?ppp=profiles&session={{ urlencode($session) }}">
                            <h1>{{ $ppp['profiles'] }}
                                <span style="font-size: 15px;">{{ $ppp['profiles_unit'] }}</span>
                            </h1>
                            <div><i class="fa fa-users"></i> {{ t('_ppp_profiles') }}</div>
                        </a>
                    </div>
                </div>
                <div class="col-3 col-box-6">
                    <div class="box bg-yellow bmh-75">
                        <a onclick="cancelPage()" href="./?ppp=secrets&session={{ urlencode($session) }}">
                            <h1>{{ $ppp['secrets'] }}
                                <span style="font-size: 15px;">{{ $ppp['secrets_unit'] }}</span>
                            </h1>
                            <div><i class="fa fa-user-secret"></i> {{ t('_ppp_secrets') }}</div>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
