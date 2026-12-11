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

// Ensure discount_amount column exists in orders table
try {
    $col_disc = $pdo->query("SHOW COLUMNS FROM `orders` LIKE 'discount_amount'")->fetch();
    if (!$col_disc) {
        $pdo->exec("ALTER TABLE `orders` ADD COLUMN `discount_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER `subtotal`");
    }
} catch (Throwable $e) {}

// Fetch Dynamic Branding & Theme Settings
$settings = getZohoSettings($pdo) ?: [];
$biz_name    = !empty($settings['business_name']) ? (string)$settings['business_name'] : '4MEN COLLECTION';
$theme_color = !empty($settings['theme_color']) ? (string)$settings['theme_color'] : '#000000';
$business_wa = !empty($settings['whatsapp_number']) ? (string)$settings['whatsapp_number'] : '075 188 3565';
$clean_wa    = preg_replace('/[^0-9]/', '', $business_wa);
if (str_starts_with($clean_wa, '0')) {
    $clean_wa = '94' . substr($clean_wa, 1);
}

// ==========================================
// HELPER: Recalculate Totals (Preserving Discount & Shipping)
// ==========================================
function recalculateOrderTotals($pdo, $order_id) {
    $stmt = $pdo->prepare("SELECT SUM(total) AS new_subtotal FROM order_items WHERE order_id = ?");
    $stmt->execute([$order_id]);
    $res = $stmt->fetch(PDO::FETCH_ASSOC);
    $new_subtotal = (float)($res['new_subtotal'] ?? 0);

    $stmt = $pdo->prepare("SELECT shipping_cost, discount_amount FROM orders WHERE id = ?");
    $stmt->execute([$order_id]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    $shipping = (float)($order['shipping_cost'] ?? 0);
    $discount = (float)($order['discount_amount'] ?? 0);

    if ($discount > $new_subtotal) {
        $discount = $new_subtotal;
    }

    $new_total = max(0, ($new_subtotal - $discount) + $shipping);
    $pdo->prepare("UPDATE orders SET subtotal = ?, discount_amount = ?, total_amount = ? WHERE id = ?")
        ->execute([round($new_subtotal, 2), round($discount, 2), round($new_total, 2), $order_id]);
}

// ==========================================
// HANDLE POST ACTIONS
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    $order_id = isset($_POST['order_id']) ? (int)$_POST['order_id'] : 0;

    if ($order_id === 0) {
        die("Invalid Order ID.");
    }

    $o_stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ?");
    $o_stmt->execute([$order_id]);
    $order = $o_stmt->fetch(PDO::FETCH_ASSOC);

    if (!$order) {
        die("Order not found.");
    }

    $cName = htmlspecialchars((string)($order['customer_first_name'] ?? ''), ENT_QUOTES, 'UTF-8');
    $ordNo = htmlspecialchars((string)($order['order_number'] ?? ''), ENT_QUOTES, 'UTF-8');
    $totalFormatted = number_format((float)($order['total_amount'] ?? 0), 2);
    $payMethod = htmlspecialchars((string)($order['payment_method'] ?? ''), ENT_QUOTES, 'UTF-8');

    // -------------------------------------------------------------
    // 1. UPDATE CLIENT & SHIPPING DETAILS
    // -------------------------------------------------------------
    if ($action === 'update_customer_details') {
        $first_name = trim(htmlspecialchars((string)($_POST['customer_first_name'] ?? ''), ENT_QUOTES, 'UTF-8'));
        $last_name  = trim(htmlspecialchars((string)($_POST['customer_last_name'] ?? ''), ENT_QUOTES, 'UTF-8'));
        $email      = trim(filter_var($_POST['customer_email'] ?? '', FILTER_SANITIZE_EMAIL));
        $phone      = trim(htmlspecialchars((string)($_POST['customer_phone'] ?? ''), ENT_QUOTES, 'UTF-8'));
        $address    = trim(htmlspecialchars((string)($_POST['billing_address'] ?? ''), ENT_QUOTES, 'UTF-8'));
        $city       = trim(htmlspecialchars((string)($_POST['billing_city'] ?? ''), ENT_QUOTES, 'UTF-8'));
        $district   = trim(htmlspecialchars((string)($_POST['billing_district'] ?? ''), ENT_QUOTES, 'UTF-8'));
        $province   = trim(htmlspecialchars((string)($_POST['billing_province'] ?? ''), ENT_QUOTES, 'UTF-8'));
        $zip_code   = trim(htmlspecialchars((string)($_POST['billing_zip_code'] ?? ''), ENT_QUOTES, 'UTF-8'));
        $notes      = trim(htmlspecialchars((string)($_POST['order_notes'] ?? ''), ENT_QUOTES, 'UTF-8'));

        if (empty($first_name) || empty($email) || empty($phone) || empty($address) || empty($city)) {
            $_SESSION['swal_msg'] = "Please fill in all required client and address fields.";
            $_SESSION['swal_type'] = "error";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['swal_msg'] = "Please enter a valid email address.";
            $_SESSION['swal_type'] = "error";
        } else {
            $upd = $pdo->prepare("
                UPDATE orders SET 
                    customer_first_name = ?, 
                    customer_last_name = ?, 
                    customer_email = ?, 
                    customer_phone = ?, 
                    billing_address = ?, 
                    billing_city = ?, 
                    billing_town = ?, 
                    billing_district = ?, 
                    billing_province = ?, 
                    billing_zip_code = ?, 
                    order_notes = ?
                WHERE id = ?
            ");
            if ($upd->execute([$first_name, $last_name, $email, $phone, $address, $city, $city, $district, $province, $zip_code, $notes, $order_id])) {
                $_SESSION['swal_msg'] = "Client & shipping details updated successfully!";
                $_SESSION['swal_type'] = "success";
            } else {
                $_SESSION['swal_msg'] = "Could not update client details.";
                $_SESSION['swal_type'] = "error";
            }
        }
    }

    // -------------------------------------------------------------
    // 2. UPDATE PAYMENT METHOD, STATUS & TRANSACTION REF
    // -------------------------------------------------------------
    elseif ($action === 'update_payment_details') {
        $new_method = trim(htmlspecialchars((string)($_POST['payment_method'] ?? $order['payment_method']), ENT_QUOTES, 'UTF-8'));
        $new_status = trim(strtolower((string)($_POST['payment_status'] ?? 'pending')));
        $new_txn    = trim(htmlspecialchars((string)($_POST['transaction_id'] ?? ''), ENT_QUOTES, 'UTF-8'));

        $allowed_pstatus = ['pending', 'paid', 'failed', 'refunded'];
        if (!in_array($new_status, $allowed_pstatus)) {
            $new_status = 'pending';
        }

        $upd = $pdo->prepare("UPDATE orders SET payment_method = ?, payment_status = ?, transaction_id = ? WHERE id = ?");
        if ($upd->execute([$new_method, $new_status, $new_txn !== '' ? $new_txn : null, $order_id])) {
            $_SESSION['swal_msg'] = "Payment & settlement details updated!";
            $_SESSION['swal_type'] = "success";
        } else {
            $_SESSION['swal_msg'] = "Failed to update payment details.";
            $_SESSION['swal_type'] = "error";
        }
    }

    // -------------------------------------------------------------
    // 3. UPDATE FINANCIALS (SHIPPING COST & ORDER DISCOUNT)
    // -------------------------------------------------------------
    elseif ($action === 'update_financials') {
        $new_shipping = isset($_POST['shipping_cost']) && is_numeric($_POST['shipping_cost']) ? max(0, (float)$_POST['shipping_cost']) : 0.00;
        $new_discount = isset($_POST['discount_amount']) && is_numeric($_POST['discount_amount']) ? max(0, (float)$_POST['discount_amount']) : 0.00;

        $pdo->prepare("UPDATE orders SET shipping_cost = ?, discount_amount = ? WHERE id = ?")
            ->execute([round($new_shipping, 2), round($new_discount, 2), $order_id]);

        recalculateOrderTotals($pdo, $order_id);

        $_SESSION['swal_msg'] = "Courier fee & discount updated! Order total recalculated.";
        $_SESSION['swal_type'] = "success";
    }

    // -------------------------------------------------------------
    // 4. UPDATE ORDER STATUS & NOTIFY CUSTOMER
    // -------------------------------------------------------------
    elseif ($action === 'update_status') {
        $new_status = trim($_POST['order_status'] ?? '');
        $allowed = ['pending', 'processing', 'ready', 'packed', 'shipped', 'completed', 'cancelled', 'refunded'];

        if (in_array($new_status, $allowed)) {
            $stmt = $pdo->prepare("UPDATE orders SET order_status = ? WHERE id = ?");
            if ($stmt->execute([$new_status, $order_id])) {

                $subject = "";
                $htmlMsg = "";

                switch ($new_status) {
                    case 'pending':
                        $subject = "Order #{$ordNo} Received - Verification Pending";
                        $htmlMsg = "
                            <p>Hello <strong>{$cName}</strong>,</p>
                            <p>Thank you for your order. Your order <strong>#{$ordNo}</strong> is currently pending confirmation from our inventory team.</p>
                            <div style='background:#fef3c7; border:1px solid #fde68a; padding:15px; border-radius:12px; margin:16px 0; color:#92400e;'>
                                <strong>Status: PENDING</strong><br>
                                Total Payable: <strong>Rs. {$totalFormatted}</strong><br>
                                Payment Method: {$payMethod}
                            </div>
                            <p>We will notify you once items are verified and ready for packing.</p>
                        ";
                        break;

                    case 'processing':
                        $subject = "We are preparing your order - Order #{$ordNo}";
                        $htmlMsg = "
                            <p>Hello <strong>{$cName}</strong>,</p>
                            <p>Your order <strong>#{$ordNo}</strong> is now being <strong>processed</strong> at our atelier.</p>
                            <div style='background:#e0f2fe; border:1px solid #bae6fd; padding:15px; border-radius:12px; margin:16px 0; color:#0369a1;'>
                                <strong>Status: PROCESSING</strong><br>
                                Our team is currently gathering and inspecting your ordered garments.
                            </div>
                            <p>Total Due: <strong>Rs. {$totalFormatted}</strong> ({$payMethod})</p>
                        ";
                        break;

                    case 'ready':
                    case 'packed':
                        $subject = "Your Order is Packed - Order #{$ordNo}";
                        $htmlMsg = "
                            <p>Hello <strong>{$cName}</strong>,</p>
                            <p>Your order <strong>#{$ordNo}</strong> has been securely packed and is ready for courier collection.</p>
                            <div style='background:#e0e7ff; border:1px solid #c7d2fe; padding:15px; border-radius:12px; margin:16px 0; color:#3730a3;'>
                                <strong>Status: PACKED &amp; READY TO DISPATCH</strong><br>
                                Handover to our courier partner will happen on the next pickup schedule.
                            </div>
                        ";
                        break;

                    case 'shipped':
                        $subject = "Your Order is Shipped! - Order #{$ordNo}";
                        $trackingInfo = "";
                        if (!empty($order['tracking_number'])) {
                            $trackingInfo = "
                                <p style='margin:6px 0 0;'>Courier: <strong>" . htmlspecialchars((string)($order['tracking_provider'] ?: 'Standard Courier'), ENT_QUOTES, 'UTF-8') . "</strong></p>
                                <p style='margin:4px 0 0;'>Tracking ID: <span style='font-family:monospace; font-weight:bold; color:{$theme_color};'>" . htmlspecialchars((string)$order['tracking_number'], ENT_QUOTES, 'UTF-8') . "</span></p>
                            ";
                        }
                        $htmlMsg = "
                            <p>Hello <strong>{$cName}</strong>,</p>
                            <p>Your parcel for order <strong>#{$ordNo}</strong> has been dispatched for delivery.</p>
                            <div style='background:#f3e8ff; border:1px solid #e9d5ff; padding:15px; border-radius:12px; margin:16px 0; color:#6b21a8;'>
                                <strong>Status: SHIPPED / ON THE WAY</strong>
                                {$trackingInfo}
                            </div>
                            <p>Total Payable: <strong>Rs. {$totalFormatted}</strong> ({$payMethod})</p>
                        ";
                        break;

                    case 'completed':
                        $subject = "Delivered! Thank you for your order - Order #{$ordNo}";
                        $htmlMsg = "
                            <p>Hello <strong>{$cName}</strong>,</p>
                            <p>Your order <strong>#{$ordNo}</strong> has been marked as <strong>Delivered &amp; Completed</strong>.</p>
                            <div style='background:#d1fae5; border:1px solid #a7f3d0; padding:15px; border-radius:12px; margin:16px 0; color:#065f46;'>
                                <strong>Status: COMPLETED</strong><br>
                                Thank you for shopping with " . htmlspecialchars($biz_name, ENT_QUOTES, 'UTF-8') . "!
                            </div>
                            <p>We hope you enjoy your garments. You are welcome to browse our new arrivals anytime.</p>
                        ";
                        break;

                    case 'cancelled':
                        $subject = "Order #{$ordNo} has been Cancelled";
                        $htmlMsg = "
                            <p>Hello <strong>{$cName}</strong>,</p>
                            <p>Your order <strong>#{$ordNo}</strong> has been <strong>cancelled</strong>.</p>
                            <div style='background:#ffe4e6; border:1px solid #fecdd3; padding:15px; border-radius:12px; margin:16px 0; color:#9f1239;'>
                                <strong>Status: CANCELLED</strong>
                            </div>
                            <p>If you have any questions or require clarification, please message us on WhatsApp: " . htmlspecialchars($business_wa, ENT_QUOTES, 'UTF-8') . ".</p>
                        ";
                        break;

                    case 'refunded':
                        $subject = "Refund Processed - Order #{$ordNo}";
                        $htmlMsg = "
                            <p>Hello <strong>{$cName}</strong>,</p>
                            <p>Your order <strong>#{$ordNo}</strong> has been marked as <strong>Refunded</strong>.</p>
                            <div style='background:#ffe4e6; border:1px solid #fecdd3; padding:15px; border-radius:12px; margin:16px 0; color:#9f1239;'>
                                <strong>Status: REFUNDED</strong><br>
                                Amount: Rs. {$totalFormatted}
                            </div>
                            <p>Our accounts team has issued the refund to your payment method.</p>
                        ";
                        break;
                }

                $mailSent = false;
                if (!empty($subject) && !empty($htmlMsg) && !empty($order['customer_email'])) {
                    $mailSent = sendZohoMail($order['customer_email'], $subject, $htmlMsg, $order['customer_first_name'], false, $pdo);
                }

                if ($mailSent) {
                    $_SESSION['swal_msg'] = "Order status updated to " . ucfirst($new_status) . " & customer notified via email!";
                } else {
                    $_SESSION['swal_msg'] = "Order status updated to " . ucfirst($new_status) . "!";
                }
                $_SESSION['swal_type'] = "success";
            }
        }
    }

    // -------------------------------------------------------------
    // 5. UPDATE COURIER / TRACKING & NOTIFY DISPATCH
    // -------------------------------------------------------------
    elseif ($action === 'update_tracking_notes') {
        $provider = trim(htmlspecialchars($_POST['tracking_provider'] ?? '', ENT_QUOTES, 'UTF-8'));
        $number   = trim(htmlspecialchars($_POST['tracking_number'] ?? '', ENT_QUOTES, 'UTF-8'));
        $link     = trim(htmlspecialchars($_POST['tracking_link'] ?? '', ENT_QUOTES, 'UTF-8'));
        $notes    = trim(htmlspecialchars($_POST['admin_notes'] ?? '', ENT_QUOTES, 'UTF-8'));

        $stmt = $pdo->prepare("UPDATE orders SET tracking_provider = ?, tracking_number = ?, tracking_link = ?, admin_notes = ? WHERE id = ?");
        if ($stmt->execute([$provider, $number, $link, $notes, $order_id])) {
            
            $mailSent = false;
            if (!empty($number) && !empty($order['customer_email'])) {
                $subject = "Tracking Information for Order #" . $order['order_number'];
                $trackBtn = !empty($link) ? "<p style='margin-top:16px;'><a href='" . htmlspecialchars($link, ENT_QUOTES, 'UTF-8') . "' style='background-color:{$theme_color}; color:#ffffff; padding:11px 22px; border-radius:10px; text-decoration:none; font-weight:bold; font-size:12px; display:inline-block;'>Track Your Package &rarr;</a></p>" : "";

                $htmlMsg = "
                    <p>Hello <strong>" . htmlspecialchars((string)$order['customer_first_name'], ENT_QUOTES, 'UTF-8') . "</strong>,</p>
                    <p>Courier dispatch details for your order <strong>#" . htmlspecialchars((string)$order['order_number'], ENT_QUOTES, 'UTF-8') . "</strong> have been updated:</p>
                    <div style='background:#f1f5f9; padding:16px; border-radius:14px; margin:16px 0; border:1px solid #e2e8f0;'>
                        <p style='margin:0 0 6px;'><strong>Courier Partner:</strong> " . htmlspecialchars($provider ?: 'Standard Courier', ENT_QUOTES, 'UTF-8') . "</p>
                        <p style='margin:0;'><strong>Tracking Number:</strong> <span style='font-family:monospace; font-weight:bold; color:{$theme_color};'>" . htmlspecialchars($number, ENT_QUOTES, 'UTF-8') . "</span></p>
                    </div>
                    " . $trackBtn . "
                ";

                $mailSent = sendZohoMail($order['customer_email'], $subject, $htmlMsg, $order['customer_first_name'], false, $pdo);
            }

            if ($mailSent) {
                $_SESSION['swal_msg'] = "Dispatch info saved & tracking email sent to customer!";
            } else {
                $_SESSION['swal_msg'] = "Tracking & notes saved successfully!";
            }
            $_SESSION['swal_type'] = "success";
        }
    }

    // -------------------------------------------------------------
    // 6. REMOVE ITEM FROM ORDER
    // -------------------------------------------------------------
    elseif ($action === 'remove_item') {
        $item_id = (int)$_POST['item_id'];
        $pdo->prepare("DELETE FROM order_items WHERE id = ? AND order_id = ?")->execute([$item_id, $order_id]);
        recalculateOrderTotals($pdo, $order_id);

        $_SESSION['swal_msg'] = "Item removed from order.";
        $_SESSION['swal_type'] = "success";
    }

    // -------------------------------------------------------------
    // 7. UPDATE ITEM UNIT PRICE & QUANTITY
    // -------------------------------------------------------------
    elseif ($action === 'update_item' || $action === 'update_item_qty') {
        $item_id = (int)$_POST['item_id'];
        $new_qty = max(1, (int)($_POST['quantity'] ?? 1));

        $stmt = $pdo->prepare("SELECT price FROM order_items WHERE id = ? AND order_id = ?");
        $stmt->execute([$item_id, $order_id]);
        $item = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($item) {
            $new_price = isset($_POST['price']) && is_numeric($_POST['price']) ? max(0, (float)$_POST['price']) : (float)$item['price'];
            $new_total = round($new_price * $new_qty, 2);

            $pdo->prepare("UPDATE order_items SET price = ?, quantity = ?, total = ? WHERE id = ? AND order_id = ?")
                ->execute([$new_price, $new_qty, $new_total, $item_id, $order_id]);
            recalculateOrderTotals($pdo, $order_id);

            $_SESSION['swal_msg'] = "Item price & quantity updated.";
            $_SESSION['swal_type'] = "success";
        }
    }

    // -------------------------------------------------------------
    // 8. ADD ITEM (SIMPLE OR VARIATION) TO ORDER & NOTIFY CUSTOMER
    // -------------------------------------------------------------
    elseif ($action === 'add_item') {
        $qty = max(1, (int)($_POST['quantity'] ?? 1));
        $product_id = 0;
        $variation_id = 0;

        if (!empty($_POST['product_selector']) && str_contains($_POST['product_selector'], '_')) {
            $parts = explode('_', $_POST['product_selector']);
            $product_id   = (int)($parts[0] ?? 0);
            $variation_id = (int)($parts[1] ?? 0);
        } elseif (!empty($_POST['product_id'])) {
            $product_id = (int)$_POST['product_id'];
        }

        if ($product_id > 0) {
            $stmt = $pdo->prepare("SELECT name, regular_price, sale_price FROM products WHERE id = ?");
            $stmt->execute([$product_id]);
            $p = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($p) {
                $price = (!empty($p['sale_price']) && (float)$p['sale_price'] > 0) ? (float)$p['sale_price'] : (float)$p['regular_price'];
                $variation_name = null;

                if ($variation_id > 0) {
                    $v_stmt = $pdo->prepare("SELECT variation_name, regular_price, sale_price FROM product_variations WHERE id = ? AND product_id = ?");
                    $v_stmt->execute([$variation_id, $product_id]);
                    $v = $v_stmt->fetch(PDO::FETCH_ASSOC);
                    if ($v) {
                        $price = (!empty($v['sale_price']) && (float)$v['sale_price'] > 0) ? (float)$v['sale_price'] : (float)$v['regular_price'];
                        $variation_name = $v['variation_name'];
                    }
                }

                $total = round($price * $qty, 2);

                $ins = $pdo->prepare("INSERT INTO order_items (order_id, product_id, variation_id, product_name, variation_name, quantity, price, total) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $ins->execute([$order_id, $product_id, $variation_id > 0 ? $variation_id : null, $p['name'], $variation_name, $qty, $price, $total]);

                recalculateOrderTotals($pdo, $order_id);

                // Fetch new total
                $tot_stmt = $pdo->prepare("SELECT total_amount FROM orders WHERE id = ?");
                $tot_stmt->execute([$order_id]);
                $updated_total = $tot_stmt->fetchColumn();

                // Dispatch Item Added Notification Email
                if (!empty($order['customer_email'])) {
                    $displayItemTitle = htmlspecialchars((string)$p['name'], ENT_QUOTES, 'UTF-8') . ($variation_name ? ' (' . htmlspecialchars($variation_name, ENT_QUOTES, 'UTF-8') . ')' : '');
                    $subject = "Item Added to Order #" . $order['order_number'];
                    $htmlMsg = "
                        <p>Hello <strong>" . htmlspecialchars((string)$order['customer_first_name'], ENT_QUOTES, 'UTF-8') . "</strong>,</p>
                        <p>An additional item has been added to your order <strong>#" . htmlspecialchars((string)$order['order_number'], ENT_QUOTES, 'UTF-8') . "</strong>:</p>
                        <div style='background:#f8fafc; border:1px solid #e2e8f0; padding:15px; border-radius:14px; margin:16px 0;'>
                            <p style='margin:0 0 4px;'><strong>Item Name:</strong> {$displayItemTitle}</p>
                            <p style='margin:0 0 4px;'><strong>Quantity Added:</strong> " . $qty . "</p>
                            <p style='margin:0;'><strong>Item Price:</strong> Rs. " . number_format($price, 2) . "</p>
                        </div>
                        <p>Updated Total Due: <strong style='font-size:16px; color:{$theme_color};'>Rs. " . number_format((float)$updated_total, 2) . "</strong></p>
                    ";
                    sendZohoMail($order['customer_email'], $subject, $htmlMsg, $order['customer_first_name'], false, $pdo);
                }

                $_SESSION['swal_msg'] = "Item added to order and customer notified!";
                $_SESSION['swal_type'] = "success";
            }
        }
    }

    // -------------------------------------------------------------
    // 9. RESEND FULL ORDER CONFIRMATION EMAIL
    // -------------------------------------------------------------
    elseif ($action === 'resend_confirmation_email') {
        if (!empty($order['customer_email'])) {
            $items_stmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
            $items_stmt->execute([$order_id]);
            $current_items = $items_stmt->fetchAll(PDO::FETCH_ASSOC);

            $itemsTable = '<table style="width:100%; border-collapse:collapse; margin:16px 0; font-size:13px;">';
            $itemsTable .= '<thead><tr style="background:#f1f5f9; border-bottom:1px solid #e2e8f0; text-align:left;"><th style="padding:10px;">Item</th><th style="padding:10px; text-align:center;">Qty</th><th style="padding:10px; text-align:right;">Total</th></tr></thead><tbody>';
            
            foreach ($current_items as $it) {
                $var = !empty($it['variation_name']) ? '<br><span style="font-size:11px; color:#64748b;">Option: ' . htmlspecialchars((string)$it['variation_name'], ENT_QUOTES, 'UTF-8') . '</span>' : '';
                $itemsTable .= '<tr style="border-bottom:1px solid #f1f5f9;">';
                $itemsTable .= '<td style="padding:10px;"><strong>' . htmlspecialchars((string)$it['product_name'], ENT_QUOTES, 'UTF-8') . '</strong>' . $var . '</td>';
                $itemsTable .= '<td style="padding:10px; text-align:center;">' . (int)$it['quantity'] . '</td>';
                $itemsTable .= '<td style="padding:10px; text-align:right;">Rs. ' . number_format((float)$it['total'], 2) . '</td>';
                $itemsTable .= '</tr>';
            }
            $itemsTable .= '</tbody></table>';

            $deliveryLabel = ((float)$order['shipping_cost'] == 0) ? 'Free Delivery' : 'Rs. ' . number_format((float)$order['shipping_cost'], 2);

            $discAmt = (float)($order['discount_amount'] ?? 0);
            $discountEmailRow = $discAmt > 0 
                ? "<div style='display:flex; justify-content:space-between; margin-bottom:5px; color:#15803d;'><span>Order Discount:</span> <strong>-Rs. " . number_format($discAmt, 2) . "</strong></div>" 
                : "";

            // Bank Transfer instructions if applicable
            $extraNotice = "";
            if (strtolower((string)$order['payment_method']) === 'bank_transfer') {
                $b_stmt = $pdo->query("SELECT * FROM bank_accounts WHERE is_active = 1 ORDER BY id ASC");
                $banks = $b_stmt ? $b_stmt->fetchAll(PDO::FETCH_ASSOC) : [];
                $bankRows = '';
                foreach ($banks as $ab) {
                    $bankRows .= "<div style='margin-bottom:8px; padding-bottom:6px; border-bottom:1px dashed #cbd5e1;'><p style='margin:2px 0;'><strong>Bank:</strong> " . htmlspecialchars((string)$ab['bank_name'], ENT_QUOTES, 'UTF-8') . " (" . htmlspecialchars((string)$ab['branch_name'], ENT_QUOTES, 'UTF-8') . ")</p><p style='margin:2px 0;'><strong>Account Number:</strong> <span style='font-family:monospace; font-weight:bold; color:{$theme_color};'>" . htmlspecialchars((string)$ab['account_number'], ENT_QUOTES, 'UTF-8') . "</span></p><p style='margin:2px 0;'><strong>Account Name:</strong> " . htmlspecialchars((string)$ab['account_name'], ENT_QUOTES, 'UTF-8') . "</p></div>";
                }
                $extraNotice = "
                    <div style='background:#f0fdf4; border:1px solid #bbf7d0; border-radius:14px; padding:18px; margin:20px 0;'>
                        <h3 style='margin:0 0 10px; font-size:15px; color:#166534;'>🏦 Bank Deposit / Transfer Details</h3>
                        {$bankRows}
                        <div style='background:#fef3c7; border:1px solid #fde68a; padding:10px 14px; border-radius:8px; margin-top:12px; font-size:12px; color:#92400e;'>
                            📌 Please WhatsApp deposit slip with Order ID to <strong>" . htmlspecialchars($business_wa, ENT_QUOTES, 'UTF-8') . "</strong>.
                        </div>
                    </div>
                ";
            }

            $subject = "Order Confirmation #" . $order['order_number'];
            $htmlMsg = "
                <p>Hello <strong>" . htmlspecialchars((string)$order['customer_first_name'], ENT_QUOTES, 'UTF-8') . "</strong>,</p>
                <p>Here is the confirmation and full breakdown for your order <strong>#" . htmlspecialchars((string)$order['order_number'], ENT_QUOTES, 'UTF-8') . "</strong>:</p>
                {$itemsTable}
                <div style='background:#f8fafc; border:1px solid #e2e8f0; border-radius:12px; padding:15px; margin-bottom:15px;'>
                    <div style='display:flex; justify-content:space-between; margin-bottom:5px;'><span>Subtotal:</span> <strong>Rs. " . number_format((float)$order['subtotal'], 2) . "</strong></div>
                    {$discountEmailRow}
                    <div style='display:flex; justify-content:space-between; margin-bottom:5px;'><span>Delivery Fee:</span> <strong>{$deliveryLabel}</strong></div>
                    <div style='display:flex; justify-content:space-between; font-size:15px; border-top:1px solid #e2e8f0; padding-top:6px; color:{$theme_color};'><span><strong>Total Due:</strong></span> <strong>Rs. " . number_format((float)$order['total_amount'], 2) . "</strong></div>
                </div>
                {$extraNotice}
            ";

            if (sendZohoMail($order['customer_email'], $subject, $htmlMsg, $order['customer_first_name'], false, $pdo)) {
                $_SESSION['swal_msg'] = "Order confirmation email resent successfully to " . $order['customer_email'] . "!";
                $_SESSION['swal_type'] = "success";
            } else {
                $_SESSION['swal_msg'] = "Could not send email. Please check SMTP credentials.";
                $_SESSION['swal_type'] = "error";
            }
        }
    }

    header("Location: view_order.php?id=" . $order_id);
    exit;
}

header("Location: orders.php");
exit;