<?php
require_once __DIR__ . '/config.php';

if (session_status() === PHP_SESSION_NONE) {
    $forwardedProto = strtolower(trim((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')));
    $secureCookie = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || $forwardedProto === 'https';
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $secureCookie,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function now_iso(): string
{
    return date('c');
}

function seed_users(): array
{
    return [
        [
            'id' => 1,
            'username' => 'admin',
            'password' => password_hash(DEFAULT_ADMIN_PASSWORD, PASSWORD_DEFAULT),
            'name' => 'Administrador',
            'role' => 'Administrador',
        ],
        [
            'id' => 2,
            'username' => 'farmacia',
            'password' => password_hash(DEFAULT_FARMACIA_PASSWORD, PASSWORD_DEFAULT),
            'name' => 'Equipe da Unidade',
            'role' => 'Atendente',
        ],
    ];
}

function seed_medicamentos(): array
{
    $now = now_iso();

    return [
        [
            'id' => 1,
            'nome' => 'Dipirona',
            'categoria' => 'Analgesico',
            'principio_ativo' => 'Metamizol sodico',
            'dosagem' => '500 mg',
            'apresentacao' => 'Comprimido',
            'fabricante' => 'Neo Quimica',
            'fornecedor' => 'Distribuidora Vida',
            'lote' => 'DIP-2026-001',
            'registro_anvisa' => '',
            'validade' => '2026-11-30',
            'estoque' => 180,
            'estoque_minimo' => 50,
            'preco' => 12.9,
            'status' => 'ATIVO',
            'controlado' => false,
            'uso_regular' => true,
            'localizacao' => 'Prateleira A1',
            'descricao' => 'Medicamento para controle de dor e febre.',
            'created_at' => $now,
            'updated_at' => $now,
        ],
        [
            'id' => 2,
            'nome' => 'Omeprazol',
            'categoria' => 'Gastro',
            'principio_ativo' => 'Omeprazol',
            'dosagem' => '20 mg',
            'apresentacao' => 'Capsula',
            'fabricante' => 'Medley',
            'fornecedor' => 'Central Pharma',
            'lote' => 'OME-2026-114',
            'registro_anvisa' => '',
            'validade' => '2026-08-15',
            'estoque' => 64,
            'estoque_minimo' => 30,
            'preco' => 18.5,
            'status' => 'ATIVO',
            'controlado' => false,
            'uso_regular' => true,
            'localizacao' => 'Prateleira B2',
            'descricao' => 'Protecao gastrica e tratamento de refluxo.',
            'created_at' => $now,
            'updated_at' => $now,
        ],
        [
            'id' => 3,
            'nome' => 'Amoxicilina',
            'categoria' => 'Antibiotico',
            'principio_ativo' => 'Amoxicilina tri-hidratada',
            'dosagem' => '500 mg',
            'apresentacao' => 'Capsula',
            'fabricante' => 'EMS',
            'fornecedor' => 'Bio Distribuicao',
            'lote' => 'AMO-2026-332',
            'registro_anvisa' => '',
            'validade' => '2026-05-21',
            'estoque' => 22,
            'estoque_minimo' => 25,
            'preco' => 27.4,
            'status' => 'EM FALTA',
            'controlado' => false,
            'uso_regular' => false,
            'localizacao' => 'Geladeira Farmaceutica 01',
            'descricao' => 'Antibiotico oral com estoque abaixo do minimo.',
            'created_at' => $now,
            'updated_at' => $now,
        ],
        [
            'id' => 4,
            'nome' => 'Rivotril',
            'categoria' => 'Controlado',
            'principio_ativo' => 'Clonazepam',
            'dosagem' => '2 mg',
            'apresentacao' => 'Comprimido',
            'fabricante' => 'Roche',
            'fornecedor' => 'ControlMed',
            'lote' => 'RIV-2026-090',
            'registro_anvisa' => '',
            'validade' => '2026-07-12',
            'estoque' => 16,
            'estoque_minimo' => 10,
            'preco' => 32.8,
            'status' => 'ATIVO',
            'controlado' => true,
            'uso_regular' => false,
            'localizacao' => 'Armario Controlados C3',
            'descricao' => 'Medicamento controlado com acesso restrito.',
            'created_at' => $now,
            'updated_at' => $now,
        ],
        [
            'id' => 5,
            'nome' => 'Vitamina C',
            'categoria' => 'Suplemento',
            'principio_ativo' => 'Acido ascorbico',
            'dosagem' => '1 g',
            'apresentacao' => 'Envelope',
            'fabricante' => 'Cimed',
            'fornecedor' => 'Distribuidora Vida',
            'lote' => 'VTC-2026-441',
            'registro_anvisa' => '',
            'validade' => '2027-02-28',
            'estoque' => 210,
            'estoque_minimo' => 80,
            'preco' => 9.7,
            'status' => 'ATIVO',
            'controlado' => false,
            'uso_regular' => true,
            'localizacao' => 'Prateleira D4',
            'descricao' => 'Suplemento vitaminico de alta rotatividade.',
            'created_at' => $now,
            'updated_at' => $now,
        ],
    ];
}

function db(bool $withoutDatabase = false): PDO
{
    static $pdo = null;
    static $serverPdo = null;

    if ($withoutDatabase) {
        if ($serverPdo === null) {
            try {
                $serverPdo = new PDO(
                    'mysql:host=' . DB_HOST . ';charset=' . DB_CHARSET,
                    DB_USER,
                    DB_PASS,
                    [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    ]
                );
            } catch (Throwable $exception) {
                record_database_error($exception);
                throw $exception;
            }
        }

        return $serverPdo;
    }

    if ($pdo === null) {
        try {
            $pdo = new PDO(
                'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET,
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]
            );
        } catch (Throwable $exception) {
            record_database_error($exception);
            throw $exception;
        }
    }

    return $pdo;
}

function record_database_error(Throwable $exception): void
{
    $line = json_encode([
        'time' => date(DATE_ATOM),
        'message' => substr($exception->getMessage(), 0, 300),
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    @error_log(($line ?: '{"message":"database error"}') . PHP_EOL, 3, __DIR__ . '/../database/system-errors.log');
}

function ensure_data_setup(): void
{
    static $setupDone = false;

    if ($setupDone) {
        return;
    }

    db(true)->exec(
        'CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '`
        CHARACTER SET utf8mb4
        COLLATE utf8mb4_unicode_ci'
    );

    $pdo = db();

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS usuarios (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            nome VARCHAR(120) NOT NULL,
            username VARCHAR(60) NOT NULL UNIQUE,
            senha_hash VARCHAR(255) NOT NULL,
            perfil ENUM('Administrador', 'Gestor', 'Farmaceutico', 'Atendente', 'Visualizador') NOT NULL DEFAULT 'Visualizador',
            ativo TINYINT(1) NOT NULL DEFAULT 1,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    ensure_user_roles_schema($pdo);

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS categorias (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            nome VARCHAR(80) NOT NULL UNIQUE,
            descricao VARCHAR(255) NULL,
            controlado TINYINT(1) NOT NULL DEFAULT 0,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS fornecedores (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            nome VARCHAR(120) NOT NULL UNIQUE,
            cnpj VARCHAR(18) NULL,
            contato VARCHAR(120) NULL,
            telefone VARCHAR(20) NULL,
            email VARCHAR(120) NULL,
            cidade VARCHAR(80) NULL,
            uf CHAR(2) NULL,
            ativo TINYINT(1) NOT NULL DEFAULT 1,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS medicamentos (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            categoria_id INT UNSIGNED NULL,
            fornecedor_id INT UNSIGNED NULL,
            nome VARCHAR(150) NOT NULL,
            principio_ativo VARCHAR(150) NOT NULL,
            dosagem VARCHAR(60) NULL,
            apresentacao VARCHAR(60) NULL,
            fabricante VARCHAR(120) NULL,
            lote VARCHAR(60) NULL,
            registro_anvisa VARCHAR(30) NULL,
            validade DATE NULL,
            estoque_atual INT NOT NULL DEFAULT 0,
            estoque_minimo INT NOT NULL DEFAULT 0,
            preco_unitario DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            controlado TINYINT(1) NOT NULL DEFAULT 0,
            uso_regular TINYINT(1) NOT NULL DEFAULT 0,
            localizacao VARCHAR(120) NULL,
            status ENUM('ATIVO', 'EM FALTA', 'INATIVO') NOT NULL DEFAULT 'ATIVO',
            descricao TEXT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_medicamentos_nome (nome),
            INDEX idx_medicamentos_status (status),
            INDEX idx_medicamentos_validade (validade),
            CONSTRAINT fk_medicamentos_categoria
                FOREIGN KEY (categoria_id) REFERENCES categorias(id),
            CONSTRAINT fk_medicamentos_fornecedor
                FOREIGN KEY (fornecedor_id) REFERENCES fornecedores(id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    ensure_column_exists('medicamentos', 'uso_regular', 'TINYINT(1) NOT NULL DEFAULT 0 AFTER controlado');

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS movimentacoes_estoque (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            medicamento_id INT UNSIGNED NOT NULL,
            usuario_id INT UNSIGNED NOT NULL,
            tipo ENUM('ENTRADA', 'SAIDA', 'PERDA', 'AJUSTE') NOT NULL,
            quantidade INT NOT NULL,
            motivo VARCHAR(150) NULL,
            observacao TEXT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_movimentacoes_tipo (tipo),
            CONSTRAINT fk_movimentacoes_medicamento
                FOREIGN KEY (medicamento_id) REFERENCES medicamentos(id) ON DELETE CASCADE,
            CONSTRAINT fk_movimentacoes_usuario
                FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    ensure_movement_types_schema($pdo);

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS alertas (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            medicamento_id INT UNSIGNED NOT NULL,
            tipo ENUM('ESTOQUE', 'VALIDADE', 'VENCIDO', 'CONTROLADO') NOT NULL,
            mensagem VARCHAR(255) NOT NULL,
            resolvido TINYINT(1) NOT NULL DEFAULT 0,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_alertas_tipo (tipo),
            INDEX idx_alertas_resolvido (resolvido),
            CONSTRAINT fk_alertas_medicamento
                FOREIGN KEY (medicamento_id) REFERENCES medicamentos(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    ensure_column_exists('pacientes', 'cep', 'VARCHAR(9) NULL AFTER email');
    ensure_column_exists('pacientes', 'logradouro', 'VARCHAR(180) NULL AFTER cep');
    ensure_column_exists('pacientes', 'bairro', 'VARCHAR(100) NULL AFTER logradouro');
    ensure_column_exists('pacientes', 'numero', 'VARCHAR(20) NULL AFTER bairro');
    ensure_column_exists('pacientes', 'complemento', 'VARCHAR(120) NULL AFTER numero');
    ensure_column_exists('pacientes', 'latitude', 'DECIMAL(10,7) NULL AFTER uf');
    ensure_column_exists('pacientes', 'longitude', 'DECIMAL(10,7) NULL AFTER latitude');

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS pacientes (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            nome VARCHAR(150) NOT NULL,
            cpf VARCHAR(14) NULL UNIQUE,
            cns VARCHAR(20) NULL UNIQUE,
            data_nascimento DATE NULL,
            sexo VARCHAR(30) NULL,
            telefone VARCHAR(30) NULL,
            email VARCHAR(120) NULL,
            endereco VARCHAR(180) NULL,
            cidade VARCHAR(80) NULL,
            uf CHAR(2) NULL,
            observacoes TEXT NULL,
            ativo TINYINT(1) NOT NULL DEFAULT 1,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_pacientes_nome (nome),
            INDEX idx_pacientes_ativo (ativo)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    ensure_column_exists('unidades_farmacia', 'cep', 'VARCHAR(9) NULL AFTER email');
    ensure_column_exists('unidades_farmacia', 'logradouro', 'VARCHAR(180) NULL AFTER cep');
    ensure_column_exists('unidades_farmacia', 'bairro', 'VARCHAR(100) NULL AFTER logradouro');
    ensure_column_exists('unidades_farmacia', 'numero', 'VARCHAR(20) NULL AFTER bairro');
    ensure_column_exists('unidades_farmacia', 'complemento', 'VARCHAR(120) NULL AFTER numero');
    ensure_column_exists('unidades_farmacia', 'latitude', 'DECIMAL(10,7) NULL AFTER uf');
    ensure_column_exists('unidades_farmacia', 'longitude', 'DECIMAL(10,7) NULL AFTER latitude');

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS paciente_medicamentos (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            paciente_id INT UNSIGNED NOT NULL,
            medicamento_id INT UNSIGNED NOT NULL,
            usuario_id INT UNSIGNED NOT NULL,
            prescricao VARCHAR(180) NULL,
            posologia VARCHAR(180) NULL,
            frequencia VARCHAR(120) NULL,
            data_inicio DATE NULL,
            data_fim DATE NULL,
            quantidade_dispensada INT UNSIGNED NOT NULL DEFAULT 0,
            movimentacao_id INT UNSIGNED NULL,
            status ENUM('ATIVO', 'CONCLUIDO', 'SUSPENSO') NOT NULL DEFAULT 'ATIVO',
            observacoes TEXT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_paciente_medicamentos_status (status),
            INDEX idx_paciente_medicamentos_paciente (paciente_id),
            INDEX idx_paciente_medicamentos_medicamento (medicamento_id),
            CONSTRAINT fk_paciente_medicamentos_paciente
                FOREIGN KEY (paciente_id) REFERENCES pacientes(id) ON DELETE CASCADE,
            CONSTRAINT fk_paciente_medicamentos_medicamento
                FOREIGN KEY (medicamento_id) REFERENCES medicamentos(id),
            CONSTRAINT fk_paciente_medicamentos_usuario
                FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    ensure_column_exists(
        'paciente_medicamentos',
        'quantidade_dispensada',
        'INT UNSIGNED NOT NULL DEFAULT 0 AFTER data_fim'
    );
    ensure_column_exists(
        'paciente_medicamentos',
        'movimentacao_id',
        'INT UNSIGNED NULL AFTER quantidade_dispensada'
    );

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS unidades_farmacia (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            nome VARCHAR(140) NOT NULL,
            cnes VARCHAR(20) NULL,
            responsavel VARCHAR(120) NULL,
            telefone VARCHAR(30) NULL,
            email VARCHAR(120) NULL,
            endereco VARCHAR(180) NULL,
            cidade VARCHAR(80) NULL,
            uf CHAR(2) NULL,
            ativa TINYINT(1) NOT NULL DEFAULT 1,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_unidades_ativa (ativa)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS configuracoes_sistema (
            chave VARCHAR(80) NOT NULL PRIMARY KEY,
            valor TEXT NOT NULL,
            descricao VARCHAR(255) NULL,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS integracoes_externas (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            nome VARCHAR(120) NOT NULL,
            tipo ENUM('ANVISA', 'HOSPITALAR', 'MOBILE', 'DASHBOARD', 'OUTRO') NOT NULL DEFAULT 'OUTRO',
            base_url VARCHAR(255) NULL,
            status ENUM('ATIVA', 'PLANEJADA', 'INATIVA') NOT NULL DEFAULT 'PLANEJADA',
            ultimo_teste_at TIMESTAMP NULL DEFAULT NULL,
            observacao VARCHAR(255) NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_integracoes_tipo (tipo),
            INDEX idx_integracoes_status (status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS api_auditoria (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            request_id VARCHAR(32) NOT NULL,
            usuario_id INT UNSIGNED NULL,
            metodo VARCHAR(10) NOT NULL,
            endpoint VARCHAR(180) NOT NULL,
            status_code SMALLINT UNSIGNED NOT NULL,
            ip VARCHAR(45) NULL,
            user_agent VARCHAR(255) NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_api_auditoria_request (request_id),
            INDEX idx_api_auditoria_endpoint (endpoint),
            INDEX idx_api_auditoria_created (created_at),
            CONSTRAINT fk_api_auditoria_usuario
                FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS dcb_referencias (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            codigo_dcb VARCHAR(20) NOT NULL UNIQUE,
            denominacao VARCHAR(220) NOT NULL,
            cas VARCHAR(80) NULL,
            classificacao VARCHAR(20) NULL,
            historico TEXT NULL,
            fonte_versao VARCHAR(120) NOT NULL,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_dcb_denominacao (denominacao),
            INDEX idx_dcb_classificacao (classificacao)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS login_tentativas (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            ip VARCHAR(45) NOT NULL,
            username VARCHAR(80) NOT NULL,
            sucesso TINYINT(1) NOT NULL DEFAULT 0,
            attempted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_login_ip_data (ip, attempted_at),
            INDEX idx_login_usuario_data (username, attempted_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS notificacoes_sistema (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            chave VARCHAR(160) NOT NULL UNIQUE,
            tipo ENUM('ESTOQUE', 'VALIDADE', 'VENCIDO', 'BACKUP', 'BANCO', 'SEGURANCA', 'SISTEMA') NOT NULL,
            nivel ENUM('INFO', 'SUCESSO', 'AVISO', 'CRITICO') NOT NULL DEFAULT 'INFO',
            titulo VARCHAR(160) NOT NULL,
            mensagem VARCHAR(255) NOT NULL,
            referencia_tipo VARCHAR(40) NULL,
            referencia_id BIGINT UNSIGNED NULL,
            resolvida TINYINT(1) NOT NULL DEFAULT 0,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_notificacoes_tipo (tipo),
            INDEX idx_notificacoes_resolvida (resolvida),
            INDEX idx_notificacoes_created (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS termos_aceites (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            usuario_id INT UNSIGNED NOT NULL,
            tipo ENUM('TERMOS', 'PRIVACIDADE') NOT NULL,
            versao VARCHAR(20) NOT NULL,
            ip VARCHAR(45) NULL,
            accepted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_aceite_usuario_tipo_versao (usuario_id, tipo, versao),
            CONSTRAINT fk_termos_aceites_usuario
                FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    seed_database_if_empty($pdo);
    seed_central_metadata_if_empty($pdo);
    seed_consumption_history_if_empty($pdo);
    upgrade_default_passwords($pdo);
    cleanup_placeholder_anvisa_records($pdo);
    $setupDone = true;
}

function cleanup_placeholder_anvisa_records(PDO $pdo): void
{
    $stmt = $pdo->prepare(
        "UPDATE medicamentos
        SET registro_anvisa = NULL
        WHERE registro_anvisa IN (
            '123456789001',
            '223456789001',
            '323456789001',
            '423456789001',
            '523456789001'
        )"
    );
    $stmt->execute();
}

function ensure_column_exists(string $table, string $column, string $definition): void
{
    $pdo = db();
    $stmt = $pdo->prepare(
        'SELECT COUNT(*)
        FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = ?
            AND TABLE_NAME = ?
            AND COLUMN_NAME = ?'
    );
    $stmt->execute([DB_NAME, $table, $column]);

    if ((int)$stmt->fetchColumn() > 0) {
        return;
    }

    $pdo->exec("ALTER TABLE `$table` ADD COLUMN `$column` $definition");
}

function database_column_type(string $table, string $column): string
{
    $stmt = db()->prepare(
        'SELECT COLUMN_TYPE
        FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = ?
            AND TABLE_NAME = ?
            AND COLUMN_NAME = ?
        LIMIT 1'
    );
    $stmt->execute([DB_NAME, $table, $column]);

    return strtolower((string)$stmt->fetchColumn());
}

function ensure_user_roles_schema(PDO $pdo): void
{
    $columnType = database_column_type('usuarios', 'perfil');

    if (str_contains($columnType, "'administrador'") && str_contains($columnType, "'visualizador'")) {
        return;
    }

    $pdo->exec(
        "ALTER TABLE usuarios
        MODIFY perfil ENUM('Administrador', 'Gestor', 'Farmaceutico', 'Atendente', 'Visualizador')
        NOT NULL DEFAULT 'Visualizador'"
    );
    $pdo->exec("UPDATE usuarios SET perfil = 'Administrador' WHERE perfil = 'Gestor'");
}

function ensure_movement_types_schema(PDO $pdo): void
{
    $columnType = database_column_type('movimentacoes_estoque', 'tipo');

    if (str_contains($columnType, "'perda'")) {
        return;
    }

    $pdo->exec(
        "ALTER TABLE movimentacoes_estoque
        MODIFY tipo ENUM('ENTRADA', 'SAIDA', 'PERDA', 'AJUSTE') NOT NULL"
    );
}

function seed_database_if_empty(PDO $pdo): void
{
    $count = (int)$pdo->query('SELECT COUNT(*) FROM usuarios')->fetchColumn();

    if ($count === 0) {
        $stmt = $pdo->prepare(
            'INSERT INTO usuarios (id, nome, username, senha_hash, perfil)
            VALUES (:id, :nome, :username, :senha_hash, :perfil)'
        );

        foreach (seed_users() as $user) {
            $stmt->execute([
                'id' => $user['id'],
                'nome' => $user['name'],
                'username' => $user['username'],
                'senha_hash' => $user['password'],
                'perfil' => $user['role'],
            ]);
        }
    }

    $count = (int)$pdo->query('SELECT COUNT(*) FROM medicamentos')->fetchColumn();

    if ($count === 0) {
        foreach (seed_medicamentos() as $medicamento) {
            upsert_medicamento($medicamento);
        }
    }

    seed_initial_movements_if_empty($pdo);
}

function medicamento_id_by_name(PDO $pdo, string $nome): ?int
{
    $stmt = $pdo->prepare('SELECT id FROM medicamentos WHERE nome = ? LIMIT 1');
    $stmt->execute([$nome]);
    $id = $stmt->fetchColumn();

    return $id ? (int)$id : null;
}

function seed_initial_movements_if_empty(PDO $pdo): void
{
    $count = (int)$pdo->query('SELECT COUNT(*) FROM movimentacoes_estoque')->fetchColumn();

    if ($count > 0) {
        return;
    }

    $adminId = (int)($pdo->query("SELECT id FROM usuarios WHERE username = 'admin' LIMIT 1")->fetchColumn() ?: 1);
    $farmaciaId = (int)($pdo->query("SELECT id FROM usuarios WHERE username = 'farmacia' LIMIT 1")->fetchColumn() ?: $adminId);
    $stmt = $pdo->prepare(
        'INSERT INTO movimentacoes_estoque (medicamento_id, usuario_id, tipo, quantidade, motivo, observacao)
        VALUES (:medicamento_id, :usuario_id, :tipo, :quantidade, :motivo, :observacao)'
    );

    foreach ([
        ['Dipirona', $adminId, 'ENTRADA', 210, 'Carga inicial', 'Entrada inicial de Dipirona'],
        ['Dipirona', $farmaciaId, 'SAIDA', -30, 'Dispensacao', 'Consumo registrado para previsao'],
        ['Omeprazol', $adminId, 'ENTRADA', 80, 'Carga inicial', 'Entrada inicial de Omeprazol'],
        ['Omeprazol', $farmaciaId, 'SAIDA', -16, 'Dispensacao', 'Consumo registrado para previsao'],
        ['Amoxicilina', $adminId, 'ENTRADA', 30, 'Carga inicial', 'Entrada inicial de Amoxicilina'],
        ['Amoxicilina', $farmaciaId, 'SAIDA', -8, 'Dispensacao', 'Consumo registrado para previsao'],
        ['Rivotril', $adminId, 'ENTRADA', 16, 'Controle especial', 'Entrada de medicamento controlado'],
        ['Vitamina C', $adminId, 'ENTRADA', 240, 'Reposicao', 'Entrada inicial de suplemento'],
        ['Vitamina C', $farmaciaId, 'SAIDA', -30, 'Dispensacao', 'Consumo registrado para previsao'],
    ] as $row) {
        $medicamentoId = medicamento_id_by_name($pdo, $row[0]);

        if (!$medicamentoId) {
            continue;
        }

        $stmt->execute([
            'medicamento_id' => $medicamentoId,
            'usuario_id' => $row[1],
            'tipo' => $row[2],
            'quantidade' => $row[3],
            'motivo' => $row[4],
            'observacao' => $row[5],
        ]);
    }
}

function seed_central_metadata_if_empty(PDO $pdo): void
{
    $unitCount = (int)$pdo->query('SELECT COUNT(*) FROM unidades_farmacia')->fetchColumn();

    if ($unitCount === 0) {
        $stmt = $pdo->prepare(
            'INSERT INTO unidades_farmacia (nome, cnes, responsavel, telefone, email, endereco, cidade, uf)
            VALUES (:nome, :cnes, :responsavel, :telefone, :email, :endereco, :cidade, :uf)'
        );
        $stmt->execute([
            'nome' => 'Saude+ Farmacia Central',
            'cnes' => '0000000',
            'responsavel' => 'William Chaves Camilo',
            'telefone' => '(00) 0000-0000',
            'email' => 'farmacia@saudemais.local',
            'endereco' => 'Unidade central de medicamentos',
            'cidade' => 'Sao Paulo',
            'uf' => 'SP',
        ]);
    }

    foreach ([
        'schema_version' => [defined('APP_VERSION') ? APP_VERSION : '2.3.0', 'Versao atual da estrutura central do banco.'],
        'ambiente' => ['Apache local e MariaDB como servico do Windows', 'Ambiente principal de execucao.'],
        'validade_alerta_dias' => ['90', 'Janela padrao para alertas de validade proxima.'],
        'estoque_minimo_padrao' => ['10', 'Estoque minimo sugerido em novos cadastros.'],
        'email_alerta' => ['', 'Email responsavel por receber alertas operacionais.'],
        'sessao_timeout_minutos' => ['30', 'Tempo de inatividade antes do encerramento automatico da sessao.'],
        'mapa_zoom' => ['12', 'Nivel inicial de aproximacao dos mapas.'],
        'backup_ultimo_em' => ['', 'Data e hora do ultimo backup concluido.'],
        'termo_uso_versao' => ['1.0', 'Versao vigente do termo de uso.'],
        'politica_privacidade_versao' => ['1.0', 'Versao vigente da politica de privacidade.'],
        'api_padrao' => ['REST JSON com sessao PHP autenticada', 'Padrao de integracao usado pela API.'],
        'backup_recomendado' => ['Exportar database/farmacia.sql antes de publicacoes.', 'Orientacao operacional de backup.'],
    ] as $chave => [$valor, $descricao]) {
        upsert_system_setting($pdo, $chave, $valor, $descricao);
    }

    $technicalSettings = $pdo->prepare(
        'UPDATE configuracoes_sistema SET valor = :valor WHERE chave = :chave'
    );
    $technicalSettings->execute([
        'chave' => 'schema_version',
        'valor' => defined('APP_VERSION') ? APP_VERSION : '2.3.0',
    ]);
    $technicalSettings->execute([
        'chave' => 'ambiente',
        'valor' => 'Apache local e MariaDB como servico do Windows',
    ]);

    $exists = $pdo->prepare('SELECT COUNT(*) FROM integracoes_externas WHERE nome = ?');
    $stmt = $pdo->prepare(
        'INSERT INTO integracoes_externas (nome, tipo, base_url, status, ultimo_teste_at, observacao)
        VALUES (:nome, :tipo, :base_url, :status, :ultimo_teste_at, :observacao)'
    );

    foreach ([
        ['Consulta ANVISA local', 'ANVISA', 'api/anvisa.php', 'ATIVA', date('Y-m-d H:i:s'), 'Confere registros ANVISA previamente validados e armazenados no banco local.'],
        ['Catalogo DCB ANVISA', 'ANVISA', 'api/dcb.php', 'ATIVA', date('Y-m-d H:i:s'), '12 mil denominacoes oficiais importadas da lista DCB vigente em 16/04/2026.'],
        ['OpenFDA Drug Label', 'OUTRO', 'https://api.fda.gov/drug/label.json', 'ATIVA', null, 'Consulta online de rotulos e dados de medicamentos da FDA.'],
        ['RxNorm NIH', 'OUTRO', 'https://rxnav.nlm.nih.gov/REST/', 'ATIVA', null, 'Busca padronizada de conceitos e nomes de medicamentos.'],
        ['Sistema hospitalar', 'HOSPITALAR', null, 'PLANEJADA', null, 'Preparado para troca futura de dados via API.'],
        ['Aplicativo mobile', 'MOBILE', null, 'PLANEJADA', null, 'Consumo previsto dos endpoints JSON autenticados.'],
        ['Dashboard corporativo', 'DASHBOARD', 'api/relatorios.php', 'PLANEJADA', null, 'Base para BI, indicadores e paineis externos.'],
    ] as $row) {
        $exists->execute([$row[0]]);

        if ((int)$exists->fetchColumn() > 0) {
            continue;
        }

        $stmt->execute([
            'nome' => $row[0],
            'tipo' => $row[1],
            'base_url' => $row[2],
            'status' => $row[3],
            'ultimo_teste_at' => $row[4],
            'observacao' => $row[5],
        ]);
    }

    $pdo->exec(
        "UPDATE integracoes_externas
        SET status = 'ATIVA',
            base_url = 'api/mobile.php',
            ultimo_teste_at = CURRENT_TIMESTAMP,
            observacao = 'PWA responsiva com resumo operacional e navegacao mobile.'
        WHERE nome = 'Aplicativo mobile'"
    );
    $pdo->exec(
        "UPDATE integracoes_externas
        SET base_url = 'api/anvisa.php',
            status = 'ATIVA',
            ultimo_teste_at = CURRENT_TIMESTAMP,
            observacao = 'Confere registros ANVISA previamente validados e armazenados no banco local.'
        WHERE nome = 'Consulta ANVISA local'"
    );
}

function upsert_system_setting(PDO $pdo, string $chave, string $valor, string $descricao): void
{
    $stmt = $pdo->prepare(
        'INSERT INTO configuracoes_sistema (chave, valor, descricao)
        VALUES (:chave, :valor, :descricao)
        ON DUPLICATE KEY UPDATE descricao = VALUES(descricao)'
    );
    $stmt->execute([
        'chave' => $chave,
        'valor' => $valor,
        'descricao' => $descricao,
    ]);
}

function seed_consumption_history_if_empty(PDO $pdo): void
{
    $count = (int)$pdo->query("SELECT COUNT(*) FROM movimentacoes_estoque WHERE tipo = 'SAIDA'")->fetchColumn();

    if ($count > 0) {
        return;
    }

    $usuarioId = (int)($pdo->query("SELECT id FROM usuarios WHERE username = 'farmacia' LIMIT 1")->fetchColumn() ?: 0);

    if ($usuarioId <= 0) {
        $usuarioId = (int)($pdo->query("SELECT id FROM usuarios ORDER BY id LIMIT 1")->fetchColumn() ?: 0);
    }

    if ($usuarioId <= 0) {
        return;
    }

    $stmt = $pdo->prepare(
        'INSERT INTO movimentacoes_estoque (medicamento_id, usuario_id, tipo, quantidade, motivo, observacao, created_at)
        VALUES (:medicamento_id, :usuario_id, :tipo, :quantidade, :motivo, :observacao, :created_at)'
    );

    foreach ([
        ['Amoxicilina', -8, 'Dispensacao', 'Historico inicial para previsao de falta', date('Y-m-d H:i:s', strtotime('-12 days'))],
        ['Vitamina C', -18, 'Dispensacao', 'Historico inicial para previsao de falta', date('Y-m-d H:i:s', strtotime('-8 days'))],
    ] as $row) {
        $medicamentoId = medicamento_id_by_name($pdo, $row[0]);

        if (!$medicamentoId) {
            continue;
        }

        $stmt->execute([
            'medicamento_id' => $medicamentoId,
            'usuario_id' => $usuarioId,
            'tipo' => 'SAIDA',
            'quantidade' => $row[1],
            'motivo' => $row[2],
            'observacao' => $row[3],
            'created_at' => $row[4],
        ]);
    }
}

function upgrade_default_passwords(PDO $pdo): void
{
    $users = [
        ['username' => 'admin', 'old_password' => 'admin123', 'new_password' => DEFAULT_ADMIN_PASSWORD],
        ['username' => 'farmacia', 'old_password' => 'farmacia123', 'new_password' => DEFAULT_FARMACIA_PASSWORD],
    ];

    $select = $pdo->prepare('SELECT id, senha_hash FROM usuarios WHERE username = ? LIMIT 1');
    $update = $pdo->prepare('UPDATE usuarios SET senha_hash = ? WHERE id = ?');

    foreach ($users as $user) {
        $select->execute([$user['username']]);
        $row = $select->fetch();

        if (!$row || !password_verify($user['old_password'], $row['senha_hash'])) {
            continue;
        }

        $update->execute([
            password_hash($user['new_password'], PASSWORD_DEFAULT),
            $row['id'],
        ]);
    }
}

function medicamento_defaults(): array
{
    $now = now_iso();

    return [
        'id' => 0,
        'nome' => '',
        'categoria' => 'Medicamento Geral',
        'principio_ativo' => '',
        'dosagem' => '',
        'apresentacao' => 'Comprimido',
        'fabricante' => '',
        'fornecedor' => '',
        'lote' => '',
        'registro_anvisa' => '',
        'validade' => '',
        'estoque' => 0,
        'estoque_minimo' => 0,
        'preco' => 0.0,
        'status' => 'ATIVO',
        'controlado' => false,
        'uso_regular' => false,
        'localizacao' => '',
        'descricao' => '',
        'created_at' => $now,
        'updated_at' => $now,
    ];
}

function load_users(): array
{
    ensure_data_setup();
    $stmt = db()->query(
        'SELECT id, username, senha_hash AS password, nome AS name, perfil AS role
        FROM usuarios
        WHERE ativo = 1
        ORDER BY id'
    );
    $users = $stmt->fetchAll();

    return is_array($users) ? $users : [];
}

function user_role_options(): array
{
    return ['Administrador', 'Gestor', 'Farmaceutico', 'Atendente', 'Visualizador'];
}

function normalize_user_role(string $role): string
{
    $role = trim($role);

    return in_array($role, user_role_options(), true) ? $role : 'Visualizador';
}

function load_all_users(): array
{
    ensure_data_setup();
    $stmt = db()->query(
        'SELECT id, username, nome AS name, perfil AS role, ativo, created_at, updated_at
        FROM usuarios
        ORDER BY ativo DESC, nome ASC, id ASC'
    );
    $users = $stmt->fetchAll();

    return is_array($users) ? $users : [];
}

function find_user_by_id(int $id): ?array
{
    if ($id <= 0) {
        return null;
    }

    ensure_data_setup();
    $stmt = db()->prepare(
        'SELECT id, username, nome AS name, perfil AS role, ativo, created_at, updated_at
        FROM usuarios
        WHERE id = ?
        LIMIT 1'
    );
    $stmt->execute([$id]);
    $user = $stmt->fetch();

    return is_array($user) ? $user : null;
}

function sanitize_user_input(array $input, ?array $existing = null): array
{
    return [
        'id' => (int)($existing['id'] ?? 0),
        'name' => trim((string)($input['name'] ?? $existing['name'] ?? '')),
        'username' => trim((string)($input['username'] ?? $existing['username'] ?? '')),
        'role' => normalize_user_role((string)($input['role'] ?? $existing['role'] ?? 'Atendente')),
        'active' => !empty($input['active']) ? 1 : 0,
        'password' => (string)($input['password'] ?? ''),
    ];
}

function create_user(array $user): int
{
    ensure_data_setup();

    if (strlen((string)($user['password'] ?? '')) < 10) {
        throw new InvalidArgumentException('A senha deve ter pelo menos 10 caracteres.');
    }

    $stmt = db()->prepare(
        'INSERT INTO usuarios (nome, username, senha_hash, perfil, ativo)
        VALUES (:nome, :username, :senha_hash, :perfil, :ativo)'
    );
    $stmt->execute([
        'nome' => $user['name'],
        'username' => $user['username'],
        'senha_hash' => password_hash($user['password'], PASSWORD_DEFAULT),
        'perfil' => $user['role'],
        'ativo' => (int)$user['active'],
    ]);

    return (int)db()->lastInsertId();
}

function update_user(array $user): void
{
    ensure_data_setup();

    if (($user['password'] ?? '') !== '' && strlen((string)$user['password']) < 10) {
        throw new InvalidArgumentException('A nova senha deve ter pelo menos 10 caracteres.');
    }

    $current = find_user_by_id((int)$user['id']);

    if (
        $current
        && $current['role'] === 'Administrador'
        && ($user['role'] !== 'Administrador' || (int)$user['active'] !== 1)
    ) {
        $activeManagers = (int)db()->query(
            "SELECT COUNT(*) FROM usuarios WHERE perfil = 'Administrador' AND ativo = 1"
        )->fetchColumn();

        if ($activeManagers <= 1) {
            throw new InvalidArgumentException('O sistema deve manter pelo menos um Administrador ativo.');
        }
    }

    $params = [
        'id' => (int)$user['id'],
        'nome' => $user['name'],
        'username' => $user['username'],
        'perfil' => $user['role'],
        'ativo' => (int)$user['active'],
    ];

    if ($user['password'] !== '') {
        $params['senha_hash'] = password_hash($user['password'], PASSWORD_DEFAULT);
        $sql = 'UPDATE usuarios
            SET nome = :nome, username = :username, perfil = :perfil, ativo = :ativo, senha_hash = :senha_hash
            WHERE id = :id';
    } else {
        $sql = 'UPDATE usuarios
            SET nome = :nome, username = :username, perfil = :perfil, ativo = :ativo
            WHERE id = :id';
    }

    $stmt = db()->prepare($sql);
    $stmt->execute($params);
}

function delete_user_by_id(int $id): bool
{
    if ($id <= 0) {
        return false;
    }

    ensure_data_setup();
    $user = find_user_by_id($id);

    if ($user && $user['role'] === 'Administrador') {
        $activeManagers = (int)db()->query(
            "SELECT COUNT(*) FROM usuarios WHERE perfil = 'Administrador' AND ativo = 1"
        )->fetchColumn();

        if ($activeManagers <= 1) {
            return false;
        }
    }

    $stmt = db()->prepare('UPDATE usuarios SET ativo = 0 WHERE id = ?');
    $stmt->execute([$id]);

    return $stmt->rowCount() > 0;
}

function paciente_status_options(): array
{
    return ['ATIVO', 'INATIVO'];
}

function paciente_medicamento_status_options(): array
{
    return ['ATIVO', 'CONCLUIDO', 'SUSPENSO'];
}

function load_pacientes(array $filters = []): array
{
    ensure_data_setup();
    $where = [];
    $params = [];
    $q = trim((string)($filters['q'] ?? ''));
    $status = strtoupper(trim((string)($filters['status'] ?? '')));

    if ($q !== '') {
        $where[] = '(nome LIKE :q OR cpf LIKE :q OR cns LIKE :q OR telefone LIKE :q)';
        $params['q'] = '%' . $q . '%';
    }

    if (in_array($status, paciente_status_options(), true)) {
        $where[] = 'ativo = :ativo';
        $params['ativo'] = $status === 'ATIVO' ? 1 : 0;
    }

    $sql = 'SELECT id, nome, cpf, cns, data_nascimento, sexo, telefone, email,
        cep, logradouro, bairro, numero, complemento, endereco, cidade, uf, latitude, longitude,
        observacoes, ativo, created_at, updated_at
        FROM pacientes';

    if ($where) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }

    $sql .= ' ORDER BY ativo DESC, nome ASC, id ASC';
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    return is_array($rows) ? $rows : [];
}

function find_paciente_by_id(int $id): ?array
{
    if ($id <= 0) {
        return null;
    }

    ensure_data_setup();
    $stmt = db()->prepare(
        'SELECT id, nome, cpf, cns, data_nascimento, sexo, telefone, email,
            cep, logradouro, bairro, numero, complemento, endereco, cidade, uf, latitude, longitude,
            observacoes, ativo, created_at, updated_at
        FROM pacientes
        WHERE id = ?
        LIMIT 1'
    );
    $stmt->execute([$id]);
    $row = $stmt->fetch();

    return is_array($row) ? $row : null;
}

function sanitize_paciente_input(array $input, ?array $existing = null): array
{
    $logradouro = trim((string)($input['logradouro'] ?? $existing['logradouro'] ?? $input['endereco'] ?? $existing['endereco'] ?? ''));
    $numero = trim((string)($input['numero'] ?? $existing['numero'] ?? ''));
    $complemento = trim((string)($input['complemento'] ?? $existing['complemento'] ?? ''));

    return [
        'id' => (int)($existing['id'] ?? 0),
        'nome' => trim((string)($input['nome'] ?? $existing['nome'] ?? '')),
        'cpf' => trim((string)($input['cpf'] ?? $existing['cpf'] ?? '')),
        'cns' => trim((string)($input['cns'] ?? $existing['cns'] ?? '')),
        'data_nascimento' => trim((string)($input['data_nascimento'] ?? $existing['data_nascimento'] ?? '')),
        'sexo' => trim((string)($input['sexo'] ?? $existing['sexo'] ?? '')),
        'telefone' => trim((string)($input['telefone'] ?? $existing['telefone'] ?? '')),
        'email' => trim((string)($input['email'] ?? $existing['email'] ?? '')),
        'cep' => format_cep((string)($input['cep'] ?? $existing['cep'] ?? '')),
        'logradouro' => $logradouro,
        'bairro' => trim((string)($input['bairro'] ?? $existing['bairro'] ?? '')),
        'numero' => $numero,
        'complemento' => $complemento,
        'endereco' => compose_address($logradouro, $numero, $complemento),
        'cidade' => trim((string)($input['cidade'] ?? $existing['cidade'] ?? '')),
        'uf' => strtoupper(substr(trim((string)($input['uf'] ?? $existing['uf'] ?? '')), 0, 2)),
        'latitude' => normalize_coordinate($input['latitude'] ?? $existing['latitude'] ?? null, -90, 90),
        'longitude' => normalize_coordinate($input['longitude'] ?? $existing['longitude'] ?? null, -180, 180),
        'observacoes' => trim((string)($input['observacoes'] ?? $existing['observacoes'] ?? '')),
        'ativo' => array_key_exists('ativo', $input)
            ? (!empty($input['ativo']) ? 1 : 0)
            : (int)($existing['ativo'] ?? 1),
    ];
}

function validate_paciente(array $paciente): void
{
    if ($paciente['nome'] === '') {
        throw new InvalidArgumentException('O nome do paciente e obrigatorio.');
    }

    if ($paciente['email'] !== '' && !filter_var($paciente['email'], FILTER_VALIDATE_EMAIL)) {
        throw new InvalidArgumentException('Informe um email valido.');
    }
}

function create_paciente(array $paciente): int
{
    ensure_data_setup();
    validate_paciente($paciente);
    $stmt = db()->prepare(
        'INSERT INTO pacientes (
            nome, cpf, cns, data_nascimento, sexo, telefone, email, cep, logradouro, bairro,
            numero, complemento, endereco, cidade, uf, latitude, longitude, observacoes, ativo
        ) VALUES (
            :nome, :cpf, :cns, :data_nascimento, :sexo, :telefone, :email, :cep, :logradouro, :bairro,
            :numero, :complemento, :endereco, :cidade, :uf, :latitude, :longitude, :observacoes, :ativo
        )'
    );
    $stmt->execute([
        'nome' => $paciente['nome'],
        'cpf' => nullable_string($paciente['cpf']),
        'cns' => nullable_string($paciente['cns']),
        'data_nascimento' => nullable_string($paciente['data_nascimento']),
        'sexo' => nullable_string($paciente['sexo']),
        'telefone' => nullable_string($paciente['telefone']),
        'email' => nullable_string($paciente['email']),
        'cep' => nullable_string($paciente['cep']),
        'logradouro' => nullable_string($paciente['logradouro']),
        'bairro' => nullable_string($paciente['bairro']),
        'numero' => nullable_string($paciente['numero']),
        'complemento' => nullable_string($paciente['complemento']),
        'endereco' => nullable_string($paciente['endereco']),
        'cidade' => nullable_string($paciente['cidade']),
        'uf' => nullable_string($paciente['uf']),
        'latitude' => $paciente['latitude'],
        'longitude' => $paciente['longitude'],
        'observacoes' => nullable_string($paciente['observacoes']),
        'ativo' => (int)$paciente['ativo'],
    ]);

    return (int)db()->lastInsertId();
}

function update_paciente(array $paciente): void
{
    ensure_data_setup();
    validate_paciente($paciente);
    $stmt = db()->prepare(
        'UPDATE pacientes SET
            nome = :nome,
            cpf = :cpf,
            cns = :cns,
            data_nascimento = :data_nascimento,
            sexo = :sexo,
            telefone = :telefone,
            email = :email,
            cep = :cep,
            logradouro = :logradouro,
            bairro = :bairro,
            numero = :numero,
            complemento = :complemento,
            endereco = :endereco,
            cidade = :cidade,
            uf = :uf,
            latitude = :latitude,
            longitude = :longitude,
            observacoes = :observacoes,
            ativo = :ativo
        WHERE id = :id'
    );
    $stmt->execute([
        'id' => (int)$paciente['id'],
        'nome' => $paciente['nome'],
        'cpf' => nullable_string($paciente['cpf']),
        'cns' => nullable_string($paciente['cns']),
        'data_nascimento' => nullable_string($paciente['data_nascimento']),
        'sexo' => nullable_string($paciente['sexo']),
        'telefone' => nullable_string($paciente['telefone']),
        'email' => nullable_string($paciente['email']),
        'cep' => nullable_string($paciente['cep']),
        'logradouro' => nullable_string($paciente['logradouro']),
        'bairro' => nullable_string($paciente['bairro']),
        'numero' => nullable_string($paciente['numero']),
        'complemento' => nullable_string($paciente['complemento']),
        'endereco' => nullable_string($paciente['endereco']),
        'cidade' => nullable_string($paciente['cidade']),
        'uf' => nullable_string($paciente['uf']),
        'latitude' => $paciente['latitude'],
        'longitude' => $paciente['longitude'],
        'observacoes' => nullable_string($paciente['observacoes']),
        'ativo' => (int)$paciente['ativo'],
    ]);
}

function deactivate_paciente(int $id): bool
{
    if ($id <= 0) {
        return false;
    }

    ensure_data_setup();
    $stmt = db()->prepare('UPDATE pacientes SET ativo = 0 WHERE id = ?');
    $stmt->execute([$id]);

    return $stmt->rowCount() > 0;
}

function load_paciente_medicamentos(int $pacienteId): array
{
    ensure_data_setup();
    $stmt = db()->prepare(
        'SELECT
            pm.id,
            pm.paciente_id,
            pm.medicamento_id,
            m.nome AS medicamento,
            m.dosagem,
            m.apresentacao,
            pm.usuario_id,
            u.nome AS usuario,
            pm.prescricao,
            pm.posologia,
            pm.frequencia,
            pm.data_inicio,
            pm.data_fim,
            pm.quantidade_dispensada,
            pm.movimentacao_id,
            pm.status,
            pm.observacoes,
            pm.created_at,
            pm.updated_at
        FROM paciente_medicamentos pm
        INNER JOIN medicamentos m ON m.id = pm.medicamento_id
        INNER JOIN usuarios u ON u.id = pm.usuario_id
        WHERE pm.paciente_id = ?
        ORDER BY FIELD(pm.status, "ATIVO", "SUSPENSO", "CONCLUIDO"), pm.created_at DESC, pm.id DESC'
    );
    $stmt->execute([$pacienteId]);
    $rows = $stmt->fetchAll();

    return is_array($rows) ? $rows : [];
}

function create_paciente_medicamento(array $input, int $usuarioId): int
{
    ensure_data_setup();
    $pacienteId = (int)($input['paciente_id'] ?? 0);
    $medicamentoId = (int)($input['medicamento_id'] ?? 0);
    $quantidade = (int)($input['quantidade_dispensada'] ?? $input['quantidade'] ?? 0);
    $status = strtoupper(trim((string)($input['status'] ?? 'ATIVO')));

    if (!in_array($status, paciente_medicamento_status_options(), true)) {
        $status = 'ATIVO';
    }

    $paciente = find_paciente_by_id($pacienteId);

    if (!$paciente) {
        throw new InvalidArgumentException('Paciente nao encontrado.');
    }

    if ($medicamentoId <= 0 || $quantidade <= 0) {
        throw new InvalidArgumentException('Informe o medicamento e a quantidade dispensada.');
    }

    $pdo = db();

    try {
        $pdo->beginTransaction();

        $medicineStmt = $pdo->prepare(
            'SELECT id, nome, estoque_atual, estoque_minimo, status
            FROM medicamentos
            WHERE id = ?
            LIMIT 1
            FOR UPDATE'
        );
        $medicineStmt->execute([$medicamentoId]);
        $medicamento = $medicineStmt->fetch();

        if (!is_array($medicamento) || $medicamento['status'] === 'INATIVO') {
            throw new InvalidArgumentException('Medicamento nao encontrado ou inativo.');
        }

        $estoqueAtual = (int)$medicamento['estoque_atual'];

        if ($quantidade > $estoqueAtual) {
            throw new InvalidArgumentException(
                'A quantidade dispensada e maior que o estoque atual de ' . $estoqueAtual . ' unidade(s).'
            );
        }

        $novoEstoque = $estoqueAtual - $quantidade;
        $novoStatus = $novoEstoque <= (int)$medicamento['estoque_minimo'] ? 'EM FALTA' : 'ATIVO';
        $updateStock = $pdo->prepare(
            'UPDATE medicamentos
            SET estoque_atual = ?, status = ?, updated_at = CURRENT_TIMESTAMP
            WHERE id = ?'
        );
        $updateStock->execute([$novoEstoque, $novoStatus, $medicamentoId]);

        $stmt = $pdo->prepare(
            'INSERT INTO paciente_medicamentos (
                paciente_id, medicamento_id, usuario_id, prescricao, posologia, frequencia,
                data_inicio, data_fim, quantidade_dispensada, status, observacoes
            ) VALUES (
                :paciente_id, :medicamento_id, :usuario_id, :prescricao, :posologia, :frequencia,
                :data_inicio, :data_fim, :quantidade_dispensada, :status, :observacoes
            )'
        );
        $stmt->execute([
            'paciente_id' => $pacienteId,
            'medicamento_id' => $medicamentoId,
            'usuario_id' => $usuarioId,
            'prescricao' => nullable_string(trim((string)($input['prescricao'] ?? ''))),
            'posologia' => nullable_string(trim((string)($input['posologia'] ?? ''))),
            'frequencia' => nullable_string(trim((string)($input['frequencia'] ?? ''))),
            'data_inicio' => nullable_string(trim((string)($input['data_inicio'] ?? ''))),
            'data_fim' => nullable_string(trim((string)($input['data_fim'] ?? ''))),
            'quantidade_dispensada' => $quantidade,
            'status' => $status,
            'observacoes' => nullable_string(trim((string)($input['observacoes'] ?? ''))),
        ]);
        $vinculoId = (int)$pdo->lastInsertId();

        $movement = $pdo->prepare(
            'INSERT INTO movimentacoes_estoque (
                medicamento_id, usuario_id, tipo, quantidade, motivo, observacao
            ) VALUES (
                :medicamento_id, :usuario_id, "SAIDA", :quantidade, :motivo, :observacao
            )'
        );
        $movement->execute([
            'medicamento_id' => $medicamentoId,
            'usuario_id' => $usuarioId,
            'quantidade' => -$quantidade,
            'motivo' => 'Dispensacao para paciente',
            'observacao' => 'Paciente: ' . $paciente['nome'] . ' | Vinculo assistencial #' . $vinculoId,
        ]);
        $movimentacaoId = (int)$pdo->lastInsertId();

        $linkMovement = $pdo->prepare(
            'UPDATE paciente_medicamentos SET movimentacao_id = ? WHERE id = ?'
        );
        $linkMovement->execute([$movimentacaoId, $vinculoId]);

        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        throw $exception;
    }

    sync_alertas(load_medicamentos());

    return $vinculoId;
}

function update_paciente_medicamento_status(int $id, string $status, ?int $pacienteId = null): bool
{
    $status = strtoupper(trim($status));

    if ($id <= 0 || !in_array($status, paciente_medicamento_status_options(), true)) {
        return false;
    }

    ensure_data_setup();
    if ($pacienteId !== null && $pacienteId > 0) {
        $stmt = db()->prepare('UPDATE paciente_medicamentos SET status = ? WHERE id = ? AND paciente_id = ?');
        $stmt->execute([$status, $id, $pacienteId]);
    } else {
        $stmt = db()->prepare('UPDATE paciente_medicamentos SET status = ? WHERE id = ?');
        $stmt->execute([$status, $id]);
    }

    return $stmt->rowCount() > 0;
}

function nullable_string(string $value): ?string
{
    $value = trim($value);

    return $value === '' ? null : $value;
}

function format_cep(string $value): string
{
    $digits = preg_replace('/\D+/', '', $value) ?? '';

    if (strlen($digits) !== 8) {
        return substr(trim($value), 0, 9);
    }

    return substr($digits, 0, 5) . '-' . substr($digits, 5);
}

function compose_address(string $logradouro, string $numero = '', string $complemento = ''): string
{
    $parts = [];
    $logradouro = trim($logradouro);
    $numero = trim($numero);
    $complemento = trim($complemento);

    if ($logradouro !== '') {
        $parts[] = $logradouro;
    }

    if ($numero !== '') {
        $parts[] = $numero;
    }

    if ($complemento !== '') {
        $parts[] = $complemento;
    }

    return implode(', ', $parts);
}

function normalize_coordinate(mixed $value, float $minimum, float $maximum): ?float
{
    if ($value === null || trim((string)$value) === '') {
        return null;
    }

    $number = filter_var(str_replace(',', '.', (string)$value), FILTER_VALIDATE_FLOAT);

    if ($number === false || $number < $minimum || $number > $maximum) {
        return null;
    }

    return round((float)$number, 7);
}

function mysql_datetime(?string $value): string
{
    if (!$value) {
        return date('Y-m-d H:i:s');
    }

    $timestamp = strtotime($value);

    return $timestamp ? date('Y-m-d H:i:s', $timestamp) : date('Y-m-d H:i:s');
}

function ensure_categoria(string $nome, bool $controlado = false): int
{
    $nome = trim($nome) ?: 'Medicamento Geral';
    $pdo = db();
    $stmt = $pdo->prepare('SELECT id FROM categorias WHERE nome = ? LIMIT 1');
    $stmt->execute([$nome]);
    $id = $stmt->fetchColumn();

    if ($id) {
        if ($controlado) {
            $update = $pdo->prepare('UPDATE categorias SET controlado = 1 WHERE id = ?');
            $update->execute([$id]);
        }

        return (int)$id;
    }

    $stmt = $pdo->prepare('INSERT INTO categorias (nome, controlado) VALUES (?, ?)');
    $stmt->execute([$nome, $controlado ? 1 : 0]);

    return (int)$pdo->lastInsertId();
}

function ensure_fornecedor(string $nome): ?int
{
    $nome = trim($nome);

    if ($nome === '') {
        return null;
    }

    $pdo = db();
    $stmt = $pdo->prepare('SELECT id FROM fornecedores WHERE nome = ? LIMIT 1');
    $stmt->execute([$nome]);
    $id = $stmt->fetchColumn();

    if ($id) {
        return (int)$id;
    }

    $stmt = $pdo->prepare('INSERT INTO fornecedores (nome) VALUES (?)');
    $stmt->execute([$nome]);

    return (int)$pdo->lastInsertId();
}

function upsert_medicamento(array $medicamento): void
{
    $medicamento = normalize_medicamento($medicamento);
    $categoriaId = ensure_categoria($medicamento['categoria'], $medicamento['controlado']);
    $fornecedorId = ensure_fornecedor($medicamento['fornecedor']);
    $pdo = db();

    $stmt = $pdo->prepare(
        'INSERT INTO medicamentos (
            id, categoria_id, fornecedor_id, nome, principio_ativo, dosagem, apresentacao,
            fabricante, lote, registro_anvisa, validade, estoque_atual, estoque_minimo,
            preco_unitario, controlado, uso_regular, localizacao, status, descricao, created_at, updated_at
        ) VALUES (
            :id, :categoria_id, :fornecedor_id, :nome, :principio_ativo, :dosagem, :apresentacao,
            :fabricante, :lote, :registro_anvisa, :validade, :estoque_atual, :estoque_minimo,
            :preco_unitario, :controlado, :uso_regular, :localizacao, :status, :descricao, :created_at, :updated_at
        )
        ON DUPLICATE KEY UPDATE
            categoria_id = VALUES(categoria_id),
            fornecedor_id = VALUES(fornecedor_id),
            nome = VALUES(nome),
            principio_ativo = VALUES(principio_ativo),
            dosagem = VALUES(dosagem),
            apresentacao = VALUES(apresentacao),
            fabricante = VALUES(fabricante),
            lote = VALUES(lote),
            registro_anvisa = VALUES(registro_anvisa),
            validade = VALUES(validade),
            estoque_atual = VALUES(estoque_atual),
            estoque_minimo = VALUES(estoque_minimo),
            preco_unitario = VALUES(preco_unitario),
            controlado = VALUES(controlado),
            uso_regular = VALUES(uso_regular),
            localizacao = VALUES(localizacao),
            status = VALUES(status),
            descricao = VALUES(descricao),
            updated_at = VALUES(updated_at)'
    );

    $stmt->execute([
        'id' => $medicamento['id'],
        'categoria_id' => $categoriaId,
        'fornecedor_id' => $fornecedorId,
        'nome' => $medicamento['nome'],
        'principio_ativo' => $medicamento['principio_ativo'],
        'dosagem' => nullable_string($medicamento['dosagem']),
        'apresentacao' => nullable_string($medicamento['apresentacao']),
        'fabricante' => nullable_string($medicamento['fabricante']),
        'lote' => nullable_string($medicamento['lote']),
        'registro_anvisa' => nullable_string($medicamento['registro_anvisa']),
        'validade' => nullable_string($medicamento['validade']),
        'estoque_atual' => $medicamento['estoque'],
        'estoque_minimo' => $medicamento['estoque_minimo'],
        'preco_unitario' => $medicamento['preco'],
        'controlado' => $medicamento['controlado'] ? 1 : 0,
        'uso_regular' => $medicamento['uso_regular'] ? 1 : 0,
        'localizacao' => nullable_string($medicamento['localizacao']),
        'status' => $medicamento['status'],
        'descricao' => nullable_string($medicamento['descricao']),
        'created_at' => mysql_datetime($medicamento['created_at']),
        'updated_at' => mysql_datetime($medicamento['updated_at']),
    ]);
}

function normalize_medicamento_status(string $status): string
{
    $status = strtoupper(trim($status));
    $valid = medicamento_status_options();

    return in_array($status, $valid, true) ? $status : 'ATIVO';
}

function normalize_medicamento(array $medicamento): array
{
    $defaults = medicamento_defaults();
    $normalized = array_merge($defaults, $medicamento);

    $normalized['id'] = max(0, (int)($normalized['id'] ?? 0));
    $normalized['nome'] = trim((string)($normalized['nome'] ?? ''));
    $normalized['categoria'] = trim((string)($normalized['categoria'] ?? 'Medicamento Geral'));
    $normalized['principio_ativo'] = trim((string)($normalized['principio_ativo'] ?? ''));
    $normalized['dosagem'] = trim((string)($normalized['dosagem'] ?? ''));
    $normalized['apresentacao'] = trim((string)($normalized['apresentacao'] ?? ''));
    $normalized['fabricante'] = trim((string)($normalized['fabricante'] ?? ''));
    $normalized['fornecedor'] = trim((string)($normalized['fornecedor'] ?? ''));
    $normalized['lote'] = trim((string)($normalized['lote'] ?? ''));
    $normalized['registro_anvisa'] = trim((string)($normalized['registro_anvisa'] ?? ''));
    $normalized['validade'] = trim((string)($normalized['validade'] ?? ''));
    $normalized['estoque'] = max(0, (int)($normalized['estoque'] ?? 0));
    $normalized['estoque_minimo'] = max(0, (int)($normalized['estoque_minimo'] ?? 0));
    $normalized['preco'] = max(0, (float)str_replace(',', '.', (string)($normalized['preco'] ?? 0)));
    $normalized['status'] = normalize_medicamento_status((string)($normalized['status'] ?? 'ATIVO'));
    $normalized['controlado'] = filter_var($normalized['controlado'], FILTER_VALIDATE_BOOLEAN);
    $normalized['uso_regular'] = filter_var($normalized['uso_regular'], FILTER_VALIDATE_BOOLEAN);
    $normalized['localizacao'] = trim((string)($normalized['localizacao'] ?? ''));
    $normalized['descricao'] = trim((string)($normalized['descricao'] ?? ''));
    $normalized['created_at'] = trim((string)($normalized['created_at'] ?? now_iso())) ?: now_iso();
    $normalized['updated_at'] = trim((string)($normalized['updated_at'] ?? now_iso())) ?: now_iso();

    return $normalized;
}

function load_medicamentos(): array
{
    ensure_data_setup();
    $stmt = db()->query(
        "SELECT
            m.id,
            COALESCE(c.nome, 'Medicamento Geral') AS categoria,
            COALESCE(f.nome, '') AS fornecedor,
            m.nome,
            m.principio_ativo,
            m.dosagem,
            m.apresentacao,
            m.fabricante,
            m.lote,
            m.registro_anvisa,
            DATE_FORMAT(m.validade, '%Y-%m-%d') AS validade,
            m.estoque_atual AS estoque,
            m.estoque_minimo,
            m.preco_unitario AS preco,
            m.status,
            m.controlado,
            m.uso_regular,
            m.localizacao,
            m.descricao,
            m.created_at,
            m.updated_at
        FROM medicamentos m
        LEFT JOIN categorias c ON c.id = m.categoria_id
        LEFT JOIN fornecedores f ON f.id = m.fornecedor_id
        ORDER BY m.id"
    );

    return array_map('normalize_medicamento', $stmt->fetchAll());
}

function save_medicamentos(array $medicamentos): bool
{
    ensure_data_setup();
    $normalized = array_map('normalize_medicamento', array_values($medicamentos));
    $pdo = db();

    try {
        $pdo->beginTransaction();

        foreach ($normalized as $medicamento) {
            upsert_medicamento($medicamento);
        }

        $pdo->commit();

        return true;
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        throw $exception;
    }
}

function save_medicamento(array $medicamento): void
{
    ensure_data_setup();
    upsert_medicamento($medicamento);
    sync_alertas(load_medicamentos());
}

function delete_medicamento_by_id(int $id): bool
{
    if ($id <= 0) {
        return false;
    }

    ensure_data_setup();
    $stmt = db()->prepare('DELETE FROM medicamentos WHERE id = ?');
    $stmt->execute([$id]);

    $deleted = $stmt->rowCount() > 0;

    if ($deleted) {
        sync_alertas(load_medicamentos());
    }

    return $deleted;
}

function movimentacao_tipo_options(): array
{
    return ['ENTRADA', 'SAIDA', 'PERDA'];
}

function normalize_movimentacao_tipo(string $tipo): string
{
    $tipo = strtoupper(trim($tipo));

    return in_array($tipo, movimentacao_tipo_options(), true) ? $tipo : 'ENTRADA';
}

function load_movimentacoes(?int $medicamentoId = null, int $limit = 100): array
{
    ensure_data_setup();
    $limit = max(1, min(300, $limit));
    $params = [];
    $where = '';

    if ($medicamentoId !== null && $medicamentoId > 0) {
        $where = 'WHERE me.medicamento_id = ?';
        $params[] = $medicamentoId;
    }

    $stmt = db()->prepare(
        "SELECT
            me.id,
            me.medicamento_id,
            m.nome AS medicamento,
            u.nome AS usuario,
            me.tipo,
            me.quantidade,
            me.motivo,
            me.observacao,
            me.created_at
        FROM movimentacoes_estoque me
        INNER JOIN medicamentos m ON m.id = me.medicamento_id
        INNER JOIN usuarios u ON u.id = me.usuario_id
        $where
        ORDER BY me.created_at DESC, me.id DESC
        LIMIT $limit"
    );
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    return is_array($rows) ? $rows : [];
}

function register_movimentacao(array $input, int $usuarioId): void
{
    ensure_data_setup();
    $medicamentoId = (int)($input['medicamento_id'] ?? 0);
    $tipo = normalize_movimentacao_tipo((string)($input['tipo'] ?? 'ENTRADA'));
    $quantidade = max(0, (int)($input['quantidade'] ?? 0));
    $motivo = trim((string)($input['motivo'] ?? ''));
    $observacao = trim((string)($input['observacao'] ?? ''));

    if ($medicamentoId <= 0 || $quantidade <= 0) {
        throw new InvalidArgumentException('Informe medicamento e quantidade validos.');
    }

    $pdo = db();
    $stmt = $pdo->prepare('SELECT estoque_atual, estoque_minimo, status FROM medicamentos WHERE id = ? LIMIT 1');
    $stmt->execute([$medicamentoId]);
    $medicamentoAtual = $stmt->fetch();

    if (!is_array($medicamentoAtual)) {
        throw new InvalidArgumentException('Medicamento nao encontrado.');
    }

    $estoqueAtual = (int)$medicamentoAtual['estoque_atual'];
    $actor = find_user_by_id($usuarioId);

    if (!$actor || !user_can_register_movement_type($tipo, $actor)) {
        throw new InvalidArgumentException('Seu perfil nao tem permissao para este tipo de movimentacao.');
    }

    $delta = in_array($tipo, ['SAIDA', 'PERDA'], true) ? -$quantidade : $quantidade;
    $novoEstoque = $estoqueAtual + $delta;

    if ($novoEstoque < 0) {
        throw new InvalidArgumentException('A quantidade informada e maior que o estoque atual.');
    }

    try {
        $pdo->beginTransaction();

        $novoStatus = (string)$medicamentoAtual['status'];

        if ($novoStatus !== 'INATIVO') {
            $novoStatus = $novoEstoque <= (int)$medicamentoAtual['estoque_minimo'] ? 'EM FALTA' : 'ATIVO';
        }

        $update = $pdo->prepare('UPDATE medicamentos SET estoque_atual = ?, status = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?');
        $update->execute([$novoEstoque, $novoStatus, $medicamentoId]);

        $insert = $pdo->prepare(
            'INSERT INTO movimentacoes_estoque (medicamento_id, usuario_id, tipo, quantidade, motivo, observacao)
            VALUES (:medicamento_id, :usuario_id, :tipo, :quantidade, :motivo, :observacao)'
        );
        $insert->execute([
            'medicamento_id' => $medicamentoId,
            'usuario_id' => $usuarioId,
            'tipo' => $tipo,
            'quantidade' => $delta,
            'motivo' => nullable_string($motivo),
            'observacao' => nullable_string($observacao),
        ]);

        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        throw $exception;
    }

    sync_alertas(load_medicamentos());
}

function average_daily_consumption(int $medicamentoId, int $days = 30): float
{
    ensure_data_setup();
    $days = max(1, min(365, $days));
    $stmt = db()->prepare(
        "SELECT COALESCE(SUM(ABS(quantidade)), 0)
        FROM movimentacoes_estoque
        WHERE medicamento_id = ?
            AND tipo = 'SAIDA'
            AND created_at >= DATE_SUB(NOW(), INTERVAL $days DAY)"
    );
    $stmt->execute([$medicamentoId]);
    $total = (float)$stmt->fetchColumn();

    return $total / $days;
}

function load_consumption_summary(int $days = 30, int $limit = 5): array
{
    ensure_data_setup();
    $days = max(1, min(365, $days));
    $limit = max(1, min(20, $limit));
    $stmt = db()->prepare(
        "SELECT
            m.id,
            m.nome,
            m.estoque_atual AS estoque,
            m.estoque_minimo,
            COALESCE(SUM(ABS(me.quantidade)), 0) AS total_saida
        FROM movimentacoes_estoque me
        INNER JOIN medicamentos m ON m.id = me.medicamento_id
        WHERE me.tipo = 'SAIDA'
            AND me.created_at >= DATE_SUB(NOW(), INTERVAL $days DAY)
        GROUP BY m.id, m.nome, m.estoque_atual, m.estoque_minimo
        ORDER BY total_saida DESC, m.nome ASC
        LIMIT $limit"
    );
    $stmt->execute();
    $rows = $stmt->fetchAll();

    return is_array($rows) ? $rows : [];
}

function report_chart_data(int $consumptionDays = 30): array
{
    ensure_data_setup();
    $consumptionDays = max(7, min(365, $consumptionDays));
    $pdo = db();
    $months = [];
    $monthLabels = [];
    $start = new DateTimeImmutable('first day of this month');

    for ($offset = 11; $offset >= 0; $offset--) {
        $date = $start->modify("-$offset months");
        $key = $date->format('Y-m');
        $months[$key] = ['entrada' => 0, 'saida' => 0];
        $monthLabels[$key] = ucfirst(format_month_year_br($date));
    }

    $movementRows = $pdo->query(
        "SELECT DATE_FORMAT(created_at, '%Y-%m') AS mes, tipo, SUM(ABS(quantidade)) AS total
        FROM movimentacoes_estoque
        WHERE created_at >= DATE_FORMAT(DATE_SUB(CURRENT_DATE, INTERVAL 11 MONTH), '%Y-%m-01')
            AND tipo IN ('ENTRADA', 'SAIDA')
        GROUP BY mes, tipo
        ORDER BY mes"
    )->fetchAll();

    foreach ($movementRows as $row) {
        $month = (string)$row['mes'];

        if (!isset($months[$month])) {
            continue;
        }

        $key = $row['tipo'] === 'ENTRADA' ? 'entrada' : 'saida';
        $months[$month][$key] = (int)$row['total'];
    }

    $mostUsed = load_consumption_summary($consumptionDays, 8);
    $categoryRows = $pdo->query(
        "SELECT COALESCE(c.nome, 'Sem categoria') AS categoria,
            ROUND(SUM(m.estoque_atual * m.preco_unitario), 2) AS valor
        FROM medicamentos m
        LEFT JOIN categorias c ON c.id = m.categoria_id
        GROUP BY COALESCE(c.nome, 'Sem categoria')
        ORDER BY valor DESC, categoria
        LIMIT 10"
    )->fetchAll();

    $losses = array_fill_keys(array_keys($months), 0);
    $lossRows = $pdo->query(
        "SELECT DATE_FORMAT(created_at, '%Y-%m') AS mes, SUM(ABS(quantidade)) AS total
        FROM movimentacoes_estoque
        WHERE created_at >= DATE_FORMAT(DATE_SUB(CURRENT_DATE, INTERVAL 11 MONTH), '%Y-%m-01')
            AND tipo = 'PERDA'
            AND (LOWER(COALESCE(motivo, '')) LIKE '%venc%' OR LOWER(COALESCE(observacao, '')) LIKE '%venc%')
        GROUP BY mes
        ORDER BY mes"
    )->fetchAll();

    foreach ($lossRows as $row) {
        if (array_key_exists((string)$row['mes'], $losses)) {
            $losses[(string)$row['mes']] = (int)$row['total'];
        }
    }

    $criticalRows = $pdo->query(
        "SELECT COALESCE(NULLIF(TRIM(localizacao), ''), 'Nao informado') AS setor, COUNT(*) AS total
        FROM medicamentos
        WHERE estoque_atual <= estoque_minimo OR status = 'EM FALTA'
        GROUP BY COALESCE(NULLIF(TRIM(localizacao), ''), 'Nao informado')
        ORDER BY total DESC, setor
        LIMIT 10"
    )->fetchAll();

    return [
        'movements' => [
            'labels' => array_values($monthLabels),
            'entries' => array_column(array_values($months), 'entrada'),
            'exits' => array_column(array_values($months), 'saida'),
        ],
        'most_used' => [
            'labels' => array_column($mostUsed, 'nome'),
            'values' => array_map(static fn(array $row): int => (int)$row['total_saida'], $mostUsed),
        ],
        'stock_value' => [
            'labels' => array_column($categoryRows, 'categoria'),
            'values' => array_map(static fn(array $row): float => (float)$row['valor'], $categoryRows),
        ],
        'expiry_losses' => [
            'labels' => array_values($monthLabels),
            'values' => array_values($losses),
        ],
        'critical_by_sector' => [
            'labels' => array_column($criticalRows, 'setor'),
            'values' => array_map(static fn(array $row): int => (int)$row['total'], $criticalRows),
        ],
    ];
}

function format_month_year_br(DateTimeInterface $date): string
{
    $months = [
        1 => 'jan', 2 => 'fev', 3 => 'mar', 4 => 'abr', 5 => 'mai', 6 => 'jun',
        7 => 'jul', 8 => 'ago', 9 => 'set', 10 => 'out', 11 => 'nov', 12 => 'dez',
    ];

    return ($months[(int)$date->format('n')] ?? $date->format('m')) . '/' . $date->format('y');
}

function estoque_inteligencia(array $medicamento): array
{
    $medicamento = normalize_medicamento($medicamento);
    $estoque = (int)$medicamento['estoque'];
    $minimo = (int)$medicamento['estoque_minimo'];
    $mediaDiaria = average_daily_consumption((int)$medicamento['id']);
    $diasAteFaltar = $mediaDiaria > 0 ? (int)floor($estoque / $mediaDiaria) : null;
    $sugestaoMinima = max(0, ($minimo * 2) - $estoque);
    $sugestaoConsumo = $mediaDiaria > 0 ? max(0, (int)ceil(($mediaDiaria * 30) + $minimo - $estoque)) : 0;
    $sugestaoReposicao = max($sugestaoMinima, $sugestaoConsumo);

    if ($estoque <= $minimo) {
        $status = 'Reposicao necessaria';
        $class = 'badge-warning';
    } elseif ($diasAteFaltar !== null && $diasAteFaltar <= 15) {
        $status = 'Risco de falta';
        $class = 'badge-warning';
    } elseif ($mediaDiaria <= 0) {
        $status = 'Sem consumo registrado';
        $class = 'badge-soft';
    } else {
        $status = 'Estoque previsto regular';
        $class = 'badge-success';
    }

    return [
        'media_diaria' => $mediaDiaria,
        'dias_ate_faltar' => $diasAteFaltar,
        'sugestao_reposicao' => $sugestaoReposicao,
        'status' => $status,
        'class' => $class,
    ];
}

function flash_set(string $type, string $message): void
{
    $_SESSION['_flash'] = ['type' => $type, 'message' => $message];
}

function flash_get(): ?array
{
    if (!isset($_SESSION['_flash'])) {
        return null;
    }

    $flash = $_SESSION['_flash'];
    unset($_SESSION['_flash']);

    return $flash;
}

function csrf_token(): string
{
    if (empty($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['_csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_is_valid($token): bool
{
    $sessionToken = $_SESSION['_csrf_token'] ?? '';

    return is_string($sessionToken)
        && is_string($token)
        && $sessionToken !== ''
        && hash_equals($sessionToken, $token);
}

function require_valid_csrf(): void
{
    if (csrf_is_valid($_POST['_csrf'] ?? null)) {
        return;
    }

    http_response_code(403);
    exit('Sessao expirada. Volte e tente novamente.');
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function validated_current_user(): ?array
{
    $sessionUser = current_user();

    if (!$sessionUser || empty($sessionUser['id'])) {
        return null;
    }

    ensure_data_setup();
    $timeoutMinutes = max(5, min(480, (int)system_setting('sessao_timeout_minutos', '30')));
    $lastActivity = (int)($_SESSION['_last_activity'] ?? time());

    if ((time() - $lastActivity) > ($timeoutMinutes * 60)) {
        unset($_SESSION['user'], $_SESSION['_csrf_token'], $_SESSION['_last_activity']);
        $_SESSION['_flash'] = [
            'type' => 'error',
            'message' => 'Sua sessao expirou por inatividade. Entre novamente.',
        ];

        return null;
    }

    $stmt = db()->prepare(
        'SELECT id, username, nome AS name, perfil AS role
        FROM usuarios
        WHERE id = ? AND ativo = 1
        LIMIT 1'
    );
    $stmt->execute([(int)$sessionUser['id']]);
    $user = $stmt->fetch();

    if (!is_array($user)) {
        unset($_SESSION['user'], $_SESSION['_csrf_token']);
        return null;
    }

    $_SESSION['user'] = $user;
    $_SESSION['_last_activity'] = time();

    return $user;
}

function client_ip(): string
{
    $remote = trim((string)($_SERVER['REMOTE_ADDR'] ?? ''));
    $isLocalProxy = in_array($remote, ['127.0.0.1', '::1'], true);

    if ($isLocalProxy) {
        $cloudflareIp = trim((string)($_SERVER['HTTP_CF_CONNECTING_IP'] ?? ''));

        if (filter_var($cloudflareIp, FILTER_VALIDATE_IP)) {
            return $cloudflareIp;
        }

        $forwarded = explode(',', (string)($_SERVER['HTTP_X_FORWARDED_FOR'] ?? ''));
        $forwardedIp = trim((string)($forwarded[0] ?? ''));

        if (filter_var($forwardedIp, FILTER_VALIDATE_IP)) {
            return $forwardedIp;
        }
    }

    return filter_var($remote, FILTER_VALIDATE_IP) ? $remote : '0.0.0.0';
}

function login_rate_limit_status(string $username): array
{
    ensure_data_setup();
    $username = strtolower(trim($username));
    $stmt = db()->prepare(
        "SELECT COUNT(*)
        FROM login_tentativas
        WHERE sucesso = 0
            AND attempted_at >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)
            AND (ip = :ip OR username = :username)"
    );
    $stmt->execute([
        'ip' => client_ip(),
        'username' => $username,
    ]);
    $attempts = (int)$stmt->fetchColumn();

    $blocked = $attempts >= 8;

    if ($blocked) {
        create_system_notification(
            'login-bloqueado-' . hash('sha256', client_ip() . '|' . $username . '|' . date('Y-m-d-H')),
            'SEGURANCA',
            'CRITICO',
            'Usuario temporariamente bloqueado',
            'O limite de tentativas de acesso foi atingido para ' . ($username !== '' ? $username : 'usuario nao informado') . '.'
        );
    }

    return [
        'blocked' => $blocked,
        'attempts' => $attempts,
        'remaining' => max(0, 8 - $attempts),
        'retry_after' => 900,
    ];
}

function record_legal_acceptance(int $userId): void
{
    if ($userId <= 0) {
        return;
    }

    ensure_data_setup();
    $stmt = db()->prepare(
        'INSERT IGNORE INTO termos_aceites (usuario_id, tipo, versao, ip)
        VALUES (:usuario_id, :tipo, :versao, :ip)'
    );

    foreach ([
        'TERMOS' => system_setting('termo_uso_versao', '1.0'),
        'PRIVACIDADE' => system_setting('politica_privacidade_versao', '1.0'),
    ] as $type => $version) {
        $stmt->execute([
            'usuario_id' => $userId,
            'tipo' => $type,
            'versao' => $version,
            'ip' => client_ip(),
        ]);
    }
}

function record_login_attempt(string $username, bool $success): void
{
    ensure_data_setup();
    $stmt = db()->prepare(
        'INSERT INTO login_tentativas (ip, username, sucesso)
        VALUES (:ip, :username, :sucesso)'
    );
    $stmt->execute([
        'ip' => client_ip(),
        'username' => strtolower(trim($username)),
        'sucesso' => $success ? 1 : 0,
    ]);

    if (random_int(1, 50) === 1) {
        db()->exec('DELETE FROM login_tentativas WHERE attempted_at < DATE_SUB(NOW(), INTERVAL 30 DAY)');
    }
}

function role_permissions(): array
{
    return [
        'Administrador' => ['*'],
        'Gestor' => [
            'dashboard.view',
            'medicamentos.view',
            'movimentacoes.view',
            'relatorios.view',
            'alertas.view',
            'central.view',
            'configuracoes.view',
        ],
        'Farmaceutico' => [
            'dashboard.view',
            'medicamentos.view',
            'medicamentos.manage',
            'pacientes.view',
            'pacientes.manage',
            'movimentacoes.view',
            'movimentacoes.entrada',
            'movimentacoes.saida',
            'movimentacoes.perda',
            'relatorios.view',
            'alertas.view',
            'integracoes.view',
            'mapas.view',
        ],
        'Atendente' => [
            'dashboard.view',
            'medicamentos.view',
            'movimentacoes.view',
            'movimentacoes.saida',
        ],
        'Visualizador' => [
            'dashboard.view',
            'medicamentos.view',
        ],
    ];
}

function user_can(string $permission, ?array $user = null): bool
{
    $user ??= current_user();
    $role = normalize_user_role((string)($user['role'] ?? ''));
    $permissions = role_permissions()[$role] ?? [];

    return in_array('*', $permissions, true) || in_array($permission, $permissions, true);
}

function require_permission(string $permission, string $message = 'Seu perfil nao tem permissao para acessar esta area.'): void
{
    if (user_can($permission)) {
        return;
    }

    flash_set('error', $message);
    redirect('dashboard.php');
}

function user_can_manage_medicamentos(?array $user = null): bool
{
    return user_can('medicamentos.manage', $user);
}

function user_can_manage_users(?array $user = null): bool
{
    return user_can('usuarios.manage', $user);
}

function user_can_manage_pacientes(?array $user = null): bool
{
    return user_can('pacientes.manage', $user);
}

function user_can_register_movement_type(string $type, ?array $user = null): bool
{
    $type = strtoupper(trim($type));
    $permission = match ($type) {
        'ENTRADA' => 'movimentacoes.entrada',
        'SAIDA' => 'movimentacoes.saida',
        'PERDA' => 'movimentacoes.perda',
        'AJUSTE' => 'medicamentos.manage',
        default => '',
    };

    return $permission !== '' && user_can($permission, $user);
}

function allowed_movement_types(?array $user = null): array
{
    return array_values(array_filter(
        ['ENTRADA', 'SAIDA', 'PERDA'],
        static fn(string $type): bool => user_can_register_movement_type($type, $user)
    ));
}

function require_medicamento_manager(): void
{
    if (user_can_manage_medicamentos()) {
        return;
    }

    flash_set('error', 'Seu perfil nao tem permissao para alterar medicamentos.');
    redirect('medicamentos.php');
}

function require_user_manager(): void
{
    if (user_can_manage_users()) {
        return;
    }

    flash_set('error', 'Seu perfil nao tem permissao para administrar usuarios.');
    redirect('dashboard.php');
}

function require_paciente_manager(): void
{
    if (user_can_manage_pacientes()) {
        return;
    }

    flash_set('error', 'Seu perfil nao tem permissao para alterar pacientes.');
    redirect('pacientes.php');
}

function redirect(string $path): void
{
    header('Location: ' . $path);
    exit;
}

function require_login(): void
{
    if (validated_current_user() === null) {
        redirect('login.php');
    }
}

function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function next_medicamento_id(array $medicamentos): int
{
    $ids = array_column($medicamentos, 'id');

    return empty($ids) ? 1 : max($ids) + 1;
}

function asset_path(string $file): string
{
    $file = ltrim($file, '/');
    $path = ASSETS_URL . '/' . $file;
    $fullPath = __DIR__ . '/../assets/' . $file;

    if (is_file($fullPath)) {
        return $path . '?v=' . filemtime($fullPath);
    }

    return $path;
}

function medicamento_status_options(): array
{
    return ['ATIVO', 'EM FALTA', 'INATIVO'];
}

function medicamento_categories(array $medicamentos): array
{
    $categories = array_unique(array_filter(array_map(
        static fn(array $medicamento): string => trim((string)$medicamento['categoria']),
        $medicamentos
    )));

    natcasesort($categories);

    return array_values($categories);
}

function sanitize_medicamento_input(array $input, int $id, ?array $existing = null): array
{
    $base = $existing ? normalize_medicamento($existing) : medicamento_defaults();

    return [
        'id' => $id,
        'nome' => trim((string)($input['nome'] ?? '')),
        'categoria' => trim((string)($input['categoria'] ?? $base['categoria'])) ?: 'Medicamento Geral',
        'principio_ativo' => trim((string)($input['principio_ativo'] ?? '')),
        'dosagem' => trim((string)($input['dosagem'] ?? '')),
        'apresentacao' => trim((string)($input['apresentacao'] ?? $base['apresentacao'])) ?: 'Comprimido',
        'fabricante' => trim((string)($input['fabricante'] ?? '')),
        'fornecedor' => trim((string)($input['fornecedor'] ?? '')),
        'lote' => trim((string)($input['lote'] ?? '')),
        'registro_anvisa' => trim((string)($input['registro_anvisa'] ?? '')),
        'validade' => trim((string)($input['validade'] ?? '')),
        'estoque' => max(0, (int)($input['estoque'] ?? 0)),
        'estoque_minimo' => max(0, (int)($input['estoque_minimo'] ?? 0)),
        'preco' => max(0, (float)str_replace(',', '.', (string)($input['preco'] ?? 0))),
        'status' => normalize_medicamento_status((string)($input['status'] ?? $base['status'])),
        'controlado' => !empty($input['controlado']),
        'uso_regular' => !empty($input['uso_regular']),
        'localizacao' => trim((string)($input['localizacao'] ?? '')),
        'descricao' => trim((string)($input['descricao'] ?? '')),
        'created_at' => $base['created_at'] ?? now_iso(),
        'updated_at' => now_iso(),
    ];
}

function find_medicamento_by_id(array $medicamentos, int $id): ?array
{
    foreach ($medicamentos as $medicamento) {
        if ((int)$medicamento['id'] === $id) {
            return normalize_medicamento($medicamento);
        }
    }

    return null;
}

function find_medicamento_index_by_id(array $medicamentos, int $id): ?int
{
    foreach ($medicamentos as $index => $medicamento) {
        if ((int)$medicamento['id'] === $id) {
            return $index;
        }
    }

    return null;
}

function format_date_br(?string $date): string
{
    if (!$date) {
        return '--';
    }

    $timestamp = strtotime($date);

    return $timestamp ? date('d/m/Y', $timestamp) : (string)$date;
}

function format_datetime_br(?string $date): string
{
    if (!$date) {
        return '--';
    }

    $timestamp = strtotime($date);

    return $timestamp ? date('d/m/Y H:i', $timestamp) : (string)$date;
}

function format_currency_br(float $value): string
{
    return 'R$ ' . number_format($value, 2, ',', '.');
}

function days_until(?string $date): ?int
{
    if (!$date) {
        return null;
    }

    try {
        $today = new DateTimeImmutable('today');
        $target = new DateTimeImmutable($date);
    } catch (Exception $exception) {
        return null;
    }

    return (int)$today->diff($target->setTime(0, 0))->format('%r%a');
}

function is_expired(?string $date): bool
{
    $days = days_until($date);

    return $days !== null && $days < 0;
}

function is_expiring_soon(?string $date, ?int $days = null): bool
{
    $days ??= max(1, min(730, (int)system_setting('validade_alerta_dias', '90')));
    $remaining = days_until($date);

    return $remaining !== null && $remaining >= 0 && $remaining <= $days;
}

function is_low_stock(array $medicamento): bool
{
    return (int)$medicamento['estoque'] <= (int)$medicamento['estoque_minimo']
        && $medicamento['status'] !== 'INATIVO';
}

function medicamento_priority(array $medicamento): int
{
    if (is_expired($medicamento['validade'])) {
        return 1;
    }

    if (is_low_stock($medicamento)) {
        return 2;
    }

    if (is_expiring_soon($medicamento['validade'])) {
        return 3;
    }

    if ($medicamento['status'] === 'EM FALTA') {
        return 4;
    }

    return 5;
}

function sort_medicamentos(array &$medicamentos): void
{
    usort($medicamentos, static function (array $left, array $right): int {
        $leftPriority = medicamento_priority($left);
        $rightPriority = medicamento_priority($right);

        if ($leftPriority !== $rightPriority) {
            return $leftPriority <=> $rightPriority;
        }

        $leftDate = strtotime($left['validade'] ?: '2999-12-31') ?: strtotime('2999-12-31');
        $rightDate = strtotime($right['validade'] ?: '2999-12-31') ?: strtotime('2999-12-31');

        if ($leftDate !== $rightDate) {
            return $leftDate <=> $rightDate;
        }

        return strcasecmp($left['nome'], $right['nome']);
    });
}

function central_schema_tables(): array
{
    return [
        'usuarios' => 'Usuarios e perfis de acesso',
        'categorias' => 'Categorias farmaceuticas',
        'fornecedores' => 'Fornecedores cadastrados',
        'medicamentos' => 'Cadastro central de medicamentos',
        'movimentacoes_estoque' => 'Entradas, saidas e ajustes',
        'alertas' => 'Alertas operacionais',
        'pacientes' => 'Cadastro assistencial de pacientes',
        'paciente_medicamentos' => 'Medicamentos vinculados aos pacientes',
        'unidades_farmacia' => 'Dados da unidade central',
        'configuracoes_sistema' => 'Parametros do sistema',
        'integracoes_externas' => 'Integracoes e canais externos',
        'dcb_referencias' => 'Catalogo oficial de Denominacoes Comuns Brasileiras',
        'api_auditoria' => 'Auditoria dos acessos da API',
        'login_tentativas' => 'Historico de tentativas de autenticacao',
        'notificacoes_sistema' => 'Notificacoes operacionais e de seguranca',
        'termos_aceites' => 'Aceites dos termos e da politica de privacidade',
    ];
}

function database_table_counts(?array $tables = null): array
{
    ensure_data_setup();
    $tables ??= array_keys(central_schema_tables());
    $counts = [];

    foreach ($tables as $table) {
        try {
            $stmt = db()->query("SELECT COUNT(*) AS total FROM `$table`");
            $counts[$table] = (int)$stmt->fetch()['total'];
        } catch (Throwable $exception) {
            $counts[$table] = null;
        }
    }

    return $counts;
}

function load_unidade_principal(): ?array
{
    ensure_data_setup();
    $stmt = db()->query(
        'SELECT id, nome, cnes, responsavel, telefone, email, cep, logradouro, bairro, numero,
            complemento, endereco, cidade, uf, latitude, longitude, ativa, created_at, updated_at
        FROM unidades_farmacia
        ORDER BY ativa DESC, id ASC
        LIMIT 1'
    );
    $row = $stmt->fetch();

    return is_array($row) ? $row : null;
}

function load_map_locations(): array
{
    ensure_data_setup();
    $locations = [];
    $unit = load_unidade_principal();

    if (
        $unit
        && $unit['latitude'] !== null
        && $unit['longitude'] !== null
    ) {
        $locations[] = [
            'id' => (int)$unit['id'],
            'type' => 'unidade',
            'name' => $unit['nome'],
            'subtitle' => trim(($unit['cidade'] ?? '') . ' ' . ($unit['uf'] ?? '')),
            'latitude' => (float)$unit['latitude'],
            'longitude' => (float)$unit['longitude'],
            'href' => 'configuracoes.php',
        ];
    }

    $stmt = db()->query(
        'SELECT id, nome, cidade, uf, latitude, longitude
        FROM pacientes
        WHERE ativo = 1 AND latitude IS NOT NULL AND longitude IS NOT NULL
        ORDER BY nome'
    );

    foreach ($stmt->fetchAll() as $patient) {
        $locations[] = [
            'id' => (int)$patient['id'],
            'type' => 'paciente',
            'name' => $patient['nome'],
            'subtitle' => trim(($patient['cidade'] ?? '') . ' ' . ($patient['uf'] ?? '')),
            'latitude' => (float)$patient['latitude'],
            'longitude' => (float)$patient['longitude'],
            'href' => 'paciente.php?id=' . (int)$patient['id'],
        ];
    }

    return $locations;
}

function load_system_settings(): array
{
    ensure_data_setup();
    $stmt = db()->query(
        'SELECT chave, valor, descricao, updated_at
        FROM configuracoes_sistema
        ORDER BY chave ASC'
    );
    $rows = $stmt->fetchAll();

    return is_array($rows) ? $rows : [];
}

function system_setting(string $key, string $default = ''): string
{
    static $cache = [];

    if (array_key_exists($key, $cache)) {
        return $cache[$key];
    }

    ensure_data_setup();
    $stmt = db()->prepare('SELECT valor FROM configuracoes_sistema WHERE chave = ? LIMIT 1');
    $stmt->execute([$key]);
    $value = $stmt->fetchColumn();

    $cache[$key] = $value === false ? $default : (string)$value;

    return $cache[$key];
}

function save_system_settings(array $input): void
{
    ensure_data_setup();
    $definitions = [
        'estoque_minimo_padrao' => ['10', 'Estoque minimo sugerido em novos cadastros.'],
        'validade_alerta_dias' => ['90', 'Janela padrao para alertas de validade proxima.'],
        'email_alerta' => ['', 'Email responsavel por receber alertas operacionais.'],
        'sessao_timeout_minutos' => ['30', 'Tempo de inatividade antes do encerramento automatico da sessao.'],
        'mapa_zoom' => ['12', 'Nivel inicial de aproximacao dos mapas.'],
    ];

    $values = [
        'estoque_minimo_padrao' => (string)max(0, min(100000, (int)($input['estoque_minimo_padrao'] ?? 10))),
        'validade_alerta_dias' => (string)max(1, min(730, (int)($input['validade_alerta_dias'] ?? 90))),
        'email_alerta' => trim((string)($input['email_alerta'] ?? '')),
        'sessao_timeout_minutos' => (string)max(5, min(480, (int)($input['sessao_timeout_minutos'] ?? 30))),
        'mapa_zoom' => (string)max(3, min(18, (int)($input['mapa_zoom'] ?? 12))),
    ];

    if ($values['email_alerta'] !== '' && !filter_var($values['email_alerta'], FILTER_VALIDATE_EMAIL)) {
        throw new InvalidArgumentException('Informe um email de alerta valido.');
    }

    foreach ($definitions as $key => [$fallback, $description]) {
        upsert_system_setting(db(), $key, $values[$key] ?? $fallback, $description);
    }
}

function save_unidade_principal(array $input): int
{
    ensure_data_setup();
    $current = load_unidade_principal();
    $logradouro = trim((string)($input['logradouro'] ?? $current['logradouro'] ?? $current['endereco'] ?? ''));
    $numero = trim((string)($input['numero'] ?? $current['numero'] ?? ''));
    $complemento = trim((string)($input['complemento'] ?? $current['complemento'] ?? ''));
    $data = [
        'nome' => trim((string)($input['nome'] ?? $current['nome'] ?? '')),
        'cnes' => trim((string)($input['cnes'] ?? $current['cnes'] ?? '')),
        'responsavel' => trim((string)($input['responsavel'] ?? $current['responsavel'] ?? '')),
        'telefone' => trim((string)($input['telefone'] ?? $current['telefone'] ?? '')),
        'email' => trim((string)($input['email'] ?? $current['email'] ?? '')),
        'cep' => format_cep((string)($input['cep'] ?? $current['cep'] ?? '')),
        'logradouro' => $logradouro,
        'bairro' => trim((string)($input['bairro'] ?? $current['bairro'] ?? '')),
        'numero' => $numero,
        'complemento' => $complemento,
        'endereco' => compose_address($logradouro, $numero, $complemento),
        'cidade' => trim((string)($input['cidade'] ?? $current['cidade'] ?? '')),
        'uf' => strtoupper(substr(trim((string)($input['uf'] ?? $current['uf'] ?? '')), 0, 2)),
        'latitude' => normalize_coordinate($input['latitude'] ?? $current['latitude'] ?? null, -90, 90),
        'longitude' => normalize_coordinate($input['longitude'] ?? $current['longitude'] ?? null, -180, 180),
    ];

    if ($data['nome'] === '') {
        throw new InvalidArgumentException('Informe o nome da unidade.');
    }

    if ($data['email'] !== '' && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        throw new InvalidArgumentException('Informe um email valido para a unidade.');
    }

    if ($current) {
        $stmt = db()->prepare(
            'UPDATE unidades_farmacia SET nome = :nome, cnes = :cnes, responsavel = :responsavel,
                telefone = :telefone, email = :email, cep = :cep, logradouro = :logradouro,
                bairro = :bairro, numero = :numero, complemento = :complemento, endereco = :endereco,
                cidade = :cidade, uf = :uf, latitude = :latitude, longitude = :longitude
            WHERE id = :id'
        );
        $stmt->execute(array_merge($data, ['id' => (int)$current['id']]));

        return (int)$current['id'];
    }

    $stmt = db()->prepare(
        'INSERT INTO unidades_farmacia (
            nome, cnes, responsavel, telefone, email, cep, logradouro, bairro, numero,
            complemento, endereco, cidade, uf, latitude, longitude
        ) VALUES (
            :nome, :cnes, :responsavel, :telefone, :email, :cep, :logradouro, :bairro, :numero,
            :complemento, :endereco, :cidade, :uf, :latitude, :longitude
        )'
    );
    $stmt->execute($data);

    return (int)db()->lastInsertId();
}

function create_system_notification(
    string $key,
    string $type,
    string $level,
    string $title,
    string $message,
    ?string $referenceType = null,
    ?int $referenceId = null
): void {
    ensure_data_setup();
    $validTypes = ['ESTOQUE', 'VALIDADE', 'VENCIDO', 'BACKUP', 'BANCO', 'SEGURANCA', 'SISTEMA'];
    $validLevels = ['INFO', 'SUCESSO', 'AVISO', 'CRITICO'];
    $type = in_array($type, $validTypes, true) ? $type : 'SISTEMA';
    $level = in_array($level, $validLevels, true) ? $level : 'INFO';
    $stmt = db()->prepare(
        'INSERT INTO notificacoes_sistema (
            chave, tipo, nivel, titulo, mensagem, referencia_tipo, referencia_id, resolvida
        ) VALUES (
            :chave, :tipo, :nivel, :titulo, :mensagem, :referencia_tipo, :referencia_id, 0
        )
        ON DUPLICATE KEY UPDATE
            tipo = VALUES(tipo),
            nivel = VALUES(nivel),
            titulo = VALUES(titulo),
            mensagem = VALUES(mensagem),
            referencia_tipo = VALUES(referencia_tipo),
            referencia_id = VALUES(referencia_id),
            resolvida = 0,
            updated_at = CURRENT_TIMESTAMP'
    );
    $stmt->execute([
        'chave' => substr($key, 0, 160),
        'tipo' => $type,
        'nivel' => $level,
        'titulo' => substr($title, 0, 160),
        'mensagem' => substr($message, 0, 255),
        'referencia_tipo' => $referenceType ? substr($referenceType, 0, 40) : null,
        'referencia_id' => $referenceId,
    ]);
}

function load_system_notifications(bool $includeResolved = false, int $limit = 100): array
{
    ensure_data_setup();
    $limit = max(1, min(300, $limit));
    $where = $includeResolved ? '' : 'WHERE resolvida = 0';
    $stmt = db()->query(
        "SELECT id, chave, tipo, nivel, titulo, mensagem, referencia_tipo, referencia_id,
            resolvida, created_at, updated_at
        FROM notificacoes_sistema
        $where
        ORDER BY resolvida ASC, FIELD(nivel, 'CRITICO', 'AVISO', 'INFO', 'SUCESSO'), updated_at DESC
        LIMIT $limit"
    );
    $rows = $stmt->fetchAll();

    return is_array($rows) ? $rows : [];
}

function resolve_system_notification(int $id): bool
{
    if ($id <= 0) {
        return false;
    }

    ensure_data_setup();
    $stmt = db()->prepare('UPDATE notificacoes_sistema SET resolvida = 1 WHERE id = ?');
    $stmt->execute([$id]);

    return $stmt->rowCount() > 0;
}

function sync_system_notifications(?array $medicamentos = null): void
{
    ensure_data_setup();
    sync_database_error_notification();
}

function sync_database_error_notification(): void
{
    $path = __DIR__ . '/../database/system-errors.log';

    if (!is_file($path)) {
        return;
    }

    $lines = @file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    $lastLine = is_array($lines) ? end($lines) : false;
    $event = is_string($lastLine) ? json_decode($lastLine, true) : null;
    $timestamp = is_array($event) ? strtotime((string)($event['time'] ?? '')) : false;

    if (!$timestamp || $timestamp < strtotime('-7 days')) {
        return;
    }

    create_system_notification(
        'banco-' . hash('sha256', $lastLine),
        'BANCO',
        'CRITICO',
        'Erro de banco registrado',
        'Uma falha de conexao ou consulta foi registrada em ' . date('d/m/Y H:i', $timestamp) . '. Consulte o log tecnico.'
    );
}

function record_backup_completed(string $format): void
{
    ensure_data_setup();
    $timestamp = date('Y-m-d H:i:s');
    upsert_system_setting(db(), 'backup_ultimo_em', $timestamp, 'Data e hora do ultimo backup concluido.');
    create_system_notification(
        'backup-' . date('Y-m-d-H-i'),
        'BACKUP',
        'SUCESSO',
        'Backup realizado',
        'O backup ' . strtoupper($format) . ' foi gerado em ' . format_datetime_br($timestamp) . '.'
    );
}

function load_integracoes(): array
{
    ensure_data_setup();
    $stmt = db()->query(
        'SELECT id, nome, tipo, base_url, status, ultimo_teste_at, observacao, created_at, updated_at
        FROM integracoes_externas
        ORDER BY FIELD(status, "ATIVA", "PLANEJADA", "INATIVA"), nome ASC'
    );
    $rows = $stmt->fetchAll();

    return is_array($rows) ? $rows : [];
}

function external_json_get(string $url, int $timeout = 8): array
{
    $timeout = max(2, min(20, $timeout));
    $body = false;
    $status = 0;

    if (function_exists('curl_init')) {
        $curl = curl_init($url);
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_CONNECTTIMEOUT => $timeout,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_USERAGENT => APP_NAME . '/' . (defined('APP_VERSION') ? APP_VERSION : '1.0'),
            CURLOPT_HTTPHEADER => ['Accept: application/json'],
        ]);
        $body = curl_exec($curl);
        $status = (int)curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        curl_close($curl);
    } elseif (filter_var(ini_get('allow_url_fopen'), FILTER_VALIDATE_BOOLEAN)) {
        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'timeout' => $timeout,
                'ignore_errors' => true,
                'header' => "Accept: application/json\r\nUser-Agent: " . APP_NAME . "\r\n",
            ],
        ]);
        $body = @file_get_contents($url, false, $context);

        foreach ($http_response_header ?? [] as $header) {
            if (preg_match('#HTTP/\S+\s+(\d{3})#', $header, $matches)) {
                $status = (int)$matches[1];
            }
        }
    }

    if (!is_string($body) || $body === '') {
        throw new RuntimeException('O servico externo nao respondeu no momento.');
    }

    $decoded = json_decode($body, true);

    if (!is_array($decoded)) {
        throw new RuntimeException('O servico externo retornou uma resposta invalida.');
    }

    if ($status >= 400) {
        $message = (string)($decoded['error']['message'] ?? $decoded['error'] ?? 'Consulta externa sem resultados.');
        throw new RuntimeException($message);
    }

    return $decoded;
}

function search_openfda(string $query, int $limit = 5): array
{
    $query = trim($query);
    $limit = max(1, min(10, $limit));

    if ($query === '') {
        return [];
    }

    $search = 'openfda.generic_name:"' . str_replace('"', '', $query) . '"';
    $url = 'https://api.fda.gov/drug/label.json?search=' . rawurlencode($search) . '&limit=' . $limit;

    try {
        $payload = external_json_get($url);
    } catch (RuntimeException $exception) {
        $search = 'openfda.brand_name:"' . str_replace('"', '', $query) . '"';
        $url = 'https://api.fda.gov/drug/label.json?search=' . rawurlencode($search) . '&limit=' . $limit;
        $payload = external_json_get($url);
    }

    return array_map(static function (array $item): array {
        $openfda = $item['openfda'] ?? [];

        return [
            'id' => $item['id'] ?? null,
            'nome_generico' => $openfda['generic_name'][0] ?? null,
            'marca' => $openfda['brand_name'][0] ?? null,
            'fabricante' => $openfda['manufacturer_name'][0] ?? null,
            'forma' => $openfda['dosage_form'][0] ?? null,
            'via' => $openfda['route'][0] ?? null,
            'indicacoes' => $item['indications_and_usage'][0] ?? null,
            'advertencias' => $item['warnings'][0] ?? null,
        ];
    }, $payload['results'] ?? []);
}

function search_rxnorm(string $query, int $limit = 5): array
{
    $query = trim($query);
    $limit = max(1, min(10, $limit));

    if ($query === '') {
        return [];
    }

    $url = 'https://rxnav.nlm.nih.gov/REST/approximateTerm.json?term=' . rawurlencode($query)
        . '&maxEntries=' . $limit;
    $payload = external_json_get($url);
    $candidates = $payload['approximateGroup']['candidate'] ?? [];

    return array_map(static fn(array $candidate): array => [
        'rxcui' => $candidate['rxcui'] ?? null,
        'nome' => $candidate['name'] ?? null,
        'score' => isset($candidate['score']) ? (float)$candidate['score'] : null,
        'origem' => $candidate['source'] ?? 'RXNORM',
    ], is_array($candidates) ? $candidates : []);
}

function search_dcb_references(string $query, int $limit = 10): array
{
    ensure_data_setup();
    $query = trim($query);

    if ($query === '') {
        return [];
    }

    $limit = max(1, min(50, $limit));
    $stmt = db()->prepare(
        "SELECT codigo_dcb, denominacao, cas, classificacao, historico, fonte_versao, updated_at
        FROM dcb_referencias
        WHERE denominacao LIKE :query
            OR codigo_dcb = :exact
            OR cas LIKE :query
        ORDER BY
            CASE WHEN denominacao = :name THEN 0 WHEN denominacao LIKE :prefix THEN 1 ELSE 2 END,
            denominacao
        LIMIT $limit"
    );
    $stmt->execute([
        'query' => '%' . $query . '%',
        'exact' => $query,
        'name' => $query,
        'prefix' => $query . '%',
    ]);
    $rows = $stmt->fetchAll();

    return is_array($rows) ? $rows : [];
}

function dcb_reference_summary(): array
{
    ensure_data_setup();
    $row = db()->query(
        'SELECT COUNT(*) AS total, MAX(fonte_versao) AS fonte_versao, MAX(updated_at) AS updated_at
        FROM dcb_referencias'
    )->fetch();

    return [
        'total' => (int)($row['total'] ?? 0),
        'fonte_versao' => $row['fonte_versao'] ?? null,
        'updated_at' => $row['updated_at'] ?? null,
    ];
}

function load_categorias(): array
{
    ensure_data_setup();
    $stmt = db()->query(
        'SELECT id, nome, descricao, controlado, created_at
        FROM categorias
        ORDER BY nome ASC'
    );
    $rows = $stmt->fetchAll();

    return is_array($rows) ? $rows : [];
}

function load_fornecedores(): array
{
    ensure_data_setup();
    $stmt = db()->query(
        'SELECT id, nome, cnpj, contato, telefone, email, cidade, uf, ativo, created_at
        FROM fornecedores
        ORDER BY ativo DESC, nome ASC'
    );
    $rows = $stmt->fetchAll();

    return is_array($rows) ? $rows : [];
}

function load_api_auditoria(int $limit = 50): array
{
    ensure_data_setup();
    $limit = max(1, min(200, $limit));
    $stmt = db()->query(
        "SELECT
            aa.id,
            aa.request_id,
            aa.usuario_id,
            u.nome AS usuario,
            aa.metodo,
            aa.endpoint,
            aa.status_code,
            aa.ip,
            aa.user_agent,
            aa.created_at
        FROM api_auditoria aa
        LEFT JOIN usuarios u ON u.id = aa.usuario_id
        ORDER BY aa.created_at DESC, aa.id DESC
        LIMIT $limit"
    );
    $rows = $stmt->fetchAll();

    return is_array($rows) ? $rows : [];
}

function dashboard_platform_stats(): array
{
    ensure_data_setup();
    $pdo = db();

    $pacientes = $pdo->query(
        'SELECT
            COUNT(*) AS total,
            COALESCE(SUM(ativo = 1), 0) AS ativos
        FROM pacientes'
    )->fetch() ?: [];
    $acompanhamentos = $pdo->query(
        'SELECT
            COUNT(*) AS total,
            COALESCE(SUM(status = "ATIVO"), 0) AS ativos,
            COALESCE(SUM(status = "SUSPENSO"), 0) AS suspensos
        FROM paciente_medicamentos'
    )->fetch() ?: [];
    $integracoes = $pdo->query(
        'SELECT
            COUNT(*) AS total,
            COALESCE(SUM(status = "ATIVA"), 0) AS ativas,
            COALESCE(SUM(status = "PLANEJADA"), 0) AS planejadas
        FROM integracoes_externas'
    )->fetch() ?: [];
    $api = $pdo->query(
        'SELECT
            COUNT(*) AS requisicoes_24h,
            COALESCE(SUM(status_code >= 400), 0) AS erros_24h,
            MAX(created_at) AS ultima_requisicao
        FROM api_auditoria
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 1 DAY)'
    )->fetch() ?: [];

    return [
        'pacientes_total' => (int)($pacientes['total'] ?? 0),
        'pacientes_ativos' => (int)($pacientes['ativos'] ?? 0),
        'acompanhamentos_total' => (int)($acompanhamentos['total'] ?? 0),
        'acompanhamentos_ativos' => (int)($acompanhamentos['ativos'] ?? 0),
        'acompanhamentos_suspensos' => (int)($acompanhamentos['suspensos'] ?? 0),
        'integracoes_total' => (int)($integracoes['total'] ?? 0),
        'integracoes_ativas' => (int)($integracoes['ativas'] ?? 0),
        'integracoes_planejadas' => (int)($integracoes['planejadas'] ?? 0),
        'api_requisicoes_24h' => (int)($api['requisicoes_24h'] ?? 0),
        'api_erros_24h' => (int)($api['erros_24h'] ?? 0),
        'api_ultima_requisicao' => $api['ultima_requisicao'] ?? null,
        'tabelas_monitoradas' => count(central_schema_tables()),
        'schema_version' => defined('APP_VERSION') ? APP_VERSION : '2.3.0',
    ];
}

function dashboard_operational_intelligence(
    array $medicamentos,
    array $platformStats,
    int $reposicaoTotalSugerida = 0
): array {
    $vencidos = 0;
    $vencendo30 = 0;
    $baixoEstoque = 0;
    $semEstoque = 0;

    foreach ($medicamentos as $medicamento) {
        $estoque = (int)($medicamento['estoque'] ?? 0);

        if (is_expired($medicamento['validade'] ?? null)) {
            $vencidos++;
        } else {
            $dias = days_until($medicamento['validade'] ?? null);
            if ($dias !== null && $dias <= 30) {
                $vencendo30++;
            }
        }

        if (is_low_stock($medicamento)) {
            $baixoEstoque++;
        }

        if ($estoque <= 0) {
            $semEstoque++;
        }
    }

    $apiRequisicoes = max(0, (int)($platformStats['api_requisicoes_24h'] ?? 0));
    $apiErros = max(0, (int)($platformStats['api_erros_24h'] ?? 0));
    $apiErrorRate = $apiRequisicoes > 0 ? ($apiErros / $apiRequisicoes) * 100 : 0.0;
    $integracoesAtivas = max(0, (int)($platformStats['integracoes_ativas'] ?? 0));
    $integracoesTotal = max(0, (int)($platformStats['integracoes_total'] ?? 0));

    $score = 100;
    $score -= min(36, $vencidos * 18);
    $score -= min(24, $baixoEstoque * 6);
    $score -= min(15, $vencendo30 * 5);
    $score -= min(15, (int)round($apiErrorRate));

    if ($integracoesTotal > 0 && $integracoesAtivas === 0) {
        $score -= 5;
    }

    $score = max(0, min(100, $score));

    if ($score >= 85) {
        $status = 'Operacao estavel';
        $statusClass = 'success';
        $summary = 'Os indicadores principais estao dentro da faixa esperada.';
    } elseif ($score >= 65) {
        $status = 'Atencao preventiva';
        $statusClass = 'warning';
        $summary = 'Existem pontos que merecem acompanhamento antes do proximo ciclo.';
    } else {
        $status = 'Acao prioritaria';
        $statusClass = 'danger';
        $summary = 'Ha ocorrencias que precisam de tratamento operacional.';
    }

    $priorities = [];

    if ($vencidos > 0) {
        $priorities[] = [
            'level' => 'danger',
            'icon' => 'fa-calendar-xmark',
            'title' => $vencidos === 1 ? '1 medicamento vencido' : $vencidos . ' medicamentos vencidos',
            'description' => 'Separe os lotes vencidos e registre a destinacao antes de novas dispensacoes.',
            'href' => 'medicamentos.php?risco=vencido',
            'action' => 'Revisar validade',
        ];
    }

    if ($semEstoque > 0 || $baixoEstoque > 0) {
        $title = $semEstoque > 0
            ? ($semEstoque === 1 ? '1 item sem saldo disponivel' : $semEstoque . ' itens sem saldo disponivel')
            : ($baixoEstoque === 1 ? '1 item abaixo do minimo' : $baixoEstoque . ' itens abaixo do minimo');
        $priorities[] = [
            'level' => $semEstoque > 0 ? 'danger' : 'warning',
            'icon' => 'fa-box-open',
            'title' => $title,
            'description' => 'A compra sugerida para recompor os niveis configurados e de '
                . max(0, $reposicaoTotalSugerida) . ' unidades.',
            'href' => 'medicamentos.php?risco=baixo_estoque',
            'action' => 'Planejar reposicao',
        ];
    }

    if ($vencendo30 > 0) {
        $priorities[] = [
            'level' => 'warning',
            'icon' => 'fa-hourglass-half',
            'title' => $vencendo30 === 1
                ? '1 medicamento vence em ate 30 dias'
                : $vencendo30 . ' medicamentos vencem em ate 30 dias',
            'description' => 'Priorize o consumo por validade e confira a necessidade de remanejamento.',
            'href' => 'medicamentos.php?risco=vencendo',
            'action' => 'Abrir monitoramento',
        ];
    }

    if ($apiErrorRate >= 5.0) {
        $priorities[] = [
            'level' => $apiErrorRate >= 15.0 ? 'danger' : 'warning',
            'icon' => 'fa-code',
            'title' => number_format($apiErrorRate, 1, ',', '.') . '% de erros na API',
            'description' => 'Consulte a auditoria das ultimas 24 horas para identificar endpoints instaveis.',
            'href' => 'central.php',
            'action' => 'Ver auditoria',
        ];
    }

    if ($integracoesTotal > 0 && $integracoesAtivas === 0) {
        $priorities[] = [
            'level' => 'info',
            'icon' => 'fa-plug-circle-exclamation',
            'title' => 'Integracoes aguardando ativacao',
            'description' => 'Os conectores estao cadastrados, mas nenhum canal externo esta ativo.',
            'href' => 'integracoes.php',
            'action' => 'Revisar integracoes',
        ];
    }

    if (empty($priorities)) {
        $priorities[] = [
            'level' => 'success',
            'icon' => 'fa-circle-check',
            'title' => 'Nenhuma prioridade critica aberta',
            'description' => 'Estoque, validade, API e integracoes nao apresentam desvios relevantes agora.',
            'href' => 'alertas.php',
            'action' => 'Ver monitoramento',
        ];
    }

    return [
        'score' => $score,
        'status' => $status,
        'status_class' => $statusClass,
        'summary' => $summary,
        'priorities' => array_slice($priorities, 0, 4),
        'open_priorities' => count(array_filter(
            $priorities,
            static fn(array $priority): bool => $priority['level'] !== 'success'
        )),
        'expired' => $vencidos,
        'expiring_30_days' => $vencendo30,
        'low_stock' => $baixoEstoque,
        'out_of_stock' => $semEstoque,
        'api_error_rate' => round($apiErrorRate, 1),
    ];
}

function platform_stats_for_user(array $stats, ?array $user = null): array
{
    $user ??= current_user();

    if (!user_can('pacientes.view', $user)) {
        $stats['pacientes_total'] = null;
        $stats['pacientes_ativos'] = null;
        $stats['acompanhamentos_total'] = null;
        $stats['acompanhamentos_ativos'] = null;
        $stats['acompanhamentos_suspensos'] = null;
    }

    if (!user_can('integracoes.view', $user)) {
        $stats['integracoes_total'] = 0;
        $stats['integracoes_ativas'] = 0;
        $stats['integracoes_planejadas'] = 0;
    }

    if (!user_can('central.view', $user)) {
        $stats['api_requisicoes_24h'] = 0;
        $stats['api_erros_24h'] = 0;
        $stats['api_ultima_requisicao'] = null;
        $stats['tabelas_monitoradas'] = null;
    }

    return $stats;
}

function dashboard_operational_intelligence_for_user(
    array $medicamentos,
    array $platformStats,
    int $reposicaoTotalSugerida = 0,
    ?array $user = null
): array {
    $user ??= current_user();
    $visibleStats = platform_stats_for_user($platformStats, $user);
    $intelligence = dashboard_operational_intelligence(
        $medicamentos,
        $visibleStats,
        $reposicaoTotalSugerida
    );
    $permissionByPage = [
        'alertas.php' => 'alertas.view',
        'central.php' => 'central.view',
        'integracoes.php' => 'integracoes.view',
        'movimentacoes.php' => 'movimentacoes.view',
        'pacientes.php' => 'pacientes.view',
    ];
    $intelligence['priorities'] = array_values(array_filter(
        $intelligence['priorities'],
        static function (array $priority) use ($permissionByPage, $user): bool {
            $path = (string)parse_url((string)($priority['href'] ?? ''), PHP_URL_PATH);
            $page = basename($path);
            $permission = $permissionByPage[$page] ?? null;

            return $permission === null || user_can($permission, $user);
        }
    ));

    if ($intelligence['priorities'] === []) {
        $intelligence['priorities'][] = [
            'level' => 'success',
            'icon' => 'fa-boxes-stacked',
            'title' => 'Estoque acompanhado',
            'description' => 'Consulte saldos, validade e disponibilidade dos medicamentos liberados para o seu perfil.',
            'href' => 'medicamentos.php',
            'action' => 'Ver estoque',
        ];
    }

    $intelligence['open_priorities'] = count(array_filter(
        $intelligence['priorities'],
        static fn(array $priority): bool => $priority['level'] !== 'success'
    ));

    return $intelligence;
}

function database_export_snapshot(): array
{
    ensure_data_setup();
    $snapshot = [];

    foreach (array_keys(central_schema_tables()) as $table) {
        if ($table === 'api_auditoria') {
            $snapshot[$table] = load_api_auditoria(100);
            continue;
        }

        try {
            $stmt = db()->query("SELECT * FROM `$table`");
            $rows = $stmt->fetchAll();
            $snapshot[$table] = is_array($rows) ? $rows : [];
        } catch (Throwable $exception) {
            $snapshot[$table] = [];
        }
    }

    return $snapshot;
}

function database_sql_backup(): string
{
    ensure_data_setup();
    $pdo = db();
    $lines = [
        '-- Backup ' . APP_NAME,
        '-- Gerado em ' . date(DATE_ATOM),
        'CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET ' . DB_CHARSET . ' COLLATE utf8mb4_unicode_ci;',
        'USE `' . DB_NAME . '`;',
        'SET FOREIGN_KEY_CHECKS=0;',
        '',
    ];

    foreach (array_keys(central_schema_tables()) as $table) {
        $createStmt = $pdo->query("SHOW CREATE TABLE `$table`");
        $createRow = $createStmt->fetch();
        $createSql = $createRow['Create Table'] ?? array_values($createRow ?: [])[1] ?? '';

        if ($createSql === '') {
            continue;
        }

        $lines[] = 'DROP TABLE IF EXISTS `' . $table . '`;';
        $lines[] = $createSql . ';';

        $rows = $pdo->query("SELECT * FROM `$table`")->fetchAll();

        foreach ($rows as $row) {
            $columns = array_map(static fn(string $column): string => '`' . str_replace('`', '``', $column) . '`', array_keys($row));
            $values = array_map(static function ($value) use ($pdo): string {
                if ($value === null) {
                    return 'NULL';
                }

                return $pdo->quote((string)$value);
            }, array_values($row));
            $lines[] = 'INSERT INTO `' . $table . '` (' . implode(', ', $columns) . ') VALUES (' . implode(', ', $values) . ');';
        }

        $lines[] = '';
    }

    $lines[] = 'SET FOREIGN_KEY_CHECKS=1;';

    return implode("\n", $lines) . "\n";
}

function central_database_summary(): array
{
    ensure_data_setup();
    $settings = load_system_settings();
    $settingMap = [];

    foreach ($settings as $setting) {
        $settingMap[$setting['chave']] = $setting['valor'];
    }

    return [
        'database' => [
            'name' => DB_NAME,
            'host' => DB_HOST,
            'charset' => DB_CHARSET,
            'schema_version' => $settingMap['schema_version'] ?? (defined('APP_VERSION') ? APP_VERSION : '2.3.0'),
        ],
        'unidade' => load_unidade_principal(),
        'tabelas' => central_schema_tables(),
        'contagens' => database_table_counts(),
        'configuracoes' => $settings,
        'integracoes' => load_integracoes(),
    ];
}

function record_api_audit(string $requestId, int $statusCode): void
{
    try {
        ensure_data_setup();
        $user = current_user();
        $stmt = db()->prepare(
            'INSERT INTO api_auditoria (request_id, usuario_id, metodo, endpoint, status_code, ip, user_agent)
            VALUES (:request_id, :usuario_id, :metodo, :endpoint, :status_code, :ip, :user_agent)'
        );
        $stmt->execute([
            'request_id' => $requestId,
            'usuario_id' => isset($user['id']) ? (int)$user['id'] : null,
            'metodo' => substr((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'), 0, 10),
            'endpoint' => substr((string)($_SERVER['SCRIPT_NAME'] ?? ''), 0, 180),
            'status_code' => $statusCode,
            'ip' => substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45),
            'user_agent' => substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
        ]);
    } catch (Throwable $exception) {
        // Auditoria nao pode interromper a resposta da API.
    }
}

function filter_medicamentos(array $medicamentos, array $filters): array
{
    $search = trim((string)($filters['q'] ?? ''));
    $status = strtoupper(trim((string)($filters['status'] ?? '')));
    $categoria = trim((string)($filters['categoria'] ?? ''));
    $risco = trim((string)($filters['risco'] ?? ''));

    $filtered = array_filter($medicamentos, static function (array $medicamento) use ($search, $status, $categoria, $risco): bool {
        if ($search !== '') {
            $haystack = implode(' ', [
                $medicamento['nome'],
                $medicamento['principio_ativo'],
                $medicamento['categoria'],
                $medicamento['fabricante'],
                $medicamento['fornecedor'],
                $medicamento['lote'],
                $medicamento['localizacao'],
            ]);

            if (stripos($haystack, $search) === false) {
                return false;
            }
        }

        if ($status !== '' && $medicamento['status'] !== $status) {
            return false;
        }

        if ($categoria !== '' && $medicamento['categoria'] !== $categoria) {
            return false;
        }

        if ($risco === 'baixo_estoque' && !is_low_stock($medicamento)) {
            return false;
        }

        if ($risco === 'vencendo' && !is_expiring_soon($medicamento['validade'])) {
            return false;
        }

        if ($risco === 'vencido' && !is_expired($medicamento['validade'])) {
            return false;
        }

        if ($risco === 'controlado' && !$medicamento['controlado']) {
            return false;
        }

        if ($risco === 'uso_regular' && !$medicamento['uso_regular']) {
            return false;
        }

        return true;
    });

    $result = array_values($filtered);
    sort_medicamentos($result);

    return $result;
}

function dashboard_stats(array $medicamentos): array
{
    $stats = [
        'total' => count($medicamentos),
        'ativos' => 0,
        'baixo_estoque' => 0,
        'vencendo' => 0,
        'controlados' => 0,
        'estoque_total' => 0,
        'valor_estoque' => 0.0,
    ];

    foreach ($medicamentos as $medicamento) {
        if ($medicamento['status'] === 'ATIVO') {
            $stats['ativos']++;
        }

        if (is_low_stock($medicamento)) {
            $stats['baixo_estoque']++;
        }

        if (is_expiring_soon($medicamento['validade'])) {
            $stats['vencendo']++;
        }

        if ($medicamento['controlado']) {
            $stats['controlados']++;
        }

        $stats['estoque_total'] += (int)$medicamento['estoque'];
        $stats['valor_estoque'] += (float)$medicamento['estoque'] * (float)$medicamento['preco'];
    }

    return $stats;
}

function medicamento_alert_rows(array $medicamentos): array
{
    $rows = [];

    foreach ($medicamentos as $medicamento) {
        if (is_expired($medicamento['validade'])) {
            $rows[] = [
                'medicamento_id' => (int)$medicamento['id'],
                'tipo' => 'VENCIDO',
                'mensagem' => $medicamento['nome'] . ' esta vencido.',
            ];
        } elseif (is_expiring_soon($medicamento['validade'])) {
            $days = days_until($medicamento['validade']);
            $rows[] = [
                'medicamento_id' => (int)$medicamento['id'],
                'tipo' => 'VALIDADE',
                'mensagem' => $medicamento['nome'] . ' vence em ' . (int)$days . ' dias.',
            ];
        }

        if (is_low_stock($medicamento)) {
            $rows[] = [
                'medicamento_id' => (int)$medicamento['id'],
                'tipo' => 'ESTOQUE',
                'mensagem' => $medicamento['nome'] . ' esta abaixo do estoque minimo.',
            ];
        }

        if ($medicamento['controlado']) {
            $rows[] = [
                'medicamento_id' => (int)$medicamento['id'],
                'tipo' => 'CONTROLADO',
                'mensagem' => $medicamento['nome'] . ' exige acompanhamento especial.',
            ];
        }
    }

    return $rows;
}

function sync_alertas(array $medicamentos): void
{
    ensure_data_setup();
    $pdo = db();
    $rows = medicamento_alert_rows($medicamentos);

    try {
        $pdo->beginTransaction();
        $pdo->exec('DELETE FROM alertas WHERE resolvido = 0');

        if (!empty($rows)) {
            $stmt = $pdo->prepare(
                'INSERT INTO alertas (medicamento_id, tipo, mensagem)
                VALUES (:medicamento_id, :tipo, :mensagem)'
            );

            foreach ($rows as $row) {
                $stmt->execute($row);
            }
        }

        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        throw $exception;
    }
}

function load_alertas(string $tipo = '', bool $resolvido = false, int $limit = 100): array
{
    ensure_data_setup();
    $limit = max(1, min(300, $limit));
    $params = [$resolvido ? 1 : 0];
    $where = 'WHERE a.resolvido = ?';
    $tipo = strtoupper(trim($tipo));

    if ($tipo !== '') {
        $where .= ' AND a.tipo = ?';
        $params[] = $tipo;
    }

    $stmt = db()->prepare(
        "SELECT
            a.id,
            a.medicamento_id,
            m.nome AS medicamento,
            a.tipo,
            a.mensagem,
            a.resolvido,
            a.created_at,
            a.updated_at
        FROM alertas a
        INNER JOIN medicamentos m ON m.id = a.medicamento_id
        $where
        ORDER BY
            FIELD(a.tipo, 'VENCIDO', 'ESTOQUE', 'VALIDADE', 'CONTROLADO'),
            a.created_at DESC,
            a.id DESC
        LIMIT $limit"
    );
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    return is_array($rows) ? $rows : [];
}

function medicamento_status_badge(string $status): string
{
    return match ($status) {
        'ATIVO' => 'badge-success',
        'EM FALTA' => 'badge-warning',
        'INATIVO' => 'badge-neutral',
        default => 'badge-neutral',
    };
}

function medicamento_risk_labels(array $medicamento): array
{
    $labels = [];
    $days = days_until($medicamento['validade']);

    if (is_expired($medicamento['validade'])) {
        $labels[] = ['class' => 'badge-danger', 'text' => 'Vencido'];
    } elseif (is_expiring_soon($medicamento['validade']) && $days !== null) {
        $labels[] = ['class' => 'badge-warning', 'text' => 'Vence em ' . $days . ' dias'];
    }

    if (is_low_stock($medicamento)) {
        $labels[] = ['class' => 'badge-warning', 'text' => 'Baixo estoque'];
    }

    if ($medicamento['controlado']) {
        $labels[] = ['class' => 'badge-info', 'text' => 'Controlado'];
    }

    if ($medicamento['uso_regular']) {
        $labels[] = ['class' => 'badge-success', 'text' => 'Uso regular'];
    }

    if (empty($labels)) {
        $labels[] = ['class' => 'badge-soft', 'text' => 'Sem alerta'];
    }

    return $labels;
}
