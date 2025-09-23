$file='e:\GitHub\dashboard.php'
$c = Get-Content -Raw $file
$m = [regex]::Matches($c,'<\?php(.*?)\?>', [System.Text.RegularExpressions.RegexOptions]::Singleline)
$index=0
foreach($match in $m){
  $index++
  $text = $match.Groups[1].Value
  $inSingle=$false; $inDouble=$false; $inLineComment=$false; $inBlockComment=$false; $escape=$false
  for($i=0;$i -lt $text.Length; $i++){
    $ch = $text[$i]
    if($inLineComment){ if($ch -eq "\n") { $inLineComment=$false } ; continue }
    if($inBlockComment){ if($ch -eq '/' -and $i-1 -ge 0 -and $text[$i-1] -eq '*') { $inBlockComment=$false } ; continue }
    if($escape){ $escape=$false; continue }
    if($ch -eq '\\'){ $escape=$true; continue }
    if(-not $inSingle -and -not $inDouble){
      if($ch -eq "'") { $inSingle = $true; continue }
      if($ch -eq '"') { $inDouble = $true; continue }
      if($ch -eq '/' -and $i+1 -lt $text.Length -and $text[$i+1] -eq '/') { $inLineComment=$true; $i++; continue }
      if($ch -eq '/' -and $i+1 -lt $text.Length -and $text[$i+1] -eq '*') { $inBlockComment=$true; $i++; continue }
    } elseif($inSingle){
      if($ch -eq "'") { $inSingle = $false; continue }
    } elseif($inDouble){
      if($ch -eq '"') { $inDouble = $false; continue }
    }
  }
  if($inSingle -or $inDouble){
    Write-Output "Block $index ends inside a string: single=$inSingle double=$inDouble"
  }
}
