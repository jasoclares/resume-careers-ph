/**
 * Market-data bucketing (Phase 2).
 *
 * Derives NON-IDENTIFYING buckets from exactly FIVE approved resume fields:
 *   rank/position, experience duration, certificate title, degree, grad year.
 *
 * STRICT BOUNDARY: the input interface `MarketDataSource` has NO fields for
 * vessel, company, school, skills, description, or raw free-text. The module
 * never reads them — the only "raw text" handled is experience duration,
 * parsed to months and immediately discarded; only `exp_bucket` leaves.
 */

export type CertClass = 'STCW' | 'COC' | 'Medical' | 'Safety' | 'Other'
export const CERT_CLASSES: readonly CertClass[] = ['STCW', 'COC', 'Medical', 'Safety', 'Other']

export type EducationLevel =
  | 'High School' | 'Diploma' | 'Associate' | 'Bachelor' | 'Master' | 'Doctorate' | 'Other'
export const EDUCATION_LEVELS: readonly EducationLevel[] =
  ['High School', 'Diploma', 'Associate', 'Bachelor', 'Master', 'Doctorate', 'Other']

export type GradYearBucket = 'before_2000' | '2000-2009' | '2010-2019' | '2020+'
export const GRAD_YEAR_BUCKETS: readonly GradYearBucket[] =
  ['before_2000', '2000-2009', '2010-2019', '2020+']

export type ExpBucket = '0-2_years' | '2-5_years' | '5-10_years' | '10-15_years' | '15+_years'

export type RankClass =
  | 'Captain' | 'Chief Mate' | '2nd Officer' | '3rd Officer'
  | 'Chief Engineer' | '2nd Engineer' | '3rd Engineer'
  | 'Bosun' | 'AB Seafarer' | 'Oiler' | 'Other'

// Narrow, approved input — only these five fields exist here.
export interface MarketDataSource {
  personalInfo?: { rank?: string }
  experience?: Array<{ duration?: string }>
  projects?: Array<{ title?: string }>
  education?: Array<{ degree?: string; year?: string }>
}

export interface MarketDataBuckets {
  rank_class: RankClass | null
  exp_bucket: ExpBucket | null
  cert_class: CertClass | null
  education_level: EducationLevel | null
  grad_year_bucket: GradYearBucket | null
}

// ── Mappers ────────────────────────────────────────────────────────────────

function clean (s: string | undefined | null): string {
  return (s || '').trim()
}

export function bucketRank (raw: string | undefined | null): RankClass | null {
  const s = clean(raw).toLowerCase()
  if (!s) return null
  const map: Array<[string, RankClass]> = [
    // ── Deck / navigation ───────────────────────────────────────
    ['captain', 'Captain'], ['master', 'Captain'], ['master mariner', 'Captain'],
    ['chief mate', 'Chief Mate'], ['chief officer', 'Chief Mate'], ['1st mate', 'Chief Mate'],
    ['first mate', 'Chief Mate'], ['1st officer', 'Chief Mate'], ['first officer', 'Chief Mate'],
    ['2nd mate', '2nd Officer'], ['second mate', '2nd Officer'], ['2nd officer', '2nd Officer'],
    ['second officer', '2nd Officer'],
    ['3rd mate', '3rd Officer'], ['third mate', '3rd Officer'], ['3rd officer', '3rd Officer'],
    ['third officer', '3rd Officer'],
    ['4th mate', '3rd Officer'], ['4th officer', '3rd Officer'], ['fourth mate', '3rd Officer'],
    ['fourth officer', '3rd Officer'],
    ['bosun', 'Bosun'], ['boatswain', 'Bosun'],
    ['ab', 'AB Seafarer'], ['able seaman', 'AB Seafarer'], ['seafarer', 'AB Seafarer'],
    ['oiler', 'Oiler'],
    // ── Engineering (watch) ─────────────────────────────────────
    ['chief engineer', 'Chief Engineer'],
    ['1st engineer', 'Chief Engineer'], ['first engineer', 'Chief Engineer'],
    ['2nd engineer', '2nd Engineer'], ['second engineer', '2nd Engineer'],
    ['2nd assistant engineer', '2nd Engineer'], ['second assistant engineer', '2nd Engineer'],
    ['3rd engineer', '3rd Engineer'], ['third engineer', '3rd Engineer'],
    ['3rd assistant engineer', '3rd Engineer'], ['third assistant engineer', '3rd Engineer'],
    ['4th engineer', '3rd Engineer'], ['4th assistant engineer', '3rd Engineer'],
    ['fourth engineer', '3rd Engineer'], ['fourth assistant engineer', '3rd Engineer'],
  ]
  for (const [key, rank] of map) {
    if (s.includes(key)) return rank
  }
  return 'Other'
}
/** Parse "Jan 2022 – Dec 2023" (or "2022-2023", "2 years", "24 months") → months. */
export function durationToMonths (raw: string | undefined | null): number | null {
  const s = clean(raw)
  if (!s) return null
  const twoYears = s.match(/(\d{4})\s*[-–—to]\s*(\d{4})/i)
  if (twoYears) {
    const y1 = parseInt(twoYears[1], 10)
    const y2 = parseInt(twoYears[2], 10)
    if (y2 >= y1) return Math.max(0, (y2 - y1) * 12)
  }
  const yearMonths = s.match(/(\d{4})-(\d{2})\s*[-–—to]\s*(\d{4})-(\d{2})/i)
  if (yearMonths) {
    const y1 = parseInt(yearMonths[1], 10)
    const m1 = parseInt(yearMonths[2], 10)
    const y2 = parseInt(yearMonths[3], 10)
    const m2 = parseInt(yearMonths[4], 10)
    return Math.max(0, (y2 - y1) * 12 + (m2 - m1))
  }
  const yearsTxt = s.match(/(\d+)\s*years?/i)
  if (yearsTxt) return parseInt(yearsTxt[1], 10) * 12
  const monthsTxt = s.match(/(\d+)\s*months?/i)
  if (monthsTxt) return parseInt(monthsTxt[1], 10)
  return null
}

