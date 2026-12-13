<?php
/** AI assistance: file relocated and paths updated; original application logic is retained and requires functional testing. */
require_once __DIR__ . '/../core/core.php';
$u=need();
if($_SERVER['REQUEST_METHOD']==='POST'){
 csrf_check();
 if(($_POST['act']??'')==='cancel'){
  $cancel=$pdo->prepare("UPDATE ck_orders SET status='canceled' WHERE id=? AND user_id=? AND paid=0 AND status='pending'");
  $cancel->execute([(int)($_POST['id']??0),$u['id']]);
  if($cancel->rowCount()===0)$_SESSION['order_message']='This order can no longer be cancelled. Payment may have started, or the order is already paid or cancelled.';
  else $_SESSION['order_message']='Your unpaid order was cancelled.';
  header('Location: '.BASE_URL.'/orders.php');exit;
 }
}
$s=$pdo->prepare('SELECT o.id order_id,o.reference,o.total,o.delivery_type,o.address,o.paid,o.status payment_status,o.created_at,oi.id item_id,oi.qty,oi.price,oi.fulfilment,p.name item_name,sh.name shop_name FROM ck_orders o LEFT JOIN ck_order_items oi ON oi.order_id=o.id LEFT JOIN ck_products p ON p.id=oi.product_id LEFT JOIN ck_shops sh ON sh.id=oi.shop_id WHERE o.user_id=? ORDER BY o.id DESC,oi.id');
$s->execute([$u['id']]);$rows=$s->fetchAll();$orders=[];
foreach($rows as $row){$id=$row['order_id'];if(!isset($orders[$id]))$orders[$id]=['order'=>$row,'items'=>[]];if($row['item_id']!==null)$orders[$id]['items'][]=$row;}
head('Track my orders');if(!empty($_SESSION['order_message'])){echo '<div class="msg">'.e($_SESSION['order_message']).'</div>';unset($_SESSION['order_message']);}
if(!$orders){echo '<div class="empty-state"><h3>No orders yet</h3><p>Your purchases and delivery updates will appear here.</p><a class="btn" href="'.e(BASE_URL.'/index.php').'">Browse shops and items</a></div>';}
else foreach($orders as $group){$o=$group['order'];$paid=(int)$o['paid']===1;?>
<article class="order-card">
<div class="order-card-heading"><div><p class="eyebrow">Order #<?=(int)$o['order_id']?></p><h2><?=e($o['created_at'])?></h2></div><strong class="order-total"><?=money($o['total'])?></strong></div>
<div class="order-details"><span><small>Payment</small><b class="<?=$paid?'status-paid':($o['payment_status']==='canceled'?'order-canceled':'status-pending')?>"><?=$paid?'Paid':($o['payment_status']==='canceled'?'Cancelled':($o['payment_status']==='payment_pending'?'Payment started':'Awaiting payment'))?></b></span><span><small>Delivery</small><b><?=e($o['delivery_type']==='hall'?$o['address']:'Campus pickup')?></b></span></div>
<?php if($o['payment_status']==='canceled'){?><p class="order-canceled">This order was cancelled and will not be sent to the shop.</p><?php }elseif(!$paid){?><p class="order-payment-note">This order is not sent to the shop for fulfilment until payment is confirmed.</p><a class="btn" href="<?=e(BASE_URL.'/payment.php?id='.(int)$o['order_id'])?>">Continue to payment</a><?php if($o['payment_status']==='pending'){?><form method="post" class="inline-action" onsubmit="return confirm('Cancel this unpaid order?');"><input type="hidden" name="t" value="<?=csrf()?>"><input type="hidden" name="act" value="cancel"><input type="hidden" name="id" value="<?=(int)$o['order_id']?>"><button type="submit" class="button-secondary">Cancel order</button></form><?php }}?>
<div class="order-items"><h3>Items and tracking</h3>
<?php foreach($group['items'] as $item){$status=$paid?$item['fulfilment']:'unpaid';?><div class="tracked-item"><div class="tracked-item-heading"><div><strong><?=e($item['item_name'])?></strong><small><?=e($item['shop_name'])?> · Qty <?=$item['qty']?></small></div><b><?=money($item['price']*$item['qty'])?></b></div>
<?php if($o['payment_status']!=='canceled'){?>
<ol class="tracking-steps">
<li class="<?=$paid?'complete':''?>">Payment <?=$paid?'confirmed':'pending'?></li>
<li class="<?=$paid?'complete':''?>">Order received</li>
<li class="<?=$status==='ready'||$status==='delivered'?'complete':''?>">Ready for pickup / delivery</li>
<li class="<?=$status==='delivered'?'complete':''?>">Delivered</li>
</ol>
<p class="tracking-current">Current status: <b><?=!$paid?'Awaiting payment':ucfirst($status)?></b></p>
<?php }?>
</div><?php }?>
</div></article>
<?php }
foot();
