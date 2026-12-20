<?php
// C:\xampp\htdocs\poketcg\api\leaderboard.php
// Endpoints para Clasificación Casual, Clasificación Competitiva (Ranked) y Estadísticas

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/auth.php';

send_cors_headers();

$reqUri = $_SERVER['REQUEST_URI'];
$uri = parse_url($reqUri, PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'];
$currentUser = get_current_user_from_token();

$type = isset($_GET['type']) ? $_GET['type'] : '';

// 1. GET /api/ranked/stats
if ($method === 'GET' && ($type === 'stats' || strpos($reqUri, 'ranked/stats') !== false)) {
    if (!$currentUser) send_json(['error' => 'Unauthorized'], 401);
    $stats = DB::findUserById($currentUser['id']);
    send_json($stats);
}

// 2. GET /api/ranked/leaderboard (Ranked)
if ($method === 'GET' && ($type === 'ranked' || strpos($reqUri, 'ranked/leaderboard') !== false)) {
    $category = isset($_GET['category']) ? $_GET['category'] : 'all';
    $level = isset($_GET['level']) ? $_GET['level'] : 'all';

    $leaderboard = DB::getRankedLeaderboard($category, $level);
    $summary = DB::getRankedStatsSummary();

    $personal = null;
    if ($currentUser) {
        $fullLeaderboard = DB::getRankedLeaderboard('all', 'all');
        $posIndex = -1;
        foreach ($fullLeaderboard as $idx => $player) {
            if ($player['id'] === $currentUser['id']) {
                $posIndex = $idx;
                break;
            }
        }

        $userStats = DB::findUserById($currentUser['id']);
        $rWins = DB::query(
            "SELECT COUNT(*) as count FROM battles WHERE user_id = ? AND result = 'won' AND is_ranked = 1",
            [$currentUser['id']]
        );

        $personal = [
            'position' => ($posIndex !== -1) ? ($posIndex + 1) : 0,
            'victories' => !empty($rWins) ? (int)$rWins[0]['count'] : 0,
            'ranked_category' => $userStats ? $userStats['ranked_category'] : 'Principiante',
            'ranked_level' => $userStats ? (int)$userStats['ranked_level'] : 1
        ];
    }

    send_json(['leaderboard' => $leaderboard, 'summary' => $summary, 'personal' => $personal]);
}

// 3. GET /api/leaderboard (Casual)
if ($method === 'GET') {
    $leaderboard = DB::getLeaderboard();
    $personal = null;
    if ($currentUser) {
        $personal = DB::getUserLeaderboardPosition($currentUser['id']);
    }
    send_json(['leaderboard' => $leaderboard, 'personal' => $personal]);
}

send_json(['error' => 'Endpoint not found'], 404);
