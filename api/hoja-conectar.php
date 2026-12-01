<?php
// Uso único (2026-12-01): conecta el quiz con la hoja de la Community (Google Sheets, pestaña Quiz).
// Lo llama el Apps Script de la hoja (prepararUnaVez) con el token de un solo uso. Hace tres cosas:
// 1. Guarda la URL de la hoja y su clave en privado/vivo-food-hoja.php (fuera de public_html).
// 2. Devuelve las personas que ya hicieron el quiz (del respaldo CSV, sin correos de prueba) para que la
//    hoja las escriba de una vez.
// 3. Vacía la cola pendientes-hoja.jsonl (lo que tenía ya va en el punto 2) y deja el candado.
// Después se quita del servidor.
declare(strict_types=1);
define('VIVO_FOOD_PRUEBAS', true);
require __DIR__ . '/lista.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
const HUELLA = '25544c8c2b6faab2d4fd94cf78418e0a4fa6d483e31f5708d342d4bdea1e6055';
if (!hash_equals(HUELLA, hash('sha256', (string)($_GET['t'] ?? '')))) { http_response_code(404); exit; }
$cfg = cargarConfig();
$dir = $cfg['_dir'] ?? '';
if ($dir === '') responder(500, ['ok' => false, 'error' => 'sin privado']);
$candado = $dir . '/hoja-conectar-2026-12-01.hecho';
if (is_file($candado)) responder(409, ['ok' => false, 'error' => 'ya corrió']);
$d = json_decode(file_get_contents('php://input') ?: '', true) ?: [];
$url = (string)($d['url'] ?? ''); $clave = (string)($d['clave'] ?? '');
if (!preg_match('~^https://script\.google\.com/macros/s/[A-Za-z0-9_-]+/exec$~', $url)) responder(400, ['ok' => false, 'error' => 'url']);
if (!preg_match('/^[A-Za-z0-9]{32,128}$/', $clave)) responder(400, ['ok' => false, 'error' => 'clave']);

$ruta = $dir . '/vivo-food-hoja.php';
$php = "<?php\n// Hoja de la Community: lo escribió hoja-conectar.php el " . date('c') . ". No va al repo.\nreturn " .
       var_export(['url' => $url, 'clave' => $clave], true) . ";\n";
if (file_put_contents($ruta, $php, LOCK_EX) === false) responder(500, ['ok' => false, 'error' => 'guardar']);
@chmod($ruta, 0600);

$registros = []; $pruebas = 0;
$csv = $dir . '/lista-vivo-food.csv';
if (is_file($csv) && ($f = fopen($csv, 'r'))) {
    while (($fila = fgetcsv($f, 0, ',', '"', '\\')) !== false) {
        if (count($fila) < 13 || !filter_var($fila[1] ?? '', FILTER_VALIDATE_EMAIL)) continue;
        if (esPrueba($fila[1])) { $pruebas++; continue; }
        $registros[] = registroHoja($fila);
    }
    fclose($f);
}
$cola = $dir . '/pendientes-hoja.jsonl';
if (is_file($cola)) file_put_contents($cola, '', LOCK_EX);
file_put_contents($candado, date('c'));
responder(200, ['ok' => true, 'registros' => $registros, 'pruebas_fuera' => $pruebas]);
