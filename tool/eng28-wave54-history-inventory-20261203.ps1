$ErrorActionPreference='Stop'
function G { param([Parameter(ValueFromRemainingArguments=$true)][string[]]$A) & git @A; if($LASTEXITCODE -ne 0){throw ('git failed: '+($A -join ' '))} }
G rev-parse HEAD
G status --porcelain=v2 --untracked-files=all
G for-each-ref '--format=%(refname) %(objectname) %(upstream:short) %(upstream:track)' refs/heads refs/remotes
G stash list '--format=%gd %H %s'
G diff --raw HEAD
G diff --numstat HEAD
G ls-files --eol -- public/interfacing/design/provider-baseline.css
G ls-files --others --exclude-standard --ignored -- src templates tests config migrations public
G log --oneline --all --not origin/master -n 80
G worktree list --porcelain
