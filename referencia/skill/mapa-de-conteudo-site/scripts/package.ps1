# Gera os dois arquivos do formulário online:
#   mapa-de-conteudo-plugin.zip   -> o plugin (instalar uma vez em cada WordPress)
#   pacote-<slug>.zip             -> schema.json + capturas de tela do cliente (importar em Mapa de Conteúdo > Painel)
# Uso:
#   powershell -File package.ps1 -Dir <pasta-do-cliente> -SiteName "IEL" -SiteSlug "iel" -OutDir <pasta-de-saida>
param(
  [Parameter(Mandatory=$true)][string]$Dir,
  [Parameter(Mandatory=$true)][string]$SiteName,
  [Parameter(Mandatory=$true)][string]$SiteSlug,
  [Parameter(Mandatory=$true)][string]$OutDir
)
Add-Type -AssemblyName System.Drawing
Add-Type -AssemblyName System.IO.Compression
Add-Type -AssemblyName System.IO.Compression.FileSystem
$ErrorActionPreference = 'Stop'
$root = (Resolve-Path (Join-Path $PSScriptRoot '..')).Path
New-Item -ItemType Directory -Force $OutDir | Out-Null

function New-Zip($zipPath, $entries) {   # $entries: lista de @{Name=...; Path=...}; nomes com "/" (compatível com WordPress/Linux)
  if (Test-Path $zipPath) { Remove-Item $zipPath -Force }
  $zip = [System.IO.Compression.ZipFile]::Open($zipPath, 'Create')
  try {
    foreach ($e in $entries) {
      $null = [System.IO.Compression.ZipFileExtensions]::CreateEntryFromFile($zip, $e.Path, $e.Name, [System.IO.Compression.CompressionLevel]::Optimal)
    }
  } finally { $zip.Dispose() }
}

# 1) plugin (com os arquivos do formulário copiados de assets/)
$plug = Join-Path $root 'wordpress-plugin\mapa-de-conteudo'
foreach ($n in 'app.css','app.js','adapter-wp.js','shell.html') { Copy-Item (Join-Path $root "assets\$n") (Join-Path $plug "assets\$n") -Force }
$entries = @()
foreach ($f in Get-ChildItem $plug -Recurse -File) {
  $rel = $f.FullName.Substring($plug.Length + 1).Replace('\','/')
  $entries += @{ Name = "mapa-de-conteudo/$rel"; Path = $f.FullName }
}
$pluginZip = Join-Path $OutDir 'mapa-de-conteudo-plugin.zip'
New-Zip $pluginZip $entries
Write-Host "Plugin: $pluginZip"

# 2) esquema do cliente
$tmp = Join-Path $env:TEMP ("mdc-pack-" + [guid]::NewGuid().ToString('N'))
New-Item -ItemType Directory -Force (Join-Path $tmp 'shots') | Out-Null
$schema = Join-Path $tmp 'schema.json'
& node (Join-Path $PSScriptRoot 'export-schema.js') $Dir $SiteName $SiteSlug $schema
if ($LASTEXITCODE -ne 0) { throw 'Falha ao gerar schema.json' }

# 3) capturas de tela (JPEG qualidade 82)
$codec = [System.Drawing.Imaging.ImageCodecInfo]::GetImageEncoders() | Where-Object { $_.MimeType -eq 'image/jpeg' }
$ep = New-Object System.Drawing.Imaging.EncoderParameters(1)
$ep.Param[0] = New-Object System.Drawing.Imaging.EncoderParameter([System.Drawing.Imaging.Encoder]::Quality, [long]82)
foreach ($f in Get-ChildItem -Path (Join-Path $Dir '*') -Include *.png,*.jpg,*.jpeg -File | Where-Object { $_.BaseName -ne 'index' }) {
  $dest = Join-Path $tmp ("shots\" + $f.BaseName + '.jpg')
  if ($f.Extension -ieq '.png') { $img = [System.Drawing.Image]::FromFile($f.FullName); $img.Save($dest, $codec, $ep); $img.Dispose() }
  else { Copy-Item $f.FullName $dest }
}
$entries = @(@{ Name = 'schema.json'; Path = $schema })
foreach ($f in Get-ChildItem (Join-Path $tmp 'shots') -File) { $entries += @{ Name = "shots/$($f.Name)"; Path = $f.FullName } }
$pack = Join-Path $OutDir "pacote-$SiteSlug.zip"
New-Zip $pack $entries
Write-Host ("Pacote do cliente: {0} ({1:N1} MB)" -f $pack, ((Get-Item $pack).Length / 1MB))
Remove-Item $tmp -Recurse -Force
