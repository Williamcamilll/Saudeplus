$localIp = Get-NetIPAddress -AddressFamily IPv4 |
    Where-Object {
        $_.IPAddress -notlike '127.*' `
            -and $_.PrefixOrigin -ne 'WellKnown' `
            -and $_.InterfaceAlias -notmatch 'Loopback|vEthernet'
    } |
    Select-Object -First 1 -ExpandProperty IPAddress

Write-Output 'Computador: http://localhost/saudeplus/'

if ($localIp) {
    Write-Output "Rede local: http://$localIp/saudeplus/"
}

$publicUrlFile = 'C:\xampp\apache\logs\saudeplus-tunnel.url'
$publicPidFile = 'C:\xampp\apache\logs\saudeplus-tunnel.pid'
$permanentHostname = 'sistema.saudeplusfarmacia.com.br'
$cloudflaredService = Get-Service cloudflared -ErrorAction SilentlyContinue

if ($cloudflaredService -and $cloudflaredService.Status -eq 'Running') {
    try {
        Resolve-DnsName $permanentHostname -Type A -Server 1.1.1.1 -ErrorAction Stop |
            Out-Null
        Write-Output "Internet permanente: https://$permanentHostname"
    } catch {
        Write-Output "Internet permanente: aguardando DNS de $permanentHostname"
    }
}

if (
    (Test-Path -LiteralPath $publicUrlFile) `
    -and (Test-Path -LiteralPath $publicPidFile)
) {
    $publicUrl = (Get-Content -LiteralPath $publicUrlFile -Raw).Trim()
    $processId = [int](Get-Content -LiteralPath $publicPidFile -Raw)

    if (Get-Process -Id $processId -ErrorAction SilentlyContinue) {
        Write-Output "Internet temporaria: $publicUrl"
    }
}
