<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header align-middle">
                <h3><i class="fa fa-laptop"></i> Hosts
                    <span id="hostCount">{{ (int) $count }}</span> items&nbsp;
                    | <a class="text-info" title="All" href="./?hotspot=hosts&session={{ $session }}">&nbsp;&nbsp;All&nbsp;&nbsp;</a>
                    | <a class="text-success" title="Authorized" href="./?hotspot=hosta&session={{ $session }}">&nbsp;&nbsp;A&nbsp;&nbsp;</a>
                    | <a class="text-primary" title="Bypassed" href="./?hotspot=hostp&session={{ $session }}">&nbsp;&nbsp;P&nbsp;&nbsp;</a>
                    | &nbsp;&nbsp;<i onclick="location.reload();" class="fa fa-refresh pointer " title="Reload data"></i>
                </h3>
            </div>
            <!-- /.card-header -->
            <div class="card-body">
                <div class="w-6">
                    <input id="filterTable" type="text" class="form-control" placeholder="Search..">
                </div>
                <div class="overflow box-bordered mr-t-10" style="max-height: 75vh">
                    <table id="dataTable" class="table table-bordered table-hover text-nowrap">
                        <thead>
                            <tr>
                                <th></th>
                                <th></th>
                                <th class="pointer" title="Click to sort"><i class="fa fa-sort"></i> MAC Address</th>
                                <th class="pointer" title="Click to sort"><i class="fa fa-sort"></i> Address</th>
                                <th class="pointer" title="Click to sort"><i class="fa fa-sort"></i> To Address</th>
                                <th class="pointer" title="Click to sort"><i class="fa fa-sort"></i> Server</th>
                                <th class="pointer" title="Click to sort"><i class="fa fa-sort"></i> {{ t('_comment') }}</th>
                            </tr>
                        </thead>
                        <tbody id="hostBody">
                        </tbody>
                    </table>
                    <div id="hostPager"></div>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="./js/mm-pagination.js"></script>
<script src="./js/progressive-hotspot.js"></script>
<script>MMProgressiveHotspot.start({type:"hosts",session:{!! json_encode($session, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!},bodyId:"hostBody",pagerId:"hostPager",countId:"hostCount",colspan:7});</script>
