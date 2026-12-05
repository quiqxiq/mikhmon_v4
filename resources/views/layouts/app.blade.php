@php
    $themeName = $theme ?? 'dark';
    $root = dirname(__DIR__, 3) . '/public';
@endphp
<!DOCTYPE html>
<html>
<head>
    <title>MIKHMON {{ $hotspotname ?? '' }}</title>
    <meta charset="utf-8">
    <meta http-equiv="cache-control" content="private" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="{{ $themecolor ?? '#3a4149' }}" />
    <link rel="stylesheet" type="text/css" href="css/font-awesome/css/font-awesome.min.css" />
    <link rel="stylesheet" href="css/mikhmon-ui.{{ $themeName }}.min.css">
    <link rel="stylesheet" href="css/mikhmon-ui.shared.css?v={{ is_file($root . '/css/mikhmon-ui.shared.css') ? filemtime($root . '/css/mikhmon-ui.shared.css') : '1' }}">
    <link rel="stylesheet" href="css/modern.css?v={{ is_file($root . '/css/modern.css') ? filemtime($root . '/css/modern.css') : '1' }}">
    <link rel="icon" href="./img/favicon.png" />
    <script src="js/jquery.min.js"></script>
    <link href="css/pace.{{ $themeName }}.css" rel="stylesheet" />
    <script src="js/pace.min.js"></script>
</head>
<body class="mm-theme-{{ $themeName }}">
<div class="wrapper">
{!! $content ?? '' !!}
{!! $scripts ?? '' !!}
</body>
</html>
