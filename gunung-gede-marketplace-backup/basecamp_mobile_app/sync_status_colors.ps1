$ErrorActionPreference = "Stop"
$searchDir = "lib"

$replacements = @{
    # Pending / Verification (Sky Blue)
    "0xFFD97706" = "0xFF0EA5E9"
    "0xFFF59E0B" = "0xFF0EA5E9"
    "0xFFFEF3C7" = "0xFFE0F2FE"
    "0xFF7C3AED" = "0xFF0EA5E9"
    "0xFFE9D5FF" = "0xFFE0F2FE"
    "0xFFF3E8FF" = "0xFFE0F2FE"
    
    # Active / Confirmed (Fresh Green)
    "0xFF059669" = "0xFF10B981"
    "0xFF34D399" = "0xFF10B981"
    "0xFFD1FAE5" = "0xFFCCFBF1"
    
    # Completed (Teal)
    "0xFF2563EB" = "0xFF0D9488"
    "0xFFDBEAFE" = "0xFFCCFBF1"
    
    # Cancelled / Error (Red)
    "0xFFDC2626" = "0xFFEF4444"
    "0xFFF87171" = "0xFFEF4444"
    "0xFFE63946" = "0xFFEF4444"
}

Get-ChildItem -Path $searchDir -Filter "*.dart" -Recurse | ForEach-Object {
    $filePath = $_.FullName
    $content = Get-Content $filePath -Raw

    $modified = $false

    foreach ($key in $replacements.Keys) {
        if ($content -match $key) {
            $content = $content -replace $key, $replacements[$key]
            $modified = $true
        }
    }

    if ($modified) {
        Set-Content -Path $filePath -Value $content -NoNewline
        Write-Host "Updated colors in: $filePath"
    }
}
Write-Host "Done status color sync!"
