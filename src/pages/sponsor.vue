<template>
  <div class="sponsor-page">
    <GlobalHeader />

    <section class="sponsor-hero">
      <div aria-hidden="true" class="sponsor-hero__glow" />

      <div class="sponsor-hero__content">
        <p class="sponsor-eyebrow">
          <span class="eyebrow-line" />
          For Filipino businesses &amp; career organizations
          <span class="eyebrow-line" />
        </p>
        <h1>Sponsor Resume PH Careers</h1>
        <p class="sponsor-intro">
          Reach Filipino job seekers at the moment they&rsquo;re preparing for their next career opportunity.
        </p>
        <a class="sponsor-cta__btn sponsor-hero__btn" v-if="supportEmail" :href="mailtoHref" rel="noopener noreferrer">
          <i aria-hidden="true" class="fas fa-envelope" /> Become a sponsor
        </a>
      </div>
    </section>

    <main class="sponsor-main">
      <div class="sponsor-container">
        <section class="sponsor-section" data-reveal>
          <h2>Who you reach</h2>
          <p>
            Filipino job seekers building or updating their resumes while preparing
            for private-sector, government, or other career opportunities.
          </p>
          <ul class="sponsor-audience">
            <li>Fresh graduates and experienced professionals</li>
            <li>Private-sector and government applicants</li>
            <li>Career shifters and entry-level job seekers</li>
          </ul>
        </section>

        <section class="sponsor-section" data-reveal>
          <h2>Who can sponsor</h2>
          <p>Employers, recruitment organizations, education providers, and other Filipino businesses that want to reach job seekers preparing their resumes.</p>
        </section>

        <section class="sponsor-section sponsor-section--wide" data-reveal>
          <div class="what-grid">
            <div>
              <h2>What you get</h2>
              <p>Your logo, name, tagline, and link can appear in a “Sponsored” popup when users open the Resume PH Careers resume builder at <a href="https://resume.ph.careers/" rel="noopener noreferrer" target="_blank">https://resume.ph.careers/</a>.</p>
            </div>
            <div class="popup-preview">
              <p class="popup-preview__label">How your sponsor popup looks</p>
              <div class="popup-preview__card">
                <span class="popup-preview__sponsored">Sponsored</span>
                <div class="popup-preview__row">
                  <span class="popup-preview__logo">Your logo</span>
                  <div class="popup-preview__text">
                    <strong class="popup-preview__name">Your Company Name</strong>
                    <span class="popup-preview__tagline">Your short tagline</span>
                  </div>
                  <span class="popup-preview__visit">Visit</span>
                </div>
              </div>
            </div>
          </div>
        </section>

        <section class="sponsor-section sponsor-section--wide" data-reveal>
          <h2>How it works</h2>
          <ol class="sponsor-steps">
            <li
              v-for="(step, index) in steps"
              :key="index"
              class="sponsor-steps__item"
            >
              <span class="sponsor-steps__num">{{ index + 1 }}</span>
              <span class="sponsor-steps__text">{{ step }}</span>
            </li>
          </ol>
        </section>

        <section class="sponsor-section sponsor-section--wide" data-reveal>
          <h2>Sponsorship details</h2>
          <p>Pricing and availability are confirmed directly with the team. Contact us for current details.</p>
        </section>
      </div>
    </main>

    <section class="sponsor-cta" data-reveal>
      <div aria-hidden="true" class="sponsor-cta__glow" />

      <div class="sponsor-cta__inner">
        <h2>Interested? Get in touch.</h2>
        <a class="sponsor-cta__btn" v-if="supportEmail" :href="mailtoHref" rel="noopener noreferrer"><i aria-hidden="true" class="fas fa-envelope" /> Become a sponsor</a>
      </div>
    </section>

    <GlobalFooter />
  </div>
</template>

