$ErrorActionPreference='Stop'
function G { param([Parameter(ValueFromRemainingArguments=$true)][string[]]$A) & git @A; if($LASTEXITCODE -ne 0){throw ('git failed: '+($A -join ' '))} }
G rev-parse origin/master
foreach($ref in (git for-each-ref '--format=%(refname)' refs/heads refs/remotes | Where-Object {$_ -notmatch '/HEAD$'})){
  Write-Output "REF $ref"
  G rev-list --left-right --count "origin/master...$ref"
  $unique=@(git cherry origin/master $ref)
  $plus=@($unique | Where-Object {$_ -match '^\+'})
  Write-Output ("PATCH_EQUIVALENT "+($unique.Count-$plus.Count)+" UNIQUE "+$plus.Count)
  if($plus.Count -le 15){foreach($line in $plus){G show --format='%h %s' --stat --oneline ($line.Substring(2))}}
}
G log --format='%h %s' origin/master..checkpoint/interfacing-rc-pre-rebase-20260920
G diff --stat origin/master...checkpoint/interfacing-rc-pre-rebase-20260920
G diff --name-status origin/master checkpoint/interfacing-rc-pre-rebase-20260920
