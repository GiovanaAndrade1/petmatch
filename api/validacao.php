<?php
declare(strict_types=1);

function cpfValido(string $valor): bool
{
    if (!preg_match('/^(?:\d{11}|\d{3}\.\d{3}\.\d{3}-\d{2})$/D', $valor)) {
        return false;
    }
    $cpf = preg_replace('/\D/', '', $valor);
    if (preg_match('/^(\d)\1{10}$/D', $cpf)) {
        return false;
    }
    foreach ([9, 10] as $tamanho) {
        $soma = 0;
        for ($i = 0; $i < $tamanho; $i++) {
            $soma += (int) $cpf[$i] * ($tamanho + 1 - $i);
        }
        if (($soma * 10) % 11 % 10 !== (int) $cpf[$tamanho]) {
            return false;
        }
    }
    return true;
}

function validarCadastro(array $entrada): array
{
    $dados = [];
    $erros = [];
    $limites = [
        'nome' => 120, 'email' => 254, 'telefone' => 30,
        'nascimento' => 10, 'cpf' => 14, 'cidade' => 120,
        'cep' => 9, 'moradia' => 20, 'pessoas' => 2,
        'outros-animais' => 5, 'pet' => 20, 'porte' => 11, 'motivo' => 2000,
        'termos' => 2, 'requisicao' => 32,
    ];
    foreach ($limites as $campo => $limite) {
        $valor = $entrada[$campo] ?? '';
        if (!is_string($valor) || !mb_check_encoding($valor, 'UTF-8')
            || mb_strlen($valor, 'UTF-8') > $limite) {
            $erros[$campo] = 'Revise o formato ou o tamanho deste campo.';
            $dados[$campo] = '';
        } else {
            $dados[$campo] = trim($valor);
        }
    }
    foreach (['nome', 'email', 'telefone', 'nascimento', 'cidade', 'moradia', 'motivo'] as $campo) {
        if ($dados[$campo] === '') {
            $erros[$campo] = 'Preencha este campo.';
        }
    }
    if (!filter_var($dados['email'], FILTER_VALIDATE_EMAIL)) {
        $erros['email'] = 'Informe um e-mail válido.';
    }
    if (!preg_match('/^[\d\s()+.-]+$/D', $dados['telefone'])
        || !preg_match('/^\d{10,11}$/D', preg_replace('/\D/', '', $dados['telefone']))) {
        $erros['telefone'] = 'Informe um telefone com DDD e 10 ou 11 dígitos.';
    }
    $hoje = new DateTimeImmutable('today', new DateTimeZone('America/Sao_Paulo'));
    $nascimento = DateTimeImmutable::createFromFormat('!Y-m-d', $dados['nascimento'], $hoje->getTimezone());
    if (!$nascimento || $nascimento->format('Y-m-d') !== $dados['nascimento']
        || $nascimento > $hoje || $nascimento->format('Y') < '1900'
        || $nascimento->diff($hoje)->y < 18) {
        $erros['nascimento'] = 'Informe uma data válida. A idade mínima é de 18 anos completos.';
    }
    if ($dados['cpf'] !== '' && !cpfValido($dados['cpf'])) {
        $erros['cpf'] = 'Informe um CPF válido.';
    }
    if ($dados['cep'] !== '' && !preg_match('/^\d{5}-?\d{3}$/D', $dados['cep'])) {
        $erros['cep'] = 'Informe um CEP com 8 dígitos.';
    }
    $opcoes = [
        'moradia' => ['casa-quintal', 'casa', 'apartamento', 'sitio'],
        'outros-animais' => ['nao', 'caes', 'gatos', 'ambos'],
        'porte' => ['indiferente', 'pequeno', 'medio', 'grande'],
    ];
    foreach ($opcoes as $campo => $permitidos) {
        if (!in_array($dados[$campo], $permitidos, true)) {
            $erros[$campo] = 'Selecione uma opção válida.';
        }
    }
    if ($dados['pessoas'] !== '' && !preg_match('/^(?:[1-9]|1\d|20)$/D', $dados['pessoas'])) {
        $erros['pessoas'] = 'Informe um número inteiro entre 1 e 20.';
    }
    if ($dados['termos'] !== 'on') {
        $erros['termos'] = 'Confirme o termo de adoção responsável.';
    }
    if (!preg_match('/^[a-f0-9]{32}$/D', $dados['requisicao'])) {
        $erros['requisicao'] = 'Atualize a página e tente novamente.';
    }
    $especies = $entrada['especie'] ?? [];
    if (!is_array($especies) || count($especies) > 2
        || count(array_filter($especies, fn($valor) => !is_string($valor)
            || !in_array($valor, ['cao', 'gato'], true))) > 0) {
        $erros['especie'] = 'Selecione uma espécie válida.';
        $especies = [];
    }
    $dados['especie'] = array_values(array_unique($especies));
    return [$dados, $erros];
}
