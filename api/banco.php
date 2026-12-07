<?php
declare(strict_types=1);

function conectarBanco(): PDO
{
    $arquivo = dirname(__DIR__) . '/config.local.php';
    $config = is_file($arquivo) ? require $arquivo : [];
    $host = getenv('DB_HOST') ?: ($config['host'] ?? '127.0.0.1');
    $porta = getenv('DB_PORT') ?: ($config['port'] ?? '3306');
    $nome = getenv('DB_NAME') ?: ($config['database'] ?? 'petmatch');
    $usuario = getenv('DB_USER') ?: ($config['user'] ?? 'petmatch');
    $senha = getenv('DB_PASSWORD') ?: ($config['password'] ?? '');

    return new PDO(
        "mysql:host={$host};port={$porta};dbname={$nome};charset=utf8mb4",
        $usuario,
        $senha,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
}
