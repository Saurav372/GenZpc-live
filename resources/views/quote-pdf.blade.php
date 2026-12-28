<!doctype html><html><head><meta charset="utf-8"><style>body{font:12px "DejaVu Sans";color:#16171c}h1{padding:16px;background:#ffda19}table{width:100%;border-collapse:collapse}td,th{padding:9px;border-bottom:1px solid #ccc;text-align:left}td:last-child{text-align:right}</style></head><body>
<h1>GENZPC / Q{{ $q->id }}</h1>
<h2>Custom PC quotation</h2>
<p>Generated {{ Illuminate\Support\Carbon::parse($q->created_at)->setTimezone('Asia/Kolkata')->format('d M Y H:i:s') }} IST</p>
<p>Price expires {{ Illuminate\Support\Carbon::parse($data->valid_until)->setTimezone('Asia/Kolkata')->format('d M Y H:i:s') }} IST</p>
<p>Link expires {{ Illuminate\Support\Carbon::parse($q->created_at)->addDay()->setTimezone('Asia/Kolkata')->format('d M Y H:i:s') }} IST</p>
<table>@foreach($data->parts as $p)<tr><td>{{ $p->sku }}</td><td>{{ $p->name }} · {{ $p->option }}</td><td>INR {{ number_format($p->price/100,2) }}</td></tr>@endforeach</table>
<h2>Total INR {{ number_format($data->total/100,2) }}</h2>
<p>GST included. Freight confirmed separately. Subject to sales verification and customer approval. A verified 10% advance locks the agreed price. Stock is not reserved by this document.</p>
<p>GENZPC · genzpc26@gmail.com</p></body></html>
