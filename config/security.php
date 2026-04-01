<?php
define('JWT_SECRET', 'NeoBank_Secret_Key_2026_HMAC_SHA256');
define('JWT_EXPIRY', 3600); // 1 heure
define('BCRYPT_COST', 12);

// ============ JWT FUNCTIONS ============

function generateJWT($userId) {
    global $pdo;
    
    $header = base64_encode(json_encode([
        'typ' => 'JWT',
        'alg' => 'HS256'
    ]));
    
    $payload = base64_encode(json_encode([
        'user_id'   => $userId,
        'iat'       => time(),
        'exp'       => time() + JWT_EXPIRY
    ]));
    
    $signature = base64_encode(hash_hmac(
        'sha256',
        "$header.$payload",
        JWT_SECRET,
        true
    ));
    
    $token = "$header.$payload.$signature";
    
    // Sauvegarder en base
    $stmt = $pdo->prepare("INSERT INTO jwt_tokens (user_id, token, expires_at) VALUES (?, ?, ?)");
    $stmt->execute([
        $userId,
        $token,
        date('Y-m-d H:i:s', time() + JWT_EXPIRY)
    ]);
    
    return $token;
}

function verifyJWT($token) {
    global $pdo;
    
    $parts = explode('.', $token);
    if (count($parts) !== 3) return false;
    
    [$header, $payload, $signature] = $parts;
    
    // Vérifier signature
    $expectedSig = base64_encode(hash_hmac(
        'sha256',
        "$header.$payload",
        JWT_SECRET,
        true
    ));
    
    if ($signature !== $expectedSig) return false;
    
    // Vérifier expiration
    $data = json_decode(base64_decode($payload), true);
    if ($data['exp'] < time()) return false;
    
    // Vérifier révocation en base
    $stmt = $pdo->prepare("SELECT id FROM jwt_tokens WHERE token = ? AND revoked = 0");
    $stmt->execute([$token]);
    if (!$stmt->fetch()) return false;
    
    return $data;
}

function revokeJWT($token) {
    global $pdo;
    $stmt = $pdo->prepare("UPDATE jwt_tokens SET revoked = 1 WHERE token = ?");
    $stmt->execute([$token]);
}

// ============ CSRF FUNCTIONS ============

function generateCSRF() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCSRF($token) {
    return isset($_SESSION['csrf_token']) && 
           hash_equals($_SESSION['csrf_token'], $token);
}

// ============ SESSION SÉCURISÉE ============

function startSecureSession() {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.cookie_samesite', 'Strict');
    ini_set('session.gc_maxlifetime', 1800); // 30 min
    
    session_start();
    
    // Régénérer l'ID à chaque requête (protection fixation)
    if (!isset($_SESSION['initiated'])) {
        session_regenerate_id(true);
        $_SESSION['initiated'] = true;
        $_SESSION['ip'] = $_SERVER['REMOTE_ADDR'];
        $_SESSION['last_activity'] = time();
    }
    
    // Vérifier IP
    if ($_SESSION['ip'] !== $_SERVER['REMOTE_ADDR']) {
        session_destroy();
        return false;
    }
    
    // Vérifier expiration 30 min
    if (time() - $_SESSION['last_activity'] > 1800) {
        session_destroy();
        return false;
    }
    
    $_SESSION['last_activity'] = time();
    return true;
}