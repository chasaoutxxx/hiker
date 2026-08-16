$ErrorActionPreference = "Stop"
$searchDir = "lib"

Get-ChildItem -Path $searchDir -Filter "*.dart" -Recurse | ForEach-Object {
    $filePath = $_.FullName
    $content = Get-Content $filePath -Raw

    $modified = $false

    # Replace GoogleFonts.inter -> GoogleFonts.hankenGrotesk
    if ($content -match "GoogleFonts\.inter") {
        $content = $content -replace "GoogleFonts\.inter\(", "GoogleFonts.hankenGrotesk("
        $content = $content -replace "GoogleFonts\.interTextTheme\(", "GoogleFonts.hankenGroteskTextTheme("
        $modified = $true
    }

    # Replace BorderRadius.circular(X) with BorderRadius.zero, where X != 100, 50, 40
    # The regex looks for \bBorderRadius\.circular\((\d+)\)
    # We use a MatchEvaluator equivalent in PowerShell:
    $regex = [regex]::new('\bBorderRadius\.circular\((\d+)\)')
    if ($regex.IsMatch($content)) {
        $content = $regex.Replace($content, {
            param($match)
            $num = [int]$match.Groups[1].Value
            if ($num -eq 100 -or $num -eq 50 -or $num -eq 40) {
                return $match.Value
            } else {
                return "BorderRadius.zero"
            }
        })
        $modified = $true
    }

    if ($modified) {
        Set-Content -Path $filePath -Value $content -NoNewline
        Write-Host "Updated: $filePath"
    }
}
Write-Host "Done theme sync replacements!"
