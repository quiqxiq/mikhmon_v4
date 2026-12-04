<form method="get" action="./" class="mm-toolbar" id="mmFilterForm">
    <input type="hidden" name="report" value="selling">
    <input type="hidden" name="session" value="{{ $session }}">
    <input type="hidden" name="month_key" id="f-month-key" value="{{ $month_key ?? '' }}">
    <div class="mm-field">
        <label for="f-date-from">Dari tanggal</label>
        <input class="mm-input" id="f-date-from" type="date" name="date_from" value="{{ $date_from ?? '' }}">
    </div>
    <div class="mm-field">
        <label for="f-date-to">Sampai tanggal</label>
        <input class="mm-input" id="f-date-to" type="date" name="date_to" value="{{ $date_to ?? '' }}">
    </div>
    <div class="mm-field">
        <label for="f-month-name">Bulan</label>
        <select class="mm-select" id="f-month-name" name="month_name">
            <option value="">Semua bulan</option>
            @foreach ($month_options as $mNum => $mLabel)
                @php($mValue = str_pad((string)$mNum, 2, '0', STR_PAD_LEFT))
                <option value="{{ $mValue }}" @selected($month_name === $mValue)>{{ $mLabel }}</option>
            @endforeach
        </select>
    </div>
    <div class="mm-field">
        <label for="f-year">Tahun</label>
        <select class="mm-select" id="f-year" name="year">
            <option value="">Semua tahun</option>
            @foreach ($year_options as $y)
                <option value="{{ $y }}" @selected($year === $y)>{{ $y }}</option>
            @endforeach
        </select>
    </div>
    <div class="mm-field">
        <label for="f-server">Server</label>
        <select class="mm-select" id="f-server" name="server">
            <option value="">Semua server</option>
            @foreach ($server_options as $opt)
                <option value="{{ $opt['value'] }}" @selected($server_filter === $opt['value'])>{{ $opt['label'] }}</option>
            @endforeach
        </select>
    </div>
    <div class="mm-field">
        <label for="f-q">Cari</label>
        <input class="mm-input" id="f-q" type="search" name="q" value="{{ $q }}" placeholder="username / komentar / profil">
    </div>
    <button class="btn bg-primary" type="submit"><i class="fa fa-search"></i> Filter</button>
    <a class="btn bg-secondary" id="mmFilterReset" href="./?report=selling&session={{ urlencode($session) }}"><i class="fa fa-eraser"></i> Reset</a>
</form>
