param(
    [Parameter(Mandatory = $true)][string]$BackupZip,
    [string]$OutputRoot = 'C:\Users\bram\.codex\artifacts\stockopname-hostinger'
)
$ErrorActionPreference = 'Stop'
Add-Type -AssemblyName System.IO.Compression.FileSystem
$projectRoot = Split-Path -Parent $PSScriptRoot
$sourceRoot = [System.IO.Path]::GetFullPath((Join-Path $projectRoot 'application'))
$stamp = Get-Date -Format 'yyyyMMdd_HHmmss'
$releaseDir = Join-Path $OutputRoot $stamp
[System.IO.Directory]::CreateDirectory($releaseDir) | Out-Null
$backupPath = Join-Path $releaseDir ('application_before_' + $stamp + '.zip')
Copy-Item -LiteralPath $BackupZip -Destination $backupPath
$archivePath = Join-Path $releaseDir ('application_release_' + $stamp + '.zip')
$archive = [System.IO.Compression.ZipFile]::Open($archivePath, 'Create')
$manifest = @()
$skipped = @()
try {
    foreach ($file in Get-ChildItem -LiteralPath $sourceRoot -Recurse -File -Force) {
        $relative = $file.FullName.Substring($sourceRoot.Length + 1).Replace('\', '/')
        # Merge application code only. Hosting configuration, runtime data and backups stay on server.
        if (($relative.StartsWith('config/') -and $relative -ne 'config/routes.php') -or
            $relative -match '^(cache|logs|backup_kode_barang)/' -or
            $relative -match '\.(zip|gz|sql|bak|log)$' -or $relative -match '(^|/)\.env($|\.)') {
            $skipped += $relative
            continue
        }
        if ($file.Extension -eq '.php') {
            $lint = & 'C:\xampp\php\php.exe' -l $file.FullName 2>&1
            if ($LASTEXITCODE -ne 0) { throw "PHP lint failed: $relative`n$lint" }
        }
        [System.IO.Compression.ZipFileExtensions]::CreateEntryFromFile($archive, $file.FullName, $relative, 'Optimal') | Out-Null
        $manifest += [pscustomobject]@{path = $relative; bytes = $file.Length; sha256 = (Get-FileHash -LiteralPath $file.FullName -Algorithm SHA256).Hash}
    }
} finally { $archive.Dispose() }
$old = [System.IO.Compression.ZipFile]::OpenRead($backupPath)
$changed = @(); $added = @(); $same = 0
try {
    if (-not $old.GetEntry('application/config/database.php')) { throw 'Backup does not contain application/config/database.php.' }
    foreach ($item in $manifest) {
        $entry = $old.GetEntry('application/' + $item.path)
        if (-not $entry) { $added += $item.path; continue }
        $stream = $entry.Open(); $hash = [System.Security.Cryptography.SHA256]::Create()
        try { $digest = [BitConverter]::ToString($hash.ComputeHash($stream)).Replace('-', '') }
        finally { $stream.Dispose(); $hash.Dispose() }
        if ($digest -eq $item.sha256) { $same++ } else { $changed += $item.path }
    }
} finally { $old.Dispose() }
$metadata = [ordered]@{
    status = 'prepared-not-applied'
    domain = 'stockopname.karismaerp.com'
    destination = '/domains/karismaerp.com/public_html/stockopname/application'
    archive = $archivePath
    archive_sha256 = (Get-FileHash -LiteralPath $archivePath -Algorithm SHA256).Hash
    backup = $backupPath
    backup_sha256 = (Get-FileHash -LiteralPath $backupPath -Algorithm SHA256).Hash
    file_count = $manifest.Count
    changed = $changed
    added = $added
    unchanged_count = $same
    excluded = $skipped
    files = $manifest
}
$manifestPath = Join-Path $releaseDir 'manifest.json'
$metadata | ConvertTo-Json -Depth 6 | Set-Content -LiteralPath $manifestPath -Encoding utf8
[pscustomobject]@{archive=$archivePath; backup=$backupPath; manifest=$manifestPath; files=$manifest.Count; changed=$changed.Count; added=$added.Count; same=$same; archive_bytes=(Get-Item -LiteralPath $archivePath).Length} | ConvertTo-Json -Compress
