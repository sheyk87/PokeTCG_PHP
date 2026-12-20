<?php
// C:\xampp\htdocs\poketcg\api\auth.php
// Endpoints de autenticación (Google OAuth, Mock Login, Sesión y Config)

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';

send_cors_headers();

$reqUri = $_SERVER['REQUEST_URI'];
$uri = parse_url($reqUri, PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'];
$action = isset($_REQUEST['action']) ? $_REQUEST['action'] : '';

// Helper para extraer el token Bearer desde cualquier cabecera o variable de entorno
function get_bearer_token() {
    // 1. Parámetros de petición directa
    if (!empty($_GET['token'])) return trim($_GET['token']);
    if (!empty($_POST['token'])) return trim($_POST['token']);
    if (!empty($_REQUEST['token'])) return trim($_REQUEST['token']);

    // 2. Variables de servidor pobladas por Apache / FastCGI / Nginx
    $serverKeys = [
        'HTTP_AUTHORIZATION',
        'REDIRECT_HTTP_AUTHORIZATION',
        'REDIRECT_REDIRECT_HTTP_AUTHORIZATION',
        'HTTP_X_AUTHORIZATION',
        'Authorization'
    ];
    foreach ($serverKeys as $k) {
        if (!empty($_SERVER[$k])) {
            $val = $_SERVER[$k];
            if (preg_match('/Bearer\s+(\S+)/i', $val, $m)) {
                return $m[1];
            }
            if (strpos($val, 'sess-') === 0) {
                return trim($val);
            }
        }
    }

    // 3. getallheaders / apache_request_headers
    $headers = [];
    if (function_exists('getallheaders')) {
        $headers = getallheaders();
    } elseif (function_exists('apache_request_headers')) {
        $headers = apache_request_headers();
    }

    foreach ($headers as $key => $val) {
        if (in_array(strtolower($key), ['authorization', 'x-authorization', 'http-authorization'])) {
            if (preg_match('/Bearer\s+(\S+)/i', $val, $m)) {
                return $m[1];
            }
            if (strpos($val, 'sess-') === 0) {
                return trim($val);
            }
        }
    }

    return '';
}

// Helper para decodificar Base64URL (RFC 7515)
function base64url_decode_strict($data) {
    $remainder = strlen($data) % 4;
    if ($remainder) {
        $data .= str_repeat('=', 4 - $remainder);
    }
    return base64_decode(strtr($data, '-_', '+/'), true);
}

// Helper ASN.1 DER para construir clave pública RSA PEM desde JWK (n, e) sin dependencias externas
function der_encode_length($length) {
    if ($length <= 0x7F) {
        return chr($length);
    }
    $temp = ltrim(pack('N', $length), "\x00");
    return chr(0x80 | strlen($temp)) . $temp;
}

function jwk_rsa_to_pem(array $jwk) {
    if (empty($jwk['n']) || empty($jwk['e'])) return null;
    $modulus = base64url_decode_strict($jwk['n']);
    $exponent = base64url_decode_strict($jwk['e']);
    if ($modulus === false || $exponent === false) return null;

    if (ord($modulus[0]) > 0x7F) $modulus = "\x00" . $modulus;
    if (ord($exponent[0]) > 0x7F) $exponent = "\x00" . $exponent;

    $modDer = "\x02" . der_encode_length(strlen($modulus)) . $modulus;
    $expDer = "\x02" . der_encode_length(strlen($exponent)) . $exponent;
    $rsaPubKey = "\x30" . der_encode_length(strlen($modDer . $expDer)) . $modDer . $expDer;

    $bitString = "\x03" . der_encode_length(strlen($rsaPubKey) + 1) . "\x00" . $rsaPubKey;
    // OID 1.2.840.113549.1.1.1 (rsaEncryption) + NULL
    $algId = "\x30\x0D\x06\x09\x2A\x86\x48\x86\xF7\x0D\x01\x01\x01\x05\x00";
    $spki = "\x30" . der_encode_length(strlen($algId . $bitString)) . $algId . $bitString;

    return "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($spki), 64, "\n") . "-----END PUBLIC KEY-----\n";
}

// Helper HTTP GET seguro con verificación SSL
function secure_https_get($url, $timeout = 8) {
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_FOLLOWLOCATION => false
        ]);
        $res = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($res !== false && $code === 200) {
            return $res;
        }
    }
    $ctx = stream_context_create([
        'http' => ['timeout' => $timeout, 'ignore_errors' => false],
        'ssl' => ['verify_peer' => true, 'verify_peer_name' => true]
    ]);
    $res = @file_get_contents($url, false, $ctx);
    return ($res !== false) ? $res : null;
}