<script>
  import GlobalHeader from '@/components/global/GlobalHeader.vue'
  import GlobalFooter from '@/components/global/GlobalFooter.vue'
  import { APP_LINKS } from '@/config/appLinks.js'

  export default {
    name: 'SponsorPage',
    components: { GlobalHeader, GlobalFooter },
    data () {
      return {
        steps: [
          'Contact us',
          'We confirm your details',
          'Send your logo, name, tagline and website link (https)',
          'The team confirms the approved placement and next steps',
        ],
        revealObserver: null,
        robotsMeta: null,
        robotsCreated: false,
        robotsPrevious: null,
      }
    },
    computed: {
      supportEmail () {
        const email = (APP_LINKS.supportEmail || '').trim()
        return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email) ? email : ''
      },
      mailtoHref () {
        const subject = encodeURIComponent('Sponsor Inquiry')
        return `mailto:${this.supportEmail}?subject=${subject}`
      },
    },
    mounted () {
      // noindex belongs in <head>. Reuse an existing robots tag if there is one
      // (so we never end up with two conflicting tags) and restore it on leave.
      const existing = document.head.querySelector('meta[name="robots"]')
      if (existing) {
        this.robotsPrevious = existing.getAttribute('content')
        existing.setAttribute('content', 'noindex')
        this.robotsMeta = existing
        this.robotsCreated = false
      } else {
        const meta = document.createElement('meta')
        meta.setAttribute('name', 'robots')
        meta.setAttribute('content', 'noindex')
        document.head.appendChild(meta)
        this.robotsMeta = meta
        this.robotsCreated = true
      }

      const items = this.$el.querySelectorAll('[data-reveal]')
      const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches

      if (reduceMotion || typeof IntersectionObserver === 'undefined') {
        items.forEach(el => el.classList.add('is-visible'))
        return
      }

      const observer = new IntersectionObserver((entries, obs) => {
        entries.forEach(entry => {
          if (!entry.isIntersecting) return
          entry.target.classList.add('is-visible')
          obs.unobserve(entry.target)
        })
      }, { threshold: 0.1, rootMargin: '0px 0px -40px 0px' })

      items.forEach(el => observer.observe(el))
      this.revealObserver = observer
    },
    beforeUnmount () {
      if (this.revealObserver) this.revealObserver.disconnect()
      if (this.robotsMeta) {
        if (this.robotsCreated) {
          if (this.robotsMeta.parentNode) this.robotsMeta.parentNode.removeChild(this.robotsMeta)
        } else if (this.robotsPrevious !== null) {
          this.robotsMeta.setAttribute('content', this.robotsPrevious)
        } else {
          this.robotsMeta.removeAttribute('content')
        }
      }
    },
  }
</script>

