<template>
  <section aria-labelledby="sponsor-heading" class="sponsor-section">
    <div class="sponsor-stage">
      <div aria-hidden="true" class="sponsor-pattern" />
      <div class="sponsor-group">
        <div class="sponsor-copy">
          <p class="sponsor-eyebrow">Partner with us</p>
          <h2 id="sponsor-heading" class="sponsor-title">
            Reach Filipino Talent at the Right Moment.
          </h2>
          <p class="sponsor-text">
            {{ intro }}
          </p>
        </div>

        <ul class="sponsor-benefits">
          <li v-for="benefit in benefits" :key="benefit.title" class="sponsor-benefit">
            <span class="sponsor-benefit__icon">
              <i aria-hidden="true" :class="benefit.icon" />
            </span>
            <div>
              <h3>{{ benefit.title }}</h3>
              <p>{{ benefit.text }}</p>
            </div>
          </li>
        </ul>

        <ul v-if="displaySponsors.length > 0 || loading" class="sponsor-grid">
          <li v-for="n in (loading && displaySponsors.length === 0 ? 3 : 0)" :key="'skel-' + n" aria-hidden="true" class="sponsor-card__skeleton" />
          <li v-for="sponsor in displaySponsors" :key="sponsor.id || ('slot-' + sponsor.slot)">
            <SponsorCard :sponsor="sponsor" @click="onSponsorClick" />
          </li>
        </ul>
        <div class="sponsor-actions">
          <router-link class="ad-btn" to="/sponsor">
            <i aria-hidden="true" class="fas fa-envelope" />
            Become a Partner
          </router-link>
          <a
            v-if="whatsappUrl"
            aria-label="Chat on WhatsApp"
            class="ad-btn ad-btn--ghost"
            :href="whatsappUrl"
            rel="noopener noreferrer"
            target="_blank"
          >
            <i aria-hidden="true" class="fab fa-whatsapp" />WhatsApp
          </a>
          <a
            v-if="messengerUrl"
            aria-label="Message on Messenger"
            class="ad-btn ad-btn--ghost"
            :href="messengerUrl"
            rel="noopener noreferrer"
            target="_blank"
          >
            <i aria-hidden="true" class="fab fa-facebook-messenger" />Messenger
          </a>
        </div>
      </div>
    </div>
  </section>
</template>
<script>
  import { APP_LINKS } from '@/config/appLinks.js'
  import { trackSponsorClick, trackSponsorImpression } from '@/services/analyticsService.ts'
  import SponsorCard from '@/components/sponsors/SponsorCard.vue'

  const INTRO_TEXT =
    'Connect your brand with Filipino job seekers as they build professional resumes and prepare for their next career opportunities.'

  export default {
    name: 'SponsorSection',
    components: { SponsorCard },
    setup () {
      return { sponsors: [], openSlots: null, loading: false }
    },
    data () {
      return {
        intro: INTRO_TEXT,
        benefits: [
          {
            icon: 'fas fa-bullseye',
            title: 'Targeted Brand Exposure',
            text: 'Connect with Filipino job seekers during an important career-building moment.',
          },
          {
            icon: 'fas fa-file-alt',
            title: 'Resume Builder Sponsorship',
            text: 'Present your brand within the Resume Builder experience.',
          },
          {
            icon: 'fas fa-globe',
            title: 'Website Visibility',
            text: 'Build visibility across the Resume PH Careers website.',
          },
          {
            icon: 'fas fa-handshake',
            title: 'Partnership Opportunities',
            text: 'Explore a tailored partnership with the Resume PH Careers team.',
          },
        ],
        whatsappUrl: APP_LINKS.whatsapp || '',
        messengerUrl: APP_LINKS.messenger || '',
        impressed: {},
      }
    },
    computed: {
      displaySponsors () { return this.sponsors || [] },
    },
    watch: {
      sponsors: {
        immediate: true,
        handler (list) {
          this.$nextTick(() => {
            for (const s of (list || [])) {
              if (s.name && !this.impressed[s.id]) {
                this.impressed[s.id] = true
                trackSponsorImpression({ sponsor_id: s.id, slot: s.slot, platform: 'web' })
              }
            }
          })
        },
      },
    },
    methods: {
      onSponsorClick (sponsor) {
        trackSponsorClick({ sponsor_id: sponsor.id, slot: sponsor.slot, platform: 'web' })
      },
    },
  }
</script>

