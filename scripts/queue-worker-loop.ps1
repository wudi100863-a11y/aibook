param(
    [int] $IdleSeconds = 1,
    [int] $MaxJobs = 10
)

$ErrorActionPreference = 'Continue'
$OutputEncoding = [System.Text.Encoding]::UTF8
[Console]::OutputEncoding = [System.Text.Encoding]::UTF8

$Root = Split-Path -Parent $PSScriptRoot
Set-Location -LiteralPath $Root

Write-Host "Queue worker loop started at $(Get-Date -Format 'yyyy-MM-dd HH:mm:ss')."

while ($true) {
    php -d max_execution_time=0 artisan queue:work --queue=default --sleep=0 --tries=1 --timeout=0 --stop-when-empty --max-jobs=$MaxJobs

    if ($LASTEXITCODE -ne 0) {
        Write-Warning "queue:work exited with code $LASTEXITCODE at $(Get-Date -Format 'yyyy-MM-dd HH:mm:ss'). Restarting after $IdleSeconds second(s)."
    }

    Start-Sleep -Seconds $IdleSeconds
}
