<!doctype html><html lang="en"><meta charset="utf-8"><title>GENZPC #{{ $order->id }}</title><style>body{font:16px system-ui;max-width:780px;margin:40px auto}li{padding:14px;border-bottom:1px solid #888}section{border:2px dashed;padding:18px;margin-top:48px}@media print{button{display:none}}</style>
<button onclick="window.print()">Print slip and label</button>
<h1>GENZPC · Packing slip #{{ $order->id }}</h1><p>Dispatch all items together · {{ $order->mode }}</p>
<ul>@foreach($lines as $l)<li>{{ $l->qty }} × {{ json_decode($l->snapshot)->name }} · {{ json_decode($l->snapshot)->sku }}</li>@endforeach</ul>
@php($c=json_decode($order->contact))
<section><b>GENZPC / #{{ $order->id }}</b><h2>{{ $c->name }}</h2><p>{{ $c->mobile }}</p><p>{{ $c->address }} {{ $c->pin }}</p><p>{{ $order->tracking }}</p></section></html>
