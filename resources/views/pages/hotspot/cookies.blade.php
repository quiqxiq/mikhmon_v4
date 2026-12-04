<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h3><i class=" fa fa-sitemap"></i> Hotspot Cookies
                    <span id="cookieCount">{{ (int) $count }}</span> items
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
                                <th class="pointer" title="Click to sort"><i class="fa fa-sort"></i> User</th>
                                <th class="pointer" title="Click to sort"><i class="fa fa-sort"></i> MAC Address</th>
                                <th class="pointer" title="Click to sort"><i class="fa fa-sort"></i> Domain</th>
                                <th class="pointer" title="Click to sort"><i class="fa fa-sort"></i> Expires In</th>
                            </tr>
                        </thead>
                        <tbody id="cookieBody">
                        </tbody>
                    </table>
                    <div id="cookiePager"></div>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="./js/mm-pagination.js"></script>
<script src="./js/progressive-hotspot.js"></script>
<script>MMProgressiveHotspot.start({type:"cookies",session:{!! json_encode($session, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!},bodyId:"cookieBody",pagerId:"cookiePager",countId:"cookieCount",colspan:5});</script>
