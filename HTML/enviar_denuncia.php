<?php
session_start();
require_once 'conexao.php';
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['usuario_id']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(403);
    echo json_encode(['ok' => false]);
    exit;
}
$denunciante = (int) $_SESSION['usuario_id'];
$denunciado  = (int) ($_POST['id_denunciado'] ?? 0);
$oque        = trim((string) ($_POST['oque'] ?? ''));
$descricao   = trim((string) ($_POST['descricao'] ?? ''));

if ($denunciado <= 0 || $denunciado === $denunciante || $oque === '') {
    http_response_code(422);
    echo json_encode(['ok' => false]);
    exit;
}

$st = $pdo->prepare("SELECT data_nascimento FROM usuarios WHERE id_usuarios = :id");
$st->execute([':id' => $denunciante]);
$nasc = $st->fetchColumn();
$menor = 0;
if ($nasc) {
    try { $menor = ((new DateTime($nasc))->diff(new DateTime('today'))->y < 18) ? 1 : 0; } catch (Exception $e) {}
}

$pdo->prepare("INSERT INTO alertas_moderacao
    (id_mensagem, id_remetente, id_destinatario, origem, categoria, pontuacao, prioridade, gatilhos, trecho, possivel_menor)
    VALUES (NULL, :den, :dnte, 'denuncia', :c, 0, :p, :g, :t, :pm)")
    ->execute([
        ':den' => $denunciado, ':dnte' => $denunciante,
        ':c' => mb_substr($oque, 0, 40),
        ':p' => $menor ? 'alta' : 'media',
        ':g' => 'Denúncia feita por usuário',
        ':t' => mb_substr($descricao, 0, 1000),
        ':pm' => $menor,
    ]);
$id = (int) $pdo->lastInsertId();
$pdo->prepare("INSERT INTO alerta_historico (id_alerta, acao, detalhe) VALUES (:a, 'denuncia_recebida', :d)")
    ->execute([':a' => $id, ':d' => 'Denúncia manual de um usuário']);
echo json_encode(['ok' => true]);
