<?php
require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/jwt.php';

// Configuración de cabeceras CORS
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$pdo = getPDO();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

/**
 * Envía una respuesta JSON y termina el script.
 */
function respond($data, $code = 200) {
    http_response_code($code);
    echo json_encode($data);
    exit;
}

/**
 * Valida el token JWT enviado en la cabecera Authorization o por GET (para descargas).
 */
function require_auth() {
    $token = $_GET['token'] ?? null;
    if (!$token && function_exists('apache_request_headers')) {
        $headers = apache_request_headers();
        $token = $headers['Authorization'] ?? $headers['authorization'] ?? null;
    }
    if (!$token && isset($_SERVER['HTTP_AUTHORIZATION'])) {
        $token = $_SERVER['HTTP_AUTHORIZATION'];
    }
    
    if ($token && preg_match('/(?:Bearer\s)?(\S+)/', $token, $matches)) {
        $payload = jwt_decode($matches[1]);
        if ($payload) return $payload;
    }
    respond(['error' => 'No autorizado'], 401);
}

/**
 * Calcula la edad a partir de la fecha de nacimiento.
 */
function calcularEdad($fecha_nacimiento) {
    if (!$fecha_nacimiento || $fecha_nacimiento == '0000-00-00') return null;
    try {
        $cumple = new DateTime($fecha_nacimiento);
        $hoy = new DateTime();
        return $hoy->diff($cumple)->y;
    } catch (Exception $e) {
        return null;
    }
}

/**
 * Envío de correos electrónicos.
 */
function enviarCorreo($to, $subject, $message) {
    if (empty($to)) return false;
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/plain;charset=UTF-8" . "\r\n";
    $headers .= "From: Energym Admin <admin@energym.com>" . "\r\n";
    return mail($to, $subject, $message, $headers);
}

/**
 * Elimina un directorio y todo su contenido de forma recursiva.
 */
function eliminarDirectorio($dir) {
    if (!is_dir($dir)) return;
    $files = array_diff(scandir($dir), ['.', '..']);
    foreach ($files as $file) {
        (is_dir("$dir/$file")) ? eliminarDirectorio("$dir/$file") : unlink("$dir/$file");
    }
    return rmdir($dir);
}

$input = json_decode(file_get_contents('php://input'), true) ?? [];

