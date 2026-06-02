$h = Get-Content 'C:\Users\Dave\Downloads\latest to upload\assets\js\qr-scanner.js' -Raw
$t = Get-Content 'C:\Users\Dave\Downloads\latest to upload\assets\js\qr-scanner-tail.js' -Raw
Set-Content -Path 'C:\Users\Dave\Downloads\latest to upload\assets\js\qr-scanner.js' -Value ($h + $t) -NoNewline
