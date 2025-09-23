$path='e:\GitHub\dashboard.php'
$raw = Get-Content -Raw $path
$positions = @()
# find all indices of '<?php' and '?>'
$openPositions = @()
$closePositions = @()
$cur=0
while($true){ $i = $raw.IndexOf('<?php',$cur); if($i -lt 0){break} ; $openPositions += $i; $cur = $i + 5 }
$cur=0
while($true){ $i = $raw.IndexOf('?>',$cur); if($i -lt 0){break} ; $closePositions += $i; $cur = $i + 2 }
function IsInsidePhp($index,$openPositions,$closePositions){
    # count opens before index
    $opens = ($openPositions | Where-Object {$_ -lt $index}).Count
    $closes = ($closePositions | Where-Object {$_ -lt $index}).Count
    return $opens -gt $closes
}
# find single quote indices
for($i=0;$i -lt $raw.Length;$i++){ if($raw[$i] -eq "'"){ if(-not (IsInsidePhp $i $openPositions $closePositions)){ $start=[Math]::Max(0,$i-20); $len=[Math]::Min(60,$raw.Length-$start); $snippet=$raw.Substring($start,$len); $positions += @{pos=$i; snippet=$snippet} } } }
Write-Output "Found $($positions.Count) single quotes outside PHP blocks"
foreach($p in $positions){ Write-Output "pos=$($p.pos): ...$($p.snippet)...`n" }
