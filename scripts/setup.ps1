<#
.SYNOPSIS
First-time setup for the SecureScope development environment (Windows).

.DESCRIPTION
Creates .env from .env.example and generates APP_KEY, DB_PASSWORD,
REDIS_PASSWORD and POSTGRES_PASSWORD when they are empty. Values that are
already set are never overwritten. Safe to run again.

.EXAMPLE
powershell -ExecutionPolicy Bypass -File scripts/setup.ps1
#>
[CmdletBinding()]
param()

$ErrorActionPreference = 'Stop'
Set-StrictMode -Version Latest

$root = Split-Path -Parent $PSScriptRoot
$envFile = Join-Path $root '.env'
$exampleFile = Join-Path $root '.env.example'

if (-not (Test-Path -LiteralPath $envFile)) {
    Copy-Item -LiteralPath $exampleFile -Destination $envFile
    Write-Host 'Created .env from .env.example'
}

function Get-RandomBytes([int] $Count) {
    $bytes = New-Object byte[] $Count
    $rng = [System.Security.Cryptography.RandomNumberGenerator]::Create()
    try { $rng.GetBytes($bytes) } finally { $rng.Dispose() }
    return , $bytes
}

function Get-RandomHex([int] $Count) {
    return -join ((Get-RandomBytes $Count) | ForEach-Object { $_.ToString('x2') })
}

$lines = New-Object System.Collections.Generic.List[string]
foreach ($line in [System.IO.File]::ReadAllLines($envFile)) { $lines.Add($line) }

function Set-ValueIfEmpty([string] $Key, [string] $Value) {
    $prefix = "$Key="
    for ($i = 0; $i -lt $lines.Count; $i++) {
        if ($lines[$i].StartsWith($prefix)) {
            if ($lines[$i].Substring($prefix.Length).Trim() -ne '') { return }
            $lines[$i] = "$prefix$Value"
            Write-Host "Generated $Key"
            return
        }
    }
    $lines.Add("$prefix$Value")
    Write-Host "Generated $Key"
}

Set-ValueIfEmpty 'APP_KEY' ('base64:' + [Convert]::ToBase64String((Get-RandomBytes 32)))
Set-ValueIfEmpty 'DB_PASSWORD' (Get-RandomHex 24)
Set-ValueIfEmpty 'REDIS_PASSWORD' (Get-RandomHex 24)
Set-ValueIfEmpty 'POSTGRES_PASSWORD' (Get-RandomHex 24)

# Write UTF-8 without a BOM and with LF line endings, which Docker Compose expects.
$utf8NoBom = New-Object System.Text.UTF8Encoding $false
[System.IO.File]::WriteAllText($envFile, (($lines -join "`n") + "`n"), $utf8NoBom)

$port = '8088'
foreach ($line in $lines) {
    if ($line.StartsWith('APP_PORT=') -and $line.Length -gt 9) { $port = $line.Substring(9).Trim() }
}

Write-Host ''
Write-Host 'Next: docker compose up -d --build'
Write-Host "Then open http://localhost:$port (the first start takes a few minutes)."
