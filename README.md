# PetMatch

Portal de adoção de cães e gatos. A terceira avaliação conecta o pré-cadastro ao PHP e ao MySQL, mantendo os filtros, as histórias dos pets, a galeria em jQuery e a validação em tempo real.

## Executar com Docker

Instale e inicie o Docker Desktop. Na pasta deste repositório, execute

~~~sh
docker compose up --build -d
~~~

Acesse [PetMatch local](http://localhost:8080/index.html). Na primeira inicialização, o MySQL importa automaticamente banco/petmatch.sql, incluindo os seis pets e dois pré-cadastros fictícios.

As credenciais de compose.yaml são apenas para desenvolvimento local. O banco fica acessível pela rede interna dos containers e o site usa a porta local 8080.

~~~sh
docker compose logs web banco
docker compose down
~~~

O comando down preserva os dados no volume dados_mysql. O script de inicialização só é executado quando o volume está vazio. Para consultar os registros, use

~~~sh
docker compose exec banco mysql -u petmatch -ppetmatch_local petmatch
~~~

## Executar com XAMPP ou PHP instalado

Requisitos de aplicação

- PHP 8.1 ou superior, com pdo_mysql e mbstring.
- MySQL 8.0.16 ou superior, ou MariaDB 10.4 ou superior.
- Navegador com JavaScript e cookies habilitados.

1. Inicie o MySQL e importe banco/petmatch.sql em um banco novo pelo phpMyAdmin ou cliente MySQL.
2. Copie config.example.php para config.local.php.
3. Preencha host, porta, banco, usuário e senha. No XAMPP local, o usuário padrão costuma ser root e a senha vazia. Use as credenciais da sua instalação.
4. Execute o servidor na pasta do projeto.

~~~sh
php -S localhost:8080
~~~

Abra [o formulário local](http://localhost:8080/cadastro.html). No XAMPP, também é possível copiar a pasta para htdocs/petmatch, iniciar Apache e acessar http://localhost/petmatch/index.html.

As variáveis DB_HOST, DB_PORT, DB_NAME, DB_USER e DB_PASSWORD têm prioridade sobre o arquivo de configuração. Credenciais locais estão no .gitignore.

O GitHub Pages serve a parte estática. O recebimento e armazenamento exigem a execução do projeto em um servidor PHP com acesso ao MySQL.

## Entrega do banco

- [Script completo com dados de teste](banco/petmatch.sql).
- [Diagrama de entidade-relacionamento](docs/der.svg).
- [Modelo, cardinalidades e dicionário de dados](docs/banco.md).
- [Consultas para conferir os dados gravados](banco/consultas.sql).

![Diagrama de entidade-relacionamento](docs/der.svg)

## Fluxo do pré-cadastro

O JavaScript valida os campos e obtém um token de sessão. Em seguida, envia o formulário por POST para api/cadastro.php. O PHP verifica a sessão, valida os dados novamente e confere o pet no banco. A gravação do pré-cadastro e das espécies de interesse ocorre em uma transação com consultas preparadas via PDO.

O servidor devolve um protocolo somente após confirmar a gravação. Em caso de falha, o navegador mantém as respostas para nova tentativa. Uma chave única por envio evita duplicação quando a conexão cai depois de o banco confirmar a operação. Após sucesso, o formulário é limpo para um novo cadastro.

O CPF continua opcional. Quando preenchido, tem formato e dígitos verificadores conferidos. A idade mínima é de 18 anos completos, calculada pela data atual. Escolher um pet ou espécie é opcional. Um cadastro pode solicitar ajuda para escolher e pode indicar interesse em cães e gatos.

## Roteiro de validação

1. Confira os dois registros fictícios iniciais com banco/consultas.sql.
2. Na página inicial, filtre os pets e abra a ficha de Rex. Clique em adotar e confirme que Rex já aparece selecionado.
3. Tente enviar com campos vazios, e-mail inválido, CPF 111.111.111-11 e nascimento de uma pessoa menor de 18 anos. Corrija cada campo e confira a remoção das mensagens.
4. Para um envio válido, use dados fictícios, avaliacao@example.com, telefone (31) 00000-0000, nascimento 1995-05-20, moradia e motivo preenchidos, e aceite o termo. O CPF pode ficar vazio.
5. Confira o protocolo e consulte o registro no MySQL. Marque as duas espécies em outro envio e confira os dois vínculos em preferencias_especies.
6. Na aba de rede do navegador, repita o POST de um cadastro concluído. O protocolo deve ser o mesmo e a contagem de registros deve permanecer igual.
7. Pare o serviço do banco e tente enviar outro cadastro. A interface deve exibir o erro e manter as respostas. Inicie o banco e tente novamente.

O endpoint também rejeita entradas inválidas recebidas diretamente por POST, inclusive sem passar pelo JavaScript. Respostas esperadas são 201 para criação, 200 para repetição já gravada, 422 para campos inválidos, 403 para sessão inválida e 503 para falha no banco.

Verificação realizada com PHP 8.3.14, MariaDB 11.4.5 e Chrome em largura de celular. Foram conferidos a importação do SQL, rejeição de entradas inválidas, gravação de campos e preferências, repetição de envio, rollback após falha e nova tentativa depois de perda de conexão. A configuração Docker foi validada sintaticamente, mas os containers não foram executados neste ambiente.

## Feedback das avaliações anteriores

O feedback do professor não foi fornecido junto ao enunciado e não foi encontrado nas issues do repositório. A entrega implementa os requisitos enviados para as três etapas. Ajustes específicos do feedback dependem desse conteúdo.
