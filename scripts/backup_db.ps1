# Backup DB script for Windows PowerShell
# Prompts for DB credentials and runs mysqldump with a timestamped filename.
# WARNING: This script will call mysqldump which will prompt for your DB password.

param(
    [string]$DbUser = $(Read-Host "Enter DB user (e.g. root)"),
    [string]$DbName = $(Read-Host "Enter database name"),
    [string]$OutDir = $(Read-Host "Output directory for backups (default: current folder)" -Default (Get-Location))
)

if (-not (Get-Command mysqldump -ErrorAction SilentlyContinue)) {
    Write-Error "mysqldump not found in PATH. Please install MySQL client tools or add mysqldump.exe to PATH."
    exit 1
}

$ts = Get-Date -Format yyyyMMdd_HHmmss
$filename = "db_backup_${DbName}_$ts.sql"
$fullpath = Join-Path -Path $OutDir -ChildPath $filename

Write-Output "Creating backup for database '$DbName' as file: $fullpath"

# Run mysqldump; the -p flag will make mysqldump prompt for the password interactively.
$cmd = "mysqldump -u $DbUser -p $DbName > `"$fullpath`""

Write-Output "Running: $cmd"

# Use cmd.exe to run the redirection safely from PowerShell
cmd /c $cmd

if ($LASTEXITCODE -eq 0) {
    Write-Output "Backup completed successfully: $fullpath"
} else {
    Write-Error "Backup failed. Exit code: $LASTEXITCODE"
}
