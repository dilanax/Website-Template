<?php
// PayHere Helper: Finalize Orders & Central Zoho Email Dispatch

require_once __DIR__ . '/../../config/zoho.php';

function logPayHereEvent($message, $data = []) {
    $logFile = __DIR__ . '/payhere_log.txt';
    $timestamp = date('Y-m-d H:i:s');
    $logContent = "[{$timestamp}] {$message}" . PHP_EOL;
    if (!empty($data)) {
        $logContent .= json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . PHP_EOL;
    }
    $logContent .= "--------------------------------------------------------" . PHP_EOL;
    @file_put_contents($logFile, $logContent, FILE_APPEND);
}

// Backward compatibility wrapper forwarding to central Zoho mailer
function sendZohoMailSocket($pdo, $toEmail, $toName, $subject, $htmlContent) {
    return sendZohoMail($toEmail, $subject, $htmlContent, $toName, false, $pdo);
}

// Create real Order ONLY AFTER successful payment verification
function finalizePayHerePaidOrder($pdo, $order_reference, $payment_id, $method_name = 'PayHere') {
    logPayHereEvent("Finalizing Order for Ref: {$order_reference}", ['payment_id' => $payment_id, 'method' => $method_name]);

    $stmt = $pdo->prepare("SELECT * FROM payhere_sessions WHERE order_reference = ? LIMIT 1");
    $stmt->execute([$order_reference]);
    $session = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$session) {
        logPayHereEvent("ERROR: Session not found for ref {$order_reference}");
        return false;
    }

    // Already created (Idempotent - prevents duplicate order entries)
    if ($session['status'] === 'completed' && !empty($session['created_order_number'])) {
        logPayHereEvent("Order already finalized previously: {$session['created_order_number']}");
        return [
            'order_id'     => $session['created_order_id'],
            'order_number' => $session['created_order_number']
        ];
    }

    try {
        $pdo->beginTransaction();

        $user_id = !empty($session['user_id']) ? (int)$session['user_id'] : null;
        $account_created = false;
        $plain_password = '';
        $generated_username = '';

        // 1. Account Creation if Guest
        if (empty($user_id) && !empty($session['customer_email'])) {
            try {
                $u_stmt = $pdo->prepare("SELECT id, username FROM users WHERE email = ? LIMIT 1");
                $u_stmt->execute([$session['customer_email']]);
                $existing = $u_stmt->fetch(PDO::FETCH_ASSOC);

                if ($existing) {
                    $user_id = (int)$existing['id'];
                    $generated_username = $existing['username'];
                } else {
                    $chars = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
                    $plain_password = substr(str_shuffle($chars), 0, 8);
                    $hashed_password = password_hash($plain_password, PASSWORD_BCRYPT, ['cost' => 12]);
                    
                    $base_user = explode('@', (string)$session['customer_email'])[0];
                    $clean_base = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $base_user));
                    if (empty($clean_base)) {
                        $clean_base = 'user';
                    }
                    $generated_username = $clean_base . rand(100, 999);

                    $ins_u = $pdo->prepare("INSERT INTO users (username, email, password, user_role) VALUES (?, ?, ?, 'customer')");
                    $ins_u->execute([$generated_username, $session['customer_email'], $hashed_password]);
                    $user_id = (int)$pdo->lastInsertId();
                    $account_created = true;
                }
            } catch (Throwable $ue) {
                logPayHereEvent("Notice: Guest user creation skipped/failed: " . $ue->getMessage());
                $user_id = null;
            }
        }

        // 2. Generate Official Sequential Order Number (#ORD-2000X)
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
        } catch (Throwable $e) {
            $next_num = 20000;
        }

        while (true) {
            $chk = $pdo->prepare("SELECT id FROM orders WHERE order_number = ? LIMIT 1");
            $chk->execute(['ORD-' . $next_num]);
            if (!$chk->fetchColumn()) { break; }
            $next_num++;
        }

        $order_number = 'ORD-' . $next_num;

        // 3. Safe Shipping Method FK check
        $valid_legacy_shipping_method_id = null;
        if (!empty($session['shipping_method_id'])) {
            try {
                $chk_sm = $pdo->prepare("SELECT id FROM shipping_methods WHERE id = ? LIMIT 1");
                $chk_sm->execute([$session['shipping_method_id']]);
                if ($chk_sm->fetchColumn()) {
                    $valid_legacy_shipping_method_id = (int)$session['shipping_method_id'];
                }
            } catch (Throwable $e) {
                $valid_legacy_shipping_method_id = null;
            }
        }

        // 4. Insert into `orders` table (Marked PAID and PROCESSING)
        $admin_note = "[PayHere Online Payment Confirmed: Payment ID: {$payment_id}, Method: {$method_name}, Ref: {$order_reference}]";

        $o_sql = "INSERT INTO orders (
                    order_number, user_id, customer_first_name, customer_last_name, customer_email, customer_phone, 
                    billing_address, billing_city, billing_province, billing_district, billing_town, billing_zip_code, 
                    shipping_zone_id, shipping_method_id, shipping_cost, subtotal, total_amount, payment_method, 
                    payment_status, order_status, order_notes, admin_notes
                  ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NULL, ?, ?, ?, ?, 'payhere', 'paid', 'processing', ?, ?)";
                  
        $o_stmt = $pdo->prepare($o_sql);
        $o_stmt->execute([
            $order_number,
            $user_id,
            $session['customer_first_name'] ?? '',
            $session['customer_last_name'] ?? '',
            $session['customer_email'] ?? '',
            $session['customer_phone'] ?? '',
            $session['billing_address'] ?? '',
            $session['billing_city'] ?? '',
            $session['billing_province'] ?? null,
            $session['billing_district'] ?? null,
            $session['billing_town'] ?? ($session['billing_city'] ?? ''),
            $session['billing_zip_code'] ?? null,
            $valid_legacy_shipping_method_id,
            (float)($session['shipping_cost'] ?? 0.00),
            (float)($session['subtotal'] ?? 0.00),
            (float)($session['total_amount'] ?? 0.00),
            $session['order_notes'] ?? null,
            $admin_note
        ]);

        $new_order_id = (int)$pdo->lastInsertId();

        // 5. Insert items & Deduct Stock
        $items = json_decode((string)$session['cart_items_json'], true) ?: [];

        $i_stmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, variation_id, product_name, variation_name, quantity, price, total) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        
        $upd_stock = $pdo->prepare("
            UPDATE products 
            SET stock_quantity = GREATEST(0, COALESCE(stock_quantity, 0) - ?),
                stock_status = CASE WHEN (COALESCE(stock_quantity, 0) - ?) <= 0 THEN 'outofstock' ELSE 'instock' END
            WHERE id = ?
        ");

        $upd_var = $pdo->prepare("UPDATE product_variations SET stock_quantity = GREATEST(0, COALESCE(stock_quantity, 0) - ?) WHERE id = ?");

        foreach ($items as $it) {
            $q = (int)($it['qty'] ?? 1);
            $p_id = (int)($it['pid'] ?? 0);
            $v_id = !empty($it['vid']) ? (int)$it['vid'] : null;
            $p_name = $it['p_name'] ?? 'Product Item';
            $v_name = !empty($it['v_name']) ? $it['v_name'] : null;
            $price = (float)($it['price'] ?? 0);
            $total = (float)($it['total'] ?? ($price * $q));

            $i_stmt->execute([$new_order_id, $p_id, $v_id, $p_name, $v_name, $q, $price, $total]);
            
            if ($p_id > 0) {
                $upd_stock->execute([$q, $q, $p_id]);
            }
            if ($v_id) {
                $upd_var->execute([$q, $v_id]);
            }
        }

        // 6. Update PayHere Session Status to Completed
        $upd_sess = $pdo->prepare("
            UPDATE payhere_sessions 
            SET status = 'completed', 
                payhere_payment_id = ?, 
                created_order_id = ?, 
                created_order_number = ? 
            WHERE id = ?
        ");
        $upd_sess->execute([$payment_id, $new_order_id, $order_number, $session['id']]);

        $pdo->commit();
        logPayHereEvent("SUCCESS: Order {$order_number} (ID: {$new_order_id}) created successfully.");

        // 7. Emails Dispatch (Central Zoho Mailer)
        try {
            $settings = getZohoSettings($pdo) ?: [];
            $biz_name    = !empty($settings['business_name']) ? (string)$settings['business_name'] : 'ReadersHub';
            $theme_color = !empty($settings['theme_color']) ? (string)$settings['theme_color'] : '#0369a1';
            $site_url    = !empty($settings['website_url']) ? rtrim((string)$settings['website_url'], '/') : 'https://readershub.lk';

            // A. Account Creation Credentials Email
            if ($account_created && !empty($plain_password) && !empty($session['customer_email'])) {
                $login_url = $site_url . "/login";
                $accSubject = "Welcome to " . $biz_name . "! Your Account Details";
                $accHtml = "
                    <p>Hello <strong>" . htmlspecialchars((string)$session['customer_first_name'], ENT_QUOTES, 'UTF-8') . "</strong>,</p>
                    <p>Thank you for shopping with us! A personal account has been created for you:</p>
                    <div style='background:#f8fafc; border:1px solid #e2e8f0; border-radius:14px; padding:18px; margin:20px 0;'>
                        <p style='margin:0 0 6px;'><strong>Username:</strong> <span style='color:{$theme_color}; font-weight:bold;'>" . htmlspecialchars($generated_username, ENT_QUOTES, 'UTF-8') . "</span></p>
                        <p style='margin:0 0 6px;'><strong>Email Address:</strong> " . htmlspecialchars((string)$session['customer_email'], ENT_QUOTES, 'UTF-8') . "</p>
                        <p style='margin:0;'><strong>Temporary Password:</strong> <span style='background:#e0f2fe; color:#0369a1; padding:3px 8px; border-radius:5px; font-weight:bold; font-family:monospace;'>" . htmlspecialchars($plain_password, ENT_QUOTES, 'UTF-8') . "</span></p>
                    </div>
                    <div style='margin-top:16px;'>
                        <a href='{$login_url}' style='background-color:{$theme_color}; color:#fff; padding:11px 24px; border-radius:10px; text-decoration:none; font-weight:bold; font-size:13px; display:inline-block;'>Sign In to Your Account &rarr;</a>
                    </div>
                ";
                sendZohoMail($session['customer_email'], $accSubject, $accHtml, $session['customer_first_name'], false, $pdo);
                usleep(300000); // 0.3s socket pause
            }

            // B. Paid Order Confirmation to Customer
            $itemsHtmlTable = '<table style="width:100%; border-collapse:collapse; margin:16px 0; font-size:13px;">';
            $itemsHtmlTable .= '<thead><tr style="background:#f1f5f9; border-bottom:1px solid #e2e8f0; text-align:left;"><th style="padding:10px;">Item Description</th><th style="padding:10px; text-align:center;">Qty</th><th style="padding:10px; text-align:right;">Total</th></tr></thead><tbody>';
            foreach ($items as $it) {
                $varLabel = !empty($it['v_name']) ? '<br><span style="font-size:11px; color:#64748b;">Option: ' . htmlspecialchars((string)$it['v_name'], ENT_QUOTES, 'UTF-8') . '</span>' : '';
                $itemsHtmlTable .= '<tr style="border-bottom:1px solid #f1f5f9;">';
                $itemsHtmlTable .= '<td style="padding:10px;"><strong>' . htmlspecialchars((string)($it['p_name'] ?? 'Item'), ENT_QUOTES, 'UTF-8') . '</strong>' . $varLabel . '</td>';
                $itemsHtmlTable .= '<td style="padding:10px; text-align:center;">' . (int)($it['qty'] ?? 1) . '</td>';
                $itemsHtmlTable .= '<td style="padding:10px; text-align:right;">Rs. ' . number_format((float)($it['total'] ?? 0), 2) . '</td>';
                $itemsHtmlTable .= '</tr>';
            }
            $itemsHtmlTable .= '</tbody></table>';

            $deliveryLabel = ((float)$session['shipping_cost'] == 0) ? 'Free Delivery' : 'Rs. ' . number_format((float)$session['shipping_cost'], 2);

            $ordSubject = "Payment Confirmed! Order #" . $order_number;
            $ordHtml = "
                <p>Hello <strong>" . htmlspecialchars((string)$session['customer_first_name'], ENT_QUOTES, 'UTF-8') . "</strong>,</p>
                <p>Your payment for order <strong>#" . htmlspecialchars($order_number, ENT_QUOTES, 'UTF-8') . "</strong> has been confirmed successfully via online payment.</p>
                <div style='background:#f0fdf4; border:1px solid #bbf7d0; padding:14px 18px; border-radius:12px; margin:16px 0; color:#166534;'>
                    &#9989; <strong>Payment Received:</strong> Rs. " . number_format((float)$session['total_amount'], 2) . " [Payment ID: " . htmlspecialchars((string)$payment_id, ENT_QUOTES, 'UTF-8') . "]
                </div>
                {$itemsHtmlTable}
                <div style='background:#f8fafc; border:1px solid #e2e8f0; border-radius:12px; padding:15px; margin-bottom:20px;'>
                    <div style='display:flex; justify-content:space-between; margin-bottom:5px;'><span>Subtotal:</span> <strong>Rs. " . number_format((float)$session['subtotal'], 2) . "</strong></div>
                    <div style='display:flex; justify-content:space-between; margin-bottom:5px;'><span>Delivery:</span> <strong>{$deliveryLabel}</strong></div>
                    <div style='display:flex; justify-content:space-between; font-size:15px; border-top:1px solid #e2e8f0; padding-top:6px; color:{$theme_color};'><span><strong>Total Paid:</strong></span> <strong>Rs. " . number_format((float)$session['total_amount'], 2) . "</strong></div>
                </div>
                <p style='font-size:12px; color:#64748b;'>Our team is now preparing your parcel for dispatch. We will send you the courier tracking details as soon as it is handed over.</p>
            ";

            if (!empty($session['customer_email'])) {
                sendZohoMail($session['customer_email'], $ordSubject, $ordHtml, $session['customer_first_name'], false, $pdo);
            }

            // C. Alert to Admin
            $adminSubject = "💳 Paid Order Received: #" . $order_number;
            $adminHtml = "
                <p>A new order has been paid online via PayHere:</p>
                <div style='background:#f8fafc; border:1px solid #e2e8f0; padding:16px; border-radius:12px; margin:15px 0;'>
                    <p style='margin:4px 0;'><strong>Order Number:</strong> #" . htmlspecialchars($order_number, ENT_QUOTES, 'UTF-8') . "</p>
                    <p style='margin:4px 0;'><strong>Customer:</strong> " . htmlspecialchars((string)($session['customer_first_name'] . ' ' . $session['customer_last_name']), ENT_QUOTES, 'UTF-8') . "</p>
                    <p style='margin:4px 0;'><strong>Email:</strong> " . htmlspecialchars((string)$session['customer_email'], ENT_QUOTES, 'UTF-8') . "</p>
                    <p style='margin:4px 0;'><strong>Phone:</strong> " . htmlspecialchars((string)$session['customer_phone'], ENT_QUOTES, 'UTF-8') . "</p>
                    <p style='margin:4px 0;'><strong>Amount Paid:</strong> Rs. " . number_format((float)$session['total_amount'], 2) . " [Payment ID: " . htmlspecialchars((string)$payment_id, ENT_QUOTES, 'UTF-8') . "]</p>
                </div>
                {$itemsHtmlTable}
            ";
            sendZohoAdminAlert($adminSubject, $adminHtml, $pdo);

        } catch (Throwable $mailEx) {
            logPayHereEvent("Email sending error (ignored): " . $mailEx->getMessage());
        }

        return [
            'order_id'     => $new_order_id,
            'order_number' => $order_number
        ];

    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        logPayHereEvent("SQL EXCEPTION in finalizePayHerePaidOrder: " . $e->getMessage());
        return false;
    }
}