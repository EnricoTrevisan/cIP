<?php
require_once __DIR__ . '/_auth.php';
$admin = admin_exigir();
$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);

$st = $pdo->prepare("SELECT * FROM alertas_moderacao WHERE id_alerta = :i");
$st->execute([':i' => $id]);
$a = $st->fetch();
if (!$a) { http_response_code(404); exit('Alerta não encontrado.'); }

$aviso = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validar();
    $novo  = $_POST['status'] ?? '';
    $notas = trim((string) ($_POST['notas'] ?? ''));
    $prot  = trim((string) ($_POST['protocolo'] ?? ''));
    if (!isset(STATUS_ROTULO[$novo])) {
        $aviso = 'Status inválido.';
    } elseif (in_array($novo, ['confirmado','encaminhado_policia','falso_positivo'], true) && $notas === '') {
        $aviso = 'Escreva a justificativa da análise nas notas antes de concluir.';
    } elseif ($novo === 'encaminhado_policia' && !in_array($a['status'], ['confirmado','encaminhado_policia'], true)) {
        $aviso = 'Primeiro confirme o caso; só depois marque como encaminhado à polícia.';
    } else {
        $pdo->prepare("UPDATE alertas_moderacao SET status=:s, notas=:n, protocolo_policial=:p, id_admin=:a WHERE id_alerta=:i")
            ->execute([':s'=>$novo, ':n'=>$notas, ':p'=>$prot ?: null, ':a'=>$admin['id'], ':i'=>$id]);
        $pdo->prepare("INSERT INTO alerta_historico (id_alerta, id_admin, acao, detalhe) VALUES (:i,:a,:ac,:d)")
            ->execute([':i'=>$id, ':a'=>$admin['id'], ':ac'=>'status_'.$novo, ':d'=>mb_substr($notas,0,500)]);
        header("Location: caso.php?id=$id&ok=1"); exit;
    }
}
if ($a['status'] === 'pendente' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $pdo->prepare("UPDATE alertas_moderacao SET status='em_analise', id_admin=:a WHERE id_alerta=:i")->execute([':a'=>$admin['id'], ':i'=>$id]);
    $pdo->prepare("INSERT INTO alerta_historico (id_alerta, id_admin, acao) VALUES (:i,:a,'aberto_para_analise')")->execute([':i'=>$id, ':a'=>$admin['id']]);
    $a['status'] = 'em_analise';
}

$u = $pdo->prepare("SELECT id_usuarios, nome, email, data_nascimento FROM usuarios WHERE id_usuarios = :i");
$u->execute([':i'=>$a['id_remetente']]);   $suspeito = $u->fetch() ?: [];
$u->execute([':i'=>$a['id_destinatario']]); $alvo = $u->fetch() ?: [];

$c = $pdo->prepare("SELECT * FROM (SELECT * FROM mensagens
        WHERE (id_remetente=:a AND id_destinatario=:b) OR (id_remetente=:b2 AND id_destinatario=:a2)
        ORDER BY id_mensagem DESC LIMIT 40) t ORDER BY id_mensagem ASC");
$c->execute([':a'=>$a['id_remetente'], ':b'=>$a['id_destinatario'], ':b2'=>$a['id_destinatario'], ':a2'=>$a['id_remetente']]);
$conversa = $c->fetchAll();

$hs = $pdo->prepare("SELECT h.*, ad.nome FROM alerta_historico h LEFT JOIN administradores ad ON ad.id_admin=h.id_admin WHERE id_alerta=:i ORDER BY h.id DESC");
$hs->execute([':i'=>$id]); $hist = $hs->fetchAll();

