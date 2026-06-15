# Acesso em outros aparelhos

## Rede local

Com o computador e o celular na mesma rede, consulte o endereco atual:

```powershell
powershell -ExecutionPolicy Bypass -File .\tools\mostrar_acessos.ps1
```

O resultado inclui algo como `http://192.168.15.5/saudeplus/`. O endereco IP
pode mudar quando o computador troca de rede.

## Internet com HTTPS

O acesso permanente configurado e:

`https://sistema.saudeplusfarmacia.com.br`

Apache, MariaDB e Cloudflare Tunnel iniciam automaticamente com o Windows. O
computador ainda precisa permanecer ligado e conectado a internet.

O comando abaixo agora detecta o servico permanente e apenas valida o endereco,
sem interromper o tunel:

```powershell
powershell -ExecutionPolicy Bypass -File .\tools\iniciar_acesso_publico.ps1
```

### Tunel temporario de contingencia

Inicie um endereco temporario:

```powershell
powershell -ExecutionPolicy Bypass -File .\tools\iniciar_acesso_publico.ps1
```

O comando somente mostra uma URL `https://...trycloudflare.com` depois de validar
DNS, HTTPS, a tela de login e o bloqueio de arquivos protegidos. O computador,
Apache, MariaDB e `cloudflared` precisam permanecer ligados.

A URL atualmente ativa tambem fica registrada em:

`C:\xampp\apache\logs\saudeplus-tunnel.url`

O mesmo comando `mostrar_acessos.ps1` mostra a URL publica enquanto o processo
do tunel estiver ativo.

Em uma instalacao sem o servico permanente, encerre o acesso temporario:

```powershell
powershell -ExecutionPolicy Bypass -File .\tools\parar_acesso_publico.ps1
```

## Endereco permanente

O dominio escolhido para a marca e `saudeplusfarmacia.com.br`, com o sistema em
`sistema.saudeplusfarmacia.com.br`. As etapas e o instalador do servico do
Windows estao em `docs/DOMINIO_PERMANENTE.md`.

O projeto ja possui uma origem Apache isolada em `127.0.0.1:8088`, pronta para
esse apontamento sem publicar o restante do XAMPP.

Antes de uso real com dados pessoais, configure dominio, HTTPS permanente,
backup externo, credenciais exclusivas do banco, politica de privacidade e
controles adequados a LGPD.
