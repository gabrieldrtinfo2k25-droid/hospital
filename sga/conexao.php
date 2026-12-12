<?php
try {
    $pdo = new PDO(getenv("HOSPITAL_DSN") ?: "mysql:host=127.0.0.1;dbname=hospital_sga;charset=utf8mb4", getenv("HOSPITAL_USUARIO") ?: "root", getenv("HOSPITAL_SENHA") ?: "", [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false
    ]);
} catch (PDOException $erro) {
    error_log($erro->getMessage());
    http_response_code(503);
    exit("Banco de dados indisponível. Confira a conexão com o MySQL.");
}
