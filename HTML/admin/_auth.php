<?php
session_name('SHERBOT_ADMIN');           // sessão separada da dos usuários
session_start();
require_once __DIR__ . '/../conexao.php';

function admin_exigir(): array {
    if (empty($_SESSION['admin_id'])) { header('Location: login.php'); exit; }
    return ['id' => (int) $_SESSION['admin_id'], 'nome' => $_SESSION['admin_nome'] ?? 'Admin'];
}
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(32)); }
    return $_SESSION['csrf'];
}
function csrf_validar(): void {
    if (!hash_equals($_SESSION['csrf'] ?? '', (string) ($_POST['csrf'] ?? ''))) {
        http_response_code(400); exit('Requisição inválida.');
    }
}
function h($v): string { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); }

const STATUS_ROTULO = [
    'pendente' => 'Pendente', 'em_analise' => 'Em análise', 'falso_positivo' => 'Falso positivo',
    'confirmado' => 'Confirmado', 'encaminhado_policia' => 'Encaminhado à polícia',
];
