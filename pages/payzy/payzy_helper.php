<?php
/**
 * 4MEN COLLECTION - Payzy Payment Gateway Helper
 * Compliant with Payzy API & JavaScript SDK specifications (including x_version quirk).
 */

if (!function_exists('getPayzyGatewayConfig')) {
    function getPayzyGatewayConfig($pdo) {
        $stmt = $pdo->prepare("SELECT * FROM payment_gateways WHERE gateway_id = 'payzy' LIMIT 1");
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }
}

if (!function_exists('getPayzyApiBaseUrl')) {
    function getPayzyApiBaseUrl($environment = 'sandbox') {
        if ($environment === 'live' || $environment === 'prod' || $environment === 'production') {
            return 'https://api.payzy.lk';
        }
        return 'https://api.payzypay.xyz';
    }
}

/**
 * Builds the initiation data string strictly adhering to Payzy's SDK quirk:
 * Notice: 'x_version1.0' (WITHOUT '=' sign)
 */
if (!function_exists('buildPayzyInitiateDataString')) {
    function buildPayzyInitiateDataString($data) {
        $signedFieldsList = "x_test_mode,x_shopid,x_amount,x_order_id,x_response_url,x_first_name,x_last_name,x_company,x_address,x_country,x_state,x_city,x_zip,x_phone,x_email,x_ship_to_first_name,x_ship_to_last_name,x_ship_to_company,x_ship_to_address,x_ship_to_country,x_ship_to_state,x_ship_to_city,x_ship_to_zip,x_freight,x_platform,x_version,signed_field_names";

        return "x_test_mode=" . $data['x_test_mode'] .
               ",x_shopid=" . $data['x_shopid'] .
               ",x_amount=" . $data['x_amount'] .
               ",x_order_id=" . $data['x_order_id'] .
               ",x_response_url=" . $data['x_response_url'] .
               ",x_first_name=" . $data['x_first_name'] .
               ",x_last_name=" . $data['x_last_name'] .
               ",x_company=" . $data['x_company'] .
               ",x_address=" . $data['x_address'] .
               ",x_country=" . $data['x_country'] .
               ",x_state=" . $data['x_state'] .
               ",x_city=" . $data['x_city'] .
               ",x_zip=" . $data['x_zip'] .
               ",x_phone=" . $data['x_phone'] .
               ",x_email=" . $data['x_email'] .
               ",x_ship_to_first_name=" . $data['x_ship_to_first_name'] .
               ",x_ship_to_last_name=" . $data['x_ship_to_last_name'] .
               ",x_ship_to_company=" . $data['x_ship_to_company'] .
               ",x_ship_to_address=" . $data['x_ship_to_address'] .
               ",x_ship_to_country=" . $data['x_ship_to_country'] .
               ",x_ship_to_state=" . $data['x_ship_to_state'] .
               ",x_ship_to_city=" . $data['x_ship_to_city'] .
               ",x_ship_to_zip=" . $data['x_ship_to_zip'] .
               ",x_freight=" . $data['x_freight'] .
               ",x_platform=" . $data['x_platform'] .
               ",x_version" . $data['x_version'] . // <- THE QUIRK: NO EQUALS SIGN
               ",signed_field_names=" . $signedFieldsList;
    }
}

/**
 * Builds the verification string when Payzy returns to callback
 */
