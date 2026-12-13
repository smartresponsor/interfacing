$ErrorActionPreference='Stop'
foreach($pair in @(@('33d4f80','52258d8'),@('02c5ccf','71f94a8'))){
  $a=$pair[0];$b=$pair[1]
  Write-Output "REBASED_PAIR $a $b"
  $old=@(git diff-tree --no-commit-id --name-only -r $a)
  $new=@(git diff-tree --no-commit-id --name-only -r $b)
  Write-Output "OLD_ONLY"
  $old | Where-Object {$_ -notin $new}
  Write-Output "NEW_ONLY"
  $new | Where-Object {$_ -notin $old}
  Write-Output "CHANGED_POSTIMAGE"
  foreach($path in $old){if($path -in $new){$x=git rev-parse "${a}:$path" 2>$null;$y=git rev-parse "${b}:$path" 2>$null;if($x -ne $y){$path}}}
}
foreach($ref in @('origin/security/dev-app-secret-baseline','origin/security/gitleaks-semgrep','origin/security/url-boundary-hardening','origin/feature/interfacing-contract-tests')){
  Write-Output "BRANCH $ref"
  git log --format='%h %s' "origin/master..$ref"
  git diff --name-status "origin/master...$ref"
}
git log origin/master --oneline --grep='URL boundar' --grep='development secret' --grep='security scanning' --grep='UiProvider'
git diff --name-status 15ced56 origin/master
