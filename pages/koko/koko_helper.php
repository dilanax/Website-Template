<?php
/**
 * 4MEN COLLECTION - Koko Payment Gateway Helper
 * Handles RSA-SHA256 Signing, Verification, and Crash-Proof Session-to-Order Finalization.
 */

if (!function_exists('getKokoGatewayConfig')) {
    function getKokoGatewayConfig($pdo) {
        $stmt = $pdo->prepare("SELECT * FROM payment_gateways WHERE gateway_id = 'koko' LIMIT 1");
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }
}

if (!function_exists('getKokoApiBaseUrl')) {
    function getKokoApiBaseUrl($environment = 'sandbox') {
        if ($environment === 'live' || $environment === 'prod' || $environment === 'production') {
            return 'https://prodapi.paykoko.com';
        }
        return 'https://qaapi.paykoko.com';
    }
}

/**
 * Strictly ordered Data String as per Koko V1.06 documentation:
 */
if (!function_exists('buildKokoDataString')) {
    function buildKokoDataString($params) {
        return (string)($params['_mId'] ?? '') .
               (string)($params['_amount'] ?? '') .
               (string)($params['_currency'] ?? '') .
               (string)($params['_pluginName'] ?? '') .
               (string)($params['_pluginVersion'] ?? '') .
               (string)($params['_returnUrl'] ?? '') .
               (string)($params['_cancelUrl'] ?? '') .
               (string)($params['_orderId'] ?? '') .
               (string)($params['_reference'] ?? '') .
               (string)($params['_firstName'] ?? '') .
               (string)($params['_lastName'] ?? '') .
               (string)($params['_email'] ?? '') .
               (string)($params['_description'] ?? '') .
               (string)($params['api_key'] ?? '') .
               (string)($params['_responseUrl'] ?? '');
    }
}

/**
 * Sign data string with Merchant RSA Private Key (SHA-256)
 */
if (!function_exists('generateKokoSignature')) {
    function generateKokoSignature($dataString, $privateKeyPem) {
        $privateKey = openssl_pkey_get_private($privateKeyPem);
        if (!$privateKey) {
            return false;
        }

        $binarySignature = '';
        $success = openssl_sign($dataString, $binarySignature, $privateKey, OPENSSL_ALGO_SHA256);

        if (PHP_VERSION_ID < 80000 && is_resource($privateKey)) {
            openssl_free_key($privateKey);
        }

        if ($success) {
            return base64_encode($binarySignature);
        }
        return false;
    }
}

/**
 * Verify response/webhook signature with Koko Public Key (SHA-256)
 */
if (!function_exists('verifyKokoSignature')) {
    function verifyKokoSignature($dataString, $base64Signature, $publicKeyPem) {
        $publicKey = openssl_pkey_get_public($publicKeyPem);
        if (!$publicKey) {
            return false;
        }

        $decodedSig = base64_decode($base64Signature);
        $result = openssl_verify($dataString, $decodedSig, $publicKey, OPENSSL_ALGO_SHA256);

        if (PHP_VERSION_ID < 80000 && is_resource($publicKey)) {
            openssl_free_key($publicKey);
        }

        return ($result === 1);
    }
}

/**
 * Bulletproof Session-to-Order Finalization
 * Converts pending payhere_sessions record into an order in 'orders' & 'order_items' + deducts stock
 */
