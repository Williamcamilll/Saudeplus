param(
    [string]$Hostname = 'sistema.saudeplusfarmacia.com.br'
)

$ErrorActionPreference = 'Stop'

$identity = [Security.Principal.WindowsIdentity]::GetCurrent()
$principal = [Security.Principal.WindowsPrincipal]::new($identity)

if (-not $principal.IsInRole([Security.Principal.WindowsBuiltInRole]::Administrator)) {
    throw 'Execute este script em um PowerShell aberto como administrador.'
}

$tunnelId = '0aa1363a-1dd4-4a54-a207-14f9d9954bcb'
$sourceCredentials = Join-Path $env:USERPROFILE ".cloudflared\$tunnelId.json"
$sourceCloudflared = Get-ChildItem `
    "$env:LOCALAPPDATA\Microsoft\WinGet\Packages\Cloudflare.cloudflared*" `
    -Recurse `
    -Filter cloudflared.exe `
    -ErrorAction SilentlyContinue |
    Select-Object -First 1 -ExpandProperty FullName

if (-not $sourceCloudflared) {
    throw 'cloudflared nao foi encontrado.'
}

if (-not (Test-Path -LiteralPath $sourceCredentials)) {
    throw 'As credenciais do tunel saudeplus-farmacia nao foram encontradas.'
}

$cloudflaredDirectory = 'C:\Cloudflared\bin'
$cloudflaredExecutable = Join-Path $cloudflaredDirectory 'cloudflared.exe'
$serviceProfile = 'C:\Windows\System32\config\systemprofile\.cloudflared'
$serviceCredentials = Join-Path $serviceProfile "$tunnelId.json"
$serviceConfig = Join-Path $serviceProfile 'config.yml'

New-Item -ItemType Directory -Path $cloudflaredDirectory -Force | Out-Null
New-Item -ItemType Directory -Path $serviceProfile -Force | Out-Null
Copy-Item -LiteralPath $sourceCloudflared -Destination $cloudflaredExecutable -Force
Copy-Item -LiteralPath $sourceCredentials -Destination $serviceCredentials -Force

@"
tunnel: $tunnelId
credentials-file: C:/Windows/System32/config/systemprofile/.cloudflared/$tunnelId.json

ingress:
  - hostname: $Hostname
    service: http://127.0.0.1:8088
  - service: http_status:404
"@ | Set-Content -LiteralPath $serviceConfig -Encoding ASCII

& $cloudflaredExecutable --config $serviceConfig tunnel ingress validate

if ($LASTEXITCODE -ne 0) {
    throw 'A configuracao do Cloudflare Tunnel e invalida.'
}

Get-Process cloudflared -ErrorAction SilentlyContinue | Stop-Process -Force

$existingCloudflaredService = Get-Service cloudflared -ErrorAction SilentlyContinue

if ($existingCloudflaredService) {
    Stop-Service cloudflared -Force -ErrorAction SilentlyContinue
    & sc.exe delete cloudflared | Out-Host
    Start-Sleep -Seconds 3
}

$cloudflaredCommand = '"{0}" --no-autoupdate --config "{1}" tunnel run' -f `
    $cloudflaredExecutable, `
    $serviceConfig
New-Service `
    -Name cloudflared `
    -BinaryPathName $cloudflaredCommand `
    -DisplayName 'Cloudflared SaudePlus' `
    -Description 'Tunel permanente do sistema Saude+ Farmacia.' `
    -StartupType Automatic |
    Out-Null

$apacheExecutable = 'C:\xampp\apache\bin\httpd.exe'
$apacheConfig = 'C:\xampp\apache\conf\httpd.conf'

& $apacheExecutable -t -f $apacheConfig

if ($LASTEXITCODE -ne 0) {
    throw 'A configuracao do Apache e invalida.'
}

$apacheService = Get-Service SaudePlusApache -ErrorAction SilentlyContinue

if (-not $apacheService) {
    & $apacheExecutable -k install -n SaudePlusApache -f $apacheConfig | Out-Host

    if ($LASTEXITCODE -ne 0) {
        throw 'Nao foi possivel instalar o Apache como servico.'
    }
}

Set-Service -Name SaudePlusApache -StartupType Automatic
Set-Service -Name SaudePlusMariaDB -StartupType Automatic
$apacheService = Get-Service SaudePlusApache

Stop-Service SaudePlusApache -Force -ErrorAction SilentlyContinue
Get-Process httpd -ErrorAction SilentlyContinue | Stop-Process -Force
Start-Sleep -Seconds 2
Start-Service SaudePlusApache

Start-Service SaudePlusMariaDB
Start-Service cloudflared
Start-Sleep -Seconds 8

$localStatus = & curl.exe `
    -sS `
    -o NUL `
    -w '%{http_code}' `
    --max-time 20 `
    'http://127.0.0.1:8088/login.php'

Write-Host ''
Write-Host 'Servicos permanentes configurados:'
Get-Service SaudePlusApache, SaudePlusMariaDB, cloudflared |
    Select-Object Name, Status, StartType |
    Format-Table -AutoSize
Write-Host "Origem local: HTTP $localStatus"
Write-Host "Endereco permanente: https://$Hostname"
Write-Host ''
Write-Host 'A janela pode ser fechada.'
Read-Host 'Pressione Enter para sair'
