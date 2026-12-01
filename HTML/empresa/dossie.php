<?php
require_once __DIR__ . '/_empresa.php';
$admin = empresa_exigir();
$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$d = dossie_carregar($pdo, $id);
if (!$d) { http_response_code(404); exit('Dossiê não encontrado.'); }

$aviso = ''; $ok = isset($_GET['ok']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validar();
    $acao = $_POST['acao'] ?? '';
    $parecer = trim((string) ($_POST['parecer'] ?? ''));
    $destino = trim((string) ($_POST['destino'] ?? ''));
    $prot = trim((string) ($_POST['protocolo'] ?? ''));
    $novo = null;
    if ($acao === 'aprovar') {
        if ($parecer === '') { $aviso = 'Escreva o parecer do analista antes de aprovar.'; }
        elseif ($d['status'] === 'enviado_policia') { $aviso = 'Este dossiê já foi enviado.'; }
        else { $novo = 'aprovado'; }
    } elseif ($acao === 'enviar') {
        if (!in_array($d['status'], ['aprovado', 'enviado_policia'], true)) { $aviso = 'Aprove o dossiê antes de enviar à polícia.'; }
        elseif ($destino === '') { $aviso = 'Informe o órgão de destino (ex.: Delegacia de Crimes Cibernéticos).'; }
        else { $novo = 'enviado_policia'; }
    } elseif ($acao === 'arquivar') {
        if ($parecer === '') { $aviso = 'Escreva a justificativa (falso positivo) antes de arquivar.'; }
        elseif ($d['status'] === 'enviado_policia') { $aviso = 'Dossiê já enviado não pode ser arquivado.'; }
        else { $novo = 'arquivado'; }
    }
    if ($novo) {
        $pdo->prepare("UPDATE dossies SET status=:s, parecer=:p, destino=:d, protocolo=:pr, id_admin=:a, enviado_em = :e WHERE id_dossie=:i")
            ->execute([':s' => $novo, ':p' => $parecer !== '' ? $parecer : $d['parecer'], ':d' => $destino !== '' ? $destino : $d['destino'],
                       ':pr' => $prot !== '' ? $prot : $d['protocolo'], ':a' => $admin['id'],
                       ':e' => $novo === 'enviado_policia' ? date('Y-m-d H:i:s') : $d['enviado_em'], ':i' => $id]);
        dossie_sincronizar_alertas($pdo, $d, $novo, $admin['id'], $parecer !== '' ? $parecer : (string) $d['parecer'], $prot ?: null);
        header("Location: dossie.php?id=$id&ok=1"); exit;
    }
}
if ($d['status'] === 'recebido' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $pdo->prepare("UPDATE dossies SET status='em_analise', id_admin=:a WHERE id_dossie=:i")->execute([':a' => $admin['id'], ':i' => $id]);
    dossie_sincronizar_alertas($pdo, $d, 'em_analise', $admin['id'], '', null);
    $d['status'] = 'em_analise';
}

$S = $d['dados']['suspeito'] ?? []; $V = $d['dados']['vitima'] ?? [];
$decidido = in_array($d['status'], ['aprovado', 'enviado_policia'], true);
empresa_topo('Dossiê #' . $id, $admin, 'casos'); ?>
<p class="voltar"><a href="index.php">&larr; Todos os dossiês</a></p>
<?php if ($ok): ?><div class="aviso verde">Dossiê atualizado.</div><?php endif; ?>
<?php if ($aviso): ?><div class="aviso"><?= h($aviso) ?></div><?php endif; ?>

<div class="titulo-caso">
  <h1>Dossiê #<?= $id ?> — <?= h(rot_cat($d['categoria'])) ?></h1>
  <span class="badge p-<?= h($d['prioridade']) ?>"><?= h(strtoupper($d['prioridade'])) ?></span>
  <span class="badge s-<?= h($d['status']) ?>"><?= h(D_STATUS[$d['status']]) ?></span>
</div>
<p class="sub">Recebido do bot em <?= h(d_data($d['criado_em'])) ?> · alertas de origem: <?= h($d['ids_alertas']) ?> · coletado em <?= h(d_data($d['dados']['coletado_em'] ?? null)) ?></p>

<div class="grid2">
  <section class="card destaque">
    <h2>Dados coletados do suspeito</h2>
    <dl class="dados">
      <dt>Nome</dt><dd><?= h($S['nome'] ?? '') ?></dd>
      <dt>E-mail</dt><dd><?= h($S['email'] ?? '') ?></dd>
      <dt>ID na plataforma</dt><dd><?= (int) ($S['id'] ?? 0) ?></dd>
      <dt>Nascimento</dt><dd><?= h(d_data($S['data_nascimento'] ?? null, 'd/m/Y')) ?><?= isset($S['idade']) ? ' (' . (int) $S['idade'] . ' anos)' : '' ?></dd>
      <dt>IP principal</dt><dd class="mono ip"><?= h($S['ip_principal'] ?? '—') ?></dd>
      <dt>Dispositivo</dt><dd><?= h($S['ips'][0]['dispositivo'] ?? '—') ?></dd>
      <dt>IPs distintos</dt><dd><?= count($S['ips'] ?? []) ?><?= count($S['ips'] ?? []) > 1 ? ' <span class="alerta-txt">— troca de IP (possível VPN/rede móvel)</span>' : '' ?></dd>
    </dl>
  </section>
  <section class="card">
    <h2>Análise do bot</h2>
    <div class="score"><b><?= (int) $d['pontuacao_max'] ?></b><span>/100 pontuação máxima</span></div>
    <p><b>Categorias:</b> <?= h(implode(', ', array_map('rot_cat', $d['dados']['categorias'] ?? []))) ?></p>
    <p class="chips"><?php foreach (($d['dados']['gatilhos'] ?? []) as $g): ?><span><?= h($g) ?></span><?php endforeach; ?></p>
    <h3>Outra parte da conversa (vítima)</h3>
    <p><?= h($V['nome'] ?? '') ?> · <?= h($V['email'] ?? '') ?> · <?= isset($V['idade']) ? (int) $V['idade'] . ' anos' : '' ?></p>
    <?php if (isset($V['idade']) && $V['idade'] < 18): ?><div class="aviso">A outra parte consta como menor de 18 anos. Prioridade máxima.</div><?php endif; ?>
  </section>
