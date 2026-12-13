<?php
/** AI assistance: file reorganised or added as part of the requested MVC folder migration; human review and testing required. */ require_once __DIR__ . '/../core/core.php';
if($_SERVER['REQUEST_METHOD']==='POST'){csrf_check();$id=(int)($_POST['id']??0);
 if(($_POST['act']??'')==='add'){
  $available=$pdo->prepare("SELECT p.id FROM ck_products p JOIN ck_shops s ON s.id=p.shop_id WHERE p.id=? AND p.is_active=1 AND p.stock>0 AND s.offering_type IN ('products','both')");$available->execute([$id]);
  if($available->fetch())$_SESSION['cart'][$id]=($_SESSION['cart'][$id]??0)+1;
  else $_SESSION['cart_error']='This item is no longer available.';
 }
 if(($_POST['act']??'')==='remove')unset($_SESSION['cart'][$id]);
 header('Location: cart.php');exit;}
$cart=$_SESSION['cart']??[];$rows=[];$sub=0;$cartError=$_SESSION['cart_error']??'';unset($_SESSION['cart_error']);
if($cart){$in=implode(',',array_fill(0,count($cart),'?'));$s=$pdo->prepare("SELECT p.* FROM ck_products p JOIN ck_shops sh ON sh.id=p.shop_id WHERE p.is_active=1 AND sh.offering_type IN ('products','both') AND p.id IN($in)");$s->execute(array_keys($cart));$rows=$s->fetchAll();
 $availableIds=array_fill_keys(array_map('intval',array_column($rows,'id')),true);
 foreach($cart as $cartId=>$quantity)if(!isset($availableIds[(int)$cartId])){unset($_SESSION['cart'][$cartId]);$cartError='An unavailable item was removed from your bag.';}
 $cart=$_SESSION['cart']??[];
}
head('Your cart');if($cartError)echo '<div class="msg">'.e($cartError).'</div>';if(!$rows)echo '<p>Your cart is empty.</p>';else{?>
<table><tr><th>Item</th><th>Qty</th><th>Price</th><th></th></tr>
<?php foreach($rows as $p){$q=$cart[$p['id']];$sub+=$q*$p['price'];?><tr><td><?=e($p['name'])?></td><td><?=$q?></td><td><?=money($q*$p['price'])?></td>
<td><form method="post"><input type="hidden" name="t" value="<?=csrf()?>"><input type="hidden" name="act" value="remove"><input type="hidden" name="id" value="<?=$p['id']?>"><button>Remove</button></form></td></tr><?php }?></table>
<p><b>Subtotal: <?=money($sub)?></b></p><a class="btn" href="checkout.php">Checkout</a><?php }
foot();
