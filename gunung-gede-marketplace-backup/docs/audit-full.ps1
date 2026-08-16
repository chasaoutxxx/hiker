# Audit Script — Gede Booking Web App (PowerShell)
# Jalankan: powershell -ExecutionPolicy Bypass -File docs/audit-full.ps1

$root = "D:\Project\Gunung Gede\gunung-gede-marketplace"
Set-Location $root

Write-Host "=== 1. PHP SYNTAX CHECK ===" -ForegroundColor Cyan
Get-ChildItem app/Http/Controllers -Recurse -Filter "*.php" | ForEach-Object { php -l $_.FullName } 2>&1 | Where-Object { $_ -notmatch "No syntax" }
Get-ChildItem app/Domain -Recurse -Filter "*.php" | ForEach-Object { php -l $_.FullName } 2>&1 | Where-Object { $_ -notmatch "No syntax" }
php -l routes/web.php 2>&1
Write-Host ""

Write-Host "=== 2. ORPHANED CONTROLLERS ===" -ForegroundColor Cyan
$routes = Get-Content routes/web.php -Raw
Get-ChildItem app/Http/Controllers -Recurse -Filter "*.php" | Where-Object { $_.FullName -notmatch "\\Api\\" } | ForEach-Object {
    $name = $_.FullName.Replace("$root\app\Http\Controllers\", "").Replace(".php", "").Replace("\", "\\")
    if ($routes -notmatch [regex]::Escape($name)) {
        Write-Host "  NO ROUTE: $_" -ForegroundColor Yellow
    }
}
Write-Host ""

Write-Host "=== 3. ORPHANED VIEWS ===" -ForegroundColor Cyan
$controllerFiles = Get-ChildItem app/Http/Controllers -Recurse -Filter "*.php"
$routeFiles = Get-ChildItem routes -Filter "*.php"
Get-ChildItem resources/views -Recurse -Filter "*.blade.php" | Where-Object { $_.FullName -notmatch "\\vendor\\" -and $_.FullName -notmatch "\\errors\\" } | ForEach-Object {
    $viewName = $_.FullName.Replace("$root\resources\views\", "").Replace(".blade.php", "").Replace("\", ".")
    $found = $false
    foreach ($cf in $controllerFiles) {
        $content = Get-Content $cf.FullName -Raw
        if ($content -match [regex]::Escape($viewName)) { $found = $true; break }
    }
    if (-not $found) {
        foreach ($rf in $routeFiles) {
            $content = Get-Content $rf.FullName -Raw
            if ($content -match [regex]::Escape($viewName)) { $found = $true; break }
        }
    }
    if (-not $found) {
        Write-Host "  NO REFERENCE: $viewName" -ForegroundColor Yellow
    }
}
Write-Host ""

Write-Host "=== 4. DUPLICATE ROUTE NAMES ===" -ForegroundColor Cyan
$routeNames = Select-String -Path routes/web.php -Pattern "\->name\('[^']*'\)" | ForEach-Object { $_.Matches.Value -replace "->name\('|'\)", "" }
$routeNames | Group-Object | Where-Object { $_.Count -gt 1 } | ForEach-Object { Write-Host "  DUPLICATE: $($_.Name)" -ForegroundColor Red }
Write-Host ""

Write-Host "=== 5. ROUTE PARAM {id} (booking harus UUID) ===" -ForegroundColor Cyan
Select-String -Path routes/web.php -Pattern "\{id\}" | ForEach-Object { Write-Host "  $($_.FileName):$($_.LineNumber) $($_.Line.Trim())" -ForegroundColor Yellow }
Write-Host ""

Write-Host "=== 6. RAW {!! !!} DI BLADE (XSS risk) ===" -ForegroundColor Cyan
Select-String -Path resources/views -Recurse -Include "*.blade.php" -Pattern "{!!" | Where-Object { $_.Line -notmatch "session\(" } | ForEach-Object { Write-Host "  $($_.FileName):$($_.LineNumber) $($_.Line.Trim())" -ForegroundColor Red }
Write-Host ""

Write-Host "=== 7. MODEL TANPA fillable/guarded ===" -ForegroundColor Cyan
Get-ChildItem app/Domain -Recurse -Filter "*.php" | ForEach-Object {
    $content = Get-Content $_.FullName -Raw
    if ($content -match "class \w+ extends (Model|Authenticatable)") {
        if ($content -notmatch "fillable|guarded") {
            Write-Host "  MISSING: $_" -ForegroundColor Yellow
        }
    }
}
Write-Host ""

Write-Host "=== 8. dd()/dump() DI PRODUCTION CODE ===" -ForegroundColor Cyan
Select-String -Path app -Recurse -Include "*.php" -Pattern "\bdd\(|\bdump\(" | Where-Object { $_.FileName -notmatch "tests" } | ForEach-Object { Write-Host "  $($_.FileName):$($_.LineNumber) $($_.Line.Trim())" -ForegroundColor Red }
Write-Host ""

Write-Host "=== 9. FORM ACTION PAKE route() YANG GA TERDAFTAR ===" -ForegroundColor Cyan
$definedRoutes = Select-String -Path routes/web.php -Pattern "\->name\('([^']+)'\)" | ForEach-Object { $_.Matches.Groups[1].Value }
$usedRoutes = Select-String -Path resources/views -Recurse -Include "*.blade.php" -Pattern "route\('([^']+)'" | ForEach-Object { $_.Matches.Groups[1].Value } | Sort-Object -Unique
$usedRoutes | Where-Object { $_ -notin $definedRoutes } | ForEach-Object { Write-Host "  UNDEFINED: $_" -ForegroundColor Red }
Write-Host ""

Write-Host "=== SELESAI ===" -ForegroundColor Green
