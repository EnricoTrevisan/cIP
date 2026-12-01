<?php
// Uso (apenas pelo terminal):  php criar_admin.php "Nome" email@exemplo.com senha
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require_once __DIR__ . '/../conexao.php';
[$_, $nome, $email, $senha] = array_pad($argv, 4, null);
if (!$nome || !$email || !$senha || strlen($senha) < 8) { exit("Uso: php criar_admin.php \"Nome\" email senha(min. 8)\n"); }
$pdo->prepare("INSERT INTO administradores (nome, email, senha) VALUES (:n, :e, :s)")
    ->execute([':n' => $nome, ':e' => $email, ':s' => password_hash($senha, PASSWORD_DEFAULT)]);
echo "Administrador criado.\n";
