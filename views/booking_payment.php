<?php
/** AI assistance: file relocated and paths updated; original application logic is retained and requires functional testing. */
require_once __DIR__ . '/../core/core.php';
$u=need();
$id=(int)($_GET['id']??$_POST['id']??0);
$query=$pdo->prepare('SELECT * FROM ck_service_bookings WHERE id=? AND user_id=?');
$query->execute([$id,$u['id']]);$booking=$query->fetch();
if(!$booking){http_response_code(404);head('Booking not found');echo '<div class="empty-state"><h3>Booking not found</h3><p>This booking is unavailable in your account.</p></div>';foot();exit;}
$serviceName=$booking['service_name'];
$err='';
if($_SERVER['REQUEST_METHOD']==='POST'&&$booking['status']==='confirmed'&&$booking['payment_status']!=='paid'){
 csrf_check();
 try{
  $start=$pdo->prepare("UPDATE ck_service_bookings SET payment_status='payment_pending' WHERE id=? AND user_id=? AND payment_status IN ('unpaid','payment_pending') AND status='confirmed'");
  $start->execute([$id,$u['id']]);
  if($start->rowCount()===0&&$booking['payment_status']!=='payment_pending')throw new RuntimeException('This booking can no longer be paid.');
  $response=paystack('/transaction/initialize',['email'=>$u['email'],'amount'=>(int)round(((float)$booking['price']+(float)$booking['location_fee'])*100),'currency'=>'GHS','reference'=>$booking['payment_reference'],'callback_url'=>BASE_URL.'/callback.php','channels'=>['mobile_money','card']]);
  $url=$response['data']['authorization_url']??'';$parts=parse_url($url);
  if(($parts['scheme']??'')!=='https'||($parts['host']??'')!=='checkout.paystack.com')throw new RuntimeException('Paystack returned an invalid checkout link.');
  header('Location: '.$url);exit;
 }catch(RuntimeException $x){
  $reset=$pdo->prepare("UPDATE ck_service_bookings SET payment_status='unpaid' WHERE id=? AND user_id=? AND payment_status='payment_pending'");$reset->execute([$id,$u['id']]);
  error_log('CampusKart booking payment initialization failed for booking '.$id.': '.$x->getMessage());$err=$x->getMessage();
 }
}
head('Booking payment');
if($err)echo '<div class="msg">'.e($err).'</div>';
if($booking['payment_status']==='paid'){?><div class="empty-state"><h3>This booking is paid</h3><p><?=$booking['status']==='completed'?'Your service is marked complete.':'Your appointment is confirmed.'?></p><a class="btn" href="<?=e(BASE_URL.'/bookings.php')?>">View my bookings</a></div><?php }
elseif($booking['status']!=='confirmed'){?><div class="empty-state"><h3><?=e(ucfirst($booking['status']))?></h3><p><?=$booking['status']==='pending'?'You can pay after the seller confirms your requested appointment time.':'This booking cannot be paid.'?></p><a class="btn" href="<?=e(BASE_URL.'/bookings.php')?>">Back to bookings</a></div><?php }
else{?>
<section class="checkout-summary"><p class="eyebrow">Confirmed booking</p><h2><?=e($serviceName)?></h2><p>Requested time: <?=e($booking['requested_at'])?></p><p>Service: <b><?=money($booking['price'])?></b></p><?php if((float)$booking['location_fee']>0){?><p>Hostel visit fee: <b><?=money($booking['location_fee'])?></b></p><?php }?><p class="payment-total">Total due: <b><?=money((float)$booking['price']+(float)$booking['location_fee'])?></b></p></section>
<form method="post" class="form"><input type="hidden" name="t" value="<?=csrf()?>"><input type="hidden" name="id" value="<?=(int)$booking['id']?>"><button type="submit">Pay with mobile money or card</button></form>
<p>Your booking is marked paid only after Paystack verifies the payment.</p>
<?php }
foot();
