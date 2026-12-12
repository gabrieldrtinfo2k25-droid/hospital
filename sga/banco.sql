CREATE DATABASE IF NOT EXISTS hospital_sga CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE hospital_sga;

CREATE TABLE cargos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(60) NOT NULL UNIQUE,
    perfil ENUM('admin', 'recepcionista', 'enfermeiro', 'medico') NOT NULL
);

CREATE TABLE riscos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(40) NOT NULL UNIQUE,
    prioridade INT NOT NULL
);

CREATE TABLE estados_civis (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(40) NOT NULL UNIQUE
);

CREATE TABLE estados (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(60) NOT NULL UNIQUE,
    uf CHAR(2) NOT NULL UNIQUE
);

CREATE TABLE cidades (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(80) NOT NULL,
    estado_id INT NOT NULL,
    UNIQUE (nome, estado_id),
    FOREIGN KEY (estado_id) REFERENCES estados(id)
);

CREATE TABLE funcionarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    cpf CHAR(11) NOT NULL UNIQUE,
    data_nascimento DATE NOT NULL,
    telefone VARCHAR(20) NOT NULL,
    email VARCHAR(100) NOT NULL,
    sobrenome VARCHAR(100) NOT NULL,
    genero VARCHAR(20) NOT NULL,
    cns CHAR(15) NOT NULL UNIQUE,
    data_cadastro DATE NOT NULL,
    cargo_id INT NOT NULL,
    conselho VARCHAR(40) NOT NULL,
    login VARCHAR(32) NOT NULL UNIQUE,
    senha VARCHAR(255) NOT NULL,
    status ENUM('ativo', 'inativo') NOT NULL DEFAULT 'ativo',
    FOREIGN KEY (cargo_id) REFERENCES cargos(id)
);

CREATE TABLE pacientes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    cpf CHAR(11) NOT NULL UNIQUE,
    cns CHAR(15) NOT NULL UNIQUE,
    data_nascimento DATE NOT NULL,
    sexo VARCHAR(20) NOT NULL,
    telefone VARCHAR(20) NOT NULL,
    endereco VARCHAR(200) NOT NULL,
    cidade_id INT NULL,
    naturalidade VARCHAR(120) NOT NULL,
    estado_civil_id INT NOT NULL,
    email VARCHAR(100) NOT NULL,
    nome_mae VARCHAR(100) NOT NULL,
    escolaridade VARCHAR(60) NOT NULL DEFAULT '',
    responsavel VARCHAR(100) NOT NULL DEFAULT '',
    FOREIGN KEY (cidade_id) REFERENCES cidades(id),
    FOREIGN KEY (estado_civil_id) REFERENCES estados_civis(id)
);

CREATE TABLE atendimentos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    paciente_id INT NOT NULL,
    recepcionista_id INT NOT NULL,
    status ENUM('aguardando_triagem', 'aguardando_consulta', 'finalizado') NOT NULL DEFAULT 'aguardando_triagem',
    aberto_em DATETIME NOT NULL,
    FOREIGN KEY (paciente_id) REFERENCES pacientes(id),
    FOREIGN KEY (recepcionista_id) REFERENCES funcionarios(id)
);

CREATE TABLE triagens (
    atendimento_id INT PRIMARY KEY,
    enfermeiro_id INT NOT NULL,
    temperatura DECIMAL(5,2) NOT NULL,
    pressao VARCHAR(10) NOT NULL,
    frequencia_cardiaca INT NOT NULL,
    frequencia_respiratoria INT NOT NULL,
    glicemia DECIMAL(6,2) NOT NULL,
    peso DECIMAL(6,2) NOT NULL,
    altura DECIMAL(4,2) NOT NULL,
    imc DECIMAL(5,2) NOT NULL,
    alergias TEXT NOT NULL,
    comorbidades TEXT NOT NULL,
    observacoes TEXT NOT NULL,
    risco_id INT NOT NULL,
    FOREIGN KEY (atendimento_id) REFERENCES atendimentos(id),
    FOREIGN KEY (enfermeiro_id) REFERENCES funcionarios(id),
    FOREIGN KEY (risco_id) REFERENCES riscos(id)
);

