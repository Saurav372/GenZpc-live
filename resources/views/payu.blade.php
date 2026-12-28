@include('customer-header')
<h1>PayU sandbox</h1><p>Test payment of ₹{{ $fields['amount'] }}. Use sandbox credentials only.</p>
<form action="https://test.payu.in/_payment" method="post">
@foreach($fields as $name=>$value)<input type="hidden" name="{{ $name }}" value="{{ $value }}">@endforeach
<button>Continue to PayU sandbox</button></form></body></html>
