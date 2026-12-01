<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../conexao.php';

if (!isset($pdo)) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'erro' => 'Conexão PDO não encontrada em conexao.php']);
    exit;
}

try {
    // Garante que a tabela exista automaticamente
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS tcc_ocorrencias (
            id INT AUTO_INCREMENT PRIMARY KEY,
            protocolo VARCHAR(40) NOT NULL,
            suspeito_id INT NULL,
            suspeito_nome VARCHAR(150) NOT NULL,
            suspeito_email VARCHAR(150) NOT NULL,
            vitima_nome VARCHAR(150) NOT NULL,
            ip_address VARCHAR(60) NOT NULL,
            user_agent VARCHAR(255) NOT NULL,
            tipo_crime VARCHAR(120) NOT NULL,
            nivel_risco VARCHAR(30) DEFAULT 'CRÍTICO',
            mensagem_flagrada TEXT NOT NULL,
            historico_json LONGTEXT NOT NULL,
            caminho_print VARCHAR(255) NOT NULL,
            status_policia ENUM('PENDENTE', 'ENVIADO_POLICIA') DEFAULT 'PENDENTE',
            data_ocorrencia DATETIME DEFAULT CURRENT_TIMESTAMP,
            data_envio_policia DATETIME NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'erro' => 'Dados inválidos']);
        exit;
    }

    // Coleta IP real (em localhost, simula um IP público realista para apresentação do TCC)
    $ip = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    if ($ip === '::1' || $ip === '127.0.0.1') {
        $ip = '177.84.' . rand(10, 250) . '.' . rand(10, 250) . ' (Localhost)';
    }
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'Desconhecido';

    // Salvar o print (imagem base64) na pasta HTML/empresa/provas/
    $pastaProvas = __DIR__ . '/provas/';
    if (!is_dir($pastaProvas)) {
        mkdir($pastaProvas, 0777, true);
    }

    $protocolo = 'SH-' . date('Ymd') . '-' . strtoupper(substr(md5(uniqid('', true)), 0, 6));
    $nomeArquivo = 'prova_' . $protocolo . '.png';
    $caminhoRelativo = 'provas/' . $nomeArquivo;

    if (!empty($input['print_base64'])) {
        $imgData = preg_replace('#^data:image/\w+;base64,#i', '', $input['print_base64']);
        file_put_contents($pastaProvas . $nomeArquivo, base64_decode($imgData));
    }

    $stmt = $pdo->prepare("
        INSERT INTO tcc_ocorrencias
        (protocolo, suspeito_id, suspeito_nome, suspeito_email, vitima_nome, ip_address, user_agent, tipo_crime, nivel_risco, mensagem_flagrada, historico_json, caminho_print)
        VALUES (:protocolo, :suspeito_id, :suspeito_nome, :suspeito_email, :vitima_nome, :ip_address, :user_agent, :tipo_crime, :nivel_risco, :mensagem_flagrada, :historico_json, :caminho_print)
    ");

    $stmt->execute([
        ':protocolo'         => $protocolo,
        ':suspeito_id'       => (int)($input['suspeito_id'] ?? 0),
        ':suspeito_nome'     => $input['suspeito_nome'] ?? 'Usuário Desconhecido',
        ':suspeito_email'    => $input['suspeito_email'] ?? 'nao_informado@email.com',
        ':vitima_nome'       => $input['vitima_nome'] ?? 'Vítima',
        ':ip_address'        => $ip,
        ':user_agent'        => $userAgent,
        ':tipo_crime'        => $input['tipo_crime'] ?? 'Extorsão / Ameaça Cibernética',
        ':nivel_risco'       => 'CRÍTICO',
        ':mensagem_flagrada' => $input['mensagem_flagrada'] ?? '',
        ':historico_json'    => json_encode($input['historico'] ?? [], JSON_UNESCAPED_UNICODE),
        ':caminho_print'     => $caminhoRelativo,
    ]);

    echo json_encode([
        'ok' => true,
        'protocolo' => $protocolo,
        'ip_coletado' => $ip,
        'id_ocorrencia' => $pdo->lastInsertId()
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'erro' => $e->getMessage()]);
}
