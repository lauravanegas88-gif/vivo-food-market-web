<?php
// Uso único (2026-11-26): pasa el quiz nuevo de /food-market-nuevo/ a /food-market/ y hace que la raíz
// de vivolive.co lleve al quiz (antes daba 403). Antes de copiar, respalda lo viejo en privado/ (fuera de
// public_html). Pide un token (aquí solo va su huella) y corre una sola vez. Se borra en el commit siguiente.
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
const HUELLA = 'f874c7810a09a68b6b2db3b0b86d1d60042bd0fd03f830c1208d1bf02946df9f';
if (!hash_equals(HUELLA, hash('sha256', (string)($_GET['t'] ?? '')))) { http_response_code(404); exit; }

$nuevo   = dirname(__DIR__);                 // public_html/food-market-nuevo
$publico = dirname($nuevo);                  // public_html
$privado = dirname($publico) . '/privado';   // domains/vivolive.co/privado
$viejo   = $publico . '/food-market';
$candado = $privado . '/publicar-2026-11-26.hecho';
if (!is_dir($privado)) { http_response_code(500); echo json_encode(['ok' => false, 'error' => 'sin privado']); exit; }
if (is_file($candado)) { echo json_encode(['ok' => false, 'error' => 'ya corrió']); exit; }

$hecho = [];
function copiar(string $de, string $a, array &$hecho): void {
    if (!is_dir(dirname($a))) mkdir(dirname($a), 0755, true);
    $hecho[] = (copy($de, $a) ? 'ok ' : 'FALLÓ ') . $a;
}
function archivos(string $dir): array {
    $lista = [];
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS)) as $f) {
        if ($f->isFile()) $lista[] = substr($f->getPathname(), strlen($dir) + 1);
    }
    return $lista;
}
$sueltos = ['index.html', 'condiciones.html', 'privacidad.html', 'legal.css',
            'api/lista.php', 'api/d0-bienvenida.html', 'api/baja.php'];
$todos = $sueltos;
foreach (['img', 'fuentes'] as $d) foreach (archivos($nuevo . '/' . $d) as $r) $todos[] = $d . '/' . $r;

// 1. Respaldo de lo que se va a reemplazar.
$resp = $privado . '/respaldo-food-market-2026-11-26';
foreach ($todos as $r) if (is_file($viejo . '/' . $r)) copiar($viejo . '/' . $r, $resp . '/' . $r, $hecho);
// 2. Lo nuevo encima (no borra nada: conteo/ y lo que no está en la lista se queda).
foreach ($todos as $r) copiar($nuevo . '/' . $r, $viejo . '/' . $r, $hecho);
// 3. Raíz: si no hay portada, una que lleva al quiz (con los utm que traiga el link).
$raiz = $publico . '/index.html';
if (!is_file($raiz) && !is_file($publico . '/index.php')) {
    $html = '<!doctype html><html lang="es"><head><meta charset="utf-8"><title>VIVO Live</title>'
          . '<meta name="viewport" content="width=device-width,initial-scale=1">'
          . '<meta http-equiv="refresh" content="0; url=/food-market/">'
          . '<script>location.replace("/food-market/" + location.search);</script></head>'
          . '<body><p><a href="/food-market/">Ir a VIVO Food</a></p></body></html>';
    $hecho[] = (file_put_contents($raiz, $html) ? 'ok ' : 'FALLÓ ') . $raiz;
} else { $hecho[] = 'raíz ya tenía portada: no se tocó'; }
file_put_contents($candado, date('c'));
$fallos = count(array_filter($hecho, fn($h) => str_starts_with($h, 'FALLÓ')));
echo json_encode(['ok' => $fallos === 0, 'fallos' => $fallos, 'hecho' => array_map(fn($h) => str_replace($publico, '', $h), $hecho)], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
