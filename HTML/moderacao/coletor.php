<?php
/**
 * Coletor de evidências do Sherbot Holmes.
 *  - registrarAcesso(): guarda IP + navegador em cadastro/login/mensagem.
 *  - abrirDossie(): quando o bot abre um alerta, junta os dados do suspeito, o histórico de IPs,
 *    a conversa e os prints, e entrega tudo à página da empresa (tabela `dossies`).
 * O bot NÃO aciona a polícia: o analista da empresa revisa e decide (ver HTML/empresa/).
 */
require_once __DIR__ . '/imagem_prova.php';

final class ColetorEvidencias
{
    /** Se o site ficar atrás de proxy/Cloudflare, liste aqui o IP do proxy para confiar no X-Forwarded-For. */
    private const PROXIES_CONFIAVEIS = [];
    private const ROTULOS = ['aliciamento' => 'aliciamento', 'conteudo_sexual' => 'conteúdo sexual', 'encontro_presencial' => 'encontro presencial',
        'ameaca' => 'ameaça', 'extorsao' => 'extorsão', 'golpe' => 'golpe/fraude', 'dados_pessoais' => 'dados pessoais', 'risco_vida' => 'risco à vida'];

    public static function pastaProvas(): string
    {
        return dirname(__DIR__) . '/empresa/provas';
    }

