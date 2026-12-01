<?php
require_once __DIR__ . '/_empresa.php';
empresa_exigir();
$st = $pdo->prepare("SELECT arquivo FROM provas WHERE id_prova = :i");
$st->execute([':i' => (int) ($_GET['id'] ?? 0)]);
$arq = $st->fetchColumn();
$base = realpath(__DIR__ . '/provas');
$real = $arq ? realpath($base . '/' . $arq) : false;
if (!$real || strpos($real, $base) !== 0 || !is_file($real)) { http_response_code(404); exit('Prova não encontrada.'); }
header('Content-Type: image/png');
header('Cache-Control: private, max-age=3600');
if (isset($_GET['baixar'])) { header('Content-Disposition: attachment; filename="' . basename($real) . '"'); }
readfile($real);
