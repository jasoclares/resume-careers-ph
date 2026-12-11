# Stage 1 verification test harness — real HTTP against the dev API.
$ErrorActionPreference = 'Continue'
$reportFile = 'backend\tests\stage1-report.txt'
Remove-Item -Force $reportFile -ErrorAction SilentlyContinue
function Log($s) { Add-Content -Path $reportFile -Value $s -Encoding utf8 }
function PostJson($code, $action) {
  $body = '{"action":"' + $action + '","recovery_code":"' + $code + '"}'
  Set-Content _body.json -Value $body -Encoding ascii
  $r = & curl.exe -s -i -X POST -H 'Content-Type: application/json' --data-binary '@_body.json' 'http://localhost:8091/api/verify/manage'
  return $r
}
function PostStatus($code, $action) {
  $body = '{"action":"' + $action + '","recovery_code":"' + $code + '"}'
  Set-Content _body.json -Value $body -Encoding ascii
  $r = & curl.exe -s -o NUL -w '%{http_code}' -X POST -H 'Content-Type: application/json' --data-binary '@_body.json' 'http://localhost:8091/api/verify/manage'
  return $r
}
function ClearRateLimit() {
  Remove-Item -Force backend\.data\ratelimit\*.json -ErrorAction SilentlyContinue
}

# — start dev server (fresh)
Start-Process -FilePath 'C:\php\php-8.4.7-Win32-vs17-x64\php.exe' -ArgumentList '-d','extension=pdo_sqlite','-d','extension=sqlite3','-S','localhost:8091','backend/router.php' -WorkingDirectory (Get-Location) -RedirectStandardOutput 'backend\_srv.log' -RedirectStandardError 'backend\_srv.err' -WindowStyle Hidden
Start-Sleep -Seconds 2

$n = Get-Content backend\tests\badge_normal.json | ConvertFrom-Json
$e = Get-Content backend\tests\badge_expired.json | ConvertFrom-Json
$d = Get-Content backend\tests\badge_delete.json | ConvertFrom-Json
$codeNormal = $n.recovery_code
$codeExpired = $e.recovery_code
$codeDelete  = $d.recovery_code
# a well-formed but UNKNOWN code
$codeUnknown = & php -d extension=pdo_sqlite -d extension=sqlite3 -r "require 'backend/lib/verify.php'; echo KabaroVerify::recoveryGenerate();"

# =====================================================
Log '===== A) FAILURE ENVELOPES — must all be IDENTICAL ====='
ClearRateLimit
$r1 = PostJson 'GOO' 'revoke'                                   # malformed (too short)
$r2 = PostJson $codeUnknown 'revoke'                            # unknown (valid format)
$r3 = PostJson $codeExpired 'revoke'                            # expired badge
$r4 = PostJson $codeDelete 'bogus-action'                       # valid code, wrong action
Remove-Item _body.json -ErrorAction SilentlyContinue

function StatusFrom($r) { return ($r[0] -split ' ')[1] }
function BodyFrom($r)   { return $r[$r.Count - 1] }
Log ('A1 malformed  status=' + (StatusFrom $r1) + ' body=' + (BodyFrom $r1))
Log ('A2 unknown    status=' + (StatusFrom $r2) + ' body=' + (BodyFrom $r2))
Log ('A3 expired    status=' + (StatusFrom $r3) + ' body=' + (BodyFrom $r3))
Log ('A4 bad action status=' + (StatusFrom $r4) + ' body=' + (BodyFrom $r4))
Log ('A5 all four bodies identical: ' + ((BodyFrom $r1) -eq (BodyFrom $r2) -and (BodyFrom $r2) -eq (BodyFrom $r3) -and (BodyFrom $r3) -eq (BodyFrom $r4)))

# =====================================================
Log ''
Log '===== B) SUCCESS + SINGLE-USE ====='
ClearRateLimit
Log 'B1 revoke (normal code):'
$rs = PostJson $codeNormal 'revoke'
foreach ($l in $rs) { if ($l -ne '') { Log ('   ' + $l) } }
$rs2 = PostJson $codeNormal 'revoke'
Log ('   B2 reuse same code -> status=' + (StatusFrom $rs2))
Log ('   B2 body=' + (BodyFrom $rs2) + '   (single-use: ok must be false)')
Log 'B3 delete_data (delete code):'
$rd = PostJson $codeDelete 'delete_data'
foreach ($l in $rd) { if ($l -ne '') { Log ('   ' + $l) } }
$rd2 = PostJson $codeDelete 'delete_data'
Log ('   B4 reuse status=' + (StatusFrom $rd2) + ' body=' + (BodyFrom $rd2) + '   (row gone -> ok false)')

# =====================================================
Log ''
Log '===== C) CONSTANT-TIME — wrong vs expired look equal ====='
function TimeCase($code, $action, $runs) {
  $times = @()
  for ($i = 0; $i -lt $runs; $i++) {
    ClearRateLimit
    $t = & curl.exe -s -o NUL -w '%{time_total}' -X POST -H 'Content-Type: application/json' --data-binary '{"action":"revoke","recovery_code":"' + $code + '"}' 'http://localhost:8091/api/verify/manage'
    $times += [double]$t
  }
  return $times
}
$tMal     = TimeCase 'GOO' 'revoke' 15
$tUnknown = TimeCase $codeUnknown 'revoke' 15
$tExpired = TimeCase $codeExpired 'revoke' 15
function Mean($arr) { $s=0.0; foreach ($v in $arr) { $s += $v }; return [math]::Round($s / $arr.Count, 4) }
function MinV($arr) { $m=1e9; foreach ($v in $arr) { if ($v -lt $m) { $m=$v } }; return [math]::Round($m,4) }
Log ('C1 malformed  mean_ms=' + (Mean $tMal) + ' min_ms=' + (MinV $tMal))
Log ('C2 unknown    mean_ms=' + (Mean $tUnknown) + ' min_ms=' + (MinV $tUnknown))
Log ('C3 expired    mean_ms=' + (Mean $tExpired) + ' min_ms=' + (MinV $tExpired))

# =====================================================
Log ''
Log '===== D) RATE LIMITING (expect 6th -> 429) ====='
ClearRateLimit
for ($i = 1; $i -le 6; $i++) {
  $st = PostStatus 'GOO' 'revoke'
  if ($i -eq 6) {
    $h = & curl.exe -s -i -X POST -H 'Content-Type: application/json' --data-binary '{"action":"revoke","recovery_code":"GOO"}' 'http://localhost:8091/api/verify/manage'
    Log ('D6 (final): status=' + $st)
    foreach ($l in $h) { if ($l -match 'Retry-After|rate_limited') { Log ('   ' + $l) } }
  } else {
    Log ('D' + $i + ': status=' + $st)
  }
}

# =====================================================
Log ''
Log '===== E) Server uptime sanity: /api/health ====='
Log (curl.exe -s 'http://localhost:8091/api/health')

# — stop server
$p = netstat -ano | findstr LISTENING | findstr :8091
foreach ($l in $p) {
  $t = $l.Trim() -split '\s+'
  $pidv = $t[$t.Count - 1]
  if ($pidv -match '^\d+$') { taskkill /F /PID $pidv 2>&1 | Out-Null }
}

Log ''
Log 'REPORT_WRITTEN'
Set-Content backend\tests\stage1-done.txt -Value 'done' -Encoding ascii