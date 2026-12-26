param(
    [Parameter(Mandatory = $true)][string]$ManifestPath,
    [Parameter(Mandatory = $true)][string]$AfterZip,
    [Parameter(Mandatory = $true)][string]$TemplateXlsx
)
$ErrorActionPreference = 'Stop'
Add-Type -AssemblyName System.IO.Compression.FileSystem
$manifest = Get-Content -LiteralPath $ManifestPath -Raw | ConvertFrom-Json
$releaseDir = Split-Path -Parent $ManifestPath
$afterPath = Join-Path $releaseDir 'application_after.zip'
Copy-Item -LiteralPath $AfterZip -Destination $afterPath
$templatePath = Join-Path $releaseDir 'template_live.xlsx'
Copy-Item -LiteralPath $TemplateXlsx -Destination $templatePath
function EntryHash($entry) {
    if ($null -eq $entry) { return '' }
    $stream = $entry.Open(); $hash = [System.Security.Cryptography.SHA256]::Create()
    try { return [BitConverter]::ToString($hash.ComputeHash($stream)).Replace('-', '') }
    finally { $stream.Dispose(); $hash.Dispose() }
}
$before = [System.IO.Compression.ZipFile]::OpenRead($manifest.backup)
$after = [System.IO.Compression.ZipFile]::OpenRead($afterPath)
$mismatches = @(); $preservedConfig = @(); $configMismatches = @()
try {
    foreach ($file in $manifest.files) {
        if ((EntryHash $after.GetEntry('application/' + $file.path)) -ne $file.sha256) { $mismatches += $file.path }
    }
    foreach ($entry in $before.Entries) {
        if ($entry.FullName.StartsWith('application/config/') -and -not $entry.FullName.EndsWith('/') -and $entry.FullName -ne 'application/config/routes.php') {
            if ((EntryHash $entry) -eq (EntryHash $after.GetEntry($entry.FullName))) { $preservedConfig += $entry.FullName }
            else { $configMismatches += $entry.FullName }
        }
    }
} finally { $before.Dispose(); $after.Dispose() }
$template = [System.IO.Compression.ZipFile]::OpenRead($templatePath)
try {
    $reader = [System.IO.StreamReader]::new($template.GetEntry('xl/worksheets/sheet1.xml').Open())
    try { [xml]$sheet = $reader.ReadToEnd() } finally { $reader.Dispose() }
    $headers = @($sheet.worksheet.sheetData.row.c | ForEach-Object { [string]$_.is.t.InnerText })
    $expected = @('kd_faktur','tgl_transksi','kode_barang','nama barang','expired date','qty','qty_pcs','qty_box')
    $templateValid = ($headers.Count -eq 8 -and ($headers -join '|') -ceq ($expected -join '|'))
} finally { $template.Dispose() }
$result = [ordered]@{
    files_checked = $manifest.files.Count
    file_mismatches = $mismatches
    config_preserved_count = $preservedConfig.Count
    config_mismatches = $configMismatches
    template_valid = $templateValid
    template_headers = $headers
    after_zip = $afterPath
    verified_at = (Get-Date).ToString('o')
}
$result | ConvertTo-Json -Depth 4 | Set-Content -LiteralPath (Join-Path $releaseDir 'verification.json') -Encoding utf8
$result | ConvertTo-Json -Depth 4 -Compress
if ($mismatches.Count -gt 0 -or $configMismatches.Count -gt 0 -or -not $templateValid) { throw 'Deployment verification failed. See verification.json.' }
