<?php
// Ensure Central Zoho Mailer is loaded with correct relative path
if (file_exists(__DIR__ . '/../../../config/zoho.php')) {
    require_once __DIR__ . '/../../../config/zoho.php';
} elseif (file_exists(__DIR__ . '/../../../../config/zoho.php')) {
    require_once __DIR__ . '/../../../../config/zoho.php';
}

// Helper Function: Random Password Generator
function generateRandomPassword($length = 8) {
    $chars = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    return substr(str_shuffle($chars), 0, $length);
}

// Ensure payhere_sessions table exists automatically
function ensurePayHereSessionsTable($pdo) {
    $sql = "CREATE TABLE IF NOT EXISTS `payhere_sessions` (
      `id` int(11) NOT NULL AUTO_INCREMENT,
      `order_reference` varchar(64) NOT NULL UNIQUE,
      `user_id` int(11) DEFAULT NULL,
      `customer_first_name` varchar(100) NOT NULL,
      `customer_last_name` varchar(100) NOT NULL,
      `customer_email` varchar(150) NOT NULL,
      `customer_phone` varchar(20) NOT NULL,
      `billing_address` text NOT NULL,
      `billing_city` varchar(100) NOT NULL,
      `billing_province` varchar(100) DEFAULT NULL,
      `billing_district` varchar(100) DEFAULT NULL,
      `billing_town` varchar(100) DEFAULT NULL,
      `billing_zip_code` varchar(20) DEFAULT NULL,
      `shipping_zone_id` int(11) DEFAULT NULL,
      `shipping_method_id` int(11) DEFAULT NULL,
      `shipping_cost` decimal(10,2) NOT NULL DEFAULT 0.00,
      `subtotal` decimal(10,2) NOT NULL DEFAULT 0.00,
      `total_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
      `order_notes` text DEFAULT NULL,
      `cart_items_json` longtext NOT NULL,
      `status` enum('pending','completed','cancelled') DEFAULT 'pending',
      `payhere_payment_id` varchar(100) DEFAULT NULL,
      `created_order_id` int(11) DEFAULT NULL,
      `created_order_number` varchar(50) DEFAULT NULL,
      `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
      `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      PRIMARY KEY (`id`),
      UNIQUE KEY `idx_payhere_ref` (`order_reference`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    $pdo->exec($sql);
}

// Ensure orders table has payment_status, transaction_id, and discount_amount columns
try {
    if (isset($pdo) && $pdo instanceof PDO) {
        $col_ps = $pdo->query("SHOW COLUMNS FROM `orders` LIKE 'payment_status'")->fetch();
        if (!$col_ps) {
            $pdo->exec("ALTER TABLE `orders` ADD COLUMN `payment_status` VARCHAR(50) DEFAULT 'pending' AFTER `payment_method`, ADD COLUMN `transaction_id` VARCHAR(100) NULL AFTER `payment_status`");
        }
        $col_disc = $pdo->query("SHOW COLUMNS FROM `orders` LIKE 'discount_amount'")->fetch();
        if (!$col_disc) {
            $pdo->exec("ALTER TABLE `orders` ADD COLUMN `discount_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER `subtotal`");
        }
    }
} catch (Throwable $e) {}

