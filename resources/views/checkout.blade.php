@include('customer-header')
@php($u=auth()->user())
<h1>Review checkout</h1>
<p><a href="/account">My account</a> · <a href="/#bag">Cart</a></p>
@if($error)<article>{{ $error }}</article>@endif
@if(!$u->email_verified_at || !$u->mobile_verified_at)
<h2>Verify your contact details</h2>
<p>Request a code for each missing contact. Local test delivery shows the private file location.</p>
<section>
@foreach(['email','mobile'] as $channel)
@if(!$u->{$channel.'_verified_at'})
<form method="post" action="/verify">@csrf<input type="hidden" name="channel" value="{{ $channel }}">
<h3>{{ ucfirst($channel) }}</h3>
@if($channel==='mobile')<input type="tel" name="mobile" placeholder="10-digit Indian mobile" maxlength="10">@else<p>{{ $u->email }}</p>@endif
<button>Request code</button>
<label>Already requested a code?<input name="code" placeholder="6-digit code" inputmode="numeric" maxlength="6"></label><button>Verify</button>
</form>
@endif
@endforeach
</section>
@endif
@if($groups)
@php($ready=$u->email_verified_at && $u->mobile_verified_at)
@php($money=fn($n)=>'₹'.number_format($n/100,2))
<p>@foreach(['pickup'=>'Store pickup','delivery'=>'Delivery'] as $key=>$label)<a style="margin-right:24px;opacity:{{ $mode===$key?1:0.65 }}" href="{{ request()->fullUrlWithQuery(['mode'=>$key]) }}">{{ $mode===$key?'● ':'○ ' }}{{ $label }}</a>@endforeach</p>
@if($mode==='delivery')<form method="get" action="/checkout"><input type="hidden" name="mode" value="delivery"><input type="hidden" name="quote" value="{{ $quote }}"><label>Delivery PIN<input name="pin" pattern="[1-9][0-9]{5}" required value="{{ request('pin') }}"></label><button>Check serviceability</button></form>@endif
@if(!$quote)<form method="post" action="/coupon">@csrf<label>Coupon for standalone items<input name="code" placeholder="Enter code or leave blank to clear" value="{{ session('coupon') }}"></label><button>Update discount</button></form>@endif
@foreach($groups as $g)
<article>
<h2>{{ $g['kind']==='PC'?'Custom PC':'Standalone parts' }} · Order {{ $loop->iteration }}</h2>
@foreach($g['lines'] as $line)
<div class="pair"><span>{{ $line['qty'] }} × {{ json_decode($line['snapshot'])->name }}</span><b>{{ $money($line['price']*$line['qty']) }}</b></div>
@endforeach
@if($g['shipping']===null)
@php($ready=false)
<p>Shipping needs staff confirmation. Please contact sales or select pickup.</p>
@else
@if($g['discount'])<p>{{ $g['code']??'Bundle' }} · Saved {{ $money($g['discount']) }}</p>@endif
@foreach($g['freight'] as $parcel)<p>{{ $parcel['count'] }} × {{ $parcel['class'] }} · {{ $money($parcel['charge']) }} · Estimated delivery {{ $parcel['estimate'] }}</p>@endforeach
<p>Freight {{ $money($g['shipping']) }} · GST included</p>
<strong>Due now {{ $money($g['initial']) }} · Balance {{ $money($g['total']-$g['initial']) }}</strong>
@endif
@if($g['kind']==='PC' && !$g['quote_id'])
@php($ready=false)
<p>This build needs a current sales-verified quotation and your approval. Check <a href="/account">your quotes</a> before requesting another.</p>
<form action="/builds" method="post">@csrf<input type="hidden" name="kind" value="quote">
@foreach($g['ids'] as $id)<input type="hidden" name="ids[]" value="{{ $id }}">@endforeach
<button>Request quotation</button></form>
@endif
</article>
@endforeach
@if($ready)
<form method="post" action="/checkout">@csrf
<input type="hidden" name="digest" value="{{ hash('sha256',json_encode($groups)) }}">
<input type="hidden" name="mode" value="{{ $mode }}">
<input type="hidden" name="quote" value="{{ $quote }}">
@if($mode==='delivery')
<label>Delivery address<input required name="address" maxlength="500" value="{{ json_decode($u->address??'{}')->address??'' }}"></label>
<label>PIN code<input required name="pin" pattern="[1-9][0-9]{5}" value="{{ request('pin')??json_decode($u->address??'{}')->pin??'' }}"></label>
@endif
<p>Each order ships or is collected in full. Pickup balance is payable at collection. Delivery balance must clear before dispatch.</p>
<label><input type="checkbox" name="accept" required style="width:auto"> I accept these prices and the <a href="/policies" target="_blank">store policies</a>.</label>
<p><button>Place local test order · {{ $money(array_sum(array_column($groups,'initial'))) }} due</button></p>
</form>
@endif
@elseif(!$error)<p>Your cart is empty. <a href="/#catalog">Shop parts</a></p>@endif
@include('customer-footer')
</body></html>
