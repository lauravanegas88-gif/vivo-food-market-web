<?php
// Uso único (2026-12-07): pasa index.html (franja "VIVO Live Market · Una nueva forma de alimentarse · 15 de enero") de /food-market-nuevo/ a /food-market/.
// Respalda lo viejo en privado/. Token por huella; corre una vez.
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
const HUELLA = '07a1b9eb6a9b44ca659eabe2d83dfdbb1877edd0e313e717102866819d148b5a';
if (!hash_equals(HUELLA, hash('sha256', (string)($_GET['t'] ?? '')))) { http_response_code(404); exit; }
$nuevo = dirname(__DIR__); $publico = dirname($nuevo); $privado = dirname($publico) . '/privado';
$viejo = $publico . '/food-market'; $candado = $privado . '/publicar-2026-12-07-franja-market.hecho';
if (!is_dir($privado)) { http_response_code(500); echo json_encode(['ok'=>false,'error'=>'sin privado']); exit; }
if (is_file($candado)) { echo json_encode(['ok'=>false,'error'=>'ya corrió']); exit; }
$resp = $privado . '/respaldo-food-market-2026-12-07-c'; if (!is_dir($resp)) mkdir($resp, 0755, true);
$hecho = [];
foreach (['index.html'] as $f) {
  if (is_file("$viejo/$f")) $hecho[] = (copy("$viejo/$f", "$resp/" . basename($f)) ? 'respaldo ok ' : 'respaldo FALLÓ ') . $f;
  $hecho[] = (copy("$nuevo/$f", "$viejo/$f") ? 'ok ' : 'FALLÓ ') . $f;
}
file_put_contents($candado, date('c'));
$fallos = count(array_filter($hecho, fn($h) => str_contains($h, 'FALLÓ')));
echo json_encode(['ok'=>$fallos===0,'hecho'=>$hecho], JSON_UNESCAPED_UNICODE);
