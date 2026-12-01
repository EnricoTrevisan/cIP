<?php
session_start();
require_once 'conexao.php'; // Ajuste o caminho se o arquivo de conexão estiver em outra pasta

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $senha = $_POST['senha'] ?? '';

    if (!empty($email) && !empty($senha)) {
        $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE email = :email");
        $stmt->execute([':email' => $email]);
        $usuario = $stmt->fetch();

        if ($usuario && password_verify($senha, $usuario['senha'])) {
            // Regenera o ID da sessão por segurança
            session_regenerate_id(true);

            $_SESSION['usuario_id'] = $usuario['id_usuarios'];
            $_SESSION['usuario_nome'] = $usuario['nome'];
            $_SESSION['usuario_email'] = $usuario['email'];

            // Registra IP/navegador do login (usado nos dossiês de moderação)
            try {
                require_once __DIR__ . '/moderacao/coletor.php';
                ColetorEvidencias::registrarAcesso($pdo, (int) $usuario['id_usuarios'], 'login');
            } catch (Throwable $e) { error_log('Registro de acesso falhou: ' . $e->getMessage()); }

            // Redireciona para o chat (ajuste o caminho se necessário)
            header("Location: encontrar-pessoas.php");
            exit;
        } else {
            $_SESSION['erro'] = "E-mail ou senha inválidos!";
            header("Location: login.php");
            exit;
        }
    } else {
        $_SESSION['erro'] = "Preencha todos os campos!";
        header("Location: login.php");
        exit;
    }
} else {
    header("Location: login.php");
    exit;
}
?>