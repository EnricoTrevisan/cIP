<?php
require_once __DIR__ . '/_empresa.php';
$admin = empresa_exigir();

$filtro = $_GET['status'] ?? 'abertos';
$params = []; $where = "d.status IN ('recebido','em_analise','aprovado')";
if ($filtro === 'todos') { $where = '1=1'; }
elseif (isset(D_STATUS[$filtro])) { $where = 'd.status = :s'; $params[':s'] = $filtro; }
else { $filtro = 'abertos'; }

$st = $pdo->prepare("SELECT d.*, s.nome AS nome_s, s.email AS email_s, v.nome AS nome_v
    FROM dossies d LEFT JOIN usuarios s ON s.id_usuarios = d.id_suspeito LEFT JOIN usuarios v ON v.id_usuarios = d.id_vitima
    WHERE $where ORDER BY d.criado_em DESC LIMIT 200");
$st->execute($params);
$lista = $st->fetchAll();
$ordem = ['critica' => 0, 'alta' => 1, 'media' => 2];
usort($lista, fn($a, $b) => [$ordem[$a['prioridade']] ?? 3, $b['criado_em']] <=> [$ordem[$b['prioridade']] ?? 3, $a['criado_em']]);

$cont = ['recebido' => 0, 'em_analise' => 0, 'aprovado' => 0, 'enviado_policia' => 0, 'arquivado' => 0];
foreach ($pdo->query("SELECT status, COUNT(*) n FROM dossies GROUP BY status")->fetchAll() as $r) { $cont[$r['status']] = (int) $r['n']; }
$criticos = (int) $pdo->query("SELECT COUNT(*) FROM dossies WHERE prioridade='critica' AND status IN ('recebido','em_analise','aprovado')")->fetchColumn();

empresa_topo('Dossiês', $admin, 'casos'); ?>
<h1>Dossiês recebidos do bot</h1>
<p class="sub">Quando o bot detecta um crime, ele coleta nome, e-mail, IPs, a conversa e os prints, e entrega aqui. Nada é enviado à polícia sem a revisão de um analista.</p>

<section class="kpis">
  <div class="kpi"><b><?= $cont['recebido'] ?></b><span>Novos do bot</span></div>
  <div class="kpi"><b><?= $cont['em_analise'] + $cont['aprovado'] ?></b><span>Em análise / aprovados</span></div>
  <div class="kpi crit"><b><?= $criticos ?></b><span>Críticos abertos</span></div>
  <div class="kpi ok"><b><?= $cont['enviado_policia'] ?></b><span>Enviados à polícia</span></div>
</section>

<div class="card filtros">
  <a class="<?= $filtro === 'abertos' ? 'on' : '' ?>" href="?status=abertos">Abertos</a>
  <?php foreach (D_STATUS as $k => $v): ?><a class="<?= $filtro === $k ? 'on' : '' ?>" href="?status=<?= h($k) ?>"><?= h($v) ?></a><?php endforeach; ?>
  <a class="<?= $filtro === 'todos' ? 'on' : '' ?>" href="?status=todos">Todos</a>
</div>

<div class="card tabela"><table>
<tr><th>Dossiê</th><th>Prioridade</th><th>Suspeito</th><th>E-mail</th><th>IP principal</th><th>Crime (bot)</th><th>Provas</th><th>Status</th><th>Recebido</th></tr>
<?php foreach ($lista as $d):
    $dados = json_decode((string) $d['dados_suspeito'], true) ?: [];
    $np = $pdo->prepare("SELECT COUNT(*) FROM provas WHERE id_dossie = :i"); $np->execute([':i' => $d['id_dossie']]); ?>
<tr onclick="location.href='dossie.php?id=<?= (int) $d['id_dossie'] ?>'">
  <td><a href="dossie.php?id=<?= (int) $d['id_dossie'] ?>"><b>#<?= (int) $d['id_dossie'] ?></b></a></td>
  <td><span class="badge p-<?= h($d['prioridade']) ?>"><?= h(strtoupper($d['prioridade'])) ?></span></td>
  <td><?= h($d['nome_s'] ?? ('ID ' . $d['id_suspeito'])) ?></td>
  <td><?= h($d['email_s'] ?? '') ?></td>
  <td class="mono"><?= h($dados['suspeito']['ip_principal'] ?? '—') ?></td>
  <td><?= h(rot_cat($d['categoria'])) ?> <small>(<?= (int) $d['pontuacao_max'] ?>)</small></td>
  <td><?= (int) $np->fetchColumn() ?> prints</td>
  <td><span class="badge s-<?= h($d['status']) ?>"><?= h(D_STATUS[$d['status']]) ?></span></td>
  <td><?= h(d_data($d['criado_em'])) ?></td></tr>
<?php endforeach; if (!$lista): ?><tr><td colspan="9" class="vazio">Nenhum dossiê neste filtro.</td></tr><?php endif; ?>
</table></div>
<?php empresa_rodape();
