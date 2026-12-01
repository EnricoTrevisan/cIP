<?php
/** Base da página da empresa: reaproveita a sessão e os administradores do painel de moderação. */
require_once __DIR__ . '/../admin/_auth.php';

function empresa_exigir(): array {
    if (empty($_SESSION['admin_id'])) { header('Location: ../admin/login.php'); exit; }
    return ['id' => (int) $_SESSION['admin_id'], 'nome' => $_SESSION['admin_nome'] ?? 'Analista'];
}

const D_STATUS = [
    'recebido' => 'Recebido do bot', 'em_analise' => 'Em análise', 'aprovado' => 'Aprovado para envio',
    'enviado_policia' => 'Enviado à polícia', 'arquivado' => 'Arquivado',
];
const D_CATEGORIA = [
    'aliciamento' => 'Aliciamento', 'conteudo_sexual' => 'Conteúdo sexual', 'encontro_presencial' => 'Encontro presencial',
    'ameaca' => 'Ameaça', 'extorsao' => 'Extorsão', 'golpe' => 'Golpe / fraude', 'dados_pessoais' => 'Dados pessoais',
    'risco_vida' => 'Risco à vida', 'suspeita' => 'Suspeita',
];
function rot_cat(string $c): string { return D_CATEGORIA[$c] ?? ucfirst($c); }

function dossie_carregar(PDO $pdo, int $id): ?array {
    $st = $pdo->prepare("SELECT * FROM dossies WHERE id_dossie = :i");
    $st->execute([':i' => $id]);
    $d = $st->fetch();
    if (!$d) { return null; }
    $d['dados']    = json_decode((string) $d['dados_suspeito'], true) ?: [];
    $d['conversa'] = json_decode((string) $d['conversa_json'], true) ?: [];
    $p = $pdo->prepare("SELECT * FROM provas WHERE id_dossie = :i ORDER BY id_prova ASC");
    $p->execute([':i' => $id]);
    $d['provas'] = $p->fetchAll();
    return $d;
}

/** Mantém a fila antiga (alertas_moderacao) coerente com a decisão tomada na página da empresa. */
function dossie_sincronizar_alertas(PDO $pdo, array $d, string $novoStatus, int $adminId, string $notas, ?string $protocolo): void {
    $mapa = ['em_analise' => 'em_analise', 'aprovado' => 'confirmado', 'enviado_policia' => 'encaminhado_policia', 'arquivado' => 'falso_positivo'];
    if (!isset($mapa[$novoStatus])) { return; }
    foreach (array_filter(array_map('intval', explode(',', (string) $d['ids_alertas']))) as $idA) {
        $pdo->prepare("UPDATE alertas_moderacao SET status = :s, id_admin = :a, notas = :n, protocolo_policial = COALESCE(:p, protocolo_policial) WHERE id_alerta = :i")
            ->execute([':s' => $mapa[$novoStatus], ':a' => $adminId, ':n' => $notas ?: null, ':p' => $protocolo, ':i' => $idA]);
        $pdo->prepare("INSERT INTO alerta_historico (id_alerta, id_admin, acao, detalhe) VALUES (:i, :a, :ac, :d)")
            ->execute([':i' => $idA, ':a' => $adminId, ':ac' => 'empresa_' . $novoStatus, ':d' => mb_substr($notas, 0, 500)]);
    }
}

function d_data(?string $s, string $f = 'd/m/Y H:i'): string {
    return $s ? date($f, strtotime($s)) : '—';
}

function empresa_topo(string $titulo, array $admin, string $ativo = ''): void { ?>
<!DOCTYPE html><html lang="pt-BR"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($titulo) ?> · Sherbot Holmes</title>
<link rel="stylesheet" href="../../assets/empresa.css"></head><body>
<header class="topo"><div class="marca"><span class="lupa">&#9906;</span> <strong>Sherbot Holmes</strong> <em>Central de Casos</em></div>
<nav><a class="<?= $ativo === 'casos' ? 'on' : '' ?>" href="index.php">Dossiês</a>
<a href="../admin/index.php">Fila do bot</a></nav>
<div class="quem"><?= h($admin['nome']) ?> · <a href="../admin/logout.php">Sair</a></div></header>
<main class="pagina">
<?php }

function empresa_rodape(): void { echo "</main></body></html>"; }
