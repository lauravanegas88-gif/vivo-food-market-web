<?php
// Uso único (2026-11-26, noche): pasa index.html y condiciones.html sin "coordinar la entrega" (ya no hay regalo
// físico) de /food-market-nuevo/ a /food-market/. Respalda lo viejo en privado/. Token por huella; corre una vez.
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
const HUELLA = '8bd77e09368e4b187f90243080def21bf436706be51ff71c0e6ceb6a5b13d654';
if (!hash_equals(HUELLA, hash('sha256', (string)($_GET['t'] ?? '')))) { http_response_code(404); exit; }
$nuevo = dirname(__DIR__); $publico = dirname($nuevo); $privado = dirname($publico) . '/privado';
$viejo = $publico . '/food-market'; $candado = $privado . '/publicar-2026-11-26-sin-regalo.hecho';
if (!is_dir($privado)) { http_response_code(500); echo json_encode(['ok'=>false,'error'=>'sin privado']); exit; }
if (is_file($candado)) { echo json_encode(['ok'=>false,'error'=>'ya corrió']); exit; }
$resp = $privado . '/respaldo-food-market-2026-11-26-noche'; if (!is_dir($resp)) mkdir($resp, 0755, true);
$hecho = [];
foreach (['index.html','condiciones.html'] as $f) {
  if (is_file("$viejo/$f")) $hecho[] = (copy("$viejo/$f", "$resp/$f") ? 'respaldo ok ' : 'respaldo FALLÓ ') . $f;
  $hecho[] = (copy("$nuevo/$f", "$viejo/$f") ? 'ok ' : 'FALLÓ ') . $f;
}
file_put_contents($candado, date('c'));
$fallos = count(array_filter($hecho, fn($h) => str_contains($h, 'FALLÓ')));
echo json_encode(['ok'=>$fallos===0,'hecho'=>$hecho], JSON_UNESCAPED_UNICODE);
