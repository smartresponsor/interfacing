$ErrorActionPreference='Stop'
$root=Split-Path -Parent $PSScriptRoot
Set-Location $root
$env:NODE_PATH='D:\PhpstormProjects\www\interfacing\node_modules'
$cli=Join-Path $env:NODE_PATH '@playwright/test/cli.js'
node $cli test --config=tool/responsive-local.config.cjs responsive-shell.spec.cjs --workers=1 --reporter=list --output=var/responsive-regression
exit $LASTEXITCODE
