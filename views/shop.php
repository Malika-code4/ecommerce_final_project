<?php
/** AI assistance: file relocated and paths updated; original application logic is retained and requires functional testing. */
require_once __DIR__ . '/../core/core.php';
$id=(int)($_GET['id']??0);
$s=$pdo->prepare('SELECT * FROM ck_shops WHERE id=? AND verified=1');
$s->execute([$id]);$shop=$s->fetch();
if(!$shop){http_response_code(404);head('Shop not found');echo '<div class="empty-state"><h3>This shop is unavailable</h3><p>It may not be verified yet, or the link may be incorrect.</p><a class="btn" href="'.e(BASE_URL.'/index.php').'">Browse all shops</a></div>';foot();exit;}
$products=[];
if($shop['offering_type']!=='services'){$p=$pdo->prepare('SELECT * FROM ck_products WHERE shop_id=? AND is_active=1 AND stock>0 ORDER BY id DESC');$p->execute([$id]);$products=$p->fetchAll();}
$services=[];
if($shop['offering_type']!=='products'){$sv=$pdo->prepare('SELECT * FROM ck_services WHERE shop_id=? AND is_active=1 ORDER BY id DESC');$sv->execute([$id]);$services=$sv->fetchAll();}
$offeringCount=count($products)+count($services);
head($shop['name']);?>
<section class="shop-profile">
<?php if($shop['logo']):?><img class="shop-logo shop-profile-logo" src="<?=e(BASE_URL.'/images/products/'.$shop['logo'])?>" alt="<?=e($shop['name'])?> logo"><?php endif;?>
<p class="eyebrow">CampusKart shop</p><p><?=e($shop['description']?:'Discover this campus shop.')?></p>
<?php if($shop['vision']):?><h3>Our vision</h3><p><?=e($shop['vision'])?></p><?php endif;?>
<?php if($shop['mission']):?><h3>Our mission</h3><p><?=e($shop['mission'])?></p><?php endif;?>
<?php if($shop['offering_type']!=='products'&&$shop['service_address']):?><p><b>Service provider location:</b> <?=e($shop['service_address'])?></p><?php endif;?>
<span><?=count($products)?> products · <?=count($services)?> services</span></section>
<?php if($products){?><section class="shop-results"><div class="seller-section-heading"><div><p class="eyebrow">Selected shop</p><h2>Products</h2></div></div><div class="grid"><?php foreach($products as $item):?><article class="card">
<?php if($item['image']):?><img src="<?=e(BASE_URL.'/images/products/'.$item['image'])?>" alt="<?=e($item['name'])?>"><?php else:?><div class="product-placeholder" aria-hidden="true"><?=e(strtoupper(substr($item['name'],0,1)))?></div><?php endif;?>
<div class="card-content"><small class="card-meta"><?=e($shop['name'])?> · <?=e($item['category'])?></small><h3><?=e($item['name'])?></h3><p><?=e($item['description'])?></p><b class="card-price"><?=money($item['price'])?></b><form method="post" action="<?=e(BASE_URL.'/cart.php')?>"><input type="hidden" name="t" value="<?=csrf()?>"><input type="hidden" name="act" value="add"><input type="hidden" name="id" value="<?=(int)$item['id']?>"><button type="submit">Add to bag</button></form></div></article><?php endforeach;?></div></section><?php }?>
<?php if($services){?><section class="shop-results"><div class="seller-section-heading"><div><p class="eyebrow">Selected shop</p><h2>Services &amp; bookings</h2></div></div><div class="grid"><?php foreach($services as $service):?><article class="card service-card"><div class="card-content"><small class="card-meta">Service · <?=$service['duration_minutes']?> minutes</small><h3><?=e($service['name'])?></h3><p><?=e($service['description'])?></p><b class="card-price"><?=money($service['price'])?></b>
<?php if(me()){?><form method="post" class="service-booking-form" action="<?=e(BASE_URL.'/service-request.php')?>"><input type="hidden" name="t" value="<?=csrf()?>"><input type="hidden" name="service_id" value="<?=(int)$service['id']?>">Where should the service take place?<select name="location_type"><option value="hostel">At my student hostel (+<?=money(HALL_FEE)?>)</option><option value="provider">At the service provider's place (no extra fee)</option></select><div class="hostel-location-fields">Hostel and room / landmark<input name="location_details" required></div><p class="provider-location-details">Provider location: <?=e($shop['service_address'])?></p>Choose a requested date and time<input type="datetime-local" name="requested_at" min="<?=e(date('Y-m-d\TH:i'))?>" required>Notes for the seller<textarea name="buyer_note"></textarea><button type="submit">Request booking</button></form><?php }else{?><p class="provider-location-details">Choose the student hostel (+<?=money(HALL_FEE)?>) or provider's place (no extra fee) when booking.</p><a class="btn" href="<?=e(BASE_URL.'/login.php')?>">Sign in to request a booking</a><?php }?>
</div></article><?php endforeach;?></div></section><?php }?>
<?php if(!$offeringCount){?><section class="shop-results"><div class="empty-state"><h3>Nothing listed right now</h3><p>Check back later to see this shop's products and services.</p></div></section><?php }?>
<?php if($services){?><script>
document.querySelectorAll('.service-booking-form').forEach(function(form){
 const location=form.elements.location_type,details=form.elements.location_details,hostel=form.querySelector('.hostel-location-fields');
 function updateLocation(){const atHostel=location.value==='hostel';hostel.hidden=!atHostel;details.required=atHostel;}
 location.addEventListener('change',updateLocation);updateLocation();
});
</script><?php }?>
<?php foot();
