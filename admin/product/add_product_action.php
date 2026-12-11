<?php
// Error Reporting & Memory Limit for Ultra-High Resolution Photos
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
ini_set('memory_limit', '512M');
error_reporting(E_ALL);

if (session_status() === PHP_SESSION_NONE) { session_start(); }

// Security Check
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'], ['admin', 'shop_admin'])) {
    if ((isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') || isset($_POST['ajax_action'])) {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'Access Denied']);
        exit;
    }
    die("Access Denied");
}

require_once '../../config/db.php';

// =========================================================================
// 📸 COMPREHENSIVE IMAGE COMPRESSION TO WEBP (ALL FORMATS & RESOLUTIONS)
// =========================================================================
function compressAndSaveWebP($source, $destination, $quality = 85, $maxWidth = 1600, $maxHeight = 1600) {
    if (!file_exists($source) || !is_readable($source)) return false;

    $info = @getimagesize($source);
    if (!$info) return false;

    $mime = $info['mime'];
    $srcWidth = $info[0];
    $srcHeight = $info[1];

    $image = null;
    switch ($mime) {
        case 'image/jpeg':
        case 'image/jpg':
            $image = @imagecreatefromjpeg($source);
            break;
        case 'image/png':
            $image = @imagecreatefrompng($source);
            break;
        case 'image/webp':
            $image = @imagecreatefromwebp($source);
            break;
        case 'image/gif':
            $image = @imagecreatefromgif($source);
            break;
        case 'image/bmp':
        case 'image/x-ms-bmp':
            if (function_exists('imagecreatefrombmp')) {
                $image = @imagecreatefrombmp($source);
            }
            break;
        case 'image/avif':
            if (function_exists('imagecreatefromavif')) {
                $image = @imagecreatefromavif($source);
            }
            break;
        default:
            return false;
    }

    if (!$image) return false;

    // Auto-rotate phone camera photos based on EXIF Orientation
    if (($mime === 'image/jpeg' || $mime === 'image/jpg') && function_exists('exif_read_data')) {
        $exif = @exif_read_data($source);
        if (!empty($exif['Orientation'])) {
            switch ($exif['Orientation']) {
                case 3:
                    $image = imagerotate($image, 180, 0);
                    break;
                case 6:
                    $image = imagerotate($image, -90, 0);
                    $tmp = $srcWidth; $srcWidth = $srcHeight; $srcHeight = $tmp;
                    break;
                case 8:
                    $image = imagerotate($image, 90, 0);
                    $tmp = $srcWidth; $srcWidth = $srcHeight; $srcHeight = $tmp;
                    break;
            }
        }
    }

    // Downscale large resolution
    $targetWidth = $srcWidth;
    $targetHeight = $srcHeight;
    if ($srcWidth > $maxWidth || $srcHeight > $maxHeight) {
        if ($srcWidth > $srcHeight) {
            $targetHeight = (int)round(($srcHeight * $maxWidth) / $srcWidth);
            $targetWidth = $maxWidth;
        } else {
            $targetWidth = (int)round(($srcWidth * $maxHeight) / $srcHeight);
            $targetHeight = $maxHeight;
        }
    }

    $targetImg = imagecreatetruecolor($targetWidth, $targetHeight);

    // Preserve Alpha Transparency for PNG & WebP
    imagealphablending($targetImg, false);
    imagesavealpha($targetImg, true);

    imagecopyresampled($targetImg, $image, 0, 0, 0, 0, $targetWidth, $targetHeight, $srcWidth, $srcHeight);

    $result = imagewebp($targetImg, $destination, $quality);

    imagedestroy($image);
    imagedestroy($targetImg);

    return $result;
}

// =========================================================================
// 🚀 DEDICATED AJAX ENDPOINTS (ASYNC IMAGE UPLOAD & REMOVE)
// =========================================================================

