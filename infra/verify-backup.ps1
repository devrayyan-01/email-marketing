[CmdletBinding()]
param([string]$Backup)
$ErrorActionPreference = 'Stop'
$root = (Resolve-Path (Join-Path $PSScriptRoot '..')).Path
$backupRoot = Join-Path $root 'backups'
if (!$Backup) {
    $Backup = Get-ChildItem -LiteralPath $backupRoot -Directory | Where-Object { $_.Name -match '^[0-9]{8}T[0-9]{6}Z-[a-zA-Z0-9]+$' } | Sort-Object Name -Descending | Select-Object -First 1 -ExpandProperty Name
}
if (!$Backup -or $Backup -notmatch '^[0-9]{8}T[0-9]{6}Z-[a-zA-Z0-9]+$') { throw 'No valid backup selected.' }
$directory = Join-Path $backupRoot $Backup
foreach ($file in @('SHA256SUMS','database.dump','files.tar.gz')) {
    if (!(Test-Path -LiteralPath (Join-Path $directory $file) -PathType Leaf)) { throw "Missing $file in $Backup" }
}
$dump = Get-Item -LiteralPath (Join-Path $directory 'database.dump')
$free = [IO.DriveInfo]::new([IO.Path]::GetPathRoot($root)).AvailableFreeSpace
if ($free -lt [Math]::Max(2GB, 4 * $dump.Length)) { throw 'At least 2 GB free disk space is required for verification.' }
$project = 'email-backup-verify-' + [guid]::NewGuid().ToString('N').Substring(0,12)
$statusFile = Join-Path $root '.local/backup-verification.json'
$result = [ordered]@{ backup = $Backup; checked_at_utc = [DateTime]::UtcNow.ToString('o'); success = $false; output = '' }
try {
    $ErrorActionPreference = 'Continue'
    $output = & docker compose -p $project -f (Join-Path $root 'infra/compose.verify.yaml') run --rm --no-deps verify $Backup 2>&1
    $ErrorActionPreference = 'Stop'
    $rawOutput = ($output | Out-String).Trim()
    $result.output = (($rawOutput -split "`r?`n" | Where-Object { $_ -match '^(database.dump:|files.tar.gz:|tables=|workspaces=|subscribers=|Backup checksum)' }) -join "`n")
    if ($LASTEXITCODE -ne 0) { $result.output = $rawOutput; throw "Isolated backup verification failed: $rawOutput" }
    $result.success = $true
    Write-Output $result.output
} finally {
    New-Item -ItemType Directory -Force (Split-Path $statusFile) | Out-Null
    $result | ConvertTo-Json -Depth 3 | Set-Content -LiteralPath $statusFile
}
