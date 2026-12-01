<?php
require_once __DIR__ . '/_empresa.php';
require_once __DIR__ . '/_relatorio.php';
$admin = empresa_exigir();
$d = dossie_carregar($pdo, (int) ($_GET['id'] ?? 0));
if (!$d || !in_array($d['status'], ['aprovado', 'enviado_policia'], true)) {
    http_response_code(403); exit('O relatório só é gerado depois que um analista aprovar o dossiê.');
}
$pdo->prepare("INSERT INTO alerta_historico (id_alerta, id_admin, acao, detalhe) VALUES (:i, :a, 'relatorio_empresa_gerado', :d)")
    ->execute([':i' => (int) explode(',', $d['ids_alertas'])[0], ':a' => $admin['id'], ':d' => 'Dossiê #' . $d['id_dossie']]);
echo relatorio_html($d, $admin['nome'], fn($p) => 'prova.php?id=' . (int) $p['id_prova']);
