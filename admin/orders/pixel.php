<?php
/**
 * Facebook Pixel & Conversions API (CAPI) Integration Module
 * 4MEN COLLECTION E-Commerce Suite
 */

if (!function_exists('getFacebookPixelConfig')) {
    /**
     * Retrieve Facebook Pixel & CAPI configurations from store_settings
     */
    function getFacebookPixelConfig(PDO $pdo): array {
        static $cfg = null;
        if ($cfg !== null) {
            return $cfg;
        }

        try {
            $stmt = $pdo->query("SELECT setting_key, setting_value FROM store_settings WHERE setting_key IN ('fb_pixel_enabled', 'fb_pixel_id', 'fb_capi_token', 'fb_test_code')");
            $rows = $stmt ? $stmt->fetchAll(PDO::FETCH_KEY_PAIR) : [];
            $cfg = [
                'enabled'   => ($rows['fb_pixel_enabled'] ?? '0') === '1',
                'pixel_id'  => trim($rows['fb_pixel_id'] ?? ''),
                'token'     => trim($rows['fb_capi_token'] ?? ''),
                'test_code' => trim($rows['fb_test_code'] ?? '')
            ];
        } catch (Throwable $e) {
            $cfg = ['enabled' => false, 'pixel_id' => '', 'token' => '', 'test_code' => ''];
        }
        return $cfg;
    }
}

if (!function_exists('renderFacebookPixelHeader')) {
    /**
     * Outputs standard Facebook Base Code in <head>
     */
    function renderFacebookPixelHeader(PDO $pdo): void {
        $cfg = getFacebookPixelConfig($pdo);
        if (!$cfg['enabled'] || empty($cfg['pixel_id'])) {
            return;
        }
        $pixelId = htmlspecialchars($cfg['pixel_id'], ENT_QUOTES, 'UTF-8');
        ?>
        <!-- Meta Pixel Code -->
        <script>
        !function(f,b,e,v,n,t,s)
        {if(f.fbq)return;n=f.fbq=function(){n.callMethod?
        n.callMethod.apply(n,arguments):n.queue.push(arguments)};
        if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';
        n.queue=[];t=b.createElement(e);t.async=!0;
        t.src=v;s=b.getElementsByTagName(e)[0];
        s.parentNode.insertBefore(t,s)}(window, document,'script',
        'https://connect.facebook.net/en_US/fbevents.js');
        fbq('init', '<?= $pixelId; ?>');
        fbq('track', 'PageView');
        </script>
        <noscript><img height="1" width="1" style="display:none"
        src="https://www.facebook.com/tr?id=<?= $pixelId; ?>&ev=PageView&noscript=1"
        /></noscript>
        <!-- End Meta Pixel Code -->
        <?php
    }
}

if (!function_exists('renderFacebookPixelPurchase')) {
    /**
     * Renders client-side Purchase Event with Event Deduplication ID
     */
    function renderFacebookPixelPurchase(PDO $pdo, array $orderData, string $eventId): void {
        $cfg = getFacebookPixelConfig($pdo);
        if (!$cfg['enabled'] || empty($cfg['pixel_id'])) {
            return;
        }

        $val = number_format((float)($orderData['total'] ?? 0), 2, '.', '');
        $curr = htmlspecialchars($orderData['currency'] ?? 'LKR');
        $contentIds = json_encode($orderData['content_ids'] ?? []);
        ?>
        <script>
        if (typeof fbq === 'function') {
            fbq('track', 'Purchase', {
                value: <?= $val; ?>,
                currency: '<?= $curr; ?>',
                content_type: 'product',
                content_ids: <?= $contentIds; ?>,
                num_items: <?= (int)($orderData['num_items'] ?? 1); ?>
            }, { eventID: '<?= addslashes($eventId); ?>' });
        }
        </script>
        <?php
    }
}

if (!function_exists('sendFacebookCapiEvent')) {
    /**
     * Dispatches Server-Side Conversions API (CAPI) Event to Meta Graph API
     * Supports exact deduplication with browser pixel via matching event_id
     */
    function sendFacebookCapiEvent(PDO $pdo, string $eventName, array $customData, array $userData = [], string $eventId = ''): bool {
        $cfg = getFacebookPixelConfig($pdo);
        if (!$cfg['enabled'] || empty($cfg['pixel_id']) || empty($cfg['token'])) {
            return false;
        }

        // Format and Hash User Data (SHA256 according to Meta standard)
        $formattedUser = [];
        if (!empty($userData['email'])) {
            $formattedUser['em'] = [hash('sha256', strtolower(trim($userData['email'])))];
        }
        if (!empty($userData['phone'])) {
            $cleanPhone = preg_replace('/[^0-9]/', '', $userData['phone']);
            if (str_starts_with($cleanPhone, '0')) {
                $cleanPhone = '94' . substr($cleanPhone, 1);
            }
            $formattedUser['ph'] = [hash('sha256', $cleanPhone)];
        }
        if (!empty($userData['first_name'])) {
            $formattedUser['fn'] = [hash('sha256', strtolower(trim($userData['first_name'])))];
        }
        if (!empty($userData['last_name'])) {
            $formattedUser['ln'] = [hash('sha256', strtolower(trim($userData['last_name'])))];
        }

        // Client Network Information
        $clientIp = $_SERVER['HTTP_CF_CONNECTING_IP'] ?? $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '';
        if (str_contains($clientIp, ',')) {
            $clientIp = trim(explode(',', $clientIp)[0]);
        }
        if (!empty($clientIp)) {
            $formattedUser['client_ip_address'] = $clientIp;
        }

        if (!empty($_SERVER['HTTP_USER_AGENT'])) {
            $formattedUser['client_user_agent'] = $_SERVER['HTTP_USER_AGENT'];
        }

        // Pass Meta browser tracking cookies if present
        if (!empty($_COOKIE['_fbp'])) {
            $formattedUser['fbp'] = $_COOKIE['_fbp'];
        }
        if (!empty($_COOKIE['_fbc'])) {
            $formattedUser['fbc'] = $_COOKIE['_fbc'];
        }

        // Source Event URL
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://";
        $eventSourceUrl = $protocol . ($_SERVER['HTTP_HOST'] ?? '4mencollection.com') . ($_SERVER['REQUEST_URI'] ?? '');

        // Build Payload
        $eventPayload = [
            'event_name'       => $eventName,
            'event_time'       => time(),
            'event_source_url' => $eventSourceUrl,
            'action_source'    => 'website',
            'user_data'        => $formattedUser,
            'custom_data'      => $customData
        ];

        if (!empty($eventId)) {
            $eventPayload['event_id'] = $eventId;
        }

        $requestBody = [
            'data' => [$eventPayload]
        ];

        // Attach Test Event Code if provided in admin
        if (!empty($cfg['test_code'])) {
            $requestBody['test_event_code'] = $cfg['test_code'];
        }

        $apiUrl = "https://graph.facebook.com/v19.0/{$cfg['pixel_id']}/events?access_token=" . urlencode($cfg['token']);

        // Send cURL Request
        if (function_exists('curl_init')) {
            $ch = curl_init($apiUrl);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($requestBody));
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
            curl_setopt($ch, CURLOPT_TIMEOUT, 6);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            return ($httpCode === 200);
        }

        return false;
    }
}
?>