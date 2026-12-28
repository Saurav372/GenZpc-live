@include('customer-header')
<h1>Technical support</h1>
<article><p>Use the mobile number registered to your order. For offline warranty or defect resolution, <a href="/policies">contact the store</a>.</p>
<form method="post" action="/support">@csrf
<label>Order number<input type="number" name="order" required></label>
<label>Mobile<input name="mobile" required maxlength="10"></label>
<button>Request a code</button>
<label>Verification code<input name="code" inputmode="numeric" maxlength="6"></label>
<label>Describe the issue<input name="message" maxlength="2500"></label>
<button>Open support ticket</button>
</form></article></body></html>
