<?php
// Uso único (2026-12-07): pone raiz/htaccess.txt como public_html/.htaccess (vivolive.co muestra el quiz sin /food-market/).
// Respalda lo viejo en privado/. Token por huella; corre una vez.
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
const HUELLA = 'f792d16ba07d0c923cef4f1ce2c7d19bca3246fc717e287d29d4e1d300733e41';
if (!hash_equals(HUELLA, hash('sha256', (string)($_GET['t'] ?? '')))) { http_response_code(404); exit; }
$nuevo = dirname(__DIR__); $publico = dirname($nuevo); $privado = dirname($publico) . '/privado';
$candado = $privado . '/publicar-2026-12-07-raiz-htaccess.hecho';
if (!is_dir($privado)) { http_response_code(500); echo json_encode(['ok'=>false,'error'=>'sin privado']); exit; }
if (is_file($candado)) { echo json_encode(['ok'=>false,'error'=>'ya corrió']); exit; }
$resp = $privado . '/respaldo-raiz-2026-12-07'; if (!is_dir($resp)) mkdir($resp, 0755, true);
$origen = "$nuevo/raiz/htaccess.txt"; $destino = "$publico/.htaccess";
$hecho = [];
if (is_file($destino)) $hecho[] = (copy($destino, $resp . '/' . basename($destino)) ? 'respaldo ok ' : 'respaldo FALLÓ ') . '.htaccess';
$hecho[] = (is_file($origen) && copy($origen, $destino) ? 'ok ' : 'FALLÓ ') . '.htaccess';
file_put_contents($candado, date('c'));
$fallos = count(array_filter($hecho, fn($h) => str_contains($h, 'FALLÓ')));
echo json_encode(['ok'=>$fallos===0,'hecho'=>$hecho], JSON_UNESCAPED_UNICODE);