if (!function_exists('buildPayzyVerifyDataString')) {
    function buildPayzyVerifyDataString($order, $response_code = '00') {
        $signedFieldsList = "response_code,x_test_mode,x_shopid,x_amount,x_order_id,x_response_url,x_first_name,x_last_name,x_company,x_address,x_country,x_state,x_city,x_zip,x_phone,x_email,x_ship_to_first_name,x_ship_to_last_name,x_ship_to_company,x_ship_to_address,x_ship_to_country,x_ship_to_state,x_ship_to_city,x_ship_to_zip,x_freight,x_platform,x_version,signed_field_names";

        return "response_code=" . $response_code .
               ",x_test_mode=" . $order['x_test_mode'] .
               ",x_shopid=" . $order['x_shopid'] .
               ",x_amount=" . $order['x_amount'] .
               ",x_order_id=" . $order['x_order_id'] .
               ",x_response_url=" . $order['x_response_url'] .
               ",x_first_name=" . $order['x_first_name'] .
               ",x_last_name=" . $order['x_last_name'] .
               ",x_company=" . $order['x_company'] .
               ",x_address=" . $order['x_address'] .
               ",x_country=" . $order['x_country'] .
               ",x_state=" . $order['x_state'] .
               ",x_city=" . $order['x_city'] .
               ",x_zip=" . $order['x_zip'] .
               ",x_phone=" . $order['x_phone'] .
               ",x_email=" . $order['x_email'] .
               ",x_ship_to_first_name=" . $order['x_ship_to_first_name'] .
               ",x_ship_to_last_name=" . $order['x_ship_to_last_name'] .
               ",x_ship_to_company=" . $order['x_ship_to_company'] .
               ",x_ship_to_address=" . $order['x_ship_to_address'] .
               ",x_ship_to_country=" . $order['x_ship_to_country'] .
               ",x_ship_to_state=" . $order['x_ship_to_state'] .
               ",x_ship_to_city=" . $order['x_ship_to_city'] .
               ",x_ship_to_zip=" . $order['x_ship_to_zip'] .
               ",x_freight=" . $order['x_freight'] .
               ",x_platform=" . $order['x_platform'] .
               ",x_version=" . $order['x_version'] . // Verification uses =
               ",signed_field_names=" . $signedFieldsList;
    }
}

/**
 * Generates HMAC-SHA256 Base64 Signature
 */
if (!function_exists('generatePayzySignature')) {
    function generatePayzySignature($dataString, $secretKey) {
        $rawHmac = hash_hmac('sha256', $dataString, $secretKey, true);
        return base64_encode($rawHmac);
    }
}

/**
 * Makes POST request to Payzy /checkout/custom-checkout
 */
if (!function_exists('callPayzyCustomCheckout')) {
    function callPayzyCustomCheckout($payload, $apiBaseUrl) {
        $url = rtrim($apiBaseUrl, '/') . '/checkout/custom-checkout';
        $jsonPayload = json_encode($payload, JSON_UNESCAPED_SLASHES);

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonPayload);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Accept: application/json'
        ]);
        curl_setopt($ch, CURLOPT_TIMEOUT, 25);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);

        $response = curl_exec($ch);
        $err = curl_error($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($err) {
            return ['status' => false, 'message' => "cURL Error: " . $err];
        }

        $decoded = json_decode($response, true);
        return [
            'status'    => ($httpCode >= 200 && $httpCode < 300),
            'http_code' => $httpCode,
            'raw'       => $response,
            'data'      => $decoded
        ];
    }
}

/**
 * Converts a paid session into an active order in 'orders' table
 */
