<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/svg+xml" href="{{ Vite::asset('resources/logo/kiloweb_favicon.svg') }}">
    <title>Weighing Receipt #{{ $weighing->id }} | KiloWeb</title>
    <style>
        :root { color-scheme: light; font-family: Arial, Helvetica, sans-serif; color: #162326; }
        * { box-sizing: border-box; }
        body { margin: 0; padding: 32px 16px; background: #eef3f4; }
        .receipt { width: min(100%, 620px); margin: 0 auto; padding: 36px; border: 1px solid #d6e1e2; border-radius: 16px; background: #fff; box-shadow: 0 12px 32px #122a2d12; }
        .receipt-header { padding-bottom: 24px; border-bottom: 2px solid #0f7c8a; }
        .brand { margin: 0; color: #0f7c8a; font-size: 28px; font-weight: 800; letter-spacing: .02em; }
        .receipt-title { margin: 8px 0 0; font-size: 16px; font-weight: 500; color: #536467; }
        .receipt-number { margin: 24px 0 8px; color: #536467; font-size: 14px; }
        .receipt-number strong { color: #162326; }
        .receipt-details { margin: 0; }
        .receipt-row { display: flex; justify-content: space-between; gap: 20px; padding: 15px 0; border-bottom: 1px solid #e5ebec; }
        .receipt-row dt { color: #536467; }
        .receipt-row dd { margin: 0; text-align: right; font-weight: 700; overflow-wrap: anywhere; }
        .receipt-row.total { margin-top: 8px; border-bottom: 0; font-size: 22px; }
        .receipt-note { margin: 24px 0 0; color: #536467; font-size: 13px; line-height: 1.5; }
        .receipt-actions { display: flex; justify-content: center; margin: 24px auto 0; }
        .receipt-actions button { min-height: 44px; padding: 10px 18px; border: 0; border-radius: 8px; background: #0f7c8a; color: #fff; font: inherit; font-weight: 700; cursor: pointer; }
        @media print {
            @page { margin: 14mm; }
            body { padding: 0; background: #fff; }
            .receipt { width: 100%; border: 0; border-radius: 0; box-shadow: none; padding: 0; }
            .receipt-actions { display: none; }
        }
    </style>
</head>
<body>
    <main class="receipt">
        <header class="receipt-header">
            <p class="brand">KiloWeb</p>
            <h1 class="receipt-title">Customer Weighing Receipt</h1>
        </header>

        <p class="receipt-number">Receipt number: <strong>#{{ $weighing->id }}</strong></p>

        <dl class="receipt-details">
            <div class="receipt-row">
                <dt>Customer</dt>
                <dd>{{ $weighing->user?->name ?? 'Customer' }}</dd>
            </div>
            <div class="receipt-row">
                <dt>Date and time</dt>
                <dd>{{ $weighing->weighed_at?->setTimezone('Asia/Manila')->format('F j, Y, g:i A') ?? '—' }} (Asia/Manila)</dd>
            </div>
            <div class="receipt-row">
                <dt>Gross Weight</dt>
                <dd>{{ number_format((float) $weighing->gross_weight_kg, 3) }} kg</dd>
            </div>
            <div class="receipt-row"><dt>Tare Weight</dt><dd>{{ number_format((float) $weighing->tare_weight_kg, 3) }} kg</dd></div>
            <div class="receipt-row">
                <dt>Net Weight</dt>
                <dd>{{ number_format((float) $weighing->net_weight_kg, 3) }} kg</dd>
            </div>
            <div class="receipt-row">
                <dt>Weight range</dt>
                <dd>{{ $weighing->range_label ?: 'No matching range' }}</dd>
            </div>
            <div class="receipt-row">
                <dt>Price per kg</dt>
                <dd>{{ $pricePerKg === null ? 'Not applicable' : '₱'.number_format((float) $pricePerKg, 2).'/kg' }}</dd>
            </div>
            <div class="receipt-row total">
                <dt>Total price</dt>
                <dd>₱{{ number_format((float) $weighing->price, 2) }}</dd>
            </div>
        </dl>

        <p class="receipt-note">This receipt records the saved weighing details in KiloWeb.</p>
    </main>

    <div class="receipt-actions">
        <button type="button" onclick="window.print()">Print or save as PDF</button>
    </div>
</body>
</html>