// Obtener y cachear claves JWKS de Google (1 hora, refresca automáticamente si rota kid)
function get_google_jwks($forceRefresh = false) {
    $cacheFile = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'poketcg_google_jwks.json';
    if (!$forceRefresh && file_exists($cacheFile) && (time() - filemtime($cacheFile)) < 3600) {
        $cached = @json_decode((string)@file_get_contents($cacheFile), true);
        if (is_array($cached) && !empty($cached['keys'])) {
            return $cached['keys'];
        }
    }
    $raw = secure_https_get('https://www.googleapis.com/oauth2/v3/certs');
    if (!$raw) return null;
    $decoded = json_decode($raw, true);
    if (!is_array($decoded) || empty($decoded['keys'])) return null;
    @file_put_contents($cacheFile, $raw, LOCK_EX);
    return $decoded['keys'];
}

// Verificación criptográfica completa de Google ID Token (OWASP A07)
function verify_google_id_token($credential) {
    if (!is_string($credential) || substr_count($credential, '.') !== 2) {
        return null;
    }

    [$headerB64, $payloadB64, $sigB64] = explode('.', $credential);
    $header = json_decode((string)base64url_decode_strict($headerB64), true);
    $payload = json_decode((string)base64url_decode_strict($payloadB64), true);
    $signature = base64url_decode_strict($sigB64);

    if (!is_array($header) || !is_array($payload) || $signature === false) {
        return null;
    }

    // Validar algoritmo y claims obligatorios
    if (($header['alg'] ?? '') !== 'RS256' || empty($header['kid'])) {
        return null;
    }

    $validIssuers = ['https://accounts.google.com', 'accounts.google.com'];
    if (empty($payload['iss']) || !in_array($payload['iss'], $validIssuers, true)) {
        return null;
    }
    if (empty($payload['aud']) || !hash_equals((string)GOOGLE_CLIENT_ID, (string)$payload['aud'])) {
        return null;
    }
    if (empty($payload['exp']) || (int)$payload['exp'] <= time()) {
        return null;
    }
    if (empty($payload['sub'])) {
        return null;
    }

    $verified = false;

    // 1. Verificación criptográfica local RS256 con OpenSSL + Google JWKS
    if (function_exists('openssl_verify')) {
        $kid = (string)$header['kid'];
        $keys = get_google_jwks(false);
        $matchedKey = null;
        if (is_array($keys)) {
            foreach ($keys as $k) {
                if (isset($k['kid']) && hash_equals((string)$k['kid'], $kid)) {
                    $matchedKey = $k;
                    break;
                }
            }
        }
        // Si no se encontró el kid en caché, refrescar JWKS por posible rotación de llaves
        if (!$matchedKey) {
            $keys = get_google_jwks(true);
            if (is_array($keys)) {
                foreach ($keys as $k) {
                    if (isset($k['kid']) && hash_equals((string)$k['kid'], $kid)) {
                        $matchedKey = $k;
                        break;
                    }
                }
            }
        }

        if ($matchedKey) {
            $pem = jwk_rsa_to_pem($matchedKey);
            if ($pem) {
                $ok = @openssl_verify("{$headerB64}.{$payloadB64}", $signature, $pem, OPENSSL_ALGO_SHA256);
                if ($ok === 1) {
                    $verified = true;
                }
            }
        }
    }

    // 2. Fallback HTTPS vía endpoint oficial tokeninfo de Google (si OpenSSL o JWKS no están disponibles)
    if (!$verified) {
        $infoRaw = secure_https_get('https://oauth2.googleapis.com/tokeninfo?id_token=' . rawurlencode($credential));
        if ($infoRaw) {
            $info = json_decode($infoRaw, true);
            if (
                is_array($info) &&
                !empty($info['sub']) &&
                !empty($info['aud']) &&
                hash_equals((string)GOOGLE_CLIENT_ID, (string)$info['aud']) &&
                !empty($info['iss']) &&
                in_array($info['iss'], $validIssuers, true) &&
                !empty($info['exp']) &&
                (int)$info['exp'] > time()
            ) {
                $payload = $info;
                $verified = true;
            }
        }
    }

    if (!$verified) {
        return null;
    }

    if (isset($payload['email_verified']) && ($payload['email_verified'] === false || $payload['email_verified'] === 'false')) {
        return null;
    }

    return [
        'id' => (string)$payload['sub'],
        'email' => sanitize_string($payload['email'] ?? ($payload['sub'] . '@google.user')),
        'name' => sanitize_string($payload['name'] ?? 'Entrenador Google')
    ];
}

