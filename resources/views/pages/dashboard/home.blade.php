<div id="reloadHome">
    @include('pages.dashboard.partials.system')

    <div class="row">
        <div class="col-8">
            <div id="r_2" class="row">
                @include('pages.dashboard.partials.hotspot')
            </div>

            @include('pages.dashboard.partials.server-cards')
            @include('pages.dashboard.partials.ppp')
            @include('pages.dashboard.partials.traffic')
        </div>

        <div class="col-4">
            <div id="r_4" class="row">
                @include('pages.dashboard.partials.income')
            </div>
            <div id="r_3" class="row">
                @include('pages.dashboard.partials.logs')
            </div>
        </div>
    </div>
</div>