// -------------------------------------------------------------
// 1. AJAX ENDPOINT: Shipping Calculation
// -------------------------------------------------------------
if (isset($_POST['action']) && $_POST['action'] === 'calculate_shipping') {
    while (ob_get_level()) { ob_end_clean(); }
    header('Content-Type: application/json; charset=utf-8');
    
    $district_name = trim(str_replace(' District', '', (string)($_POST['district_name'] ?? '')));
    $province_name = trim((string)($_POST['province_name'] ?? ''));

    $district_id = null;
    $province_id = null;

    if (!empty($district_name)) {
        $dist_stmt = $pdo->prepare("SELECT id, parent_id FROM geo_regions WHERE type = 'district' AND name LIKE ? LIMIT 1");
        $dist_stmt->execute(["%$district_name%"]);
        $dist_row = $dist_stmt->fetch(PDO::FETCH_ASSOC);
        if ($dist_row) {
            $district_id = (int)$dist_row['id'];
            $province_id = (int)$dist_row['parent_id'];
        }
    }

    if (!$province_id && !empty($province_name)) {
        $prov_stmt = $pdo->prepare("SELECT id FROM geo_regions WHERE type = 'province' AND name LIKE ? LIMIT 1");
        $prov_stmt->execute(["%$province_name%"]);
        $province_id = $prov_stmt->fetchColumn() ?: null;
    }

    $subtotal = 0;
    $total_order_weight = 0;

    if (!empty($_SESSION['cart'])) {
        foreach ($_SESSION['cart'] as $item) {
            $pid = (int)$item['product_id'];
            $vid = (int)$item['variation_id'];
            $qty = (int)$item['quantity'];

            $stmt = $pdo->prepare("SELECT regular_price, sale_price, weight FROM products WHERE id = ?");
            $stmt->execute([$pid]);
            $p = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($p) {
                $price = $p['sale_price'] > 0 ? (float)$p['sale_price'] : (float)$p['regular_price'];
                if ($vid > 0) {
                    $v_stmt = $pdo->prepare("SELECT regular_price, sale_price FROM product_variations WHERE id = ?");
                    $v_stmt->execute([$vid]);
                    $v = $v_stmt->fetch(PDO::FETCH_ASSOC);
                    if ($v) { 
                        $price = $v['sale_price'] > 0 ? (float)$v['sale_price'] : (float)$v['regular_price']; 
                    }
                }
                $subtotal += ($price * $qty);

                $item_weight = (float)($p['weight'] ?? 0);
                if ($item_weight > 0) {
                    $total_order_weight += ($item_weight * $qty);
                }
            }
        }
    }

    $extra_weight_fee = 0.00;
    $weight_label = '';

    if ($total_order_weight > 0) {
        $w_stmt = $pdo->prepare("
            SELECT extra_cost, label FROM geo_weight_rates 
            WHERE is_active = 1 
            AND ? >= min_weight 
            AND (? <= max_weight OR max_weight IS NULL)
            ORDER BY min_weight DESC LIMIT 1
        ");
        $w_stmt->execute([$total_order_weight, $total_order_weight]);
        $matched_weight = $w_stmt->fetch(PDO::FETCH_ASSOC);

        if ($matched_weight) {
            $extra_weight_fee = (float)$matched_weight['extra_cost'];
            $weight_label = $matched_weight['label'] ? " [Weight: {$total_order_weight}kg]" : "";
        }
    }

    $rate_sql = "
        SELECT * FROM geo_delivery_rates 
        WHERE is_active = 1 
        AND (
            district_id = ? 
            OR (province_id = ? AND district_id IS NULL)
            OR (province_id IS NULL AND district_id IS NULL)
        )
        ORDER BY district_id DESC, province_id DESC, cost ASC
    ";
    
    $r_stmt = $pdo->prepare($rate_sql);
    $r_stmt->execute([$district_id, $province_id]);
    $matched_rates = $r_stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($matched_rates)) {
        $matched_rates = [
            [
                'id' => 0,
                'method_title' => 'Standard Delivery',
                'shipping_type' => 'paid',
                'cost' => 350.00,
                'min_order_free' => null,
                'estimated_days' => '2-4 Days'
            ]
        ];
    }

    $available_methods = [];
    foreach ($matched_rates as $r) {
        $final_cost = 0;

        if ($r['shipping_type'] === 'free') {
            $final_cost = 0.00;
        } else {
            $final_cost = (float)$r['cost'] + $extra_weight_fee;

            if (!empty($r['min_order_free']) && $subtotal >= (float)$r['min_order_free']) {
                $final_cost = 0.00;
            }
        }

        $available_methods[] = [
            'id' => $r['id'],
            'name' => htmlspecialchars((string)$r['method_title'], ENT_QUOTES, 'UTF-8') . $weight_label . " (" . htmlspecialchars((string)($r['estimated_days'] ?? '2-3 Days'), ENT_QUOTES, 'UTF-8') . ")",
            'cost' => $final_cost,
            'formatted_cost' => number_format($final_cost, 2)
        ];
    }

    echo json_encode([
        'status' => 'success',
        'subtotal' => $subtotal,
        'formatted_subtotal' => number_format($subtotal, 2),
        'methods' => $available_methods,
        'zone_id' => $district_id ?: ($province_id ?: 1),
        'total_weight' => $total_order_weight
    ]);
    exit;
}

