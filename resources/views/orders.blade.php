@php
$lines=DB::table('order_lines')->whereIn('order_id',$orders->pluck('id'))->get()->groupBy('order_id');
$money=fn($n)=>'₹'.number_format($n/100,2);
@endphp
@forelse($orders as $o)
<article class="order">
<small>GROUP {{ strtoupper(substr($o->batch,0,8)) }} · {{ $o->created_at }} UTC · {{ ucfirst($o->mode) }}</small>
<h2>#{{ $o->id }} · {{ $o->kind }} · {{ $o->status }}</h2>
@if($staff)
@php($contact=json_decode($o->contact))
<p>{{ $contact->name }} · {{ $contact->email }} · {{ $contact->mobile }}<br>{{ $contact->address }} {{ $contact->pin }}</p>
@endif
@foreach($lines[$o->id] as $line)
@php($p=json_decode($line->snapshot))
<div class="pair"><span>{{ $line->qty }} × {{ $p->name }} · {{ $p->option }} <small>{{ $p->sku }}</small></span><b>{{ $money($line->qty*$line->price) }}</b></div>
@endforeach
@if($o->discount)<p>Discount {{ $money($o->discount) }}</p>@endif
<p>Shipping {{ $money($o->shipping) }} · Total {{ $money($o->total) }} · Paid {{ $money($o->paid) }}</p>
@if($o->status==='Awaiting payment')<p>Due now <strong>{{ $money($o->initial) }}</strong> · Reserved until {{ date_create($o->expires,new DateTimeZone('UTC'))->setTimezone(new DateTimeZone('Asia/Kolkata'))->format('d M H:i') }} IST</p>
@elseif($o->paid && $o->paid<$o->total)<p>Balance {{ $money($o->total-$o->paid) }}</p>@endif
@if($o->tracking)
@foreach(DB::table('shipments')->where('order_id',$o->id)->get() as $parcel)
<p>{{ $parcel->reference }} · {{ $parcel->delivered_at?'Delivered '.$parcel->delivered_at.' UTC':'Dispatched' }}</p>
@if($staff && !$parcel->delivered_at && App\Staff::can('orders.ship'))<form method="post" action="/admin/parcel/{{ $parcel->id }}">@csrf<button>Record parcel delivery</button></form>@endif
@endforeach
@endif
@if($o->deduction)<p>Approved cancellation deduction ₹{{ number_format($o->deduction/100,2) }}</p>@endif
@if($staff && $o->status==='Cancellation review')<p>Reason · {{ DB::table('cancellations')->where(['order_id'=>$o->id,'attempt'=>$o->attempts])->value('reason') }}</p>@endif
@if($staff)
@if(in_array($o->status,['Processing','Assembling','Packed','Ready for pickup','Paid at pickup','Dispatched','Delivered','Collected']))<a href="/admin/packing/{{ $o->id }}" target="_blank">Print packing slip & label ↗</a>@endif
@if(App\Staff::can('orders.invoice'))<button type="button" class="small ghost" data-open="invoice-drawer" data-fill="{{ json_encode(['action' => '/admin/invoice/'.$o->id, 'title' => 'Tally & fees · Order #'.$o->id, 'invoice' => $o->invoice, 'fees' => $o->fees / 100, 'total' => $money($o->total), 'paid' => $money($o->paid)]) }}">{{ $o->invoice ? 'Tally '.$o->invoice.' · Edit' : 'Record Tally invoice & fees' }}</button>@endif
@endif
@if(!$staff && App\Gateway::enabled() && App\Gateway::due($o)>0)<form method="post" action="/payu/{{ $o->id }}">@csrf<button>Pay ₹{{ number_format(App\Gateway::due($o)/100,2) }} in sandbox</button></form>@endif
@php($actions=App\Commerce::actions($o,$staff))
@if(count($actions))
<form action="{{ $staff?'/admin':'' }}/orders/{{ $o->id }}" method="post">@csrf
@if(($staff && !in_array($o->status,['Ready for pickup','Paid at pickup'])) || in_array('Request cancellation',$actions))<input name="note" placeholder="{{ $staff?'Tracking, settlement reference or reason':'Reason for cancellation' }}" maxlength="160">@endif
@if($staff && $o->status==='Cancellation review')<label>Approved deduction ₹<input type="number" name="deduction" value="0" step="0.01" min="0"></label>@endif
@if($staff && $o->status==='Packed')<small>Separate multiple tracking references with commas. Record collection together.</small>@endif
@foreach($actions as $action) @continue($staff && !App\Staff::can(App\Staff::orderPermission($action))) <button name="action" value="{{ $action }}">{{ $action }}</button> @endforeach
</form>
@endif
@if(!$staff)
<details><summary>Technical support</summary><form method="post" action="/orders/{{ $o->id }}/support">@csrf<input name="message" required maxlength="2500" placeholder="Describe the issue"><button>Send request</button></form></details>
@endif
</article>
@empty<p>No orders yet.</p>@endforelse
@include('pager',['pages'=>$orders])
@if($staff && App\Staff::can('orders.invoice'))
<x-sheet id="invoice-drawer" title="Tally & fees" subtitle="Match this order to its Tally invoice and record the real payment and courier fees." action="/admin/invoice/0" submit="Save">
<div class="sheet-stats" style="grid-template-columns:1fr 1fr"><div><small>Order total</small><b data-text="total"></b></div><div><small>Paid</small><b data-text="paid"></b></div></div>
<label>Tally invoice number<input name="invoice" required></label>
<label>Actual fees ₹ <small class="hint">(gateway + courier)</small><input name="fees" type="number" min="0" step=".01" required></label>
</x-sheet>
@endif
