$ErrorActionPreference='Stop'
if((git rev-parse HEAD).Trim() -ne '8e8ed30124654c16b8dc3244613539da2a13049a'){throw 'Unexpected candidate'}
$fixer='D:\PhpStormProjects\www\Interfacing\vendor\bin\php-cs-fixer'
if(!(Test-Path -LiteralPath $fixer)){Write-Output 'PHP_CS_FIXER_UNAVAILABLE';exit 0}
foreach($file in @('src/Contract/View/InterfaceShellFooterLink.php','src/Contract/View/InterfaceShellNavItem.php','tests/Unit/InterfaceShellUrlTest.php')){
 php $fixer fix --dry-run --diff --using-cache=no $file
 if($LASTEXITCODE -ne 0){exit $LASTEXITCODE}
}
Write-Output 'ENG28_WAVE54_STYLE_PASS'
