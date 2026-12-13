<?php
/** AI assistance: file reorganised or added as part of the requested MVC folder migration; human review and testing required. */ require_once __DIR__ . '/../../core/core.php';need('admin');
if($_SERVER['REQUEST_METHOD']==='POST'){csrf_check();$pdo->prepare('UPDATE ck_shops SET verified=? WHERE id=?')->execute([(int)$_POST['v'],(int)$_POST['id']]);header('Location: index.php');exit;}
head('Admin');
$t=$pdo->query("SELECT (SELECT COUNT(*) FROM ck_users) u,(SELECT COALESCE(SUM(total),0) FROM ck_orders WHERE paid=1)+(SELECT COALESCE(SUM(gross),0) FROM ck_service_earnings) s,(SELECT COALESCE(SUM(commission),0) FROM ck_earnings)+(SELECT COALESCE(SUM(commission),0) FROM ck_service_earnings) c")->fetch();
echo '<p>Users: <b>'.$t['u'].'</b> · Paid sales: <b>'.money($t['s']).'</b> · Platform commission: <b>'.money($t['c']).'</b></p><h2>Shops</h2><table><tr><th>Shop</th><th>Owner</th><th>Status</th><th></th></tr>';
foreach($pdo->query('SELECT s.*,u.email FROM ck_shops s JOIN ck_users u ON u.id=s.user_id') as $s){?><tr><td><?=e($s['name'])?></td><td><?=e($s['email'])?></td><td><?=$s['verified']?'Verified':'Pending'?></td>
<td><form method="post"><input type="hidden" name="t" value="<?=csrf()?>"><input type="hidden" name="id" value="<?=$s['id']?>"><input type="hidden" name="v" value="<?=$s['verified']?0:1?>"><button><?=$s['verified']?'Suspend':'Verify'?></button></form></td></tr><?php }
echo '</table><h2>Recent orders</h2><table><tr><th>#</th><th>Buyer</th><th>Total</th><th>Paid</th><th>Date</th></tr>';
foreach($pdo->query('SELECT o.*,u.email FROM ck_orders o JOIN ck_users u ON u.id=o.user_id ORDER BY o.id DESC LIMIT 30') as $o)echo '<tr><td>'.$o['id'].'</td><td>'.e($o['email']).'</td><td>'.money($o['total']).'</td><td>'.($o['paid']?'Yes':'No').'</td><td>'.e($o['created_at']).'</td></tr>';
echo '</table>';foot();
