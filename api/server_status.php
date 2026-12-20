<?php
// C:\xampp\htdocs\poketcg\api\server_status.php
// Endpoints de estado del servidor en vivo y últimas batallas para las noticias del menú

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';

send_cors_headers();

$reqUri = $_SERVER['REQUEST_URI'];
$uri = parse_url($reqUri, PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'];

$action = isset($_GET['action']) ? $_GET['action'] : '';

// 1. GET /api/server-status
if ($method === 'GET' && ($action === 'status' || strpos($reqUri, 'server-status') !== false || strpos($reqUri, 'server_status.php') !== false) && $action !== 'recent') {
    // Consultar sesiones activas en los últimos 2 minutos
    $rows = DB::query("SELECT COUNT(DISTINCT user_id) as count FROM sessions WHERE last_active >= NOW() - INTERVAL 2 MINUTE");
    $onlineCount = !empty($rows) ? (int)$rows[0]['count'] : 0;
    $normalQ = DB::query("SELECT COUNT(*) as count FROM online_queues WHERE queue_type = 'normal'");
    $rankedQ = DB::query("SELECT COUNT(*) as count FROM online_queues WHERE queue_type = 'ranked'");
    $inQueue = !empty($normalQ) ? (int)$normalQ[0]['count'] : 0;
    $inRankedQueue = !empty($rankedQ) ? (int)$rankedQ[0]['count'] : 0;

    send_json([
        'onlinePlayers' => max(1, $onlineCount),
        'inQueue' => $inQueue,
        'inRankedQueue' => $inRankedQueue
    ]);
}

// 2. GET /api/recent-battles
if ($method === 'GET' && ($action === 'recent' || strpos($uri, 'recent-battles') !== false)) {
    $type = isset($_GET['type']) ? $_GET['type'] : 'normal';
    $isRankedVal = ($type === 'ranked') ? 1 : 0;

    $rows = DB::query("
        SELECT u.name as winner_name, b.opponent_name as loser_name, b.created_at,
          b.is_ranked, b.user_category as winner_category, b.user_level as winner_level,
          b.opponent_category as loser_category, b.opponent_level as loser_level
        FROM battles b 
        JOIN users u ON b.user_id = u.id 
        WHERE b.result = 'won' AND b.is_ranked = ?
        ORDER BY b.created_at DESC 
        LIMIT 5
    ", [$isRankedVal]);

    send_json($rows);
}

send_json(['error' => 'Endpoint not found'], 404);
