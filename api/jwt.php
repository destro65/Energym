<?php
// SECRET: en producción muévelo a .env y usa una clave fuerte
const JWT_SECRET = 'cambia_esta_clave_por_una_muy_larga_y_segura';

function base64url_encode($data) {
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}
function base64url_decode($data) {
    $pad = 4 - (strlen($data) % 4);
    if ($pad < 4) $data .= str_repeat('=', $pad);
    return base64_decode(strtr($data, '-_', '+/'));
}

function jwt_encode(array $payload, $exp_seconds = 3600) {
    $header = ['alg' => 'HS256', 'typ' => 'JWT'];
    $payload['iat'] = time();
    $payload['exp'] = time() + $exp_seconds;

    $segments = [];
    $segments[] = base64url_encode(json_encode($header));
    $segments[] = base64url_encode(json_encode($payload));
    $signing_input = implode('.', $segments);
    $signature = hash_hmac('sha256', $signing_input, JWT_SECRET, true);
    $segments[] = base64url_encode($signature);
    return implode('.', $segments);
}

function jwt_decode($jwt) {
    $parts = explode('.', $jwt);
    if (count($parts) !== 3) return false;
    list($headb64, $bodyb64, $sigb64) = $parts;
    $header = json_decode(base64url_decode($headb64), true);
    $payload = json_decode(base64url_decode($bodyb64), true);
    $signature = base64url_decode($sigb64);
    $valid = hash_hmac('sha256', "$headb64.$bodyb64", JWT_SECRET, true);
    if (!hash_equals($valid, $signature)) return false;
    if (isset($payload['exp']) && time() > $payload['exp']) return false;
    return $payload;
}

// Pasos para probar el login:

// 1) (Opcional) Si no conoces la contraseña actual, crea una nueva hash con PHP y actualiza la fila id_usuario = 1:
// - Generar hash desde Windows (usa la ruta a php.exe de XAMPP):
// ```powershell
// # ejecuta en PowerShell o CMD
//  -r "echo password_hash('secreto', PASSWORD_DEFAULT);"
// ```