</div>

<section class="card tabela"><h2>Histórico de IPs do suspeito</h2><table>
<tr><th>IP</th><th>Dispositivo</th><th>1º registro</th><th>Último registro</th><th>Acessos</th></tr>
<?php foreach (($S['ips'] ?? []) as $ip): ?>
<tr><td class="mono"><?= h($ip['ip']) ?></td><td><?= h($ip['dispositivo']) ?></td><td><?= h(d_data($ip['primeiro'])) ?></td><td><?= h(d_data($ip['ultimo'])) ?></td><td><?= (int) $ip['acessos'] ?></td></tr>
<?php endforeach; if (empty($S['ips'])): ?><tr><td colspan="5" class="vazio">Sem registros de IP (usuário anterior à coleta).</td></tr><?php endif; ?></table>
<p class="nota">O IP identifica a conexão, não necessariamente a pessoa. A identificação do titular depende de requisição às operadoras pela autoridade competente.</p></section>

<section class="card"><h2>Provas em print (<?= count($d['provas']) ?>)</h2>
<div class="galeria">
<?php foreach ($d['provas'] as $p): ?>
<figure><a href="prova.php?id=<?= (int) $p['id_prova'] ?>" target="_blank"><img loading="lazy" src="prova.php?id=<?= (int) $p['id_prova'] ?>" alt="<?= h($p['legenda']) ?>"></a>
<figcaption><?= h($p['legenda']) ?><small>SHA-256 <?= h(substr($p['sha256'], 0, 16)) ?>…</small></figcaption></figure>
<?php endforeach; if (!$d['provas']): ?><p class="vazio">Nenhum print gerado (verifique se a extensão GD do PHP está ativa).</p><?php endif; ?>
</div></section>

<section class="card"><h2>Conversa registrada</h2>
<div class="chat">
<?php foreach ($d['conversa'] as $m): $susp = $m['autor'] === 'suspeito'; $flag = $susp && $m['pontuacao'] >= 40; ?>
<div class="bolha <?= $susp ? 'susp' : 'outra' ?> <?= $flag ? 'flag' : '' ?>">
<small><?= h($m['nome']) ?> · <?= h(d_data($m['hora'], 'd/m/Y H:i:s')) ?><?= !empty($m['ip']) ? ' · IP ' . h($m['ip']) : '' ?><?= $flag ? ' · <b>RISCO ' . (int) $m['pontuacao'] . '</b>' : '' ?></small>
<?= h($m['texto']) ?></div>
<?php endforeach; ?></div>
<p class="nota mono">SHA-256 do registro: <?= h($d['hash_conversa']) ?></p></section>

<section class="card"><h2>Decisão do analista</h2>
<form method="post"><input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><input type="hidden" name="id" value="<?= $id ?>">
<label>Parecer / justificativa da análise</label><textarea name="parecer" rows="4" placeholder="Descreva por que a conduta configura (ou não) crime e quais provas sustentam."><?= h($d['parecer']) ?></textarea>
<div class="grid2">
<div><label>Órgão de destino</label><input type="text" name="destino" value="<?= h($d['destino'] ?: 'Delegacia de Repressão a Crimes Cibernéticos') ?>"></div>
<div><label>Nº do boletim / protocolo (se houver)</label><input type="text" name="protocolo" value="<?= h($d['protocolo']) ?>"></div></div>
<div class="botoes">
<?php if ($d['status'] !== 'enviado_policia'): ?>
<button name="acao" value="aprovar" class="b-prim">Aprovar para envio</button>
<button name="acao" value="arquivar" class="b-sec" onclick="return confirm('Arquivar como falso positivo?')">Arquivar (falso positivo)</button>
<?php endif; ?>
<?php if ($decidido): ?>
<button name="acao" value="enviar" class="b-perigo" onclick="return confirm('Confirmar o envio do dossiê à polícia?')"><?= $d['status'] === 'enviado_policia' ? 'Atualizar envio' : 'Registrar envio à polícia' ?></button>
<a class="btn b-esc" target="_blank" href="relatorio.php?id=<?= $id ?>">Ver relatório (imprimir / PDF)</a>
<a class="btn b-esc" href="pacote.php?id=<?= $id ?>">Baixar pacote ZIP</a>
<?php endif; ?></div>
<?php if ($d['status'] === 'enviado_policia'): ?><p class="nota">Enviado em <?= h(d_data($d['enviado_em'])) ?> para <?= h($d['destino']) ?><?= $d['protocolo'] ? ' · protocolo ' . h($d['protocolo']) : '' ?>.</p><?php endif; ?>
<?php if (!$decidido && $d['status'] !== 'arquivado'): ?><p class="nota">O relatório e o pacote para a polícia ficam disponíveis depois da aprovação do analista.</p><?php endif; ?>
</form></section>
<?php empresa_rodape();
