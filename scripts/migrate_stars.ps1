#!/usr/bin/env pwsh
# migrate_stars.ps1 - clean single-version script
# Usage: .\scripts\migrate_stars.ps1 -DbHost <host> -DbName <db> -DbUser <user> -DbPass <pass> -BackupDir <dir> [-RunAlter]
#!/usr/bin/env pwsh
# migrate_stars.ps1 - minimal clean script
# Usage: .\scripts\migrate_stars.ps1 -DbHost <host> -DbName <db> -DbUser <user> -DbPass <pass> -BackupDir <dir> [-RunAlter]
#!/usr/bin/env pwsh
# migrate_stars.ps1 - final clean script
param(
    [Parameter(Mandatory=$true)] [string] $DbHost,
    [Parameter(Mandatory=$true)] [string] $DbName,
    [Parameter(Mandatory=$true)] [string] $DbUser,
    [Parameter(Mandatory=$true)] [string] $DbPass,
    [string] $BackupDir = '.\\db_backups',
    [switch] $RunAlter
)

function Info($m) { Write-Host "[info] $m" }
#!/usr/bin/env pwsh
# migrate_stars.ps1 - final clean script
# Usage: .\scripts\migrate_stars.ps1 -DbHost <host> -DbName <db> -DbUser <user> -DbPass <pass> -BackupDir <dir> [-RunAlter]
param(
    [Parameter(Mandatory=$true)] [string] $DbHost,
    [Parameter(Mandatory=$true)] [string] $DbName,
    [Parameter(Mandatory=$true)] [string] $DbUser,
    [Parameter(Mandatory=$true)] [string] $DbPass,
    [string] $BackupDir = '.\\db_backups',
    [switch] $RunAlter
)

function Info($m) { Write-Host "[info] $m" }
function Warn($m) { Write-Warning "[warn] $m" }

if (-not (Test-Path $BackupDir)) { New-Item -ItemType Directory -Path $BackupDir | Out-Null }

$ts = (Get-Date).ToString('yyyyMMdd_HHmmss')
$dump = Join-Path $BackupDir ($DbName + '_backup_' + $ts + '.sql')
Info ("Backup path: $dump")

# Try mysqldump
try { $md = (Get-Command mysqldump -ErrorAction Stop).Source } catch { $md = $null }
if ($md) {
    Info 'Running mysqldump...'
    & $md -h $DbHost -u $DbUser "-p$DbPass" $DbName 2>&1 | Out-File -Encoding UTF8 -FilePath $dump -Force
    if ($LASTEXITCODE -ne 0) { Warn ("mysqldump exited with code $LASTEXITCODE") } else { Info ("Backup written to $dump") }
} else { Warn 'mysqldump not found. Skipping automatic backup.' }

# Try mysql client
try { $mysql = (Get-Command mysql -ErrorAction Stop).Source } catch { $mysql = $null }

$checkSql = "SELECT COUNT(*) AS mismatches FROM stars WHERE repository_id <> repo_id; SELECT id, user_id, repository_id, repo_id FROM stars WHERE repository_id <> repo_id LIMIT 20; SHOW CREATE TABLE stars;"
if ($mysql) {
    Info 'Running schema checks...'
    & $mysql -h $DbHost -u $DbUser "-p$DbPass" -D $DbName -e $checkSql
} else { Warn 'mysql client not found. Run migrations/fix_stars_table.sql manually.' }

if ($RunAlter) {
    if (-not $mysql) { Warn 'mysql client not available; cannot apply ALTER.'; exit 1 }
    Info 'Applying ALTER: DROP COLUMN repo_id'
    & $mysql -h $DbHost -u $DbUser "-p$DbPass" -D $DbName -e "ALTER TABLE stars DROP COLUMN repo_id;"
    if ($LASTEXITCODE -ne 0) { Warn ("ALTER finished with code $LASTEXITCODE"); exit 2 } else { Info 'ALTER completed.' }
} else { Info 'Dry run finished. No schema changes applied. Re-run with -RunAlter to apply.' }

