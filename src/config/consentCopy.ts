/**
 * Consent copy - SINGLE SOURCE OF TRUTH.
 *
 * Consent model (one-time modal, no toggles for trend sharing):
 *   - Trend sharing is requested exactly once through a first-launch modal
 *     with two equal actions: "Decline" (default / dismiss) and "Allow Sharing".
 *     On acceptance, `trends_consent = 'accepted'` is stored in localStorage
 *     (under `kabaro:trends-consent`) so the modal never reappears.
 *     On decline (or close), NOTHING is written to localStorage, so the modal
 *     reappears on the next launch until explicitly allowed. Declining sets no
 *     cookies and leaves every builder feature and PDF export fully functional.
 *   - The "Made with Resume PH Careers" credit badge is a separate, credit-only
 *     setting stored under `kabaro:consent`. It never enables trend sharing.
 *     The Allow button is brand olive green (#82b636) matching the header
 *     accent; the Decline button uses a soft secondary style (#c3c9d1 border
 *     with a subtle hover tint).
 *
 * The resume itself - including ALL personal details - NEVER leaves the
 * device: drafts live in localStorage and the PDF is rendered in the browser.
 * Only generalized resume statistics can leave, and only after the user
 * selects "Allow Sharing".
 */

export const CONSENT_COPY = {
  /** One-time first-launch trend consent modal (shown once, before anything is sent) */
  trendsTitle: 'Help improve resume-building insights',
  trendsBody: 'Resume PH Careers can share generalized resume statistics to help improve general insights for Filipino job seekers across industries.',
  trendsValueIntro: 'Only these broad categories are shared, derived on your device before anything is sent:',
  trendsValues: [
    'Job Category',
    'Country or Location Bucket',
    'Experience Range',
    'Credential Type',
    'Education Level',
    'Graduation Decade',
    'Employment Arrangement',
  ],
  trendsPrivacyNote: 'No personal information leaves your device: no names, photos, contact details, employer or school names, exact addresses, or resume JSON. Your resume itself is never uploaded, and declining changes nothing about how the builder works.',
  declineLabel: 'Decline',
  allowLabel: 'Allow Sharing',

  /** "Made with Resume PH Careers" credit badge (credit only — never enables trend sharing) */
  creditAddLabel: 'Add "Made with Resume PH Careers" to my resume',
  creditOnLabel: 'Made with Resume PH Careers',
  creditToggleTitle: 'Toggle the "Made with Resume PH Careers" credit line on your resume. This setting only controls the credit badge.',
}
