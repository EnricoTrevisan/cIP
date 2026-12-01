-- Execute no banco "banco_textbox" DEPOIS de moderacao.sql (phpMyAdmin > SQL)
-- Não altera a tabela `usuarios`.

-- IPs/dispositivos dos usuários (cadastro, login e envio de mensagem)
CREATE TABLE IF NOT EXISTS acessos_usuarios (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  id_usuario  INT NOT NULL,
  evento      VARCHAR(20) NOT NULL,          -- cadastro | login | mensagem
  ip          VARCHAR(45) NOT NULL,
  user_agent  VARCHAR(255) NULL,
  id_mensagem INT NULL,
  demo        TINYINT(1) NOT NULL DEFAULT 0,
  criado_em   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_usuario (id_usuario, criado_em),
  INDEX idx_ip (ip)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Dossiê que o bot envia para a página da empresa
CREATE TABLE IF NOT EXISTS dossies (
  id_dossie      INT AUTO_INCREMENT PRIMARY KEY,
  id_suspeito    INT NOT NULL,
  id_vitima      INT NOT NULL,
  ids_alertas    VARCHAR(255) NOT NULL,
  categoria      VARCHAR(40) NOT NULL,
  pontuacao_max  SMALLINT NOT NULL DEFAULT 0,
  prioridade     VARCHAR(10) NOT NULL DEFAULT 'media',
  resumo_bot     TEXT NULL,
  dados_suspeito MEDIUMTEXT NOT NULL,        -- JSON congelado no momento da coleta
  conversa_json  MEDIUMTEXT NOT NULL,        -- JSON da conversa (prova preservada)
  hash_conversa  CHAR(64) NOT NULL,
  status         VARCHAR(20) NOT NULL DEFAULT 'recebido',  -- recebido | em_analise | aprovado | enviado_policia | arquivado
  id_admin       INT NULL,
  parecer        TEXT NULL,
  destino        VARCHAR(150) NULL,
  protocolo      VARCHAR(100) NULL,
  enviado_em     DATETIME NULL,
  demo           TINYINT(1) NOT NULL DEFAULT 0,
  criado_em      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  atualizado_em  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_status (status, prioridade),
  INDEX idx_par (id_suspeito, id_vitima)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Prints (imagens) gerados pelo bot como prova
CREATE TABLE IF NOT EXISTS provas (
  id_prova    INT AUTO_INCREMENT PRIMARY KEY,
  id_dossie   INT NOT NULL,
  arquivo     VARCHAR(200) NOT NULL,         -- caminho relativo a HTML/empresa/provas/
  legenda     VARCHAR(200) NOT NULL,
  sha256      CHAR(64) NOT NULL,
  id_mensagem INT NULL,
  criado_em   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_dossie (id_dossie)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
