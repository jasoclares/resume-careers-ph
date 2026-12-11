# Stage 2 HTTP acceptance — /api/verify/check + export-pdf + resumes guard.
$reportFile = 'backend\tests\stage2-report.txt'
Remove-Item -Force $reportFile -ErrorAction SilentlyContinue
function Log($s) { Add-Content -Path $reportFile -Value $s -Encoding utf8 }
function PostCheck($code) {
  Set-Content _body.json -Value ('{"recovery_code":"' + $code + '"}') -Encoding ascii
  return (& curl.exe -s -i -X POST -H 'Content-Type: application/json' --data-binary '@_body.json' 'http://localhost:8091/api/verify/check')
}
function ClearRateLimit() { Remove-Item -Force backend\.data\ratelimit\*.json -ErrorAction SilentlyContinue }
function StatusFrom($r) { return ($r[0] -split ' ')[1] }
function BodyFrom($r)   { return $r[$r.Count - 1] }

Start-Process -FilePath 'C:\php\php-8.4.7-Win32-vs17-x64\php.exe' -ArgumentList '-d','extension=pdo_sqlite','-d','extension=sqlite3','-S','localhost:8091','backend/router.php' -WorkingDirectory (Get-Location) -RedirectStandardOutput 'backend\_srv.log' -RedirectStandardError 'backend\_srv.err' -WindowStyle Hidden
Start-Sleep -Seconds 2

$n = Get-Content backend\tests\badge_normal.json | ConvertFrom-Json
$e = Get-Content backend\tests\badge_expired.json | ConvertFrom-Json
$codeValid   = $n.recovery_code
$codeExpired = $e.recovery_code
$codeUnknown = & php -d extension=pdo_sqlite -d extension=sqlite3 -r "require 'backend/lib/verify.php'; echo KabaroVerify::recoveryGenerate();"

Log '===== A) /api/verify/check outcomes ====='
ClearRateLimit
$a = PostCheck $codeValid
Log ('A1 valid code   status=' + (StatusFrom $a) + ' body=' + (BodyFrom $a))
ClearRateLimit
$b1 = PostCheck $codeExpired
$b2 = PostCheck $codeUnknown
$b3 = PostCheck 'GOO'
Log ('A2 expired      status=' + (StatusFrom $b1) + ' body=' + (BodyFrom $b1))
Log ('A3 unknown      status=' + (StatusFrom $b2) + ' body=' + (BodyFrom $b2))
Log ('A4 malformed    status=' + (StatusFrom $b3) + ' body=' + (BodyFrom $b3))
Log ('A5 negative bodies identical: ' + ((BodyFrom $b1) -eq (BodyFrom $b2) -and (BodyFrom $b2) -eq (BodyFrom $b3)))

Log ''
Log '===== B) check rate limiting (separate bucket; 6th -> 429) ====='
ClearRateLimit
Set-Content _ratebody.json -Value '{"recovery_code":"GOO"}' -Encoding ascii
for ($i = 1; $i -le 6; $i++) {
  $st = (& curl.exe -s -o NUL -w '%{http_code}' -X POST -H 'Content-Type: application/json' --data-binary '@_ratebody.json' 'http://localhost:8091/api/verify/check')
  Log ('B' + $i + ': status=' + $st)
}
Remove-Item _ratebody.json -ErrorAction SilentlyContinue

Log ''
Log '===== C) export-pdf over HTTP (badge flag accepted) ====='
ClearRateLimit
Set-Content _exp.json -Value '{"verified":true,"personalInfo":{"fullName":"test seafarer","rank":"chief mate"},"experience":[],"education":[],"skills":["Navigation"],"projects":[]}' -Encoding ascii
$r = & curl.exe -s -o NUL -w '%{http_code} %{content_type} %{size_download}' -X POST -H 'Content-Type: application/json' --data-binary '@_exp.json' 'http://localhost:8091/api/export-pdf'
Log ('C1 verified=true  -> ' + $r)
$r2 = & curl.exe -s -o NUL -w '%{http_code} %{content_type} %{size_download}' -X POST -H 'Content-Type: application/json' --data-binary '@_exp.json' 'http://localhost:8091/api/export-pdf'
Log ('C2 repeat         -> ' + $r2)
Remove-Item _exp.json -ErrorAction SilentlyContinue

Log ''
Log '===== D) /api/resumes guard still 410 ====='
Set-Content _b.json -Value '{}' -Encoding ascii
Log ('D1 POST /api/resumes  -> ' + (& curl.exe -s -o NUL -w '%{http_code}' -X POST -H 'Content-Type: application/json' --data-binary '@_b.json' 'http://localhost:8091/api/resumes'))
Log ('D2 GET  /api/resumes/1 -> ' + (& curl.exe -s -o NUL -w '%{http_code}' 'http://localhost:8091/api/resumes/1'))
Remove-Item _b.json, _body.json -ErrorAction SilentlyContinue

$p = netstat -ano | findstr LISTENING | findstr :8091
foreach ($l in $p) { $t = $l.Trim() -split '\s+'; $pidv = $t[$t.Count - 1]; if ($pidv -match '^\d+$') { taskkill /F /PID $pidv 2>&1 | Out-Null } }

Log ''
Log 'REPORT_WRITTEN'