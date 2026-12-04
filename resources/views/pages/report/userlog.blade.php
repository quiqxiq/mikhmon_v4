<div class="mm-page">
    {!! $page_header ?? '' !!}

    <section class="mm-card">
        <div class="mm-card-head">
            <h2><i class="fa fa-list"></i> Riwayat Penjualan</h2>
            <span class="mm-muted">Total: <b>{{ number_format($total, 0, ',', '.') }}</b></span>
        </div>
        <div class="mm-card-body">
            <form method="get" action="./" class="mm-toolbar">
                <input type="hidden" name="report" value="userlog">
                <input type="hidden" name="session" value="{{ $session }}">
                <div class="mm-field">
                    <label for="ul-date">Tanggal</label>
                    <input class="mm-input" id="ul-date" type="date" name="date_key" value="{{ $date_key ?? '' }}">
                </div>
                <div class="mm-field">
                    <label for="ul-month">Bulan</label>
                    <input class="mm-input" id="ul-month" type="month" name="month_key" value="{{ $month_key ?? '' }}">
                </div>
                <div class="mm-field">
                    <label for="ul-q">Cari</label>
                    <input class="mm-input" id="ul-q" type="search" name="q" value="{{ $q }}" placeholder="username / komentar / profil">
                </div>
                <div class="mm-field">
                    <label for="ul-server">Server</label>
                    <select class="mm-select" id="ul-server" name="server">
                        <option value="">Semua server</option>
                        @foreach ($server_options as $opt)
                            <option value="{{ $opt['value'] }}" @selected($server_filter === $opt['value'])>{{ $opt['label'] }}</option>
                        @endforeach
                    </select>
                </div>
                <button class="btn bg-primary" type="submit"><i class="fa fa-search"></i> Filter</button>
                <a class="btn bg-secondary" href="./?report=userlog&session={{ urlencode($session) }}"><i class="fa fa-eraser"></i> Reset</a>
            </form>

            @if (empty($cached_hotspot_fresh))
                <script>
                    (function () {
                        var sel = document.getElementById('ul-server');
                        if (!sel) { return; }
                        fetch('./process/hotspot_servers.php?session=' + encodeURIComponent({!! json_encode($session) !!}), {credentials: 'same-origin'})
                            .then(function (r) { return r.json(); })
                            .then(function (d) {
                                if (!d || !d.ok || !Array.isArray(d.options)) { return; }
                                var current = sel.value;
                                while (sel.options.length > 1) { sel.remove(1); }
                                var seen = {};
                                d.options.forEach(function (opt) {
                                    if (!opt || !opt.value || seen[opt.value]) { return; }
                                    seen[opt.value] = true;
                                    var o = document.createElement('option');
                                    o.value = opt.value;
                                    o.textContent = opt.label || opt.value;
                                    if (current === opt.value) { o.selected = true; }
                                    sel.appendChild(o);
                                });
                                if (current && !seen[current]) {
                                    var extra = document.createElement('option');
                                    extra.value = current;
                                    extra.textContent = current === '__none__' ? 'Tanpa server (data lama)' : current;
                                    extra.selected = true;
                                    sel.appendChild(extra);
                                }
                            })
                            .catch(function () {});
                    })();
                </script>
            @endif

            @if ($total === 0)
                {!! $empty_html ?? '' !!}
            @else
                <div class="mm-table-wrap">
                    <table class="mm-table">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Tanggal</th>
                                <th>Jam</th>
                                <th>Server</th>
                                <th>Username</th>
                                <th>Profil</th>
                                <th>Alamat</th>
                                <th>MAC</th>
                                <th>Validity</th>
                                <th class="is-wrap">Komentar</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($rows as $i => $row)
                                <tr>
                                    <td>{{ (int)(($page - 1) * $per_page + $i + 1) }}</td>
                                    <td>{{ $row['date_key'] }}</td>
                                    <td>{{ $row['time_key'] }}</td>
                                    <td>{{ $row['server_name'] }}</td>
                                    <td>{{ $row['username'] }}</td>
                                    <td>{{ $row['profile'] }}</td>
                                    <td>{{ $row['address'] }}</td>
                                    <td>{{ $row['mac'] }}</td>
                                    <td>{{ $row['validity'] }}</td>
                                    <td class="is-wrap">{{ $row['sale_comment'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                {!! $pager_html ?? '' !!}
            @endif
        </div>
    </section>
</div>
