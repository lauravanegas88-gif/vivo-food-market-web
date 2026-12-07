<?php
// Lectura del embudo del quiz (lo que suma api/paso.php), solo números. Solo le contesta al servidor de la oficina.
// ?dias=N (1..90, por defecto 14). Lo lee scripts/vivo-embudo.sh de la oficina.
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');

const PERMITIDAS = ['2.24.194.177'];   // el VPS de la oficina (como conteo/)
function fin(int $estado, array $cuerpo): void { http_response_code($estado); echo json_encode($cuerpo, JSON_UNESCAPED_UNICODE); exit; }
if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', PERMITIDAS, true)) fin(403, ['ok' => false]);

$privado = '';
$dir = __DIR__;
for ($n = 0; $n < 5 && $privado === ''; $n++) { $dir = dirname($dir); if (is_dir("$dir/privado")) $privado = "$dir/privado"; }
if ($privado === '') fin(500, ['ok' => false]);

$dias = max(1, min(90, (int)($_GET['dias'] ?? 14)));
$zona = new DateTimeZone('America/Bogota');
$salida = [];
for ($k = $dias - 1; $k >= 0; $k--) {
    $fecha = (new DateTime("-$k days", $zona))->format('Y-m-d');
    $ruta = "$privado/embudo/$fecha.json";
    $d = is_file($ruta) ? json_decode((string)file_get_contents($ruta), true) : null;
    $salida[$fecha] = is_array($d) ? ($d['pasos'] ?? []) : [];
}
fin(200, ['ok' => true, 'dias' => $salida]);
