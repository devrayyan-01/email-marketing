[CmdletBinding()]
param([ValidateRange(0,23)][int]$Hour = 3)
$ErrorActionPreference = 'Stop'
$script = (Resolve-Path (Join-Path $PSScriptRoot 'verify-backup.ps1')).Path
$action = New-ScheduledTaskAction -Execute 'powershell.exe' -Argument ('-NoProfile -NonInteractive -ExecutionPolicy Bypass -File "{0}"' -f $script)
$trigger = New-ScheduledTaskTrigger -Daily -At ([datetime]::Today.AddHours($Hour))
$principal = New-ScheduledTaskPrincipal -UserId ([Security.Principal.WindowsIdentity]::GetCurrent().Name) -LogonType Interactive -RunLevel Limited
Register-ScheduledTask -TaskName 'EmailMarketingBackupVerify' -Description 'Daily isolated restore rehearsal of the latest Email Marketing backup; writes .local/backup-verification.json' -Action $action -Trigger $trigger -Principal $principal -Force | Out-Null
Write-Output "Daily backup verification scheduled for $($Hour.ToString('00')):00 local time while this user is signed in."
