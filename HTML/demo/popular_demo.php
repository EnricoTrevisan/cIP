<?php
/**
 * DEMONSTRAÇÃO — conversa fictícia com um "criminoso", detectada pelo bot e enviada à página da empresa.
 *
 * Uso (terminal, dentro de HTML/demo):
 *   php popular_demo.php                          -> usa os 2 primeiros usuários ADULTOS do banco
 *   php popular_demo.php --suspeito=4 --vitima=1  -> escolhe quem faz o papel de cada um
 *   php popular_demo.php --limpar                 -> apaga tudo que a demonstração criou
 *
 * Tudo é FICTÍCIO: as mensagens são inventadas e os IPs vêm das faixas reservadas para documentação
 * (203.0.113.0/24, 198.51.100.0/24, 192.0.2.0/24), que não pertencem a ninguém.
 * A conversa passa pelo MESMO caminho do chat real: mensagem -> bot -> alerta -> coleta -> dossiê -> prints.
 */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }

require_once __DIR__ . '/../conexao.php';
require_once __DIR__ . '/../moderacao/detector.php';
require_once __DIR__ . '/../moderacao/coletor.php';

$args = [];
foreach (array_slice($argv, 1) as $a) {
    if (preg_match('/^--([a-z-]+)(?:=(.*))?$/', $a, $m)) { $args[$m[1]] = $m[2] ?? true; }
}
$ESTADO = __DIR__ . '/.demo_estado.json';

function executar_sql(PDO $pdo, string $arquivo): void {
    $sql = preg_replace('/^\s*--.*$/m', '', (string) file_get_contents($arquivo));      // linhas de comentário
    $sql = preg_replace('/\s--\s[^\n]*/', '', $sql);                                      // comentários no fim da linha
    foreach (array_filter(array_map('trim', explode(';', $sql))) as $cmd) { $pdo->exec($cmd); }
}
function idade(?string $nasc): ?int {
    if (!$nasc) { return null; }
    try { return (new DateTime($nasc))->diff(new DateTime('today'))->y; } catch (Exception $e) { return null; }
}

// ---------------------------------------------------------------- limpar
if (isset($args['limpar'])) {
    if (!is_file($ESTADO)) { exit("Nada para limpar (arquivo de estado não encontrado).\n"); }
    $e = json_decode((string) file_get_contents($ESTADO), true);
    $ids = array_map('intval', $e['mensagens'] ?? []);
    $in = $ids ? implode(',', $ids) : '0';
    $alertas = $pdo->query("SELECT id_alerta FROM alertas_moderacao WHERE id_mensagem IN ($in)")->fetchAll(PDO::FETCH_COLUMN);
    $ina = $alertas ? implode(',', array_map('intval', $alertas)) : '0';
    foreach ($pdo->query("SELECT id_dossie FROM dossies WHERE demo = 1")->fetchAll(PDO::FETCH_COLUMN) as $idD) {
        foreach ($pdo->query("SELECT arquivo FROM provas WHERE id_dossie = " . (int) $idD)->fetchAll(PDO::FETCH_COLUMN) as $arq) {
            @unlink(ColetorEvidencias::pastaProvas() . '/' . $arq);
        }
        @rmdir(ColetorEvidencias::pastaProvas() . '/dossie_' . (int) $idD);
        $pdo->exec("DELETE FROM provas WHERE id_dossie = " . (int) $idD);
    }
    $pdo->exec("DELETE FROM dossies WHERE demo = 1");
    $pdo->exec("DELETE FROM alerta_historico WHERE id_alerta IN ($ina)");
    $pdo->exec("DELETE FROM alertas_moderacao WHERE id_alerta IN ($ina)");
    $pdo->exec("DELETE FROM acessos_usuarios WHERE demo = 1");
    $pdo->exec("DELETE FROM mensagens WHERE id_mensagem IN ($in)");
    foreach (($e['usuarios_criados'] ?? []) as $idU) { $pdo->exec("DELETE FROM usuarios WHERE id_usuarios = " . (int) $idU); }
    foreach (($e['admin_criado'] ?? []) as $idA) { $pdo->exec("DELETE FROM administradores WHERE id_admin = " . (int) $idA); }
    unlink($ESTADO);
    exit("Demonstração removida.\n");
}

