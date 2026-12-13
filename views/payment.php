<?php
/** AI assistance: file relocated and paths updated; original application logic is retained and requires functional testing. */
require_once __DIR__ . '/../core/core.php';
$u=need();
$id=(int)($_GET['id']??$_POST['id']??0);
$s=$pdo->prepare('SELECT * FROM ck_orders WHERE id=? AND user_id=?');
$s->execute([$id,$u['id']]);$order=$s->fetch();
if(!$order){http_response_code(404);head('Order not found');echo '<div class="empty-state"><h3>Order not found</h3><p>This order is unavailable in your account.</p></div>';foot();exit;}
$items=$pdo->prepare('SELECT p.name,oi.qty,oi.price,s.name shop FROM ck_order_items oi JOIN ck_products p ON p.id=oi.product_id JOIN ck_shops s ON s.id=oi.shop_id WHERE oi.order_id=?');
$items->execute([$id]);$rows=$items->fetchAll();$err='';
if($_SERVER['REQUEST_METHOD']==='POST'&&!(int)$order['paid']&&$order['status']!=='canceled'){
 csrf_check();
 try{
  $start=$pdo->prepare("UPDATE ck_orders SET status='payment_pending' WHERE id=? AND user_id=? AND paid=0 AND status IN ('pending','payment_pending')");
  $start->execute([$id,$u['id']]);
  if($start->rowCount()===0&&$order['status']!=='payment_pending')throw new RuntimeException('This order can no longer be paid.');
  $response=paystack('/transaction/initialize',['email'=>$u['email'],'amount'=>(int)round($order['total']*100),'currency'=>'GHS','reference'=>$order['reference'],'callback_url'=>BASE_URL.'/callback.php','channels'=>['mobile_money','card']]);
  $url=$response['data']['authorization_url']??'';
  $parts=parse_url($url);
  if(($parts['scheme']??'')!=='https'||($parts['host']??'')!=='checkout.paystack.com')throw new RuntimeException('Paystack returned an invalid checkout link.');
  header('Location: '.$url);exit;
 }catch(RuntimeException $x){$reset=$pdo->prepare("UPDATE ck_orders SET status='pending' WHERE id=? AND user_id=? AND paid=0 AND status='payment_pending'");$reset->execute([$id,$u['id']]);error_log('CampusKart payment initialization failed for order '.$id.': '.$x->getMessage());$err=$x->getMessage();}
}
head('Order payment');
if($err)echo '<div class="msg">'.e($err).'</div>';
if($order['status']==='canceled'){?><div class="empty-state"><h3>This order was cancelled</h3><p>Cancelled orders cannot be paid.</p><a class="btn" href="<?=e(BASE_URL.'/orders.php')?>">Track my orders</a></div><?php }elseif((int)$order['paid']){?><div class="empty-state"><h3>This order is paid</h3><p>Track fulfilment from your orders page.</p><a class="btn" href="<?=e(BASE_URL.'/orders.php')?>">Track my orders</a></div><?php }else{?>
<section class="checkout-summary"><p class="eyebrow">Order #<?=$order['id']?></p><h2>Complete your payment</h2><p><?=e($order['delivery_type']==='hall'?'Hall delivery: '.$order['address']:'Campus pickup')?></p>
<?php foreach($rows as $item):?><p><?=e($item['name'])?> · <?=e($item['shop'])?> × <?=$item['qty']?> <b><?=money($item['price']*$item['qty'])?></b></p><?php endforeach;?>
<p class="payment-total">Total due: <b><?=money($order['total'])?></b></p></section>
<form method="post" class="form"><input type="hidden" name="t" value="<?=csrf()?>"><input type="hidden" name="id" value="<?=(int)$order['id']?>"><button type="submit">Pay with mobile money or card</button></form>
<p>Your order stays unpaid until Paystack confirms payment. You can return to this page to retry.</p>
<?php }
foot();
