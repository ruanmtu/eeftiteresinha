-- =====================================================================
-- Sistema de Declarações - EEFTI Teresinha Cavalcante Dantas
-- Banco MySQL / MariaDB (Hostinger). Rode no phpMyAdmin, aba "SQL".
-- =====================================================================

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS usuarios (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    usuario     VARCHAR(60)  NOT NULL,
    senha_hash  VARCHAR(255) NOT NULL,
    criado_em   DATETIME     NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uk_usuario (usuario)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Modelos de declaração (.docx com marcadores {{campo}}) guardados no banco
CREATE TABLE IF NOT EXISTS modelos (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nome        VARCHAR(150) NOT NULL,
    arquivo     LONGBLOB     NOT NULL,
    padrao      TINYINT(1)   NOT NULL DEFAULT 0,
    criado_em   DATETIME     NOT NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS configuracoes (
    chave  VARCHAR(60)  NOT NULL,
    valor  TEXT         NOT NULL,
    PRIMARY KEY (chave)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Cada JSON importado = uma turma
CREATE TABLE IF NOT EXISTS turmas (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    turma          VARCHAR(100) NOT NULL,
    escola         VARCHAR(200) NOT NULL DEFAULT '',
    ano_letivo     VARCHAR(20)  NOT NULL DEFAULT '',
    modelo_id      INT UNSIGNED NULL,
    usuario_id     INT UNSIGNED NULL,
    json_original  MEDIUMTEXT   NOT NULL,
    criado_em      DATETIME     NOT NULL,
    PRIMARY KEY (id),
    CONSTRAINT fk_turma_modelo  FOREIGN KEY (modelo_id)  REFERENCES modelos(id)  ON DELETE SET NULL,
    CONSTRAINT fk_turma_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS alunos (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    turma_id     INT UNSIGNED NOT NULL,
    nome         VARCHAR(200) NOT NULL,
    matricula    VARCHAR(60)  NOT NULL DEFAULT '',
    extras_json  TEXT         NOT NULL,
    PRIMARY KEY (id),
    KEY idx_alunos_turma (turma_id),
    CONSTRAINT fk_aluno_turma FOREIGN KEY (turma_id) REFERENCES turmas(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Uma linha por aluno x disciplina (a média aritmética calculada pela IA)
CREATE TABLE IF NOT EXISTS medias (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    aluno_id    INT UNSIGNED NOT NULL,
    disciplina  VARCHAR(60)  NOT NULL,
    valor       DECIMAL(5,2) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uk_aluno_disciplina (aluno_id, disciplina),
    CONSTRAINT fk_media_aluno FOREIGN KEY (aluno_id) REFERENCES alunos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Proteção contra tentativas de senha em massa
CREATE TABLE IF NOT EXISTS login_tentativas (
    id       INT UNSIGNED NOT NULL AUTO_INCREMENT,
    ip       VARCHAR(45)  NOT NULL,
    momento  DATETIME     NOT NULL,
    PRIMARY KEY (id),
    KEY idx_ip (ip)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Configurações iniciais
INSERT IGNORE INTO configuracoes (chave, valor) VALUES
    ('escola_padrao', 'EEFTI Teresinha Cavalcante Dantas'),
    ('casas_decimais', '1');
