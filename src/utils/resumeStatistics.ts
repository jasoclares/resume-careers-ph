export type JobCategory =
  | 'IT'
  | 'Healthcare'
  | 'Education'
  | 'Engineering'
  | 'Business'
  | 'Finance'
  | 'Hospitality'
  | 'Construction'
  | 'Government'
  | 'Sales and Marketing'
  | 'Manufacturing'
  | 'Transportation and Logistics'
  | 'Other'

export type CountryBucket = 'Philippines' | 'Overseas' | 'Other'
export type ExpBucket = '0-2_years' | '2-5_years' | '5-10_years' | '10+_years'
export type EducationLevel =
  | 'Elementary'
  | 'High School'
  | 'Vocational'
  | 'Diploma'
  | "Bachelor's"
  | "Master's"
  | 'Doctorate'
  | 'Other'
export type GradYearBucket = 'before_2000' | '2000-2009' | '2010-2019' | '2020+'
export type EmploymentType =
  | 'Full-time'
  | 'Part-time'
  | 'Contract'
  | 'Freelance'
  | 'Self-employed'
  | 'Other'

export interface ResumeStatisticsSource {
  personalInfo?: {
    rank?: string
    nationality?: string
    address?: string
  }
  experience?: Array<{
    position?: string
    duration?: string
    employmentType?: string
  }>
  education?: Array<{
    degree?: string
    year?: string
  }>
}

export interface ResumeStatisticsEvent {
  event_type: 'resume_downloaded'
  job_category: JobCategory | null
  country_bucket: CountryBucket | null
  exp_bucket: ExpBucket | null
  education_level: EducationLevel | null
  grad_year_bucket: GradYearBucket | null
  employment_type: EmploymentType | null
  event_at: string
}

const MONTH_INDEX: Record<string, number> = {
  jan: 0,
  january: 0,
  feb: 1,
  february: 1,
  mar: 2,
  march: 2,
  apr: 3,
  april: 3,
  may: 4,
  jun: 5,
  june: 5,
  jul: 6,
  july: 6,
  aug: 7,
  august: 7,
  sep: 8,
  sept: 8,
  september: 8,
  oct: 9,
  october: 9,
  nov: 10,
  november: 10,
  dec: 11,
  december: 11,
}

function clean (value: string | undefined | null): string {
  return (value || '').trim()
}

function firstFilled (
  items: Array<Record<string, string | undefined>> | undefined,
  key: string,
): string {
  if (!Array.isArray(items)) return ''
  for (const item of items) {
    const value = clean(item?.[key])
    if (value) return value
  }
  return ''
}

function normalized (value: string | undefined | null): string {
  return clean(value).toLowerCase()
}

export function bucketJobCategory (raw: string | undefined | null): JobCategory | null {
  const value = normalized(raw)
  if (!value) return null

  const groups: Array<[JobCategory, string[]]> = [
    ['IT', ['software', 'developer', 'programmer', 'information technology', 'it support', 'web', 'network', 'systems analyst', 'data analyst', 'cybersecurity']],
    ['Healthcare', ['healthcare', 'medical', 'nurse', 'doctor', 'physician', 'pharmacist', 'therapist', 'dentist', 'caregiver', 'clinic']],
    ['Education', ['teacher', 'instructor', 'professor', 'lecturer', 'tutor', 'education']],
    ['Engineering', ['engineer', 'engineering', 'architect', 'mechanical', 'civil', 'electrical', 'electronics']],
    ['Finance', ['finance', 'accountant', 'accounting', 'auditor', 'banking', 'bookkeeper']],
    ['Hospitality', ['hospitality', 'hotel', 'chef', 'cook', 'restaurant', 'tourism', 'food service']],
    ['Construction', ['construction', 'carpenter', 'mason', 'plumber', 'site supervisor']],
    ['Government', ['government', 'civil service', 'public service', 'barangay', 'local government']],
    ['Sales and Marketing', ['sales', 'marketing', 'business development', 'advertising']],
    ['Manufacturing', ['manufacturing', 'production', 'factory', 'quality control', 'assembler']],
    ['Transportation and Logistics', ['logistics', 'supply chain', 'transport', 'warehouse', 'dispatcher', 'driver', 'courier']],
    ['Business', ['business', 'management', 'operations', 'administrator', 'executive', 'project manager', 'human resources', ' hr ']],
  ]

  for (const [category, markers] of groups) {
    if (markers.some(marker => value.includes(marker.trim()))) return category
  }

  if (/^(other|professional|employee|worker|staff)$/.test(value)) return 'Other'
  return null
}

export function bucketCountry (
  nationality: string | undefined | null,
  address: string | undefined | null,
): CountryBucket | null {
  const nation = normalized(nationality)
  const location = normalized(address)

  if (/philippine|filipino|filipina/.test(nation) || /philippines|\bph\b/.test(location)) {
    return 'Philippines'
  }

  if (nation === 'other' || location === 'other') return 'Other'
  if (nation === 'unknown' || nation === 'n/a' || nation === 'na') return null

  const overseasMarkers = [
    'united states', ' usa ', 'canada', 'united kingdom', ' uk ',
    'australia', 'new zealand', 'singapore', 'japan', 'south korea',
    ' korea ', 'china', 'hong kong', 'taiwan', 'malaysia', 'indonesia',
    'thailand', 'vietnam', 'saudi arabia', 'united arab emirates', ' uae ',
    'qatar', 'kuwait', 'oman', 'bahrain', 'europe',
  ]
  const paddedLocation = ` ${location} `
  if (overseasMarkers.some(marker => paddedLocation.includes(marker))) return 'Overseas'

  if (nation && !/filipino|filipina|philippine/.test(nation)) return 'Overseas'
  return null
}

