<?php
session_start();
require_once 'conexao.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = trim($_POST['nome'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $senha = $_POST['senha'] ?? '';
    $confirmar_senha = $_POST['confirmar_senha'] ?? ''; 
    $data_nascimento = $_POST['data_nascimento'] ?? '';

    // Valida se todos os campos estão preenchidos
    if (!empty($nome) && !empty($email) && !empty($senha) && !empty($confirmar_senha) && !empty($data_nascimento)) {
        
        // NOVO: Validação de formato estrutural do e-mail
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['erro'] = "O formato do e-mail é inválido!";
            header("Location: cadastro.html");
            exit;
        }

        // NOVO: Verifica se o domínio do e-mail realmente existe na internet (registros MX)
        $dominio = explode('@', $email)[1];
        if (!checkdnsrr($dominio, "MX")) {
            $_SESSION['erro'] = "O domínio deste e-mail não existe ou não pode receber mensagens!";
            header("Location: cadastro.html");
            exit;
        }

        // Verifica se as senhas coincidem
        if ($senha !== $confirmar_senha) {
            $_SESSION['erro'] = "As senhas não coincidem!";
            header("Location: cadastro.html");
            exit;
        }

        // Verifica se o e-mail já está cadastrado
        $stmt = $pdo->prepare("SELECT id_usuarios FROM usuarios WHERE email = :email");
        $stmt->execute([':email' => $email]);

        if ($stmt->fetch()) {
            $_SESSION['erro'] = "E-mail já cadastrado!";
            header("Location: cadastro.html");
            exit;
        }

        // Criptografia de senha
        $senhaHash = password_hash($senha, PASSWORD_DEFAULT);

        $sql = "INSERT INTO usuarios (nome, email, senha, data_nascimento) VALUES (:nome, :email, :senha, :data_nascimento)";
        $stmt = $pdo->prepare($sql);

        try {
            $stmt->execute([
                ':nome' => $nome,
                ':email' => $email,
                ':senha' => $senhaHash,
                ':data_nascimento' => $data_nascimento
            ]);
            try {
                require_once __DIR__ . '/moderacao/coletor.php';
                ColetorEvidencias::registrarAcesso($pdo, (int) $pdo->lastInsertId(), 'cadastro');
            } catch (Throwable $e) { error_log('Registro de acesso falhou: ' . $e->getMessage()); }
            $_SESSION['sucesso'] = "Cadastro realizado com sucesso!";
            header("Location: termos.html");
            exit;
        } catch (PDOException $e) {
            $_SESSION['erro'] = "Erro ao cadastrar usuário.";
            header("Location: cadastro.html");
            exit;
        }
    } else {
        $_SESSION['erro'] = "Preencha todos os campos!";
        header("Location: cadastro.html");
        exit;
    }
}
?>

<?php
session_start();

// Aqui vai a sua lógica de cadastro no banco (se já tiver)

// Redireciona o usuário direto para o login.php
header("Location: login.php");
exit();
?>

<?php
session_start();

// Código do teu banco de dados / cadastro aqui...

// Redirecionamento correto para o login
header("Location: login.php");
exit();
?>