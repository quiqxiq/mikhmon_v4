<div class="card">
    <div class="card-header">
        <h3><a onclick="cancelPage()" href="./?hotspot=log&session={{ urlencode($session) }}" title="Open Hotspot Log"><i class="fa fa-align-justify"></i> {{ t('_hotspot_log') }}</a></h3>
    </div>
    <div class="card-body">
        <div style="padding: 5px; height: {{ $log_height }};" class="mr-t-10 overflow">
            <table class="table table-sm table-bordered table-hover" style="font-size: 12px; td.padding:2px;">
                <thead>
                    <tr>
                        <th>{{ t('_time') }}</th>
                        <th>{{ t('_users') }} (IP)</th>
                        <th>{{ t('_messages') }}</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td colspan="3" class="text-center">
                            <div id="loader"><i><i class="fa fa-circle-o-notch fa-spin"></i> {{ t('_processing') }} </i></div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
