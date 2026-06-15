# API Interna

A API 2.2 usa o banco MariaDB `saude_plus`, permissoes por perfil e a mesma sessao de login do sistema web. Primeiro entre pelo navegador em `login.php`; depois os endpoints em `api/` retornam JSON.

## Endpoints

- `GET /api/index.php`: status da API, conexao do banco, usuario autenticado e rotas disponiveis.
- `GET /api/catalog.php`: catalogo tecnico em JSON com grupos, parametros e exemplos.
- `GET /api/health.php`: saude da API, sessao, conexao e contagem das tabelas.
- `GET /api/central.php`: schema, unidade, configuracoes, contagens e integracoes do banco central.
- `GET /api/auditoria.php`: acessos recentes da API, somente gestor.
- `GET /api/backup.php`: snapshot JSON das tabelas centrais, somente gestor.
- `GET /api/dashboard.php`: indicadores do painel, plataforma central, pacientes, acompanhamentos, integracoes, auditoria, baixo estoque, validade, reposicao, consumo e movimentacoes.
- `GET /api/mobile.php`: payload compacto com indice operacional, resumo, alertas, movimentacoes e atalhos.
- `GET /api/search.php?q=dipirona`: busca unificada de medicamentos e pacientes.
- `GET /api/relatorios.php`: resumo operacional por periodo com estoque, validade, consumo, reposicao e movimentacoes.
- `GET /api/inteligencia.php`: ranking inteligente com risco, previsao de falta, sugestao de reposicao e recomendacoes.
- `GET /api/alertas.php`: alertas ativos de estoque, validade, vencidos e controlados.
- `GET /api/sugestoes.php`: lista pronta de recomendacoes operacionais.
- `GET /api/medicamentos.php`: lista medicamentos com filtros opcionais.
- `POST /api/medicamentos.php`: cadastra medicamento via JSON.
- `GET /api/medicamento.php?id=1`: detalhe de um medicamento e suas movimentacoes recentes.
- `PUT /api/medicamento.php?id=1`: edita medicamento via JSON.
- `DELETE /api/medicamento.php?id=1`: inativa medicamento; `hard=1` exclui definitivamente.
- `GET /api/anvisa.php?registro=numero_confirmado`: confere um registro ANVISA armazenado na base local.
- `GET /api/dcb.php?q=amoxicilina`: pesquisa a lista DCB vigente importada da ANVISA.
- `GET /api/usuarios.php`: lista usuarios sem senhas, somente para gestor.
- `GET /api/pacientes.php`: lista pacientes com busca, status e paginacao.
- `POST /api/pacientes.php`: cadastra paciente.
- `GET /api/paciente.php?id=1`: ficha do paciente e medicamentos vinculados.
- `PUT /api/paciente.php?id=1`: atualiza paciente.
- `DELETE /api/paciente.php?id=1`: desativa paciente.
- `GET /api/paciente_medicamentos.php?paciente_id=1`: historico assistencial.
- `POST /api/paciente_medicamentos.php`: dispensa e vincula medicamento ao paciente, registrando a saida no estoque.
- `PUT /api/paciente_medicamentos.php`: altera status do acompanhamento.
- `GET /api/categorias.php`: categorias do banco central.
- `GET /api/fornecedores.php`: fornecedores do banco central.
- `GET /api/integracoes.php`: consulta OpenFDA ou RxNorm.
- `POST /api/login.php`: login por API com sessao PHP.
- `GET /api/movimentacoes.php`: historico de entrada e saida.
- `POST /api/movimentacoes.php`: registra entrada ou saida e atualiza estoque.

No navegador, use o caminho completo do projeto:

```text
http://localhost/Sistema%20Farmacia/api/dashboard.php
http://localhost/Sistema%20Farmacia/api/mobile.php
http://localhost/Sistema%20Farmacia/api/search.php?q=dipirona
http://localhost/Sistema%20Farmacia/api/central.php
http://localhost/Sistema%20Farmacia/api/relatorios.php?periodo=30
http://localhost/Sistema%20Farmacia/api/inteligencia.php
http://localhost/Sistema%20Farmacia/api/alertas.php
http://localhost/Sistema%20Farmacia/api/sugestoes.php
http://localhost/Sistema%20Farmacia/api/medicamentos.php
http://localhost/Sistema%20Farmacia/api/medicamento.php?id=1
http://localhost/Sistema%20Farmacia/api/movimentacoes.php
http://localhost/Sistema%20Farmacia/api/pacientes.php
http://localhost/Sistema%20Farmacia/api/integracoes.php?fonte=rxnorm&q=amoxicillin
```

Todas as respostas incluem `meta` com versao da API e da aplicacao, horario,
`request_id`, endpoint, metodo e tempo de resposta. Os cabecalhos incluem
`X-Request-ID`, `X-API-Version` e `Server-Timing`.

Exemplo de dispensacao para paciente:

```json
{
  "paciente_id": 1,
  "medicamento_id": 2,
  "quantidade_dispensada": 10,
  "posologia": "1 comprimido",
  "frequencia": "a cada 8 horas",
  "data_inicio": "2026-06-12"
}
```

A operacao e transacional: se o estoque for insuficiente, o vinculo e a
movimentacao nao sao gravados.

## Pagina Visual

Abra no navegador:

```text
http://localhost/Sistema%20Farmacia/api/index.php
```

Essa pagina funciona como um portal da API, com status do banco, grupos de endpoints, botoes para abrir JSON e copiar links.

## Filtros de Medicamentos

Exemplo:

```text
/api/medicamentos.php?q=amoxicilina&risco=baixo_estoque
```

Campos aceitos:

