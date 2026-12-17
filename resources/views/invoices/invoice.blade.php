{{-- Invoice PDF (InvoiceService), design A "Korporat". dompdf renders CSS 2.1: tables for layout, no flex or grid.
     Fonts are the brand's own TTF files (resources/fonts/invoice), colors and logo come from the admin settings ($design). --}}
@php
    $statusColor = match ($status->value) {
        'paid' => '#1d5e34',
        'pending' => '#7a4d00',
        default => '#5a464a',
    };
    $statusLabel = $status->value === 'paid' ? __('Paid in full') : $status->label();
    $icon = $status->value === 'paid'
        ? '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 16 16"><circle cx="8" cy="8" r="6.5" fill="none" stroke="'.$statusColor.'" stroke-width="2"/><path d="M5 8.2l2 2 4-4.4" fill="none" stroke="'.$statusColor.'" stroke-width="2"/></svg>'
        : '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 16 16"><circle cx="8" cy="8" r="6.5" fill="none" stroke="'.$statusColor.'" stroke-width="2"/><path d="M8 4.5V8l2.2 1.6" fill="none" stroke="'.$statusColor.'" stroke-width="2"/></svg>';
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('Invoice') }} {{ $order->number }}</title>
    <style>
        @font-face { font-family: 'Figtree'; font-weight: 400; src: url('{{ $design['fonts'] }}/Figtree-Regular.ttf') format('truetype'); }
        @font-face { font-family: 'Figtree'; font-weight: 600; src: url('{{ $design['fonts'] }}/Figtree-SemiBold.ttf') format('truetype'); }
        @font-face { font-family: 'Figtree'; font-weight: 700; src: url('{{ $design['fonts'] }}/Figtree-Bold.ttf') format('truetype'); }
        @font-face { font-family: 'Fraunces'; font-weight: 600; src: url('{{ $design['fonts'] }}/Fraunces-SemiBold.ttf') format('truetype'); }

        @page { margin: 56px 56px 96px; }
        body { font-family: 'Figtree', 'DejaVu Sans', sans-serif; font-size: 13px; line-height: 1.35; color: #2b2024; margin: 0; }
        table { width: 100%; border-collapse: collapse; }
        td, th { vertical-align: top; padding: 0; }
        p { margin: 0; }
        .label { font-size: 10px; font-weight: 600; letter-spacing: 0.8px; text-transform: uppercase; color: #6b5a5e; }
        .soft { color: #5a464a; }
        .num { text-align: right; white-space: nowrap; }
        .display { font-family: 'Fraunces', 'DejaVu Serif', serif; font-weight: 600; }

        .head td { padding-bottom: 22px; border-bottom: 2px solid #3a2a2e; }
        .meta { margin-top: 24px; border: 1px solid #e6d9d4; }
        .meta td { width: 25%; padding: 11px 14px; border-right: 1px solid #e6d9d4; }
        .meta td.last { border-right: 0; }
        .meta .value { margin-top: 3px; font-weight: 600; }
        .parties { margin-top: 28px; }
        .parties td { width: 50%; padding-right: 24px; }
        .parties .name { margin-top: 5px; font-size: 15px; font-weight: 700; }

        .items { margin-top: 30px; }
        .items th { background: #f7efea; padding: 9px 12px; font-size: 10px; font-weight: 600; letter-spacing: 0.8px; text-transform: uppercase; color: #5a464a; text-align: left; border-bottom: 1px solid #3a2a2e; }
        .items th.num { text-align: right; }
        .items td { padding: 13px 12px; border-bottom: 1px solid #e6d9d4; }

        .bottom { margin-top: 24px; }
        .details td { padding: 2px 0; font-size: 12px; }
        .details td.key { width: 96px; color: #6b5a5e; }
        .sums td { padding: 5px 12px; }
        .sums .rule td { border-bottom: 1px solid #e6d9d4; padding-bottom: 8px; }
        .total { margin-top: 10px; border-radius: 6px; }
        .total td { padding: 13px 16px; color: #ffffff; vertical-align: middle; }

        .footer { position: fixed; bottom: -64px; left: 0; right: 0; padding-top: 14px; border-top: 1px solid #e6d9d4; font-size: 11px; color: #6b5a5e; }
    </style>
</head>
<body>
    <div class="footer">
        <table>
            <tr>
                <td style="width: 62%; padding-right: 24px;">{{ $design['footer_note'] }} {{ __('This invoice was generated electronically and is valid without a signature.') }}</td>
                <td class="num">@if ($seller['email'] !== ''){{ $seller['email'] }}@endif</td>
            </tr>
        </table>
    </div>

    <table class="head">
        <tr>
            <td>
                @if ($design['show_logo'] && $logo)
                    <img src="{{ $logo }}" alt="{{ $seller['name'] }}" style="width: 168px; height: auto;">
                    <div style="height: 14px;"></div>
                    @if ($seller['named'])
                        <p style="font-size: 12px; font-weight: 600;">{{ $seller['name'] }}</p>
                    @endif
                @else
                    <p class="display" style="font-size: 20px;">{{ $seller['name'] }}</p>
                @endif
                @if ($seller['address'] !== '')
                    <p class="soft" style="font-size: 12px;">{!! nl2br(e($seller['address'])) !!}</p>
                @endif
                @if ($seller['tax_id'] !== '')
                    <p class="soft" style="font-size: 12px;">{{ __('Tax ID (NPWP)') }} {{ $seller['tax_id'] }}</p>
                @endif
            </td>
            <td style="text-align: right; width: 40%;">
                <p class="display" style="font-size: 40px; line-height: 1; color: {{ $design['title_color'] }};">{{ __('Invoice') }}</p>
                <p style="margin-top: 8px; font-size: 14px; font-weight: 600; letter-spacing: 0.3px;">{{ $order->number }}</p>
            </td>
        </tr>
    </table>

    <table class="meta">
        <tr>
            <td>
                <p class="label">{{ __('Invoice date') }}</p>
                <p class="value">{{ $issued_at }}</p>
            </td>
            <td>
                @if ($paid)
                    <p class="label">{{ __('Paid on') }}</p>
                    <p class="value">{{ $paid_at ?? '—' }}</p>
                @else
                    <p class="label">{{ __('Pay before') }}</p>
                    <p class="value">{{ $due_at ?? '—' }}</p>
                @endif
            </td>
            <td>
                <p class="label">{{ __('Method') }}</p>
                <p class="value">{{ $payment['method'] ?? '—' }}</p>
            </td>
            <td class="last">
                <p class="label">{{ __('Status') }}</p>
                <p class="value" style="color: {{ $statusColor }};"><img src="data:image/svg+xml;base64,{{ base64_encode($icon) }}" alt="" style="width: 13px; height: 13px; vertical-align: -2px;"> {{ $statusLabel }}</p>
            </td>
        </tr>
    </table>

    <table class="parties">
        <tr>
            <td>
                <p class="label">{{ __('Billed to') }}</p>
                <p class="name">{{ $customer['name'] }}</p>
                <p class="soft">{{ $customer['email'] }}</p>
            </td>
            <td style="padding-right: 0;">
                <p class="label">{{ __('Plan') }}</p>
                <p class="name">{{ $item['name'] }}</p>
                <p class="soft">
                    @if ($item['coverage'])
                        {{ __('Active :period', ['period' => $item['coverage']]) }}
                    @else
                        {{ __('Starts once the payment is confirmed') }}
                    @endif
                </p>
            </td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th>{{ __('Description') }}</th>
                <th style="width: 110px;">{{ __('Period') }}</th>
                <th class="num" style="width: 36px;">{{ __('Qty') }}</th>
                <th class="num" style="width: 96px;">{{ __('Price') }}</th>
                <th class="num" style="width: 96px;">{{ __('Amount') }}</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>
                    <p style="font-weight: 700;">{{ $item['name'] }}</p>
                    @if ($item['description'] !== '')
                        <p style="font-size: 12px; color: #6b5a5e;">{{ $item['description'] }}</p>
                    @endif
                </td>
                <td class="soft">{{ $item['period'] }}@if ($item['duration'])<br>{{ $item['duration'] }}@endif</td>
                <td class="num">1</td>
                <td class="num">{{ $unit_price }}</td>
                <td class="num" style="font-weight: 600;">{{ $subtotal }}</td>
            </tr>
        </tbody>
    </table>

    <table class="bottom">
        <tr>
            <td style="padding-right: 32px;">
                @if ($paid && $payment)
                    <p class="label">{{ __('Payment details') }}</p>
                    <table class="details" style="margin-top: 6px;">
                        @if ($payment['method'])
                            <tr><td class="key">{{ __('Method') }}</td><td>{{ $payment['method'] }}</td></tr>
                        @endif
                        <tr><td class="key">{{ __('Reference') }}</td><td>{{ $payment['reference'] }}</td></tr>
                        @if ($payment['paid_at'])
                            <tr><td class="key">{{ __('Paid at') }}</td><td>{{ $payment['paid_at'] }}</td></tr>
                        @endif
                    </table>
                @elseif ($status->value === 'pending')
                    <p class="label">{{ __('How to pay') }}</p>
                    <p style="margin-top: 6px; font-size: 12px;">{{ __('Pay from your order page in the dashboard:') }}<br><a href="{{ $order_url }}" style="color: #8e3a46;">{{ __('open order :number', ['number' => $order->number]) }}</a></p>
                @endif
            </td>
            <td style="width: 300px;">
                <table class="sums">
                    <tr @class(['rule' => ! $discount])><td class="soft">{{ __('Subtotal') }}</td><td class="num">{{ $subtotal }}</td></tr>
                    @if ($discount)
                        <tr class="rule"><td class="soft">{{ __('Voucher :code', ['code' => $voucher]) }}</td><td class="num">{{ $discount }}</td></tr>
                    @endif
                </table>
                <table class="total" style="background: {{ $design['total_color'] }};">
                    <tr>
                        <td style="font-weight: 600;">{{ $paid ? __('Total paid') : __('Total due') }}</td>
                        <td class="num display" style="font-size: 22px;">{{ $total }}</td>
                    </tr>
                </table>
                <table class="sums" style="margin-top: 4px;">
                    <tr><td class="soft" style="font-size: 12px;">{{ __('Amount due') }}</td><td class="num soft" style="font-size: 12px;">{{ $balance }}</td></tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
