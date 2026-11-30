<?php
global $wpdb;
$ck = 'ck_' . wc_rand_hash();
$cs = 'cs_' . wc_rand_hash();
$wpdb->insert($wpdb->prefix . 'woocommerce_api_keys', [
    'user_id'         => 1,
    'description'     => 'Lumia (local)',
    'permissions'     => 'read_write',
    'consumer_key'    => wc_api_hash($ck),
    'consumer_secret' => $cs,
    'truncated_key'   => substr($ck, -7),
]);
echo "\n=== COPIA ESTAS CLAVES EN TU .env ===\n";
echo "WOO_CONSUMER_KEY=$ck\nWOO_CONSUMER_SECRET=$cs\n";
echo "=====================================\n";
