$ErrorActionPreference='Stop'
foreach($ref in (git for-each-ref '--format=%(refname)' refs/heads refs/remotes | Where-Object {$_ -notmatch '/HEAD$'})){
  $counts=(git rev-list --left-right --count "origin/master...$ref")
  $u=@(git cherry origin/master $ref)
  $plus=@($u | Where-Object {$_ -match '^\+'})
  Write-Output "$ref $counts patch-equivalent=$($u.Count-$plus.Count) unique=$($plus.Count)"
  if($ref -match '^refs/heads/'){ $plus | ForEach-Object { git show -s --format='%H %s' ($_.Substring(2)) } }
}
git log origin/master --oneline --grep='Unify Interfacing provider shell runtime' --grep='Recover canonical Interfacing templates'
git log origin/master --oneline --grep='Materialize Interfacing provider build'
git log origin/master --oneline --grep='Harden Interfacing RC boundaries'
git diff origin/master checkpoint/interfacing-rc-pre-rebase-20260920 -- templates/shell/partial/top_panel.html.twig
git status --porcelain=v2 --untracked-files=all
