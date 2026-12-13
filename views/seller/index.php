<?php
/** AI assistance: file relocated and paths updated; original application logic is retained and requires functional testing. */
require_once __DIR__ . '/../../core/core.php';
$u=need('seller');
$s=$pdo->prepare('SELECT * FROM ck_shops WHERE user_id=?');
$s->execute([$u['id']]);
$shop=$s->fetch();
$msg='';
$editProduct=null;
$editService=null;
if($shop&&!empty($_GET['edit_product'])){
 $find=$pdo->prepare('SELECT * FROM ck_products WHERE id=? AND shop_id=?');
 $find->execute([(int)$_GET['edit_product'],$shop['id']]);
 $editProduct=$find->fetch();
}
if($shop&&!empty($_GET['edit_service'])){
 $find=$pdo->prepare('SELECT * FROM ck_services WHERE id=? AND shop_id=?');
 $find->execute([(int)$_GET['edit_service'],$shop['id']]);
 $editService=$find->fetch();
}

if($_SERVER['REQUEST_METHOD']==='POST'){
 csrf_check();
 $a=$_POST['act']??'';
 if($a==='shop'&&!$shop){
  $name=trim($_POST['name']??'');$type=$_POST['offering_type']??'products';$serviceAddress=trim($_POST['service_address']??'');
  if($name===''||!in_array($type,['products','services','both'],true)||($type!=='products'&&$serviceAddress===''))$msg='Enter a shop name, choose what it offers, and add the provider location for services.';
  else{
   try{$logo=save_image_upload($_FILES['logo']??[],__DIR__.'/../../images/products');}
   catch(RuntimeException $x){$msg=$x->getMessage();$logo=null;}
   if(!$msg){
    $pdo->prepare('INSERT INTO ck_shops(user_id,name,description,vision,mission,logo,service_address,offering_type) VALUES(?,?,?,?,?,?,?,?)')->execute([$u['id'],$name,trim($_POST['description']??''),trim($_POST['vision']??''),trim($_POST['mission']??''),$logo,$serviceAddress?:null,$type]);
    header('Location: index.php');exit;
   }
  }
 }
 if($shop&&$a==='shop_update'){
  $name=trim($_POST['name']??'');$type=$_POST['offering_type']??'';$serviceAddress=trim($_POST['service_address']??'');
  if($name===''||!in_array($type,['products','services','both'],true)||($type!=='products'&&$serviceAddress===''))$msg='Enter a shop name, choose what it offers, and add the provider location for services.';
  if(!$msg&&$type!==$shop['offering_type']&&$type==='services'){
   $productsCheck=$pdo->prepare('SELECT COUNT(*) FROM ck_products WHERE shop_id=? AND is_active=1');$productsCheck->execute([$shop['id']]);
   $ordersCheck=$pdo->prepare("SELECT COUNT(*) FROM ck_order_items oi JOIN ck_orders o ON o.id=oi.order_id WHERE oi.shop_id=? AND o.status<>'canceled'");$ordersCheck->execute([$shop['id']]);
   if((int)$productsCheck->fetchColumn()>0||(int)$ordersCheck->fetchColumn()>0)$msg='Archive active products and finish existing orders first, or choose Products and services.';
  }
  if(!$msg&&$type!==$shop['offering_type']&&$type==='products'){
   $servicesCheck=$pdo->prepare('SELECT COUNT(*) FROM ck_services WHERE shop_id=? AND is_active=1');$servicesCheck->execute([$shop['id']]);
   $bookingsCheck=$pdo->prepare('SELECT COUNT(*) FROM ck_service_bookings WHERE shop_id=?');$bookingsCheck->execute([$shop['id']]);
   if((int)$servicesCheck->fetchColumn()>0||(int)$bookingsCheck->fetchColumn()>0)$msg='Archive services and retain access to booking history by choosing Products and services.';
  }
  if(!$msg){
   $logo=$shop['logo'];
   try{$uploadedLogo=save_image_upload($_FILES['logo']??[],__DIR__.'/../../images/products');if($uploadedLogo)$logo=$uploadedLogo;}
   catch(RuntimeException $x){$msg=$x->getMessage();}
   if(!$msg){
    $shop['name']=$name;$shop['description']=trim($_POST['description']??'');$shop['vision']=trim($_POST['vision']??'');$shop['mission']=trim($_POST['mission']??'');$shop['logo']=$logo;$shop['service_address']=$serviceAddress?:null;$shop['offering_type']=$type;
    $pdo->prepare('UPDATE ck_shops SET name=?,description=?,vision=?,mission=?,logo=?,service_address=?,offering_type=? WHERE id=? AND user_id=?')->execute([$shop['name'],$shop['description'],$shop['vision'],$shop['mission'],$shop['logo'],$shop['service_address'],$shop['offering_type'],$shop['id'],$u['id']]);
    $msg='Shop profile updated.';
   }
  }
 }
 if($shop&&$shop['offering_type']!=='services'&&in_array($a,['product','product_update'],true)){
  $productId=(int)($_POST['id']??0);$existing=null;
  if($a==='product_update'){
   $find=$pdo->prepare('SELECT * FROM ck_products WHERE id=? AND shop_id=?');$find->execute([$productId,$shop['id']]);$existing=$find->fetch();
   if(!$existing)$msg='That product could not be found in your shop.';
  }
  $name=trim($_POST['name']??'');$description=trim($_POST['description']??'');$category=$_POST['category']??'';$price=$_POST['price']??'';$stock=$_POST['stock']??'';
  if(!$msg&&($name===''||!in_array($category,CATS,true)||!is_numeric($price)||(float)$price<0||filter_var($stock,FILTER_VALIDATE_INT)===false||(int)$stock<0))$msg='Enter a product name, valid category, non-negative price, and whole-number stock.';
  $img=null;
  if(!$msg)try{$img=save_image_upload($_FILES['image']??[],__DIR__.'/../../images/products');}
  catch(RuntimeException $x){$msg=$x->getMessage();}
  if(!$msg){
   if($a==='product_update'){
    $image=$img??$existing['image'];$update=$pdo->prepare('UPDATE ck_products SET name=?,description=?,category=?,price=?,stock=?,image=? WHERE id=? AND shop_id=?');
    $update->execute([$name,$description,$category,(float)$price,(int)$stock,$image,$productId,$shop['id']]);$msg='Product updated.';$editProduct=null;
   }else{
    $pdo->prepare('INSERT INTO ck_products(shop_id,name,description,category,price,stock,image) VALUES(?,?,?,?,?,?,?)')->execute([$shop['id'],$name,$description,$category,(float)$price,(int)$stock,$img]);$msg='Product added.';
   }
  }
 }
 if($shop&&$shop['offering_type']!=='products'&&in_array($a,['service','service_update'],true)){
  $serviceId=(int)($_POST['id']??0);$existing=null;
  if($a==='service_update'){
   $find=$pdo->prepare('SELECT * FROM ck_services WHERE id=? AND shop_id=?');$find->execute([$serviceId,$shop['id']]);$existing=$find->fetch();
   if(!$existing)$msg='That service could not be found in your shop.';
  }
  $name=trim($_POST['name']??'');$description=trim($_POST['description']??'');$price=$_POST['price']??'';$duration=$_POST['duration_minutes']??'';
  if(!$msg&&($name===''||!is_numeric($price)||(float)$price<=0||filter_var($duration,FILTER_VALIDATE_INT)===false||(int)$duration<1||(int)$duration>1440))$msg='Enter a service name, positive price, and duration between 1 and 1440 minutes.';
  if(!$msg){
   if($a==='service_update'){
    $pdo->prepare('UPDATE ck_services SET name=?,description=?,price=?,duration_minutes=? WHERE id=? AND shop_id=?')->execute([$name,$description,(float)$price,(int)$duration,$serviceId,$shop['id']]);$msg='Service updated.';$editService=null;
   }else{
    $pdo->prepare('INSERT INTO ck_services(shop_id,name,description,price,duration_minutes) VALUES(?,?,?,?,?)')->execute([$shop['id'],$name,$description,(float)$price,(int)$duration]);$msg='Service added.';
   }
  }
 }
 if($shop&&$shop['offering_type']!=='products'&&in_array($a,['service_archive','service_restore'],true)){
  $serviceId=(int)($_POST['id']??0);$find=$pdo->prepare('SELECT id FROM ck_services WHERE id=? AND shop_id=?');$find->execute([$serviceId,$shop['id']]);
  if(!$find->fetch())$msg='That service could not be found in your shop.';
  else{$active=$a==='service_restore'?1:0;$pdo->prepare('UPDATE ck_services SET is_active=? WHERE id=? AND shop_id=?')->execute([$active,$serviceId,$shop['id']]);$msg=$active?'Service restored.':'Service archived.';}
 }
 if($shop&&$a==='service_booking_status'&&in_array($_POST['f']??'', ['confirmed','declined','completed'],true)){
  $bookingId=(int)($_POST['id']??0);$find=$pdo->prepare('SELECT status,payment_status,requested_at FROM ck_service_bookings WHERE id=? AND shop_id=?');$find->execute([$bookingId,$shop['id']]);$booking=$find->fetch();
  if(!$booking)$msg='That booking could not be found in your shop.';
  elseif(in_array($_POST['f'],['confirmed','declined'],true)&&$booking['status']!=='pending')$msg='Only pending booking requests can be confirmed or declined.';
  elseif($_POST['f']==='confirmed'&&strtotime($booking['requested_at'])<=time())$msg='This requested time has passed. Ask the buyer to send a new request.';
  elseif($_POST['f']==='completed'&&($booking['status']!=='confirmed'||$booking['payment_status']!=='paid'))$msg='Only paid, confirmed bookings can be marked complete.';
  else{$pdo->prepare('UPDATE ck_service_bookings SET status=? WHERE id=? AND shop_id=?')->execute([$_POST['f'],$bookingId,$shop['id']]);$msg='Booking updated.';}
 }
 if($shop&&$shop['offering_type']!=='services'&&in_array($a,['product_archive','product_restore'],true)){
  $productId=(int)($_POST['id']??0);
  $find=$pdo->prepare('SELECT id FROM ck_products WHERE id=? AND shop_id=?');
  $find->execute([$productId,$shop['id']]);
  if(!$find->fetch())$msg='That product could not be found in your shop.';
  else{
   $active=$a==='product_restore'?1:0;
   $pdo->prepare('UPDATE ck_products SET is_active=? WHERE id=? AND shop_id=?')->execute([$active,$productId,$shop['id']]);
   $msg=$active?'Product restored.':'Product archived. Past orders are unchanged.';
  }
 }
 if($shop&&$a==='status'&&in_array($_POST['f']??'', ['pending','ready','delivered'],true)){
  $update=$pdo->prepare("UPDATE ck_order_items oi JOIN ck_orders o ON o.id=oi.order_id SET oi.fulfilment=? WHERE oi.id=? AND oi.shop_id=? AND o.paid=1 AND o.status<>'canceled'");
  $update->execute([$_POST['f'],(int)($_POST['id']??0),$shop['id']]);
  if($update->rowCount()===0)$msg='Order status was not changed. Only paid orders from your shop can be updated.';
 }
}

