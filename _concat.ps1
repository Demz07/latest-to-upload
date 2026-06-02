$h = Get-Content 'C:\Users\Dave\Downloads\latest to upload\assets\js\qr-scanner.js' -Raw
$j = Get-Content 'C:\Users\Dave\Downloads\latest to upload\jsqr_full_minified.js' -Raw
Set-Content -Path 'C:\Users\Dave\Downloads\latest to upload\assets\js\qr-scanner.js' -Value ($h + $j) -NoNewline
