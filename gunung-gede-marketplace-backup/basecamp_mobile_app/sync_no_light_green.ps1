$ErrorActionPreference = "Stop"
$searchDir = "lib"

$replacements = @{
    # Replace light/bright greens with the primary dark theme color
    "0xFF10B981" = "0xFF012D1D"
    "0xFF059669" = "0xFF012D1D"
    "0xFF34D399" = "0xFF012D1D"
    "0xFF065F46" = "0xFF012D1D"
    
    # Replace light green backgrounds with a neutral dark/gray background
    "0xFFCCFBF1" = "0xFFF1F5F9"
    "0xFFD1FAE5" = "0xFFF1F5F9"
    "0xFFBBF7D0" = "0xFFE2E8F0"
    "0xFFF0FDF4" = "0xFFF8FAFC"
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
        Write-Host "Updated greens in: $filePath"
    }
}
Write-Host "Done removing light greens!"
