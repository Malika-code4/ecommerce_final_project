<?php
/** AI assistance: reusable navigation sidebar scaffold for future view extraction. */
$sidebarUser = me(); ?>
<aside class="account-sidebar"><a href="<?=e(BASE_URL.'/index.php')?>">Marketplace</a><?php if($sidebarUser): ?><a href="<?=e(BASE_URL.'/orders.php')?>">Orders</a><a href="<?=e(BASE_URL.'/bookings.php')?>">Bookings</a><?php endif; ?></aside>
