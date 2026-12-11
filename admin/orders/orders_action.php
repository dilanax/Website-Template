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

// ==========================================
// HANDLE POST ACTIONS
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {

    // ACTION 1: UPDATE ORDER STATUS FROM TABLE OR DROPDOWN
    if ($_POST['action'] === 'update_status') {
        $order_id = (int)($_POST['order_id'] ?? 0);
        $new_status = trim($_POST['order_status'] ?? '');

        $allowed_statuses = ['pending', 'processing', 'ready', 'packed', 'shipped', 'completed', 'cancelled', 'refunded'];

        if (in_array($new_status, $allowed_statuses) && $order_id > 0) {
            try {
                $o_stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ?");
                $o_stmt->execute([$order_id]);
                $order = $o_stmt->fetch(PDO::FETCH_ASSOC);

                if ($order) {
                    $stmt = $pdo->prepare("UPDATE orders SET order_status = ? WHERE id = ?");
                    $stmt->execute([$new_status, $order_id]);

                    $cName = htmlspecialchars($order['customer_first_name'] ?? '', ENT_QUOTES, 'UTF-8');
                    $ordNo = htmlspecialchars($order['order_number'] ?? '', ENT_QUOTES, 'UTF-8');
                    $totalFormatted = number_format((float)($order['total_amount'] ?? 0), 2);
                    $payMethod = htmlspecialchars($order['payment_method'] ?? '', ENT_QUOTES, 'UTF-8');

                    $subject = "";
                    $htmlMsg = "";

                    switch ($new_status) {
                        case 'pending':
                            $subject = "Order #{$ordNo} Received - Pending Verification";
                            $htmlMsg = "
                                <p>Hello <strong>{$cName}</strong>,</p>
                                <p>Thank you for your order. Your order <strong>#{$ordNo}</strong> is currently pending confirmation from our inventory team.</p>
                                <div style='background:#fef3c7; border:1px solid #fde68a; padding:15px; border-radius:12px; margin:16px 0; color:#92400e;'>
                                    <strong>Status: PENDING</strong><br>
                                    Total Amount: <strong>Rs. {$totalFormatted}</strong><br>
                                    Payment Method: {$payMethod}
                                </div>
                                <p>We will notify you as soon as your items are verified and sent for packing.</p>
                            ";
                            break;

                        case 'processing':
                            $subject = "We are preparing your order - Order #{$ordNo}";
                            $htmlMsg = "
                                <p>Hello <strong>{$cName}</strong>,</p>
                                <p>Good news! Your order <strong>#{$ordNo}</strong> is now being <strong>processed</strong>.</p>
                                <div style='background:#e0f2fe; border:1px solid #bae6fd; padding:15px; border-radius:12px; margin:16px 0; color:#0369a1;'>
                                    <strong>Status: PROCESSING</strong><br>
                                    Our warehouse team is preparing your ordered items for dispatch.
                                </div>
                                <p>Total Payable: <strong>Rs. {$totalFormatted}</strong> ({$payMethod})</p>
                            ";
                            break;

                        case 'ready':
                        case 'packed':
                            $subject = "Your Order is Packed & Ready - Order #{$ordNo}";
                            $htmlMsg = "
                                <p>Hello <strong>{$cName}</strong>,</p>
                                <p>Your order <strong>#{$ordNo}</strong> has been securely inspected, packed, and is ready for courier pickup.</p>
                                <div style='background:#e0e7ff; border:1px solid #c7d2fe; padding:15px; border-radius:12px; margin:16px 0; color:#3730a3;'>
                                    <strong>Status: PACKED & READY TO DISPATCH</strong><br>
                                    Handover to our islandwide delivery courier partner is scheduled shortly.
                                </div>
                            ";
                            break;

                        case 'shipped':
                            $subject = "Your Order is on the Way! - Order #{$ordNo} Shipped";
                            $trackingInfo = "";
                            if (!empty($order['tracking_number'])) {
                                $trackingInfo = "
                                    <p style='margin:6px 0 0;'>Courier Partner: <strong>" . htmlspecialchars($order['tracking_provider'] ?: 'Standard Courier', ENT_QUOTES, 'UTF-8') . "</strong></p>
                                    <p style='margin:4px 0 0;'>Waybill/Tracking No: <span style='font-family:monospace; font-weight:bold; color:#0369a1;'>" . htmlspecialchars($order['tracking_number'], ENT_QUOTES, 'UTF-8') . "</span></p>
                                ";
                            }
                            $htmlMsg = "
                                <p>Hello <strong>{$cName}</strong>,</p>
                                <p>Your parcel for order <strong>#{$ordNo}</strong> has been handed over to the courier service and is on its way to your delivery address.</p>
                                <div style='background:#f3e8ff; border:1px solid #e9d5ff; padding:15px; border-radius:12px; margin:16px 0; color:#6b21a8;'>
                                    <strong>Status: SHIPPED</strong>
                                    {$trackingInfo}
                                </div>
                                <p>Please have <strong>Rs. {$totalFormatted}</strong> ready for payment upon parcel handover ({$payMethod}).</p>
                            ";
                            break;

                        case 'completed':
                            $subject = "Delivered! Thank you for your order - Order #{$ordNo}";
                            $htmlMsg = "
                                <p>Hello <strong>{$cName}</strong>,</p>
                                <p>Your order <strong>#{$ordNo}</strong> has been marked as <strong>Completed / Delivered</strong>.</p>
                                <div style='background:#d1fae5; border:1px solid #a7f3d0; padding:15px; border-radius:12px; margin:16px 0; color:#065f46;'>
                                    <strong>Status: COMPLETED / DELIVERED</strong><br>
                                    We hope you enjoy your purchase!
                                </div>
                                <p>Feel free to visit our store again to explore new arrivals or share your feedback.</p>
                            ";
                            break;

                        case 'cancelled':
                            $subject = "Order #{$ordNo} has been Cancelled";
                            $htmlMsg = "
                                <p>Hello <strong>{$cName}</strong>,</p>
                                <p>This is to inform you that your order <strong>#{$ordNo}</strong> has been <strong>cancelled</strong>.</p>
                                <div style='background:#ffe4e6; border:1px solid #fecdd3; padding:15px; border-radius:12px; margin:16px 0; color:#9f1239;'>
                                    <strong>Status: CANCELLED</strong>
                                </div>
                                <p>If this was unexpected or if you require any assistance, please contact our support team immediately.</p>
                            ";
                            break;

                        case 'refunded':
                            $subject = "Refund Notification - Order #{$ordNo}";
                            $htmlMsg = "
                                <p>Hello <strong>{$cName}</strong>,</p>
                                <p>Your order <strong>#{$ordNo}</strong> has been marked as <strong>Refunded</strong>.</p>
                                <div style='background:#ffe4e6; border:1px solid #fecdd3; padding:15px; border-radius:12px; margin:16px 0; color:#9f1239;'>
                                    <strong>Status: REFUNDED</strong><br>
                                    Total Amount: Rs. {$totalFormatted}
                                </div>
                                <p>Our billing department has processed the refund for your order.</p>
                            ";
                            break;
                    }

                    // Dispatch notification to customer via central Zoho mailer
                    $emailSent = false;
                    if (!empty($subject) && !empty($htmlMsg) && !empty($order['customer_email'])) {
                        $emailSent = sendZohoMail($order['customer_email'], $subject, $htmlMsg, $order['customer_first_name'], false, $pdo);
                    }

                    if ($emailSent) {
                        $_SESSION['swal_msg'] = "Order #{$order['order_number']} status updated to " . ucfirst($new_status) . " & customer notified via email!";
                        $_SESSION['swal_type'] = "success";
                    } else {
                        $_SESSION['swal_msg'] = "Order #{$order['order_number']} status updated to " . ucfirst($new_status) . "!";
                        $_SESSION['swal_type'] = "success";
                    }

                } else {
                    $_SESSION['swal_msg'] = "Order not found.";
                    $_SESSION['swal_type'] = "error";
                }
            } catch (Throwable $e) {
                $_SESSION['swal_msg'] = "Failed to update order status: " . $e->getMessage();
                $_SESSION['swal_type'] = "error";
            }
        } else {
            $_SESSION['swal_msg'] = "Invalid status or order ID.";
            $_SESSION['swal_type'] = "error";
        }
    }

    // ACTION 2: DELETE ORDER (PERMANENT DELETE)
    if ($_POST['action'] === 'delete_order') {
        $order_id = (int)($_POST['order_id'] ?? 0);

        if ($order_id > 0) {
            try {
                $pdo->beginTransaction();

                $f_stmt = $pdo->prepare("SELECT order_number FROM orders WHERE id = ?");
                $f_stmt->execute([$order_id]);
                $ord_number = $f_stmt->fetchColumn();

                if ($ord_number) {
                    // 1. Delete associated ordered items first
                    $del_items = $pdo->prepare("DELETE FROM order_items WHERE order_id = ?");
                    $del_items->execute([$order_id]);

                    // 2. Delete the order record
                    $del_order = $pdo->prepare("DELETE FROM orders WHERE id = ?");
                    $del_order->execute([$order_id]);

                    $pdo->commit();

                    $_SESSION['swal_msg'] = "Order #{$ord_number} has been permanently deleted!";
                    $_SESSION['swal_type'] = "success";
                } else {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    $_SESSION['swal_msg'] = "Order not found.";
                    $_SESSION['swal_type'] = "error";
                }
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $_SESSION['swal_msg'] = "Error deleting order: " . $e->getMessage();
                $_SESSION['swal_type'] = "error";
            }
        } else {
            $_SESSION['swal_msg'] = "Invalid order ID specified.";
            $_SESSION['swal_type'] = "error";
        }
    }

    // Preserve active filters in redirect
    $redirect_url = "orders.php";
    $get_params = $_GET;
    unset($get_params['action'], $get_params['order_id'], $get_params['order_status']);
    $query_string = http_build_query($get_params);
    if (!empty($query_string)) {
        $redirect_url .= '?' . $query_string;
    }

    header("Location: " . $redirect_url);
    exit;
}

header("Location: orders.php");
exit;