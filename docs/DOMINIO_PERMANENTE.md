# Dominio permanente

Dominio escolhido para a marca:

`saudeplusfarmacia.com.br`

Endereco recomendado para o sistema:

`https://sistema.saudeplusfarmacia.com.br`

Status em 14 de junho de 2026: ativo, publicado e validado por HTTPS.

## Etapas externas

1. Registrar `saudeplusfarmacia.com.br` no Registro.br.
2. Adicionar o dominio a uma conta Cloudflare.
3. Alterar os servidores DNS no Registro.br para:
   - `ingrid.ns.cloudflare.com`
   - `vicky.ns.cloudflare.com`
4. No painel Cloudflare, criar um Tunnel chamado `saudeplus-farmacia`.
5. Criar uma rota de aplicacao publicada:
   - Hostname: `sistema.saudeplusfarmacia.com.br`
   - Tipo: `HTTP`
   - URL: `127.0.0.1:8088`
6. Autorizar este computador com `cloudflared tunnel login`.

## Instalacao no Windows

Abra o PowerShell como administrador dentro da pasta do projeto:

```powershell
.\tools\configurar_tunel_permanente.ps1
```

Execute o comando em um PowerShell aberto como administrador. O script instala
o Apache do XAMPP como `SaudePlusApache`, configura MariaDB e Cloudflare Tunnel
para iniciarem automaticamente com o Windows e valida a origem local.

Credenciais do tunel permanecem fora da pasta publica, em `.cloudflared`, e nao
devem ser enviadas por mensagem ou publicadas no Git.
