$file = 'e:\GitHub\dashboard.php'
$c = Get-Content -Raw $file
$m = [regex]::Matches($c,'<\?php(.*?)\?>', [System.Text.RegularExpressions.RegexOptions]::Singleline)
$idx = 50
if($m.Count -lt $idx){ Write-Output "Only $($m.Count) PHP blocks found."; exit }
$block = $m[$idx-1].Groups[1].Value
Write-Output "--- PHP BLOCK $idx START ---"
Write-Output $block
Write-Output "--- PHP BLOCK $idx END ---"