if (!function_exists('finalizePayzyPaidOrder')) {
    function finalizePayzyPaidOrder($pdo, $sessionId, $paymentRef = '') {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("SELECT * FROM `payhere_sessions` WHERE `id` = ? FOR UPDATE");
            $stmt->execute([(int)$sessionId]);
            $session = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$session) {
                if ($pdo->inTransaction()) { $pdo->rollBack(); }
                return false;
            }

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

            if (empty($user_id)) {
                $u_stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
                $u_stmt->execute([$email]);
                $existing_u = $u_stmt->fetch(PDO::FETCH_ASSOC);

                if ($existing_u) {
                    $user_id = (int)$existing_u['id'];
                } else {
                    $plain_pwd = substr(str_shuffle('abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789'), 0, 8);
                    $hashed_pwd = password_hash($plain_pwd, PASSWORD_BCRYPT, ['cost' => 12]);
                    $base = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', explode('@', $email)[0])) ?: 'client';
                    $gen_user = $base . rand(100, 999);

                    $ins_user = $pdo->prepare("INSERT INTO users (username, email, password, user_role) VALUES (?, ?, ?, 'customer')");
                    $ins_user->execute([$gen_user, $email, $hashed_pwd]);
                    $user_id = (int)$pdo->lastInsertId();
                }
            }

            $next_num = 20000;
            try {
                $last_order_stmt = $pdo->query("SELECT CAST(SUBSTRING(order_number, 5) AS UNSIGNED) AS num FROM orders WHERE order_number REGEXP '^ORD-[0-9]+$' ORDER BY num DESC LIMIT 1");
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

            $o_stmt = $pdo->prepare("INSERT INTO `orders` (
                order_number, user_id, customer_first_name, customer_last_name, customer_email, customer_phone,
                billing_address, billing_city, billing_province, billing_district, billing_town, billing_zip_code,
                shipping_zone_id, shipping_method_id, shipping_cost, subtotal, total_amount, payment_method,
                payment_status, transaction_id, order_status, order_notes
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NULL, ?, ?, ?, ?, 'payzy', 'paid', ?, 'processing', ?)");

            $o_stmt->execute([
                $order_number, $user_id, $first_name, $last_name, $email, $phone,
                $address, $city, $province, $district, $city, $zip_code,
                $session['shipping_method_id'] ?: null, $shipping_cost, $subtotal, $total_amount,
                $paymentRef, $order_notes
            ]);
            $new_order_id = (int)$pdo->lastInsertId();

            $order_items = json_decode((string)$session['cart_items_json'], true) ?: [];
            $i_stmt = $pdo->prepare("INSERT INTO `order_items` (order_id, product_id, variation_id, product_name, variation_name, quantity, price, total) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $upd_stock = $pdo->prepare("UPDATE products SET stock_quantity = GREATEST(0, stock_quantity - ?), stock_status = CASE WHEN (stock_quantity - ?) <= 0 THEN 'outofstock' ELSE 'instock' END WHERE id = ? AND manage_stock = 1 AND stock_quantity IS NOT NULL");
            $upd_var = $pdo->prepare("UPDATE product_variations SET stock_quantity = GREATEST(0, stock_quantity - ?) WHERE id = ? AND stock_quantity IS NOT NULL");

            foreach ($order_items as $i) {
                $p_id   = (int)($i['pid'] ?? $i['product_id'] ?? 0);
                $v_id   = !empty($i['vid']) ? (int)$i['vid'] : (!empty($i['variation_id']) ? (int)$i['variation_id'] : null);
                $p_name = (string)($i['p_name'] ?? $i['name'] ?? 'Tailored Piece');
                $v_name = !empty($i['v_name']) ? (string)$i['v_name'] : (!empty($i['variation_name']) ? (string)$i['variation_name'] : null);
                $qty    = max(1, (int)($i['qty'] ?? $i['quantity'] ?? 1));
                $price  = (float)($i['price'] ?? 0);
                $total  = (float)($i['total'] ?? ($price * $qty));

                $i_stmt->execute([$new_order_id, $p_id, $v_id, $p_name, $v_name, $qty, $price, $total]);
                if ($p_id > 0) { $upd_stock->execute([$qty, $qty, $p_id]); }
                if (!empty($v_id)) { $upd_var->execute([$qty, $v_id]); }
            }

            $pdo->prepare("UPDATE `payhere_sessions` SET `status` = 'completed', `payhere_payment_id` = ?, `created_order_id` = ?, `created_order_number` = ?, `updated_at` = NOW() WHERE `id` = ?")
                ->execute([$paymentRef, $new_order_id, $order_number, (int)$sessionId]);

            $pdo->commit();
            return [
                'order_id'     => $new_order_id,
                'order_number' => $order_number
            ];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            @file_put_contents(__DIR__ . '/payzy_error_log.txt', date('[Y-m-d H:i:s] ') . "Finalize Error: " . $e->getMessage() . PHP_EOL, FILE_APPEND);
            return false;
        }
    }
}