function idade_de($d) { try { return $d ? (new DateTime($d))->diff(new DateTime('today'))->y : '?'; } catch (Exception $e) { return '?'; } }
?><!DOCTYPE html><html lang="pt-BR"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Caso #<?= $id ?></title><link rel="stylesheet" href="../../assets/admin.css"></head><body>
<div class="topbar"><a href="index.php">← Fila</a><span><?= h($admin['nome']) ?> · <a href="logout.php">Sair</a></span></div>
<div class="wrap">
<?php if (isset($_GET['ok'])): ?><div class="aviso" style="background:#d1fae5;border-color:#059669">Caso atualizado.</div><br><?php endif; ?>
<?php if ($aviso): ?><div class="aviso"><?= h($aviso) ?></div><br><?php endif; ?>
<div class="card"><h2>Caso #<?= $id ?>
<span class="badge p-<?= h($a['prioridade']) ?>"><?= h(strtoupper($a['prioridade'])) ?></span>
<span class="badge s-<?= h($a['status']) ?>"><?= h(STATUS_ROTULO[$a['status']]) ?></span></h2>
<p><strong>Origem:</strong> <?= $a['origem']==='bot' ? 'Detectado pelo bot (pontuação '.(int)$a['pontuacao'].')' : 'Denúncia de usuário' ?>
· <strong>Categoria:</strong> <?= h($a['categoria']) ?> · <strong>Criado:</strong> <?= h(date('d/m/Y H:i', strtotime($a['criado_em']))) ?></p>
<p><strong>Gatilhos:</strong> <?= h($a['gatilhos']) ?></p>
<p><strong>Trecho:</strong> “<?= h($a['trecho']) ?>”</p>
<?php if ($a['possivel_menor']): ?><div class="aviso">⚠ A outra pessoa da conversa consta como menor de 18 anos no cadastro. Priorize.</div><?php endif; ?>
<?php if ($a['categoria']==='risco_vida'): ?><div class="aviso">A mensagem indica risco à vida do próprio autor. Trate como acolhimento (ex.: CVV 188), não como denúncia.</div><?php endif; ?>
</div>
<div class="grid">
<div class="card"><h3><?= $a['origem']==='bot' ? 'Usuário suspeito (remetente)' : 'Usuário denunciado' ?></h3>
<p>ID <?= (int)($suspeito['id_usuarios']??0) ?> · <?= h($suspeito['nome']??'') ?><br><?= h($suspeito['email']??'') ?><br>Idade: <?= h(idade_de($suspeito['data_nascimento']??null)) ?></p></div>
<div class="card"><h3><?= $a['origem']==='bot' ? 'Destinatário' : 'Denunciante' ?></h3>
<p>ID <?= (int)($alvo['id_usuarios']??0) ?> · <?= h($alvo['nome']??'') ?><br><?= h($alvo['email']??'') ?><br>Idade: <?= h(idade_de($alvo['data_nascimento']??null)) ?></p></div></div>

<div class="card"><h3>Conversa (últimas 40 mensagens do par)</h3>
<?php foreach ($conversa as $m): $sus = ((int)$m['id_remetente']===(int)$a['id_remetente']); ?>
<div class="msg <?= $sus?'rem':'' ?> <?= ((int)$m['id_mensagem']===(int)$a['id_mensagem'])?'alvo':'' ?>">
<small><?= $sus ? 'Suspeito' : 'Outro' ?> · <?= h(date('d/m/Y H:i', strtotime($m['criada_em']))) ?><?= $m['pontuacao']>0 ? ' · risco '.(int)$m['pontuacao'] : '' ?></small><?= h($m['texto']) ?></div>
<?php endforeach; if (!$conversa): ?><p>Sem mensagens registradas.</p><?php endif; ?></div>

<div class="card"><h3>Decisão do administrador</h3>
<form method="post"><input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><input type="hidden" name="id" value="<?= $id ?>">
<label>Status</label><select name="status"><?php foreach (STATUS_ROTULO as $k=>$v): ?><option value="<?= h($k) ?>" <?= $a['status']===$k?'selected':'' ?>><?= h($v) ?></option><?php endforeach; ?></select>
<label>Notas / justificativa da análise</label><textarea name="notas" rows="4"><?= h($a['notas']) ?></textarea>
<label>Nº do boletim/protocolo policial (se houver)</label><input type="text" name="protocolo" value="<?= h($a['protocolo_policial']) ?>">
<br><button>Salvar</button>
<?php if (in_array($a['status'], ['confirmado','encaminhado_policia'], true)): ?>
 &nbsp;<a class="btn" style="background:#111827" target="_blank" href="relatorio.php?id=<?= $id ?>">Gerar relatório para a polícia</a><?php endif; ?>
</form></div>

<div class="card"><h3>Histórico</h3><table>
<?php foreach ($hist as $h): ?><tr><td><?= h(date('d/m/Y H:i', strtotime($h['criado_em']))) ?></td><td><?= h($h['nome'] ?? 'Sistema') ?></td><td><?= h($h['acao']) ?></td><td><?= h($h['detalhe']) ?></td></tr><?php endforeach; ?>
</table></div></div></body></html>