export function bucketExp (months: number | null): ExpBucket | null {
  if (months === null || months < 0) return null
  if (months < 24) return '0-2_years'
  if (months < 60) return '2-5_years'
  if (months < 120) return '5-10_years'
  if (months < 180) return '10-15_years'
  return '15+_years'
}

export function bucketCertClass (raw: string | undefined | null): CertClass | null {
  const s = clean(raw)
  if (!s) return null
  const l = s.toLowerCase()
  if (l.includes('stcw')) return 'STCW'
  if (l.includes('coc') || l.includes('competency')) return 'COC'
  if (l.includes('medical') || l.includes('fitness') || l.includes('health')) return 'Medical'
  if (l.includes('safety') || l.includes('survival')) return 'Safety'
  return 'Other'
}

export function bucketEducationLevel (raw: string | undefined | null): EducationLevel | null {
  const s = clean(raw)
  if (!s) return null
  const l = s.toLowerCase()
  if (l.includes('high school') || l.includes('secondary')) return 'High School'
  if (l.includes('diploma')) return 'Diploma'
  if (l.includes('associate')) return 'Associate'
  if (l.includes('bachelor') || l.includes('b.s') || l.includes('bsc')) return 'Bachelor'
  if (l.includes('master') || l.includes('m.s') || l.includes('msc')) return 'Master'
  if (l.includes('phd') || l.includes('doctor') || l.includes('doctorate')) return 'Doctorate'
  return 'Other'
}

export function bucketGradYear (raw: string | number | undefined | null): GradYearBucket | null {
  if (raw === null || raw === undefined) return null
  const year = parseInt(String(raw).replace(/\D/g, ''), 10)
  if (!year || year < 1900 || year > 2100) return null
  if (year < 2000) return 'before_2000'
  if (year < 2010) return '2000-2009'
  if (year < 2020) return '2010-2019'
  return '2020+'
}

export function buildMarketDataBuckets (src: MarketDataSource): MarketDataBuckets {
  const first = (arr: unknown[] | undefined, pick: (x: any) => string): string =>
    (Array.isArray(arr) ? arr.map(pick).map(x => (x || '').trim()).find(Boolean) : '') || ''
  const durationRaw = first(src.experience, it => it?.duration)
  const certRaw = first(src.projects, it => it?.title)
  const degreeRaw = first(src.education, it => it?.degree)
  const yearRaw = first(src.education, it => it?.year)
  return {
    rank_class: bucketRank(src.personalInfo?.rank),
    exp_bucket: bucketExp(durationToMonths(durationRaw)),
    cert_class: bucketCertClass(certRaw),
    education_level: bucketEducationLevel(degreeRaw),
    grad_year_bucket: bucketGradYear(yearRaw),
  }
}
