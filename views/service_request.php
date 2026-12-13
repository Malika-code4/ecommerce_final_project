<?php
/** AI assistance: file relocated and paths updated; original application logic is retained and requires functional testing. */
require_once __DIR__ . '/../core/core.php';
$u=need();
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit;}
csrf_check();
$serviceId=(int)($_POST['service_id']??0);
$requested=$_POST['requested_at']??'';
$note=trim($_POST['buyer_note']??'');
$locationType=$_POST['location_type']??'';
$hostelDetails=trim($_POST['location_details']??'');
if(!in_array($locationType,['hostel','provider'],true)||($locationType==='hostel'&&$hostelDetails==='')){
 $_SESSION['booking_message']='Choose a service location and provide your hostel and room details.';
 header('Location: '.BASE_URL.'/bookings.php');exit;
}
$date=DateTime::createFromFormat('Y-m-d\TH:i',$requested);
$dateErrors=DateTime::getLastErrors();
if(!$date||($dateErrors&&($dateErrors['warning_count']||$dateErrors['error_count']))||$date<=new DateTime()){
 $_SESSION['booking_message']='Choose a valid future date and time for your booking.';
 header('Location: '.BASE_URL.'/bookings.php');exit;
}
$serviceQuery=$pdo->prepare("SELECT s.*,sh.service_address FROM ck_services s JOIN ck_shops sh ON sh.id=s.shop_id WHERE s.id=? AND s.is_active=1 AND s.price>0 AND sh.verified=1 AND sh.offering_type IN ('services','both') AND sh.user_id<>?");
$serviceQuery->execute([$serviceId,$u['id']]);$service=$serviceQuery->fetch();
if(!$service){
 $_SESSION['booking_message']='That service is no longer available for booking.';
 header('Location: '.BASE_URL.'/index.php');exit;
}
$locationDetails=$locationType==='hostel'?$hostelDetails:trim($service['service_address']??'');
if($locationDetails===''){
 $_SESSION['booking_message']='This provider has not added a service location yet.';
 header('Location: '.BASE_URL.'/shop.php?id='.(int)$service['shop_id']);exit;
}
$locationFee=$locationType==='hostel'?HALL_FEE:0;
$reference='SB'.bin2hex(random_bytes(12));
$pdo->prepare('INSERT INTO ck_service_bookings(service_id,service_name,shop_id,user_id,location_type,location_details,location_fee,requested_at,buyer_note,price,payment_reference) VALUES(?,?,?,?,?,?,?,?,?,?,?)')->execute([$service['id'],$service['name'],$service['shop_id'],$u['id'],$locationType,$locationDetails,$locationFee,$date->format('Y-m-d H:i:s'),$note,$service['price'],$reference]);
$_SESSION['booking_message']='Your booking request was sent. You can pay after the seller confirms the time.';
header('Location: '.BASE_URL.'/bookings.php');exit;
