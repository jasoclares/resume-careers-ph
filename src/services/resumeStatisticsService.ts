import {
  buildResumeStatistics,
  ResumeStatisticsSource,
} from '@/utils/resumeStatistics'

export async function sendResumeStatisticsOnDownload (
  source: ResumeStatisticsSource,
  consentGranted = false,
): Promise<boolean> {
  if (!consentGranted) return false

  const event = buildResumeStatistics(source)
  try {
    const response = await fetch('/api/resume-statistics', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(event),
    })
    return response.ok
  } catch {
    return false
  }
}
