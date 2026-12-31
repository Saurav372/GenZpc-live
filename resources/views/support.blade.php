@include('customer-header')
<h1>Technical support</h1>
<article><p>Use the mobile number registered to your order. For direct assistance or offline warranty/defect resolution, call <a href="{{ App\Shop::CONTACT['phone_href'] }}">{{ App\Shop::CONTACT['phone_display'] }}</a>, message us on <a href="{{ App\Shop::CONTACT['whatsapp_href'] }}" target="_blank" rel="noopener noreferrer">WhatsApp</a>, or review our <a href="/policies">store policies</a>.</p>
<form method="post" action="/support">@csrf
<label>Order number<input type="number" name="order" required></label>
<label>Mobile<input name="mobile" required maxlength="10"></label>
<button>Request a code</button>
<label>Verification code<input name="code" inputmode="numeric" maxlength="6"></label>
<label>Describe the issue<input name="message" maxlength="2500"></label>
<button>Open support ticket</button>
</form></article>
@include('customer-footer')
</body></html>