<style scoped>
@import './sponsors/sponsors-shared.css';
.sponsor-section {
  box-sizing: border-box;
  width: 100%;
  margin: 0;
  padding: 0;
  overflow: hidden;
  background: #f8fbf5;
  font-family: 'Poppins', sans-serif;
}
.sponsor-stage {
  box-sizing: border-box;
  position: relative;
  width: 100%;
  margin: 0;
  padding: clamp(4rem, 7vw, 6.5rem) clamp(1rem, 5vw, 5rem);
  overflow: hidden;
  background:
    radial-gradient(circle at 92% 8%, rgba(141, 198, 63, 0.16), transparent 28%),
    linear-gradient(135deg, #ffffff 0%, #f5faef 56%, #edf6e5 100%);
}
.sponsor-pattern {
  position: absolute;
  top: -8rem;
  right: -7rem;
  width: 28rem;
  height: 28rem;
  border: 1px solid rgba(141, 198, 63, 0.28);
  border-radius: 50%;
  box-shadow:
    0 0 0 3rem rgba(141, 198, 63, 0.06),
    0 0 0 6rem rgba(141, 198, 63, 0.035);
  pointer-events: none;
}
.sponsor-group {
  position: relative;
  z-index: 1;
  box-sizing: border-box;
  max-width: 1240px;
  margin: 0 auto;
  color: #242a26;
}
.sponsor-copy {
  max-width: 760px;
}
.sponsor-eyebrow {
  display: inline-block;
  margin: 0 0 0.6rem;
  padding: 0.2rem 0.8rem;
  border: 1px solid rgba(141, 198, 63, 0.38);
  border-radius: 999px;
  background: rgba(141, 198, 63, 0.12);
  color: #557d24;
  font-size: 0.7rem;
  font-weight: 600;
  letter-spacing: 0.1em;
  text-transform: uppercase;
}
.sponsor-title {
  margin: 0 0 0.6rem;
  font-size: clamp(1.8rem, 3.2vw, 3rem);
  font-weight: 800;
  line-height: 1.1;
  letter-spacing: 0.04em;
  text-transform: none;
}
.sponsor-text {
  max-width: 720px;
  margin: 0 0 1rem;
  font-size: 0.95rem;
  line-height: 1.65;
  color: #59615b;
}
.sponsor-benefits {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 1rem;
  margin: 2rem 0 2rem;
  padding: 0;
  list-style: none;
  font-size: 0.85rem;
  line-height: 1.55;
  color: rgba(255, 255, 255, 0.88);
}
.sponsor-benefit {
  display: flex;
  align-items: flex-start;
  gap: 1rem;
  min-width: 0;
  padding: 1.25rem;
  border: 1px solid #dde8d5;
  border-radius: 18px;
  background: rgba(255, 255, 255, 0.82);
  box-shadow: 0 10px 30px rgba(37, 54, 31, 0.06);
}
.sponsor-benefit__icon {
  display: grid;
  flex-shrink: 0;
  place-items: center;
  width: 2.5rem;
  height: 2.5rem;
  border-radius: 12px;
  background: #edf6e5;
  color: #5e9229;
}
.sponsor-benefit h3 {
  margin: 0 0 0.25rem;
  font-size: 1rem;
  font-weight: 700;
  color: #242a26;
}
.sponsor-benefit p {
  margin: 0;
  font-size: 0.84rem;
  line-height: 1.55;
  color: #657068;
}
.sponsor-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 1rem;
  margin: 0 0 1.5rem;
  padding: 0;
  list-style: none;
}
.sponsor-grid > li { min-width: 0; }
.sponsor-actions { display: flex; flex-wrap: wrap; gap: 0.6rem; margin-top: 0.25rem; }
.ad-btn {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  padding: 0.75rem 1.4rem;
  border-radius: 50px;
  background: linear-gradient(135deg, #8dc63f 0%, #6fa82e 100%);
  color: #14200a;
  font-size: 0.9rem;
  font-weight: 700;
  text-decoration: none;
  box-shadow: 0 4px 20px rgba(141, 198, 63, 0.35);
}
.ad-btn:hover { background: linear-gradient(135deg, #9dd44a 0%, #7db832 100%); }
.ad-btn--ghost {
  background: rgba(255, 255, 255, 0.65);
  border: 1.5px solid #a8bd98;
  color: #2f3a2a;
  box-shadow: none;
}
.ad-btn--ghost:hover { background: #fff; }
a:focus-visible { outline: 3px solid #8dc63f; outline-offset: 4px; border-radius: 12px; }
@media (max-width: 900px) {
  .sponsor-grid { grid-template-columns: minmax(0, 1fr); }
  .sponsor-stage { padding: 3.5rem 1rem 3rem; }
  .sponsor-benefits { grid-template-columns: minmax(0, 1fr); gap: 0.5rem; }
}
@media (max-width: 480px) {
  .sponsor-actions .ad-btn { flex: 1 1 100%; justify-content: center; }
}
@media (prefers-reduced-motion: reduce) {
  .sponsor-card__skeleton { animation: none; }
}
</style>
