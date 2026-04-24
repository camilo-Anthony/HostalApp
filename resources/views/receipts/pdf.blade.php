<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Comprobante {{ $receipt->formatNumber() }}</title>
    <style>
        body {
            font-family: 'Helvetica', 'Arial', sans-serif;
            font-size: 14px;
            color: #333;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }

        .header-table {
            margin-bottom: 40px;
        }

        .header-table td {
            vertical-align: top;
        }

        .company-info {
            text-align: left;
        }

        .company-name {
            font-size: 24px;
            font-weight: bold;
            color: #000;
            letter-spacing: -0.5px;
        }

        .receipt-box {
            border: 2px solid #333;
            text-align: center;
            padding: 15px;
            border-radius: 8px;
            width: 250px;
            float: right;
            margin-top: -10px;
        }

        .receipt-type {
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 8px;
            text-transform: uppercase;
        }

        .receipt-number {
            font-size: 18px;
            color: #d32f2f;
            font-weight: bold;
        }

        .client-info td {
            padding: 5px 0;
            border-bottom: 1px dotted #ccc;
        }

        .client-label {
            font-weight: bold;
            width: 120px;
        }

        .items-table th {
            background-color: #f5f5f5;
            padding: 10px;
            text-align: left;
            border-bottom: 2px solid #ddd;
        }

        .items-table td {
            padding: 10px;
            border-bottom: 1px solid #eee;
        }

        .text-right {
            text-align: right;
        }

        .text-center {
            text-align: center;
        }

        .totals-table {
            width: 300px;
            float: right;
        }

        .totals-table td {
            padding: 8px;
        }

        .totals-label {
            font-weight: bold;
            text-align: right;
            border-bottom: 1px solid #eee;
        }

        .totals-value {
            text-align: right;
            border-bottom: 1px solid #eee;
        }

        .grand-total {
            font-size: 18px;
            font-weight: bold;
            background-color: #f5f5f5;
        }

        .footer {
            margin-top: 60px;
            text-align: center;
            font-size: 11px;
            color: #777;
            clear: both;
            padding-top: 20px;
            border-top: 1px solid #ddd;
        }

        .watermark {
            position: absolute;
            top: 30%;
            left: 20%;
            font-size: 100px;
            color: rgba(255, 0, 0, 0.1);
            transform: rotate(-45deg);
            z-index: -1;
        }
    </style>
</head>

<body>
    @if($receipt->status === 'annulled')
        <div class="watermark">ANULADO</div>
    @endif

    <table class="header-table">
        <tr>
            <td class="company-info">
                @php
                    $logo = \App\Models\Setting::getValue('business.logo');
                    $name = \App\Models\Setting::getValue('business.name');
                    $legalName = \App\Models\Setting::getValue('business.legal_name');
                    $address = \App\Models\Setting::getValue('business.address');
                    $phone = \App\Models\Setting::getValue('business.phone');
                    $email = \App\Models\Setting::getValue('business.email');
                    $ruc = \App\Models\Setting::getValue('business.ruc');
                @endphp

                @if($logo && file_exists(public_path($logo)))
                    <img src="{{ public_path($logo) }}" alt="Logo" style="max-height: 60px; margin-bottom: 10px;">
                @else
                    <div class="company-name">{{ strtoupper($name ?? '') }}</div>
                @endif

                <div style="font-size: 12px; color:#555; margin-top:5px;">
                    <strong style="color: #333;">{{ strtoupper($legalName ?? '') }}</strong><br>
                    {{ $address }}<br>
                    Teléfono: {{ $phone }}<br>
                    {{ $email }}
                </div>
            </td>
            <td style="text-align: right;">
                <div class="receipt-box">
                    <div style="font-size:12px; margin-bottom:5px;">RUC: {{ $ruc }}</div>
                    <div class="receipt-type">
                        @if($receipt->type === 'nota')
                            NOTA DE VENTA
                        @else
                            {{ $receipt->type === 'factura' ? 'FACTURA ELECTRÓNICA' : 'BOLETA DE VENTA ELECTRÓNICA' }}
                        @endif
                    </div>
                    <div class="receipt-number">{{ $receipt->formatNumber() }}</div>
                </div>
            </td>
        </tr>
    </table>

    <table class="client-info">
        <tr>
            <td class="client-label">Fecha de Emisión:</td>
            <td>{{ $receipt->issued_at->format('d/m/Y H:i:s') }}</td>
        </tr>
        <tr>
            <td class="client-label">{{ $receipt->type === 'factura' ? 'Razón Social:' : 'Señor(es):' }}</td>
            <td><strong>{{ $receipt->client_name }}</strong></td>
        </tr>
        @if($receipt->client_document)
            <tr>
                <td class="client-label">
                    {{ $receipt->type === 'factura' ? 'RUC:' : ($receipt->type === 'nota' ? 'Doc:' : 'DNI:') }}
                </td>
                <td>{{ $receipt->client_document }}</td>
            </tr>
        @endif
        @if($receipt->client_address)
            <tr>
                <td class="client-label">Dirección:</td>
                <td>{{ $receipt->client_address }}</td>
            </tr>
        @endif
        <tr>
            <td class="client-label">Habitación:</td>
            @if($receipt->stayGroup)
                <td>Grupo {{ $receipt->stayGroup->code }}
                    <span style="color:#777; font-size:11px;">(Múltiples Habitaciones)</span>
                </td>
            @else
                <td>{{ $receipt->stay?->room_number_snapshot ?? 'N/A' }}
                    <span style="color:#777; font-size:11px;">(Check-in:
                        {{ $receipt->stay?->check_in_at?->format('d/m/y') ?? '' }} - Check-out:
                        {{ $receipt->stay?->actual_checkout_at?->format('d/m/y') ?? 'N/A' }})</span>
                </td>
            @endif
        </tr>
    </table>

    <table class="items-table">
        <thead>
            <tr>
                <th width="10%">Cant.</th>
                <th width="50%">Descripción</th>
                <th width="20%" class="text-right">P. Unitario</th>
                <th width="20%" class="text-right">Importe</th>
            </tr>
        </thead>
        <tbody>
            {{-- Estadía --}}
            @if($receipt->stay)
                <tr>
                    <td class="text-center">{{ $receipt->stay->totalNights() }}</td>
                    <td>Noches de Alojamiento (Hab. {{ $receipt->stay->room_number_snapshot }})</td>
                    <td class="text-right">S/ {{ number_format($receipt->type === 'nota' ? $receipt->stay->price_per_night : round($receipt->stay->price_per_night / \App\Models\Receipt::IGV_FACTOR, 2), 2) }}</td>
                    <td class="text-right">S/ {{ number_format($receipt->type === 'nota' ? $receipt->stay->totalAmount() : round($receipt->stay->totalAmount() / \App\Models\Receipt::IGV_FACTOR, 2), 2) }}</td>
                </tr>

                {{-- Consumos de Tienda (if any) --}}
                @php $shopSales = $receipt->stay->sales->where('type', 'room_charge'); @endphp
                @foreach($shopSales as $sale)
                    @foreach($sale->items as $item)
                        <tr>
                            <td class="text-center">{{ $item->quantity }}</td>
                            <td>{{ $item->product_name_snapshot }}</td>
                            <td class="text-right">S/ {{ number_format($receipt->type === 'nota' ? $item->unit_price : round($item->unit_price / \App\Models\Receipt::IGV_FACTOR, 2), 2) }}</td>
                            <td class="text-right">S/ {{ number_format($receipt->type === 'nota' ? $item->subtotal : round($item->subtotal / \App\Models\Receipt::IGV_FACTOR, 2), 2) }}</td>
                        </tr>
                    @endforeach
                @endforeach
            @elseif($receipt->stayGroup)
                @foreach($receipt->stayGroup->stays->where('status', '!=', 'cancelled') as $stay)
                    <tr>
                        <td class="text-center">{{ $stay->totalNights() }}</td>
                        <td>Noches de Alojamiento (Hab. {{ $stay->room_number_snapshot }})</td>
                        <td class="text-right">S/ {{ number_format($receipt->type === 'nota' ? $stay->price_per_night : round($stay->price_per_night / \App\Models\Receipt::IGV_FACTOR, 2), 2) }}</td>
                        <td class="text-right">S/ {{ number_format($receipt->type === 'nota' ? $stay->totalAmount() : round($stay->totalAmount() / \App\Models\Receipt::IGV_FACTOR, 2), 2) }}</td>
                    </tr>
                    @php $shopSales = $stay->sales->where('type', 'room_charge'); @endphp
                    @foreach($shopSales as $sale)
                        @foreach($sale->items as $item)
                            <tr>
                                <td class="text-center">{{ $item->quantity }}</td>
                                <td>{{ $item->product_name_snapshot }}</td>
                                <td class="text-right">S/ {{ number_format($receipt->type === 'nota' ? $item->unit_price : round($item->unit_price / \App\Models\Receipt::IGV_FACTOR, 2), 2) }}</td>
                                <td class="text-right">S/ {{ number_format($receipt->type === 'nota' ? $item->subtotal : round($item->subtotal / \App\Models\Receipt::IGV_FACTOR, 2), 2) }}</td>
                            </tr>
                        @endforeach
                    @endforeach
                @endforeach
            @else
                <tr>
                    <td class="text-center">1</td>
                    <td>Servicios Generales de Alojamiento (Detalle extraviado)</td>
                    <td class="text-right">S/ {{ number_format($receipt->type === 'nota' ? $receipt->total_amount : $receipt->getSubtotalAmount(), 2) }}</td>
                    <td class="text-right">S/ {{ number_format($receipt->type === 'nota' ? $receipt->total_amount : $receipt->getSubtotalAmount(), 2) }}</td>
                </tr>
            @endif
        </tbody>
    </table>

    <table class="totals-table">
        @if($receipt->type !== 'nota')
        <tr>
            <td class="totals-label">Sub Total:</td>
            <td class="totals-value text-right">S/ {{ number_format($receipt->getSubtotalAmount(), 2) }}</td>
        </tr>
        <tr>
            <td class="totals-label">IGV (18%):</td>
            <td class="totals-value text-right">S/ {{ number_format($receipt->getIgvAmount(), 2) }}</td>
        </tr>
        @endif
        <tr class="grand-total">
            <td class="totals-label" style="border:none;">Total a Pagar:</td>
            <td class="totals-value text-right" style="border:none;">S/ {{ number_format($receipt->total_amount, 2) }}
            </td>
        </tr>
    </table>

    <div style="clear: both;"></div>

    @if($receipt->stay && $receipt->stay->cashMovements->count() > 0)
        <div style="margin-top: 40px;">
            <p style="font-weight: bold; font-size: 12px; border-bottom: 1px solid #ddd; padding-bottom: 5px;">Detalle de
                Pagos Recibidos:</p>
            <div style="font-size: 11px; color: #555;">
                @foreach($receipt->stay->cashMovements as $payment)
                    > {{ $payment->created_at->format('d/m/Y H:i') }} - {{ ucfirst($payment->method) }} - S/
                    {{ number_format($payment->amount, 2) }}
                    {{ $payment->reference ? '(Ref: ' . $payment->reference . ')' : '' }}<br>
                @endforeach
            </div>
        </div>
    @endif

    @if($receipt->type !== 'nota' && $receipt->sunat_hash)
        <table style="margin-top: 20px; border: none; width: 100%;">
            <tr>
                <td style="width: 120px; text-align: center; border: none;">
                    {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::size(100)->margin(0)->generate($ruc . '|' . ($receipt->type === 'factura' ? '01' : '03') . '|' . explode('-', $receipt->formatNumber())[0] . '|' . explode('-', $receipt->formatNumber())[1] . '|' . number_format($receipt->getIgvAmount(), 2, '.', '') . '|' . number_format($receipt->total_amount, 2, '.', '') . '|' . $receipt->issued_at->format('Y-m-d') . '|' . ($receipt->type === 'factura' ? '6' : '1') . '|' . $receipt->client_document . '|' . $receipt->sunat_hash) !!}
                </td>
                <td style="vertical-align: top; border: none; padding-left: 15px;">
                    <div style="font-size: 11px; margin-bottom: 5px;"><strong>Hash de validación:</strong></div>
                    <div style="font-family: monospace; font-size: 10px; word-break: break-all; background: #f9f9f9; padding: 5px; border: 1px solid #ddd; max-width: 300px;">
                        {{ $receipt->sunat_hash }}
                    </div>
                </td>
            </tr>
        </table>
    @endif

    <div class="footer">
        @if($receipt->type === 'nota')
            Comprobante de Control Interno sin valor fiscal para Sustento Tributario.<br>
        @else
            Representación impresa de la {{ $receipt->type === 'factura' ? 'Factura' : 'Boleta' }} de Venta Electrónica.<br>
            Consulte su comprobante en <a href="https://ww1.sunat.gob.pe/ol-ti-itconsvalicpe/ConsValiCpe.htm" style="color: #666;">SUNAT</a><br>
        @endif
        Generado por HostalApp a las {{ now()->format('d/m/Y H:i:s') }}
        @if($receipt->status === 'annulled')
            <br><br><strong style="color:red; font-size:14px;">ESTE DOCUMENTO HA SIDO ANULADO</strong>
        @endif
    </div>
</body>

</html>