$c = Get-Content -Raw 'e:\GitHub\dashboard.php'
$m = [regex]::Matches($c,'<\?php(.*?)\?>', [System.Text.RegularExpressions.RegexOptions]::Singleline)
$i=0
foreach($match in $m){
  $i++
  $b = $match.Groups[1].Value
  $s = ((($b -split "'").Count) - 1)
  $d = ((($b -split '"').Count) - 1)
  if(($s % 2) -ne 0 -or ($d % 2) -ne 0){
    Write-Output (("Block {0}: single_quotes={1} double_quotes={2} (odd)" -f $i, $s, $d))
  }
}
# Also check entire file
$ts = ((Get-Content -Raw 'e:\GitHub\dashboard.php' -Encoding UTF8) -split "'").Count -1
$td = ((Get-Content -Raw 'e:\GitHub\dashboard.php' -Encoding UTF8) -split '"').Count -1
Write-Output "Total single quotes: $ts (mod2=$($ts%2))"
Write-Output "Total double quotes: $td (mod2=$($td%2))"
