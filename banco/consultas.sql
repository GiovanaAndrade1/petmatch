USE petmatch;

-- Resultado inicial esperado: 2 espécies, 6 pets, 2 cadastros e 3 preferências.
SELECT 'especies' AS tabela, COUNT(*) AS quantidade FROM especies
UNION ALL SELECT 'pets', COUNT(*) FROM pets
UNION ALL SELECT 'pre_cadastros', COUNT(*) FROM pre_cadastros
UNION ALL SELECT 'preferencias_especies', COUNT(*) FROM preferencias_especies;

-- Um registro por envio, incluindo o pet quando selecionado.
SELECT c.id AS protocolo, c.nome, c.email, c.cidade, c.status,
       p.nome AS pet, c.criado_em
FROM pre_cadastros AS c
LEFT JOIN pets AS p ON p.id = c.pet_id
ORDER BY c.id DESC;

-- Espécies de interesse de cada cadastro.
SELECT c.id AS protocolo, c.nome, e.nome AS especie
FROM pre_cadastros AS c
JOIN preferencias_especies AS pe ON pe.pre_cadastro_id = c.id
JOIN especies AS e ON e.id = pe.especie_id
ORDER BY c.id, e.id;

-- Nenhuma linha é esperada. A restrição UNIQUE impede duplicação do envio.
SELECT requisicao, COUNT(*) AS quantidade
FROM pre_cadastros
GROUP BY requisicao
HAVING COUNT(*) > 1;
