$ErrorActionPreference='Stop'
git diff 02c5ccf 71f94a8 -- templates/catalog/MANIFEST.md
git log --format='%h %s' --name-status 02c5ccf..9982a53
foreach($path in @('src/Contract/View/InterfaceShellFooterLink.php','src/Contract/View/InterfaceShellNavItem.php','templates/shell/partial/system_footer.html.twig')){
  Write-Output "CURRENT $path"
  git show "origin/master:$path" | Select-String -Pattern 'Url|URL|href|validate|sanitize' | ForEach-Object {$_.Line}
  Write-Output "SECURITY_BRANCH $path"
  git show "origin/security/url-boundary-hardening:$path" | Select-String -Pattern 'Url|URL|href|validate|sanitize' | ForEach-Object {$_.Line}
}
foreach($path in @('src/Contract/View/UiProviderBinding.php','src/Contract/Zone/UiZone.php','src/ServiceInterface/Presentation/UiProviderResolverInterface.php','tests/Playwright/responsive-shell.spec.cjs','tests/Unit/LocationBucketCsrfTest.php','.github/workflows/security.yml')){
  git cat-file -e "origin/master:$path" 2>$null
  Write-Output ("MASTER_PATH "+$path+" "+($LASTEXITCODE -eq 0))
}
$envDev=(git show origin/master:.env.dev 2>$null)
if($LASTEXITCODE -eq 0){Write-Output ("TRACKED_DEV_SECRET_ASSIGNMENT "+[bool]($envDev -match '^\s*APP_SECRET\s*=\s*[^\s#]+'))}
