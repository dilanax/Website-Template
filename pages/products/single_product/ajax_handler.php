<?php
// Ensure session is active
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if ($is_ajax && isset($_POST['action'])) {
    while (ob_get_level()) { ob_end_clean(); }
    header('Content-Type: application/json; charset=utf-8');

    // ==========================================
    // 1. ADD TO BASKET / CART
    // ==========================================
    if ($_POST['action'] === 'add' || $_POST['action'] === 'add_to_cart') {
        if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }

        $product_id   = (int)($_POST['product_id'] ?? 0);
        $variation_id = !empty($_POST['variation_id']) ? (int)$_POST['variation_id'] : 0;
        $quantity     = !empty($_POST['quantity']) ? max(1, (int)$_POST['quantity']) : 1;

        if ($product_id <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid product selected.']);
            exit;
        }

        // Fetch Base Product Info
        $p_stmt = $pdo->prepare("SELECT id, name, type, manage_stock, stock_quantity, stock_status, regular_price, sale_price, sale_price_dates_from, sale_price_dates_to, main_image, sku FROM products WHERE id = ? LIMIT 1");
        $p_stmt->execute([$product_id]);
        $product_data = $p_stmt->fetch(PDO::FETCH_ASSOC);

        if (!$product_data) {
            echo json_encode(['status' => 'error', 'message' => 'Product piece not found.']);
            exit;
        }

        $is_variable = (($product_data['type'] ?? 'simple') === 'variable');
        if ($is_variable && $variation_id <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'Please select your preferred size and specification before adding to bag.']);
            exit;
        }

        $cart_key = $product_id . '_' . $variation_id;

        // Deduplication (prevents accidental double submits within 1.2s)
        $now = microtime(true);
        $token = $cart_key . '_' . $quantity;
        if (isset($_SESSION['last_add_token']) && $_SESSION['last_add_token'] === $token && isset($_SESSION['last_add_time']) && ($now - (float)$_SESSION['last_add_time'] < 1.2)) {
            $cart_count = 0;
            $cart_total = 0.00;
            foreach ($_SESSION['cart'] as $ci) {
                $cart_count += (int)($ci['quantity'] ?? 1);
                $cart_total += ((int)($ci['quantity'] ?? 1) * (float)($ci['price'] ?? 0.00));
            }
            echo json_encode([
                'status'               => 'success',
                'message'              => 'Piece added to your shopping bag!',
                'cart_count'           => $cart_count,
                'cart_total'           => $cart_total,
                'formatted_cart_total' => number_format($cart_total, 2)
            ]);
            exit;
        }

        $_SESSION['last_add_time']  = $now;
        $_SESSION['last_add_token'] = $token;

        $unit_price   = 0.00;
        $var_name     = '';
        $item_sku     = (string)($product_data['sku'] ?? '');
        $item_image   = (string)($product_data['main_image'] ?? '');
        $stock_limit  = null;

        if ($is_variable && $variation_id > 0) {
            $v_stmt = $pdo->prepare("SELECT id, variation_name, sku, image, regular_price, sale_price, stock_quantity FROM product_variations WHERE id = ? AND product_id = ? LIMIT 1");
            $v_stmt->execute([$variation_id, $product_id]);
            $v_data = $v_stmt->fetch(PDO::FETCH_ASSOC);

            if (!$v_data) {
                echo json_encode(['status' => 'error', 'message' => 'The selected variation is no longer available.']);
                exit;
            }

            $reg = (float)($v_data['regular_price'] ?? 0);
            $sale = ($v_data['sale_price'] !== null && $v_data['sale_price'] !== '' && (float)$v_data['sale_price'] > 0) ? (float)$v_data['sale_price'] : 0;
            $unit_price = ($sale > 0 && $sale < $reg) ? $sale : $reg;

            $var_name = (string)$v_data['variation_name'];
            if (!empty($v_data['sku']))   $item_sku = (string)$v_data['sku'];
            if (!empty($v_data['image'])) $item_image = (string)$v_data['image'];

            if ($v_data['stock_quantity'] !== null && $v_data['stock_quantity'] !== '') {
                $stock_limit = (int)$v_data['stock_quantity'];
            }
        } else {
            $today = date('Y-m-d');
            $is_sale = false;
            if (!empty($product_data['sale_price']) && (float)$product_data['sale_price'] > 0) {
                $s_from = $product_data['sale_price_dates_from'] ?? null;
                $s_to   = $product_data['sale_price_dates_to'] ?? null;
                if ((empty($s_from) || $s_from <= $today) && (empty($s_to) || $s_to >= $today)) {
                    $is_sale = true;
                }
            }
            $unit_price = $is_sale ? (float)$product_data['sale_price'] : (float)$product_data['regular_price'];

            if (!empty($product_data['manage_stock']) && (int)$product_data['manage_stock'] === 1) {
                $stock_limit = (int)($product_data['stock_quantity'] ?? 0);
            } elseif (($product_data['stock_status'] ?? 'instock') === 'outofstock') {
                $stock_limit = 0;
            }
        }

        // Stock availability verification
        $existing_in_cart = isset($_SESSION['cart'][$cart_key]) ? (int)($_SESSION['cart'][$cart_key]['quantity'] ?? 0) : 0;
        $requested_total = $existing_in_cart + $quantity;

        if ($stock_limit !== null) {
            if ($stock_limit <= 0) {
                echo json_encode(['status' => 'error', 'message' => 'Selected piece/size is currently sold out.']);
                exit;
            }
            if ($requested_total > $stock_limit) {
                echo json_encode([
                    'status'  => 'error',
                    'message' => ($existing_in_cart > 0) 
                        ? "You already have {$existing_in_cart} in bag. Only {$stock_limit} available in total."
                        : "Only {$stock_limit} piece(s) available in stock."
                ]);
                exit;
            }
        }

        // Session Cart storage
        if (isset($_SESSION['cart'][$cart_key])) {
            $_SESSION['cart'][$cart_key]['quantity'] = $requested_total;
            $_SESSION['cart'][$cart_key]['price']    = $unit_price;
            if (!empty($var_name))   $_SESSION['cart'][$cart_key]['variation_name'] = $var_name;
            if (!empty($item_sku))   $_SESSION['cart'][$cart_key]['sku'] = $item_sku;
            if (!empty($item_image)) $_SESSION['cart'][$cart_key]['image'] = $item_image;
        } else {
            $_SESSION['cart'][$cart_key] = [
                'product_id'     => $product_id,
                'title'          => (string)($product_data['name'] ?? ''),
                'variation_id'   => $variation_id,
                'variation_name' => $var_name,
                'sku'            => $item_sku,
                'image'          => $item_image,
                'quantity'       => $quantity,
                'price'          => $unit_price
            ];
        }

        $cart_count = 0;
        $cart_total = 0.00;
        foreach ($_SESSION['cart'] as $ci) {
            $cart_count += (int)($ci['quantity'] ?? 1);
            $cart_total += ((int)($ci['quantity'] ?? 1) * (float)($ci['price'] ?? 0.00));
        }

        echo json_encode([
            'status'               => 'success',
            'message'              => 'Piece added to your shopping bag!',
            'cart_count'           => $cart_count,
            'cart_total'           => $cart_total,
            'formatted_cart_total' => number_format($cart_total, 2)
        ]);
        exit;
    }

    // ==========================================
    // 2. DIRECT BUY NOW (FAST CHECKOUT)
    // ==========================================
    if ($_POST['action'] === 'buy_now') {
        $product_id   = (int)($_POST['product_id'] ?? 0);
        $variation_id = !empty($_POST['variation_id']) ? (int)$_POST['variation_id'] : 0;
        $quantity     = !empty($_POST['quantity']) ? max(1, (int)$_POST['quantity']) : 1;

        if ($product_id <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid product selected.']);
            exit;
        }

        $p_stmt = $pdo->prepare("SELECT id, name, type, manage_stock, stock_quantity, stock_status, regular_price, sale_price, sale_price_dates_from, sale_price_dates_to, main_image, sku FROM products WHERE id = ? LIMIT 1");
        $p_stmt->execute([$product_id]);
        $product_data = $p_stmt->fetch(PDO::FETCH_ASSOC);

        if (!$product_data) {
            echo json_encode(['status' => 'error', 'message' => 'Product piece not found.']);
            exit;
        }

        $is_variable = (($product_data['type'] ?? 'simple') === 'variable');
        if ($is_variable && $variation_id <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'Please select your preferred size and specification before fast checkout.']);
            exit;
        }

        $unit_price  = 0.00;
        $var_name    = '';
        $item_sku    = (string)($product_data['sku'] ?? '');
        $item_image  = (string)($product_data['main_image'] ?? '');
        $stock_limit = null;

        if ($is_variable && $variation_id > 0) {
            $v_stmt = $pdo->prepare("SELECT id, variation_name, sku, image, regular_price, sale_price, stock_quantity FROM product_variations WHERE id = ? AND product_id = ? LIMIT 1");
            $v_stmt->execute([$variation_id, $product_id]);
            $v_data = $v_stmt->fetch(PDO::FETCH_ASSOC);

            if (!$v_data) {
                echo json_encode(['status' => 'error', 'message' => 'Selected option is no longer available.']);
                exit;
            }

            $reg = (float)($v_data['regular_price'] ?? 0);
            $sale = ($v_data['sale_price'] !== null && $v_data['sale_price'] !== '' && (float)$v_data['sale_price'] > 0) ? (float)$v_data['sale_price'] : 0;
            $unit_price = ($sale > 0 && $sale < $reg) ? $sale : $reg;

            $var_name = (string)$v_data['variation_name'];
            if (!empty($v_data['sku']))   $item_sku = (string)$v_data['sku'];
            if (!empty($v_data['image'])) $item_image = (string)$v_data['image'];

            if ($v_data['stock_quantity'] !== null && $v_data['stock_quantity'] !== '') {
                $stock_limit = (int)$v_data['stock_quantity'];
            }
        } else {
            $today = date('Y-m-d');
            $is_sale = false;
            if (!empty($product_data['sale_price']) && (float)$product_data['sale_price'] > 0) {
                $s_from = $product_data['sale_price_dates_from'] ?? null;
                $s_to   = $product_data['sale_price_dates_to'] ?? null;
                if ((empty($s_from) || $s_from <= $today) && (empty($s_to) || $s_to >= $today)) {
                    $is_sale = true;
                }
            }
            $unit_price = $is_sale ? (float)$product_data['sale_price'] : (float)$product_data['regular_price'];

            if (!empty($product_data['manage_stock']) && (int)$product_data['manage_stock'] === 1) {
                $stock_limit = (int)($product_data['stock_quantity'] ?? 0);
            } elseif (($product_data['stock_status'] ?? 'instock') === 'outofstock') {
                $stock_limit = 0;
            }
        }

        if ($stock_limit !== null) {
            if ($stock_limit <= 0) {
                echo json_encode(['status' => 'error', 'message' => 'Selected piece is currently sold out.']);
                exit;
            }
            if ($quantity > $stock_limit) {
                echo json_encode(['status' => 'error', 'message' => "Only {$stock_limit} piece(s) available in stock."]);
                exit;
            }
        }

        $_SESSION['cart'] = [];
        $cart_key = $product_id . '_' . $variation_id;
        $_SESSION['cart'][$cart_key] = [
            'product_id'     => $product_id,
            'title'          => (string)($product_data['name'] ?? ''),
            'variation_id'   => $variation_id,
            'variation_name' => $var_name,
            'sku'            => $item_sku,
            'image'          => $item_image,
            'quantity'       => $quantity,
            'price'          => $unit_price
        ];

        echo json_encode(['status' => 'success', 'redirect' => '/checkout']);
        exit;
    }

    // ==========================================
    // 3. PRE-ORDER / RESTOCK NOTIFICATION
    // ==========================================
    if ($_POST['action'] === 'preorder_request' || $_POST['action'] === 'preorder_notify') {
        $pre_product_id = (int)($_POST['product_id'] ?? 0);
        $pre_var_id     = !empty($_POST['variation_id']) ? (int)$_POST['variation_id'] : 0;
        $pre_var_name   = trim(htmlspecialchars((string)($_POST['variation_name'] ?? ''), ENT_QUOTES, 'UTF-8'));
        $pre_name       = trim(htmlspecialchars((string)($_POST['name'] ?? ''), ENT_QUOTES, 'UTF-8'));
        $pre_email      = trim(filter_var($_POST['email'] ?? '', FILTER_SANITIZE_EMAIL));
        $pre_phone      = trim(htmlspecialchars((string)($_POST['phone'] ?? ''), ENT_QUOTES, 'UTF-8'));

        if ($pre_product_id <= 0 || empty($pre_name) || empty($pre_email)) {
            echo json_encode(['status' => 'error', 'message' => 'Please provide both your Name and a valid Email address.']);
            exit;
        }

        if (!filter_var($pre_email, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid email address provided.']);
            exit;
        }

        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS product_preorders (
                id INT AUTO_INCREMENT PRIMARY KEY,
                product_id INT NOT NULL,
                variation_id INT NULL DEFAULT 0,
                variation_name VARCHAR(255) NULL,
                customer_name VARCHAR(150) NOT NULL,
                customer_email VARCHAR(150) NOT NULL,
                customer_phone VARCHAR(50) NULL,
                status ENUM('pending', 'notified') DEFAULT 'pending',
                notified_at DATETIME NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX (product_id),
                INDEX (variation_id),
                INDEX (status)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            try {
                $cols = $pdo->query("SHOW COLUMNS FROM product_preorders LIKE 'variation_id'")->fetch();
                if (!$cols) {
                    $pdo->exec("ALTER TABLE product_preorders ADD COLUMN variation_id INT NULL DEFAULT 0 AFTER product_id, ADD COLUMN variation_name VARCHAR(255) NULL AFTER variation_id");
                }
            } catch (Throwable $e) {}

            $chk = $pdo->prepare("SELECT id FROM product_preorders WHERE product_id = ? AND (variation_id = ? OR (variation_id IS NULL AND ? = 0)) AND customer_email = ? AND status = 'pending' LIMIT 1");
            $chk->execute([$pre_product_id, $pre_var_id, $pre_var_id, $pre_email]);

            if ($chk->fetch()) {
                echo json_encode(['status' => 'success', 'message' => 'You are already registered! We will send an email as soon as fresh stock arrives.']);
                exit;
            }

            $ins = $pdo->prepare("INSERT INTO product_preorders (product_id, variation_id, variation_name, customer_name, customer_email, customer_phone, status, created_at) VALUES (?, ?, ?, ?, ?, ?, 'pending', NOW())");
            $ins->execute([$pre_product_id, $pre_var_id, $pre_var_name ?: null, $pre_name, $pre_email, $pre_phone]);

            echo json_encode(['status' => 'success', 'message' => 'Restock alert registered! You will receive an instant email when this piece is ready.']);
            exit;
        } catch (Throwable $e) {
            echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
            exit;
        }
    }

    // ==========================================
    // 4. SUBMIT PRODUCT REVIEW
    // ==========================================
    if ($_POST['action'] === 'submit_review' || $_POST['action'] === 'add_review') {
        if (!isset($_SESSION['user_id'])) {
            echo json_encode(['status' => 'error', 'message' => 'Please sign in to write an atelier review.']);
            exit;
        }

        $rev_uid     = (int)$_SESSION['user_id'];
        $rev_pid     = (int)($_POST['product_id'] ?? 0);
        $rev_rating  = max(1, min(5, (int)($_POST['rating'] ?? 5)));
        $rev_comment = trim(htmlspecialchars((string)($_POST['comment'] ?? ''), ENT_QUOTES, 'UTF-8'));

        if ($rev_pid <= 0 || empty($rev_comment)) {
            echo json_encode(['status' => 'error', 'message' => 'Please provide a review comment with your rating.']);
            exit;
        }

        try {
            $chk_rev = $pdo->prepare("SELECT id FROM product_reviews WHERE product_id = ? AND user_id = ? LIMIT 1");
            $chk_rev->execute([$rev_pid, $rev_uid]);
            if ($chk_rev->fetch()) {
                echo json_encode(['status' => 'error', 'message' => 'You have already submitted a review for this piece.']);
                exit;
            }

            $ins_rev = $pdo->prepare("INSERT INTO product_reviews (product_id, user_id, rating, comment, created_at) VALUES (?, ?, ?, ?, NOW())");
            $ins_rev->execute([$rev_pid, $rev_uid, $rev_rating, $rev_comment]);

            echo json_encode(['status' => 'success', 'message' => 'Thank you! Your client review has been recorded.']);
            exit;
        } catch (Throwable $e) {
            echo json_encode(['status' => 'error', 'message' => 'Could not save review: ' . $e->getMessage()]);
            exit;
        }
    }
}