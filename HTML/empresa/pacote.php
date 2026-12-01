<?php
require_once __DIR__ . '/_empresa.php';
require_once __DIR__ . '/_relatorio.php';
$admin = empresa_exigir();
$d = dossie_carregar($pdo, (int) ($_GET['id'] ?? 0));
if (!$d || !in_array($d['status'], ['aprovado', 'enviado_policia'], true)) {
    http_response_code(403); exit('O pacote só é gerado depois que um analista aprovar o dossiê.');
}
if (!class_exists('ZipArchive')) { http_response_code(500); exit('Ative a extensão zip no php.ini (extension=zip).'); }

$tmp = tempnam(sys_get_temp_dir(), 'dossie');
$zip = new ZipArchive();
$zip->open($tmp, ZipArchive::OVERWRITE);
$base = realpath(__DIR__ . '/provas');
$hashes = [];
foreach ($d['provas'] as $p) {
    $real = realpath($base . '/' . $p['arquivo']);
    if ($real && strpos($real, $base) === 0 && is_file($real)) {
        $zip->addFile($real, 'provas/' . basename($p['arquivo']));
        $hashes[] = $p['sha256'] . '  provas/' . basename($p['arquivo']);
    }
}
$html = relatorio_html($d, $admin['nome'], fn($p) => 'provas/' . basename($p['arquivo']), true);
$json = json_encode($d['dados'], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
$conv = json_encode($d['conversa'], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
$zip->addFromString('relatorio.html', $html);
$zip->addFromString('dados_investigado.json', $json);
$zip->addFromString('conversa.json', $conv);
$hashes[] = hash('sha256', $html) . '  relatorio.html';
$hashes[] = hash('sha256', $json) . '  dados_investigado.json';
$hashes[] = hash('sha256', $conv) . '  conversa.json';
$zip->addFromString('HASHES_SHA256.txt', implode("\n", $hashes) . "\n");
$zip->addFromString('LEIA-ME.txt', "Pacote do dossiê #{$d['id_dossie']} — Sherbot Holmes\n"
    . "relatorio.html  : abra no navegador e imprima/salve em PDF (contém os prints)\n"
    . "provas/         : prints da conversa em PNG\n"
    . "conversa.json   : registro integral da conversa\n"
    . "dados_investigado.json : nome, e-mail, IPs e dispositivos coletados\n"
    . "HASHES_SHA256.txt : impressão digital de cada arquivo (integridade)\n");
$zip->close();

$pdo->prepare("INSERT INTO alerta_historico (id_alerta, id_admin, acao, detalhe) VALUES (:i, :a, 'pacote_empresa_gerado', :d)")
    ->execute([':i' => (int) explode(',', $d['ids_alertas'])[0], ':a' => $admin['id'], ':d' => 'Dossiê #' . $d['id_dossie']]);
header('Content-Type: application/zip');
header('Content-Disposition: attachment; filename="dossie_' . (int) $d['id_dossie'] . '.zip"');
header('Content-Length: ' . filesize($tmp));
readfile($tmp);
unlink($tmp);
