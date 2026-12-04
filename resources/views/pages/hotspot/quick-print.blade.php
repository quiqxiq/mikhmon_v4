<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h3>
                    <i class="fa fa-print"></i> {{ t('_quick_print') }} &nbsp;&nbsp; | &nbsp;&nbsp;
                    <a class="pointer" href="{{ $list_url }}" title="Quick Print List"><i class="fa fa-list"></i> List</a>
                </h3>
            </div>
            <div class="card-body">
                <div class="overflow" style="max-height: 80vh">
                    @if ($offline)
                        <div class="bg-warning pd-10"><i class="fa fa-exclamation-triangle"></i> MikroTik tidak terhubung.</div>
                    @endif
                    <div class="row">
                        @foreach ($packages as $package)
                            <div class="col-4">
                                {{-- The id is the AJAX URL loaded into #temp by loadpage(), exactly like the legacy page. --}}
                                <div id="{{ $package['url'] }}" class="quick pointer box bmh-75 box-bordered {{ $package['color'] }}" title="{{ t('_print') }} {{ t('_package') }} {{ $package['package'] }}">
                                    <div class="box-group">
                                        <div class="box-group-icon">
                                            <i class="fa fa-print"></i>
                                        </div>
                                        <div class="box-group-area">
                                            <h3>{{ t('_package') }} : {{ $package['package'] }} <br></h3>
                                            <span>
                                                {{ t('_time_limit') }}  : {{ $package['timelimit'] }}
                                                | {{ t('_data_limit') }}  : {{ $package['datalimit'] }}
                                                <br>
                                                {{ t('_validity') }}  : {{ $package['validity'] }}
                                                | {{ t('_price') }}  : {{ $package['price'] }}
                                                | {{ t('_selling_price') }}  : {{ $package['selling_price'] }}
                                            </span>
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

    <script>
        $(document).ready(function () {
            $('.quick').click(function () {
                loadpage(this.id);
            });
        });
    </script>
</div>
