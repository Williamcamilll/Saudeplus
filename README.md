Saúde+ Farmácia

Sistema web em PHP, SQL, JavaScript e CSS para gestao farmaceutica e assistencial,
com estoque, validade, pacientes, dispensacoes, alertas, integracoes, auditoria,
administracao de usuarios e API JSON conectada ao banco MariaDB central.

Como acessar:

1. Inicie apenas o Apache no XAMPP; o MariaDB inicia pelo servico do Windows.
2. Abra `http://localhost/saudeplus/`.
3. Em uma instalacao nova, consulte as credenciais iniciais geradas fora da
   pasta publica em `C:\xampp\apache\logs\saudeplus-initial-credentials.json`.
4. Troque a senha no primeiro acesso.

O perfil Gestor administra usuarios e infraestrutura. O Farmaceutico opera
estoque, pacientes, dispensacoes, relatorios e integracoes. O Atendente consulta
somente painel e estoque.

Estrutura atual:

- `assets/`: CSS, JavaScript e favicon.
- `api/`: portal visual da API e endpoints JSON autenticados usando o banco `saude_plus`.
- `database/`: SQL final do banco.
- `docs/`: documentacao, mapa de arquivos e API.
- `inc/`: configuracoes, funcoes compartilhadas e includes de layout.
- `*.php`: telas e endpoints principais do sistema.

Para entender a organizacao dos arquivos, consulte `docs/ESTRUTURA.md` e `docs/MAPA_ARQUIVOS.md`.

Primeira etapa implementada:

- Login com sessao e protecao CSRF.
- Painel principal com indicadores de estoque, pacientes, acompanhamentos, integracoes e API.
- Indice operacional e prioridades calculadas por validade, estoque, disponibilidade, API e integracoes.
- Central de medicamentos com busca e filtros.
- Cadastro, edicao, ficha e exclusao de medicamentos.
- Campo de uso regular no cadastro de medicamentos.
- Historico de entrada e saida de estoque.
- Preenchimento auxiliar por Registro ANVISA.
- Previsao de falta e sugestao de reposicao baseada no consumo e estoque minimo.
- Identificacao de baixo estoque, validade proxima, vencidos e controlados.
- Estrutura SQL para usuarios, medicamentos, movimentacoes e alertas.
- Banco padronizado com dados limpos de demonstracao.
- Administracao de usuarios com perfis.
- API interna para dashboard, medicamentos, detalhes e movimentacoes.
- API inteligente com saude do sistema, alertas, ranking de risco, previsao de falta, sugestao de reposicao e consulta ANVISA local.
- API com cadastro, edicao, inativacao/exclusao de medicamentos, usuarios para gestor e login por JSON.
- Identidade visual baseada em azul escuro, azul medio, verde turquesa, branco e cinza claro.

Segunda etapa implementada:

- Banco central ampliado com unidade, configuracoes, integracoes externas e auditoria da API.
- Tela `central.php` para monitorar schema, tabelas, endpoints, unidade e integracoes.
- Tela `relatorios.php` com resumo operacional por periodo.
- Indicadores de valor em estoque, saidas, validade, baixo estoque, controlados e reposicao sugerida.
- Grafico simples de consumo por medicamento e lista de ultimas movimentacoes.
- Exportacao CSV do resumo de conferencia.
- Endpoints `GET /api/central.php`, `GET /api/relatorios.php`, `GET /api/categorias.php`, `GET /api/fornecedores.php`, `GET /api/auditoria.php` e `GET /api/backup.php`.
- Modulo de pacientes com cadastro, edicao, ficha e medicamentos vinculados.
- API de pacientes e acompanhamento assistencial.
- Central de alertas e notificacoes operacionais.
- Exportacao de relatorios em PDF, Excel, CSV e JSON.
- Consulta online OpenFDA e RxNorm, alem da consulta ANVISA local.
- Backup SQL e JSON do banco central.
- Tema claro/escuro persistente e manifesto PWA instalavel.
- Navegacao lateral responsiva com estado ativo, alertas, usuario, tema e saida.
- Dashboard conectado aos modulos assistencial, banco central e auditoria da API.
- MariaDB instalado como servico automatico do Windows `SaudePlusMariaDB`.
- Dispensacao ao paciente com baixa automatica, movimentacao de saida e bloqueio de estoque insuficiente.
- Barra lateral recolhivel no desktop com preferencia persistente e menu movel deslizante.
- Interface operacional unificada para formularios, filtros, tabelas, indicadores e temas claro/escuro.

Versao 2.1:

- Busca unificada de medicamentos e pacientes com atalho `Ctrl+K`.
- Navegacao mobile com dock inferior, menu deslizante e tabelas convertidas em cartoes.
- PWA instalavel com cache restrito aos arquivos estaticos.
- Monitor de conexao com a API e o banco central.
- Endpoints `GET /api/search.php` e `GET /api/mobile.php`.
- API 2.2 com permissoes por perfil, DCB/ANVISA, metadados, links, ordenacao e paginacao padronizada.

Banco no Windows:

- O servico `SaudePlusMariaDB` inicia automaticamente com o Windows.
- O Apache ainda pode ser iniciado pelo XAMPP para servir as paginas PHP.
- Para conferir o banco, abra `services.msc` e procure por `SaudePlusMariaDB`.
