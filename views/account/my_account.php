<?php
/** AI assistance: account landing view scaffold; account details are currently available through orders/bookings and session profile. */
require_once __DIR__.'/../../core/core.php'; $u=need(); head('My account'); echo '<p>Signed in as '.e($u['name']).' ('.e($u['email']).').</p><p><a class="btn" href="'.e(BASE_URL.'/orders.php').'">My orders</a> <a class="btn" href="'.e(BASE_URL.'/bookings.php').'">My bookings</a></p>'; foot();
