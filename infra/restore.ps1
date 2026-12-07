[CmdletBinding()]
param(
    [Parameter(Mandatory)][ValidatePattern('^[0-9]{8}T[0-9]{6}Z-[a-zA-Z0-9]+$')][string]$Backup,
    [ValidateRange(1,65535)][int]$Port = 18443
)
$ErrorActionPreference = 'Stop'
Set-Location (Join-Path $PSScriptRoot '..')
if (!(Test-Path "backups/$Backup/SHA256SUMS")) { throw 'Backup manifest is missing.' }
$project = 'email-marketing-recovery-' + [guid]::NewGuid().ToString('N').Substring(0,12)
$previousPort = $env:HTTPS_PORT
try {
    $env:HTTPS_PORT = "$Port"
    Write-Output "Recovery project $project"
    docker compose -p $project up -d --wait db
    if ($LASTEXITCODE) { throw 'Could not start the recovery database.' }
    docker compose -p $project run --rm --no-deps restore $Backup
    if ($LASTEXITCODE) { throw 'Restore failed.' }
    docker compose -p $project up -d --wait gateway worker scheduler
    if ($LASTEXITCODE) { throw 'Recovery startup failed.' }
    docker compose -p $project cp gateway:/data/caddy/pki/authorities/local/root.crt ".local/$project.crt"
    if ($LASTEXITCODE) { throw 'Recovery certificate export failed.' }
    Write-Output "Restored installation at https://localhost:$Port"
} finally { $env:HTTPS_PORT = $previousPort }
