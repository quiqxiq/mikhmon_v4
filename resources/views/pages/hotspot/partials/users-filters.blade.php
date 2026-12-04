<div class="row">
    <div class="col-6 pd-t-5 pd-b-5">
        <div class="input-group">
            <div class="input-group-4 col-box-4">
                <input id="filterTable" type="text" style="padding:5.8px;" class="group-item group-item-l" placeholder="{{ t('_search') }}">
            </div>
            <div class="input-group-4 col-box-4">
                <select style="padding:5px;" class="group-item group-item-m" onchange="if (this.value) { window.location.assign(this.value); }" title="Filter by Profile">
                    <option value="" @if ($profile_blank_selected) selected @endif disabled>{{ t('_profile') }} </option>
                    <option value="{{ $show_all_url }}" @if ($show_all_selected) selected @endif>{{ t('_show_all') }}</option>
                    @foreach ($profile_options as $profile)
                        <option value="{{ $profile['url'] }}" @if ($profile['selected']) selected @endif>{{ $profile['name'] }}({{ $profile['count'] }})</option>
                    @endforeach
                </select>
            </div>
            <div class="input-group-4 col-box-4">
                <select style="padding:5px;" class="group-item group-item-r" id="comment" name="comment">
                    @if ($comment_blank_visible)
                        <option value="">{{ t('_comment') }}</option>
                    @endif
                    @foreach ($comment_options as $comment)
                        <option value="{{ $comment['value'] }}">{{ $comment['label'] }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>
    <div class="col-6">
        @if ($comm !== '')
            <button class="btn bg-red" data-mm-load data-mm-loader data-mm-confirm="Are you sure to delete username by comment ({{ $comm }})?" data-mm-url="{{ $delete_by_comment_url }}" title="Remove user by comment {{ $comm }}"><i class="fa fa-trash"></i> {{ t('_by_comment') }}</button>
        @elseif ($exp === '1')
            <button class="btn bg-red" data-mm-load data-mm-loader data-mm-confirm="Are you sure to delete users?" data-mm-url="{{ $delete_expired_url }}" title="Remove user expired"><i class="fa fa-trash"></i> Expired Users</button>
        @endif
        <button class="btn bg-primary" title="Print" onclick="printV('qr','no');"><i class="fa fa-print"></i> {{ t('_print_default') }}</button>
        <button class="btn bg-primary" title="Print QR" onclick="printV('qr','yes');"><i class="fa fa-print"></i> {{ t('_print_qr') }}</button>
        <button class="btn bg-primary" title="Print Small" onclick="printV('small','yes');"><i class="fa fa-print"></i> {{ t('_print_small') }}</button>
        <button class="btn bg-green" title="Print New" onclick="printV('tpl','new');"><i class="fa fa-print"></i> {{ t('_print_new') }}</button>
    </div>
</div>
