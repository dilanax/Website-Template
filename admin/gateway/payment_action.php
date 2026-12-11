<?php
// ERROR REPORTING ON
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if (session_status() === PHP_SESSION_NONE) { 
    session_start(); 
}

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'] ?? '', ['admin', 'shop_admin'])) { 
    die("Access Denied"); 
}

require_once '../../config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    // 1. SWITCH TOGGLE
    if ($action === 'toggle_status') {
        $id = (int)($_POST['id'] ?? 0);
        $current_status = (int)($_POST['current_status'] ?? 0);
        $new_status = $current_status === 1 ? 0 : 1;

        try {
            $stmt = $pdo->prepare("UPDATE payment_gateways SET is_active = ? WHERE id = ?");
            $stmt->execute([$new_status, $id]);
            $_SESSION['swal_msg'] = "Gateway status changed!";
            $_SESSION['swal_type'] = "success";
        } catch (Exception $e) {
            $_SESSION['swal_msg'] = "Error changing status: " . $e->getMessage();
            $_SESSION['swal_type'] = "error";
        }
        header("Location: payment_controller.php");
        exit;
    }

    // 2. SAVE PAYHERE SETTINGS & HANDLING FEE
    if ($action === 'save_payhere') {
        $display_name = trim(htmlspecialchars($_POST['display_name'] ?? 'Pay Online (Card / PayHere)', ENT_QUOTES, 'UTF-8'));
        $environment = in_array($_POST['environment'] ?? '', ['sandbox', 'live']) ? $_POST['environment'] : 'sandbox';
        $merchant_id = trim($_POST['merchant_id'] ?? '');
        $merchant_secret = trim($_POST['merchant_secret'] ?? '');
        $is_active = isset($_POST['is_active']) ? 1 : 0;

        $enable_handling_fee     = isset($_POST['enable_handling_fee']) ? 1 : 0;
        $handling_fee_percentage = !empty($_POST['handling_fee_percentage']) ? (float)$_POST['handling_fee_percentage'] : 0.00;
        $handling_fee_fixed      = !empty($_POST['handling_fee_fixed']) ? (float)$_POST['handling_fee_fixed'] : 0.00;

        try {
            $logo_path = null;

            if (!empty($_FILES['gateway_logo']['name']) && $_FILES['gateway_logo']['error'] === UPLOAD_ERR_OK) {
                $allowed = ['png', 'jpg', 'jpeg', 'webp', 'svg'];
                $ext = strtolower(pathinfo($_FILES['gateway_logo']['name'], PATHINFO_EXTENSION));

                if (in_array($ext, $allowed)) {
                    $uploadDir = __DIR__ . '/../../uploads/gateways/';
                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0755, true);
                    }

                    $fileName = 'payhere_logo_' . uniqid() . '.' . $ext;
                    $target = $uploadDir . $fileName;

                    if (move_uploaded_file($_FILES['gateway_logo']['tmp_name'], $target)) {
                        $logo_path = 'uploads/gateways/' . $fileName;

                        $old_stmt = $pdo->prepare("SELECT gateway_logo FROM payment_gateways WHERE gateway_id = 'payhere' LIMIT 1");
                        $old_stmt->execute();
                        $old_logo = $old_stmt->fetchColumn();

                        if (!empty($old_logo)) {
                            $old_file = __DIR__ . '/../../' . ltrim($old_logo, '/');
                            if (file_exists($old_file) && is_file($old_file)) {
                                @unlink($old_file);
                            }
                        }
                    }
                }
            }

            if ($logo_path !== null) {
                $sql = "UPDATE payment_gateways SET 
                        display_name = ?, 
                        gateway_logo = ?,
                        environment = ?, 
                        merchant_id = ?, 
                        merchant_secret = ?, 
                        is_active = ?,
                        enable_handling_fee = ?,
                        handling_fee_percentage = ?,
                        handling_fee_fixed = ?,
                        updated_at = NOW() 
                        WHERE gateway_id = 'payhere'";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$display_name, $logo_path, $environment, $merchant_id, $merchant_secret, $is_active, $enable_handling_fee, $handling_fee_percentage, $handling_fee_fixed]);
            } else {
                $sql = "UPDATE payment_gateways SET 
                        display_name = ?, 
                        environment = ?, 
                        merchant_id = ?, 
                        merchant_secret = ?, 
                        is_active = ?,
                        enable_handling_fee = ?,
                        handling_fee_percentage = ?,
                        handling_fee_fixed = ?,
                        updated_at = NOW() 
                        WHERE gateway_id = 'payhere'";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$display_name, $environment, $merchant_id, $merchant_secret, $is_active, $enable_handling_fee, $handling_fee_percentage, $handling_fee_fixed]);
            }

            $_SESSION['swal_msg'] = "PayHere settings & handling fee updated successfully!";
            $_SESSION['swal_type'] = "success";
        } catch (Exception $e) {
            $_SESSION['swal_msg'] = "Database error: " . $e->getMessage();
            $_SESSION['swal_type'] = "error";
        }

        header("Location: payhere_config.php");
        exit;
    }

    // 3. SAVE KOKO BNPL KEYS & HANDLING FEE
    if ($action === 'save_koko') {
        $display_name = trim(htmlspecialchars($_POST['display_name'] ?? 'Koko: Buy Now, Pay in 3 (0% Interest)', ENT_QUOTES, 'UTF-8'));
        $environment = in_array($_POST['environment'] ?? '', ['sandbox', 'live']) ? $_POST['environment'] : 'sandbox';
        $merchant_id = trim($_POST['merchant_id'] ?? '');
        $api_key = trim($_POST['api_key'] ?? $_POST['merchant_secret'] ?? '');
        $private_key = trim($_POST['private_key'] ?? '');
        $public_key = trim($_POST['public_key'] ?? '');
        $is_active = isset($_POST['is_active']) ? 1 : 0;

        $enable_handling_fee     = isset($_POST['enable_handling_fee']) ? 1 : 0;
        $handling_fee_percentage = !empty($_POST['handling_fee_percentage']) ? (float)$_POST['handling_fee_percentage'] : 0.00;
        $handling_fee_fixed      = !empty($_POST['handling_fee_fixed']) ? (float)$_POST['handling_fee_fixed'] : 0.00;

        try {
            $sql = "UPDATE payment_gateways SET 
                    display_name = ?, 
                    environment = ?, 
                    merchant_id = ?, 
                    merchant_secret = ?, 
                    private_key = ?, 
                    public_key = ?, 
                    is_active = ?,
                    enable_handling_fee = ?,
                    handling_fee_percentage = ?,
                    handling_fee_fixed = ?,
                    updated_at = NOW() 
                    WHERE gateway_id = 'koko'";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$display_name, $environment, $merchant_id, $api_key, $private_key, $public_key, $is_active, $enable_handling_fee, $handling_fee_percentage, $handling_fee_fixed]);

            $_SESSION['swal_msg'] = "Koko credentials updated successfully!";
            $_SESSION['swal_type'] = "success";
        } catch (Exception $e) {
            $_SESSION['swal_msg'] = "Database error: " . $e->getMessage();
            $_SESSION['swal_type'] = "error";
        }

        header("Location: koko_config.php");
        exit;
    }

    // 4. SAVE PAYZY SETTINGS & HANDLING FEE
    if ($action === 'save_payzy') {
        $display_name = trim(htmlspecialchars($_POST['display_name'] ?? 'Payzy: Pay in Installments / Cards', ENT_QUOTES, 'UTF-8'));
        $environment = in_array($_POST['environment'] ?? '', ['sandbox', 'live']) ? $_POST['environment'] : 'sandbox';
        $merchant_id = trim($_POST['merchant_id'] ?? '2');
        $merchant_secret = trim($_POST['merchant_secret'] ?? '');
        $is_active = isset($_POST['is_active']) ? 1 : 0;

        $enable_handling_fee     = isset($_POST['enable_handling_fee']) ? 1 : 0;
        $handling_fee_percentage = !empty($_POST['handling_fee_percentage']) ? (float)$_POST['handling_fee_percentage'] : 0.00;
        $handling_fee_fixed      = !empty($_POST['handling_fee_fixed']) ? (float)$_POST['handling_fee_fixed'] : 0.00;

        try {
            $logo_path = null;

            if (!empty($_FILES['gateway_logo']['name']) && $_FILES['gateway_logo']['error'] === UPLOAD_ERR_OK) {
                $allowed = ['png', 'jpg', 'jpeg', 'webp', 'svg'];
                $ext = strtolower(pathinfo($_FILES['gateway_logo']['name'], PATHINFO_EXTENSION));

                if (in_array($ext, $allowed)) {
                    $uploadDir = __DIR__ . '/../../uploads/gateways/';
                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0755, true);
                    }

                    $fileName = 'payzy_logo_' . uniqid() . '.' . $ext;
                    $target = $uploadDir . $fileName;

                    if (move_uploaded_file($_FILES['gateway_logo']['tmp_name'], $target)) {
                        $logo_path = 'uploads/gateways/' . $fileName;

                        $old_stmt = $pdo->prepare("SELECT gateway_logo FROM payment_gateways WHERE gateway_id = 'payzy' LIMIT 1");
                        $old_stmt->execute();
                        $old_logo = $old_stmt->fetchColumn();

                        if (!empty($old_logo)) {
                            $old_file = __DIR__ . '/../../' . ltrim($old_logo, '/');
                            if (file_exists($old_file) && is_file($old_file)) {
                                @unlink($old_file);
                            }
                        }
                    }
                }
            }

            if ($logo_path !== null) {
                $sql = "UPDATE payment_gateways SET 
                        display_name = ?, 
                        gateway_logo = ?,
                        environment = ?, 
                        merchant_id = ?, 
                        merchant_secret = ?, 
                        is_active = ?,
                        enable_handling_fee = ?,
                        handling_fee_percentage = ?,
                        handling_fee_fixed = ?,
                        updated_at = NOW() 
                        WHERE gateway_id = 'payzy'";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$display_name, $logo_path, $environment, $merchant_id, $merchant_secret, $is_active, $enable_handling_fee, $handling_fee_percentage, $handling_fee_fixed]);
            } else {
                $sql = "UPDATE payment_gateways SET 
                        display_name = ?, 
                        environment = ?, 
                        merchant_id = ?, 
                        merchant_secret = ?, 
                        is_active = ?,
                        enable_handling_fee = ?,
                        handling_fee_percentage = ?,
                        handling_fee_fixed = ?,
                        updated_at = NOW() 
                        WHERE gateway_id = 'payzy'";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$display_name, $environment, $merchant_id, $merchant_secret, $is_active, $enable_handling_fee, $handling_fee_percentage, $handling_fee_fixed]);
            }

            $_SESSION['swal_msg'] = "Payzy settings & credentials updated successfully!";
            $_SESSION['swal_type'] = "success";
        } catch (Exception $e) {
            $_SESSION['swal_msg'] = "Database error: " . $e->getMessage();
            $_SESSION['swal_type'] = "error";
        }

        header("Location: payzy_config.php");
        exit;
    }

    // 5. SAVE COD SETTINGS, DISCOUNT & OPTIONAL HANDLING FEE
    if ($action === 'save_cod') {
        $display_name            = trim(htmlspecialchars($_POST['display_name'] ?? 'Cash On Delivery (COD)', ENT_QUOTES, 'UTF-8'));
        $is_active               = isset($_POST['is_active']) ? 1 : 0;
        $enable_discount         = isset($_POST['enable_discount']) ? 1 : 0;
        $discount_type           = in_array($_POST['discount_type'] ?? '', ['percentage', 'fixed']) ? $_POST['discount_type'] : 'percentage';
        $discount_value          = isset($_POST['discount_value']) && is_numeric($_POST['discount_value']) ? max(0, (float)$_POST['discount_value']) : 0.00;
        $enable_handling_fee     = isset($_POST['enable_handling_fee']) ? 1 : 0;
        $handling_fee_percentage = !empty($_POST['handling_fee_percentage']) ? (float)$_POST['handling_fee_percentage'] : 0.00;
        $handling_fee_fixed      = !empty($_POST['handling_fee_fixed']) ? (float)$_POST['handling_fee_fixed'] : 0.00;

        if ($discount_type === 'percentage' && $discount_value > 100) {
            $discount_value = 100.00;
        }

        try {
            $sql = "UPDATE payment_gateways SET 
                    display_name = ?,
                    is_active = ?,
                    enable_discount = ?,
                    discount_type = ?,
                    discount_value = ?,
                    enable_handling_fee = ?,
                    handling_fee_percentage = ?,
                    handling_fee_fixed = ?,
                    updated_at = NOW()
                    WHERE gateway_id = 'cod'";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                $display_name, 
                $is_active, 
                $enable_discount, 
                $discount_type, 
                $discount_value, 
                $enable_handling_fee, 
                $handling_fee_percentage, 
                $handling_fee_fixed
            ]);

            $_SESSION['swal_msg'] = "COD settings & discount updated successfully!";
            $_SESSION['swal_type'] = "success";
        } catch (Exception $e) {
            $_SESSION['swal_msg'] = "Database error: " . $e->getMessage();
            $_SESSION['swal_type'] = "error";
        }

        header("Location: cod_config.php");
        exit;
    }

    // 6. SAVE BANK TRANSFER DISCOUNT SETTINGS
    if ($action === 'save_bank_discount') {
        $display_name    = trim(htmlspecialchars($_POST['display_name'] ?? 'Direct Bank Transfer / Deposit', ENT_QUOTES, 'UTF-8'));
        $enable_discount = isset($_POST['enable_discount']) ? 1 : 0;
        $discount_type   = in_array($_POST['discount_type'] ?? '', ['percentage', 'fixed']) ? $_POST['discount_type'] : 'percentage';
        $discount_value  = isset($_POST['discount_value']) && is_numeric($_POST['discount_value']) ? max(0, (float)$_POST['discount_value']) : 0.00;

        if ($discount_type === 'percentage' && $discount_value > 100) {
            $discount_value = 100.00;
        }

        try {
            $sql = "UPDATE payment_gateways SET 
                    display_name = ?,
                    enable_discount = ?,
                    discount_type = ?,
                    discount_value = ?,
                    updated_at = NOW()
                    WHERE gateway_id = 'bank_transfer'";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$display_name, $enable_discount, $discount_type, $discount_value]);

            $_SESSION['swal_msg'] = "Bank transfer discount settings saved successfully!";
            $_SESSION['swal_type'] = "success";
        } catch (Exception $e) {
            $_SESSION['swal_msg'] = "Database error: " . $e->getMessage();
            $_SESSION['swal_type'] = "error";
        }

        header("Location: bank_config.php");
        exit;
    }

    // 7. SAVE BANK ACCOUNTS
    if ($action === 'save_bank_account') {
        $acc_id       = (int)($_POST['account_id'] ?? 0);
        $bank_name    = trim(htmlspecialchars($_POST['bank_name'] ?? '', ENT_QUOTES, 'UTF-8'));
        $account_name = trim(htmlspecialchars($_POST['account_name'] ?? '', ENT_QUOTES, 'UTF-8'));
        $account_num  = trim(htmlspecialchars($_POST['account_number'] ?? '', ENT_QUOTES, 'UTF-8'));
        $branch_name  = trim(htmlspecialchars($_POST['branch_name'] ?? '', ENT_QUOTES, 'UTF-8'));
        $instructions = trim(htmlspecialchars($_POST['instructions'] ?? '', ENT_QUOTES, 'UTF-8'));

        if (empty($bank_name) || empty($account_name) || empty($account_num) || empty($branch_name)) {
            $_SESSION['swal_msg'] = "Please fill in all required fields.";
            $_SESSION['swal_type'] = "error";
            header("Location: bank_config.php");
            exit;
        }

        try {
            if ($acc_id > 0) {
                $u_stmt = $pdo->prepare("UPDATE bank_accounts SET bank_name=?, account_name=?, account_number=?, branch_name=?, instructions=? WHERE id=?");
                $u_stmt->execute([$bank_name, $account_name, $account_num, $branch_name, $instructions, $acc_id]);
                $_SESSION['swal_msg'] = "Bank account updated successfully!";
            } else {
                $i_stmt = $pdo->prepare("INSERT INTO bank_accounts (bank_name, account_name, account_number, branch_name, instructions, is_active) VALUES (?, ?, ?, ?, ?, 1)");
                $i_stmt->execute([$bank_name, $account_name, $account_num, $branch_name, $instructions]);
                $_SESSION['swal_msg'] = "New bank account added successfully!";
            }
            $_SESSION['swal_type'] = "success";
        } catch (Exception $e) {
            $_SESSION['swal_msg'] = "Database error: " . $e->getMessage();
            $_SESSION['swal_type'] = "error";
        }

        header("Location: bank_config.php");
        exit;
    }

    // 8. DELETE BANK ACCOUNT
    if ($action === 'delete_bank_account') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            try {
                $del = $pdo->prepare("DELETE FROM bank_accounts WHERE id = ?");
                $del->execute([$id]);
                $_SESSION['swal_msg'] = "Bank account deleted successfully!";
                $_SESSION['swal_type'] = "success";
            } catch (Exception $e) {
                $_SESSION['swal_msg'] = "Database error: " . $e->getMessage();
                $_SESSION['swal_type'] = "error";
            }
        }
        header("Location: bank_config.php");
        exit;
    }
}

header("Location: payment_controller.php");
exit;