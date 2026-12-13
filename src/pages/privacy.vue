<template>
  <LegalDocument
    accent="on your device"
    back-link="/"
    class="privacy-page"
    :contact="contact"
    eyebrow="Privacy"
    intro="Resume PH Careers is a free, browser-based resume builder. It requires no account. This policy explains what data the app handles, what stays on your device, and the one optional feature that sends anonymous stats."
    :sections="sections"
    show-toc
    :title="'Your data stays\u00A0'"
  >
    <template #top>
      <div class="npc-card">
        <div aria-hidden="true" class="npc-grain" />
        <div aria-hidden="true" class="npc-glow" />

        <div class="npc-inner">
          <div aria-hidden="true" class="npc-icon">
            <i class="fas fa-shield-alt" />
          </div>
          <div class="npc-copy">
            <h2>Operated by the Resume PH Careers team</h2>
            <p>
              Resume PH Careers is built and operated by a Philippine-based team
              committed to protecting your personal data under the Data Privacy Act of 2012.
            </p>
          </div>
        </div>
      </div>
    </template>
  </LegalDocument>
</template>

<script>
  import LegalDocument from '@/components/legal/LegalDocument.vue'
  import { APP_LINKS } from '@/config/appLinks.js'
  import '@/styles/support-pages.css'

  const supportEmail = (APP_LINKS.supportEmail || '').trim()
  const validSupportEmail = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(supportEmail)
    ? supportEmail
    : ''
  const supportLink = validSupportEmail
    ? {
      label: `Email ${validSupportEmail}`,
      href: `mailto:${validSupportEmail}`,
    }
    : null

  export default {
    name: 'PrivacyPage',
    components: {
      LegalDocument,
    },

    data () {
      return {
        contact: validSupportEmail
          ? {
            text: 'Questions about your data or this privacy policy? Contact us.',
            hrefLabel: 'Contact support',
            href: `mailto:${validSupportEmail}`,
          }
          : null,
        sections: [
          {
            id: 'privacy-policy',
            title: 'I. Privacy Policy & On-Device Processing',
            lead: 'Resume PH Careers processes personal data in line with the principles of transparency, legitimate purpose, and proportionality under RA 10173.',
            items: [
              {
                text: `No account system. The app does not ask for registration, an email address, username, or password.`,
              },
              {
                text: `On-device processing. Everything you enter — name, photo, contact details, date of birth, address, job title, work experience, education, skills, and projects — is processed entirely in your browser.`,
              },
              {
                text: `Local storage only. Your resume is stored locally in your browser's localStorage. It is never sent to, collected by, or stored on any server.`,
              },
              {
                text: `Local PDF generation. The PDF is created locally on your device. No copy of your resume exists outside your device and your download folder.`,
              },
              {
                text: `No third-party sharing. Your personal information is never sold, rented, traded, or shared. What you do with the finished PDF is up to you.`,
              },
              {
                text: `Support emails. If you email us, we use what you send only to reply to you. We send no marketing messages.`,
              },
              {
                text: `Two exceptions. The only data that can leave your device is the optional, anonymous trend submission in Section II and the anonymous sponsor counters in Section III.`,
              },
            ],
          },
          {
            id: 'industry-trends',
            title: 'II. Optional Anonymous Trends & Stats',
            lead: 'A first-launch prompt asks for your consent before anything is sent.',
            items: [
              {
                text: `Consent prompt. You can choose whether to allow sharing on launch. Nothing is sent unless you explicitly choose to allow sharing.`,
              },
              {
                text: `No personal information. If you allow it, only broad aggregated categories are sent: Job Category, Country or Location Bucket, Experience Range, Credential Type, Education Level, Graduation Decade, and Employment Arrangement. No name, email, user ID, device identifier, tracking pixels, exact address, employer or school name, or resume JSON is attached.`,
              },
              {
                text: `Generalized on your device. Each value is reduced to a broad bucket on your device first. Free-text fields such as employer, workplace, and school names, skills, job descriptions, and certificate numbers are never read by the trend feature.`,
              },
              {
                text: `Declining costs you nothing. If you decline or close the prompt, nothing is sent and every feature works as before.`,
              },
              {
                text: `Consent & Data Control. Trend sharing is based on your consent under Section 12(a) of the Data Privacy Act of 2012 (RA 10173). The first-launch prompt asks for permission, and declining or closing it sends nothing.`,
                link: supportLink,
              },
            ],
          },
          {
            id: 'cookies',
            title: 'III. Storage & Local Data',
            items: [
              {
                text: `No cookies or trackers. We do not use advertising or tracking cookies, tracking pixels, or third-party marketing or analytics scripts.`,
              },
              {
                text: `Local storage is used for:`,
                subitems: [
                  'Autosaving your resume draft locally on your device.',
                  'Remembering your settings and credit choices.',
                  'Remembering your privacy preferences.',
                ],
              },
              {
                text: `Sponsor statistics. When a sponsor card is shown or tapped, the app sends an anonymous counter (sponsor ID, card position, platform, and date only) to our own server. These are aggregate counts only — no name, email, user ID, device identifier, or browsing history is attached, and the counters cannot identify you. This data is processed by us only and is never sold or shared with third parties or advertisers.`,
              },
              {
                text: `Deleting your data. Use the "Clear" button in the builder or clear your browser site data. Deletion is permanent.`,
              },
            ],
          },
          {
            id: 'your-rights',
            title: 'IV. Your Rights',
            items: [
              {
                text: `Under the Data Privacy Act of 2012 (RA 10173), you have the right to be informed, to object, to access, to rectify, to suspend, withdraw or order the blocking or removal of your data, to be indemnified for damages, and to data portability.`,
              },
              {
                text: `Because your resume is stored only on your device, you can view, correct, or erase it yourself at any time. No request to us is needed.`,
              },
              {
                text: `Emails you send us are kept only as long as needed to resolve your concern and are deleted on request. To exercise your rights, contact us. You may also file a complaint with the National Privacy Commission.`,
                link: supportLink,
              },
            ],
          },
        ],
      }
    },
  }
