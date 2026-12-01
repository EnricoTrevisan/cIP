<?php
require_once __DIR__ . '/_auth.php';
$admin = admin_exigir();

$filtro = $_GET['status'] ?? 'abertos';
$where = "a.status IN ('pendente','em_analise')";
$params = [];
if ($filtro === 'todos') { $where = '1=1'; }
elseif (isset(STATUS_ROTULO[$filtro])) { $where = 'a.status = :s'; $params[':s'] = $filtro; }
else { $filtro = 'abertos'; }

$sql = "SELECT a.*, r.nome AS nome_rem, d.nome AS nome_dest
        FROM alertas_moderacao a
        LEFT JOIN usuarios r ON r.id_usuarios = a.id_remetente
        LEFT JOIN usuarios d ON d.id_usuarios = a.id_destinatario
        WHERE $where
        ORDER BY FIELD(a.prioridade,'critica','alta','media'), a.criado_em DESC LIMIT 200";
$st = $pdo->prepare($sql); $st->execute($params);
$alertas = $st->fetchAll();
$pend = (int) $pdo->query("SELECT COUNT(*) FROM alertas_moderacao WHERE status='pendente'")->fetchColumn();
?><!DOCTYPE html><html lang="pt-BR"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Fila de moderação</title><link rel="stylesheet" href="../../assets/admin.css"></head><body>
<div class="topbar"><strong>Sherbot Holmes · Moderação</strong><span><?= h($admin['nome']) ?> · <a href="logout.php">Sair</a></span></div>
<div class="wrap">
<div class="card filtros"><strong><?= $pend ?> pendente(s)</strong> &nbsp;|&nbsp;
<a class="<?= $filtro==='abertos'?'on':'' ?>" href="?status=abertos">Abertos</a>
<?php foreach (STATUS_ROTULO as $k => $v): ?><a class="<?= $filtro===$k?'on':'' ?>" href="?status=<?= h($k) ?>"><?= h($v) ?></a><?php endforeach; ?>
<a class="<?= $filtro==='todos'?'on':'' ?>" href="?status=todos">Todos</a></div>
<div class="card"><table><tr><th>#</th><th>Prioridade</th><th>Categoria</th><th>Origem</th><th>Usuário suspeito</th><th>Trecho</th><th>Status</th><th>Data</th></tr>
<?php foreach ($alertas as $a): ?>
<tr><td><a href="caso.php?id=<?= (int)$a['id_alerta'] ?>">#<?= (int)$a['id_alerta'] ?></a></td>
<td><span class="badge p-<?= h($a['prioridade']) ?>"><?= h(strtoupper($a['prioridade'])) ?></span><?= $a['possivel_menor'] ? ' ⚠ menor' : '' ?></td>
<td><?= h($a['categoria']) ?><?= $a['origem']==='bot' ? ' ('.(int)$a['pontuacao'].')' : '' ?></td>
<td><?= $a['origem']==='bot' ? '🤖 Bot' : '🙋 Denúncia' ?></td>
<td><?= h($a['nome_rem'] ?? ('ID '.$a['id_remetente'])) ?></td>
<td><?= h(mb_substr((string)$a['trecho'], 0, 80)) ?></td>
<td><span class="badge s-<?= h($a['status']) ?>"><?= h(STATUS_ROTULO[$a['status']]) ?></span></td>
<td><?= h(date('d/m/Y H:i', strtotime($a['criado_em']))) ?></td></tr>
<?php endforeach; if (!$alertas): ?><tr><td colspan="8">Nenhum alerta neste filtro.</td></tr><?php endif; ?>
</table></div></div></body></html>
