<?php
/** AI assistance: file relocated and paths updated; original application logic is retained and requires functional testing. */
require_once __DIR__ . '/../core/core.php';
$u=need();
if($_SERVER['REQUEST_METHOD']==='POST'){
 csrf_check();
 if(($_POST['act']??'')==='cancel'){
  $cancel=$pdo->prepare("UPDATE ck_service_bookings SET status='cancelled' WHERE id=? AND user_id=? AND status IN ('pending','confirmed') AND payment_status='unpaid'");
  $cancel->execute([(int)($_POST['id']??0),$u['id']]);
  $_SESSION['booking_message']=$cancel->rowCount()?'Your booking request was cancelled.':'This booking can no longer be cancelled.';
  header('Location: '.BASE_URL.'/bookings.php');exit;
 }
}
$message=$_SESSION['booking_message']??'';unset($_SESSION['booking_message']);
$bookings=$pdo->prepare('SELECT b.*,sh.name shop_name FROM ck_service_bookings b JOIN ck_shops sh ON sh.id=b.shop_id WHERE b.user_id=? ORDER BY b.id DESC');
$bookings->execute([$u['id']]);$rows=$bookings->fetchAll();
head('My service bookings');
if($message)echo '<div class="msg">'.e($message).'</div>';
if(!$rows){echo '<div class="empty-state"><h3>No bookings yet</h3><p>Your service booking requests and seller updates will appear here.</p><a class="btn" href="'.e(BASE_URL.'/index.php').'">Browse shops</a></div>';}
else foreach($rows as $booking){?>
<article class="order-card">
<div class="order-card-heading"><div><p class="eyebrow"><?=e($booking['shop_name'])?></p><h2><?=e($booking['service_name'])?></h2></div><strong class="order-total"><?=money((float)$booking['price']+(float)$booking['location_fee'])?></strong></div>
<div class="order-details"><span><small>Requested time</small><b><?=e($booking['requested_at'])?></b></span><span><small>Service location</small><b><?=e($booking['location_type']==='hostel'?'Student hostel':'Provider place')?></b></span><span><small>Booking status</small><b><?=e(ucfirst($booking['status']))?></b></span><span><small>Payment</small><b><?=e(ucfirst(str_replace('_',' ',$booking['payment_status'])))?></b></span></div>
<p>Location details: <?=e($booking['location_details']??'')?></p>
<?php if((float)$booking['location_fee']>0)echo '<p>Service '.money($booking['price']).' + hostel visit fee '.money($booking['location_fee']).'</p>';?>
<?php if($booking['buyer_note'])echo '<p>'.e($booking['buyer_note']).'</p>';?>
<?php if($booking['status']==='confirmed'&&$booking['payment_status']!=='paid'){?><a class="btn" href="<?=e(BASE_URL.'/booking-payment.php?id='.(int)$booking['id'])?>">Pay for confirmed booking</a><?php }elseif($booking['status']==='pending'){?><p class="order-payment-note">The seller will review your requested time. Payment becomes available after confirmation.</p><?php }elseif($booking['payment_status']==='paid'){?><p class="order-payment-note">Payment confirmed. The seller will provide the service at the agreed time.</p><?php }?>
<?php if(in_array($booking['status'],['pending','confirmed'],true)&&$booking['payment_status']==='unpaid'){?><form method="post" class="inline-action" onsubmit="return confirm('Cancel this booking request?');"><input type="hidden" name="t" value="<?=csrf()?>"><input type="hidden" name="act" value="cancel"><input type="hidden" name="id" value="<?=(int)$booking['id']?>"><button type="submit" class="button-secondary">Cancel request</button></form><?php }?>
</article>
<?php }
foot();
