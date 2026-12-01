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
