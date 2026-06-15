# API

Esta pasta contem a API interna em JSON do sistema.

## Base

- `bootstrap.php`: carrega as funcoes do sistema, padroniza respostas JSON, autentica sessao, valida permissoes e registra o catalogo de endpoints.
- `index.php`: portal visual da API e indice JSON.
- `catalog.php`: catalogo tecnico em JSON.
- `health.php`: checagem de sessao, banco e tabelas.
- `central.php`: schema, unidade, configuracoes e integracoes.
- `auditoria.php`: trilha de acessos da API para gestor.
- `backup.php`: exportacao JSON do banco central para gestor.
- `search.php`: busca unificada de medicamentos e pacientes.
- `mobile.php`: resumo compacto para a interface mobile e PWA.

## Endpoints principais

- `dashboard.php`: indicadores do painel.
- `mobile.php`: indice operacional, resumo, alertas, movimentacoes e atalhos mobile.
- `search.php`: pesquisa global por medicamento, lote, paciente, CPF ou CNS.
- `relatorios.php`: resumo operacional por periodo.
- `pacientes.php`: lista e cadastro de pacientes.
- `paciente.php`: ficha, edicao e desativacao.
- `paciente_medicamentos.php`: medicamentos vinculados ao paciente.
- `categorias.php`: categorias do banco central.
- `fornecedores.php`: fornecedores do banco central.
- `integracoes.php`: consulta OpenFDA e RxNorm.
- `inteligencia.php`: ranking de risco e previsoes.
- `sugestoes.php`: recomendacoes operacionais.
- `alertas.php`: alertas ativos.
- `medicamentos.php`: lista e cadastro.
- `medicamento.php`: detalhe, edicao e inativacao/exclusao.
- `movimentacoes.php`: historico e registro de entrada/saida.
- `usuarios.php`: listagem para gestor.
- `login.php`: login por JSON.
- `anvisa.php`: consulta local por registro ANVISA.

Todos os endpoints, exceto login, exigem sessao autenticada.

As colecoes principais retornam pagina atual, total de paginas, offsets e links.
Medicamentos e pacientes tambem aceitam `sort` e `order`.
