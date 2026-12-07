# Projeto do banco de dados

O modelo registra solicitações de adoção. Cada pré-cadastro preserva as respostas recebidas naquele envio, incluindo os dados do interessado e sua moradia. A mesma pessoa pode enviar uma nova solicitação em outra ocasião. E-mail e CPF não são identificadores únicos de solicitações.

## Diagrama

![DER do PetMatch](der.svg)

~~~mermaid
erDiagram
    ESPECIES ||--o{ PETS : classifica
    PETS o|--o{ PRE_CADASTROS : recebe_interesse
    PRE_CADASTROS ||--o{ PREFERENCIAS_ESPECIES : informa
    ESPECIES ||--o{ PREFERENCIAS_ESPECIES : aparece_em
    ESPECIES {
        varchar id PK
        varchar nome UK
    }
    PETS {
        int id PK
        varchar slug UK
        varchar nome
        varchar especie_id FK
        enum porte
    }
    PRE_CADASTROS {
        int id PK
        char requisicao UK
        varchar nome
        varchar email
        varchar telefone
        date nascimento
        char cpf
        varchar cidade
        char cep
        enum moradia
        tinyint pessoas
        enum outros_animais
        int pet_id FK
        enum porte
        varchar motivo
        enum status
        timestamp termos_aceitos_em
        timestamp criado_em
    }
    PREFERENCIAS_ESPECIES {
        int pre_cadastro_id PK,FK
        varchar especie_id PK,FK
    }
~~~

## Cardinalidades e integridade

- Uma espécie pode classificar vários pets. Cada pet pertence a uma espécie.
- Um pet pode aparecer em vários pré-cadastros. Um pré-cadastro pode escolher um pet ou deixar a escolha em aberto.
- Um pré-cadastro pode indicar nenhuma, uma ou duas espécies. A tabela associativa representa a relação muitos-para-muitos com espécies.
- A chave composta da tabela associativa impede indicar a mesma espécie duas vezes no mesmo cadastro.
- A exclusão de um pré-cadastro remove suas preferências por cascata. A exclusão de pets ou espécies referenciados é restringida.
- requisicao identifica o envio e possui restrição única. Repetições do mesmo envio devolvem o protocolo existente.
- Tabelas InnoDB permitem desfazer a transação inteira se a gravação de qualquer preferência falhar.

## Dicionário de dados

As strings usam UTF-8 (utf8mb4). As colunas são obrigatórias, exceto as marcadas como opcionais.

| Tabela | Campo | Tipo e função |
| --- | --- | --- |
| especies | id | VARCHAR(4), chave primária, cao ou gato |
| especies | nome | VARCHAR(20), nome único |
| pets | id | INT UNSIGNED, chave primária automática |
| pets | slug | VARCHAR(20), identificador único usado no formulário |
| pets | nome | VARCHAR(60), nome do pet |
| pets | especie_id | VARCHAR(4), chave estrangeira para espécies |
| pets | porte | ENUM, pequeno, médio ou grande |
| pre_cadastros | id | INT UNSIGNED, chave primária automática e protocolo |
| pre_cadastros | requisicao | CHAR(32), chave única aleatória por envio |
| pre_cadastros | nome | VARCHAR(120), nome informado |
| pre_cadastros | email | VARCHAR(254), e-mail validado |
| pre_cadastros | telefone | VARCHAR(11), telefone com DDD, somente dígitos |
| pre_cadastros | nascimento | DATE, nascimento validado para 18 anos completos |
| pre_cadastros | cpf | CHAR(11), opcional, somente dígitos |
| pre_cadastros | cidade | VARCHAR(120), cidade informada |
| pre_cadastros | cep | CHAR(8), opcional, somente dígitos |
| pre_cadastros | moradia | ENUM, casa-quintal, casa, apartamento ou sitio |
| pre_cadastros | pessoas | TINYINT UNSIGNED, opcional, de 1 a 20 |
| pre_cadastros | outros_animais | ENUM, nao, caes, gatos ou ambos |
| pre_cadastros | pet_id | INT UNSIGNED, chave estrangeira opcional para pets |
| pre_cadastros | porte | ENUM, indiferente, pequeno, medio ou grande |
| pre_cadastros | motivo | VARCHAR(2000), motivo da adoção |
| pre_cadastros | status | ENUM, pendente, em_analise ou concluido. Inicia pendente |
| pre_cadastros | termos_aceitos_em | TIMESTAMP, instante do aceite |
| pre_cadastros | criado_em | TIMESTAMP, instante de criação |
| preferencias_especies | pre_cadastro_id | INT UNSIGNED, chave primária composta e estrangeira |
| preferencias_especies | especie_id | VARCHAR(4), chave primária composta e estrangeira |

## Dados de teste

O SQL inclui os seis pets exibidos no site, duas espécies e duas solicitações fictícias. A primeira escolhe Rex e indica cães. A segunda deixa o pet em aberto e indica ambas as espécies. CPF, CEP e quantidade de pessoas opcionais são exercitados com valores nulos. Os e-mails usam o domínio reservado example.com.

O script cria as tabelas e insere os dados em um banco novo, sem comandos para apagar um banco existente. Execute uma única vez por instalação. O arquivo banco/consultas.sql permite conferir os resultados.
