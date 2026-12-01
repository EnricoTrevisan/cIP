-- Execute no banco "banco_textbox" (phpMyAdmin > SQL)
-- Não altera a tabela `usuarios`.

CREATE TABLE IF NOT EXISTS mensagens (
  id_mensagem     INT AUTO_INCREMENT PRIMARY KEY,
  id_remetente    INT NOT NULL,
  id_destinatario INT NOT NULL,
  texto           TEXT NOT NULL,
  pontuacao       SMALLINT NOT NULL DEFAULT 0,
  criada_em       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_par (id_remetente, id_destinatario, id_mensagem),
  INDEX idx_data (criada_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS administradores (
  id_admin  INT AUTO_INCREMENT PRIMARY KEY,
  nome      VARCHAR(100) NOT NULL,
  email     VARCHAR(150) NOT NULL UNIQUE,
  senha     VARCHAR(255) NOT NULL,
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS alertas_moderacao (
  id_alerta         INT AUTO_INCREMENT PRIMARY KEY,
  id_mensagem       INT NULL,
  id_remetente      INT NOT NULL,            -- quem enviou / quem foi denunciado
  id_destinatario   INT NOT NULL,            -- quem recebeu / quem denunciou
  origem            ENUM('bot','denuncia') NOT NULL DEFAULT 'bot',
  categoria         VARCHAR(40) NOT NULL,
  pontuacao         SMALLINT NOT NULL DEFAULT 0,
  prioridade        ENUM('media','alta','critica') NOT NULL DEFAULT 'media',
  gatilhos          TEXT NULL,
  trecho            TEXT NULL,
  possivel_menor    TINYINT(1) NOT NULL DEFAULT 0,
  status            ENUM('pendente','em_analise','falso_positivo','confirmado','encaminhado_policia') NOT NULL DEFAULT 'pendente',
  id_admin          INT NULL,
  notas             TEXT NULL,
  protocolo_policial VARCHAR(100) NULL,
  criado_em         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  atualizado_em     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_status (status, prioridade, criado_em),
  INDEX idx_remetente (id_remetente)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS alerta_historico (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  id_alerta  INT NOT NULL,
  id_admin   INT NULL,
  acao       VARCHAR(60) NOT NULL,
  detalhe    TEXT NULL,
  criado_em  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_alerta (id_alerta)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
