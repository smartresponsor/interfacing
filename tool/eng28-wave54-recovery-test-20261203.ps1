$ErrorActionPreference='Stop'
if((git rev-parse HEAD).Trim() -ne '0177bc60d15ce073b916ec232da549782bf6607d'){throw 'Unexpected base'}
git diff --check
if($LASTEXITCODE -ne 0){throw 'Diff check failed'}
php -v | Select-Object -First 1
foreach($file in @('src/Contract/View/InterfaceShellFooterLink.php','src/Contract/View/InterfaceShellNavItem.php','tests/Unit/InterfaceShellUrlTest.php')){
 php -l $file
 if($LASTEXITCODE -ne 0){throw 'PHP lint failed'}
}
$root=(Get-Location).Path
$vendor='D:\PhpStormProjects\www\Interfacing\vendor'
if(!(Test-Path (Join-Path $vendor 'bin/phpunit'))){throw 'Existing PHPUnit unavailable'}
$bootstrap=Join-Path ([IO.Path]::GetTempPath()) ('eng28-wave54-'+[guid]::NewGuid().ToString()+'.php')
$rootPhp=$root.Replace('\','/').Replace("'","\'")
$vendorPhp=$vendor.Replace('\','/').Replace("'","\'")
$body=@"
<?php
require '$rootPhp/src/Contract/View/InterfaceShellFooterLinkInterface.php';
require '$rootPhp/src/Contract/View/InterfaceShellNavItemInterface.php';
require '$rootPhp/src/Contract/View/InterfaceShellFooterLink.php';
require '$rootPhp/src/Contract/View/InterfaceShellNavItem.php';
require '$vendorPhp/autoload.php';
if ((new ReflectionClass(App\Interfacing\Contract\View\InterfaceShellNavItem::class))->getFileName() !== '$rootPhp/src/Contract/View/InterfaceShellNavItem.php' && str_replace('\\', '/', (new ReflectionClass(App\Interfacing\Contract\View\InterfaceShellNavItem::class))->getFileName()) !== '$rootPhp/src/Contract/View/InterfaceShellNavItem.php') { throw new RuntimeException('Wrong class source'); }
"@
try {
 [IO.File]::WriteAllText($bootstrap,$body,[Text.UTF8Encoding]::new($false))
 php (Join-Path $vendor 'bin/phpunit') --no-configuration --bootstrap $bootstrap --do-not-cache-result tests/Unit/InterfaceShellUrlTest.php
 if($LASTEXITCODE -ne 0){throw 'Targeted PHPUnit failed'}
} finally {Remove-Item -LiteralPath $bootstrap -ErrorAction SilentlyContinue}
$git=(Get-Command git).Source
$bash=Join-Path (Split-Path (Split-Path $git -Parent) -Parent) 'bin\bash.exe'
if(!(Test-Path -LiteralPath $bash)){throw 'Git Bash unavailable'}
& $bash -n tool/security-scan-range.sh
if($LASTEXITCODE -ne 0){throw 'Shell lint failed'}
$env:SCAN_HEAD=(git rev-parse HEAD).Trim();$env:SCAN_EVENT='workflow_dispatch';$env:SCAN_FULL_HISTORY='false'
& $bash tool/security-scan-range.sh plan
if($LASTEXITCODE -ne 0){throw 'Security scan plan failed'}
if(Select-String -LiteralPath '.env.dev' -Pattern '^\s*APP_SECRET\s*=' -Quiet){throw 'Tracked secret assignment still present'}
if(Select-String -LiteralPath 'templates/shell/partial/system_footer.html.twig' -Pattern 'footerAttributes' -Quiet){throw 'Raw footer attributes still present'}
Write-Output 'ENG28_WAVE54_HISTORICAL_RECOVERY_LOCAL_PASS'