</script>

<style scoped>
* { box-sizing: border-box; }

/* ─── NPC registration card ───────────────────────────── */
.npc-card {
  position: relative;
  overflow: hidden;
  background: #1a2010;
  border-radius: 24px;
  padding: 2.25rem;
  box-shadow: 0 20px 60px rgba(26, 32, 16, 0.3);
  margin-bottom: 1.75rem;
}

.npc-grain {
  position: absolute;
  inset: -50%;
  width: 200%;
  height: 200%;
  background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 256 256' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.85' numOctaves='4' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)' opacity='1'/%3E%3C/svg%3E");
  opacity: 0.04;
  pointer-events: none;
  z-index: 0;
}

.npc-glow {
  position: absolute;
  top: -60px;
  right: -60px;
  width: 320px;
  height: 320px;
  background: radial-gradient(ellipse, rgba(141, 198, 63, 0.22) 0%, transparent 70%);
  pointer-events: none;
  z-index: 0;
  animation: npc-glow-pulse 5s ease-in-out infinite;
}

@keyframes npc-glow-pulse {
  0%, 100% { opacity: 0.7; transform: scale(1); }
  50%       { opacity: 1;   transform: scale(1.1); }
}

@media (prefers-reduced-motion: reduce) {
  .npc-glow { animation: none; }
}

.npc-inner {
  position: relative;
  z-index: 1;
  display: flex;
  align-items: flex-start;
  gap: 1.25rem;
}

.npc-icon {
  flex-shrink: 0;
  width: 58px;
  height: 58px;
  border-radius: 17px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: rgba(141, 198, 63, 0.15);
  color: #8dc63f;
  font-size: 1.6rem;
  box-shadow: 0 4px 16px rgba(141, 198, 63, 0.2);
}

.npc-copy {
  flex: 1;
}

.npc-copy h2 {
  margin: 0 0 0.4rem;
  font-size: 1.2rem;
  font-weight: 700;
  color: #fff;
  line-height: 1.35;
}

.npc-copy p {
  margin: 0 0 0.6rem;
  font-size: 0.92rem;
  color: rgba(255, 255, 255, 0.82);
  line-height: 1.65;
}

.npc-reg-no {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  margin-top: 0.35rem;
  padding: 0.35rem 0.9rem;
  border: 1px solid rgba(141, 198, 63, 0.35);
  border-radius: 50px;
  background: rgba(141, 198, 63, 0.1);
  color: #8dc63f;
  font-family: 'Roboto Mono', 'Consolas', monospace;
  font-size: 0.82rem;
  font-weight: 600;
  letter-spacing: 0.02em;
}

.npc-reg-no::before {
  content: '';
  width: 8px;
  height: 8px;
  border-radius: 50%;
  background: #8dc63f;
  box-shadow: 0 0 0 3px rgba(141, 198, 63, 0.25);
}

@media (max-width: 600px) {
  .npc-card {
    padding: 1.75rem 1.5rem;
  }

  .npc-inner {
    flex-direction: column;
    gap: 0.9rem;
  }
}
</style>
