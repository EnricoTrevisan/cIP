<?php
session_start();
require_once 'conexao.php';
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['usuario_id'])) {
    http_response_code(403);
    echo json_encode(['ok' => false]);
    exit;
}
$eu    = (int) $_SESSION['usuario_id'];
$outro = (int) ($_GET['id'] ?? 0);
$apos  = (int) ($_GET['apos'] ?? 0);

$st = $pdo->prepare("SELECT id_mensagem, id_remetente, texto, criada_em FROM mensagens
    WHERE id_mensagem > :apos
      AND ((id_remetente = :eu AND id_destinatario = :o) OR (id_remetente = :o2 AND id_destinatario = :eu2))
    ORDER BY id_mensagem ASC LIMIT 200");
$st->execute([':apos' => $apos, ':eu' => $eu, ':o' => $outro, ':o2' => $outro, ':eu2' => $eu]);

$out = [];
foreach ($st->fetchAll() as $m) {
    $out[] = [
        'id'    => (int) $m['id_mensagem'],
        'minha' => ((int) $m['id_remetente'] === $eu),
        'texto' => $m['texto'],
        'hora'  => $m['criada_em'],
    ];
}
echo json_encode(['ok' => true, 'mensagens' => $out]);
