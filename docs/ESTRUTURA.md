# Estrutura do Projeto

Este projeto usa PHP procedural com MySQL no XAMPP. A estrutura foi mantida simples para facilitar a entrega da primeira fase e permitir evolucao futura.

## Pastas

- `assets/`: arquivos de interface.
  - `style.css`: estilos globais, barra lateral, dashboard, formularios, tabelas, temas e responsividade.
  - `app.js`: interacoes da interface, filtros, menu lateral responsivo, tema, senha e consulta ANVISA local.
  - `favicon.svg`: icone do sistema.
- `api/`: endpoints JSON conectados ao mesmo banco do sistema.
  - `bootstrap.php`: base da API, resposta JSON, validacao de metodo e sessao.
  - `index.php`: portal visual da API e indice JSON.
  - `catalog.php`: catalogo tecnico dos endpoints.
  - `health.php`: saude da API, banco e contagens.
  - `central.php`: estrutura e estado do banco central.
  - `auditoria.php`: ultimas chamadas da API.
  - `backup.php`: exportacao JSON da base.
  - `dashboard.php`: dados consolidados do painel.
  - `mobile.php`: resposta compacta para a experiencia mobile.
  - `search.php`: busca unificada de medicamentos e pacientes.
  - `relatorios.php`: resumo operacional por periodo.
  - `inteligencia.php`: ranking de risco, previsao e recomendacoes.
  - `alertas.php`: alertas ativos em JSON.
  - `sugestoes.php`: sugestoes operacionais prontas.
  - `medicamentos.php`: lista filtravel de medicamentos.
  - `medicamento.php`: detalhe de um medicamento.
  - `anvisa.php`: consulta auxiliar por registro ANVISA.
  - `usuarios.php`: lista usuarios para gestores.
  - `login.php`: login por API.
  - `movimentacoes.php`: historico e registro de entrada/saida.
  - `pacientes.php`, `paciente.php`, `paciente_medicamentos.php`: modulo assistencial.
  - `categorias.php`, `fornecedores.php`: cadastros auxiliares.
  - `integracoes.php`: consulta OpenFDA e RxNorm.
- `database/`: banco de dados.
  - `farmacia.sql`: dump final limpo da base `saude_plus`.
- `inc/`: base compartilhada do sistema.
  - `config.php`: configuracoes do app e do banco.
  - `functions.php`: conexao, seed, regras de negocio, consultas e helpers.
  - `head.php`, `topbar.php`, `footer.php`: partes comuns do layout.
- `docs/`: documentacao do projeto.
  - `README.md`: entrada da documentacao.
  - `MAPA_ARQUIVOS.md`: inventario dos arquivos e pastas.
  - `API.md`: endpoints JSON.
  - `ESTRUTURA.md`: este documento.
- `sw.js`: service worker da PWA, limitado ao cache de arquivos estaticos.

## Telas e Endpoints

- `index.php`: redireciona para login ou painel.
- `login.php` / `logout.php`: autenticacao e encerramento de sessao.
- `dashboard.php`: painel principal com estoque, pacientes, acompanhamentos, integracoes, API, alertas, consumo e previsao.
- `paciente.php`: ficha assistencial, dispensacao com baixa de estoque e historico de tratamentos.
- `relatorios.php`: relatorios operacionais, consumo por periodo, reposicao, validade e exportacao CSV.
- `relatorio_pdf.php` / `relatorio_excel.php`: exportacoes para PDF e Excel.
- `central.php`: monitoramento do banco, integracoes, auditoria e backup.
- `pacientes.php`: central de pacientes.
- `paciente.php`: ficha e medicamentos do paciente.
- `paciente_novo.php` / `paciente_editar.php`: cadastro e edicao assistencial.
- `alertas.php`: central de notificacoes operacionais.
- `integracoes.php`: consulta OpenFDA e RxNorm.
- `medicamentos.php`: central de medicamentos, filtros e acoes.
- `medicamento.php`: ficha detalhada do medicamento.
- `medicamento_novo.php` / `medicamento_editar.php`: cadastro e edicao.
- `movimentacoes.php`: entrada e saida de estoque.
- `usuarios.php`, `usuario_novo.php`, `usuario_editar.php`: administracao de usuarios.
- `anvisa_lookup.php`: preenchimento auxiliar por registro ANVISA usando dados locais.
- `api/*.php`: API interna em JSON. Exige login ativo no sistema.

## API Interna

A documentacao dos endpoints esta em `docs/API.md`.

Rotas principais:

- `GET /api/index.php`
- `GET /api/catalog.php`
- `GET /api/health.php`
- `GET /api/central.php`
- `GET /api/auditoria.php`
- `GET /api/backup.php`
- `GET /api/dashboard.php`
- `GET /api/mobile.php`
- `GET /api/search.php?q=dipirona`
- `GET /api/relatorios.php`
- `GET /api/inteligencia.php`
- `GET /api/alertas.php`
- `GET /api/sugestoes.php`
- `GET /api/medicamentos.php`
- `POST /api/medicamentos.php`
- `GET /api/medicamento.php?id=1`
- `PUT /api/medicamento.php?id=1`
- `DELETE /api/medicamento.php?id=1`
- `GET /api/anvisa.php?registro=numero_confirmado`
- `GET /api/dcb.php?q=amoxicilina`
- `GET /api/usuarios.php`
- `GET /api/pacientes.php`
- `POST /api/pacientes.php`
- `GET /api/paciente.php?id=1`
- `PUT /api/paciente.php?id=1`
- `DELETE /api/paciente.php?id=1`
- `GET /api/paciente_medicamentos.php?paciente_id=1`
- `POST /api/paciente_medicamentos.php`
- `GET /api/categorias.php`
- `GET /api/fornecedores.php`
- `GET /api/integracoes.php?fonte=rxnorm&q=amoxicillin`
- `POST /api/login.php`
- `GET /api/movimentacoes.php`
- `POST /api/movimentacoes.php`

## Banco de Dados

Banco: `saude_plus`

Tabelas principais:

- `usuarios`
- `categorias`
- `fornecedores`
- `medicamentos`
- `movimentacoes_estoque`
- `alertas`
- `pacientes`
- `paciente_medicamentos`
- `unidades_farmacia`
- `configuracoes_sistema`
- `integracoes_externas`
- `api_auditoria`

As credenciais iniciais sao aleatorias e ficam fora da pasta publica em
`C:\xampp\apache\logs\saudeplus-initial-credentials.json`.
