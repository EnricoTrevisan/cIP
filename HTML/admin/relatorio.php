<?php
require_once __DIR__ . '/_auth.php';
$admin = admin_exigir();
$id = (int) ($_GET['id'] ?? 0);

$st = $pdo->prepare("SELECT * FROM alertas_moderacao WHERE id_alerta=:i");
$st->execute([':i'=>$id]); $a = $st->fetch();
if (!$a || !in_array($a['status'], ['confirmado','encaminhado_policia'], true)) {
    http_response_code(403); exit('O relatório só é gerado após o caso ser confirmado por um administrador.');
}
$u = $pdo->prepare("SELECT id_usuarios, nome, email, data_nascimento FROM usuarios WHERE id_usuarios=:i");
$u->execute([':i'=>$a['id_remetente']]);   $s = $u->fetch() ?: [];
$u->execute([':i'=>$a['id_destinatario']]); $v = $u->fetch() ?: [];
$c = $pdo->prepare("SELECT * FROM mensagens WHERE (id_remetente=:a AND id_destinatario=:b) OR (id_remetente=:b2 AND id_destinatario=:a2) ORDER BY id_mensagem ASC");
$c->execute([':a'=>$a['id_remetente'], ':b'=>$a['id_destinatario'], ':b2'=>$a['id_destinatario'], ':a2'=>$a['id_remetente']]);
$conv = $c->fetchAll();
$pdo->prepare("INSERT INTO alerta_historico (id_alerta, id_admin, acao) VALUES (:i,:a,'relatorio_gerado')")->execute([':i'=>$id, ':a'=>$admin['id']]);
$hash = hash('sha256', json_encode($conv));
?><!DOCTYPE html><html lang="pt-BR"><head><meta charset="UTF-8"><title>Relatório do caso #<?= $id ?></title>
<style>body{font-family:Arial;max-width:800px;margin:30px auto;font-size:14px}h1{font-size:20px}table{width:100%;border-collapse:collapse}td,th{border:1px solid #999;padding:6px;text-align:left;vertical-align:top}.m{font-size:11px;color:#555}@media print{button{display:none}}</style></head><body>
<button onclick="window.print()">Imprimir / salvar em PDF</button>
<h1>Relatório de ocorrência — Sherbot Holmes (caso #<?= $id ?>)</h1>
<p>Gerado em <?= date('d/m/Y H:i') ?> por <?= h($admin['nome']) ?>. Origem: <?= $a['origem']==='bot' ? 'detecção automática, revisada por administrador' : 'denúncia de usuário, revisada por administrador' ?>.</p>
<h3>Envolvidos</h3>
<table><tr><th></th><th>ID</th><th>Nome</th><th>E-mail</th><th>Nasc.</th></tr>
<tr><td>Investigado</td><td><?= (int)($s['id_usuarios']??0) ?></td><td><?= h($s['nome']??'') ?></td><td><?= h($s['email']??'') ?></td><td><?= h($s['data_nascimento']??'') ?></td></tr>
<tr><td>Vítima/outra parte</td><td><?= (int)($v['id_usuarios']??0) ?></td><td><?= h($v['nome']??'') ?></td><td><?= h($v['email']??'') ?></td><td><?= h($v['data_nascimento']??'') ?></td></tr></table>
<h3>Classificação</h3><p>Categoria: <?= h($a['categoria']) ?> · Gatilhos: <?= h($a['gatilhos']) ?></p>
<h3>Análise do administrador</h3><p><?= nl2br(h($a['notas'])) ?></p>
<?php if ($a['protocolo_policial']): ?><p>Protocolo policial: <?= h($a['protocolo_policial']) ?></p><?php endif; ?>
<h3>Registro integral da conversa</h3>
<table><tr><th>Data/hora</th><th>Autor</th><th>Mensagem</th></tr>
<?php foreach ($conv as $m): ?><tr><td><?= h($m['criada_em']) ?></td><td><?= ((int)$m['id_remetente']===(int)$a['id_remetente']) ? 'Investigado' : 'Outra parte' ?></td><td><?= h($m['texto']) ?></td></tr><?php endforeach; ?></table>
<p class="m">Impressão digital (SHA-256) do registro da conversa: <?= h($hash) ?></p>
</body></html>
