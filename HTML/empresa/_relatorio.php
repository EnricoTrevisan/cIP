<?php
/** Monta o relatório (HTML autônomo) do dossiê. $urlImg recebe o array da prova e devolve o src da imagem. */
function relatorio_html(array $d, string $analista, callable $urlImg, bool $botaoImprimir = true): string {
    $S = $d['dados']['suspeito'] ?? []; $V = $d['dados']['vitima'] ?? [];
    ob_start(); ?>
<!DOCTYPE html><html lang="pt-BR"><head><meta charset="UTF-8"><title>Relatório — dossiê #<?= (int) $d['id_dossie'] ?></title>
<style>
body{font-family:Arial,Helvetica,sans-serif;max-width:860px;margin:28px auto;padding:0 16px;font-size:13.5px;color:#111;line-height:1.45}
h1{font-size:21px;margin:0 0 4px}h2{font-size:15px;border-bottom:2px solid #7a583b;padding-bottom:3px;margin:22px 0 8px;color:#5d3f28}
table{width:100%;border-collapse:collapse;margin:6px 0}td,th{border:1px solid #999;padding:5px 7px;text-align:left;vertical-align:top;font-size:12.5px}th{background:#f1ebe5}
.mono{font-family:Consolas,monospace}.m{font-size:11px;color:#555}.prova{margin:14px 0;page-break-inside:avoid}.prova img{width:100%;border:1px solid #888}
.prova p{margin:3px 0;font-size:11.5px}.cab{display:flex;justify-content:space-between;align-items:flex-start;border-bottom:3px solid #7a583b;padding-bottom:8px}
.sel{border:1px solid #111;padding:4px 9px;font-weight:bold;font-size:12px}button{margin-bottom:12px;padding:8px 14px}@media print{button{display:none}}
</style></head><body>
<?php if ($botaoImprimir): ?><button onclick="window.print()">Imprimir / salvar em PDF</button><?php endif; ?>
<div class="cab"><div><h1>Relatório de ocorrência — crime em ambiente digital</h1>
<div class="m">Sherbot Holmes · dossiê #<?= (int) $d['id_dossie'] ?> · alertas de origem: <?= h($d['ids_alertas']) ?></div></div>
<div class="sel"><?= h(strtoupper(D_STATUS[$d['status']] ?? $d['status'])) ?></div></div>
<p>Documento gerado em <?= h(date('d/m/Y H:i')) ?> (horário do servidor).
Os fatos foram detectados automaticamente pelo bot de moderação e <b>revisados por analista humano</b> (<?= h($analista) ?>).
<?php if (!empty($d['destino'])): ?>Destino: <b><?= h($d['destino']) ?></b><?= $d['protocolo'] ? ' · protocolo ' . h($d['protocolo']) : '' ?>.<?php endif; ?></p>

<h2>1. Resumo e parecer do analista</h2>
<p><b>Classificação do bot:</b> <?= h(rot_cat($d['categoria'])) ?> · pontuação máxima <?= (int) $d['pontuacao_max'] ?>/100 · prioridade <?= h($d['prioridade']) ?>.</p>
<p><b>Gatilhos identificados:</b> <?= h(implode('; ', $d['dados']['gatilhos'] ?? [])) ?>.</p>
<p><?= nl2br(h($d['parecer'] ?: '(sem parecer registrado)')) ?></p>

<h2>2. Dados do investigado (coletados pela plataforma)</h2>
<table><tr><th>ID</th><th>Nome</th><th>E-mail</th><th>Nascimento</th><th>IP principal</th></tr>
<tr><td><?= (int) ($S['id'] ?? 0) ?></td><td><?= h($S['nome'] ?? '') ?></td><td><?= h($S['email'] ?? '') ?></td>
<td><?= h(d_data($S['data_nascimento'] ?? null, 'd/m/Y')) ?></td><td class="mono"><?= h($S['ip_principal'] ?? '—') ?></td></tr></table>
<table><tr><th>Endereço IP</th><th>Dispositivo / navegador</th><th>Primeiro registro</th><th>Último registro</th><th>Acessos</th></tr>
<?php foreach (($S['ips'] ?? []) as $ip): ?><tr><td class="mono"><?= h($ip['ip']) ?></td><td><?= h($ip['dispositivo']) ?></td>
<td><?= h(d_data($ip['primeiro'], 'd/m/Y H:i:s')) ?></td><td><?= h(d_data($ip['ultimo'], 'd/m/Y H:i:s')) ?></td><td><?= (int) $ip['acessos'] ?></td></tr><?php endforeach; ?></table>
<p class="m">O endereço IP identifica a conexão, e não necessariamente o autor. A identificação do titular da conexão depende de requisição, pela autoridade competente, ao provedor de acesso (Marco Civil da Internet, Lei 12.965/2014). Horários conforme o servidor da plataforma.</p>

<h2>3. Vítima / outra parte</h2>
<table><tr><th>ID</th><th>Nome</th><th>E-mail</th><th>Nascimento</th></tr>
<tr><td><?= (int) ($V['id'] ?? 0) ?></td><td><?= h($V['nome'] ?? '') ?></td><td><?= h($V['email'] ?? '') ?></td><td><?= h(d_data($V['data_nascimento'] ?? null, 'd/m/Y')) ?></td></tr></table>

<h2>4. Provas — prints da conversa</h2>
<?php foreach ($d['provas'] as $i => $p): ?>
<div class="prova"><img src="<?= h($urlImg($p)) ?>" alt="Prova <?= $i + 1 ?>">
<p><b>Prova <?= $i + 1 ?>:</b> <?= h($p['legenda']) ?> · arquivo <?= h(basename($p['arquivo'])) ?> · SHA-256 <span class="mono"><?= h($p['sha256']) ?></span></p></div>
<?php endforeach; if (!$d['provas']): ?><p>(sem prints)</p><?php endif; ?>

<h2>5. Registro integral da conversa (texto)</h2>
<table><tr><th>Data/hora</th><th>Autor</th><th>IP</th><th>Mensagem</th></tr>
<?php foreach ($d['conversa'] as $m): ?><tr><td><?= h($m['hora']) ?></td><td><?= $m['autor'] === 'suspeito' ? 'Investigado' : 'Vítima/outra parte' ?></td>
<td class="mono"><?= h($m['ip'] ?? '') ?></td><td><?= h($m['texto']) ?></td></tr><?php endforeach; ?></table>
<p class="m mono">Impressão digital (SHA-256) do registro da conversa: <?= h($d['hash_conversa']) ?></p>
</body></html>
<?php return (string) ob_get_clean(); }
