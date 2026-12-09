<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        @page { margin: 32px 36px 48px; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 10.5px; color: #1f2937; }
        h1 { font-size: 18px; margin: 0; }
        h2 { font-size: 13px; margin: 18px 0 6px; }
        .muted { color: #6b7280; }
        .header { border-bottom: 2px solid #1f2937; padding-bottom: 8px; margin-bottom: 12px; }
        .header .kind { font-size: 11px; text-transform: uppercase; letter-spacing: 1px; color: #6b7280; }
        table { width: 100%; border-collapse: collapse; }
        table.meta td { padding: 2px 0; vertical-align: top; }
        table.meta td.label { width: 90px; color: #6b7280; }
        table.data th, table.data td { border: 1px solid #d1d5db; padding: 5px 7px; }
        table.data th { background: #f3f4f6; text-align: left; font-size: 9.5px; text-transform: uppercase; }
        table.data td.num, table.data th.num { text-align: right; }
        table.data tr.total td { font-weight: bold; background: #f9fafb; }
        .categories { font-size: 9px; color: #6b7280; }
        .page-break { page-break-after: always; }
        .footer { position: fixed; bottom: -30px; left: 0; right: 0; font-size: 8.5px; color: #6b7280; text-align: center; }
    </style>
</head>
<body>
    <div class="footer">{{ $school->name }} &middot; Generated {{ $generatedAt->format('M j, Y g:i A T') }} by ClassPilot</div>
    @yield('content')
</body>
</html>