// Helper para validar token Bearer de sesión
function get_current_user_from_token() {
    $token = get_bearer_token();
    if (empty($token)) return null;

    $rows = DB::query("SELECT user_id, last_active FROM sessions WHERE token = ?", [$token]);
    if (empty($rows)) return null;

    // Verificar expiración de sesión por inactividad
    $lifetimeDays = defined('SESSION_LIFETIME_DAYS') ? (int)SESSION_LIFETIME_DAYS : 30;
    if (!empty($rows[0]['last_active'])) {
        $lastActiveTs = strtotime($rows[0]['last_active']);
        if ($lastActiveTs !== false && $lastActiveTs < (time() - ($lifetimeDays * 86400))) {
            DB::execute("DELETE FROM sessions WHERE token = ?", [$token]);
            return null;
        }
    }

    $userId = $rows[0]['user_id'];
    $user = DB::findUserById($userId);

    if (!$user) return null;

    if (!empty($user['is_deleted'])) {
        DB::execute("DELETE FROM sessions WHERE token = ?", [$token]);
        send_json(['error' => 'Deleted', 'message' => 'Esta cuenta ha sido eliminada del sistema.'], 401);
    }

    if (!empty($user['ban_expires_at'])) {
        $expiresAt = strtotime($user['ban_expires_at']);
        if ($expiresAt > time()) {
            DB::execute("DELETE FROM sessions WHERE token = ?", [$token]);
            send_json([
                'error' => 'Banned',
                'reason' => $user['ban_reason'] ?: 'Sin motivo especificado.',
                'expires_at' => $user['ban_expires_at']
            ], 403);
        }
    }

    // Actualizar actividad
    DB::execute("UPDATE sessions SET last_active = NOW() WHERE token = ?", [$token]);

    // Recolección de basura probabilística (~2% de peticiones) para tablas volátiles
    if (method_exists('DB', 'maybeRunGarbageCollection')) {
        DB::maybeRunGarbageCollection();
    }

    return $user;
}

$scriptName = basename($_SERVER['SCRIPT_FILENAME'] ?? '');
if ($scriptName === 'auth.php' || strpos($reqUri, 'auth.php') !== false || strpos($reqUri, 'auth/') !== false) {
    // 1. POST /api/auth/google
    if ($method === 'POST' && ($action === 'google' || strpos($reqUri, 'google') !== false)) {
        $body = get_json_body();
        $credential = isset($body['credential']) ? trim((string)$body['credential']) : '';

        if (empty($credential)) {
            send_json(['error' => 'Missing credential token'], 400);
        }

        $googleUser = verify_google_id_token($credential);
        if (!$googleUser) {
            send_json(['error' => 'Invalid or unverified Google credential'], 401);
        }

        $user = DB::registerOrLoginUser($googleUser['id'], $googleUser['email'], $googleUser['name']);
        $token = 'sess-' . bin2hex(random_bytes(24));
        DB::execute("INSERT INTO sessions (token, user_id) VALUES (?, ?)", [$token, $user['id']]);

        send_json(['token' => $token, 'user' => $user]);
    }

    // 2. POST /api/auth/mock
    if ($method === 'POST' && ($action === 'mock' || strpos($reqUri, 'mock') !== false)) {
        if (!defined('ALLOW_MOCK_LOGIN') || !ALLOW_MOCK_LOGIN) {
            send_json(['error' => 'El acceso rápido de prueba (Mock) está deshabilitado en este entorno.'], 403);
        }

        $body = get_json_body();
        $name = isset($body['name']) ? sanitize_string($body['name']) : '';

        if (empty($name) || mb_strlen($name) > 50) {
            send_json(['error' => 'Name is required (max 50 characters)'], 400);
        }

        $cleanName = trim(preg_replace('/[^a-z0-9]+/i', '-', strtolower($name)), '-');
        if ($cleanName === '') {
            send_json(['error' => 'Invalid trainer name'], 400);
        }
        $id = "mock-{$cleanName}";
        $email = "{$id}@mockpkmn.com";

        $user = DB::registerOrLoginUser($id, $email, $name);
        $token = 'sess-mock-' . bin2hex(random_bytes(24));
        DB::execute("INSERT INTO sessions (token, user_id) VALUES (?, ?)", [$token, $user['id']]);

        send_json(['token' => $token, 'user' => $user]);
    }

    // 3. GET /api/auth/session
    if ($method === 'GET' && ($action === 'session' || strpos($reqUri, 'session') !== false)) {
        $user = get_current_user_from_token();
        if (!$user) {
            send_json(['error' => 'Unauthorized'], 401);
        }
        send_json(['user' => $user]);
    }

    // 4. GET /api/auth/config
    if ($method === 'GET' && ($action === 'config' || strpos($reqUri, 'config') !== false)) {
        send_json([
            'googleClientId' => GOOGLE_CLIENT_ID,
            'allowMockLogin' => defined('ALLOW_MOCK_LOGIN') ? (bool)ALLOW_MOCK_LOGIN : false
        ]);
    }

    send_json(['error' => 'Endpoint not found'], 404);
}
