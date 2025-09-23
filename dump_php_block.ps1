$file = 'e:\GitHub\dashboard.php'
$c = Get-Content -Raw $file
$m = [regex]::Matches($c,'<\?php(.*?)\?>', [System.Text.RegularExpressions.RegexOptions]::Singleline)
$idx = 50
if($m.Count -lt $idx){ Write-Output "Only $($m.Count) PHP blocks found."; exit }
$match = $m[$idx-1]
$start = $match.Index
# compute line number (1-based)
$lineNum = ($c.Substring(0,$start) -split "\r?\n").Count + 1
Write-Output "Block $idx starts at char index $start (approx line $lineNum)."
# Print 10 lines before and 30 lines of the block
$allLines = $c -split "\r?\n"
$startLine = [Math]::Max(1,$lineNum-10)
$endLine = [Math]::Min($allLines.Count, $lineNum + 300)
for($i=$startLine; $i -le $endLine; $i++){ $ln = $allLines[$i-1]; Write-Output ("{0,5}: {1}" -f $i, $ln) }
