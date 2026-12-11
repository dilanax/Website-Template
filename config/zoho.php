<?php
/**
 * ReadersHub Central Zoho SMTP Mailer & Template Engine
 * Location: /home/readersh/public_html/config/zoho.php
 */

// 1. Ensure DB Connection
if (!isset($pdo) || !($pdo instanceof PDO)) {
    if (file_exists(__DIR__ . '/db.php')) {
        require_once __DIR__ . '/db.php';
    } elseif (file_exists(dirname(__DIR__) . '/config/db.php')) {
        require_once dirname(__DIR__) . '/config/db.php';
    }
}

/**
 * Fetch settings from email_settings table (Cached in static variable to avoid multiple DB hits)
 */
function getZohoSettings($db = null) {
    static $cached_settings = null;
    if ($cached_settings !== null) {
        return $cached_settings;
    }

    global $pdo;
    $conn = ($db instanceof PDO) ? $db : $pdo;

    if (!$conn) {
        return null;
    }

    try {
        $stmt = $conn->query("SELECT * FROM email_settings WHERE id = 1 LIMIT 1");
        $cached_settings = $stmt ? $stmt->fetch(PDO::FETCH_ASSOC) : null;
        return $cached_settings;
    } catch (Throwable $e) {
        return null;
    }
}

/**
 * Wraps any message content into the official ReadersHub HTML Email Template
 */
