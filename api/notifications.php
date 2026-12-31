<?php
require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/jwt.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$pdo = getPDO();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

function respond($data, $code = 200) {
    http_response_code($code);
    echo json_encode($data);
    exit;
}

function require_auth() {
    $token = null;
    if (function_exists('apache_request_headers')) {
        $headers = apache_request_headers();
        $token = $headers['Authorization'] ?? $headers['authorization'] ?? null;
    }
    if (!$token && isset($_SERVER['HTTP_AUTHORIZATION'])) {
        $token = $_SERVER['HTTP_AUTHORIZATION'];
    }
    if ($token && preg_match('/Bearer\s(\S+)/', $token, $matches)) {
        $payload = jwt_decode($matches[1]);
        if ($payload) return $payload;
    }
    respond(['error' => 'No autorizado'], 401);
}

try {
    $auth = require_auth();
    $userIdFromToken = (int)($auth['id'] ?? 0);

    // --- LISTAR NOTIFICACIONES ---
    if ($method === 'GET') {
        // Obtenemos el user_id de la URL o usamos el del token
        $userId = (int)($_GET['user_id'] ?? $userIdFromToken);
        if ($userId <= 0) respond(['error' => 'ID no válido'], 400);

        $stmt = $pdo->prepare("SELECT * FROM notificaciones WHERE id_usuario = ? ORDER BY fecha DESC LIMIT 30");
        $stmt->execute([$userId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as &$r) {
            $r['id_notificacion'] = (int)$r['id_notificacion'];
            $r['id_usuario'] = (int)$r['id_usuario'];
            $r['leida'] = (int)$r['leida'];
        }
        respond($rows);
    }

    // --- MARCAR COMO LEÍDA ---
    if ($method === 'POST' && $action === 'mark_read') {
        $id = (int)($_GET['id'] ?? 0);
        $stmt = $pdo->prepare("UPDATE notificaciones SET leida = 1 WHERE id_notificacion = ?");
        $stmt->execute([$id]);
        respond(['message' => 'OK']);
    }

    // --- ELIMINAR NOTIFICACIÓN ---
    if ($method === 'DELETE') {
        $id = (int)($_GET['id'] ?? 0);
        $stmt = $pdo->prepare("DELETE FROM notificaciones WHERE id_notificacion = ?");
        $stmt->execute([$id]);
        respond(['message' => 'OK']);
    }

} catch (Exception $e) {
    respond(['error' => $e->getMessage()], 500);
}