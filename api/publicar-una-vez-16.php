<?php
// Uso único (2026-12-07): pasa index.html (barra dice solo vivolive.co) de /food-market-nuevo/ a /food-market/.
// Respalda lo viejo en privado/. Token por huella; corre una vez.
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
const HUELLA = '250bdba91dbb6875bb84d0cd39284b990c0e7d8df128682d709c9e7a547a79e5';
if (!hash_equals(HUELLA, hash('sha256', (string)($_GET['t'] ?? '')))) { http_response_code(404); exit; }
$nuevo = dirname(__DIR__); $publico = dirname($nuevo); $privado = dirname($publico) . '/privado';
$candado = $privado . '/publicar-2026-12-07-barra-raiz.hecho';
if (!is_dir($privado)) { http_response_code(500); echo json_encode(['ok'=>false,'error'=>'sin privado']); exit; }
if (is_file($candado)) { echo json_encode(['ok'=>false,'error'=>'ya corrió']); exit; }
$resp = $privado . '/respaldo-food-market-2026-12-07-i'; if (!is_dir($resp)) mkdir($resp, 0755, true);
$origen = "$nuevo/index.html"; $destino = "$publico/food-market/index.html";
$hecho = [];
if (is_file($destino)) $hecho[] = (copy($destino, $resp . '/' . basename($destino)) ? 'respaldo ok ' : 'respaldo FALLÓ ') . 'food-market/index.html';
$hecho[] = (is_file($origen) && copy($origen, $destino) ? 'ok ' : 'FALLÓ ') . 'food-market/index.html';
file_put_contents($candado, date('c'));
$fallos = count(array_filter($hecho, fn($h) => str_contains($h, 'FALLÓ')));
echo json_encode(['ok'=>$fallos===0,'hecho'=>$hecho], JSON_UNESCAPED_UNICODE);
