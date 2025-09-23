$file='e:\GitHub\dashboard.php'
$c = Get-Content -Raw $file
$m = [regex]::Matches($c,'<\?php(.*?)\?>', [System.Text.RegularExpressions.RegexOptions]::Singleline)
$idx=51
$block = $m[$idx-1].Groups[1].Value
Write-Output "Block length: $($block.Length)"
for($i=0;$i -lt $block.Length; $i++){
  if($block[$i] -eq "'"){
    $start = [Math]::Max(0,$i-10)
    $len = [Math]::Min(20,$block.Length - $start)
    $snippet = $block.Substring($start,$len)
    Write-Output ("pos={0}: ...{1}..." -f $i, $snippet)
  }
}
