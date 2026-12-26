<?php
// ตรวจ Firebase ID token ฝั่งเซิร์ฟเวอร์ เพื่อยืนยันว่าผู้ใช้ล็อกอิน Google จริง
// อ้างอิง: https://firebase.google.com/docs/auth/admin/verify-id-tokens

const FIREBASE_PROJECT_ID = 'sci-rmutp-stsu'; // ต้องตรงกับ projectId ใน admin_login.php
const FIREBASE_CERTS_URL = 'https://www.googleapis.com/robot/v1/metadata/x509/securetoken@system.gserviceaccount.com';

function fetch_firebase_certs() {
    $body = false;
    if (function_exists('curl_init')) {
        $ch = curl_init(FIREBASE_CERTS_URL);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10]);
        $body = curl_exec($ch);
        if (curl_getinfo($ch, CURLINFO_HTTP_CODE) !== 200) $body = false;
    }
    if ($body === false && ini_get('allow_url_fopen')) {
        $body = @file_get_contents(FIREBASE_CERTS_URL, false, stream_context_create(['http' => ['timeout' => 10]]));
    }
    $certs = $body ? json_decode($body, true) : null;
    if (!is_array($certs) || !$certs) {
        throw new RuntimeException('โหลดใบรับรองของ Google ไม่สำเร็จ');
    }
    return $certs;
}

function base64url_decode_strict($value) {
    return base64_decode(strtr($value, '-_', '+/'), true);
}

// คืนข้อมูลใน token ถ้าถูกต้อง, คืน null ถ้า token ใช้ไม่ได้, throw ถ้าติดต่อ Google ไม่ได้
function verify_firebase_token($token, ?array $certs = null) {
    if (!is_string($token) || strlen($token) > 8192) return null;
    $parts = explode('.', $token);
    if (count($parts) !== 3) return null;

    $header = json_decode((string) base64url_decode_strict($parts[0]), true);
    $claims = json_decode((string) base64url_decode_strict($parts[1]), true);
    $signature = base64url_decode_strict($parts[2]);
    if (!is_array($header) || !is_array($claims) || !$signature) return null;
    if (($header['alg'] ?? '') !== 'RS256' || !is_string($header['kid'] ?? null)) return null;

    $now = time();
    $leeway = 300; // เผื่อเวลาเครื่องเซิร์ฟเวอร์คลาดเคลื่อน
    if (($claims['aud'] ?? '') !== FIREBASE_PROJECT_ID) return null;
    if (($claims['iss'] ?? '') !== 'https://securetoken.google.com/' . FIREBASE_PROJECT_ID) return null;
    if (!is_int($claims['exp'] ?? null) || $claims['exp'] < $now - $leeway) return null;
    if (!is_int($claims['iat'] ?? null) || $claims['iat'] > $now + $leeway) return null;
    if (!is_string($claims['sub'] ?? null) || $claims['sub'] === '') return null;
    if (!is_string($claims['email'] ?? null) || ($claims['email_verified'] ?? false) !== true) return null;
    if (($claims['firebase']['sign_in_provider'] ?? '') !== 'google.com') return null;

    if ($certs === null) $certs = fetch_firebase_certs();
    if (!isset($certs[$header['kid']])) return null;
    $ok = openssl_verify($parts[0] . '.' . $parts[1], $signature, $certs[$header['kid']], OPENSSL_ALGO_SHA256);
    return $ok === 1 ? $claims : null;
}
