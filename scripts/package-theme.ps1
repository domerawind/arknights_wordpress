$ErrorActionPreference = "Stop"
$RepoRoot = Split-Path -Parent $PSScriptRoot
$ThemeDir = Join-Path $RepoRoot "arknights-terminal"
$DistDir = Join-Path $RepoRoot "dist"
$ZipPath = Join-Path $DistDir "arknights-terminal.zip"

if (-not (Test-Path $ThemeDir)) {
    throw "Theme directory not found: $ThemeDir"
}

New-Item -ItemType Directory -Force $DistDir | Out-Null
if (Test-Path $ZipPath) {
    Remove-Item $ZipPath -Force
}

tar -a -cf $ZipPath -C $RepoRoot --exclude=".git" --exclude=".DS_Store" --exclude="Thumbs.db" arknights-terminal
Write-Host "Packaged theme archive: $ZipPath"
