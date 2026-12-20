<?php
// Plantilla de configuración para PokeTCG Duel Arena
// Copia este archivo como "config.php" y completa tus credenciales reales.
// NUNCA subas "config.php" con credenciales reales a repositorios públicos.

// Entorno de ejecución: 'development' o 'production'
define('APP_ENV', getenv('APP_ENV') ?: 'production');

// Habilitar o deshabilitar el acceso rápido de prueba (Mock Login)
// En producción se recomienda mantener en false.
$allowMockEnv = getenv('ALLOW_MOCK_LOGIN');
define('ALLOW_MOCK_LOGIN', $allowMockEnv !== false ? filter_var($allowMockEnv, FILTER_VALIDATE_BOOLEAN) : (APP_ENV !== 'production'));

// Auto-inicialización de tablas (desactivar en producción/hosting compartido tras importar schema.sql)
$dbAutoInitEnv = getenv('DB_AUTO_INIT');
define('DB_AUTO_INIT', $dbAutoInitEnv !== false ? filter_var($dbAutoInitEnv, FILTER_VALIDATE_BOOLEAN) : (APP_ENV !== 'production'));

// Duración máxima de sesión inactiva (en días)
define('SESSION_LIFETIME_DAYS', (int)(getenv('SESSION_LIFETIME_DAYS') ?: 30));

// Credenciales MySQL / MariaDB
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_USER', getenv('DB_USER') ?: 'TU_USUARIO_MYSQL');
define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : 'TU_CONTRASEÑA_MYSQL');
define('DB_NAME', getenv('DB_NAME') ?: 'pkmn_cards_db');

// Puerto WebSocket opcional (solo para ejecución CLI local/VPS con php server.php)
define('WS_PORT', (int)(getenv('WS_PORT') ?: 8080));

// Google OAuth 2.0 Client ID (Google Cloud Console)
define('GOOGLE_CLIENT_ID', getenv('GOOGLE_CLIENT_ID') ?: 'TU_GOOGLE_CLIENT_ID.apps.googleusercontent.com');

// Configuración de zona horaria
date_default_timezone_set('America/Argentina/Buenos_Aires');

/**
 * Emite cabeceras CORS y cabeceras de seguridad HTTP (OWASP)
 */
function send_cors_headers() {
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, OPTIONS, DELETE');
    header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Authorization');
    header('Cross-Origin-Opener-Policy: same-origin-allow-popups');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');

    if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        http_response_code(200);
        exit(0);
    }
}

/**
 * Responde con JSON de forma estandarizada
 */
function send_json($data, $status_code = 200) {
    send_cors_headers();
    http_response_code($status_code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if (!defined('IS_TEST_ENV')) {
        exit(0);
    }
}

/**
 * Obtiene el cuerpo de la petición HTTP deserializado como JSON
 */
function get_json_body() {
    $raw = file_get_contents('php://input');
    if (empty($raw) && !empty($GLOBALS['RAW_INPUT_MOCK'])) {
        $raw = $GLOBALS['RAW_INPUT_MOCK'];
    }
    if (empty($raw)) {
        return !empty($_POST) ? $_POST : [];
    }
    $data = json_decode($raw, true);
    return is_array($data) ? $data : (!empty($_POST) ? $_POST : []);
}

/**
 * Saneamiento OWASP contra XSS en cadenas recibidas por input
 */
function sanitize_string($str) {
    if ($str === null) return '';
    return htmlspecialchars(trim((string)$str), ENT_QUOTES, 'UTF-8');
}
