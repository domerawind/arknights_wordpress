$ErrorActionPreference = "Stop"
$RepoRoot = Split-Path -Parent $PSScriptRoot
$ThemeDir = Join-Path $RepoRoot "arknights-terminal"
$TmpTar = Join-Path ([System.IO.Path]::GetTempPath()) "arknights-terminal-sync.tar.gz"

if (-not (Test-Path $ThemeDir)) {
    throw "Theme directory not found: $ThemeDir"
}

Push-Location $ThemeDir
try {
    tar -czf $TmpTar .
} finally {
    Pop-Location
}

scp $TmpTar ubu:/tmp/arknights-terminal-sync.tar.gz
Remove-Item $TmpTar -Force

ssh ubu 'find /home/domerawind/docker/arknights-wp-test/themes/arknights-terminal -mindepth 1 -delete && tar -xzf /tmp/arknights-terminal-sync.tar.gz -C /home/domerawind/docker/arknights-wp-test/themes/arknights-terminal && rm -f /tmp/arknights-terminal-sync.tar.gz'
Write-Host "Synced arknights-terminal to ubu staging."