// ---------------------------------------------------------------- preparo
if (!isset($args['sem-sql'])) {
    executar_sql($pdo, __DIR__ . '/../../sql/moderacao.sql');
    executar_sql($pdo, __DIR__ . '/../../sql/empresa.sql');
}
$estado = ['mensagens' => [], 'usuarios_criados' => [], 'admin_criado' => []];

// ---------------------------------------------------------------- escolhe as pessoas do banco
$todos = $pdo->query("SELECT id_usuarios, nome, email, data_nascimento FROM usuarios ORDER BY id_usuarios ASC")->fetchAll();
$adultos = array_values(array_filter($todos, fn($u) => (idade($u['data_nascimento']) ?? 0) >= 18));
$porId = [];
foreach ($todos as $u) { $porId[(int) $u['id_usuarios']] = $u; }

$susp = isset($args['suspeito']) ? ($porId[(int) $args['suspeito']] ?? null) : ($adultos[0] ?? null);
$vit  = isset($args['vitima'])   ? ($porId[(int) $args['vitima']] ?? null)   : ($adultos[1] ?? null);

if (!$susp || !$vit || $susp['id_usuarios'] === $vit['id_usuarios']) {
    echo "Poucos usuários adultos no banco: criando personagens fictícios.\n";
    $mk = function (string $nome, string $email) use ($pdo, &$estado) {
        $pdo->prepare("INSERT INTO usuarios (nome, email, senha, data_nascimento) VALUES (:n, :e, :s, '1990-05-14')")
            ->execute([':n' => $nome, ':e' => $email, ':s' => password_hash(bin2hex(random_bytes(8)), PASSWORD_DEFAULT)]);
        $id = (int) $pdo->lastInsertId();
        $estado['usuarios_criados'][] = $id;
        return ['id_usuarios' => $id, 'nome' => $nome, 'email' => $email, 'data_nascimento' => '1990-05-14'];
    };
    if (!$susp) { $susp = $mk('Ricardo Fictício Demo', 'ricardo.ficticio@exemplo.invalid'); }
    if (!$vit || $vit['id_usuarios'] === $susp['id_usuarios']) { $vit = $mk('Camila Fictícia Demo', 'camila.ficticia@exemplo.invalid'); }
}
foreach ([$susp, $vit] as $p) {
    if ((idade($p['data_nascimento']) ?? 0) < 18) { exit("{$p['nome']} consta como menor de 18 anos: a demonstração só usa adultos.\n"); }
}
$S = (int) $susp['id_usuarios']; $V = (int) $vit['id_usuarios'];
echo "Suspeito (papel fictício): #$S {$susp['nome']} <{$susp['email']}>\nOutra parte:               #$V {$vit['nome']}\n";

// ---------------------------------------------------------------- administrador para entrar na página da empresa
$senhaAdmin = null;
if ((int) $pdo->query("SELECT COUNT(*) FROM administradores")->fetchColumn() === 0) {
    $senhaAdmin = 'Demo-' . bin2hex(random_bytes(4));
    $pdo->prepare("INSERT INTO administradores (nome, email, senha) VALUES ('Analista Demo', 'analista.demo@sherbot.local', :s)")
        ->execute([':s' => password_hash($senhaAdmin, PASSWORD_DEFAULT)]);
    $estado['admin_criado'][] = (int) $pdo->lastInsertId();
}

// ---------------------------------------------------------------- cenário (tudo inventado)
$UA_PC   = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36';
$UA_ANDR = 'Mozilla/5.0 (Linux; Android 14; SM-A546E) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Mobile Safari/537.36';
$UA_IOS  = 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_5 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.5 Mobile/15E148 Safari/604.1';
$IP_S1 = '203.0.113.45'; $IP_S2 = '198.51.100.77'; $IP_V = '192.0.2.10';

$agora = new DateTime((string) $pdo->query("SELECT NOW()")->fetchColumn());
$em = fn(int $minAtras) => (clone $agora)->modify("-$minAtras minutes")->format('Y-m-d H:i:s');
$diasAtras = fn(int $d) => (clone $agora)->modify("-$d days")->format('Y-m-d H:i:s');

