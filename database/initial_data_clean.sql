-- O schema base já cria o administrador. Preserve as credenciais existentes.
-- Adiciona a meta do mês somente para bancos sem uma meta nesse período.
INSERT INTO metas_financeiras (mes_referencia, valor_meta, custos_servidor, custos_manutencao, descricao)
SELECT CURDATE(), 500.00, 150.00, 100.00, 'Meta mensal para manutenção do servidor e melhorias no sistema'
WHERE NOT EXISTS (
    SELECT 1 FROM metas_financeiras
    WHERE mes_referencia BETWEEN DATE_FORMAT(CURDATE(), '%Y-%m-01') AND LAST_DAY(CURDATE())
);
