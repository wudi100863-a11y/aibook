param(
    [int] $Port = 2026,
    [int] $VitePort = 5173
)

$ErrorActionPreference = 'Stop'
$OutputEncoding = [System.Text.Encoding]::UTF8
[Console]::OutputEncoding = [System.Text.Encoding]::UTF8

$Root = Split-Path -Parent $PSScriptRoot
Set-Location -LiteralPath $Root

$LogDir = Join-Path $Root 'storage/logs'
New-Item -ItemType Directory -Force -Path $LogDir | Out-Null

function Start-LocalProcess {
    param(
        [string] $Name,
        [string] $Command,
        [string] $LogFile
    )

    $FullLogPath = Join-Path $LogDir $LogFile
    $WrappedCommand = "[Console]::OutputEncoding=[System.Text.Encoding]::UTF8; Set-Location -LiteralPath '$Root'; $Command *>> '$FullLogPath'"

    Start-Process powershell -WindowStyle Hidden -ArgumentList @(
        '-NoProfile',
        '-ExecutionPolicy',
        'Bypass',
        '-Command',
        $WrappedCommand
    )

    Write-Host "started $Name -> $FullLogPath"
}

function Test-PortInUse {
    param([int] $LocalPort)

    return [bool] (Get-NetTCPConnection -LocalPort $LocalPort -ErrorAction SilentlyContinue)
}

if (Test-PortInUse -LocalPort $Port) {
    Write-Host "skip Laravel: port $Port is already in use."
} else {
    Start-LocalProcess -Name 'Laravel 2026' -LogFile 'local-web.log' -Command "php artisan serve --host=127.0.0.1 --port=$Port"
}

if (Test-PortInUse -LocalPort $VitePort) {
    Write-Host "skip Vite: port $VitePort is already in use."
} else {
    Start-LocalProcess -Name 'Vite' -LogFile 'local-vite.log' -Command "npm run dev -- --host 127.0.0.1 --port $VitePort"
}

Start-LocalProcess -Name 'Queue Worker' -LogFile 'local-queue-worker.log' -Command "powershell -NoProfile -ExecutionPolicy Bypass -File scripts/queue-worker-loop.ps1"
Start-LocalProcess -Name 'AI Stale Guard' -LogFile 'local-ai-stale.log' -Command "while (`$true) { php artisan ai-jobs:expire-stale --minutes=10; Start-Sleep -Seconds 60 }"

Write-Host "墨境 AI local stack started."
Write-Host "Web: http://127.0.0.1:$Port"
Write-Host "Queue log: $LogDir/local-queue-worker.log"
