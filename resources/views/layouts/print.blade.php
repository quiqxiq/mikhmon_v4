<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
    <link rel="stylesheet" href="../css/font-awesome/css/font-awesome.min.css">
    <style>
        body { font-family: Arial, Helvetica, sans-serif; color: #111; background: #fff; margin: 18px; font-size: 12px; }
        h1 { margin: 0 0 3px; font-size: 18px; }
        .sub { color: #555; margin: 0 0 12px; }
        .toolbar { margin: 0 0 14px; display: flex; gap: 8px; flex-wrap: wrap; }
        .btn { display: inline-block; padding: 6px 11px; border: 1px solid #bbb; border-radius: 4px; color: #111; text-decoration: none; background: #f5f5f5; font-size: 12px; cursor: pointer; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #999; padding: 4px 6px; vertical-align: top; }
        thead th { background: #eee; text-align: left; font-size: 11px; text-transform: uppercase; }
        td.num, th.num { text-align: right; }
        tfoot td { font-weight: bold; background: #f7f7f7; }
        .warning { border: 1px solid #d39e00; background: #fff8db; padding: 8px 10px; margin: 0 0 12px; }
        @page { size: auto; margin: 8mm; }
        @media print {
            .toolbar { display: none; }
            body { margin: 0; font-size: 10px; }
            thead { display: table-header-group; }
            tr { page-break-inside: avoid; }
        }
    </style>
</head>
<body>
{!! $content !!}
</body>
</html>
