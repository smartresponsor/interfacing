$ErrorActionPreference='Stop'
if (-not (Get-Command gh -ErrorAction SilentlyContinue)) {throw 'GitHub CLI unavailable'}
$checks=@(
 @('interfacing','140877856005'),@('interfacing','140877855972'),
 @('addressing','140852022305'),@('vendoring','140092927638')
)
foreach($c in $checks) {
 $path='repos/smartresponsor/'+$c[0]+'/check-runs/'+$c[1]+'/annotations'
 $raw=gh api --method GET $path 2>$null
 if($LASTEXITCODE -ne 0){Write-Output ('ANNOTATION_UNAVAILABLE '+$c[0]+' '+$c[1]);continue}
 foreach($x in ($raw | ConvertFrom-Json)){
  $m=[string]$x.message
  if($m.Length -gt 800){$m=$m.Substring(0,800)}
  Write-Output ('ANNOTATION '+($c[0])+' '+($c[1])+' '+(@{level=$x.annotation_level;title=$x.title;message=$m}|ConvertTo-Json -Compress))
 }
}