CREATE TABLE consultas (
    atendimento_id INT PRIMARY KEY,
    medico_id INT NOT NULL,
    queixa_principal TEXT NOT NULL,
    anamnese TEXT NOT NULL,
    cid VARCHAR(10) NOT NULL,
    diagnostico TEXT NOT NULL,
    relato_diagnostico TEXT NOT NULL,
    medicamento TEXT NOT NULL,
    data_final DATETIME NOT NULL,
    FOREIGN KEY (atendimento_id) REFERENCES atendimentos(id),
    FOREIGN KEY (medico_id) REFERENCES funcionarios(id)
);

INSERT INTO cargos (nome, perfil) VALUES
('Administrador', 'admin'),
('Recepcionista', 'recepcionista'),
('Enfermeiro', 'enfermeiro'),
('Médico', 'medico');

INSERT INTO riscos (nome, prioridade) VALUES
('EMERGÊNCIA', 1),
('URGENTE', 2),
('POUCO URGENTE', 3);

INSERT INTO estados_civis (nome) VALUES
('Solteiro(a)'),
('Casado(a)'),
('Divorciado(a)'),
('Viúvo(a)'),
('União estável');

USE hospital_sga;

START TRANSACTION;

UPDATE funcionarios
SET login = 'adm', senha = '$2y$10$jyZKYdnDC/24JANc9UEFd.vZzTovnjb538kmZW1H/uf383XyAbCiy'
WHERE cpf = '00000071001' AND cns = '000000000071001' AND email = 'admin@example.invalid'
  AND login = '00000071001';

INSERT INTO funcionarios
    (nome, sobrenome, cpf, data_nascimento, telefone, email, genero, cns,
     data_cadastro, cargo_id, conselho, login, senha, status)
SELECT 'Administrador', 'Demonstração', '00000071001', '2000-01-01', '00000000000',
       'admin@example.invalid', 'Não informado', '000000000071001', CURRENT_DATE,
       c.id, 'Demonstração', 'adm', '$2y$10$jyZKYdnDC/24JANc9UEFd.vZzTovnjb538kmZW1H/uf383XyAbCiy', 'ativo'
FROM cargos c
WHERE c.perfil = 'admin'
  AND NOT EXISTS (SELECT 1 FROM funcionarios WHERE cpf = '00000071001' AND login = 'adm')
ORDER BY c.id LIMIT 1;

UPDATE funcionarios
SET login = 'enf', senha = '$2y$10$QsTDHIwVSkDVxkzfTwa25OiIgNb6spjA4ewQP5MEAhi77K2i4IRnK'
WHERE cpf = '00000071002' AND cns = '000000000071002' AND email = 'enfermeiro@example.invalid'
  AND login = '00000071002';

INSERT INTO funcionarios
    (nome, sobrenome, cpf, data_nascimento, telefone, email, genero, cns,
     data_cadastro, cargo_id, conselho, login, senha, status)
SELECT 'Enfermeiro', 'Demonstração', '00000071002', '2000-01-01', '00000000000',
       'enfermeiro@example.invalid', 'Não informado', '000000000071002', CURRENT_DATE,
       c.id, 'Demonstração', 'enf', '$2y$10$QsTDHIwVSkDVxkzfTwa25OiIgNb6spjA4ewQP5MEAhi77K2i4IRnK', 'ativo'
FROM cargos c
WHERE c.perfil = 'enfermeiro'
  AND NOT EXISTS (SELECT 1 FROM funcionarios WHERE cpf = '00000071002' AND login = 'enf')
ORDER BY c.id LIMIT 1;

COMMIT;
