# Run the DB-level star test for this project.
# Usage: from repository root in PowerShell: .\tests\run_star_tests.ps1

$php = Get-Command php -ErrorAction SilentlyContinue
if (-not $php) {
    Write-Host "PHP is not available on PATH. To run the test you need PHP CLI installed." -ForegroundColor Yellow
    Write-Host "On Windows you can install PHP from https://windows.php.net/ or use WSL and run 'php' from there." -ForegroundColor Yellow
    Write-Host "Once PHP is available, run: php tests/test_star.php" -ForegroundColor Green
    exit 1
}

Write-Host "Running PHP DB-level star test..." -ForegroundColor Cyan
php.exe tests/test_star.php
$exitCode = $LASTEXITCODE
if ($exitCode -eq 0) {
    Write-Host "Test script finished. Review output above for details." -ForegroundColor Green
} else {
    Write-Host "PHP test script returned exit code $exitCode. Check errors above." -ForegroundColor Red
}
