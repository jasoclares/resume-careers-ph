/**
 * Stage D — verify-mode race gate test (Node, real service module).
 *
 * Proves the Step 1 → Step 2 transition can no longer run on a stale/unresolved
 * mode: a rapid "I consent" click fired BEFORE the /api/health round-trip
 * completes is HELD until the mode is resolved, then proceeds with the mode
 * the backend actually reported — never the component's initial value.
 *
 * Run:  node --experimental-strip-types backend/tests/stage_d_mode_gate.test.mjs
 */
import { resolveVerifyMode, getVerifyMode, currentVerifyMode, resetVerifyModeGate } from '../../src/services/verifyMode.ts'
import { strict as assert } from 'node:assert'

let pass = 0
let fail = 0
function check (name, ok, detail = '') {
  console.log((ok ? 'PASS' : 'FAIL') + '  ' + name + (detail ? '  [' + detail + ']' : ''))
  ok ? pass++ : fail++
}

/** A fetch stub whose response we control (like a slow /api/health). */
function deferredHealth (mode) {
  let calls = 0
  let resolveHealth
  const health = new Promise((res) => { resolveHealth = res })
  const fetchImpl = (url) => {
    calls++
    return url === '/api/health'
      ? health.then(() => ({ json: () => Promise.resolve({ verify_mode: mode }) }))
      : Promise.reject(new Error('unexpected fetch: ' + url))
  }
  return { fetchImpl, finish: () => resolveHealth(true), hitCount: () => calls }
}

// ── CORE RACE SCENARIO ────────────────────────────────────────────────────
// This mirrors the component exactly:
//   openBadgeDialog()  → getVerifyMode()            (kicks health round-trip)
//   user instantly clicks "I consent" → onConsentIdentityLike() awaits the
//   SAME promise, so it must NOT proceed until health resolves.
resetVerifyModeGate()
{
    const { fetchImpl, finish, hitCount } = deferredHealth('mock') // prod misconfig case
  getVerifyMode(fetchImpl) // openBadgeDialog kicks the round-trip
  let clickSettled = false
  const click = (async () => {
    const mode = await getVerifyMode(fetchImpl) // fast "I consent" click
    clickSettled = true
    return mode
  })()
  click.then(() => { clickSettled = true })

  // Now the backend answers: mock (production env var was NOT set).
  finish()
  const mode = await click
  check('R3 click resolved to backend-reported mode (mock)', mode === 'mock', 'mode=' + mode)
  check('R4 after resolution currentVerifyMode() is known', currentVerifyMode() === 'mock', String(currentVerifyMode()))
  check('R5 no mismatch: mock → NOT the manual-upload path', mode !== 'manual')
  check('R6 gate shared: ONE health fetch for kick + click', hitCount() === 1, 'calls=' + hitCount())
}

// ── HEALTHY PATH: backend on manual → click lands on manual ────────────────
resetVerifyModeGate()
{
  const { fetchImpl, finish } = deferredHealth('manual')
  getVerifyMode(fetchImpl)      // openBadgeDialog
  let clickSettled = false
  const click = (async () => {
    const mode = await getVerifyMode(fetchImpl) // instant click
    clickSettled = true
    return mode
  })()
  // microtask-round-trip so the pending promise has been awaited; it MUST still
  // be unresolved because health hasn't been allowed to resolve yet.
  await new Promise(r => setImmediate(r))
  check('R7 before resolution click held (manual case)', clickSettled === false, 'settled=' + clickSettled)
  finish()
  const mode = await click
  check('R8 resolved to manual (upload UI path)', mode === 'manual', 'mode=' + mode)
  check('R9 currentVerifyMode() === manual', currentVerifyMode() === 'manual')
}

// ── FAILURE SAFETY: health down → resolves mock (upload UI hidden) ────────
resetVerifyModeGate()
{
  const fetchImpl = () => Promise.reject(new Error('offline'))
  const click = (async () => await getVerifyMode(fetchImpl))()
  const mode = await click
  check('R10 health failure → conservative mock (no dead-end upload)', mode === 'mock', 'mode=' + mode)
}

console.log('\nRESULT: ' + pass + ' passed, ' + fail + ' failed')
process.exit(fail === 0 ? 0 : 1)