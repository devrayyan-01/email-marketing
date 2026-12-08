[CmdletBinding()]
param([switch]$PrepareOnly)

$ErrorActionPreference = 'Stop'
Set-Location (Join-Path $PSScriptRoot '..')
function New-LocalSecret {
    $bytes = New-Object byte[] 32
    $rng = [Security.Cryptography.RandomNumberGenerator]::Create()
    try { $rng.GetBytes($bytes) } finally { $rng.Dispose() }
    [Convert]::ToBase64String($bytes)
}

New-Item -ItemType Directory -Force .local, backups | Out-Null
if (!(Test-Path .env)) {
    $settings = @(
        'APP_NAME=SendPortal', 'APP_ENV=production', 'APP_DEBUG=false',
        'APP_URL=https://localhost:8443', 'HTTPS_PORT=8443',
        ('APP_KEY=base64:' + (New-LocalSecret)), 'LOG_CHANNEL=stderr',
        'DB_CONNECTION=pgsql', 'DB_HOST=db', 'DB_PORT=5432',
        'DB_DATABASE=sendportal', 'DB_USERNAME=sendportal', ('DB_PASSWORD=' + (New-LocalSecret)),
        'SESSION_SECURE_COOKIE=true', 'QUEUE_CONNECTION=database', 'MAIL_MAILER=log',
        'SENDPORTAL_REGISTER=false', 'SENDPORTAL_PASSWORD_RESET=false',
        'BROADCAST_DRIVER=reverb', 'REVERB_HOST=127.0.0.1', 'REVERB_PORT=8080',
        'REVERB_SCHEME=http', 'REVERB_APP_ID=local-campaigns',
        ('REVERB_APP_KEY=' + [guid]::NewGuid().ToString('N')), ('REVERB_APP_SECRET=' + (New-LocalSecret))
    )
    [IO.File]::WriteAllLines((Join-Path $PWD '.env'), $settings)
}
if (!(Select-String -Quiet -LiteralPath .env -Pattern '^OUTREACH_WEBHOOK_SECRET=')) {
    [IO.File]::AppendAllText((Join-Path $PWD '.env'), [Environment]::NewLine + 'OUTREACH_WEBHOOK_SECRET=' + (New-LocalSecret) + [Environment]::NewLine)
}
if (!(Test-Path .local/owner-password)) {
    [IO.File]::WriteAllText((Join-Path $PWD '.local/owner-password'), (New-LocalSecret))
}
if ($PrepareOnly) { return }
docker compose up --build -d --wait --remove-orphans
if ($LASTEXITCODE) { throw 'Compose startup failed.' }
foreach ($attempt in 1..30) {
    docker compose exec -T frontend test -s /data/caddy/pki/authorities/local/root.crt
    if (!$LASTEXITCODE) { break }
    Start-Sleep 1
}
docker compose cp frontend:/data/caddy/pki/authorities/local/root.crt .local/root.crt
if ($LASTEXITCODE) { throw 'Could not export the public local CA certificate.' }
