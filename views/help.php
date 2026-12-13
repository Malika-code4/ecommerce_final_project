<?php
/** AI assistance: file reorganised or added as part of the requested MVC folder migration; human review and testing required. */ require_once __DIR__ . '/../core/core.php';head('Help & contact');?>
<section class="about-intro">
<p class="eyebrow">CampusKart</p>
<h2>A better-connected campus community.</h2>
<p>CampusKart brings student shoppers and campus entrepreneurs together in one trusted place to discover products, services, and local talent.</p>
</section>
<div class="about-grid">
<section class="about-card"><p class="eyebrow">Our vision</p><h2>Every campus idea has a place to grow.</h2><p>A connected campus where student creativity and entrepreneurship thrive, and great local ideas can find the community they deserve.</p></section>
<section class="about-card"><p class="eyebrow">Our mission</p><h2>Make local discovery simple.</h2><p>Help students find and support campus businesses through a clear, convenient marketplace for products, services, and bookings.</p></section>
</div>
<section class="help-section">
<p class="eyebrow">Help center</p><h2>Quick answers</h2>
<details><summary>How do I shop from a campus business?</summary><p>Browse products and services on the <a href="<?=e(BASE_URL.'/index.php')?>">marketplace</a>. Add products to your bag to check out, or open a service provider's shop to request a booking.</p></details>
<details><summary>Where can I check an order or booking?</summary><p><a href="<?=e(BASE_URL.'/orders.php')?>">Track your orders</a> and review <a href="<?=e(BASE_URL.'/bookings.php')?>">your service bookings</a> after signing in.</p></details>
<details><summary>How do service bookings work?</summary><p>Send a request with your preferred time and location. The provider will confirm or decline it; payment is available for confirmed bookings.</p></details>
<details><summary>How do I get help with my account or an order?</summary><p>Contact the CampusKart support team using the email or phone number below and include your order or booking reference if you have one.</p></details>
</section>
<section class="contact-card"><div><p class="eyebrow">We're here to help</p><h2>Contact CampusKart</h2><p>Questions about your account, order, booking, or a campus shop? Get in touch.</p></div><div class="contact-links"><a href="mailto:malikamohamed189@gmail.com">malikamohamed189@gmail.com</a><a href="tel:+233543953243">+233 54 395 3243</a></div></section>
<?php foot();
