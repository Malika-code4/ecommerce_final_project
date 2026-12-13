<?php
/** AI assistance: reorganised the original CampusKart bootstrap and documented its responsibilities; business rules remain subject to human review. */
$dbConfig = require __DIR__ . '/db_cred.php';
define('DB_HOST', $dbConfig['host']); define('DB_NAME', $dbConfig['name']); define('DB_USER', $dbConfig['user']); define('DB_PASS', $dbConfig['pass']);
define('PAYSTACK_SECRET', $dbConfig['paystack_secret']);
define('BASE_URL', rtrim($dbConfig['base_url'], '/'));
define('COMMISSION', 0.10); define('HALL_FEE', 5.00);
define('SMTP_HOST', 'smtp.gmail.com'); define('SMTP_PORT', 587); define('SMTP_ENCRYPTION', 'tls');
define('SMTP_USERNAME', getenv('CAMPUSKART_SMTP_USERNAME') ?: '');
define('SMTP_PASSWORD', getenv('CAMPUSKART_SMTP_PASSWORD') ?: '');
define('SMTP_FROM_EMAIL', getenv('CAMPUSKART_SMTP_FROM_EMAIL') ?: '');
define('SMTP_FROM_NAME', 'CampusKart');
require_once __DIR__ . '/mailer.php';
require_once __DIR__ . '/db_class.php';
if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }
$pdo = (new DatabaseConnection($dbConfig))->getConnection();
const CATS=['Food','Fashion','Accessories','Beauty','Printing','Tutoring'];
function e($s){return htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');}
function money($n){return 'GH₵'.number_format((float)$n,2);}
function valid_gmail_address($email){
 if(!is_string($email))return false;
 if(!filter_var($email,FILTER_VALIDATE_EMAIL))return false;
 $parts=explode('@',strtolower($email));
 if(count($parts)!==2||$parts[1]!=='gmail.com')return false;
 $username=explode('+',$parts[0],2)[0];
 return strlen($username)>=6&&strlen($username)<=30&&preg_match('/^[a-z0-9](?:[a-z0-9.]?[a-z0-9])*$/D',$username)===1;
}
function valid_account_password($password){
 if(!is_string($password))return false;
 return strlen($password)>=8&&preg_match('/[a-z]/i',$password)===1&&preg_match('/[0-9]/',$password)===1;
}
function save_image_upload($file,$targetDir){
 if(empty($file['name']))return null;
 $extension=strtolower(pathinfo($file['name'],PATHINFO_EXTENSION));
 if(!in_array($extension,['jpg','jpeg','png','webp'],true)||($file['size']??0)>=2000000||!is_uploaded_file($file['tmp_name']??'')||!getimagesize($file['tmp_name'])){
  throw new RuntimeException('Image must be JPG/PNG/WEBP under 2MB.');
 }
 $filename=bin2hex(random_bytes(8)).'.'.$extension;
 if(!move_uploaded_file($file['tmp_name'],$targetDir.'/'.$filename))throw new RuntimeException('The image could not be saved. Please try again.');
 return $filename;
}
function me(){return $_SESSION['user']??null;}
function need($role=null){$u=me();if(!$u||($role&&$u['role']!==$role)){header('Location: '.BASE_URL.'/login.php');exit;}return $u;}
function csrf(){if(empty($_SESSION['t']))$_SESSION['t']=bin2hex(random_bytes(16));return $_SESSION['t'];}
function csrf_check(){$submitted=$_POST['t']??'';if(!is_string($submitted)||!hash_equals($_SESSION['t']??'',$submitted)){http_response_code(403);die('Invalid request token');}}
function head($title){$u=me();$n=array_sum($_SESSION['cart']??[]);
echo '<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#0b1629"><title>'.e($title).' | CampusKart</title><link rel="stylesheet" href="'.BASE_URL.'/css/style.css?v='.(@filemtime(__DIR__.'/../css/style.css') ?: time()).'"><script src="'.BASE_URL.'/js/cart.js?v='.(@filemtime(__DIR__.'/../js/cart.js') ?: time()).'" defer></script></head><body>';
echo '<div class="announcement">Discover something special, made right here on campus</div><header class="site-header"><nav class="site-nav" aria-label="Main navigation"><a class="brand" href="'.BASE_URL.'/index.php"><span class="brand-mark" aria-hidden="true">C</span>CampusKart</a>';
echo '<button class="nav-toggle" type="button" aria-label="Open navigation menu" aria-expanded="false" aria-controls="primary-navigation"><span class="nav-toggle-icon" aria-hidden="true"></span><span class="nav-toggle-label">Menu</span></button>';
echo '<div class="nav-links" id="primary-navigation"><a href="'.BASE_URL.'/index.php">Shop</a>';
if($u&&$u['role']==='seller')echo '<a href="'.BASE_URL.'/views/seller/index.php">Seller studio</a>';
if($u&&$u['role']==='admin')echo '<a href="'.BASE_URL.'/views/admin/index.php">Admin</a>';
if($u&&$u['role']!=='admin'){echo '<a href="'.BASE_URL.'/orders.php">My orders</a><a href="'.BASE_URL.'/bookings.php">My bookings</a>';}
echo '<a href="'.BASE_URL.'/help.php">Help &amp; contact</a></div><div class="nav-account"><a class="cart-link" href="'.BASE_URL.'/cart.php">Bag ('.$n.')</a>';
if($u)echo '<a href="'.BASE_URL.'/logout.php">Logout</a>';
else echo '<a href="'.BASE_URL.'/login.php">Login</a><a href="'.BASE_URL.'/register.php">Join</a>';
echo '</div></nav></header><main><h1>'.e($title).'</h1>';}
function foot(){echo '</main><footer class="site-footer"><div class="footer-brand">CampusKart</div><p>Good finds. Great stories. All from your campus.</p><p><a href="'.BASE_URL.'/help.php">Help &amp; contact</a> · &copy; '.date('Y').' CampusKart</p></footer></body></html>';}

function paystack($path,$body=null){
 if(PAYSTACK_SECRET==='sk_test_REPLACE_ME'||PAYSTACK_SECRET===''){
  throw new RuntimeException('Add your Paystack secret key in core/db_cred.php before accepting payments.');
 }
 $ch=curl_init('https://api.paystack.co'.$path);
 if($ch===false)throw new RuntimeException('Could not start the Paystack payment request.');
 curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>1,CURLOPT_TIMEOUT=>30,CURLOPT_HTTPHEADER=>['Authorization: Bearer '.PAYSTACK_SECRET,'Content-Type: application/json']]);
 if($body){curl_setopt($ch,CURLOPT_POST,1);curl_setopt($ch,CURLOPT_POSTFIELDS,json_encode($body));}
 $r=curl_exec($ch);
 if($r===false){$error=curl_error($ch);curl_close($ch);throw new RuntimeException('Paystack connection failed: '.$error);}
 $status=curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);
 $data=json_decode($r,true);
 if(!is_array($data)||$status<200||$status>=300||empty($data['status'])){
  $message=is_array($data)?($data['message']??'Paystack rejected the request.'):'Paystack returned an invalid response.';
  throw new RuntimeException($message);
 }
 return $data;}

