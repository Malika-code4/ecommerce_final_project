<?php
/** AI assistance: generated a safe configuration template; developer must supply and verify local values. */
// Copy this file to db_cred.php and replace the placeholders, or set environment variables.
return [
    'host' => getenv('CAMPUSKART_DB_HOST') ?: '127.0.0.1',
    'name' => getenv('CAMPUSKART_DB_NAME') ?: 'campuskart',
    'user' => getenv('CAMPUSKART_DB_USER') ?: 'root',
    'pass' => getenv('CAMPUSKART_DB_PASS') ?: '',
    'base_url' => getenv('CAMPUSKART_BASE_URL') ?: '/campuskart_finalproject',
    'paystack_secret' => getenv('CAMPUSKART_PAYSTACK_SECRET') ?: '',
];