<style scoped>
  .sponsor-page {
    font-family: 'Poppins', sans-serif;
    /* Explicit light page background so content never sits on Vuetify dark theme. */
    background: #f4f9ee;
    color: #1a2010;
    overflow-x: hidden;
    /* Offset past the fixed 72px GlobalHeader (mirrors Home.vue / about page). */
    padding-top: 72px;
  }

  .sponsor-hero {
    position: relative;
    overflow: hidden;
    background: linear-gradient(135deg, #1a2010 0%, #2c4416 100%);
    color: #fff;
    padding: 4rem clamp(1rem, 5vw, 5rem);
    text-align: center;
  }

  .sponsor-hero__glow {
    position: absolute;
    top: -60px;
    left: 50%;
    transform: translateX(-50%);
    width: 420px;
    height: 300px;
    background: radial-gradient(ellipse, rgba(141, 198, 63, 0.22) 0%, transparent 70%);
    pointer-events: none;
    animation: sponsor-glow-pulse 5s ease-in-out infinite;
  }

  .sponsor-hero__content {
    position: relative;
    z-index: 1;
  }

  .sponsor-eyebrow {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.75rem;
    margin: 0 0 0.6rem;
    color: #b8e078;
    font-size: 0.7rem;
    font-weight: 600;
    letter-spacing: 0.1em;
    text-transform: uppercase;
    animation: sponsor-content-rise 0.8s cubic-bezier(0.22, 1, 0.36, 1) both;
  }

  .eyebrow-line {
    display: block;
    width: 32px;
    height: 2px;
    border-radius: 2px;
    background: #8dc63f;
  }

  .sponsor-hero h1 {
    margin: 0 0 1rem;
    font-size: clamp(1.8rem, 3.2vw, 3rem);
    font-weight: 800;
    line-height: 1.1;
    animation: sponsor-content-rise 0.9s cubic-bezier(0.22, 1, 0.36, 1) 0.1s both;
  }

  .sponsor-intro {
    max-width: 640px;
    margin: 0 auto;
    font-size: 0.95rem;
    line-height: 1.65;
    color: rgba(255, 255, 255, 0.88);
    animation: sponsor-content-rise 0.9s cubic-bezier(0.22, 1, 0.36, 1) 0.2s both;
  }

  /* "backwards" (not "both") so the :hover transform still works after the entrance. */
  .sponsor-hero__btn {
    margin-top: 1.5rem;
    animation: sponsor-content-rise 0.9s cubic-bezier(0.22, 1, 0.36, 1) 0.3s backwards;
  }

  .sponsor-main {
    padding: 2.5rem clamp(1rem, 5vw, 5rem) 3rem;
    max-width: 1100px;
    margin: 0 auto;
  }

  .sponsor-container {
    display: grid;
    gap: 1.25rem;
  }

  .sponsor-section {
    min-width: 0;
    padding: 1.5rem 1.75rem;
    border: 1px solid #e3edda;
    border-radius: 16px;
    background: #ffffff;
  }

  .sponsor-section h2 {
    font-size: 1.25rem;
    font-weight: 800;
    margin: 0 0 0.75rem;
    /* Dark green heading — readable on #F4F9EE (contrast > 4.5:1). */
    color: #2c4416;
  }

  .sponsor-section h2::after {
    content: '';
    display: block;
    width: 48px;
    height: 3px;
    margin-top: 0.5rem;
    border-radius: 2px;
    background: #6fa82e;
    transform: scaleX(0);
    transform-origin: left;
    transition: transform 0.6s cubic-bezier(0.22, 1, 0.36, 1) 0.15s;
  }

  [data-reveal].is-visible h2::after {
    transform: scaleX(1);
  }

  .sponsor-section p {
    margin: 0;
    font-size: 0.95rem;
    line-height: 1.7;
    color: #37414d;
  }

  .sponsor-section p a {
    overflow-wrap: anywhere;
    color: #2c4416;
    font-weight: 600;
    text-decoration: underline;
    text-decoration-color: #8dc63f;
    text-underline-offset: 3px;
  }

  .sponsor-section p a:hover {
    color: #5a8a1f;
  }

  .sponsor-audience {
    margin: 0.9rem 0 0;
    padding: 0;
    list-style: none;
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
  }

  .sponsor-audience li {
    position: relative;
    padding-left: 1.5rem;
    font-size: 0.9rem;
    line-height: 1.6;
    color: #37414d;
  }

  .sponsor-audience li::before {
    content: '✓';
    position: absolute;
    left: 0;
    top: 0;
    display: grid;
    place-items: center;
    width: 1.1rem;
    height: 1.1rem;
    margin-top: 0.25rem;
    border-radius: 50%;
    background: rgba(141, 198, 63, 0.16);
    color: #2c4416;
    font-size: 0.65rem;
    font-weight: 800;
  }

  .sponsor-steps {
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    gap: 0.75rem;
    margin: 0;
    padding: 0;
    list-style: none;
  }

  .sponsor-steps__item {
    display: flex;
    align-items: center;
    gap: 0.9rem;
    min-width: 0;
    padding: 0.85rem 1rem;
    border: 1px solid #e3edda;
    border-radius: 14px;
    background: #ffffff;
    transition: border-color 0.25s ease, box-shadow 0.25s ease, transform 0.25s ease;
  }

  .sponsor-steps__item:hover {
    border-color: #8dc63f;
    box-shadow: 0 8px 24px rgba(141, 198, 63, 0.16);
    transform: translateY(-2px);
  }

  .sponsor-steps__num {
    display: grid;
    place-items: center;
    flex-shrink: 0;
    width: 36px;
    height: 36px;
    border-radius: 50%;
    background: rgba(141, 198, 63, 0.16);
    color: #2c4416;
    font-size: 0.95rem;
    font-weight: 800;
  }

  .sponsor-steps__text {
    font-size: 0.95rem;
    line-height: 1.5;
    color: #37414d;
  }

  /* ── "What you get" inner grid + static popup preview ──── */
  .what-grid {
    display: grid;
    gap: 1.5rem;
  }

  @media (min-width: 768px) {
    .what-grid {
      grid-template-columns: minmax(0, 1fr) 320px;
      align-items: start;
      gap: 2rem;
    }
  }

  /* Extra class in the selector so it beats ".sponsor-section p". */
  .popup-preview .popup-preview__label {
    margin: 0 0 0.5rem;
    font-size: 0.7rem;
    line-height: 1.4;
    font-weight: 600;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    color: #6b7684;
  }

  .popup-preview__card {
    max-width: 340px;
    padding: 0.9rem 1rem;
    border: 1px solid #e3edda;
    border-radius: 12px;
    background: #ffffff;
    box-shadow: 0 4px 16px rgba(26, 32, 16, 0.06);
    font-family: 'Poppins', sans-serif;
  }

  .popup-preview__sponsored {
    display: inline-block;
    margin-bottom: 0.6rem;
    font-size: 0.62rem;
    font-weight: 600;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    /* Darker green for better contrast on white. */
    color: #5a8a1f;
  }

  .popup-preview__row {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    min-width: 0;
  }

  .popup-preview__logo {
    display: grid;
    place-items: center;
    flex-shrink: 0;
    width: 64px;
    height: 48px;
    padding: 0 4px;
    border-radius: 8px;
    background: #eef3e8;
    color: #6b7684;
    font-size: 0.62rem;
    font-weight: 600;
    text-align: center;
  }

  .popup-preview__text {
    display: flex;
    flex-direction: column;
    min-width: 0;
    gap: 0.1rem;
  }

  .popup-preview__name {
    font-size: 0.85rem;
    font-weight: 700;
    line-height: 1.3;
    color: #1a2010;
  }

  .popup-preview__tagline {
    font-size: 0.75rem;
    color: #37414d;
  }

  .popup-preview__visit {
    margin-left: auto;
    padding: 0.3rem 0.8rem;
    border-radius: 999px;
    background: #8dc63f;
    color: #14200a;
    font-size: 0.72rem;
    font-weight: 700;
    white-space: nowrap;
  }

  .sponsor-cta {
    position: relative;
    overflow: hidden;
    background: #2c4416;
    padding: 3rem clamp(1rem, 5vw, 5rem);
    margin: 0;
    text-align: center;
    color: #fff;
  }

  .sponsor-cta__glow {
    position: absolute;
    top: -60px;
    left: 50%;
    transform: translateX(-50%);
    width: 420px;
    height: 300px;
    background: radial-gradient(ellipse, rgba(141, 198, 63, 0.22) 0%, transparent 70%);
    pointer-events: none;
    animation: sponsor-glow-pulse 5s ease-in-out infinite;
  }

  .sponsor-cta__inner {
    position: relative;
    z-index: 1;
  }

  .sponsor-cta__inner h2 {
    color: #fff;
    font-size: clamp(1.5rem, 3.5vw, 2rem);
    font-weight: 800;
    margin: 0 0 0.75rem;
    line-height: 1.25;
  }

  .sponsor-cta__btn {
    display: inline-flex;
    align-items: center;
    gap: 0.6rem;
    padding: 0.8rem 1.75rem;
    border-radius: 50px;
    font-size: 0.95rem;
    font-weight: 600;
    text-decoration: none;
    background: linear-gradient(135deg, #8dc63f, #6fa82e);
    color: #14200a;
    box-shadow: 0 4px 18px rgba(141, 198, 63, 0.38);
    transition: all 0.28s ease;
  }

  .sponsor-cta__btn i {
    font-size: 0.82rem;
  }

  .sponsor-cta__btn:hover {
    background: linear-gradient(135deg, #9dd44a, #7db832);
    transform: translateY(-3px) scale(1.02);
    box-shadow: 0 8px 30px rgba(141, 198, 63, 0.52);
  }

  .sponsor-cta__btn:focus-visible {
    outline: 3px solid #8dc63f;
    outline-offset: 4px;
  }

  /* ── Scroll reveal (mirrors the project's content-rise motion) ── */
  [data-reveal] {
    opacity: 0;
    transform: translateY(22px);
    transition: opacity 0.7s cubic-bezier(0.22, 1, 0.36, 1), transform 0.7s cubic-bezier(0.22, 1, 0.36, 1);
  }

  [data-reveal].is-visible {
    opacity: 1;
    transform: translateY(0);
  }

  /* Gentle stagger when several sections enter together */
  .sponsor-container .sponsor-section:nth-child(2) { transition-delay: 0.06s; }
  .sponsor-container .sponsor-section:nth-child(3) { transition-delay: 0.12s; }
  .sponsor-container .sponsor-section:nth-child(4) { transition-delay: 0.18s; }
  .sponsor-container .sponsor-section:nth-child(5) { transition-delay: 0.24s; }

  @keyframes sponsor-content-rise {
    from { opacity: 0; transform: translateY(22px); }
    to   { opacity: 1; transform: translateY(0); }
  }

  @keyframes sponsor-glow-pulse {
    0%, 100% { opacity: 0.7; transform: translateX(-50%) scale(1); }
    50%      { opacity: 1;  transform: translateX(-50%) scale(1.1); }
  }

  @media (min-width: 600px) {
    .sponsor-steps { grid-template-columns: repeat(2, minmax(0, 1fr)); }
  }

  @media (min-width: 1000px) {
    .sponsor-container { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .sponsor-section--wide { grid-column: 1 / -1; }

    .sponsor-steps { grid-template-columns: repeat(4, minmax(0, 1fr)); }

    .sponsor-steps__item {
      flex-direction: column;
      align-items: flex-start;
      gap: 0.75rem;
      padding: 1rem 1.1rem;
    }
  }

  @media (max-width: 768px) {
    .sponsor-page { padding-top: 64px; }
    .sponsor-hero { padding: 3.5rem 1rem 3rem; }
    .sponsor-main { padding: 2rem 1rem 2.5rem; }
    .sponsor-cta { padding: 2.5rem 1.5rem; }
  }

  @media (max-width: 360px) {
    .sponsor-main { padding: 1.75rem 0.75rem 2rem; }
    .sponsor-cta { padding: 2rem 1rem; }
  }

  @media (prefers-reduced-motion: reduce) {
    .sponsor-eyebrow,
    .sponsor-hero h1,
    .sponsor-intro,
    .sponsor-hero__btn,
    .sponsor-hero__glow,
    .sponsor-cta__glow {
      animation: none !important;
    }

    [data-reveal] {
      opacity: 1 !important;
      transform: none !important;
      transition: none !important;
    }

    .sponsor-section h2::after {
      transform: scaleX(1) !important;
      transition: none !important;
    }

    .sponsor-steps__item,
    .sponsor-cta__btn {
      transition: none !important;
    }
  }
</style>