function parseDurationMonths (
  raw: string | undefined | null,
  now: Date,
): number | null {
  const value = normalized(raw)
  if (!value) return null

  const yearMonth = value.match(/(\d+)\s*(?:years?|yrs?)\s*(?:and\s*)?(\d+)\s*(?:months?|mos?)?/i)
  if (yearMonth) {
    const years = parseInt(yearMonth[1], 10)
    const months = yearMonth[2] ? parseInt(yearMonth[2], 10) : 0
    return years * 12 + months
  }

  const yearsOnly = value.match(/(\d+)\s*(?:years?|yrs?)/i)
  if (yearsOnly) return parseInt(yearsOnly[1], 10) * 12

  const monthsOnly = value.match(/(\d+)\s*(?:months?|mos?)/i)
  if (monthsOnly) return parseInt(monthsOnly[1], 10)

  const namedRange = value.match(
    /([a-z]{3,9})\s*(\d{4})\s*(?:-|–|—|\bto\b)\s*(present|current|[a-z]{3,9})\s*(\d{4})?/i,
  )
  if (namedRange) {
    const startMonth = MONTH_INDEX[namedRange[1].toLowerCase()]
    const startYear = parseInt(namedRange[2], 10)
    const endName = namedRange[3].toLowerCase()
    const endYear = namedRange[4]
      ? parseInt(namedRange[4], 10)
      : (endName === 'present' || endName === 'current' ? now.getFullYear() : startYear)
    const endMonth = endName === 'present' || endName === 'current'
      ? now.getMonth()
      : MONTH_INDEX[endName]

    if (startMonth !== undefined && endMonth !== undefined && endYear >= startYear) {
      return Math.max(0, (endYear - startYear) * 12 + (endMonth - startMonth) + 1)
    }
  }

  const yearRange = value.match(
    /(\d{4})\s*(?:-|–|—|\bto\b)\s*(?:(\d{4})|(present|current))/i,
  )
  if (yearRange) {
    const startYear = parseInt(yearRange[1], 10)
    const endYear = yearRange[2]
      ? parseInt(yearRange[2], 10)
      : now.getFullYear()
    if (endYear >= startYear) return (endYear - startYear) * 12
  }

  return null
}

export function bucketExperience (
  experience: ResumeStatisticsSource['experience'],
  now = new Date(),
): ExpBucket | null {
  if (!Array.isArray(experience)) return null

  let totalMonths = 0
  let parsedAny = false
  for (const item of experience) {
    const months = parseDurationMonths(item?.duration, now)
    if (months === null) continue
    parsedAny = true
    totalMonths += months
  }

  if (!parsedAny) return null
  if (totalMonths < 24) return '0-2_years'
  if (totalMonths < 60) return '2-5_years'
  if (totalMonths < 120) return '5-10_years'
  return '10+_years'
}

export function bucketEducationLevel (
  raw: string | undefined | null,
): EducationLevel | null {
  const value = normalized(raw)
  if (!value) return null
  if (value.includes('elementary')) return 'Elementary'
  if (value.includes('high school') || value.includes('secondary') || value.includes('senior high')) return 'High School'
  if (value.includes('vocational') || value.includes('technical')) return 'Vocational'
  if (value.includes('diploma') || value.includes('associate')) return 'Diploma'
  if (value.includes('bachelor') || /\bb\.?s(?:c)?\b/.test(value)) return "Bachelor's"
  if (value.includes('master') || /\bm\.?s(?:c)?\b/.test(value)) return "Master's"
  if (value.includes('doctor') || value.includes('doctorate') || value.includes('phd')) return 'Doctorate'
  if (value === 'other') return 'Other'
  return null
}

export function bucketGradYear (
  raw: string | number | undefined | null,
): GradYearBucket | null {
  if (raw === null || raw === undefined) return null
  const match = String(raw).match(/\b(19\d{2}|20\d{2})\b/)
  if (!match) return null
  const year = parseInt(match[1], 10)
  if (year < 2000) return 'before_2000'
  if (year < 2010) return '2000-2009'
  if (year < 2020) return '2010-2019'
  return '2020+'
}

export function bucketEmploymentType (
  raw: string | undefined | null,
): EmploymentType | null {
  const value = normalized(raw)
  if (!value) return null
  if (value.includes('full time') || value.includes('full-time')) return 'Full-time'
  if (value.includes('part time') || value.includes('part-time')) return 'Part-time'
  if (value.includes('contract')) return 'Contract'
  if (value.includes('freelance')) return 'Freelance'
  if (value.includes('self employed') || value.includes('self-employed')) return 'Self-employed'
  if (value === 'other') return 'Other'
  return null
}

function localDateString (date: Date): string {
  const year = date.getFullYear()
  const month = String(date.getMonth() + 1).padStart(2, '0')
  const day = String(date.getDate()).padStart(2, '0')
  return `${year}-${month}-${day}`
}

export function buildResumeStatistics (
  source: ResumeStatisticsSource,
  now = new Date(),
): ResumeStatisticsEvent {
  const experience = Array.isArray(source.experience) ? source.experience : []
  const education = Array.isArray(source.education) ? source.education : []
  const jobTitle = firstFilled(experience, 'position') || clean(source.personalInfo?.rank)

  return {
    event_type: 'resume_downloaded',
    job_category: bucketJobCategory(jobTitle),
    country_bucket: bucketCountry(
      source.personalInfo?.nationality,
      source.personalInfo?.address,
    ),
    exp_bucket: bucketExperience(experience, now),
    education_level: bucketEducationLevel(firstFilled(education, 'degree')),
    grad_year_bucket: bucketGradYear(firstFilled(education, 'year')),
    employment_type: bucketEmploymentType(firstFilled(experience, 'employmentType')),
    event_at: localDateString(now),
  }
}
