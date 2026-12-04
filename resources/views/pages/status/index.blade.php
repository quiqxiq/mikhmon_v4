<!DOCTYPE html>
<html>
<head>
    <title>{{ $title }}</title>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
    <meta http-equiv="pragma" content="no-cache" />
    <meta name="viewport" content="width=device-width; initial-scale=1.0; maximum-scale=1.0;"/>
    <!-- Font Awesome -->
    <link rel="stylesheet" type="text/css" href="../css/font-awesome/css/font-awesome.min.css" />
    <!-- App UI -->
    <link rel="stylesheet" href="../css/mikhmon-ui.{{ $theme }}.min.css">
    <link rel="stylesheet" href="../css/mikhmon-ui.shared.css?v={{ $shared_version }}">
    <link rel="stylesheet" href="../css/modern.css?v={{ $modern_version }}">
    <link rel="icon" href="../img/favicon.png" />
    <script>
        function goBack() {
            window.history.back();
        }
    </script>
</head>
<body class="mm-theme-{{ $theme }}">
<div class="login-box" style="padding-top: 10px;">
    <h3 class="text-center">Status Voucher<br>{{ $hotspotname }}</h3>
    <p class="text-center" id="date1">{{ $labels['date'] }} : {{ $today }}<br></p>
    <form autocomplete="off" class="form" method="post" action="">
        <div class="input-group">
            <div class="input-group-7">
                <input type="text" class="group-item group-item-l" name="nama" placeholder="{{ $labels['code'] }}" autofocus required="1" />
            </div>
            <div class="input-group-5">
                <button type="submit" style="cursor: pointer; padding: 2.5px;" class="group-item group-item-r"><i class="fa fa-search"></i> {{ $labels['check'] }}</button>
            </div>
        </div>
    </form>
    @if ($notice !== '')
        <h3 class="text-center">User <i style="color:#008CCA;">{{ $requested }}</i> {{ $notice }}</h3>
    @endif
    @if (count($rows) > 0)
        @include('pages.status.partials.user-details', ['rows' => $rows])
    @endif
</div>
</body>
</html>