if (!function_exists('finalizeKokoPaidOrder')) {
    function finalizeKokoPaidOrder($pdo, $sessionId, $trnId = '') {
        try {
            $pdo->beginTransaction();

            // 1. Fetch Session Record
            $stmt = $pdo->prepare("SELECT * FROM `payhere_sessions` WHERE `id` = ? FOR UPDATE");
            $stmt->execute([(int)$sessionId]);
            $session = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$session) {
                if ($pdo->inTransaction()) { $pdo->rollBack(); }
                $GLOBALS['koko_last_error'] = "Checkout session #{$sessionId} was not found in payhere_sessions.";
                return false;
            }

            // If already finalized, return existing order ID immediately
            if ($session['status'] === 'completed' && !empty($session['created_order_id'])) {
                if ($pdo->inTransaction()) { $pdo->rollBack(); }
                return [
                    'order_id'     => (int)$session['created_order_id'],
                    'order_number' => $session['created_order_number']
                ];
            }

            $user_id       = !empty($session['user_id']) ? (int)$session['user_id'] : null;
            $first_name    = $session['customer_first_name'];
            $last_name     = $session['customer_last_name'];
            $email         = $session['customer_email'];
            $phone         = $session['customer_phone'];
            $address       = $session['billing_address'];
            $city          = $session['billing_city'];
            $province      = $session['billing_province'];
            $district      = $session['billing_district'];
            $zip_code      = $session['billing_zip_code'];
            $shipping_cost = (float)$session['shipping_cost'];
            $subtotal      = (float)$session['subtotal'];
            $total_amount  = (float)$session['total_amount'];
            $order_notes   = $session['order_notes'];

            // 2. Foreign Key Safe Check for Shipping Method
            $valid_shipping_method_id = null;
            if (!empty($session['shipping_method_id'])) {
                try {
                    $chk_sm = $pdo->prepare("SELECT id FROM shipping_methods WHERE id = ? LIMIT 1");
                    $chk_sm->execute([(int)$session['shipping_method_id']]);
                    if ($chk_sm->fetchColumn()) {
                        $valid_shipping_method_id = (int)$session['shipping_method_id'];
                    }
                } catch (Throwable $t) {
                    $valid_shipping_method_id = null;
                }
            }

            // 3. User Account Resolution (Create guest user if not present)
            if (empty($user_id)) {
                $u_stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
                $u_stmt->execute([$email]);
                $existing_u = $u_stmt->fetch(PDO::FETCH_ASSOC);

                if ($existing_u) {
                    $user_id = (int)$existing_u['id'];
                } else {
                    $plain_password = substr(str_shuffle('abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789'), 0, 8);
                    $hashed_pwd = password_hash($plain_password, PASSWORD_BCRYPT, ['cost' => 12]);
                    $base_part = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', explode('@', $email)[0])) ?: 'client';
                    $generated_username = $base_part . rand(100, 999);

                    $ins_user = $pdo->prepare("INSERT INTO users (username, email, password, user_role) VALUES (?, ?, ?, 'customer')");
                    $ins_user->execute([$generated_username, $email, $hashed_pwd]);
                    $user_id = (int)$pdo->lastInsertId();
                }
            }

            // 4. Sequential Order Number Generation (#ORD-2000X)
            $next_num = 20000;
            try {
                $last_order_stmt = $pdo->query("
                    SELECT CAST(SUBSTRING(order_number, 5) AS UNSIGNED) AS num 
                    FROM orders 
                    WHERE order_number REGEXP '^ORD-[0-9]+$' 
                    ORDER BY num DESC LIMIT 1
                ");
                $last_num = $last_order_stmt ? (int)$last_order_stmt->fetchColumn() : 0;
                if ($last_num >= 20000) { $next_num = $last_num + 1; }
            } catch (Throwable $t) { $next_num = 20000; }

            while (true) {
                $chk_dup = $pdo->prepare("SELECT id FROM orders WHERE order_number = ? LIMIT 1");
                $chk_dup->execute(['ORD-' . $next_num]);
                if (!$chk_dup->fetchColumn()) { break; }
                $next_num++;
            }
            $order_number = 'ORD-' . $next_num;

            // 5. Introspect 'orders' Table Columns to Avoid 1054 Errors
            $order_table_cols = [];
            try {
                $order_table_cols = $pdo->query("SHOW COLUMNS FROM orders")->fetchAll(PDO::FETCH_COLUMN) ?: [];
            } catch (Throwable $t) {}

            $order_fields = [
                'order_number'        => $order_number,
                'user_id'             => $user_id,
                'customer_first_name' => $first_name,
                'customer_last_name'  => $last_name,
                'customer_email'      => $email,
                'customer_phone'      => $phone,
                'billing_address'     => $address,
                'billing_city'        => $city,
                'billing_province'    => $province,
                'billing_district'    => $district,
                'billing_town'        => $city,
                'billing_zip_code'    => $zip_code,
                'shipping_zone_id'    => null,
                'shipping_method_id'  => $valid_shipping_method_id,
                'shipping_cost'       => $shipping_cost,
                'subtotal'            => $subtotal,
                'total_amount'        => $total_amount,
                'payment_method'      => 'koko',
                'payment_status'      => 'paid',
                'transaction_id'      => $trnId,
                'order_notes'         => $order_notes
            ];

            // Match status column dynamically
            if (in_array('order_status', $order_table_cols)) {
                $order_fields['order_status'] = 'processing';
            } elseif (in_array('status', $order_table_cols)) {
                $order_fields['status'] = 'processing';
            }

            // Filter strictly to existing columns
            $insert_data = [];
            foreach ($order_fields as $col => $val) {
                if (empty($order_table_cols) || in_array($col, $order_table_cols)) {
                    $insert_data[$col] = $val;
                }
            }

            $cols_sql = implode('`, `', array_keys($insert_data));
            $placeholders_sql = implode(', ', array_fill(0, count($insert_data), '?'));
            $o_stmt = $pdo->prepare("INSERT INTO `orders` (`$cols_sql`) VALUES ($placeholders_sql)");
            $o_stmt->execute(array_values($insert_data));
            $new_order_id = (int)$pdo->lastInsertId();

            // 6. Introspect 'order_items' and Insert Items + Auto-deduct stock
            $items_table_cols = [];
            try {
                $items_table_cols = $pdo->query("SHOW COLUMNS FROM order_items")->fetchAll(PDO::FETCH_COLUMN) ?: [];
            } catch (Throwable $t) {}

            $order_items = json_decode((string)$session['cart_items_json'], true) ?: [];

            $upd_stock_stmt = $pdo->prepare("
                UPDATE products 
                SET stock_quantity = GREATEST(0, stock_quantity - ?),
                    stock_status = CASE WHEN (stock_quantity - ?) <= 0 THEN 'outofstock' ELSE 'instock' END 
                WHERE id = ? AND manage_stock = 1 AND stock_quantity IS NOT NULL
            ");

            $upd_var_stmt = $pdo->prepare("
                UPDATE product_variations 
                SET stock_quantity = GREATEST(0, stock_quantity - ?) 
                WHERE id = ? AND stock_quantity IS NOT NULL
            ");

            foreach ($order_items as $i) {
                $p_id   = (int)($i['pid'] ?? $i['product_id'] ?? 0);
                $v_id   = !empty($i['vid']) ? (int)$i['vid'] : (!empty($i['variation_id']) ? (int)$i['variation_id'] : null);
                $p_name = (string)($i['p_name'] ?? $i['name'] ?? 'Tailored Piece');
                $v_name = !empty($i['v_name']) ? (string)$i['v_name'] : (!empty($i['variation_name']) ? (string)$i['variation_name'] : null);
                $qty    = max(1, (int)($i['qty'] ?? $i['quantity'] ?? 1));
                $price  = (float)($i['price'] ?? 0);
                $total  = (float)($i['total'] ?? ($price * $qty));

                $item_fields = [
                    'order_id'       => $new_order_id,
                    'product_id'     => $p_id,
                    'variation_id'   => $v_id,
                    'product_name'   => $p_name,
                    'variation_name' => $v_name,
                    'quantity'       => $qty,
                    'price'          => $price,
                    'total'          => $total
                ];

                $item_insert = [];
                foreach ($item_fields as $col => $val) {
                    if (empty($items_table_cols) || in_array($col, $items_table_cols)) {
                        $item_insert[$col] = $val;
                    }
                }

                $i_cols = implode('`, `', array_keys($item_insert));
                $i_place = implode(', ', array_fill(0, count($item_insert), '?'));
                $i_stmt = $pdo->prepare("INSERT INTO `order_items` (`$i_cols`) VALUES ($i_place)");
                $i_stmt->execute(array_values($item_insert));

                if ($p_id > 0) { $upd_stock_stmt->execute([$qty, $qty, $p_id]); }
                if (!empty($v_id)) { $upd_var_stmt->execute([$qty, $v_id]); }
            }

            // 7. Update Session Status to Completed
            $upd_sess = $pdo->prepare("
                UPDATE `payhere_sessions` 
                SET `status` = 'completed',
                    `payhere_payment_id` = ?,
                    `created_order_id` = ?,
                    `created_order_number` = ?,
                    `updated_at` = NOW() 
                WHERE `id` = ?
            ");
            $upd_sess->execute([$trnId, $new_order_id, $order_number, (int)$sessionId]);

            $pdo->commit();

            return [
                'order_id'     => $new_order_id,
                'order_number' => $order_number
            ];

        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error_log_msg = date('[Y-m-d H:i:s] ') . "Finalize Error (Session #$sessionId): " . $e->getMessage() . PHP_EOL;
            @file_put_contents(__DIR__ . '/koko_error_log.txt', $error_log_msg, FILE_APPEND);
            $GLOBALS['koko_last_error'] = $e->getMessage();
            return false;
        }
    }
}