try {
    // --- LOGIN ---
    if ($method === 'POST' && $action === 'login') {
        $loginInput = trim($input['email'] ?? '');
        $stmt = $pdo->prepare('SELECT * FROM usuarios WHERE email = ? OR wa_num = ? OR id_usuario = ? LIMIT 1');
        $stmt->execute([$loginInput, $loginInput, (int)$loginInput]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$user || !password_verify($input['password'] ?? '', $user['contrasena_hash'])) {
            respond(['error' => 'Credenciales inválidas'], 401);
        }
        
        $token = jwt_encode(['id' => $user['id_usuario']], 3600 * 24);
        unset($user['contrasena_hash']);
        
        $user['id_usuario'] = (int)$user['id_usuario'];
        $user['dias_suscripcion'] = (int)$user['dias_suscripcion'];
        $user['record_peso'] = (float)$user['record_peso'];
        $user['record_tiempo'] = (int)$user['record_tiempo'];
        $user['premio_constancia'] = (int)$user['premio_constancia'];
        $user['premio_fuerza'] = (int)$user['premio_fuerza'];
        $user['premio_determinacion'] = (int)$user['premio_determinacion'];
        $user['salon_fama'] = (int)($user['salon_fama'] ?? 0);
        $user['edad'] = calcularEdad($user['fecha_nacimiento']) ?? (int)$user['edad'];
        
        respond(['token' => $token, 'user' => $user]);
    }

    // --- LISTAR USUARIOS ---
    if ($method === 'GET' && $action === '') {
        require_auth();
        $stmt = $pdo->query('SELECT * FROM usuarios ORDER BY id_usuario DESC');
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($users as &$u) {
            unset($u['contrasena_hash']);
            $u['id_usuario'] = (int)$u['id_usuario'];
            $u['dias_suscripcion'] = (int)$u['dias_suscripcion'];
            $u['record_peso'] = (float)$u['record_peso'];
            $u['record_tiempo'] = (int)$u['record_tiempo'];
            $u['premio_constancia'] = (int)$u['premio_constancia'];
            $u['premio_fuerza'] = (int)$u['premio_fuerza'];
            $u['premio_determinacion'] = (int)$u['premio_determinacion'];
            $u['salon_fama'] = (int)($u['salon_fama'] ?? 0);
            $u['edad'] = calcularEdad($u['fecha_nacimiento']) ?? (int)$u['edad'];
        }
        respond($users);
    }

    // --- EXPORTAR USUARIOS (CSV para Excel) ---
    if ($method === 'GET' && $action === 'export') {
        require_auth();
        $stmt = $pdo->query('SELECT * FROM usuarios ORDER BY nombre_completo ASC');
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=reporte_usuarios.csv');

        $output = fopen('php://output', 'w');
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF)); // BOM UTF-8 para Excel
        
        fputcsv($output, ['Nombre', 'Fecha de Registro', 'Peso (kg)', 'Altura (cm)', 'Correo', 'Días Suscripción']);

        foreach ($users as $u) {
            fputcsv($output, [
                $u['nombre_completo'],
                $u['fecha_registro'],
                $u['peso'],
                $u['altura'],                
                $u['email'],
                $u['dias_suscripcion']
            ]);
        }
        fclose($output);
        exit;
    }

    // --- OBTENER GALERÍA DE FOTOS ---
    if ($method === 'GET' && $action === 'get_user_photos') {
        require_auth();
        $id = (int)$_GET['id'];
        $stmt = $pdo->prepare("SELECT nombre_completo FROM usuarios WHERE id_usuario = ?");
        $stmt->execute([$id]);
        $name = $stmt->fetchColumn();
        $nombre_clean = preg_replace('/[^A-Za-z0-9]/', '', $name);
        $dir = __DIR__ . '/perfiles/' . $id . '_' . $nombre_clean . '/';
        $photos = [];
        if (is_dir($dir)) {
            foreach (scandir($dir) as $file) {
                if ($file !== '.' && $file !== '..') {
                    $photos[] = 'perfiles/' . $id . '_' . $nombre_clean . '/' . $file;
                }
            }
        }
        respond($photos);
    }

    // --- REGISTRO ---
    if ($method === 'POST' && $action === 'register') {
        $hash = password_hash($input['password'] ?? '', PASSWORD_DEFAULT);
        $sql = 'INSERT INTO usuarios (nombre_completo, email, contrasena_hash, rol, peso, altura, fecha_nacimiento, genero) VALUES (?, ?, ?, ?, ?, ?, ?, ?)';
        $pdo->prepare($sql)->execute([
            $input['nombre_completo'] ?? '', 
            $input['email'] ?? '', 
            $hash, 
            $input['rol'] ?? 'normal', 
            $input['peso'] ?? '0', 
            $input['altura'] ?? '0', 
            $input['fecha_nacimiento'] ?? '2000-01-01', 
            $input['genero'] ?? 'Masculino'
        ]);
        
        $newId = $pdo->lastInsertId();
        $nombre = $input['nombre_completo'] ?? 'Atleta';
        $email = $input['email'] ?? '';

        $pdo->prepare("INSERT INTO notificaciones (id_usuario, titulo, mensaje) VALUES (?, '¡Bienvenido!', 'Hola $nombre, ¡bienvenido a Energym!')")
            ->execute([$newId]);

        enviarCorreo($email, "Bienvenido a Energym", "Hola $nombre,\n\nTu cuenta ha sido creada. ¡A darle con todo!");
        respond(['message' => 'Usuario registrado correctamente']);
    }

    // --- ACTUALIZACIÓN (ADMIN y PERFIL) ---
    if ($method === 'POST' && $action === 'update') {
        require_auth();
        $id = (int)$_GET['id'];
        
        $stmtCur = $pdo->prepare("SELECT * FROM usuarios WHERE id_usuario = ?");
        $stmtCur->execute([$id]);
        $curr = $stmtCur->fetch(PDO::FETCH_ASSOC);
        if (!$curr) respond(['error' => 'Usuario no encontrado'], 404);

        $nombre = $_POST['nombre_completo'] ?? $curr['nombre_completo'];
        $genero = $_POST['genero'] ?? $curr['genero'];
        $rol = $_POST['rol'] ?? $curr['rol']; 
        $emailUser = $curr['email'];

        $foto_url = $_POST['foto_url_actual'] ?? $curr['foto_url'];
        if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
            $nombre_clean = preg_replace('/[^A-Za-z0-9]/', '', $nombre);
            $dirName = $id . '_' . $nombre_clean;
            $uploadDir = __DIR__ . '/perfiles/' . $dirName . '/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
            $ext = pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION);
            $filename = 'profile_' . time() . '.' . $ext;
            if (move_uploaded_file($_FILES['foto']['tmp_name'], $uploadDir . $filename)) {
                $foto_url = 'perfiles/' . $dirName . '/' . $filename;
            }
        }

        $dias_nuevos = isset($_POST['dias_suscripcion']) ? (int)$_POST['dias_suscripcion'] : (int)$curr['dias_suscripcion'];
        $diff = $dias_nuevos - (int)$curr['dias_suscripcion'];
        if ($diff > 0) {
            $admin = $_POST['admin_name'] ?? 'Admin';
            // Intentar añadir la columna por si no existe
            try { $pdo->exec("ALTER TABLE historial_suscripciones ADD COLUMN dias_totales INT DEFAULT 0 AFTER dias_agregados"); } catch (Exception $e) {}

            $pdo->prepare("INSERT INTO historial_suscripciones (id_usuario, nombre_admin, dias_agregados, dias_totales) VALUES (?, ?, ?, ?)")
                ->execute([$id, $admin, $diff, $dias_nuevos]);
            $pdo->prepare("INSERT INTO notificaciones (id_usuario, titulo, mensaje) VALUES (?, 'Suscripción Actualizada', ?)")
                ->execute([$id, "Se han añadido $diff días por $admin."]);
            enviarCorreo($emailUser, "Suscripción Actualizada", "Se han añadido $diff días.");
        }

        $peso = $_POST['peso'] ?? $curr['peso'];
        $altura = $_POST['altura'] ?? $curr['altura'];
        if ($peso != $curr['peso'] || $altura != $curr['altura']) {
            $w = (float)$peso; $h = (float)$altura / 100;
            $imc = ($h > 0) ? $w / ($h * $h) : 0;
            $age = calcularEdad($_POST['fecha_nacimiento'] ?? $curr['fecha_nacimiento']) ?? 25;
            $sex = ($genero == "Masculino") ? 1 : 0;
            $grasa = (1.20 * $imc) + (0.23 * $age) - (10.8 * $sex) - 5.4;
            $musculo = $w - ($w * ($grasa / 100));
            $pdo->prepare("INSERT INTO historial_salud (id_usuario, peso, altura, imc, grasa, musculo) VALUES (?, ?, ?, ?, ?, ?)")
                ->execute([$id, $w, (float)$altura, $imc, $grasa, $musculo]);
        }

        $premios_keys = ['premio_constancia', 'premio_fuerza', 'premio_determinacion'];
        foreach ($premios_keys as $key) {
            if (isset($_POST[$key]) && (int)$_POST[$key] == 1) {
                $pdo->prepare("UPDATE usuarios SET $key = 0, fecha_$key = NULL WHERE genero = ? AND id_usuario != ?")->execute([$genero, $id]);
                if ((int)$curr[$key] == 0) {
                    $pdo->prepare("INSERT INTO notificaciones (id_usuario, titulo, mensaje) VALUES (?, '¡Nuevo Logro!', 'Reconocimiento en el Salón de la Fama.')")->execute([$id]);
                }
            }
        }

        $today = date('Y-m-d');
        $sql = "UPDATE usuarios SET nombre_completo=?, peso=?, altura=?, genero=?, fecha_nacimiento=?, rol=?, 
                fb_url=?, ig_url=?, tk_url=?, wa_num=?, foto_url=?, dias_suscripcion=?, 
                record_peso=?, record_tiempo=?, premio_constancia=?, premio_fuerza=?, premio_determinacion=?,
                fecha_premio_constancia = CASE WHEN premio_constancia=0 AND ?=1 THEN '$today' ELSE fecha_premio_constancia END,
                fecha_premio_fuerza = CASE WHEN premio_fuerza=0 AND ?=1 THEN '$today' ELSE fecha_premio_fuerza END,
                fecha_premio_determinacion = CASE WHEN premio_determinacion=0 AND ?=1 THEN '$today' ELSE fecha_premio_determinacion END";
        
        $p_c = isset($_POST['premio_constancia']) ? (int)$_POST['premio_constancia'] : (int)$curr['premio_constancia'];
        $p_f = isset($_POST['premio_fuerza']) ? (int)$_POST['premio_fuerza'] : (int)$curr['premio_fuerza'];
        $p_d = isset($_POST['premio_determinacion']) ? (int)$_POST['premio_determinacion'] : (int)$curr['premio_determinacion'];

        $params = [
            $nombre, $peso, $altura, $genero, $_POST['fecha_nacimiento'] ?? $curr['fecha_nacimiento'], $rol,
            $_POST['fb_url'] ?? $curr['fb_url'], $_POST['ig_url'] ?? $curr['ig_url'], $_POST['tk_url'] ?? $curr['tk_url'], $_POST['wa_num'] ?? $curr['wa_num'],
            $foto_url, $dias_nuevos, $_POST['record_peso'] ?? $curr['record_peso'], $_POST['record_tiempo'] ?? $curr['record_tiempo'], 
            $p_c, $p_f, $p_d, $p_c, $p_f, $p_d
        ];

        if (!empty($_POST['password'])) {
            $sql .= ", contrasena_hash=?";
            $params[] = password_hash($_POST['password'], PASSWORD_DEFAULT);
        }
        $sql .= " WHERE id_usuario=?";
        $params[] = $id;
        
        $pdo->prepare($sql)->execute($params);
        respond(['message' => 'OK', 'foto_url' => $foto_url]);
    }

    // --- DECREMENTO DIARIO ÚNICO ---
    if ($method === 'POST' && $action === 'decrement_subs') {
        require_auth();
        $today = date('Y-m-d');
        $stmt = $pdo->prepare("SELECT valor FROM sistema WHERE clave = 'ultima_resta_diaria'");
        $stmt->execute();
        if ($stmt->fetchColumn() !== $today) {
            $pdo->exec("UPDATE usuarios SET dias_suscripcion = GREATEST(0, dias_suscripcion - 1) WHERE rol = 'normal' AND dias_suscripcion > 0");
            $pdo->prepare("UPDATE sistema SET valor = ? WHERE clave = 'ultima_resta_diaria'")->execute([$today]);
            
            $stmt = $pdo->query("SELECT id_usuario, dias_suscripcion FROM usuarios WHERE rol = 'normal' AND dias_suscripcion <= 3");
            while ($u = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $d = (int)$u['dias_suscripcion'];
                $tit = ($d == 0) ? "Suscripción Vencida ⚠️" : "Aviso de Suscripción ⏳";
                $msg = ($d == 0) ? "Tu suscripción ha vencido hoy." : "Te quedan solo $d días.";
                $pdo->prepare("INSERT INTO notificaciones (id_usuario, titulo, mensaje) VALUES (?, ?, ?)")->execute([$u['id_usuario'], $tit, $msg]);
            }
        }
        respond(['message' => 'OK']);
    }

    // --- HISTORIAL DE RECARGAS ---
    if ($method === 'GET' && $action === 'get_history') {
        require_auth();
        // Asegurar que la columna existe
        try { $pdo->exec("ALTER TABLE historial_suscripciones ADD COLUMN dias_totales INT DEFAULT 0"); } catch (Exception $e) {}

        $sql = "SELECT h.*, u.nombre_completo as nombre_usuario FROM historial_suscripciones h JOIN usuarios u ON h.id_usuario = u.id_usuario ORDER BY h.id_historial DESC LIMIT 20";
        $history = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        foreach ($history as &$h) {
            $h['id_historial'] = (int)$h['id_historial'];
            $h['dias_agregados'] = (int)$h['dias_agregados'];
            $h['dias_totales'] = (int)($h['dias_totales'] ?? 0);
        }
        respond($history);
    }

    // --- HISTORIAL SALUD ---
    if ($method === 'GET' && $action === 'get_health_history') {
        require_auth();
        $id_u = (int)($_GET['user_id'] ?? 0);
        $stmt = $pdo->prepare("SELECT * FROM (SELECT * FROM historial_salud WHERE id_usuario = ? ORDER BY fecha DESC LIMIT 15) AS sub ORDER BY sub.fecha ASC");
        $stmt->execute([$id_u]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach($rows as &$r) {
            $r['id_registro'] = (int)$r['id_registro'];
            $r['peso'] = (float)$r['peso']; $r['altura'] = (float)$r['altura'];
            $r['imc'] = (float)$r['imc']; $r['grasa'] = (float)$r['grasa']; $r['musculo'] = (float)$r['musculo'];
        }
        respond($rows);
    }

    // --- REGISTRAR ENTRENAMIENTO ---
    if ($method === 'POST' && $action === 'save_training') {
        try {
            require_auth();

            $raw_input = file_get_contents('php://input');
            $decoded = json_decode($raw_input, true);
            if (!$decoded) {
                respond(['error' => 'JSON inválido: ' . $raw_input], 400);
            }

            // Asegurar que la tabla existe
            $pdo->exec("CREATE TABLE IF NOT EXISTS historial_entrenamiento (
                id_entrenamiento INT AUTO_INCREMENT PRIMARY KEY,
                id_usuario INT NOT NULL,
                musculo VARCHAR(50) NOT NULL,
                fecha DATETIME DEFAULT CURRENT_TIMESTAMP
            )");

            $musculo = $decoded['musculo'] ?? 'General';
            $id_u = (int)($decoded['user_id'] ?? 0);

            if ($id_u <= 0) {
                respond(['error' => 'ID de usuario inválido. JSON: ' . $raw_input], 400);
            }

            $stmt = $pdo->prepare("INSERT INTO historial_entrenamiento (id_usuario, musculo) VALUES (?, ?)");
            $stmt->execute([$id_u, $musculo]);

            respond(['message' => 'Entrenamiento registrado']);
        } catch (Throwable $t) {
            respond(['error' => $t->getMessage()], 500);
        }
    }

    // --- OBTENER HISTORIAL ENTRENAMIENTO ---
    if ($method === 'GET' && $action === 'get_training_history') {
        require_auth();
        $id_u = (int)($_GET['user_id'] ?? 0);

        if ($id_u <= 0) respond([], 200);

        // Asegurar que la tabla existe por si acaso
        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS historial_entrenamiento (
                id_entrenamiento INT AUTO_INCREMENT PRIMARY KEY,
                id_usuario INT NOT NULL,
                musculo VARCHAR(50) NOT NULL,
                fecha DATETIME DEFAULT CURRENT_TIMESTAMP
            )");
        } catch (Exception $e) {}

        $stmt = $pdo->prepare("SELECT * FROM historial_entrenamiento WHERE id_usuario = ? ORDER BY fecha DESC LIMIT 10");
        $stmt->execute([$id_u]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach($rows as &$r) {
            $r['id_entrenamiento'] = (int)$r['id_entrenamiento'];
        }
        respond($rows);
    }

    // --- ELIMINAR USUARIO ---
    if ($method === 'DELETE') {
        require_auth();
        $id = (int)$_GET['id'];
        $stmt = $pdo->prepare("SELECT nombre_completo FROM usuarios WHERE id_usuario = ?");
        $stmt->execute([$id]);
        $name = $stmt->fetchColumn();

        if ($name) {
            $nombre_clean = preg_replace('/[^A-Za-z0-9]/', '', $name);
            $dir = __DIR__ . '/perfiles/' . $id . '_' . $nombre_clean;
            eliminarDirectorio($dir);
        }

        $pdo->prepare('DELETE FROM usuarios WHERE id_usuario = ?')->execute([$id]);
        respond(['message' => 'OK']);
    }

} catch (Exception $e) {
    error_log("Error en Energym API: " . $e->getMessage());
    respond(['error' => $e->getMessage()], 500);
}