    public static function ipCliente(): string
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        if (in_array($ip, self::PROXIES_CONFIAVEIS, true) && !empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $cand = trim(explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0]);
            if (filter_var($cand, FILTER_VALIDATE_IP)) { $ip = $cand; }
        }
        return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
    }

    public static function registrarAcesso(PDO $pdo, int $idUsuario, string $evento, ?int $idMensagem = null,
                                           ?string $ip = null, ?string $ua = null, ?string $quando = null, bool $demo = false): void
    {
        $ip = $ip ?? self::ipCliente();
        $ua = mb_substr($ua ?? ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);
        $cols = 'id_usuario, evento, ip, user_agent, id_mensagem, demo';
        $vals = ':u, :e, :ip, :ua, :m, :d';
        $par = [':u' => $idUsuario, ':e' => $evento, ':ip' => $ip, ':ua' => $ua, ':m' => $idMensagem, ':d' => $demo ? 1 : 0];
        if ($quando) { $cols .= ', criado_em'; $vals .= ', :q'; $par[':q'] = $quando; }
        $pdo->prepare("INSERT INTO acessos_usuarios ($cols) VALUES ($vals)")->execute($par);
    }

    /** Navegador/sistema em linguagem humana (simples, suficiente para o relatório). */
    public static function descreverDispositivo(?string $ua): string
    {
        if (!$ua) { return 'não informado'; }
        $nav = 'Navegador desconhecido';
        foreach (['Edg' => 'Edge', 'OPR' => 'Opera', 'Firefox' => 'Firefox', 'Chrome' => 'Chrome', 'Safari' => 'Safari'] as $k => $v) {
            if (stripos($ua, $k) !== false) { $nav = $v; break; }
        }
        $so = 'SO desconhecido';
        foreach (['Windows' => 'Windows', 'Android' => 'Android', 'iPhone' => 'iOS', 'iPad' => 'iPadOS', 'Mac OS' => 'macOS', 'Linux' => 'Linux'] as $k => $v) {
            if (stripos($ua, $k) !== false) { $so = $v; break; }
        }
        return "$nav em $so";
    }

    private static function idade(?string $nasc): ?int
    {
        if (!$nasc) { return null; }
        try { return (new DateTime($nasc))->diff(new DateTime('today'))->y; } catch (Exception $e) { return null; }
    }

    /**
     * Monta (ou atualiza) o dossiê do par suspeito/vítima a partir de um alerta e gera os prints.
     * Retorna o id do dossiê.
     */
    public static function abrirDossie(PDO $pdo, int $idAlerta, bool $demo = false): int
    {
        $st = $pdo->prepare("SELECT * FROM alertas_moderacao WHERE id_alerta = :i");
        $st->execute([':i' => $idAlerta]);
        $al = $st->fetch();
        if (!$al) { throw new RuntimeException("Alerta $idAlerta não existe"); }
        $idS = (int) $al['id_remetente'];
        $idV = (int) $al['id_destinatario'];

        // --- dados cadastrais do suspeito e da outra parte ---
        $u = $pdo->prepare("SELECT id_usuarios, nome, email, data_nascimento FROM usuarios WHERE id_usuarios = :i");
        $u->execute([':i' => $idS]); $susp = $u->fetch() ?: [];
        $u->execute([':i' => $idV]); $vit = $u->fetch() ?: [];

        // --- IPs e dispositivos do suspeito ---
        $a = $pdo->prepare("SELECT ip, MIN(criado_em) AS primeiro, MAX(criado_em) AS ultimo, COUNT(*) AS acessos, MAX(user_agent) AS ua
                            FROM acessos_usuarios WHERE id_usuario = :i GROUP BY ip ORDER BY ultimo DESC");
        $a->execute([':i' => $idS]);
        $ips = [];
        foreach ($a->fetchAll() as $r) {
            $ips[] = ['ip' => $r['ip'], 'primeiro' => $r['primeiro'], 'ultimo' => $r['ultimo'], 'acessos' => (int) $r['acessos'],
                      'dispositivo' => self::descreverDispositivo($r['ua']), 'user_agent' => $r['ua']];
        }
        $ipPorMsg = [];
        $q = $pdo->prepare("SELECT id_mensagem, ip FROM acessos_usuarios WHERE id_usuario = :i AND id_mensagem IS NOT NULL");
        $q->execute([':i' => $idS]);
        foreach ($q->fetchAll() as $r) { $ipPorMsg[(int) $r['id_mensagem']] = $r['ip']; }

        // --- conversa integral do par ---
        $c = $pdo->prepare("SELECT * FROM mensagens WHERE (id_remetente = :a AND id_destinatario = :b) OR (id_remetente = :b2 AND id_destinatario = :a2)
                            ORDER BY id_mensagem ASC LIMIT 300");
        $c->execute([':a' => $idS, ':b' => $idV, ':b2' => $idV, ':a2' => $idS]);
        $conversa = [];
        foreach ($c->fetchAll() as $m) {
            $eS = ((int) $m['id_remetente'] === $idS);
            $conversa[] = [
                'id' => (int) $m['id_mensagem'], 'autor' => $eS ? 'suspeito' : 'vitima',
                'nome' => $eS ? ($susp['nome'] ?? 'Suspeito') : ($vit['nome'] ?? 'Outra parte'),
                'texto' => $m['texto'], 'hora' => $m['criada_em'], 'pontuacao' => (int) $m['pontuacao'],
                'ip' => $eS ? ($ipPorMsg[(int) $m['id_mensagem']] ?? null) : null,
            ];
        }
        $conversaJson = json_encode($conversa, JSON_UNESCAPED_UNICODE);
        $hash = hash('sha256', $conversaJson);

        // --- todos os alertas do par ---
        $t = $pdo->prepare("SELECT id_alerta, categoria, pontuacao, prioridade, gatilhos FROM alertas_moderacao
                            WHERE id_remetente = :s AND id_destinatario = :v ORDER BY id_alerta ASC");
        $t->execute([':s' => $idS, ':v' => $idV]);
        $alertas = $t->fetchAll();
        $ordem = ['media' => 1, 'alta' => 2, 'critica' => 3];
        $pontMax = 0; $prio = 'media'; $gat = []; $catMax = $al['categoria']; $cats = [];
        foreach ($alertas as $x) {
            if ((int) $x['pontuacao'] >= $pontMax) { $pontMax = (int) $x['pontuacao']; $catMax = $x['categoria']; }
            if ($ordem[$x['prioridade']] > $ordem[$prio]) { $prio = $x['prioridade']; }
            foreach (explode(' | ', (string) $x['gatilhos']) as $g) { if ($g !== '') { $gat[$g] = true; } }
            $cats[$x['categoria']] = true;
        }
        $dados = [
            'suspeito' => [
                'id' => $idS, 'nome' => $susp['nome'] ?? '', 'email' => $susp['email'] ?? '',
                'data_nascimento' => $susp['data_nascimento'] ?? null, 'idade' => self::idade($susp['data_nascimento'] ?? null),
                'ip_principal' => $ips[0]['ip'] ?? null, 'ips' => $ips,
            ],
            'vitima' => [
                'id' => $idV, 'nome' => $vit['nome'] ?? '', 'email' => $vit['email'] ?? '',
                'data_nascimento' => $vit['data_nascimento'] ?? null, 'idade' => self::idade($vit['data_nascimento'] ?? null),
            ],
            'categorias' => array_keys($cats),
            'gatilhos' => array_keys($gat),
            'alertas' => $alertas,
            'coletado_em' => date('Y-m-d H:i:s'),
            'categorias_rotulo' => implode(', ', array_map(fn($c) => self::ROTULOS[$c] ?? $c, array_keys($cats))),
        ];
        $idsAlertas = implode(',', array_column($alertas, 'id_alerta'));
        $resumo = 'Pontuação máxima ' . $pontMax . ' · categorias: ' . implode(', ', array_keys($cats)) . ' · gatilhos: ' . implode('; ', array_keys($gat));

        if (!ImagemProva::disponivel()) { $resumo .= ' · [prints não gerados: extensão GD do PHP desativada]'; }

        // --- reaproveita dossiê ainda não decidido do mesmo par ---
        $e = $pdo->prepare("SELECT id_dossie FROM dossies WHERE id_suspeito = :s AND id_vitima = :v AND status IN ('recebido','em_analise')
                            ORDER BY id_dossie DESC LIMIT 1");
        $e->execute([':s' => $idS, ':v' => $idV]);
        $idDossie = (int) $e->fetchColumn();
        $campos = [':cat' => $catMax, ':pm' => $pontMax, ':pr' => $prio, ':rb' => $resumo, ':ds' => json_encode($dados, JSON_UNESCAPED_UNICODE),
                   ':cj' => $conversaJson, ':h' => $hash, ':ia' => $idsAlertas];
        if ($idDossie) {
            $pdo->prepare("UPDATE dossies SET categoria=:cat, pontuacao_max=:pm, prioridade=:pr, resumo_bot=:rb, dados_suspeito=:ds,
                           conversa_json=:cj, hash_conversa=:h, ids_alertas=:ia WHERE id_dossie=:id")->execute($campos + [':id' => $idDossie]);
            $velhas = $pdo->prepare("SELECT arquivo FROM provas WHERE id_dossie = :d");
            $velhas->execute([':d' => $idDossie]);
            foreach ($velhas->fetchAll() as $v) { @unlink(self::pastaProvas() . '/' . $v['arquivo']); }
            $pdo->prepare("DELETE FROM provas WHERE id_dossie = :d")->execute([':d' => $idDossie]);
        } else {
            $pdo->prepare("INSERT INTO dossies (id_suspeito, id_vitima, ids_alertas, categoria, pontuacao_max, prioridade, resumo_bot,
                           dados_suspeito, conversa_json, hash_conversa, demo)
                           VALUES (:s, :v, :ia, :cat, :pm, :pr, :rb, :ds, :cj, :h, :demo)")
                ->execute([':s' => $idS, ':v' => $idV, ':ia' => $idsAlertas, ':cat' => $catMax, ':pm' => $pontMax, ':pr' => $prio, ':rb' => $resumo,
                           ':ds' => $campos[':ds'], ':cj' => $conversaJson, ':h' => $hash, ':demo' => $demo ? 1 : 0]);
            $idDossie = (int) $pdo->lastInsertId();
            $pdo->prepare("INSERT INTO alerta_historico (id_alerta, acao, detalhe) VALUES (:a, 'dossie_enviado_a_empresa', :d)")
                ->execute([':a' => $idAlerta, ':d' => "Dossiê #$idDossie criado com dados do suspeito, IPs e prints"]);
        }

        // --- prints ---
        $provas = ImagemProva::gerarProvas($conversa, [
            'id_dossie' => $idDossie, 'nome_suspeito' => $susp['nome'] ?? 'Suspeito', 'nome_vitima' => $vit['nome'] ?? 'Outra parte',
            'categoria' => $dados['categorias_rotulo'], 'hash' => $hash, 'limiar' => DetectorSuspeito::LIMIAR,
        ], self::pastaProvas());
        $ip = $pdo->prepare("INSERT INTO provas (id_dossie, arquivo, legenda, sha256, id_mensagem) VALUES (:d, :a, :l, :s, :m)");
        foreach ($provas as $p) {
            $ip->execute([':d' => $idDossie, ':a' => $p['arquivo'], ':l' => $p['legenda'], ':s' => $p['sha256'], ':m' => $p['id_mensagem']]);
        }
        return $idDossie;
    }
}
