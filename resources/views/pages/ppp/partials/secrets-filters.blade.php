<div class="row">
    <div class="col-6 pd-t-5 pd-b-5">
        <div class="input-group">
            <div class="input-group-4 col-box-4">
                <input id="filterTable" type="text" style="padding:5.8px;" class="group-item group-item-l" placeholder="{{ t('_search') }}">
            </div>
            <div class="input-group-4 col-box-4">
                <select style="padding:5px;" class="group-item group-item-m" onchange="location = this.value; loader()" title="Filter by Profile">
                    <option>{{ t('_profile') }}</option>
                    <option value="{{ $show_all_url }}" @selected($show_all_selected)>{{ t('_show_all') }}</option>
                    @foreach ($profile_options as $option)
                        <option value="{{ $option['url'] }}" @selected($option['selected'])>{{ $option['name'] }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>
</div>
<br>
