$ErrorActionPreference = "Stop"

$filePath = "lib/screens/profile_screen.dart"
$content = Get-Content $filePath -Raw

$content = $content -replace "iconColor: Colors\.[a-zA-Z]+(?:\[\d+\])?!?,", "iconColor: const Color(0xFF012D1D),"

Set-Content -Path $filePath -Value $content -NoNewline
Write-Host "Updated profile_screen.dart icons!"
