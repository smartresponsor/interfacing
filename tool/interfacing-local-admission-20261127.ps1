$ErrorActionPreference='Stop'
$root=Split-Path -Parent $PSScriptRoot
Set-Location $root
if((git rev-parse HEAD).Trim() -ne 'a7eabbc3817883a683221356bc39037458ae6201'){throw 'Unexpected candidate'}
$old=Get-Location
$base='D:\PhpstormProjects\www\interfacing'
foreach($gate in @('interfacing-canon-lint','interfacing-seal-report','php-lint')){
 $out= & php ('tools/qa/'+$gate+'.php') 2>&1
 $code=$LASTEXITCODE
 Write-Output ('GATE '+$gate+' EXIT='+$code)
 $out | Select-Object -Last 35 | ForEach-Object {Write-Output $_}
}
$env:NODE_PATH=Join-Path $base 'node_modules'
node -e "const p=require('playwright'); console.log('PLAYWRIGHT='+require('playwright/package.json').version); console.log('CHROMIUM='+require('fs').existsSync(p.chromium.executablePath()))"
Write-Output ('PLAYWRIGHT_INVENTORY_EXIT='+$LASTEXITCODE)
git diff --check HEAD^ HEAD
Write-Output ('DIFF_CHECK_EXIT='+$LASTEXITCODE)