// -------------------------------------------------------------
// 2. AJAX ENDPOINT: Place Order
// -------------------------------------------------------------
if (isset($_POST['action']) && $_POST['action'] === 'place_order') {
    while (ob_get_level()) { ob_end_clean(); }
    header('Content-Type: application/json; charset=utf-8');
    
    try {
        if (empty($_SESSION['cart'])) {
            throw new Exception("Your shopping cart is empty.");
        }

        $first_name = trim(htmlspecialchars((string)($_POST['first_name'] ?? ''), ENT_QUOTES, 'UTF-8'));
        $last_name  = trim(htmlspecialchars((string)($_POST['last_name'] ?? ''), ENT_QUOTES, 'UTF-8'));
        $email      = trim(filter_var($_POST['email'] ?? '', FILTER_SANITIZE_EMAIL));
        $phone      = trim(htmlspecialchars((string)($_POST['phone'] ?? ''), ENT_QUOTES, 'UTF-8'));
        
        $address    = trim(htmlspecialchars((string)($_POST['address'] ?? ''), ENT_QUOTES, 'UTF-8'));
        $province   = trim(htmlspecialchars((string)($_POST['province'] ?? ''), ENT_QUOTES, 'UTF-8'));
        $district   = trim(htmlspecialchars((string)($_POST['district'] ?? ''), ENT_QUOTES, 'UTF-8'));
        $city       = trim(htmlspecialchars((string)($_POST['city'] ?? ''), ENT_QUOTES, 'UTF-8'));
        $zip_code   = trim(htmlspecialchars((string)($_POST['zip_code'] ?? ''), ENT_QUOTES, 'UTF-8'));
        
        $method_id  = (int)($_POST['shipping_method'] ?? 0);
        
        $raw_method = strtolower(trim((string)($_POST['payment_method'] ?? 'bank_transfer')));
        if ($raw_method === 'payhere') {
            $payment_method = 'payhere';
        } elseif ($raw_method === 'koko') {
            $payment_method = 'koko';
        } elseif ($raw_method === 'payzy') {
            $payment_method = 'payzy';
        } elseif ($raw_method === 'cod' || $raw_method === 'cash_on_delivery') {
            $payment_method = 'COD';
        } else {
            $payment_method = 'bank_transfer';
        }
        
        $order_notes = trim(htmlspecialchars((string)($_POST['order_notes'] ?? ''), ENT_QUOTES, 'UTF-8'));
        $user_id = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;

        if (empty($first_name) || empty($email) || empty($phone) || empty($address) || empty($province) || empty($district) || empty($city)) {
            throw new Exception("Please fill in all required delivery details (Name, Email, Phone, Address, Province, District, City).");
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception("Invalid email address provided.");
        }

        // Subtotal & Items Calculation
        $subtotal = 0;
        $total_order_weight = 0;
        $order_items_data = [];

        foreach ($_SESSION['cart'] as $item) {
            $pid = (int)$item['product_id'];
            $vid = (int)$item['variation_id'];
            $qty = (int)$item['quantity'];

            $stmt = $pdo->prepare("SELECT name, regular_price, sale_price, weight FROM products WHERE id = ?");
            $stmt->execute([$pid]);
            $p = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($p) {
                $price = $p['sale_price'] > 0 ? (float)$p['sale_price'] : (float)$p['regular_price'];
                $v_name = null;
                if ($vid > 0) {
                    $v_stmt = $pdo->prepare("SELECT variation_name, regular_price, sale_price FROM product_variations WHERE id = ?");
                    $v_stmt->execute([$vid]);
                    $v = $v_stmt->fetch(PDO::FETCH_ASSOC);
                    if ($v) { 
                        $price = $v['sale_price'] > 0 ? (float)$v['sale_price'] : (float)$v['regular_price']; 
                        $v_name = $v['variation_name'];
                    }
                }

                $item_total = $price * $qty;
                $subtotal += $item_total;

                $item_weight = (float)($p['weight'] ?? 0);
                if ($item_weight > 0) {
                    $total_order_weight += ($item_weight * $qty);
                }

                $order_items_data[] = [
                    'pid'    => $pid, 
                    'vid'    => $vid, 
                    'p_name' => $p['name'], 
                    'v_name' => $v_name, 
                    'qty'    => $qty, 
                    'price'  => $price, 
                    'total'  => $item_total
                ];
            }
        }

        // Weight Extra Fee Calculation
        $extra_weight_fee = 0.00;
        if ($total_order_weight > 0) {
            $w_stmt = $pdo->prepare("
                SELECT extra_cost FROM geo_weight_rates 
                WHERE is_active = 1 
                AND ? >= min_weight 
                AND (? <= max_weight OR max_weight IS NULL)
                ORDER BY min_weight DESC LIMIT 1
            ");
            $w_stmt->execute([$total_order_weight, $total_order_weight]);
            $matched_weight = $w_stmt->fetch(PDO::FETCH_ASSOC);
            if ($matched_weight) {
                $extra_weight_fee = (float)$matched_weight['extra_cost'];
            }
        }

        // Final Shipping Cost
        $shipping_cost = 350.00;
        $method_title = 'Standard Delivery';

        if ($method_id > 0) {
            $rate_stmt = $pdo->prepare("SELECT * FROM geo_delivery_rates WHERE id = ? LIMIT 1");
            $rate_stmt->execute([$method_id]);
            $matched_rule = $rate_stmt->fetch(PDO::FETCH_ASSOC);

            if ($matched_rule) {
                $method_title = $matched_rule['method_title'];
                if ($matched_rule['shipping_type'] === 'free' || (!empty($matched_rule['min_order_free']) && $subtotal >= (float)$matched_rule['min_order_free'])) {
                    $shipping_cost = 0.00;
                } else {
                    $shipping_cost = (float)$matched_rule['cost'] + $extra_weight_fee;
                }
            }
        }

        // ==============================================================
        // DYNAMIC PAYMENT GATEWAY DISCOUNT & HANDLING FEE CALCULATION
        // ==============================================================
        $discount_amount = 0.00;
        $discount_label_text = '';
        $handling_fee = 0.00;

        $gw_cfg_stmt = $pdo->prepare("SELECT enable_discount, discount_type, discount_value, enable_handling_fee, handling_fee_percentage, handling_fee_fixed FROM payment_gateways WHERE LOWER(gateway_id) = ? LIMIT 1");
        $gw_cfg_stmt->execute([strtolower($payment_method)]);
        $gw_cfg = $gw_cfg_stmt->fetch(PDO::FETCH_ASSOC);

        if ($gw_cfg) {
            // 1. Apply Payment Gateway Discount (Percentage on Subtotal or Fixed LKR)
            if (!empty($gw_cfg['enable_discount'])) {
                $disc_type = ($gw_cfg['discount_type'] ?? 'percentage') === 'fixed' ? 'fixed' : 'percentage';
                $disc_val  = (float)($gw_cfg['discount_value'] ?? 0);

                if ($disc_val > 0) {
                    $method_label = strtoupper(str_replace('_', ' ', $payment_method));
                    if ($disc_type === 'fixed') {
                        $discount_amount = $disc_val;
                        $discount_label_text = "{$method_label} Discount";
                    } else {
                        $discount_amount = $subtotal * ($disc_val / 100);
                        $clean_pct = rtrim(rtrim(number_format($disc_val, 2), '0'), '.');
                        $discount_label_text = "{$method_label} Discount ({$clean_pct}%)";
                    }

                    if ($discount_amount > $subtotal) {
                        $discount_amount = $subtotal;
                    }
                    $discount_amount = round($discount_amount, 2);
                }
            }

            $discounted_base = max(0.00, ($subtotal - $discount_amount) + $shipping_cost);

            // 2. Apply Handling / Convenience Surcharge if enabled
            if (!empty($gw_cfg['enable_handling_fee'])) {
                $fee_pct = (float)($gw_cfg['handling_fee_percentage'] ?? 0);
                $fee_fix = (float)($gw_cfg['handling_fee_fixed'] ?? 0);
                if ($fee_pct > 0) {
                    $handling_fee += ($discounted_base * ($fee_pct / 100));
                }
                if ($fee_fix > 0) {
                    $handling_fee += $fee_fix;
                }
                $handling_fee = round($handling_fee, 2);
            }

            $total_amount = round($discounted_base + $handling_fee, 2);
        } else {
            $total_amount = round($subtotal + $shipping_cost, 2);
        }

        // ==============================================================
        // CASE A: PAYHERE PAYMENT (SESSION ONLY)
        // ==============================================================
        if ($payment_method === 'payhere') {
            ensurePayHereSessionsTable($pdo);

            $gw_stmt = $pdo->prepare("SELECT * FROM payment_gateways WHERE gateway_id = 'payhere' LIMIT 1");
            $gw_stmt->execute();
            $gw = $gw_stmt->fetch(PDO::FETCH_ASSOC);

            if (!$gw || empty($gw['is_active'])) {
                throw new Exception("PayHere payment gateway is currently disabled.");
            }
            if (empty($gw['merchant_id']) || empty($gw['merchant_secret'])) {
                throw new Exception("PayHere credentials not configured in Admin panel.");
            }

            $merchant_id      = trim((string)$gw['merchant_id']);
            $merchant_secret  = trim((string)$gw['merchant_secret']);
            $currency         = 'LKR';
            $formatted_amount = number_format((float)$total_amount, 2, '.', '');
            $payhere_ref      = 'PH-' . time() . '-' . rand(1000, 9999);

            $hash = strtoupper(
                md5(
                    $merchant_id . 
                    $payhere_ref . 
                    $formatted_amount . 
                    $currency . 
                    strtoupper(md5($merchant_secret))
                )
            );

            $ins_sess = $pdo->prepare("
                INSERT INTO payhere_sessions (
                    order_reference, user_id, customer_first_name, customer_last_name, customer_email, 
                    customer_phone, billing_address, billing_city, billing_province, billing_district, 
                    billing_town, billing_zip_code, shipping_zone_id, shipping_method_id, shipping_cost, 
                    subtotal, total_amount, order_notes, cart_items_json, status
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NULL, ?, ?, ?, ?, ?, ?, 'pending')
            ");
            $ins_sess->execute([
                $payhere_ref,
                $user_id,
                $first_name,
                $last_name,
                $email,
                $phone,
                $address,
                $city,
                $province,
                $district,
                $city,
                $zip_code,
                $method_id,
                $shipping_cost,
                $subtotal,
                $total_amount,
                $order_notes,
                json_encode($order_items_data, JSON_UNESCAPED_UNICODE)
            ]);

            $_SESSION['cart_backup'] = $_SESSION['cart'];
            $_SESSION['pending_payhere_ref'] = $payhere_ref;

            $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://";
            $currentHost = $_SERVER['HTTP_HOST'] ?? '4mencollection.loopzglobal.com';
            $siteUrl = rtrim($protocol . $currentHost, '/');

            $return_url = $siteUrl . '/pages/payhere/payhere_return.php?order_id=' . urlencode($payhere_ref);
            $cancel_url = $siteUrl . '/pages/payhere/payhere_cancel.php?order_id=' . urlencode($payhere_ref);
            $notify_url = $siteUrl . '/pages/payhere/payhere_notify.php';

            $action_url = ($gw['environment'] === 'live') 
                ? 'https://www.payhere.lk/pay/checkout' 
                : 'https://sandbox.payhere.lk/pay/checkout';

            echo json_encode([
                'status'           => 'success',
                'payment_type'     => 'payhere',
                'action_url'       => $action_url,
                'payhere_data'     => [
                    'merchant_id'    => $merchant_id,
                    'return_url'     => $return_url,
                    'cancel_url'     => $cancel_url,
                    'notify_url'     => $notify_url,
                    'first_name'     => $first_name,
                    'last_name'      => $last_name,
                    'email'          => $email,
                    'phone'          => $phone,
                    'address'        => $address,
                    'city'           => $city,
                    'country'        => 'Sri Lanka',
                    'order_id'       => $payhere_ref,
                    'items'          => 'Order (' . $payhere_ref . ')',
                    'currency'       => $currency,
                    'amount'         => $formatted_amount,
                    'hash'           => $hash
                ]
            ]);
            exit;
        }

        // ==============================================================
        // CASE B: KOKO PAYMENT (SESSION ONLY)
        // ==============================================================
        if ($payment_method === 'koko') {
            ensurePayHereSessionsTable($pdo);

            $gw_stmt = $pdo->prepare("SELECT * FROM payment_gateways WHERE gateway_id = 'koko' LIMIT 1");
            $gw_stmt->execute();
            $gw = $gw_stmt->fetch(PDO::FETCH_ASSOC);

            if (!$gw || empty($gw['is_active'])) {
                throw new Exception("Koko payment gateway is currently disabled.");
            }
            if (empty($gw['merchant_id']) || empty($gw['merchant_secret']) || empty($gw['private_key'])) {
                throw new Exception("Koko credentials not configured in Admin panel.");
            }

            $koko_ref = 'KOKO-' . time() . '-' . rand(1000, 9999);

            $ins_sess = $pdo->prepare("
                INSERT INTO payhere_sessions (
                    order_reference, user_id, customer_first_name, customer_last_name, customer_email, 
                    customer_phone, billing_address, billing_city, billing_province, billing_district, 
                    billing_town, billing_zip_code, shipping_zone_id, shipping_method_id, shipping_cost, 
                    subtotal, total_amount, order_notes, cart_items_json, status
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NULL, ?, ?, ?, ?, ?, ?, 'pending')
            ");
            $ins_sess->execute([
                $koko_ref,
                $user_id,
                $first_name,
                $last_name,
                $email,
                $phone,
                $address,
                $city,
                $province,
                $district,
                $city,
                $zip_code,
                $method_id,
                $shipping_cost,
                $subtotal,
                $total_amount,
                $order_notes,
                json_encode($order_items_data, JSON_UNESCAPED_UNICODE)
            ]);

            $session_id = $pdo->lastInsertId();
            $_SESSION['cart_backup'] = $_SESSION['cart'];

            echo json_encode([
                'status'       => 'success',
                'payment_type' => 'koko',
                'session_id'   => $session_id,
                'redirect_url' => '/pages/koko/initiate.php?session_id=' . $session_id
            ]);
            exit;
        }

        // ==============================================================
        // CASE C: PAYZY PAYMENT (SESSION ONLY)
        // ==============================================================
        if ($payment_method === 'payzy') {
            ensurePayHereSessionsTable($pdo);

            $gw_stmt = $pdo->prepare("SELECT * FROM payment_gateways WHERE gateway_id = 'payzy' LIMIT 1");
            $gw_stmt->execute();
            $gw = $gw_stmt->fetch(PDO::FETCH_ASSOC);

            if (!$gw || empty($gw['is_active'])) {
                throw new Exception("Payzy payment gateway is currently disabled.");
            }
            if (empty($gw['merchant_id']) || empty($gw['merchant_secret'])) {
                throw new Exception("Payzy credentials not configured in Admin panel.");
            }

            $payzy_ref = 'PAYZY-' . time() . '-' . rand(1000, 9999);

            $ins_sess = $pdo->prepare("
                INSERT INTO payhere_sessions (
                    order_reference, user_id, customer_first_name, customer_last_name, customer_email, 
                    customer_phone, billing_address, billing_city, billing_province, billing_district, 
                    billing_town, billing_zip_code, shipping_zone_id, shipping_method_id, shipping_cost, 
                    subtotal, total_amount, order_notes, cart_items_json, status
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NULL, ?, ?, ?, ?, ?, ?, 'pending')
            ");
            $ins_sess->execute([
                $payzy_ref,
                $user_id,
                $first_name,
                $last_name,
                $email,
                $phone,
                $address,
                $city,
                $province,
                $district,
                $city,
                $zip_code,
                $method_id,
                $shipping_cost,
                $subtotal,
                $total_amount,
                $order_notes,
                json_encode($order_items_data, JSON_UNESCAPED_UNICODE)
            ]);

            $session_id = $pdo->lastInsertId();
            $_SESSION['cart_backup'] = $_SESSION['cart'];

            echo json_encode([
                'status'       => 'success',
                'payment_type' => 'payzy',
                'session_id'   => $session_id,
                'redirect_url' => '/pages/payzy/initiate.php?session_id=' . $session_id
            ]);
            exit;
        }

        // ==============================================================
        // CASE D & E: COD & BANK TRANSFER (ACTUAL ORDERS TABLE CREATION)
        // ==============================================================
        $pdo->beginTransaction();

        $account_created = false;
        $plain_password = '';
        $generated_username = '';

        if ($user_id === null) {
            $u_stmt = $pdo->prepare("SELECT id, username FROM users WHERE email = ? LIMIT 1");
            $u_stmt->execute([$email]);
            $existing_user = $u_stmt->fetch();

            if ($existing_user) {
                $user_id = $existing_user['id'];
                $generated_username = $existing_user['username'];
            } else {
                $plain_password = generateRandomPassword(8);
                $hashed_password = password_hash($plain_password, PASSWORD_BCRYPT, ['cost' => 12]);
                $base_part = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', explode('@', $email)[0]));
                if (empty($base_part)) {
                    $base_part = 'client';
                }
                $generated_username = $base_part . rand(100, 999);

                $ins_user = $pdo->prepare("INSERT INTO users (username, email, password, user_role) VALUES (?, ?, ?, 'customer')");
                $ins_user->execute([$generated_username, $email, $hashed_password]);
                $user_id = $pdo->lastInsertId();
                $account_created = true;
            }
        }

        // Sequential Order Number Generation (#ORD-2000X)
        $next_num = 20000;
        try {
            $last_order_stmt = $pdo->query("
                SELECT CAST(SUBSTRING(order_number, 5) AS UNSIGNED) AS num 
                FROM orders 
                WHERE order_number REGEXP '^ORD-[0-9]+$' 
                ORDER BY num DESC 
                LIMIT 1
            ");
            $last_num = $last_order_stmt ? (int)$last_order_stmt->fetchColumn() : 0;
            if ($last_num >= 20000) {
                $next_num = $last_num + 1;
            }
        } catch (Exception $e) {
            $next_num = 20000;
        }

        while (true) {
            $chk_dup = $pdo->prepare("SELECT id FROM orders WHERE order_number = ? LIMIT 1");
            $chk_dup->execute(['ORD-' . $next_num]);
            if (!$chk_dup->fetchColumn()) {
                break;
            }
            $next_num++;
        }

        $order_number = 'ORD-' . $next_num;

        // Foreign Key Validation for Shipping Method
        $valid_legacy_shipping_method_id = null;
        if ($method_id > 0) {
            try {
                $chk_sm = $pdo->prepare("SELECT id FROM shipping_methods WHERE id = ? LIMIT 1");
                $chk_sm->execute([$method_id]);
                if ($chk_sm->fetchColumn()) {
                    $valid_legacy_shipping_method_id = $method_id;
                }
            } catch (Exception $e) {
                $valid_legacy_shipping_method_id = null;
            }
        }

        // Insert Order Record (Including discount_amount)
        $o_sql = "INSERT INTO orders (
                    order_number, user_id, customer_first_name, customer_last_name, customer_email, customer_phone, 
                    billing_address, billing_city, billing_province, billing_district, billing_town, billing_zip_code, 
                    shipping_zone_id, shipping_method_id, shipping_cost, subtotal, discount_amount, total_amount, payment_method, payment_status, order_notes
                  ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NULL, ?, ?, ?, ?, ?, ?, 'pending', ?)";
                  
        $o_stmt = $pdo->prepare($o_sql);
        $o_stmt->execute([
            $order_number, 
            $user_id, 
            $first_name, 
            $last_name, 
            $email, 
            $phone, 
            $address, 
            $city, 
            $province, 
            $district, 
            $city, 
            $zip_code, 
            $valid_legacy_shipping_method_id, 
            $shipping_cost, 
            $subtotal,
            $discount_amount,
            $total_amount, 
            $payment_method, 
            $order_notes
        ]);
        
        $new_order_id = $pdo->lastInsertId();

        // Insert Items & Auto-deduct Stock
        $i_stmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, variation_id, product_name, variation_name, quantity, price, total) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        
        $upd_stock_stmt = $pdo->prepare("
            UPDATE products 
            SET stock_quantity = GREATEST(0, stock_quantity - ?), 
                stock_status = CASE 
                    WHEN (stock_quantity - ?) <= 0 THEN 'outofstock' 
                    ELSE 'instock' 
                END 
            WHERE id = ? 
              AND manage_stock = 1 
              AND stock_quantity IS NOT NULL
        ");

        $upd_var_stmt = $pdo->prepare("
            UPDATE product_variations 
            SET stock_quantity = GREATEST(0, stock_quantity - ?) 
            WHERE id = ? 
              AND stock_quantity IS NOT NULL
        ");

        foreach ($order_items_data as $i) {
            $order_qty = (int)$i['qty'];
            $p_id      = (int)$i['pid'];
            $v_id      = !empty($i['vid']) ? (int)$i['vid'] : null;

            $i_stmt->execute([$new_order_id, $p_id, $v_id, $i['p_name'], $i['v_name'], $order_qty, $i['price'], $i['total']]);
            
            if ($p_id > 0) {
                $upd_stock_stmt->execute([$order_qty, $order_qty, $p_id]);
            }
            if (!empty($v_id)) {
                $upd_var_stmt->execute([$order_qty, $v_id]);
            }
        }

        $pdo->commit();
        unset($_SESSION['cart']);

        // ==============================================================
        // META CONVERSIONS API (CAPI) PURCHASE EVENT DISPATCH (COD & BANK)
        // ==============================================================
        $pixel_helper = __DIR__ . '/../../../admin/orders/pixel.php';
        if (file_exists($pixel_helper)) {
            require_once $pixel_helper;
            if (function_exists('sendFacebookCapiEvent')) {
                $event_id = 'order_' . $order_number;
                $product_ids = array_map(function($it) { return (string)$it['pid']; }, $order_items_data);
                $total_items = array_sum(array_column($order_items_data, 'qty'));

                sendFacebookCapiEvent($pdo, 'Purchase', [
                    'value'        => (float)$total_amount,
                    'currency'     => 'LKR',
                    'order_id'     => (string)$order_number,
                    'content_type' => 'product',
                    'content_ids'  => $product_ids,
                    'num_items'    => (int)$total_items
                ], [
                    'email'      => $email,
                    'phone'      => $phone,
                    'first_name' => $first_name,
                    'last_name'  => $last_name
                ], $event_id);
            }
        }

        // Fetch settings for email layout
        $settings = getZohoSettings($pdo) ?: [];
        $biz_name    = !empty($settings['business_name']) ? (string)$settings['business_name'] : '4MEN COLLECTION';
        $theme_color = !empty($settings['theme_color']) ? (string)$settings['theme_color'] : '#000000';
        $site_url    = !empty($settings['website_url']) ? rtrim((string)$settings['website_url'], '/') : 'https://4mencollection.loopzglobal.com';
        $business_wa = !empty($settings['whatsapp_number']) ? (string)$settings['whatsapp_number'] : '075 188 3565';

        // 1. Account Creation Welcome Email
        if ($account_created && !empty($plain_password)) {
            $login_url = $site_url . "/login";
            $accSubject = "Welcome to " . $biz_name . "! Your Account Details";
            $accHtml = "
                <p>Hello <strong>" . htmlspecialchars($first_name, ENT_QUOTES, 'UTF-8') . "</strong>,</p>
                <p>Thank you for shopping with us! A personal bespoke client account has been created for you:</p>
                <div style='background:#f8fafc; border:1px solid #e2e8f0; border-radius:14px; padding:18px; margin:20px 0;'>
                    <p style='margin:0 0 6px;'><strong>Username:</strong> <span style='color:{$theme_color}; font-weight:bold;'>" . htmlspecialchars($generated_username, ENT_QUOTES, 'UTF-8') . "</span></p>
                    <p style='margin:0 0 6px;'><strong>Email Address:</strong> " . htmlspecialchars($email, ENT_QUOTES, 'UTF-8') . "</p>
                    <p style='margin:0;'><strong>Temporary Password:</strong> <span style='background:#e2e8f0; color:#0f172a; padding:3px 8px; border-radius:5px; font-weight:bold; font-family:monospace;'>" . htmlspecialchars($plain_password, ENT_QUOTES, 'UTF-8') . "</span></p>
                </div>
                <div style='margin-top:16px;'>
                    <a href='{$login_url}' style='background-color:{$theme_color}; color:#fff; padding:11px 24px; border-radius:10px; text-decoration:none; font-weight:bold; font-size:13px; display:inline-block;'>Sign In to Your Account &rarr;</a>
                </div>
            ";
            sendZohoMail($email, $accSubject, $accHtml, $first_name, false, $pdo);
            usleep(300000);
        }

        // Shared Email Items Table
        $itemsHtmlTable = '<table style="width:100%; border-collapse:collapse; margin:16px 0; font-size:13px;">';
        $itemsHtmlTable .= '<thead><tr style="background:#f1f5f9; border-bottom:1px solid #e2e8f0; text-align:left;"><th style="padding:10px;">Item Description</th><th style="padding:10px; text-align:center;">Qty</th><th style="padding:10px; text-align:right;">Total</th></tr></thead><tbody>';
        foreach ($order_items_data as $it) {
            $varLabel = !empty($it['v_name']) ? '<br><span style="font-size:11px; color:#64748b;">Option: ' . htmlspecialchars((string)$it['v_name'], ENT_QUOTES, 'UTF-8') . '</span>' : '';
            $itemsHtmlTable .= '<tr style="border-bottom:1px solid #f1f5f9;">';
            $itemsHtmlTable .= '<td style="padding:10px;"><strong>' . htmlspecialchars((string)$it['p_name'], ENT_QUOTES, 'UTF-8') . '</strong>' . $varLabel . '</td>';
            $itemsHtmlTable .= '<td style="padding:10px; text-align:center;">' . (int)$it['qty'] . '</td>';
            $itemsHtmlTable .= '<td style="padding:10px; text-align:right;">Rs. ' . number_format((float)$it['total'], 2) . '</td>';
            $itemsHtmlTable .= '</tr>';
        }
        $itemsHtmlTable .= '</tbody></table>';

        $deliveryLabel = ($shipping_cost == 0) ? 'Free Delivery' : 'Rs. ' . number_format((float)$shipping_cost, 2);

        $discountEmailRow = '';
        if ($discount_amount > 0) {
            $discountEmailRow = "<div style='display:flex; justify-content:space-between; margin-bottom:5px; color:#15803d;'><span>" . htmlspecialchars($discount_label_text, ENT_QUOTES, 'UTF-8') . ":</span> <strong>-Rs. " . number_format((float)$discount_amount, 2) . "</strong></div>";
        }

        // 2. Bank Transfer Flow
        if ($payment_method === 'bank_transfer') {
            $b_stmt = $pdo->query("SELECT * FROM bank_accounts WHERE is_active = 1 ORDER BY id ASC");
            $active_banks = $b_stmt ? $b_stmt->fetchAll(PDO::FETCH_ASSOC) : [];

            $bankRowsHtml = '';
            if (!empty($active_banks)) {
                foreach ($active_banks as $ab) {
                    $bankRowsHtml .= "
                        <div style='margin-bottom:10px; padding-bottom:8px; border-bottom:1px dashed #cbd5e1;'>
                            <p style='margin:3px 0;'><strong>Bank:</strong> " . htmlspecialchars((string)$ab['bank_name'], ENT_QUOTES, 'UTF-8') . " (" . htmlspecialchars((string)$ab['branch_name'], ENT_QUOTES, 'UTF-8') . ")</p>
                            <p style='margin:3px 0;'><strong>Account Number:</strong> <span style='font-family:monospace; font-size:15px; font-weight:bold; color:{$theme_color};'>" . htmlspecialchars((string)$ab['account_number'], ENT_QUOTES, 'UTF-8') . "</span></p>
                            <p style='margin:3px 0;'><strong>Account Name:</strong> " . htmlspecialchars((string)$ab['account_name'], ENT_QUOTES, 'UTF-8') . "</p>
                        </div>
                    ";
                }
            }

            $bankNoticeHtml = "
                <div style='background:#f0fdf4; border:1px solid #bbf7d0; border-radius:14px; padding:18px; margin:20px 0;'>
                    <h3 style='margin:0 0 10px; font-size:15px; color:#166534;'>🏦 Bank Deposit / Transfer Details</h3>
                    {$bankRowsHtml}
                    <div style='background:#fef3c7; border:1px solid #fde68a; padding:12px 14px; border-radius:10px; margin-top:14px; font-size:12px; color:#92400e; line-height:1.5;'>
                        📌 <strong>Instructions:</strong> Please transfer the total due amount and WhatsApp your deposit slip with Order ID (<strong>#{$order_number}</strong>) to <strong>" . htmlspecialchars($business_wa, ENT_QUOTES, 'UTF-8') . "</strong>.
                    </div>
                </div>
            ";

            $ordSubject = "Order Received #" . $order_number . " - Bank Transfer Details";
            $ordHtml = "
                <p>Hello <strong>" . htmlspecialchars($first_name, ENT_QUOTES, 'UTF-8') . "</strong>,</p>
                <p>Your order <strong>#" . htmlspecialchars($order_number, ENT_QUOTES, 'UTF-8') . "</strong> has been registered. Please complete the bank transfer below to initiate delivery:</p>
                {$itemsHtmlTable}
                <div style='background:#f8fafc; border:1px solid #e2e8f0; border-radius:12px; padding:15px; margin-bottom:15px;'>
                    <div style='display:flex; justify-content:space-between; margin-bottom:5px;'><span>Subtotal:</span> <strong>Rs. " . number_format((float)$subtotal, 2) . "</strong></div>
                    {$discountEmailRow}
                    <div style='display:flex; justify-content:space-between; margin-bottom:5px;'><span>Delivery:</span> <strong>{$deliveryLabel}</strong></div>
                    <div style='display:flex; justify-content:space-between; font-size:15px; border-top:1px solid #e2e8f0; padding-top:6px; color:{$theme_color};'><span><strong>Total Due:</strong></span> <strong>Rs. " . number_format((float)$total_amount, 2) . "</strong></div>
                </div>
                {$bankNoticeHtml}
            ";

            sendZohoMail($email, $ordSubject, $ordHtml, $first_name, false, $pdo);

            $adminDiscountLine = $discount_amount > 0 ? "<p style='margin:4px 0; color:#15803d;'><strong>Discount Applied:</strong> -Rs. " . number_format((float)$discount_amount, 2) . " (" . htmlspecialchars($discount_label_text, ENT_QUOTES, 'UTF-8') . ")</p>" : "";

            $adminSubject = "🏦 New Bank Transfer Order: #" . $order_number;
            $adminHtml = "
                <p>A new order has been placed via Bank Transfer:</p>
                <div style='background:#f8fafc; border:1px solid #e2e8f0; padding:15px; border-radius:12px; margin:15px 0;'>
                    <p style='margin:4px 0;'><strong>Order Number:</strong> #" . htmlspecialchars($order_number, ENT_QUOTES, 'UTF-8') . "</p>
                    <p style='margin:4px 0;'><strong>Customer:</strong> " . htmlspecialchars($first_name . ' ' . $last_name, ENT_QUOTES, 'UTF-8') . " (" . htmlspecialchars($phone, ENT_QUOTES, 'UTF-8') . ")</p>
                    <p style='margin:4px 0;'><strong>Email:</strong> " . htmlspecialchars($email, ENT_QUOTES, 'UTF-8') . "</p>
                    {$adminDiscountLine}
                    <p style='margin:4px 0;'><strong>Total:</strong> Rs. " . number_format((float)$total_amount, 2) . "</p>
                </div>
                {$itemsHtmlTable}
            ";
            sendZohoAdminAlert($adminSubject, $adminHtml, $pdo);

            echo json_encode([
                'status'          => 'success', 
                'payment_type'    => 'bank_transfer',
                'order_number'    => htmlspecialchars($order_number, ENT_QUOTES, 'UTF-8'), 
                'order_id'        => (int)$new_order_id,
                'discount'        => (float)$discount_amount,
                'total'           => (float)$total_amount,
                'currency'        => 'LKR',
                'content_ids'     => array_map(function($it) { return (string)$it['pid']; }, $order_items_data),
                'num_items'       => (int)array_sum(array_column($order_items_data, 'qty')),
                'event_id'        => 'order_' . $order_number,
                'account_created' => $account_created,
                'message'         => 'Order placed! Please transfer payment to our bank account and send slip via WhatsApp.'
            ]);
            exit;
        }

        // 3. COD Flow
        if ($payment_method === 'COD') {
            $ordSubject = "Order Confirmation #" . $order_number;
            $ordHtml = "
                <p>Hello <strong>" . htmlspecialchars($first_name, ENT_QUOTES, 'UTF-8') . "</strong>,</p>
                <p>We have successfully received your order <strong>#" . htmlspecialchars($order_number, ENT_QUOTES, 'UTF-8') . "</strong> via Cash on Delivery:</p>
                {$itemsHtmlTable}
                <div style='background:#f8fafc; border:1px solid #e2e8f0; border-radius:12px; padding:15px; margin-bottom:20px;'>
                    <div style='display:flex; justify-content:space-between; margin-bottom:5px;'><span>Subtotal:</span> <strong>Rs. " . number_format((float)$subtotal, 2) . "</strong></div>
                    {$discountEmailRow}
                    <div style='display:flex; justify-content:space-between; margin-bottom:5px;'><span>Delivery:</span> <strong>{$deliveryLabel}</strong></div>
                    <div style='display:flex; justify-content:space-between; font-size:15px; border-top:1px solid #e2e8f0; padding-top:6px; color:{$theme_color};'><span><strong>Total Due (COD):</strong></span> <strong>Rs. " . number_format((float)$total_amount, 2) . "</strong></div>
                </div>
                <p style='font-size:12px; color:#64748b;'>Please prepare cash payment upon parcel arrival.</p>
            ";

            sendZohoMail($email, $ordSubject, $ordHtml, $first_name, false, $pdo);

            $adminDiscountLine = $discount_amount > 0 ? "<p style='margin:4px 0; color:#15803d;'><strong>Discount Applied:</strong> -Rs. " . number_format((float)$discount_amount, 2) . " (" . htmlspecialchars($discount_label_text, ENT_QUOTES, 'UTF-8') . ")</p>" : "";

            $adminSubject = "📦 New COD Order Received: #" . $order_number;
            $adminHtml = "
                <p>A new order has been placed via Cash on Delivery:</p>
                <div style='background:#f8fafc; border:1px solid #e2e8f0; padding:15px; border-radius:12px; margin:15px 0;'>
                    <p style='margin:4px 0;'><strong>Order Number:</strong> #" . htmlspecialchars($order_number, ENT_QUOTES, 'UTF-8') . "</p>
                    <p style='margin:4px 0;'><strong>Customer:</strong> " . htmlspecialchars($first_name . ' ' . $last_name, ENT_QUOTES, 'UTF-8') . " (" . htmlspecialchars($phone, ENT_QUOTES, 'UTF-8') . ")</p>
                    <p style='margin:4px 0;'><strong>Email:</strong> " . htmlspecialchars($email, ENT_QUOTES, 'UTF-8') . "</p>
                    {$adminDiscountLine}
                    <p style='margin:4px 0;'><strong>Total:</strong> Rs. " . number_format((float)$total_amount, 2) . "</p>
                </div>
                {$itemsHtmlTable}
            ";
            sendZohoAdminAlert($adminSubject, $adminHtml, $pdo);

            echo json_encode([
                'status'          => 'success', 
                'payment_type'    => 'cod',
                'order_number'    => htmlspecialchars($order_number, ENT_QUOTES, 'UTF-8'), 
                'order_id'        => (int)$new_order_id,
                'discount'        => (float)$discount_amount,
                'total'           => (float)$total_amount,
                'currency'        => 'LKR',
                'content_ids'     => array_map(function($it) { return (string)$it['pid']; }, $order_items_data),
                'num_items'       => (int)array_sum(array_column($order_items_data, 'qty')),
                'event_id'        => 'order_' . $order_number,
                'account_created' => $account_created,
                'message'         => 'Order placed successfully via Cash on Delivery!'
            ]);
            exit;
        }

    } catch (Throwable $e) {
        if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        while (ob_get_level()) { ob_end_clean(); }
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
        exit;
    }
}