- `q`: busca por nome, principio ativo, categoria, fabricante, fornecedor, lote ou localizacao.
- `status`: `ATIVO`, `EM FALTA` ou `INATIVO`.
- `categoria`: nome da categoria cadastrada.
- `risco`: `baixo_estoque`, `vencendo`, `vencido`, `controlado` ou `uso_regular`.
- `limit`: quantidade maxima de registros.
- `offset`: inicio da paginacao.
- `sort`: `nome`, `estoque`, `validade`, `atualizado` ou `risco`.
- `order`: `asc` ou `desc`.

A resposta inclui `pagination.page`, `pagination.total_pages`, offsets e links
para primeira, anterior, proxima e ultima pagina.

## Inteligencia

Exemplo:

```text
/api/inteligencia.php?min_score=30&limit=10
```

Campos principais:

- `risco.score`: nota de 0 a 100 calculada por estoque, validade, consumo, reposicao e controlado.
- `risco.prioridade`: `Critica`, `Alta`, `Media` ou `Baixa`.
- `risco.recomendacoes`: acoes sugeridas para a equipe.
- `inteligencia.dias_ate_faltar`: previsao de falta baseada no consumo registrado.
- `inteligencia.sugestao_reposicao`: quantidade sugerida para retornar ao estoque minimo.

## Relatorios

Exemplo:

```text
/api/relatorios.php?periodo=30
```

Campos principais:

- `periodo`: quantidade de dias analisados para consumo e saidas. Aceita valores de 7 a 365.
- `data.resumo`: indicadores consolidados do estoque, validade, controlados, saidas e reposicao.
- `data.baixo_estoque`: medicamentos abaixo do minimo.
- `data.validade_proxima`: medicamentos com vencimento em ate 90 dias.
- `data.consumo_periodo`: ranking de saidas por medicamento dentro do periodo.
- `data.previsao_reposicao`: itens com sugestao de compra ou previsao de falta.
- `data.ultimas_movimentacoes`: historico recente para conferencia.

## Alertas

Exemplo:

```text
/api/alertas.php?tipo=ESTOQUE&limit=20
```

Tipos comuns: `VENCIDO`, `VALIDADE`, `ESTOQUE` e `CONTROLADO`.

## ANVISA Local

Exemplo:

```text
/api/anvisa.php?registro=numero_confirmado
```

A consulta por registro usa apenas dados previamente validados no banco `saude_plus`. Para nomenclatura oficial, use `/api/dcb.php`, alimentada pela lista DCB de 16 de abril de 2026.

## Pacientes

Exemplo de cadastro:

```json
{
  "nome": "Maria da Silva",
  "cpf": "000.000.000-00",
  "cns": "000000000000000",
  "data_nascimento": "1988-05-10",
  "telefone": "(11) 99999-9999"
}
```

Exemplo de vinculo com medicamento:

```json
{
  "paciente_id": 1,
  "medicamento_id": 2,
  "posologia": "1 comprimido",
  "frequencia": "A cada 8 horas",
  "data_inicio": "2026-06-12"
}
```

## Integracoes Externas

RxNorm:

```text
/api/integracoes.php?fonte=rxnorm&q=amoxicillin
```

OpenFDA:

```text
/api/integracoes.php?fonte=openfda&q=amoxicillin
```

As consultas externas dependem de internet e retornam erro controlado `502` quando o servico estiver indisponivel.

## Backup

- `GET /api/backup.php`: exportacao JSON para gestor.
- `backup_sql.php`: download SQL pela interface web para gestor.
- `database/farmacia.sql`: dump versionado do banco central.

## Registrar Movimentacao

Enviar JSON para `POST /api/movimentacoes.php`:

```json
{
  "medicamento_id": 1,
  "tipo": "SAIDA",
  "quantidade": 2,
  "motivo": "Dispensacao",
  "observacao": "Baixa registrada pela API"
}
```

Somente usuarios com permissao de gestor podem registrar movimentacoes. A resposta nunca retorna senhas de usuarios.

## Cadastrar Medicamento

Enviar JSON para `POST /api/medicamentos.php`:

```json
{
  "nome": "Ibuprofeno",
  "categoria": "Anti-inflamatorio",
  "principio_ativo": "Ibuprofeno",
  "dosagem": "600 mg",
  "apresentacao": "Comprimido",
  "estoque": 40,
  "estoque_minimo": 15,
  "preco": 12.50
}
```

## Editar Medicamento

Enviar JSON para `PUT /api/medicamento.php?id=1`:

```json
{
  "estoque_minimo": 25,
  "localizacao": "Prateleira A2"
}
```

## Inativar ou Excluir Medicamento

Por padrao, `DELETE /api/medicamento.php?id=1` apenas inativa o cadastro.

Para excluir definitivamente:

```text
/api/medicamento.php?id=1&hard=1
```

## Login por API

Enviar JSON para `POST /api/login.php`:

```json
{
  "username": "seu_usuario",
  "password": "sua_senha"
}
```

O retorno cria a sessao PHP usada pelos outros endpoints.

## Banco Indisponivel

Se o servico MariaDB do Windows estiver parado ou com erro, os endpoints retornam JSON com status `503` e a mensagem:

```json
{
  "ok": false,
  "error": {
    "message": "Falha ao acessar o banco de dados. Verifique o servico MariaDB do Windows.",
    "status": 503
  }
}
```

## Integracoes Externas

- OpenFDA Drug Label: `https://open.fda.gov/apis/drug/label/`
- RxNorm/RxNav APIs: `https://lhncbc.nlm.nih.gov/RxNav/APIs/`
- Portal de dados da ANVISA: `https://dados.anvisa.gov.br/`

As consultas OpenFDA e RxNorm dependem de acesso a internet. A consulta ANVISA
tambem possui uma base local para manter o preenchimento assistido disponivel
quando o servico externo nao estiver acessivel.
