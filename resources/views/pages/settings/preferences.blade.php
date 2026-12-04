<!DOCTYPE html>
<html>
<head>
    <title>MIKHMON {{ $hotspotname }}</title>
    <meta charset="utf-8">
    <meta http-equiv="cache-control" content="private" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="{{ $themecolor }}" />
    <link rel="stylesheet" type="text/css" href="css/font-awesome/css/font-awesome.min.css" />
    <link rel="stylesheet" href="css/mikhmon-ui.{{ $theme }}.min.css">
</head>
<body class="mm-theme-{{ $theme }}">
<div class="wrapper">
    <center>
        <div style="padding-top:10%;"><i class="fa fa-circle-o-notch fa-spin" style="font-size:40px"></i></div>
        <h3>{{ $message }}</h3>
    </center>
</div>
<script>window.location={!! $redirect_json !!};</script>
</body>
</html>