// Verifies with Paystack, then marks paid ONCE (safe if callback and webhook both fire).
function finalize_payment($pdo,$ref){
 $v=paystack('/transaction/verify/'.rawurlencode($ref));
 if(empty($v['status'])||($v['data']['status']??'')!=='success')return false;
 if(($v['data']['reference']??'')!==$ref||strtoupper($v['data']['currency']??'')!=='GHS')return false;
 $s=$pdo->prepare('SELECT * FROM ck_orders WHERE reference=?');$s->execute([$ref]);$o=$s->fetch();
 if(!$o||$o['status']==='canceled')return false;
 if((int)round($o['total']*100)!==(int)$v['data']['amount'])return false;
 if((int)$o['paid']===1)return true;
 $pdo->beginTransaction();
 $u=$pdo->prepare("UPDATE ck_orders SET paid=1,status='paid' WHERE id=? AND paid=0 AND status IN ('pending','payment_pending')");$u->execute([$o['id']]);
 if($u->rowCount()!==1){$pdo->rollBack();return false;}
 $it=$pdo->prepare('SELECT * FROM ck_order_items WHERE order_id=?');$it->execute([$o['id']]);
 foreach($it->fetchAll() as $i)$pdo->prepare('UPDATE ck_products SET stock=GREATEST(stock-?,0) WHERE id=?')->execute([$i['qty'],$i['product_id']]);
 $g=$pdo->prepare('SELECT shop_id,SUM(qty*price) g FROM ck_order_items WHERE order_id=? GROUP BY shop_id');$g->execute([$o['id']]);
 foreach($g->fetchAll() as $r){$c=round($r['g']*COMMISSION,2);
  $pdo->prepare('INSERT IGNORE INTO ck_earnings(order_id,shop_id,gross,commission,net) VALUES(?,?,?,?,?)')->execute([$o['id'],$r['shop_id'],$r['g'],$c,$r['g']-$c]);}
 $pdo->commit();return true;}

function finalize_service_booking_payment($pdo,$ref){
 $v=paystack('/transaction/verify/'.rawurlencode($ref));
 if(empty($v['status'])||($v['data']['status']??'')!=='success')return false;
 if(($v['data']['reference']??'')!==$ref||strtoupper($v['data']['currency']??'')!=='GHS')return false;
 $s=$pdo->prepare('SELECT * FROM ck_service_bookings WHERE payment_reference=?');$s->execute([$ref]);$booking=$s->fetch();
 if(!$booking)return false;
 $total=(float)$booking['price']+(float)$booking['location_fee'];
 if((int)round($total*100)!==(int)$v['data']['amount'])return false;
 if($booking['payment_status']==='paid')return true;
 if($booking['status']!=='confirmed')return false;
 $pdo->beginTransaction();
 $u=$pdo->prepare("UPDATE ck_service_bookings SET payment_status='paid' WHERE id=? AND payment_status IN ('unpaid','payment_pending') AND status='confirmed'");
 $u->execute([$booking['id']]);
 if($u->rowCount()!==1){
  $pdo->rollBack();
  $check=$pdo->prepare('SELECT payment_status FROM ck_service_bookings WHERE id=?');$check->execute([$booking['id']]);
  return $check->fetchColumn()==='paid';
 }
 $commission=round((float)$booking['price']*COMMISSION,2);
 $pdo->prepare('INSERT IGNORE INTO ck_service_earnings(booking_id,shop_id,gross,commission,net) VALUES(?,?,?,?,?)')->execute([$booking['id'],$booking['shop_id'],$total,$commission,$total-$commission]);
 $pdo->commit();return true;
}
