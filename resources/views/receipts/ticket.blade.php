<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Ticket {{ $receipt->formatNumber() }}</title>
    <style>
        body {
            font-family: 'Courier New', Courier, monospace;
            font-size: 11px;
            color: #000;
            margin: 0;
            padding: 5px;
            width: 215px; /* Fits inside 226pt */
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .text-left { text-align: left; }
        .font-bold { font-weight: bold; }
        .uppercase { text-transform: uppercase; }
        
        .divider {
            border-bottom: 1px dashed #000;
            margin: 5px 0;
        }
        
        table { width: 100%; border-collapse: collapse; }
        td, th { padding: 2px 0; vertical-align: top; }
        
        .header-title { font-size: 14px; margin-bottom: 2px; }
        .qr-container { text-align: center; margin: 10px 0; }
        .qr-container svg { width: 100px; height: 100px; }
    </style>
</head>
<body>

    @php
        $name = \App\Models\Setting::getValue('business.name') ?? 'HOSTAL APP';
        $legalName = \App\Models\Setting::getValue('business.legal_name') ?? '';
        $address = \App\Models\Setting::getValue('business.address') ?? '';
        $phone = \App\Models\Setting::getValue('business.phone') ?? '';
        $ruc = \App\Models\Setting::getValue('business.ruc') ?? '';
    @endphp

    <div class="text-center">
        <div class="font-bold header-title uppercase">{{ $name }}</div>
        @if($legalName)<div class="font-bold">{{ $legalName }}</div>@endif
        <div>RUC: {{ $ruc }}</div>
        <div>{{ $address }}</div>
        <div>Cel: {{ $phone }}</div>
        <div class="divider"></div>
        
        <div class="font-bold uppercase" style="font-size:12px; margin: 5px 0;">
            @if($receipt->type === 'nota')
                NOTA DE VENTA
            @else
                {{ $receipt->type === 'factura' ? 'FACTURA ELECTRÓNICA' : 'BOLETA DE VENTA ELECTRÓNICA' }}
            @endif
        </div>
        <div class="font-bold" style="font-size:14px;">{{ $receipt->formatNumber() }}</div>
        
        <div class="divider"></div>
    </div>

    <table>
        <tr>
            <td width="30%">Fecha:</td>
            <td class="text-right">{{ $receipt->issued_at->format('d/m/Y H:i') }}</td>
        </tr>
        <tr>
            <td>Cliente:</td>
            <td class="text-right">{{ substr($receipt->client_name, 0, 18) }}</td>
        </tr>
        @if($receipt->client_document)
        <tr>
            <td>Doc:</td>
            <td class="text-right">{{ $receipt->client_document }}</td>
        </tr>
        @endif
        <tr>
            <td>Hab:</td>
            <td class="text-right">{{ $receipt->stay?->room_number_snapshot ?? 'N/A' }}</td>
        </tr>
    </table>

    <div class="divider"></div>

    <table style="font-size: 10px;">
        <thead>
            <tr style="border-bottom: 1px solid #000;">
                <th class="text-left" width="15%">Cant</th>
                <th class="text-left" width="60%">Desc</th>
                <th class="text-right" width="25%">Total</th>
            </tr>
        </thead>
        <tbody>
            @if($receipt->stay)
                <tr>
                    <td>{{ $receipt->stay->totalNights() }}x</td>
                    <td>Alojamiento</td>
                    <td class="text-right">{{ number_format($receipt->type === 'nota' ? $receipt->stay->totalAmount() : round($receipt->stay->totalAmount() / \App\Models\Receipt::IGV_FACTOR, 2), 2) }}</td>
                </tr>
                @php $shopSales = $receipt->stay->sales->where('type', 'room_charge'); @endphp
                @foreach($shopSales as $sale)
                    @foreach($sale->items as $item)
                        <tr>
                            <td>{{ (int)$item->quantity }}x</td>
                            <td>{{ substr($item->product_name_snapshot, 0, 12) }}</td>
                            <td class="text-right">{{ number_format($receipt->type === 'nota' ? $item->subtotal : round($item->subtotal / \App\Models\Receipt::IGV_FACTOR, 2), 2) }}</td>
                        </tr>
                    @endforeach
                @endforeach
            @elseif($receipt->stayGroup)
                @foreach($receipt->stayGroup->stays->where('status', '!=', 'cancelled') as $stay)
                    <tr>
                        <td>{{ $stay->totalNights() }}x</td>
                        <td>Alojam. H{{ $stay->room_number_snapshot }}</td>
                        <td class="text-right">{{ number_format($receipt->type === 'nota' ? $stay->totalAmount() : round($stay->totalAmount() / \App\Models\Receipt::IGV_FACTOR, 2), 2) }}</td>
                    </tr>
                    @php $shopSales = $stay->sales->where('type', 'room_charge'); @endphp
                    @foreach($shopSales as $sale)
                        @foreach($sale->items as $item)
                            <tr>
                                <td>{{ (int)$item->quantity }}x</td>
                                <td>{{ substr($item->product_name_snapshot, 0, 12) }}</td>
                                <td class="text-right">{{ number_format($receipt->type === 'nota' ? $item->subtotal : round($item->subtotal / \App\Models\Receipt::IGV_FACTOR, 2), 2) }}</td>
                            </tr>
                        @endforeach
                    @endforeach
                @endforeach
            @else
                <tr>
                    <td>1x</td>
                    <td>Servicios Gen.</td>
                    <td class="text-right">{{ number_format($receipt->type === 'nota' ? $receipt->total_amount : $receipt->getSubtotalAmount(), 2) }}</td>
                </tr>
            @endif
        </tbody>
    </table>

    <div class="divider"></div>

    <table>
        @if($receipt->type !== 'nota')
        <tr>
            <td class="text-right" width="70%">Subtotal:</td>
            <td class="text-right">S/ {{ number_format($receipt->getSubtotalAmount(), 2) }}</td>
        </tr>
        <tr>
            <td class="text-right">IGV (18%):</td>
            <td class="text-right">S/ {{ number_format($receipt->getIgvAmount(), 2) }}</td>
        </tr>
        @endif
        <tr>
            <td class="text-right font-bold" style="font-size: 13px;">TOTAL:</td>
            <td class="text-right font-bold" style="font-size: 13px;">S/ {{ number_format($receipt->total_amount, 2) }}</td>
        </tr>
    </table>

    <div class="divider"></div>

    @if($receipt->type !== 'nota' && $receipt->sunat_hash)
        <div class="qr-container">
            {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::size(100)->generate($ruc . '|' . ($receipt->type === 'factura' ? '01' : '03') . '|' . explode('-', $receipt->formatNumber())[0] . '|' . explode('-', $receipt->formatNumber())[1] . '|' . number_format($receipt->getIgvAmount(), 2, '.', '') . '|' . number_format($receipt->total_amount, 2, '.', '') . '|' . $receipt->issued_at->format('Y-m-d') . '|' . ($receipt->type === 'factura' ? '6' : '1') . '|' . $receipt->client_document . '|' . $receipt->sunat_hash) !!}
        </div>
        <div class="text-center" style="font-size:8px; margin-bottom:5px; word-break: break-all;">
            Hash: {{ $receipt->sunat_hash }}
        </div>
        <div class="text-center" style="font-size: 9px; line-height: 1.2;">
            Representación impresa de la {{ $receipt->type === 'factura' ? 'Factura' : 'Boleta' }} Electrónica.
        </div>
    @elseif($receipt->type === 'nota')
        <div class="text-center" style="font-size: 9px; line-height: 1.2;">
            Control Interno sin valor fiscal para Sustento Tributario.
        </div>
    @endif

    <div class="text-center" style="font-size: 9px; margin-top: 10px;">
        Generado por HostalApp<br>
        {{ now()->format('d/m/Y H:i') }}
    </div>

</body>
</html>
