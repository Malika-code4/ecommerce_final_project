<?php
/** AI assistance: endpoint relocated and bootstrap path updated; payment verification logic is preserved. */
require_once __DIR__ . '/../core/core.php';
$ref=$_GET['reference']??$_GET['trxref']??'';
$owner=null;
if($ref!==''&&me()){$s=$pdo->prepare('SELECT id,user_id FROM ck_orders WHERE reference=?');$s->execute([$ref]);$owner=$s->fetch();}
$bookingOwner=null;
if(!$owner&&$ref!==''&&me()){$s=$pdo->prepare('SELECT id,user_id FROM ck_service_bookings WHERE payment_reference=?');$s->execute([$ref]);$bookingOwner=$s->fetch();}
$ok=false;$paymentError='';$isBooking=false;
if($owner&&(int)$owner['user_id']===(int)me()['id']){
 try{$ok=finalize_payment($pdo,$ref);}
 catch(RuntimeException $x){error_log('CampusKart payment verification failed for order '.$owner['id'].': '.$x->getMessage());$paymentError=$x->getMessage();}
}elseif($bookingOwner&&(int)$bookingOwner['user_id']===(int)me()['id']){
 $isBooking=true;
 try{$ok=finalize_service_booking_payment($pdo,$ref);}
 catch(RuntimeException $x){error_log('CampusKart payment verification failed for booking '.$bookingOwner['id'].': '.$x->getMessage());$paymentError=$x->getMessage();}
}
if($ok&&!$isBooking)unset($_SESSION['cart']);
head($ok?'Payment successful':'Payment not confirmed');
if($ok&&$isBooking)echo '<div class="msg">Your service booking payment is confirmed.</div><a class="btn" href="'.e(BASE_URL.'/bookings.php').'">View my bookings</a>';
elseif($ok)echo '<div class="msg">Thank you! Your payment is confirmed and the shop can now prepare your order.</div><a class="btn" href="'.e(BASE_URL.'/orders.php').'">Track your order</a>';
else echo '<div class="msg">We could not confirm this payment. '.($paymentError?e($paymentError).' ':'').'If you were charged, check your payment status shortly or retry payment from your '.($isBooking?'bookings':'orders').'.</div><a class="btn" href="'.e(BASE_URL.($isBooking?'/bookings.php':'/orders.php')).'">View my '.($isBooking?'bookings':'orders').'</a>';
foot();
