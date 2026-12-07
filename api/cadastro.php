<?php
declare(strict_types=1);

require __DIR__ . '/banco.php';
require __DIR__ . '/validacao.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
ini_set('display_errors', '0');
session_start([
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
    'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'use_strict_mode' => true,
]);

function responder(int $status, array $conteudo): never
{
    http_response_code($status);
    echo json_encode($conteudo, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    exit;
}

$metodo = $_SERVER['REQUEST_METHOD'];
if ($metodo === 'GET') {
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    responder(200, ['csrf' => $_SESSION['csrf']]);
}
if ($metodo !== 'POST') {
    header('Allow: GET, POST');
    responder(405, ['mensagem' => 'Método não permitido.']);
}
$csrf = $_POST['csrf'] ?? '';
if (!is_string($csrf) || !isset($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $csrf)) {
    responder(403, ['mensagem' => 'Sua sessão expirou. Atualize a página e tente novamente.']);
}
[$dados, $erros] = validarCadastro($_POST);
if ($erros) {
    responder(422, ['mensagem' => 'Revise os campos indicados.', 'erros' => $erros]);
}

$banco = null;
try {
    $banco = conectarBanco();
    $petId = null;
    if ($dados['pet'] !== '') {
        $consulta = $banco->prepare('SELECT id FROM pets WHERE slug = ?');
        $consulta->execute([$dados['pet']]);
        $petId = $consulta->fetchColumn();
        if ($petId === false) {
            responder(422, [
                'mensagem' => 'Revise o pet escolhido.',
                'erros' => ['pet' => 'Selecione um pet da lista.'],
            ]);
        }
    }
    $banco->beginTransaction();
    // A chave única permite repetir um envio após perda de conexão sem duplicar o cadastro.
    $consulta = $banco->prepare(
        'INSERT INTO pre_cadastros
         (requisicao, nome, email, telefone, nascimento, cpf, cidade, cep, moradia,
          pessoas, outros_animais, pet_id, porte, motivo, termos_aceitos_em)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP)'
    );
    $consulta->execute([
        $dados['requisicao'], $dados['nome'], $dados['email'],
        preg_replace('/\D/', '', $dados['telefone']), $dados['nascimento'],
        $dados['cpf'] === '' ? null : preg_replace('/\D/', '', $dados['cpf']),
        $dados['cidade'], $dados['cep'] === '' ? null : preg_replace('/\D/', '', $dados['cep']),
        $dados['moradia'], $dados['pessoas'] === '' ? null : (int) $dados['pessoas'],
        $dados['outros-animais'], $petId, $dados['porte'], $dados['motivo'],
    ]);
    $id = (int) $banco->lastInsertId();
    $preferencia = $banco->prepare(
        'INSERT INTO preferencias_especies (pre_cadastro_id, especie_id) VALUES (?, ?)'
    );
    foreach ($dados['especie'] as $especie) {
        $preferencia->execute([$id, $especie]);
    }
    $banco->commit();
    responder(201, ['mensagem' => 'Pré-cadastro recebido com sucesso.', 'protocolo' => $id]);
} catch (PDOException $erro) {
    if ($banco && $banco->inTransaction()) {
        $banco->rollBack();
    }
    if ($banco && ($erro->errorInfo[1] ?? null) === 1062) {
        $consulta = $banco->prepare('SELECT id FROM pre_cadastros WHERE requisicao = ?');
        $consulta->execute([$dados['requisicao']]);
        $id = $consulta->fetchColumn();
        if ($id !== false) {
            responder(200, ['mensagem' => 'Pré-cadastro já recebido.', 'protocolo' => (int) $id]);
        }
    }
    error_log('PetMatch: falha de persistência SQLSTATE ' . $erro->getCode());
    responder(503, ['mensagem' => 'Não foi possível salvar agora. Suas respostas continuam no formulário. Tente novamente.']);
}
