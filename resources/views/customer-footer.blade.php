<footer class="portal-footer">
  <div class="portal-footer-meta">
    <span>{{ App\Shop::CONTACT['address'] }}</span>
    <span>·</span>
    <a href="mailto:{{ App\Shop::CONTACT['email'] }}">{{ App\Shop::CONTACT['email'] }}</a>
    <span>·</span>
    <a href="{{ App\Shop::CONTACT['phone_href'] }}">{{ App\Shop::CONTACT['phone_display'] }}</a>
    <span>·</span>
    <a href="{{ App\Shop::CONTACT['whatsapp_href'] }}" target="_blank" rel="noopener noreferrer">WhatsApp &#8599;</a>
  </div>
  <div class="portal-footer-socials" aria-label="Official social media">
    <a href="{{ App\Shop::CONTACT['facebook'] }}" target="_blank" rel="noopener noreferrer" aria-label="Facebook">FB</a>
    <a href="{{ App\Shop::CONTACT['instagram'] }}" target="_blank" rel="noopener noreferrer" aria-label="Instagram">INSTAGRAM</a>
    <a href="{{ App\Shop::CONTACT['youtube'] }}" target="_blank" rel="noopener noreferrer" aria-label="YouTube">YOUTUBE</a>
  </div>
</footer>