// 1. AJAX Variation Image Upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_action']) && $_POST['ajax_action'] === 'upload_variation_image') {
    header('Content-Type: application/json');

    if (!isset($_FILES['variation_image']) || $_FILES['variation_image']['error'] !== UPLOAD_ERR_OK) {
        echo json_encode(['status' => 'error', 'message' => 'Upload failed or no file provided.']);
        exit;
    }

    $target_dir = "../../uploads/products/";
    if (!file_exists($target_dir)) { mkdir($target_dir, 0777, true); }

    $new_filename = uniqid('var_', true) . '_' . time() . '.webp';
    $target_file = $target_dir . $new_filename;

    if (compressAndSaveWebP($_FILES['variation_image']['tmp_name'], $target_file, 85, 1600, 1600)) {
        if (!empty($_POST['old_image'])) {
            $old_path = "../../" . ltrim($_POST['old_image'], '/');
            if (file_exists($old_path) && strpos(realpath($old_path), realpath($target_dir)) === 0) {
                @unlink($old_path);
            }
        }

        echo json_encode([
            'status' => 'success',
            'image_path' => "uploads/products/" . $new_filename,
            'image_url' => "/uploads/products/" . $new_filename
        ]);
        exit;
    } else {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $_FILES['variation_image']['tmp_name']);
        finfo_close($finfo);

        if ($mime === 'image/webp' && move_uploaded_file($_FILES['variation_image']['tmp_name'], $target_file)) {
            echo json_encode([
                'status' => 'success',
                'image_path' => "uploads/products/" . $new_filename,
                'image_url' => "/uploads/products/" . $new_filename
            ]);
            exit;
        }

        echo json_encode(['status' => 'error', 'message' => 'Could not convert image to WebP.']);
        exit;
    }
}

// 2. AJAX Variation Image Remove
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_action']) && $_POST['ajax_action'] === 'remove_variation_image') {
    header('Content-Type: application/json');
    $img_path = $_POST['image_path'] ?? '';
    $target_dir = "../../uploads/products/";

    if (!empty($img_path)) {
        $file = "../../" . ltrim($img_path, '/');
        if (file_exists($file) && strpos(realpath($file), realpath($target_dir)) === 0) {
            @unlink($file);
        }
    }
    echo json_encode(['status' => 'success', 'message' => 'Image removed from server.']);
    exit;
}

// 3. Existing Main / Gallery Async Image Upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'ajax_upload_image') {
    header('Content-Type: application/json');

    if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
        echo json_encode(['status' => 'error', 'message' => 'Upload failed or no file sent.']);
        exit;
    }

    $target_dir = "../../uploads/products/";
    if (!file_exists($target_dir)) { mkdir($target_dir, 0777, true); }

    $file_prefix = !empty($_POST['type']) && $_POST['type'] === 'gallery' ? 'gal_' : 'prod_';
    $new_filename = uniqid($file_prefix, true) . '.webp';
    $target_file = $target_dir . $new_filename;

    if (compressAndSaveWebP($_FILES["file"]["tmp_name"], $target_file, 85, 1600, 1600)) {
        echo json_encode([
            'status' => 'success',
            'file_path' => "uploads/products/" . $new_filename,
            'filename' => $new_filename,
            'original_name' => htmlspecialchars($_FILES['file']['name'], ENT_QUOTES, 'UTF-8')
        ]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Could not compress image to WebP. Format must be image compatible.']);
    }
    exit;
}