head('Seller dashboard');
if($msg)echo '<div class="msg">'.e($msg).'</div>';
if(!$shop){?>
<section class="seller-section"><div class="seller-section-heading"><div><p class="eyebrow">Your storefront</p><h2>Create your shop</h2><p>Tell buyers what your shop stands for and what you offer.</p></div></div>
<form method="post" enctype="multipart/form-data" class="form shop-profile-form"><input type="hidden" name="t" value="<?=csrf()?>"><input type="hidden" name="act" value="shop">
Shop name<input name="name" maxlength="120" required>Description<textarea name="description"></textarea>
Vision<textarea name="vision"></textarea>Mission<textarea name="mission"></textarea>
What do you offer?<select name="offering_type"><option value="products">Products</option><option value="services">Services</option><option value="both">Products and services</option></select>
Provider location<input name="service_address" maxlength="255"><small>Required for service shops. Buyers can see this address.</small>
Shop logo<input type="file" name="logo" accept=".jpg,.jpeg,.png,.webp"><small>JPG, PNG, or WEBP, under 2 MB.</small><button>Create shop</button></form></section>
<?php foot();exit;}

$isProductShop=in_array($shop['offering_type'],['products','both'],true);
$isServiceShop=in_array($shop['offering_type'],['services','both'],true);
echo '<section class="shop-summary">'.($shop['logo']?'<img class="shop-logo" src="'.e(BASE_URL.'/images/products/'.$shop['logo']).'" alt="">':'').'<div><p class="eyebrow">Your storefront</p><h2>'.e($shop['name']).'</h2><p>'.e($shop['description']??'').'</p></div><span class="shop-status">'.($shop['verified']?'Verified and visible to buyers':'Awaiting admin verification; your shop is not visible to buyers yet').'</span></section>';
?>
<section class="seller-section"><div class="seller-section-heading"><div><p class="eyebrow">Shop identity</p><h2>Edit your profile</h2></div></div>
<form method="post" enctype="multipart/form-data" class="form shop-profile-form"><input type="hidden" name="t" value="<?=csrf()?>"><input type="hidden" name="act" value="shop_update">
Shop name<input name="name" maxlength="120" value="<?=e($shop['name'])?>" required>Description<textarea name="description"><?=e($shop['description']??'')?></textarea>
Vision<textarea name="vision"><?=e($shop['vision']??'')?></textarea>Mission<textarea name="mission"><?=e($shop['mission']??'')?></textarea>
What do you offer?<select name="offering_type"><?php foreach(['products'=>'Products','services'=>'Services','both'=>'Products and services'] as $value=>$label)echo '<option value="'.$value.'"'.($shop['offering_type']===$value?' selected':'').'>'.$label.'</option>';?></select>
Provider location<input name="service_address" maxlength="255" value="<?=e($shop['service_address']??'')?>"><small>Required for service shops. Buyers can see this address.</small>
Shop logo<input type="file" name="logo" accept=".jpg,.jpeg,.png,.webp"><?php if($shop['logo'])echo '<small>Leave photo empty to keep your current logo.</small>';else echo '<small>JPG, PNG, or WEBP, under 2 MB.</small>';?><button>Save shop profile</button></form></section>
<?php
if($isProductShop){
 $stats=$pdo->prepare("SELECT COUNT(DISTINCT o.id) total_orders,COUNT(DISTINCT CASE WHEN o.paid=1 THEN o.id END) paid_orders,COUNT(DISTINCT CASE WHEN o.paid=0 AND o.status<>'canceled' THEN o.id END) awaiting_payment,COUNT(DISTINCT CASE WHEN o.status='canceled' THEN o.id END) canceled_orders,COUNT(DISTINCT CASE WHEN o.paid=1 AND oi.fulfilment='pending' THEN o.id END) to_prepare,COUNT(DISTINCT CASE WHEN o.paid=1 AND oi.fulfilment='ready' THEN o.id END) ready_orders,COUNT(DISTINCT CASE WHEN o.paid=1 AND oi.fulfilment='delivered' THEN o.id END) delivered_orders FROM ck_order_items oi JOIN ck_orders o ON o.id=oi.order_id WHERE oi.shop_id=?");
 $stats->execute([$shop['id']]);$stats=$stats->fetch();?>
<section class="seller-stats" aria-label="Product shop overview">
<div class="seller-stat"><span>All orders</span><strong><?=$stats['total_orders']?></strong></div><div class="seller-stat"><span>Paid orders</span><strong><?=$stats['paid_orders']?></strong></div><div class="seller-stat"><span>Awaiting payment</span><strong><?=$stats['awaiting_payment']?></strong></div><div class="seller-stat"><span>Cancelled orders</span><strong><?=$stats['canceled_orders']?></strong></div><div class="seller-stat"><span>To prepare</span><strong><?=$stats['to_prepare']?></strong></div><div class="seller-stat"><span>Ready for pickup / delivery</span><strong><?=$stats['ready_orders']?></strong></div><div class="seller-stat"><span>Delivered</span><strong><?=$stats['delivered_orders']?></strong></div>
</section>
<?php } if($isServiceShop){
 $bookingStats=$pdo->prepare("SELECT COUNT(*) total_bookings,COUNT(CASE WHEN status='pending' THEN 1 END) pending_bookings,COUNT(CASE WHEN status='confirmed' AND payment_status='paid' THEN 1 END) paid_bookings FROM ck_service_bookings WHERE shop_id=?");
 $bookingStats->execute([$shop['id']]);$bookingStats=$bookingStats->fetch();?>
<section class="seller-stats" aria-label="Service shop overview">
<div class="seller-stat"><span>Booking requests</span><strong><?=$bookingStats['total_bookings']?></strong></div><div class="seller-stat"><span>Pending requests</span><strong><?=$bookingStats['pending_bookings']?></strong></div><div class="seller-stat"><span>Paid bookings</span><strong><?=$bookingStats['paid_bookings']?></strong></div>
</section>
<?php }
$e=$pdo->prepare('SELECT (SELECT COALESCE(SUM(gross),0) FROM ck_earnings WHERE shop_id=?)+(SELECT COALESCE(SUM(gross),0) FROM ck_service_earnings WHERE shop_id=?) g,(SELECT COALESCE(SUM(net),0) FROM ck_earnings WHERE shop_id=?)+(SELECT COALESCE(SUM(net),0) FROM ck_service_earnings WHERE shop_id=?) n');
$e->execute([$shop['id'],$shop['id'],$shop['id'],$shop['id']]);$e=$e->fetch();?>
<p class="seller-wallet">Wallet (net of <?=COMMISSION*100?>% commission): <b><?=money($e['n'])?></b> from <?=money($e['g'])?> in paid sales.</p>

