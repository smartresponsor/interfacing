$ErrorActionPreference='Stop'
$root=Split-Path -Parent $PSScriptRoot
Set-Location $root
if((git rev-parse HEAD).Trim() -ne 'a7eabbc3817883a683221356bc39037458ae6201'){throw 'Unexpected candidate'}
$utf8=[Text.UTF8Encoding]::new($false,$true)
$anchor='.interfacing-footer-panel--main > .ant-col {'
$rule=@'
/* The main footer can be the last track in the three-column shell. */
[data-interfacing-shell-mode="three-column"] .interfacing-footer-panel--main.ant-row {
  margin-inline: 0;
}
'@
foreach($f in @('public/interfacing/design/provider-baseline.css','templates/shell/partial/provider_baseline_style.html.twig')){
 $full=Join-Path $root $f
 $old=$utf8.GetString([IO.File]::ReadAllBytes($full))
 if([regex]::Matches($old,[regex]::Escape($anchor)).Count -ne 1){throw "Anchor mismatch $f"}
 $nl=if($old.Contains([string][char]13+[char]10)){[string][char]13+[char]10}else{[string][char]10}
 $next=$old.Replace($anchor,($rule -replace '\r?\n',$nl)+$nl+$anchor)
 [IO.File]::WriteAllText($full,$next,$utf8)
}
git diff --check
exit $LASTEXITCODE
