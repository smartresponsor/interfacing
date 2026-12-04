$ErrorActionPreference='Stop'
$root=Split-Path -Parent $PSScriptRoot
Set-Location $root
if ((git rev-parse HEAD).Trim() -ne '15ced56faf040f6982d33929904a669649ad3d11') {throw 'Wrong base'}
$files=@('public/interfacing/design/provider-baseline.css','templates/shell/partial/provider_baseline_style.html.twig')
$anchor='  [data-interfacing-shell-mode] .interfacing-shell-grid { grid-template-columns: 1fr; }'
$replacement=@'
  /* Reset desktop slot placement as well as track sizes on narrow screens. */
  [data-interfacing-shell][data-interfacing-shell-mode] .interfacing-shell-grid {
    grid-template-columns: minmax(0, 1fr);
  }
  [data-interfacing-shell][data-interfacing-shell-mode] .interfacing-shell-grid > [data-interfacing-shell-slot] {
    grid-column: 1 / -1;
    min-width: 0;
  }
  [data-interfacing-shell] .interfacing-footer-panel--main.ant-row {
    margin-inline: 0;
  }
  [data-interfacing-shell] .interfacing-provider-fallback-grid {
    grid-template-columns: repeat(auto-fit, minmax(min(220px, 100%), 1fr));
  }
'@
$small=@'

@media (max-width: 600px) {
  [data-interfacing-shell] .interfacing-footer-panel--main > .ant-col-8 {
    flex: 0 0 100%;
    max-width: 100%;
    padding-inline: 0;
  }
}
'@
$prepared=@{}
$utf8=[Text.UTF8Encoding]::new($false,$true)
foreach($file in $files) {
  $full=Join-Path $root $file
  $raw=[IO.File]::ReadAllBytes($full)
  $old=$utf8.GetString($raw)
  $nl=if($old.Contains([string][char]13+[char]10)){[string][char]13+[char]10}else{[string][char]10}
  $oldHash=(Get-FileHash -LiteralPath $full -Algorithm SHA256).Hash
  if ([regex]::Matches($old,[regex]::Escape($anchor)).Count -ne 1) {throw "Anchor mismatch $file"}
  $next=$old.Replace($anchor,($replacement -replace '\r?\n',$nl))
  $next=$next.TrimEnd([char[]]@(13,10))+$nl+($small -replace '\r?\n',$nl)+$nl
  $prepared[$file]=@{Path=$full;OldHash=$oldHash;Next=$next}
}
foreach($file in $files){
 $x=$prepared[$file]
 if((Get-FileHash -LiteralPath $x.Path -Algorithm SHA256).Hash -ne $x.OldHash){throw "Concurrent edit $file"}
 [IO.File]::WriteAllText($x.Path,$x.Next,$utf8)
 Write-Output ("REPAIRED "+$file+" SHA256="+(Get-FileHash -LiteralPath $x.Path -Algorithm SHA256).Hash)
}
git diff --check
if($LASTEXITCODE -ne 0){throw 'Diff check failed'}
git diff --stat
