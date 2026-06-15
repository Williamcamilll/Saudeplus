$ErrorActionPreference = 'Stop'

$permanentHostname = 'sistema.saudeplusfarmacia.com.br'
$permanentService = Get-Service cloudflared -ErrorAction SilentlyContinue

if ($permanentService) {
    if ($permanentService.Status -ne 'Running') {
        throw 'O tunel permanente esta instalado, mas parado. Inicie o servico cloudflared como administrador.'
    }

    $status = & curl.exe `
        -sS `
        -o NUL `
        -w '%{http_code}' `
        --max-time 30 `
        "https://$permanentHostname/login.php"

    if ($status -ne '200') {
        throw 'O tunel permanente esta em execucao, mas a tela de login nao respondeu com HTTP 200.'
    }

    Write-Host "Acesso publico permanente: https://$permanentHostname"
    Write-Host 'Os servicos do Windows ja iniciam automaticamente.'
    return
}

$cloudflared = Get-ChildItem `
    "$env:LOCALAPPDATA\Microsoft\WinGet\Packages\Cloudflare.cloudflared*" `
    -Recurse `
    -Filter cloudflared.exe `
    -ErrorAction SilentlyContinue |
    Select-Object -First 1 -ExpandProperty FullName

if (-not $cloudflared) {
    throw 'cloudflared nao foi encontrado. Instale com: winget install Cloudflare.cloudflared'
}

$logDirectory = 'C:\xampp\apache\logs'
$outputLog = Join-Path $logDirectory 'saudeplus-tunnel.out.log'
$errorLog = Join-Path $logDirectory 'saudeplus-tunnel.err.log'
$pidFile = Join-Path $logDirectory 'saudeplus-tunnel.pid'
$urlFile = Join-Path $logDirectory 'saudeplus-tunnel.url'
$providerFile = Join-Path $logDirectory 'saudeplus-tunnel.provider'
$validationBody = Join-Path $logDirectory 'saudeplus-tunnel-check.html'

Get-Process cloudflared -ErrorAction SilentlyContinue | Stop-Process -Force
Get-Process ssh -ErrorAction SilentlyContinue | Stop-Process -Force
Remove-Item `
    -LiteralPath $outputLog, $errorLog, $pidFile, $urlFile, $providerFile, $validationBody `
    -Force `
    -ErrorAction SilentlyContinue

$publicUrl = $null
$process = $null

for ($tunnelAttempt = 1; $tunnelAttempt -le 4 -and -not $publicUrl; $tunnelAttempt++) {
    Remove-Item -LiteralPath $outputLog, $errorLog -Force -ErrorAction SilentlyContinue

    $process = Start-Process `
        -FilePath $cloudflared `
        -ArgumentList @(
            'tunnel',
            '--no-autoupdate',
            '--protocol',
            'http2',
            '--url',
            'http://127.0.0.1:8088'
        ) `
        -WindowStyle Hidden `
        -RedirectStandardOutput $outputLog `
        -RedirectStandardError $errorLog `
        -PassThru

    $candidateUrl = $null

    for ($attempt = 0; $attempt -lt 45 -and -not $candidateUrl; $attempt++) {
        Start-Sleep -Seconds 1
        $logs = (Get-Content -LiteralPath $outputLog, $errorLog -Raw -ErrorAction SilentlyContinue) -join "`n"
        $match = [regex]::Match($logs, 'https://[a-z0-9-]+\.trycloudflare\.com')

        if ($match.Success) {
            $candidateUrl = $match.Value
        }
    }

    if ($candidateUrl) {
        for ($validationAttempt = 0; $validationAttempt -lt 20 -and -not $publicUrl; $validationAttempt++) {
            try {
                $hostName = ([uri]$candidateUrl).Host
                $edgeIp = Resolve-DnsName `
                    $hostName `
                    -Server 1.1.1.1 `
                    -Type A `
                    -ErrorAction Stop |
                    Select-Object -First 1 -ExpandProperty IPAddress
                $resolveEntry = '{0}:443:{1}' -f $hostName, $edgeIp
                $loginStatus = & curl.exe `
                    -sS `
                    -L `
                    -o $validationBody `
                    -w '%{http_code}' `
                    --resolve $resolveEntry `
                    --max-time 15 `
                    "$candidateUrl/login.php"
                $protectedStatus = & curl.exe `
                    -sS `
                    -o NUL `
                    -w '%{http_code}' `
                    --resolve $resolveEntry `
                    --max-time 15 `
                    "$candidateUrl/.env"
                $loginBody = Get-Content -LiteralPath $validationBody -Raw

                if (
                    $loginStatus -eq '200' `
                    -and $loginBody -match '<input name="username"' `
                    -and $protectedStatus -eq '403'
                ) {
                    $publicUrl = $candidateUrl
                }
            } catch {
                $publicUrl = $null
            }

            if (-not $publicUrl) {
                Start-Sleep -Seconds 2
            }
        }
    }

    if (-not $publicUrl) {
        Stop-Process -Id $process.Id -Force -ErrorAction SilentlyContinue
        Start-Sleep -Seconds 2
    }
}

if (-not $publicUrl -or -not $process) {
    Remove-Item -LiteralPath $pidFile, $validationBody -Force -ErrorAction SilentlyContinue
    throw "Nenhum tunel passou na validacao HTTPS apos 4 tentativas. Consulte: $errorLog"
}

Remove-Item -LiteralPath $validationBody -Force -ErrorAction SilentlyContinue
Set-Content -LiteralPath $pidFile -Value $process.Id
Set-Content -LiteralPath $urlFile -Value $publicUrl
Set-Content -LiteralPath $providerFile -Value 'Cloudflare Quick Tunnel'

Write-Host "Acesso publico validado: $publicUrl"
Write-Host 'Mantenha este computador, Apache, MariaDB e este processo ligados.'
