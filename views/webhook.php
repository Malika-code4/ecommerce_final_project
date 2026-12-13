<?php
/** AI assistance: endpoint relocated and bootstrap path updated; payment verification logic is preserved. */
require_once __DIR__ . '/../core/core.php';
$body=file_get_contents('php://input');
if(!hash_equals(hash_hmac('sha512',$body,PAYSTACK_SECRET),$_SERVER['HTTP_X_PAYSTACK_SIGNATURE']??'')){http_response_code(401);exit;}
$e=json_decode($body,true);
if(($e['event']??'')==='charge.success'){
 $ref=$e['data']['reference']??'';
 $order=$pdo->prepare('SELECT id FROM ck_orders WHERE reference=?');$order->execute([$ref]);
 try{if($order->fetch())finalize_payment($pdo,$ref);else finalize_service_booking_payment($pdo,$ref);}
 catch(RuntimeException $x){error_log('CampusKart Paystack webhook verification failed: '.$x->getMessage());http_response_code(500);exit;}
}
http_response_code(200);
