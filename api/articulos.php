<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Content-Type: application/json; charset=UTF-8");

require_once 'conexion.php'; 
$conn = getPDO(); 

if (!$conn) {
    echo json_encode(["error" => "No se pudo conectar a la base de datos"]);
    exit;
}

function eliminarCarpeta($dir) {
    if (!is_dir($dir)) return;
    $files = array_diff(scandir($dir), array('.', '..'));
    foreach ($files as $file) {
        (is_dir("$dir/$file")) ? eliminarCarpeta("$dir/$file") : unlink("$dir/$file");
    }
    return rmdir($dir);
}

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';
$id = $_GET['id'] ?? null;
$upload_base = "uploads/articulos/";

if ($method == 'GET') {
    $stmt = $conn->prepare("SELECT * FROM articulos");
    $stmt->execute();
    $articulos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($articulos as &$a) {
        $a['id_articulo'] = (int)$a['id_articulo'];
        $a['precio'] = (float)$a['precio'];
        $a['stock'] = (int)$a['stock'];
        $a['fotos_adicionales'] = json_decode($a['fotos_adicionales'] ?? '[]');
    }
    echo json_encode($articulos);

} elseif ($method == 'POST') {
    try {
        $nombre = $_POST['nombre'] ?? '';
        $desc = $_POST['descripcion'] ?? '';
        $precio = (float)($_POST['precio'] ?? 0);
        $stock = (int)($_POST['stock'] ?? 0);
        $categoria = $_POST['categoria'] ?? 'Articulo';
        
        if ($action == 'update' && $id) {
            $article_id = $id;
            $fotos_mantener = json_decode($_POST['fotos_existentes'] ?? '[]', true);
            $foto_principal = $_POST['foto_url_actual'] ?? '';
        } else {
            $stmt = $conn->prepare("INSERT INTO articulos (nombre, descripcion, precio, stock, categoria) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$nombre, $desc, $precio, $stock, $categoria]);
            $article_id = $conn->lastInsertId();
            $fotos_mantener = [];
            $foto_principal = '';
        }

        $article_dir = $upload_base . $article_id . "/";
        if (!is_dir($article_dir)) mkdir($article_dir, 0777, true);

        // Subir fotos adicionales
        $nuevas_fotos = [];
        if (isset($_FILES['fotos_adicionales'])) {
            foreach ($_FILES['fotos_adicionales']['tmp_name'] as $k => $tmp) {
                if ($_FILES['fotos_adicionales']['error'][$k] === UPLOAD_ERR_OK) {
                    $filename = "img_" . uniqid() . "." . pathinfo($_FILES['fotos_adicionales']['name'][$k], PATHINFO_EXTENSION);
                    if (move_uploaded_file($tmp, $article_dir . $filename)) {
                        $nuevas_fotos[] = $article_dir . $filename;
                    }
                }
            }
        }

        $todas_adicionales = array_merge($fotos_mantener, $nuevas_fotos);

        // Si no hay foto principal, usar la primera de la lista
        if (empty($foto_principal) && !empty($todas_adicionales)) {
            $foto_principal = $todas_adicionales[0];
        }

        $stmt = $conn->prepare("UPDATE articulos SET nombre=?, descripcion=?, precio=?, stock=?, categoria=?, foto_url=?, fotos_adicionales=? WHERE id_articulo=?");
        $stmt->execute([$nombre, $desc, $precio, $stock, $categoria, $foto_principal, json_encode($todas_adicionales), $article_id]);
        
        echo json_encode(["status" => "success", "id" => $article_id]);

    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(["error" => $e->getMessage()]);
    }
} elseif ($method == 'DELETE' && $id) {
    $stmt = $conn->prepare("DELETE FROM articulos WHERE id_articulo = ?");
    $stmt->execute([$id]);
    eliminarCarpeta($upload_base . $id);
    echo json_encode(["message" => "Eliminado"]);
}