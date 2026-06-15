$pidFile = 'C:\xampp\apache\logs\saudeplus-tunnel.pid'
$urlFile = 'C:\xampp\apache\logs\saudeplus-tunnel.url'
$providerFile = 'C:\xampp\apache\logs\saudeplus-tunnel.provider'
$permanentService = Get-Service cloudflared -ErrorAction SilentlyContinue

if ($permanentService) {
    Remove-Item `
        -LiteralPath $pidFile, $urlFile, $providerFile `
        -Force `
        -ErrorAction SilentlyContinue
    Write-Output 'O tunel permanente foi preservado. Para desliga-lo, pare o servico cloudflared como administrador.'
    return
}

if (Test-Path -LiteralPath $pidFile) {
    $processId = [int](Get-Content -LiteralPath $pidFile -Raw)
    Stop-Process -Id $processId -Force -ErrorAction SilentlyContinue
}

Get-Process ssh -ErrorAction SilentlyContinue | Stop-Process -Force
Remove-Item `
    -LiteralPath $pidFile, $urlFile, $providerFile `
    -Force `
    -ErrorAction SilentlyContinue
Write-Output 'Acesso publico temporario encerrado.'
