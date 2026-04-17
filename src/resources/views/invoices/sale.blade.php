<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice {{ $sale->invoice_number }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; font-size: 13px; color: #333; padding: 30px; }

        .header { display: flex; justify-content: space-between; margin-bottom: 30px; }
        .shop-info h1 { font-size: 22px; color: #1a1a1a; }
        .shop-info p { color: #555; margin-top: 3px; }

        .invoice-meta { text-align: right; }
        .invoice-meta h2 { font-size: 24px; color: #2563eb; letter-spacing: 2px; }
        .invoice-meta p { color: #555; margin-top: 4px; }

        .divider { border: none; border-top: 2px solid #e5e7eb; margin: 20px 0; }

        table { width: 100%; border-collapse: collapse; margin-top: 16px; }
        thead tr { background-color: #1e40af; color: white; }
        thead th { padding: 10px 12px; text-align: left; font-size: 12px; text-transform: uppercase; }
        tbody tr:nth-child(even) { background-color: #f9fafb; }
        tbody td { padding: 10px 12px; border-bottom: 1px solid #e5e7eb; }
        .text-right { text-align: right; }

        .totals { margin-top: 20px; margin-left: auto; width: 280px; }
        .totals table { width: 100%; }
        .totals td { padding: 6px 0; }
        .totals .label { color: #6b7280; }
        .totals .value { text-align: right; font-weight: bold; }
        .totals .grand-total td { font-size: 16px; color: #1e40af; border-top: 2px solid #e5e7eb; padding-top: 10px; }

        .footer { margin-top: 40px; text-align: center; color: #9ca3af; font-size: 11px; }
        .badge { display: inline-block; padding: 3px 10px; border-radius: 12px; font-size: 11px; font-weight: bold; }
        .badge-cash { background: #d1fae5; color: #065f46; }
        .badge-online { background: #dbeafe; color: #1e40af; }
    </style>
</head>
<body>

    {{-- HEADER: Shop info + Invoice number --}}
    <div class="header">
        <div class="shop-info">
            @if($settings && $settings->shop_logo)
                <img src="{{ public_path('storage/' . $settings->shop_logo) }}" height="50" alt="Logo" style="margin-bottom:8px;">
            @endif
            <h1>{{ $settings->shop_name ?? 'My Shop' }}</h1>
            @if($settings && $settings->shop_address)
                <p>{{ $settings->shop_address }}</p>
            @endif
            @if($settings && $settings->shop_phone)
                <p>Phone: {{ $settings->shop_phone }}</p>
            @endif
        </div>
        <div class="invoice-meta">
            <h2>INVOICE</h2>
            <p><strong>{{ $sale->invoice_number }}</strong></p>
            <p>Date: {{ $sale->sale_date->format('d M Y') }}</p>
            @if($sale->customer_name)
                <p style="margin-top:8px;"><strong>Bill To:</strong> {{ $sale->customer_name }}</p>
            @endif
            <p style="margin-top:6px;">
                <span class="badge badge-{{ $sale->payment_method }}">
                    {{ strtoupper($sale->payment_method) }}
                </span>
            </p>
        </div>
    </div>

    <hr class="divider">

    {{-- ITEMS TABLE --}}
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Product</th>
                <th class="text-right">Qty</th>
                <th class="text-right">Unit Price</th>
                <th class="text-right">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($sale->items as $i => $item)
            <tr>
                <td>{{ $i + 1 }}</td>
                <td>{{ $item->product_name }}</td>
                <td class="text-right">{{ $item->quantity }}</td>
                <td class="text-right">{{ $settings->currency_symbol ?? 'Rs.' }} {{ number_format($item->unit_price, 2) }}</td>
                <td class="text-right">{{ $settings->currency_symbol ?? 'Rs.' }} {{ number_format($item->total_price, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    {{-- TOTALS --}}
    @php $currency = $settings->currency_symbol ?? 'Rs.'; @endphp
    <div class="totals">
        <table>
            <tr>
                <td class="label">Subtotal</td>
                <td class="value">{{ $currency }} {{ number_format($sale->subtotal, 2) }}</td>
            </tr>
            @if($sale->discount_amount > 0)
            <tr>
                <td class="label">Discount</td>
                <td class="value" style="color: #dc2626;">- {{ $currency }} {{ number_format($sale->discount_amount, 2) }}</td>
            </tr>
            @endif
            @if($sale->vat_amount > 0)
            <tr>
                <td class="label">VAT ({{ $sale->vat_rate }}%)</td>
                <td class="value">{{ $currency }} {{ number_format($sale->vat_amount, 2) }}</td>
            </tr>
            @endif
            <tr class="grand-total">
                <td class="label"><strong>Total</strong></td>
                <td class="value"><strong>{{ $currency }} {{ number_format($sale->total_amount, 2) }}</strong></td>
            </tr>
        </table>
    </div>

    @if($sale->notes)
        <p style="margin-top:30px; color:#6b7280;"><strong>Notes:</strong> {{ $sale->notes }}</p>
    @endif

    <div class="footer">
        <p>Thank you for your business!</p>
        <p style="margin-top:4px;">Generated on {{ now()->format('d M Y, h:i A') }}</p>
    </div>

</body>
</html>
