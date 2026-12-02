# Monta o mapa de conteúdo (HTML único) a partir do template, dos dados das páginas e das capturas de tela.
# Uso:
#   powershell -File build.ps1 -Dir <pasta> -SiteName "IEL" -SiteSlug "iel"
# A pasta deve conter:
#   pages.js        -> o trecho "const PAGES=[ ... ];" (veja references/exemplo-pages-iel.js)
#   config.json     -> (recomendado) dados do cliente: equipe, email, whatsapp, prazo, cor, assunto, boasVindas (veja references/exemplo-config.json)
#   <id>.png|jpg    -> uma captura por página; o nome do arquivo (sem extensão) é o valor de "img" em pages.js
# Saída: <pasta>\index.html (imagens embutidas como data URI, JPEG qualidade 82)
param(
  [Parameter(Mandatory=$true)][string]$Dir,
  [Parameter(Mandatory=$true)][string]$SiteName,
  [Parameter(Mandatory=$true)][string]$SiteSlug,
  [string]$Out
)
Add-Type -AssemblyName System.Drawing
$ErrorActionPreference = 'Stop'
$tplPath = Join-Path $PSScriptRoot '..\assets\template.html'
$pagesPath = Join-Path $Dir 'pages.js'
if (-not (Test-Path $pagesPath)) { throw "Faltou $pagesPath" }
if (-not $Out) { $Out = Join-Path $Dir 'index.html' }

$codec = [System.Drawing.Imaging.ImageCodecInfo]::GetImageEncoders() | Where-Object { $_.MimeType -eq 'image/jpeg' }
$ep = New-Object System.Drawing.Imaging.EncoderParameters(1)
$ep.Param[0] = New-Object System.Drawing.Imaging.EncoderParameter([System.Drawing.Imaging.Encoder]::Quality, [long]82)

$pairs = @()
$files = Get-ChildItem -Path (Join-Path $Dir '*') -Include *.png,*.jpg,*.jpeg -File | Where-Object { $_.BaseName -ne 'index' }
foreach ($f in $files) {
  $bytes = $null
  if ($f.Extension -ieq '.png') {
    $img = [System.Drawing.Image]::FromFile($f.FullName)
    $ms = New-Object System.IO.MemoryStream
    $img.Save($ms, $codec, $ep); $img.Dispose()
    $bytes = $ms.ToArray(); $ms.Dispose()
  } else { $bytes = [System.IO.File]::ReadAllBytes($f.FullName) }
  $uri = 'data:image/jpeg;base64,' + [Convert]::ToBase64String($bytes)
  $pairs += ('"' + $f.BaseName + '":"' + $uri + '"')
  Write-Host ("{0}: {1:N0} KB" -f $f.BaseName, ($bytes.Length / 1KB))
}
$imgMap = '{' + ($pairs -join ',') + '}'

$html = [System.IO.File]::ReadAllText($tplPath, [System.Text.Encoding]::UTF8)
$assets = Join-Path $PSScriptRoot '..\assets'
function Piece($n) { [System.IO.File]::ReadAllText((Join-Path $assets $n), [System.Text.Encoding]::UTF8) }
$html = $html.Replace('{{APP_CSS}}', (Piece 'app.css')).Replace('{{SHELL}}', (Piece 'shell.html'))
$html = $html.Replace('{{DSL_JS}}', (Piece 'dsl.js')).Replace('{{ADAPTER_JS}}', (Piece 'adapter-local.js')).Replace('{{APP_JS}}', (Piece 'app.js'))
$pagesJs = [System.IO.File]::ReadAllText($pagesPath, [System.Text.Encoding]::UTF8)
$cfgPath = Join-Path $Dir 'config.json'
$configJs = ''
if (Test-Path $cfgPath) {
  $cfgRaw = [System.IO.File]::ReadAllText($cfgPath, [System.Text.Encoding]::UTF8)
  $null = $cfgRaw | ConvertFrom-Json   # valida o JSON
  $configJs = 'const CONFIG=' + ($cfgRaw.Trim()) + ';'
  Write-Host 'config.json aplicado'
} else { Write-Warning 'Sem config.json: a instrução de envio ficará genérica (sem e-mail, WhatsApp ou prazo).' }
$html = $html.Replace('{{SITE_NOME}}', $SiteName).Replace('{{SITE_SLUG}}', $SiteSlug)
$html = $html.Replace('{{CONFIG_JS}}', $configJs)
$html = $html.Replace('{{PAGES_JS}}', $pagesJs).Replace('{{IMG_MAP}}', $imgMap)
if ($html -match '\{\{[A-Z_]+\}\}') { throw 'Sobrou um {{placeholder}} sem preencher.' }
[System.IO.File]::WriteAllText($Out, $html, (New-Object System.Text.UTF8Encoding($false)))
$mb = (Get-Item $Out).Length / 1MB
Write-Host ("Gerado: {0} ({1:N1} MB)" -f $Out, $mb)
if ($mb -gt 12) { Write-Warning 'Acima de 12 MB: reduza a altura das capturas (limite da página publicada: 16 MB).' }
