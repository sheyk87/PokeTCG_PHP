<?php
// C:\xampp\htdocs\poketcg\api\history.php
// Endpoint de historial de batallas del usuario

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/auth.php';

send_cors_headers();

$currentUser = get_current_user_from_token();
if (!$currentUser) {
    send_json(['error' => 'Unauthorized'], 401);
}

$history = DB::getUserBattleHistory($currentUser['id']);
send_json($history);