// =========================================================================
// 💾 FORM SUBMISSION (FINAL INSERT)
// =========================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['publish']) || isset($_POST['save_draft']))) {
    
    // --- 1. Basic Info ---
    $name = trim(htmlspecialchars($_POST['name'] ?? '', ENT_QUOTES, 'UTF-8'));
    $slug = trim(htmlspecialchars($_POST['slug'] ?? '', ENT_QUOTES, 'UTF-8'));
    $description = trim($_POST['description'] ?? ''); 
    $short_description = trim(htmlspecialchars($_POST['short_description'] ?? '', ENT_QUOTES, 'UTF-8'));
    $type = htmlspecialchars($_POST['product_type'] ?? 'simple', ENT_QUOTES, 'UTF-8');
    $brand_id = !empty($_POST['brand_id']) ? (int)$_POST['brand_id'] : null;
    $status = isset($_POST['publish']) ? 'published' : 'draft';
    $tags = trim(htmlspecialchars($_POST['tags'] ?? '', ENT_QUOTES, 'UTF-8'));
    $video_url = filter_var(trim($_POST['video_url'] ?? ''), FILTER_SANITIZE_URL);
    $tax_status = htmlspecialchars($_POST['tax_status'] ?? 'none', ENT_QUOTES, 'UTF-8');
    $publish_date = !empty($_POST['publish_date']) ? $_POST['publish_date'] : date('Y-m-d H:i:s');

    // Default Variables
    $regular_price = null;
    $sale_price = null;
    $sale_price_dates_from = null;
    $sale_price_dates_to = null;
    $sku = trim(htmlspecialchars($_POST['sku'] ?? '', ENT_QUOTES, 'UTF-8'));
    $manage_stock = 0;
    $stock_quantity = null;
    $stock_status = 'instock';
    $min_purchase_qty = 1;
    $max_purchase_qty = null;
    $weight = null;
    $length = null;
    $width = null;
    $height = null;
    $shipping_class_id = null;
    $is_downloadable = 0;
    $download_limit = null;
    $affiliate_url = null;
    $button_text = null;

    // --- 2. Dynamic Field Assignment by Product Type ---
    if ($type === 'variable') {
        $manage_stock = 0;
        $stock_quantity = null;
        $stock_status = 'instock';
        $regular_price = null;
        $sale_price = null;

        $weight = !empty($_POST['weight']) ? (float)$_POST['weight'] : null;
        $length = !empty($_POST['length']) ? (float)$_POST['length'] : null;
        $width = !empty($_POST['width']) ? (float)$_POST['width'] : null;
        $height = !empty($_POST['height']) ? (float)$_POST['height'] : null;
        $shipping_class_id = !empty($_POST['shipping_class_id']) ? (int)$_POST['shipping_class_id'] : null;

    } elseif ($type === 'affiliate') {
        $regular_price = !empty($_POST['regular_price']) ? (float)$_POST['regular_price'] : null;
        $sale_price = !empty($_POST['sale_price']) ? (float)$_POST['sale_price'] : null;
        $sale_price_dates_from = !empty($_POST['sale_price_dates_from']) ? $_POST['sale_price_dates_from'] : null;
        $sale_price_dates_to = !empty($_POST['sale_price_dates_to']) ? $_POST['sale_price_dates_to'] : null;
        
        $manage_stock = 0;
        $stock_quantity = null;
        $stock_status = 'instock';

        $affiliate_url = filter_var(trim($_POST['affiliate_url'] ?? ''), FILTER_SANITIZE_URL);
        $button_text = trim(htmlspecialchars($_POST['button_text'] ?? 'Buy Product', ENT_QUOTES, 'UTF-8'));

    } else {
        $regular_price = !empty($_POST['regular_price']) ? (float)$_POST['regular_price'] : null;
        $sale_price = !empty($_POST['sale_price']) ? (float)$_POST['sale_price'] : null;
        $sale_price_dates_from = !empty($_POST['sale_price_dates_from']) ? $_POST['sale_price_dates_from'] : null;
        $sale_price_dates_to = !empty($_POST['sale_price_dates_to']) ? $_POST['sale_price_dates_to'] : null;

        $manage_stock = isset($_POST['manage_stock']) ? 1 : 0;
        $stock_quantity = !empty($_POST['stock_quantity']) ? (int)$_POST['stock_quantity'] : null;
        $stock_status = htmlspecialchars($_POST['stock_status'] ?? 'instock', ENT_QUOTES, 'UTF-8');
        $min_purchase_qty = !empty($_POST['min_purchase_qty']) ? (int)$_POST['min_purchase_qty'] : 1;
        $max_purchase_qty = !empty($_POST['max_purchase_qty']) ? (int)$_POST['max_purchase_qty'] : null;

        $weight = !empty($_POST['weight']) ? (float)$_POST['weight'] : null;
        $length = !empty($_POST['length']) ? (float)$_POST['length'] : null;
        $width = !empty($_POST['width']) ? (float)$_POST['width'] : null;
        $height = !empty($_POST['height']) ? (float)$_POST['height'] : null;
        $shipping_class_id = !empty($_POST['shipping_class_id']) ? (int)$_POST['shipping_class_id'] : null;

        $is_downloadable = isset($_POST['is_downloadable']) ? 1 : 0;
        $download_limit = !empty($_POST['download_limit']) ? (int)$_POST['download_limit'] : null;
    }

    // --- 3. SEO & Linked Items ---
    $meta_title = trim(htmlspecialchars($_POST['meta_title'] ?? '', ENT_QUOTES, 'UTF-8'));
    $meta_description = trim(htmlspecialchars($_POST['meta_description'] ?? '', ENT_QUOTES, 'UTF-8'));
    $focus_keywords = trim(htmlspecialchars($_POST['focus_keywords'] ?? '', ENT_QUOTES, 'UTF-8'));
    $upsell_ids = !empty($_POST['upsell_ids']) ? implode(',', array_map('intval', $_POST['upsell_ids'])) : null;
    $crosssell_ids = !empty($_POST['crosssell_ids']) ? implode(',', array_map('intval', $_POST['crosssell_ids'])) : null;

    if (empty($slug)) { 
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name))); 
    }

    try {
        $pdo->beginTransaction();

        // --- Cover (Main) Image Path ---
        $main_image_path = !empty($_POST['main_image_path']) ? trim($_POST['main_image_path']) : null;
        if (empty($main_image_path) && isset($_FILES['main_image']) && $_FILES['main_image']['error'] === UPLOAD_ERR_OK) {
            $target_dir = "../../uploads/products/";
            if (!file_exists($target_dir)) { mkdir($target_dir, 0777, true); }
            $new_filename = uniqid('prod_', true) . '.webp';
            if (compressAndSaveWebP($_FILES["main_image"]["tmp_name"], $target_dir . $new_filename, 85, 1600, 1600)) {
                $main_image_path = "uploads/products/" . $new_filename;
            }
        }

        // --- Size Chart Image Handling ---
        $size_chart_path = null;
        if (isset($_FILES['size_chart_image']) && $_FILES['size_chart_image']['error'] === UPLOAD_ERR_OK) {
            $target_dir = "../../uploads/products/";
            if (!file_exists($target_dir)) { mkdir($target_dir, 0777, true); }
            $sc_new_filename = uniqid('size_chart_', true) . '.webp';
            $sc_target_file = $target_dir . $sc_new_filename;
            
            if (compressAndSaveWebP($_FILES["size_chart_image"]["tmp_name"], $sc_target_file, 85, 1600, 1600)) {
                $size_chart_path = "uploads/products/" . $sc_new_filename;
            } elseif (move_uploaded_file($_FILES["size_chart_image"]["tmp_name"], $sc_target_file)) {
                $size_chart_path = "uploads/products/" . $sc_new_filename;
            }
        }

        // --- Downloadable File Handling ---
        $download_file_path = null;
        if ($is_downloadable && isset($_FILES['download_file']) && $_FILES['download_file']['error'] === UPLOAD_ERR_OK) {
            $dl_target_dir = "../../uploads/downloads/";
            if (!file_exists($dl_target_dir)) { mkdir($dl_target_dir, 0777, true); }
            $dl_ext = strtolower(pathinfo($_FILES["download_file"]["name"], PATHINFO_EXTENSION));
            $dl_new_filename = uniqid('dl_', true) . '.' . $dl_ext;
            if (move_uploaded_file($_FILES["download_file"]["tmp_name"], $dl_target_dir . $dl_new_filename)) {
                $download_file_path = "uploads/downloads/" . $dl_new_filename;
            }
        }

        // --- Insert Product Record (38 Columns including size_chart_image) ---
        $sql = "INSERT INTO products (
                    name, slug, description, short_description, type, regular_price, sale_price, 
                    sale_price_dates_from, sale_price_dates_to, sku, manage_stock, stock_quantity, stock_status, 
                    min_purchase_qty, max_purchase_qty, brand_id, main_image, size_chart_image, video_url, affiliate_url, button_text, 
                    status, publish_date, tags, tax_status, 
                    weight, length, width, height, shipping_class_id, meta_title, meta_description, focus_keywords, 
                    is_downloadable, download_file, download_limit, upsell_ids, crosssell_ids
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $name, $slug, $description, $short_description, $type, $regular_price, $sale_price, 
            $sale_price_dates_from, $sale_price_dates_to, $sku, $manage_stock, $stock_quantity, $stock_status, 
            $min_purchase_qty, $max_purchase_qty, $brand_id, $main_image_path, $size_chart_path, $video_url, $affiliate_url, $button_text, 
            $status, $publish_date, $tags, $tax_status, 
            $weight, $length, $width, $height, $shipping_class_id, $meta_title, $meta_description, $focus_keywords, 
            $is_downloadable, $download_file_path, $download_limit, $upsell_ids, $crosssell_ids
        ]);
        
        $product_id = $pdo->lastInsertId();

        // --- Categories ---
        if (!empty($_POST['categories'])) {
            $cat_stmt = $pdo->prepare("INSERT INTO product_categories (product_id, category_id) VALUES (?, ?)");
            foreach ($_POST['categories'] as $cat_id) { 
                $cat_stmt->execute([$product_id, (int)$cat_id]); 
            }
        }

        // --- Attributes ---
        if (!empty($_POST['attributes']) && is_array($_POST['attributes'])) {
            $attr_stmt = $pdo->prepare("INSERT INTO product_attributes (product_id, attribute_id, terms_json) VALUES (?, ?, ?)");
            foreach ($_POST['attributes'] as $attr_id => $terms) {
                if (!empty($terms) && is_array($terms)) { 
                    $clean_terms = array_values(array_filter(array_map('trim', $terms)));
                    if (!empty($clean_terms)) {
                        $attr_stmt->execute([
                            $product_id, 
                            (int)$attr_id, 
                            json_encode($clean_terms, JSON_UNESCAPED_UNICODE)
                        ]); 
                    }
                }
            }
        }

        // --- Variations (ONLY for Variable Products) ---
        if ($type === 'variable' && !empty($_POST['var_name'])) {
            $var_stmt = $pdo->prepare("INSERT INTO product_variations (product_id, variation_name, sku, image, regular_price, sale_price, stock_quantity) VALUES (?, ?, ?, ?, ?, ?, ?)");
            foreach ($_POST['var_name'] as $index => $var_name) {
                $clean_var_name = trim($var_name);
                $v_price = !empty($_POST['var_regular_price'][$index]) ? (float)$_POST['var_regular_price'][$index] : 0;
                $v_sale = !empty($_POST['var_sale_price'][$index]) && (float)$_POST['var_sale_price'][$index] > 0 ? (float)$_POST['var_sale_price'][$index] : null;
                $v_sku = !empty($_POST['var_sku'][$index]) ? trim($_POST['var_sku'][$index]) : null;
                $v_stock = isset($_POST['var_stock'][$index]) && $_POST['var_stock'][$index] !== '' ? (int)$_POST['var_stock'][$index] : 0;
                
                // Read path uploaded via AJAX or traditional upload fallback
                $v_image_path = !empty($_POST['var_image_path'][$index]) ? trim($_POST['var_image_path'][$index]) : (!empty($_POST['existing_var_image'][$index]) ? trim($_POST['existing_var_image'][$index]) : null);

                if (empty($v_image_path) && isset($_FILES['var_image']['error'][$index]) && $_FILES['var_image']['error'][$index] === UPLOAD_ERR_OK) {
                    $v_new_filename = uniqid('var_', true) . '_' . $index . '.webp';
                    $v_target_file = "../../uploads/products/" . $v_new_filename;
                    if (compressAndSaveWebP($_FILES["var_image"]["tmp_name"][$index], $v_target_file, 85, 1600, 1600)) {
                        $v_image_path = "uploads/products/" . $v_new_filename;
                    }
                }
                
                $var_stmt->execute([$product_id, $clean_var_name, $v_sku, $v_image_path, $v_price, $v_sale, $v_stock]);
            }
        }

        // --- Gallery Paths ---
        $gallery_paths = !empty($_POST['gallery_paths']) && is_array($_POST['gallery_paths']) 
            ? array_filter($_POST['gallery_paths']) 
            : [];

        if (isset($_FILES['gallery_images']) && !empty($_FILES['gallery_images']['name'][0])) {
            $target_dir = "../../uploads/products/";
            foreach ($_FILES['gallery_images']['name'] as $key => $filename) {
                if ($_FILES['gallery_images']['error'][$key] === UPLOAD_ERR_OK) {
                    $g_new_name = uniqid('gal_', true) . '_' . $key . '.webp';
                    if (compressAndSaveWebP($_FILES['gallery_images']['tmp_name'][$key], $target_dir . $g_new_name, 85, 1600, 1600)) {
                        $gallery_paths[] = "uploads/products/" . $g_new_name;
                    }
                }
            }
        }

        if (!empty($gallery_paths)) {
            $pdo->prepare("UPDATE products SET gallery = ? WHERE id = ?")->execute([
                json_encode(array_values($gallery_paths)), 
                $product_id
            ]);
        }

        $pdo->commit();
        $_SESSION['swal_msg'] = "Product created successfully!";
        $_SESSION['swal_type'] = "success";

    } catch (PDOException $e) {
        $pdo->rollBack();
        $_SESSION['swal_msg'] = "Database error: " . $e->getMessage();
        $_SESSION['swal_type'] = "error";
    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['swal_msg'] = "Error: " . $e->getMessage();
        $_SESSION['swal_type'] = "error";
    }
    
    header("Location: add_product.php");
    exit;
}
?>