$c = Get-Content -Raw 'e:\GitHub\dashboard.php'
$m = [regex]::Matches($c,'<\?php(.*?)\?>', [System.Text.RegularExpressions.RegexOptions]::Singleline)
$i=0
foreach($match in $m){
  $i++
  $b = $match.Groups[1].Value
  $s = ($b -split "'").Count - 1
  $d = ($b -split '"').Count - 1
  Write-Output ("Block {0}: single_quotes={1} double_quotes={2}" -f $i, $s, $d)
}
Write-Output "Total single quotes in file: " + ((($c -split "'").Count) - 1)
Write-Output "Total double quotes in file: " + ((($c -split '"').Count) - 1)
