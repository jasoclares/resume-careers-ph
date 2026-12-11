// Lightweight analytics stub for the Verified badge flow (Stage 3).
//
// Design constraint: the analytics sink for THIS feature receives exactly ONE
// event — "verification_completed" — and its payload is intentionally minimal:
//   { is_verified_seafarer: true } plus operational metadata (timestamp, mode,
//   anonymous event id). No PII, no document data, no certificate numbers,
// no rank/nationality. That contract is enforced HERE so a future real provider
// can be dropped in without touching components.
//
// NOTE: This file is intentionally a stub. There is no existing analytics layer
// in this frontend (grep for track/gtag/analytics returns nothing). When a real
// analytics provider is selected, swap the body of `trackEvent` for that
// provider's call — keep the payload below unchanged.

import { buildMarketDataBuckets, MarketDataSource } from '@/utils/resumeBuckets'

const DEV_MODE = (import.meta as { env?: { DEV?: boolean } }).env?.DEV ?? false

// Operational-only metadata. Never accepts PII.
interface OperationalMeta {
  timestamp: string // ISO 8601, client clock
  client: 'web'
  mode: 'mock' | 'sandbox' | 'live'
  event_id: string // anonymous idempotency key
}

interface VerificationCompletedPayload {
  is_verified_seafarer: boolean
  meta: OperationalMeta
}

/**
 * The single event this feature emits to analytics. Strictly PII-free.
 * Any future caller passing extra fields will break this signature on purpose:
 * the badge flow is forbidden from sending PII to analytics.
 */
export function trackVerificationCompleted (payload: VerificationCompletedPayload): void {
  if (payload.is_verified_seafarer !== true) return
  if (payload.meta.client !== 'web') return

  const event = {
    name: 'verification_completed',
    ...payload,
  }

  // Always POST to the analytics endpoint. DEV_MODE no longer short-circuits
  // to a console.echo stub: the fetch must run in every mode so event delivery
  // is consistent across environments. Failures are silent — analytics must
  // never break the verified-badge UX.
  try {
    fetch('/api/analytics/event', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(event),
    }).catch(() => {})
  } catch (e) {
    console.error('analytics event failed:', e)
  }
}

/**
 * Market-data sharing (Phase 2, Stage 4 consent — default OFF).
 *
 * Maps the approved five resume fields into PII-free buckets and POSTs them to
 * the operational analytics endpoint. STRICT DATA ISOLATION:
 *   - Input is `MarketDataSource`, which by construction has NO vessel/company/
 *     school/skills/raw-duration fields (see resumeBuckets.ts).
 *   - Only the five bucketed values are transmitted; raw text never leaves.
 *   - Caller MUST gate this on the user's market-data consent (default OFF).
 */
export async function trackMarketDataContribution (
  source: MarketDataSource,
  meta: { client: 'web'; mode: 'mock' | 'sandbox' | 'live'; event_id?: string; timestamp?: string },
): Promise<boolean> {
  if (meta.client !== 'web') return false

  const buckets = buildMarketDataBuckets(source)
  const event = {
    event_type: 'verification_completed',
    rank_class: buckets.rank_class,
    exp_bucket: buckets.exp_bucket,
    cert_class: buckets.cert_class,
    education_level: buckets.education_level,
    grad_year_bucket: buckets.grad_year_bucket,
    event_at: new Date().toISOString().slice(0, 10),
  }

  try {
    const res = await fetch('/api/analytics/event', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(event),
    })
    return res.ok
  } catch (e) {
    console.error('analytics event failed:', e)
    return false
  }

  try {
    const res = await fetch('/api/analytics/event', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(event),
    })
    return res.ok
  } catch (e) {
    console.error('analytics event failed:', e)
    return false
  }
}

/**
 * Sponsor aggregate counters (impression / click).
 * Payload: { sponsor_id, slot, platform, date }. No user identifiers,
 * no fingerprinting — server stores per-sponsor per-day per-platform
 * counters only. Safe to call without trends consent; failures are silent.
 */
function sponsorStatBody (
  eventType: 'sponsor_impression' | 'sponsor_click',
  detail: { sponsor_id?: string; slot?: number; platform?: string },
): Record<string, unknown> | null {
  const sid = String(detail.sponsor_id || '')
  const slot = Number(detail.slot) || 0
  const platform = detail.platform === 'android' ? 'android' : 'web'
  if (!/^[a-z0-9-]{1,64}$/.test(sid) || slot < 1 || slot > 6) return null
  return {
    event_type: eventType,
    sponsor_id: sid,
    slot,
    platform,
    date: new Date().toISOString().slice(0, 10),
  }
}

async function sendSponsorStat (
  eventType: 'sponsor_impression' | 'sponsor_click',
  detail: { sponsor_id?: string; slot?: number; platform?: string },
): Promise<void> {
  const body = sponsorStatBody(eventType, detail)
  if (!body) return
  try {
    await fetch('/api/analytics/event', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(body),
    })
  } catch {
    /* silent — stats must never break UX */
  }
  if (DEV_MODE) console.debug('[analytics] sponsor stat', body)
}

export function trackSponsorImpression (
  detail: { sponsor_id?: string; slot?: number; platform?: string },
): void {
  void sendSponsorStat('sponsor_impression', detail)
}

export function trackSponsorClick (
  detail: { sponsor_id?: string; slot?: number; platform?: string },
): void {
  void sendSponsorStat('sponsor_click', detail)
}

/**
 * Trends analytics trigger invoked when the user downloads a PDF resume.
 *
 * Fire-and-forget so that download UX is never blocked by analytics.
 * Sends the five anonymous trend buckets to the same endpoint as
 * sendTrendsOnce(), but does NOT update localStorage consent state.
 * The caller must explicitly pass consentGranted=true.
 */
export async function sendTrendsOnDownload (
  source: MarketDataSource,
  consentGranted = false,
): Promise<void> {
  if (!consentGranted) return
  try {
    // Only log in dev mode; siloed feature flag prevents leaking
    if (DEV_MODE) {
      // eslint-disable-next-line no-console
      console.debug('[analytics] trends_on_download', source)
    }
    // The caller has confirmed explicit consent. Fire the download event
    // without changing the existing one-time consent state.
    await trackMarketDataContribution(source, { client: 'web', mode: 'live', event_id: `download-${Date.now()}` })
  } catch (e) {
    /* silent failure — download must never break */
    if (DEV_MODE) {
      console.error('[analytics] trends_on_download failed:', e)
    }
  }
}