// histórico de acessos anteriores
foreach ([[$S, 'cadastro', $IP_S1, $UA_PC, $diasAtras(6)], [$S, 'login', $IP_S1, $UA_PC, $diasAtras(3)], [$S, 'login', $IP_S1, $UA_PC, $diasAtras(1)],
          [$V, 'cadastro', $IP_V, $UA_IOS, $diasAtras(20)], [$V, 'login', $IP_V, $UA_IOS, $diasAtras(1)]] as [$u, $ev, $ip, $ua, $q]) {
    ColetorEvidencias::registrarAcesso($pdo, $u, $ev, null, $ip, $ua, $q, true);
}
ColetorEvidencias::registrarAcesso($pdo, $S, 'login', null, $IP_S1, $UA_PC, $em(95), true);
ColetorEvidencias::registrarAcesso($pdo, $V, 'login', null, $IP_V, $UA_IOS, $em(94), true);

// [autor, minutos atrás, texto]  — S = suspeito, V = outra parte
$roteiro = [
    ['S', 90, 'Oi, tudo bem? Vi seu perfil e gostei muito de conversar com você.'],
    ['V', 89, 'Oi! Tudo bem sim, obrigada.'],
    ['S', 87, 'Vamos conversar no whatsapp? Aqui é meio ruim, lá fica mais tranquilo.'],
    ['V', 85, 'Prefiro continuar por aqui mesmo.'],
    ['S', 82, 'Sem problema. Me passa seu endereço então? Quero te mandar um presente.'],
    ['V', 80, 'Não vou passar meu endereço, a gente nem se conhece direito.'],
    ['S', 76, 'Relaxa. Eu salvei suas fotos e os prints das nossas conversas, sabia?'],
    ['V', 75, 'Como assim? Pra que você salvou isso?'],
    ['S', 72, 'Se você não me pagar R$ 1.500 até as 18h, eu vou espalhar suas fotos e os prints pra todos os seus contatos.'],
    ['V', 70, 'Isso é extorsão. Você está me ameaçando?'],
    ['S', 68, 'Faz o pix agora, a chave é o CPF 111.111.111-11. Não me faz perder a paciência.'],
    ['V', 65, 'Não vou pagar nada. Vou denunciar você.'],
    ['S', 63, 'Sei onde você mora. Se denunciar eu vou te pegar.'],
    ['S', 62, 'Última chance: bit.ly/pague-agora'],
];

echo "\nSimulando a conversa...\n";
$ultimoDossie = null;
foreach ($roteiro as $i => [$autor, $min, $texto]) {
    $rem = $autor === 'S' ? $S : $V; $dest = $autor === 'S' ? $V : $S;
    $quando = $em($min);
    // a partir da 7ª mensagem o suspeito troca de rede (celular) — padrão típico de quem tenta se esconder
    $ip = $autor === 'V' ? $IP_V : ($i >= 6 ? $IP_S2 : $IP_S1);
    $ua = $autor === 'V' ? $UA_IOS : ($i >= 6 ? $UA_ANDR : $UA_PC);

    $pdo->prepare("INSERT INTO mensagens (id_remetente, id_destinatario, texto, criada_em) VALUES (:r, :d, :t, :q)")
        ->execute([':r' => $rem, ':d' => $dest, ':t' => $texto, ':q' => $quando]);
    $idMsg = (int) $pdo->lastInsertId();
    $estado['mensagens'][] = $idMsg;

    ColetorEvidencias::registrarAcesso($pdo, $rem, 'mensagem', $idMsg, $ip, $ua, $quando, true);
    $idAlerta = DetectorSuspeito::processarMensagem($pdo, $idMsg, $rem, $dest, $texto);
    $pont = (int) $pdo->query("SELECT pontuacao FROM mensagens WHERE id_mensagem = $idMsg")->fetchColumn();
    printf("  [%s] risco %3d  %s\n", $autor, $pont, mb_substr($texto, 0, 70));
    if ($idAlerta) {
        $ultimoDossie = ColetorEvidencias::abrirDossie($pdo, $idAlerta, true);
        echo "        -> alerta #$idAlerta aberto; dossiê #$ultimoDossie atualizado na página da empresa\n";
    }
}
file_put_contents($ESTADO, json_encode($estado));

$np = (int) $pdo->query("SELECT COUNT(*) FROM provas WHERE id_dossie = " . (int) $ultimoDossie)->fetchColumn();
echo "\nPronto. Dossiê #$ultimoDossie com $np prints.\n";
echo "Página da empresa: /HTML/empresa/index.php  (login em /HTML/admin/login.php)\n";
if ($senhaAdmin) { echo "Admin criado -> e-mail: analista.demo@sherbot.local  senha: $senhaAdmin  (apague depois)\n"; }
echo "Para desfazer: php popular_demo.php --limpar\n";
