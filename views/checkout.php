<?php
/** AI assistance: file relocated and paths updated; original application logic is retained and requires functional testing. */
require_once __DIR__ . '/../core/core.php';
$u=need();$cart=$_SESSION['cart']??[];
if(!$cart){header('Location: cart.php');exit;}
$in=implode(',',array_fill(0,count($cart),'?'));
$s=$pdo->prepare("SELECT p.*,s.verified,s.name shop FROM ck_products p JOIN ck_shops s ON s.id=p.shop_id WHERE p.is_active=1 AND s.offering_type IN ('products','both') AND p.id IN($in)");
$s->execute(array_keys($cart));$rows=$s->fetchAll();
$sub=0;$err='';
if(count($rows)!==count($cart))$err='One or more items are no longer available. Review your cart.';
foreach($rows as $p){if(!(int)$p['verified']||$p['stock']<1)$err=$p['name'].' is no longer available for purchase.';elseif($cart[$p['id']]>$p['stock'])$err='Not enough stock for '.$p['name'].'. Please update your cart.';$sub+=$cart[$p['id']]*$p['price'];}
if($_SERVER['REQUEST_METHOD']==='POST'&&$err===''){
 csrf_check();
 $d=($_POST['delivery']??'')==='hall'?'hall':'pickup';$addr=trim($_POST['address']??'');
 if($d==='hall'&&!$addr)$err='Enter your hall and room for delivery.';
 else{
  $total=$sub+($d==='hall'?HALL_FEE:0);$ref='CK'.time().bin2hex(random_bytes(5));
  $pdo->beginTransaction();
  try{
   $pdo->prepare('INSERT INTO ck_orders(user_id,reference,total,delivery_type,address) VALUES(?,?,?,?,?)')->execute([$u['id'],$ref,$total,$d,$addr]);
   $oid=(int)$pdo->lastInsertId();
   foreach($rows as $p)$pdo->prepare('INSERT INTO ck_order_items(order_id,product_id,shop_id,qty,price) VALUES(?,?,?,?,?)')->execute([$oid,$p['id'],$p['shop_id'],$cart[$p['id']],$p['price']]);
   $pdo->commit();
  }catch(Throwable $x){if($pdo->inTransaction())$pdo->rollBack();throw $x;}
  header('Location: '.BASE_URL.'/payment.php?id='.$oid);exit;
 }
}
head('Checkout');
if($err)echo '<div class="msg">'.e($err).'</div>';
if(!$err){?>
<div class="checkout-summary"><h2>Order summary</h2><?php foreach($rows as $p):?><p><?=e($p['name'])?> · <?=e($p['shop'])?> × <?=$cart[$p['id']]?> <b><?=money($p['price']*$cart[$p['id']])?></b></p><?php endforeach;?><p>Items subtotal: <b><?=money($sub)?></b></p><p>Hall delivery: <b><?=money(HALL_FEE)?></b> (only charged for hall delivery)</p></div>
<form method="post" class="form"><input type="hidden" name="t" value="<?=csrf()?>">
Delivery<select name="delivery"><option value="pickup">Campus pickup (free)</option><option value="hall">Hall delivery</option></select>
Hall / room<input name="address" autocomplete="street-address"><button type="submit">Continue to payment</button></form>
<p>Pay securely with mobile money or card through Paystack.</p>
<?php }
foot();
