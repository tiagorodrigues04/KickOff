PRAGMA foreign_keys = ON;

CREATE TABLE IF NOT EXISTS campos (
    id INTEGER PRIMARY KEY,
    modalidade TEXT NOT NULL CHECK (modalidade IN ('futsal','futebol7','futebol11')),
    espaco TEXT NOT NULL,
    nome TEXT NOT NULL,
    diurno INTEGER NOT NULL CHECK (diurno >= 0),
    noturno INTEGER NOT NULL CHECK (noturno >= 0),
    fim_semana INTEGER NOT NULL CHECK (fim_semana >= 0),
    preco_publicado INTEGER NOT NULL CHECK (preco_publicado IN (0,1))
);

CREATE TABLE IF NOT EXISTS utilizadores (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nome TEXT NOT NULL,
    email TEXT NOT NULL COLLATE NOCASE UNIQUE,
    senha_hash TEXT NOT NULL,
    foto TEXT,
    criado_em TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS reservas (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    campo_id INTEGER NOT NULL REFERENCES campos(id),
    data TEXT NOT NULL,
    horario TEXT NOT NULL,
    nome TEXT NOT NULL,
    email TEXT NOT NULL,
    telemovel TEXT NOT NULL,
    jogadores INTEGER NOT NULL CHECK (jogadores BETWEEN 2 AND 30),
    preco INTEGER NOT NULL CHECK (preco >= 0),
    criada_em TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    utilizador_id INTEGER REFERENCES utilizadores(id) ON DELETE SET NULL,
    cancelada_em TEXT
);

-- As reservas canceladas mantêm o histórico sem ocupar o horário.
CREATE UNIQUE INDEX IF NOT EXISTS idx_horario_ativo
    ON reservas(campo_id, data, horario) WHERE cancelada_em IS NULL;

CREATE TABLE IF NOT EXISTS contactos (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nome TEXT NOT NULL,
    email TEXT NOT NULL,
    assunto TEXT NOT NULL,
    mensagem TEXT NOT NULL,
    criada_em TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- Preços em euros; valores iguais aos utilizados na Entrega 2.
INSERT OR IGNORE INTO campos VALUES
(1,'futsal','N10','N10 · Campo indoor',40,45,45,1),
(2,'futsal','N10','N10 · Campo exterior de 5',39,39,39,1),
(3,'futsal','CF Santa Clara','Pavilhão do CF Santa Clara',30,40,50,0),
(4,'futebol7','N10','N10 · Campo exterior de 7',56,56,56,1),
(5,'futebol7','Estádio Universitário','Estádio Universitário · Relvado sintético',40,55,70,0),
(6,'futebol11','Estádio Universitário','Estádio Universitário · Relvado natural',60,75,80,0),
(7,'futebol11','Academia Briosa XXI','Academia Briosa XXI · Relvado sintético',55,70,75,0),
(8,'futebol11','A. R. Casaense','Casaense · Campo principal',45,55,60,0);

CREATE TABLE IF NOT EXISTS torneios (
    id INTEGER PRIMARY KEY,
    nome TEXT NOT NULL,
    campo_id INTEGER NOT NULL REFERENCES campos(id),
    inicio TEXT NOT NULL,
    formato TEXT NOT NULL,
    capacidade INTEGER NOT NULL CHECK (capacidade > 0),
    preco INTEGER NOT NULL CHECK (preco >= 0)
);

CREATE TABLE IF NOT EXISTS inscricoes (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    torneio_id INTEGER NOT NULL REFERENCES torneios(id),
    equipa TEXT NOT NULL,
    chave_equipa TEXT NOT NULL,
    responsavel TEXT NOT NULL,
    email TEXT NOT NULL COLLATE NOCASE,
    criada_em TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE(torneio_id, chave_equipa),
    UNIQUE(torneio_id, email)
);
