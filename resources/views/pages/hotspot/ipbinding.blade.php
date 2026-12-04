<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h3><i class=" fa fa-address-book"></i> {{ t('_ip_bindings') }}
                    <span id="bindingCount">{{ (int) $count }}</span> items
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
                                <th></th>
                                <th class="pointer" title="Click to sort"><i class="fa fa-sort"></i> {{ t('_name') }}</th>
                                <th class="pointer" title="Click to sort"><i class="fa fa-sort"></i> MAC Address</th>
                                <th class="pointer" title="Click to sort"><i class="fa fa-sort"></i> Address</th>
                                <th class="pointer" title="Click to sort"><i class="fa fa-sort"></i> To Address</th>
                                <th class="pointer" title="Click to sort"><i class="fa fa-sort"></i> Server</th>
                            </tr>
                        </thead>
                        <tbody id="bindingBody">
                        </tbody>
                    </table>
                    <div id="bindingPager"></div>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="modal-window" id="help" aria-hidden="true">
    <div>
        <header><h1>Help</h1></header>
        <a style="font-weight:bold;" href="#" title="Close" class="modal-close">X</a>
        <p>
            @if ($is_indo)
                <ul>
                    <li>Masuk ke menu Hosts.</li>
                    <li>Klik IP Address yang ingin di binding.</li>
                </ul>
            @else
                <ul>
                    <li>Go to Hosts menu.</li>
                    <li>Click the IP Address that you want to binding.</li>
                </ul>
            @endif
        </p>
    </div>
</div>
<script src="./js/mm-pagination.js"></script>
<script src="./js/progressive-hotspot.js"></script>
<script>MMProgressiveHotspot.start({type:"ipbinding",session:{!! json_encode($session, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!},bodyId:"bindingBody",pagerId:"bindingPager",countId:"bindingCount",colspan:7});</script>
