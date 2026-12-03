# Inicia el proyecto y genera un link público temporal (Cloudflare quick tunnel).
# Requisitos: Laragon abierto con MySQL iniciado.
$ErrorActionPreference = 'Stop'
Set-Location $PSScriptRoot

$cloudflared = 'C:\Program Files (x86)\cloudflared\cloudflared.exe'
if (-not (Test-Path $cloudflared)) { $cloudflared = 'cloudflared' }

# Cerrar instancias anteriores
Get-Process cloudflared -ErrorAction SilentlyContinue | Stop-Process -Force
Get-NetTCPConnection -LocalPort 8000 -State Listen -ErrorAction SilentlyContinue |
    ForEach-Object { Stop-Process -Id $_.OwningProcess -Force -ErrorAction SilentlyContinue }

if (Test-Path public\hot) { Remove-Item public\hot }

Write-Host 'Iniciando servidor Laravel en el puerto 8000...'
$php = Start-Process php -ArgumentList 'artisan','serve','--host=127.0.0.1','--port=8000' -WindowStyle Hidden -PassThru

$log = Join-Path $env:TEMP 'barberia-tunnel.log'
if (Test-Path $log) { Remove-Item $log }
Write-Host 'Creando el link público...'
$tunnel = Start-Process $cloudflared -ArgumentList 'tunnel','--no-autoupdate','--url','http://127.0.0.1:8000','--logfile',$log -WindowStyle Hidden -PassThru

$url = $null
for ($i = 0; $i -lt 60 -and -not $url; $i++) {
    Start-Sleep -Seconds 1
    if (Test-Path $log) {
        $m = Select-String -Path $log -Pattern 'https://[a-z0-9-]+\.trycloudflare\.com' | Select-Object -First 1
        if ($m) { $url = $m.Matches[0].Value }
    }
}
if (-not $url) { Write-Host "No se pudo obtener el link. Revisa $log"; exit 1 }

# Actualizar APP_URL en .env (sin BOM)
$envPath = Join-Path $PSScriptRoot '.env'
$text = [IO.File]::ReadAllText($envPath) -replace '(?m)^APP_URL=.*$', "APP_URL=$url"
[IO.File]::WriteAllText($envPath, $text, (New-Object Text.UTF8Encoding $false))
php artisan config:clear | Out-Null

Write-Host ''
Write-Host '=============================================='
Write-Host " LINK PARA COMPARTIR: $url"
Write-Host '=============================================='
Write-Host 'Deja esta ventana abierta. Cierra la ventana o presiona Ctrl+C para apagar el link.'
try { Set-Clipboard $url; Write-Host '(El link ya quedó copiado al portapapeles)' } catch {}

try { Wait-Process -Id $tunnel.Id }
finally {
    Stop-Process -Id $tunnel.Id -Force -ErrorAction SilentlyContinue
    Stop-Process -Id $php.Id -Force -ErrorAction SilentlyContinue
}
