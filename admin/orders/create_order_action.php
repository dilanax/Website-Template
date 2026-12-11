<?php
// Error Reporting
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if (session_status() === PHP_SESSION_NONE) { 
    session_start(); 
}

// Security Check
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'] ?? '', ['admin', 'shop_admin'])) {
    die("Access Denied");
}

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/zoho.php';

// Fetch Branding Settings
$settings = getZohoSettings($pdo) ?: [];
$biz_name    = !empty($settings['business_name']) ? (string)$settings['business_name'] : 'ReadersHub';
$theme_color = !empty($settings['theme_color']) ? (string)$settings['theme_color'] : '#0369a1';
$site_url    = !empty($settings['website_url']) ? rtrim((string)$settings['website_url'], '/') : 'https://readershub.lk';
$business_wa = !empty($settings['whatsapp_number']) ? (string)$settings['whatsapp_number'] : '070 347 27 27';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['create_order'])) {
    
    try {
        $pdo->beginTransaction();

        // 1. Customer Details Handling
        $customer_type = $_POST['customer_type'] ?? 'new';
        $user_id = null;
        $first_name = '';
        $last_name = '';
        $email = '';
        $phone = '';
        $created_temp_account = false;
        $temp_username = '';
        $temp_password = '';

        if ($customer_type === 'existing' && !empty($_POST['existing_user_id'])) {
            $user_id = (int)$_POST['existing_user_id'];
            $stmt = $pdo->prepare("SELECT username, email FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch();
            if ($user) {
                $first_name = (string)($user['username'] ?? 'Customer');
                $last_name = '';
                $email = trim((string)($user['email'] ?? ''));
            }
        } else {
            $first_name = trim(htmlspecialchars((string)($_POST['first_name'] ?? 'Customer'), ENT_QUOTES, 'UTF-8'));
            $last_name = trim(htmlspecialchars((string)($_POST['last_name'] ?? ''), ENT_QUOTES, 'UTF-8'));
            $email = trim(filter_var($_POST['email'] ?? '', FILTER_SANITIZE_EMAIL));
            $phone = trim(htmlspecialchars((string)($_POST['phone'] ?? ''), ENT_QUOTES, 'UTF-8'));

            // Check if user already exists with this email
            if (!empty($email) && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $chk_stmt = $pdo->prepare("SELECT id, username FROM users WHERE email = ? LIMIT 1");
                $chk_stmt->execute([$email]);
                $found_user = $chk_stmt->fetch(PDO::FETCH_ASSOC);

                if ($found_user) {
                    $user_id = (int)$found_user['id'];
                } else {
                    // Generate new customer credentials
                    $base_user = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $first_name));
                    if (empty($base_user)) {
                        $base_user = 'user';
                    }
                    $temp_username = $base_user . rand(100, 999);
                    
                    // Generate friendly random password (8 alphanumeric characters)
                    $chars = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
                    $temp_password = substr(str_shuffle($chars), 0, 8);
                    $hashed_password = password_hash($temp_password, PASSWORD_BCRYPT, ['cost' => 12]);

                    $ins_user = $pdo->prepare("INSERT INTO users (username, email, password, user_role) VALUES (?, ?, ?, 'customer')");
                    $ins_user->execute([$temp_username, $email, $hashed_password]);
                    $user_id = (int)$pdo->lastInsertId();
                    $created_temp_account = true;
                }
            }
        }

        // 2. Billing/Shipping Details
        $address = trim(htmlspecialchars((string)($_POST['address'] ?? ''), ENT_QUOTES, 'UTF-8'));
        $town = trim(htmlspecialchars((string)($_POST['town'] ?? ''), ENT_QUOTES, 'UTF-8'));
        $district = trim(htmlspecialchars((string)($_POST['district'] ?? ''), ENT_QUOTES, 'UTF-8'));
        $province = trim(htmlspecialchars((string)($_POST['province'] ?? ''), ENT_QUOTES, 'UTF-8'));
        $zip_code = trim(htmlspecialchars((string)($_POST['zip_code'] ?? ''), ENT_QUOTES, 'UTF-8'));
        $billing_city = $town; 

        // 3. Order Meta Data
        $order_status = $_POST['order_status'] ?? 'processing';
        $payment_method = $_POST['payment_method'] ?? 'Cash on Delivery';
        $payment_status = ($payment_method === 'Cash on Delivery') ? 'pending' : 'pending';
        $shipping_cost = !empty($_POST['shipping_cost']) ? (float)$_POST['shipping_cost'] : 0;
        $order_notes = trim(htmlspecialchars((string)($_POST['order_notes'] ?? ''), ENT_QUOTES, 'UTF-8'));
        
        $shipping_zone_id = 0;
        $shipping_method_id = 0;

        // Generate Unique Order Number
        $order_number = 'ORD-' . strtoupper(substr(uniqid(), -6));

        // 4. Calculate Subtotal from Items
        $subtotal = 0;
        $items_to_insert = [];

        if (!empty($_POST['product_id']) && is_array($_POST['product_id'])) {
            foreach ($_POST['product_id'] as $index => $pid) {
                $pid = (int)$pid;
                $qty = (int)($_POST['qty'][$index] ?? 1);
                $price = (float)($_POST['price'][$index] ?? 0);
                
                if ($pid > 0 && $qty > 0) {
                    $row_total = $price * $qty;
                    $subtotal += $row_total;
                    
                    $p_stmt = $pdo->prepare("SELECT name FROM products WHERE id = ?");
                    $p_stmt->execute([$pid]);
                    $p_name = $p_stmt->fetchColumn() ?: 'Item';

                    $items_to_insert[] = [
                        'product_id'   => $pid,
                        'product_name' => $p_name,
                        'quantity'     => $qty,
                        'price'        => $price,
                        'total'        => $row_total
                    ];
                }
            }
        }

        if (empty($items_to_insert)) {
            throw new Exception("Please add at least one product to the order.");
        }

        $total_amount = $subtotal + $shipping_cost;

        // 5. Insert Order
        $sql = "INSERT INTO orders (
            order_number, user_id, customer_first_name, customer_last_name, customer_email, customer_phone,
            billing_address, billing_city, billing_town, billing_district, billing_province, billing_zip_code,
            shipping_zone_id, shipping_method_id, shipping_cost, subtotal, total_amount, 
            payment_method, payment_status, order_status, order_notes, created_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $order_number, $user_id, $first_name, $last_name, $email, $phone,
            $address, $billing_city, $town, $district, $province, $zip_code,
            $shipping_zone_id, $shipping_method_id, $shipping_cost, $subtotal, $total_amount,
            $payment_method, $payment_status, $order_status, $order_notes
        ]);

        $new_order_id = (int)$pdo->lastInsertId();

        // 6. Insert Order Items
        $item_stmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, product_name, quantity, price, total) VALUES (?, ?, ?, ?, ?, ?)");
        foreach ($items_to_insert as $item) {
            $item_stmt->execute([
                $new_order_id, 
                $item['product_id'], 
                $item['product_name'], 
                $item['quantity'], 
                $item['price'], 
                $item['total']
            ]);
        }

        $pdo->commit();

        // ==========================================
        // ✉️ 7. ASSEMBLE & DISPATCH ORDER & CREDENTIALS EMAIL
        // ==========================================
        if (!empty($email) && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            
            // Build Ordered Items Table
            $itemsTable = '<table style="width:100%; border-collapse:collapse; margin:16px 0; font-size:13px;">';
            $itemsTable .= '<thead><tr style="background:#f1f5f9; border-bottom:1px solid #e2e8f0; text-align:left;"><th style="padding:10px;">Item Description</th><th style="padding:10px; text-align:center;">Qty</th><th style="padding:10px; text-align:right;">Total</th></tr></thead><tbody>';
            
            foreach ($items_to_insert as $it) {
                $itemsTable .= '<tr style="border-bottom:1px solid #f1f5f9;">';
                $itemsTable .= '<td style="padding:10px;"><strong>' . htmlspecialchars((string)$it['product_name'], ENT_QUOTES, 'UTF-8') . '</strong></td>';
                $itemsTable .= '<td style="padding:10px; text-align:center;">' . (int)$it['quantity'] . '</td>';
                $itemsTable .= '<td style="padding:10px; text-align:right;">Rs. ' . number_format((float)$it['total'], 2) . '</td>';
                $itemsTable .= '</tr>';
            }
            $itemsTable .= '</tbody></table>';

            $deliveryLabel = ($shipping_cost == 0) ? 'Free Delivery' : 'Rs. ' . number_format((float)$shipping_cost, 2);

            // Temporary Account Credentials Banner (if newly created)
            $accountNoticeHtml = "";
            if ($created_temp_account) {
                $loginUrl = $site_url . '/login';
                $accountNoticeHtml = "
                    <div style='background-color:#f0fdf4; border:1px solid #bbf7d0; border-radius:14px; padding:18px; margin:22px 0;'>
                        <h4 style='margin:0 0 8px; color:#166534; font-size:14px; font-weight:800;'>🎉 Your Customer Account Has Been Created!</h4>
                        <p style='margin:0 0 10px; font-size:13px; color:#15803d;'>You can now log in to track your order, access digital invoices, and manage deliveries:</p>
                        <div style='background:#ffffff; border:1px solid #dcfce7; border-radius:10px; padding:12px; margin-bottom:14px;'>
                            <p style='margin:0 0 4px; font-size:13px;'><strong>Username:</strong> <span style='color:{$theme_color}; font-weight:bold;'>" . htmlspecialchars($temp_username, ENT_QUOTES, 'UTF-8') . "</span></p>
                            <p style='margin:0 0 4px; font-size:13px;'><strong>Email Address:</strong> " . htmlspecialchars($email, ENT_QUOTES, 'UTF-8') . "</p>
                            <p style='margin:0; font-size:13px;'><strong>Temporary Password:</strong> <span style='font-family:monospace; font-weight:bold; background:#f1f5f9; padding:2px 6px; border-radius:4px; color:#0f172a;'>" . htmlspecialchars($temp_password, ENT_QUOTES, 'UTF-8') . "</span></p>
                        </div>
                        <a href='" . htmlspecialchars($loginUrl, ENT_QUOTES, 'UTF-8') . "' style='background-color:{$theme_color}; color:#ffffff; padding:10px 22px; border-radius:10px; font-weight:bold; font-size:12px; text-decoration:none; display:inline-block;'>Sign In to Your Account &rarr;</a>
                    </div>
                ";
            }

            // Bank Transfer notice if selected
            $bankNotice = "";
            if ($payment_method === 'Bank Transfer') {
                $b_stmt = $pdo->query("SELECT * FROM bank_accounts WHERE is_active = 1 ORDER BY id ASC");
                $banks = $b_stmt ? $b_stmt->fetchAll(PDO::FETCH_ASSOC) : [];
                $bankRows = '';
                foreach ($banks as $ab) {
                    $bankRows .= "<div style='margin-bottom:8px; padding-bottom:6px; border-bottom:1px dashed #cbd5e1;'><p style='margin:2px 0;'><strong>Bank:</strong> " . htmlspecialchars((string)$ab['bank_name'], ENT_QUOTES, 'UTF-8') . " (" . htmlspecialchars((string)$ab['branch_name'], ENT_QUOTES, 'UTF-8') . ")</p><p style='margin:2px 0;'><strong>Account Number:</strong> <span style='font-family:monospace; font-weight:bold; color:{$theme_color};'>" . htmlspecialchars((string)$ab['account_number'], ENT_QUOTES, 'UTF-8') . "</span></p><p style='margin:2px 0;'><strong>Account Name:</strong> " . htmlspecialchars((string)$ab['account_name'], ENT_QUOTES, 'UTF-8') . "</p></div>";
                }
                $bankNotice = "
                    <div style='background:#f0fdf4; border:1px solid #bbf7d0; border-radius:14px; padding:18px; margin:20px 0;'>
                        <h3 style='margin:0 0 10px; font-size:15px; color:#166534;'>🏦 Bank Deposit / Transfer Details</h3>
                        {$bankRows}
                        <div style='background:#fef3c7; border:1px solid #fde68a; padding:10px 14px; border-radius:8px; margin-top:12px; font-size:12px; color:#92400e;'>
                            📌 Please WhatsApp your deposit slip with Order ID to <strong>" . htmlspecialchars($business_wa, ENT_QUOTES, 'UTF-8') . "</strong>.
                        </div>
                    </div>
                ";
            }

            $subject = "Order Confirmation #" . $order_number . " - " . $biz_name;
            $htmlMsg = "
                <p>Hello <strong>" . htmlspecialchars($first_name, ENT_QUOTES, 'UTF-8') . "</strong>,</p>
                <p>Thank you for placing an order with <strong>" . htmlspecialchars($biz_name, ENT_QUOTES, 'UTF-8') . "</strong>. Your order <strong>#" . htmlspecialchars($order_number, ENT_QUOTES, 'UTF-8') . "</strong> has been created successfully.</p>
                
                {$accountNoticeHtml}
                {$itemsTable}

                <div style='background:#f8fafc; border:1px solid #e2e8f0; border-radius:12px; padding:15px; margin-bottom:15px;'>
                    <div style='display:flex; justify-content:space-between; margin-bottom:5px;'><span>Subtotal:</span> <strong>Rs. " . number_format((float)$subtotal, 2) . "</strong></div>
                    <div style='display:flex; justify-content:space-between; margin-bottom:5px;'><span>Courier Delivery Fee:</span> <strong>{$deliveryLabel}</strong></div>
                    <div style='display:flex; justify-content:space-between; font-size:15px; border-top:1px solid #e2e8f0; padding-top:6px; color:{$theme_color};'><span><strong>Total Due:</strong></span> <strong>Rs. " . number_format((float)$total_amount, 2) . "</strong></div>
                </div>

                {$bankNotice}

                <p style='font-size:12px; color:#64748b; margin-top:18px;'>
                    We will notify you with the courier tracking number as soon as your parcel is dispatched.
                </p>
            ";

            sendZohoMail($email, $subject, $htmlMsg, $first_name, false, $pdo);
        }

        $_SESSION['swal_msg'] = "Order #{$order_number} created successfully!" . ($created_temp_account ? " Temporary account credentials emailed to customer." : "");
        $_SESSION['swal_type'] = "success";
        
        header("Location: view_order.php?id=" . $new_order_id);
        exit;

    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $_SESSION['swal_msg'] = "Error: " . $e->getMessage();
        $_SESSION['swal_type'] = "error";
        header("Location: create_order.php");
        exit;
    }
} else {
    header("Location: orders.php");
    exit;
}