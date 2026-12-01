<?php
session_start();
require_once 'conexao.php';
require_once __DIR__ . '/moderacao/detector.php';
require_once __DIR__ . '/moderacao/coletor.php';
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['usuario_id']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(403);
    echo json_encode(['ok' => false]);
    exit;
}

$remetente    = (int) $_SESSION['usuario_id'];
$destinatario = (int) ($_POST['id_destinatario'] ?? 0);
$texto        = trim((string) ($_POST['texto'] ?? ''));

if ($destinatario <= 0 || $destinatario === $remetente || $texto === '' || mb_strlen($texto) > 2000) {
    http_response_code(422);
    echo json_encode(['ok' => false]);
    exit;
}

$st = $pdo->prepare("SELECT 1 FROM usuarios WHERE id_usuarios = :id");
$st->execute([':id' => $destinatario]);
if (!$st->fetch()) {
    http_response_code(404);
    echo json_encode(['ok' => false]);
    exit;
}

$pdo->prepare("INSERT INTO mensagens (id_remetente, id_destinatario, texto) VALUES (:r, :d, :t)")
    ->execute([':r' => $remetente, ':d' => $destinatario, ':t' => $texto]);
$id = (int) $pdo->lastInsertId();

// O bot analisa em silêncio: se falhar, a mensagem continua sendo entregue.
// O remetente NÃO é avisado de que a mensagem foi sinalizada.
try {
    ColetorEvidencias::registrarAcesso($pdo, $remetente, 'mensagem', $id);   // IP + navegador de quem enviou
    $idAlerta = DetectorSuspeito::processarMensagem($pdo, $id, $remetente, $destinatario, $texto);
    if ($idAlerta) {
        // Alerta aberto: o bot coleta dados + IPs + prints e envia o dossiê para a página da empresa (HTML/empresa/)
        ColetorEvidencias::abrirDossie($pdo, $idAlerta);
    }
} catch (Throwable $e) {
    error_log('Moderação falhou: ' . $e->getMessage());
}

echo json_encode(['ok' => true, 'id' => $id]);
