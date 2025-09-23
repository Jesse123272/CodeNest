$file='e:\GitHub\dashboard.php'
$c = Get-Content -Raw $file
$m = [regex]::Matches($c,'<\?php(.*?)\?>', [System.Text.RegularExpressions.RegexOptions]::Singleline)
$idx=0
foreach($match in $m){
  $idx++
  $text = $match.Groups[1].Value
  $inSingle=$false; $inDouble=$false; $escape=$false
  for($i=0;$i -lt $text.Length; $i++){
    $ch = $text[$i]
    if($escape){ $escape=$false; continue }
    if($ch -eq '\\'){ $escape=$true; continue }
    if(-not $inSingle -and -not $inDouble){
      if($ch -eq "'") { $inSingle = $true; continue }
      if($ch -eq '"') { $inDouble = $true; continue }
    } elseif($inSingle){ if($ch -eq "'") { $inSingle=$false; continue } }
    elseif($inDouble){ if($ch -eq '"') { $inDouble=$false; continue } }
    # check for '?>' at current position
    if($i+1 -lt $text.Length -and $text[$i] -eq '?' -and $text[$i+1] -eq '>'){
  if($inSingle -or $inDouble){ Write-Output (("Block {0}: '?>' occurs inside a string at pos {1} (single={2},double={3})" -f $idx, $i, $inSingle, $inDouble)) }
    }
  }
}