<?php if($isProductShop){?>
<section class="seller-section">
<div class="seller-section-heading"><div><p class="eyebrow">Your catalogue</p><h2>Products &amp; stock</h2></div></div>
<?php
$products=$pdo->prepare("SELECT p.*,COALESCE(SUM(CASE WHEN o.paid=1 THEN oi.qty ELSE 0 END),0) sold FROM ck_products p LEFT JOIN ck_order_items oi ON oi.product_id=p.id AND oi.shop_id=p.shop_id LEFT JOIN ck_orders o ON o.id=oi.order_id WHERE p.shop_id=? GROUP BY p.id ORDER BY p.id DESC");
$products->execute([$shop['id']]);$productRows=$products->fetchAll();
if(!$productRows)echo '<div class="empty-state"><h3>No products yet</h3><p>Add a product below to start building your shop.</p></div>';
else{?>
<div class="table-wrap"><table><thead><tr><th>Item</th><th>Category</th><th>Price</th><th>In stock</th><th>Sold</th><th>Status</th><th>Actions</th></tr></thead><tbody>
<?php foreach($productRows as $p){?><tr><td><?=e($p['name'])?></td><td><?=e($p['category'])?></td><td><?=money($p['price'])?></td><td><?=$p['stock']?></td><td><?=$p['sold']?></td><td><?=$p['is_active']?'Active':'Archived'?></td><td class="product-actions"><a class="btn" href="<?=e(BASE_URL.'/seller.php?edit_product='.(int)$p['id'])?>">Edit</a><form method="post" onsubmit="return confirm('<?=$p['is_active']?'Archive this product? It will be removed from the catalogue; past orders will be kept.':'Restore this product to the catalogue?'?>');"><input type="hidden" name="t" value="<?=csrf()?>"><input type="hidden" name="act" value="<?=$p['is_active']?'product_archive':'product_restore'?>"><input type="hidden" name="id" value="<?=(int)$p['id']?>"><button type="submit" class="<?=$p['is_active']?'button-danger':'button-secondary'?>"><?=$p['is_active']?'Archive':'Restore'?></button></form></td></tr><?php }?>
</tbody></table></div>
<?php }?>
</section>

<section class="seller-section">
<div class="seller-section-heading"><div><p class="eyebrow">Manage your catalogue</p><h2><?=$editProduct?'Edit product':'Add a product'?></h2></div></div>
<form method="post" enctype="multipart/form-data" class="form seller-product-form"><input type="hidden" name="t" value="<?=csrf()?>"><input type="hidden" name="act" value="<?=$editProduct?'product_update':'product'?>"><?php if($editProduct){?><input type="hidden" name="id" value="<?=(int)$editProduct['id']?>"><?php }?>
Name<input name="name" value="<?=e($editProduct['name']??'')?>" required>Description<textarea name="description"><?=e($editProduct['description']??'')?></textarea>Category<select name="category"><?php foreach(CATS as $c)echo '<option value="'.e($c).'"'.(($editProduct['category']??CATS[0])===$c?' selected':'').'>'.e($c).'</option>';?></select>
Price (GH₵)<input type="number" min="0" step="0.01" name="price" value="<?=e($editProduct['price']??'')?>" required>Stock<input type="number" min="0" step="1" name="stock" value="<?=e($editProduct['stock']??'')?>" required>Photo<input type="file" name="image" accept=".jpg,.jpeg,.png,.webp"><?php if($editProduct&&$editProduct['image'])echo '<small>Leave photo empty to keep the current image.</small>';?><button type="submit"><?=$editProduct?'Save changes':'Add product'?></button><?php if($editProduct){?> <a class="btn button-secondary" href="<?=e(BASE_URL.'/views/seller/index.php')?>">Cancel edit</a><?php }?></form>
</section>

<section class="seller-section">
<div class="seller-section-heading"><div><p class="eyebrow">Fulfilment</p><h2>Orders &amp; delivery</h2><p>Only paid orders should be prepared. Update each item's status as it moves through fulfilment.</p></div></div>
<?php
$o=$pdo->prepare('SELECT oi.id item_id,oi.order_id,oi.qty,oi.fulfilment,p.name item_name,o.created_at,o.paid,o.status order_status,o.delivery_type,o.address,u.name buyer_name FROM ck_order_items oi JOIN ck_products p ON p.id=oi.product_id JOIN ck_orders o ON o.id=oi.order_id JOIN ck_users u ON u.id=o.user_id WHERE oi.shop_id=? ORDER BY o.id DESC,oi.id DESC');
$o->execute([$shop['id']]);$orderRows=$o->fetchAll();
if(!$orderRows)echo '<div class="empty-state"><h3>No orders yet</h3><p>New customer orders for your products will appear here.</p></div>';
else{?>
<div class="table-wrap"><table><thead><tr><th>Order / date</th><th>Buyer</th><th>Item / qty</th><th>Delivery destination</th><th>Payment</th><th>Order / fulfilment status</th></tr></thead><tbody>
<?php foreach($orderRows as $r){?><tr>
<td>#<?=$r['order_id']?><br><small><?=e($r['created_at'])?></small></td>
<td><?=e($r['buyer_name'])?></td>
<td><?=e($r['item_name'])?> × <?=$r['qty']?></td>
<td><?=e($r['delivery_type']==='hall'?$r['address']:'Campus pickup')?></td>
<td><?=$r['order_status']==='canceled'?'Cancelled':($r['paid']?'Paid':'Awaiting payment')?></td>
<td><?php if($r['order_status']==='canceled'){?><span class="order-canceled">Order cancelled</span><?php }elseif($r['paid']){?><form method="post" class="status-form"><input type="hidden" name="t" value="<?=csrf()?>"><input type="hidden" name="act" value="status"><input type="hidden" name="id" value="<?=$r['item_id']?>"><select name="f" aria-label="Fulfilment status for order #<?=$r['order_id']?>, <?=e($r['item_name'])?>" onchange="this.form.submit()"><?php foreach(['pending','ready','delivered'] as $f)echo '<option value="'.$f.'"'.($f===$r['fulfilment']?' selected':'').'>'.ucfirst($f).'</option>';?></select></form><?php }else{?>Not ready until paid<?php }?></td>
</tr><?php }?>
</tbody></table></div>
<?php }?>
</section>
<?php } if($isServiceShop){
$serviceQuery=$pdo->prepare('SELECT * FROM ck_services WHERE shop_id=? ORDER BY id DESC');$serviceQuery->execute([$shop['id']]);$serviceRows=$serviceQuery->fetchAll();?>
<section class="seller-section">
<div class="seller-section-heading"><div><p class="eyebrow">Service catalogue</p><h2>Services &amp; rates</h2><p>Buyers request a time; you confirm before they pay.</p></div></div>
<?php if(!$serviceRows)echo '<div class="empty-state"><h3>No services yet</h3><p>Add a service to begin accepting booking requests.</p></div>';else{?>
<div class="table-wrap"><table><thead><tr><th>Service</th><th>Price</th><th>Duration</th><th>Status</th><th>Actions</th></tr></thead><tbody>
<?php foreach($serviceRows as $service){?><tr><td><?=e($service['name'])?></td><td><?=money($service['price'])?></td><td><?=$service['duration_minutes']?> min</td><td><?=$service['is_active']?'Active':'Archived'?></td><td class="product-actions"><a class="btn" href="<?=e(BASE_URL.'/seller.php?edit_service='.(int)$service['id'])?>">Edit</a><form method="post" onsubmit="return confirm('<?=$service['is_active']?'Archive this service?':'Restore this service to the catalogue?'?>');"><input type="hidden" name="t" value="<?=csrf()?>"><input type="hidden" name="act" value="<?=$service['is_active']?'service_archive':'service_restore'?>"><input type="hidden" name="id" value="<?=(int)$service['id']?>"><button type="submit" class="<?=$service['is_active']?'button-danger':'button-secondary'?>"><?=$service['is_active']?'Archive':'Restore'?></button></form></td></tr><?php }?>
</tbody></table></div><?php }?>
</section>
<section class="seller-section">
<div class="seller-section-heading"><div><p class="eyebrow">Manage services</p><h2><?=$editService?'Edit service':'Add a service'?></h2></div></div>
<form method="post" class="form seller-product-form"><input type="hidden" name="t" value="<?=csrf()?>"><input type="hidden" name="act" value="<?=$editService?'service_update':'service'?>"><?php if($editService){?><input type="hidden" name="id" value="<?=(int)$editService['id']?>"><?php }?>
Service name<input name="name" maxlength="150" value="<?=e($editService['name']??'')?>" required>Description<textarea name="description"><?=e($editService['description']??'')?></textarea>
Price (GH₵)<input type="number" min="0.01" step="0.01" name="price" value="<?=e($editService['price']??'')?>" required>Duration (minutes)<input type="number" min="1" max="1440" step="1" name="duration_minutes" value="<?=e($editService['duration_minutes']??60)?>" required>
<button><?=$editService?'Save service':'Add service'?></button><?php if($editService){?> <a class="btn button-secondary" href="<?=e(BASE_URL.'/views/seller/index.php')?>">Cancel edit</a><?php }?></form>
</section>
<section class="seller-section">
<div class="seller-section-heading"><div><p class="eyebrow">Appointments</p><h2>Booking requests</h2></div></div>
<?php
$bookingQuery=$pdo->prepare('SELECT b.*,u.name buyer_name,u.email buyer_email FROM ck_service_bookings b JOIN ck_users u ON u.id=b.user_id WHERE b.shop_id=? ORDER BY b.id DESC');
$bookingQuery->execute([$shop['id']]);$bookingRows=$bookingQuery->fetchAll();
if(!$bookingRows)echo '<div class="empty-state"><h3>No booking requests</h3><p>Customer service requests will appear here.</p></div>';
else{?>
<div class="table-wrap"><table><thead><tr><th>Service / buyer</th><th>Requested time</th><th>Location</th><th>Total</th><th>Booking / payment</th><th>Notes</th><th>Action</th></tr></thead><tbody>
<?php foreach($bookingRows as $booking){?><tr>
<td><?=e($booking['service_name'])?><br><small><?=e($booking['buyer_name'])?> · <?=e($booking['buyer_email'])?></small></td>
<td><?=e($booking['requested_at'])?></td><td><?=e($booking['location_type']==='hostel'?'Student hostel':'Provider place')?>: <?=e($booking['location_details']??'')?><br><?php if((float)$booking['location_fee']>0){?><small>Visit fee: <?=money($booking['location_fee'])?></small><?php }?></td><td><?=money((float)$booking['price']+(float)$booking['location_fee'])?></td>
<td><?=ucfirst($booking['status'])?><br><small><?=ucfirst(str_replace('_',' ',$booking['payment_status']))?></small></td><td><?=e($booking['buyer_note']?:'—')?></td>
<td class="product-actions"><?php if($booking['status']==='pending'){foreach(['confirmed'=>'Confirm','declined'=>'Decline'] as $value=>$label){?><form method="post"><input type="hidden" name="t" value="<?=csrf()?>"><input type="hidden" name="act" value="service_booking_status"><input type="hidden" name="id" value="<?=(int)$booking['id']?>"><input type="hidden" name="f" value="<?=$value?>"><button class="<?=$value==='declined'?'button-secondary':''?>"><?=$label?></button></form><?php }}elseif($booking['status']==='confirmed'&&$booking['payment_status']==='paid'){?><form method="post"><input type="hidden" name="t" value="<?=csrf()?>"><input type="hidden" name="act" value="service_booking_status"><input type="hidden" name="id" value="<?=(int)$booking['id']?>"><input type="hidden" name="f" value="completed"><button>Mark complete</button></form><?php }elseif($booking['status']==='confirmed'){?>Waiting for payment<?php }else{?>—<?php }?></td>
</tr><?php }?>
</tbody></table></div><?php }?>
</section>
<?php } foot();