function wrapZohoTemplate($contentHtml, $settings = null) {
    if (!$settings) {
        $settings = getZohoSettings();
    }

    $bizName    = !empty($settings['business_name']) ? htmlspecialchars($settings['business_name'], ENT_QUOTES, 'UTF-8') : 'ReadersHub';
    $siteUrl    = !empty($settings['website_url']) ? rtrim($settings['website_url'], '/') : 'https://readershub.lk';
    $phone      = !empty($settings['phone_number']) ? htmlspecialchars($settings['phone_number'], ENT_QUOTES, 'UTF-8') : '';
    $whatsapp   = !empty($settings['whatsapp_number']) ? htmlspecialchars($settings['whatsapp_number'], ENT_QUOTES, 'UTF-8') : '';
    $address    = !empty($settings['address']) ? htmlspecialchars($settings['address'], ENT_QUOTES, 'UTF-8') : '';
    $themeColor = !empty($settings['theme_color']) ? htmlspecialchars($settings['theme_color'], ENT_QUOTES, 'UTF-8') : '#0369a1';

    $logoHtml = '';
    if (!empty($settings['business_logo'])) {
        $logoUrl = $siteUrl . '/' . ltrim($settings['business_logo'], '/');
        $logoHtml = '<img src="' . htmlspecialchars($logoUrl, ENT_QUOTES, 'UTF-8') . '" alt="' . $bizName . '" style="max-height: 48px; margin-bottom: 12px; display: inline-block;">';
    }

    $footerParts = [];
    if (!empty($phone)) {
        $footerParts[] = $phone;
    }
    if (!empty($whatsapp)) {
        $footerParts[] = 'WhatsApp: ' . $whatsapp;
    }
    $contactLine = implode(' | ', $footerParts);

    return '<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif; background-color: #f8fafc; margin: 0; padding: 20px; color: #1e293b; }
        .mail-wrapper { max-width: 590px; margin: 0 auto; background: #ffffff; border-radius: 18px; overflow: hidden; border: 1px solid #e2e8f0; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.04); }
        .mail-header { background: ' . $themeColor . '; padding: 26px 20px; text-align: center; color: #ffffff; }
        .mail-body { padding: 26px 22px; font-size: 14px; line-height: 1.65; color: #334155; }
        .mail-footer { background: #f8fafc; padding: 18px 20px; text-align: center; font-size: 12px; color: #94a3b8; border-top: 1px solid #f1f5f9; }
        a { color: ' . $themeColor . '; }
    </style>
</head>
<body>
    <div class="mail-wrapper">
        <div class="mail-header">
            ' . $logoHtml . '
            <h2 style="margin: 0; font-size: 20px; font-weight: 800; letter-spacing: -0.5px;">' . $bizName . '</h2>
        </div>
        <div class="mail-body">
            ' . $contentHtml . '
        </div>
        <div class="mail-footer">
            <p style="margin: 0 0 4px;"><strong>' . $bizName . '</strong>' . ($contactLine ? ' | ' . $contactLine : '') . '</p>
            ' . ($address ? '<p style="margin: 0;">' . $address . '</p>' : '') . '
        </div>
    </div>
</body>
</html>';
}

/**
 * Universal High-Performance Socket Mail Dispatcher
 * Automatically handles Port 465 (Direct SSL) or Port 587 (STARTTLS)
 */
function sendZohoMail($toEmail, $subject, $contentHtml, $toName = '', $isRawHtml = false, $db = null) {
    if (empty($toEmail) || !filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
        return false;
    }

    $settings = getZohoSettings($db);
    if (!$settings || empty($settings['smtp_email']) || empty($settings['smtp_app_token'])) {
        error_log("Zoho Mail Error: Missing SMTP credentials in email_settings table.");
        return false;
    }

    $host     = !empty($settings['smtp_host']) ? trim($settings['smtp_host']) : 'smtp.zoho.com';
    $port     = !empty($settings['smtp_port']) ? (int)$settings['smtp_port'] : 587;
    $smtpUser = trim($settings['smtp_email']);
    $password = trim($settings['smtp_app_token']);
    $fromName = !empty($settings['from_name']) ? trim($settings['from_name']) : (!empty($settings['business_name']) ? trim($settings['business_name']) : 'ReadersHub');

    $fullHtml = $isRawHtml ? $contentHtml : wrapZohoTemplate($contentHtml, $settings);
    $normalizedBody = str_replace(["\r\n", "\r"], "\n", $fullHtml);
    $normalizedBody = str_replace("\n", "\r\n", $normalizedBody);

    $domain = (strpos($smtpUser, '@') !== false) ? explode('@', $smtpUser)[1] : 'readershub.lk';
    $messageId = "<" . time() . "." . md5(uniqid((string)rand(), true)) . "@" . $domain . ">";

    $toHeader = !empty($toName) ? "=?UTF-8?B?" . base64_encode($toName) . "?= <{$toEmail}>" : "<{$toEmail}>";

    $headers = [
        "Date: " . date("r"),
        "To: {$toHeader}",
        "From: =?UTF-8?B?" . base64_encode($fromName) . "?= <{$smtpUser}>",
        "Reply-To: <{$smtpUser}>",
        "Subject: =?UTF-8?B?" . base64_encode($subject) . "?=",
        "Message-ID: {$messageId}",
        "X-Mailer: ReadersHub Central Mailer",
        "MIME-Version: 1.0",
        "Content-Type: text/html; charset=UTF-8",
        "Content-Transfer-Encoding: 8bit"
    ];

    $emailPayload = implode("\r\n", $headers) . "\r\n\r\n" . $normalizedBody;

    $readResponse = function($socket) {
        $resp = "";
        while ($str = fgets($socket, 515)) {
            $resp .= $str;
            if (substr($str, 3, 1) === " ") {
                break;
            }
        }
        return $resp;
    };

    try {
        if ($port === 465) {
            $socket = @stream_socket_client("ssl://{$host}:{$port}", $errno, $errstr, 12);
            if (!$socket) {
                return false;
            }
            $readResponse($socket);
            fputs($socket, "EHLO readershub.lk\r\n");
            $readResponse($socket);
        } else {
            // Port 587 (STARTTLS)
            $socket = @stream_socket_client("tcp://{$host}:{$port}", $errno, $errstr, 12);
            if (!$socket) {
                return false;
            }
            $readResponse($socket);
            fputs($socket, "EHLO readershub.lk\r\n");
            $readResponse($socket);
            fputs($socket, "STARTTLS\r\n");
            $tls = $readResponse($socket);
            if (strpos($tls, '220') === false) {
                fclose($socket);
                return false;
            }

            if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                fclose($socket);
                return false;
            }
            fputs($socket, "EHLO readershub.lk\r\n");
            $readResponse($socket);
        }

        fputs($socket, "AUTH LOGIN\r\n");
        $readResponse($socket);
        fputs($socket, base64_encode($smtpUser) . "\r\n");
        $readResponse($socket);
        fputs($socket, base64_encode($password) . "\r\n");
        $auth = $readResponse($socket);
        if (strpos($auth, '235') === false) {
            fclose($socket);
            return false;
        }

        fputs($socket, "MAIL FROM:<{$smtpUser}>\r\n");
        $readResponse($socket);
        fputs($socket, "RCPT TO:<{$toEmail}>\r\n");
        $readResponse($socket);
        fputs($socket, "DATA\r\n");
        $readResponse($socket);
        fputs($socket, $emailPayload . "\r\n.\r\n");
        $sent = $readResponse($socket);
        fputs($socket, "QUIT\r\n");
        fclose($socket);

        return (strpos($sent, '250') !== false);
    } catch (Throwable $e) {
        error_log("Zoho Socket Exception: " . $e->getMessage());
        return false;
    }
}

/**
 * Helper to dispatch an alert email directly to the Admin
 */
function sendZohoAdminAlert($subject, $contentHtml, $db = null) {
    $settings = getZohoSettings($db);
    if (!$settings) {
        return false;
    }

    $adminEmail = !empty($settings['admin_alert_email']) ? trim($settings['admin_alert_email']) : trim($settings['smtp_email'] ?? '');
    if (empty($adminEmail)) {
        return false;
    }

    return sendZohoMail($adminEmail, $subject, $contentHtml, 'Store Admin', false, $db);
}