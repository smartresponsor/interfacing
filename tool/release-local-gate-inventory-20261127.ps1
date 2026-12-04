$ErrorActionPreference='Stop'
$root=Split-Path -Parent $PSScriptRoot
Set-Location $root
git rev-parse HEAD
foreach($cmd in @('php','composer','node','npm','gh')){ $x=Get-Command $cmd -ErrorAction SilentlyContinue;Write-Output ("COMMAND "+$cmd+" "+[bool]$x)}
foreach($r in @($root,'D:\PhpstormProjects\www\interfacing','D:\PhpstormProjects\www\App')){
 foreach($f in @('vendor/autoload.php','vendor/bin/phpunit','node_modules/@playwright/test/package.json','node_modules/playwright/package.json','node_modules/typescript/package.json')){
  Write-Output ("DEPENDENCY "+$r+"/"+$f+" "+(Test-Path -LiteralPath (Join-Path $r $f)))
 }
}
git ls-files tests/Playwright
git ls-files tools/qa
git diff --check HEAD^ HEAD
if($LASTEXITCODE -ne 0){throw 'Diff check failed'}
