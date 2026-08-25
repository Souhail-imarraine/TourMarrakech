# Dumps the development database to storage/backups/ and keeps the 10 most recent files.
#
# There is no binary logging on this MySQL install, so a dump is the only thing standing
# between a corrupted data directory and starting over from the seeders.
#
#   powershell -File scripts\backup-db.ps1

$ErrorActionPreference = "Stop"

$root = Split-Path -Parent $PSScriptRoot
$dump = "C:\xampp\mysql\bin\mysqldump.exe"

if (-not (Test-Path $dump)) { throw "mysqldump not found at $dump" }

# Read connection details from .env so this never drifts from the app's own config.
$envValues = @{}
foreach ($line in Get-Content (Join-Path $root ".env")) {
    if ($line -match '^\s*(DB_[A-Z_]+)\s*=\s*(.*?)\s*$') {
        $envValues[$Matches[1]] = $Matches[2].Trim('"')
    }
}

$database = $envValues["DB_DATABASE"]
$outDir = Join-Path $root "storage\backups"
New-Item -ItemType Directory -Force -Path $outDir | Out-Null
$out = Join-Path $outDir "$database-$(Get-Date -Format 'yyyy-MM-dd_HHmmss').sql"

$args = @(
    "--host=$($envValues['DB_HOST'])",
    "--port=$($envValues['DB_PORT'])",
    "--user=$($envValues['DB_USERNAME'])",
    "--single-transaction",     # consistent snapshot without locking the site
    "--routines",
    "--events",
    $database
)
if ($envValues["DB_PASSWORD"]) { $args += "--password=$($envValues['DB_PASSWORD'])" }

& $dump @args | Out-File -FilePath $out -Encoding utf8
if ($LASTEXITCODE -ne 0) { throw "mysqldump failed with exit code $LASTEXITCODE" }

$size = [math]::Round((Get-Item $out).Length / 1KB, 1)
Write-Output "backed up $database -> $out ($size KB)"

# Prune, newest 10 kept.
Get-ChildItem $outDir -Filter "$database-*.sql" |
    Sort-Object LastWriteTime -Descending |
    Select-Object -Skip 10 |
    Remove-Item -Force
