<template>
  <div class="about-page">
    <GlobalHeader />

    <!-- Hero -->
    <div class="about-hero">
      <div aria-hidden="true" class="about-grain" />
      <div aria-hidden="true" class="about-accent about-accent--left" />
      <div aria-hidden="true" class="about-accent about-accent--right" />

      <div class="about-hero__content">
        <p class="about-eyebrow">
          <span class="eyebrow-line" />
          About Us
          <span class="eyebrow-line" />
        </p>
        <h1>Built for Filipino job seekers</h1>
        <p class="about-tagline">
          Resume PH Careers is a free, browser-based resume builder for fresh graduates,
          experienced professionals, and government-job applicants across industries.
        </p>
      </div>
    </div>

    <!-- Story -->
    <main class="about-main">
      <div class="about-container">
        <div class="story-grid">
          <article
            v-for="(block, index) in storyBlocks"
            :key="index"
            class="story-card"
          >
            <div aria-hidden="true" class="story-card__icon-wrap">
              <i :class="block.icon" />
            </div>
            <h2>{{ block.title }}</h2>
            <p>{{ block.body }}</p>
          </article>
        </div>

        <!-- What you get -->
        <section id="features" class="features-section">
          <div class="features-section__header">
            <span class="features-section__tag">What you get</span>
            <span class="awards-divider" />
          </div>
          <ul class="features-grid">
            <li
              v-for="(feature, index) in features"
              :key="index"
              class="feature-item"
            >
              <span aria-hidden="true" class="feature-item__check">
                <i class="fas fa-check" />
              </span>
              <span>{{ feature }}</span>
            </li>
          </ul>
        </section>

        <!-- CTA -->
        <div class="about-cta">
          <div aria-hidden="true" class="about-cta__glow" />
          <div class="about-cta__inner">
            <span aria-hidden="true" class="about-cta__badge">📄</span>
            <h2>Start building your resume</h2>
            <p>
              Create a professional resume online with Resume PH Careers — free,
              browser-based, and built for Filipino job seekers.
            </p>
            <p>
              Questions? Collaborations?
              <a v-if="supportEmail" :href="`mailto:${supportEmail}`">Contact us</a> — we'd love to hear from you.
            </p>
            <router-link class="about-cta__btn" to="/">
              <i class="fas fa-arrow-left" />
              Back to Home
            </router-link>
          </div>
        </div>
      </div>
    </main>

    <GlobalFooter />
  </div>
</template>

<script>
  import GlobalHeader from '@/components/global/GlobalHeader.vue'
  import GlobalFooter from '@/components/global/GlobalFooter.vue'
  import { APP_LINKS } from '@/config/appLinks.js'
  import '@/styles/support-pages.css'

  export default {
    name: 'AboutPage',
    components: {
      GlobalHeader,
      GlobalFooter,
    },

    data () {
      return {
        supportEmail: APP_LINKS.supportEmail,
        storyBlocks: [
          {
            icon: 'fas fa-file-alt',
            title: 'What we do',
            body: `Resume PH Careers is a free, browser-based resume builder. Fill in your details once, watch a clean resume build itself in real time, and download it as a PDF — no sign-up, no email, no account required.`,
          },
          {
            icon: 'fas fa-shield-alt',
            title: 'Privacy by design',
            body: `Your resume never leaves your device. Everything you type stays in your own browser, and the PDF is generated locally — we have no server storing your personal details. Read our full Privacy Policy for the details.`,
          },
        ],
        features: [
          'Build a professional resume in your browser — completely free',
          'Live resume preview that updates as you type',
          'Sections for education, work experience, skills, and projects',
          'One-click PDF download, ready to email to employers',
          'Works offline — your draft is saved on your own device',
          'No sign-up, no account, no email required',
          'Nothing personal is ever uploaded to a server',
        ],
      }
    },
  }
</script>

<style scoped>
* { box-sizing: border-box; }

/* ─── Page ────────────────────────────────────────────── */
.about-page {
  position: relative;
  min-height: 100vh;
  padding-top: 72px;
  background: #fff;
  font-family: 'Poppins', sans-serif;
}

/* ══════════════════════════════════════════════════════ */
/*  HERO                                                  */
/* ══════════════════════════════════════════════════════ */
.about-hero {
  position: relative;
  overflow: hidden;
  display: flex;
  align-items: center;
  justify-content: center;
  text-align: center;
  min-height: 46vh;
  padding: 5.5rem 1.5rem 4.5rem;
  background: linear-gradient(160deg, #ffffff 0%, #f2fbea 50%, #e6f5d4 100%);
  border-bottom: 1px solid rgba(141, 198, 63, 0.18);
}

.about-grain {
  position: absolute;
  inset: -50%;
  width: 200%;
  height: 200%;
  background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 256 256' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.85' numOctaves='4' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)' opacity='1'/%3E%3C/svg%3E");
  opacity: 0.032;
  pointer-events: none;
  z-index: 0;
}

.about-accent {
  position: absolute;
  border-radius: 50%;
  pointer-events: none;
  z-index: 0;
}

.about-accent--left {
  width: 420px;
  height: 420px;
  top: -110px;
  left: -90px;
  background: radial-gradient(circle, rgba(141, 198, 63, 0.24) 0%, transparent 70%);
  animation: about-blob-drift 9s ease-in-out infinite alternate;
}

.about-accent--right {
  width: 460px;
  height: 460px;
  bottom: -130px;
  right: -110px;
  background: radial-gradient(circle, rgba(141, 198, 63, 0.15) 0%, transparent 70%);
  animation: about-blob-drift 12s ease-in-out infinite alternate-reverse;
}

@keyframes about-blob-drift {
  from { transform: translate(0, 0) scale(1); }
  to   { transform: translate(22px, 16px) scale(1.08); }
}

.about-hero__content {
  position: relative;
  z-index: 1;
  max-width: 680px;
  margin: 0 auto;
  animation: about-content-rise 0.9s cubic-bezier(0.22, 1, 0.36, 1) both;
}

@keyframes about-content-rise {
  from { opacity: 0; transform: translateY(22px); }
  to   { opacity: 1; transform: translateY(0); }
}

.about-eyebrow {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 0.75rem;
  margin: 0 0 1.1rem;
  font-size: 0.72rem;
  font-weight: 700;
  letter-spacing: 0.2em;
  text-transform: uppercase;
  color: #5a8f24;
}

.eyebrow-line {
  display: block;
  width: 32px;
  height: 1.5px;
  background: linear-gradient(to right, transparent, #8dc63f, transparent);
  border-radius: 2px;
}

.about-hero__content h1 {
  font-size: clamp(2rem, 5vw, 2.9rem);
  font-weight: 800;
  color: #1a2010;
  line-height: 1.18;
  letter-spacing: -0.025em;
  margin: 0 0 1rem;
}

.about-hero__content h1 em {
  font-style: normal;
  color: #5a8f24;
  position: relative;
}

.about-hero__content h1 em::after {
  content: '';
  position: absolute;
  left: 0;
  bottom: -4px;
  width: 100%;
  height: 3px;
  background: linear-gradient(90deg, #8dc63f, #5a8f24);
  border-radius: 2px;
  transform-origin: left;
  animation: about-underline-grow 0.75s cubic-bezier(0.22, 1, 0.36, 1) 0.5s both;
}

@keyframes about-underline-grow {
  from { transform: scaleX(0); }
  to   { transform: scaleX(1); }
}

.about-tagline {
  font-size: 1.05rem;
  line-height: 1.7;
  color: #5c6370;
  margin: 0;
  max-width: 600px;
  margin-left: auto;
  margin-right: auto;
}

/* ══════════════════════════════════════════════════════ */
/*  MAIN                                                  */
/* ══════════════════════════════════════════════════════ */
.about-main {
  position: relative;
  padding: 4rem 1.5rem 5rem;
}

.about-container {
  position: relative;
  z-index: 1;
  max-width: 1060px;
  margin: 0 auto;
}

.story-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 1.5rem;
  margin-bottom: 3rem;
}

.story-card {
  display: flex;
  flex-direction: column;
  gap: 0.9rem;
  background: #fff;
  border: 1px solid rgba(30, 33, 36, 0.07);
  border-radius: 20px;
  padding: 1.8rem;
  box-shadow: 0 4px 20px rgba(30, 33, 36, 0.05);
  transition: border-color 0.25s ease, box-shadow 0.25s ease, transform 0.25s ease;
}

.story-card__icon-wrap {
  flex-shrink: 0;
  width: 52px;
  height: 52px;
  border-radius: 15px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: linear-gradient(145deg, #e4f5cc, #cdeaa8);
  color: #4a7a1e;
  font-size: 1.3rem;
  box-shadow: 0 3px 10px rgba(141, 198, 63, 0.2);
  transition: transform 0.28s cubic-bezier(0.34, 1.56, 0.64, 1), background 0.25s ease;
}

.story-card h2 {
  margin: 0 0 0.4rem;
  font-size: 1.15rem;
  font-weight: 700;
  color: #1a2010;
  line-height: 1.3;
}

.story-card p {
  margin: 0;
  font-size: 0.93rem;
  line-height: 1.75;
  color: #5c6370;
}

.story-card:hover {
  border-color: rgba(141, 198, 63, 0.28);
  box-shadow: 0 12px 36px rgba(30, 33, 36, 0.09);
  transform: translateY(-4px);
}

.story-card:hover .story-card__icon-wrap {
  transform: scale(1.12) rotate(-4deg);
  background: linear-gradient(145deg, #dcefb8, #bfdf90);
}

/* ─── Awards ──────────────────────────────────────────── */
.awards-section {
  margin-bottom: 3rem;
}

.awards-section__header {
  display: flex;
  align-items: center;
  gap: 1rem;
  margin-bottom: 1.5rem;
}

.awards-section__tag {
  font-size: 1.05rem;
  font-weight: 700;
  color: #5a8f24;
  text-transform: uppercase;
  letter-spacing: 0.08em;
}

.awards-divider {
  flex: 1;
  height: 2px;
  background: linear-gradient(to right, rgba(141, 198, 63, 0.55), rgba(141, 198, 63, 0.08));
  border-radius: 2px;
}

.awards-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 1.5rem;
  align-items: stretch;
}

.award-card {
  display: flex;
  flex-direction: column;
  background: #fff;
  border: 1px solid rgba(30, 33, 36, 0.07);
  border-radius: 20px;
  padding: 1.6rem;
  box-shadow: 0 4px 20px rgba(30, 33, 36, 0.05);
  transition: border-color 0.25s ease, box-shadow 0.25s ease, transform 0.25s ease;
}

.award-card__top {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 0.9rem;
}

.award-card__year {
  display: inline-flex;
  align-items: center;
  padding: 0.25rem 0.85rem;
  border-radius: 50px;
  background: rgba(141, 198, 63, 0.12);
  color: #5a8f24;
  font-size: 0.85rem;
  font-weight: 700;
}

.award-card__trophy {
  font-size: 1.4rem;
  opacity: 0.7;
  animation: about-deco-float 5s ease-in-out infinite;
}

@keyframes about-deco-float {
  0%, 100% { transform: translateY(0); }
  50%       { transform: translateY(-6px); }
}

.award-card h3 {
  margin: 0 0 0.5rem;
  font-size: 1.08rem;
  font-weight: 700;
  color: #1a2010;
  line-height: 1.35;
}

.award-card p {
  margin: 0 0 1rem;
  font-size: 0.9rem;
  line-height: 1.72;
  color: #5c6370;
}

.award-card__sources {
  list-style: none;
  padding: 0;
  margin: 0;
  display: flex;
  flex-direction: column;
  gap: 0.4rem;
  border-top: 1px solid rgba(30, 33, 36, 0.06);
  padding-top: 0.75rem;
}

.award-card__sources a {
  display: inline-flex;
  align-items: center;
  gap: 0.45rem;
  font-size: 0.8rem;
  color: rgba(74, 122, 30, 0.9);
  text-decoration: none;
  transition: color 0.22s ease;
}

.award-card__sources a i {
  font-size: 0.62rem;
  color: rgba(141, 198, 63, 0.6);
}

.award-card__sources a:hover {
  color: #1a2010;
  text-decoration: underline;
}

.award-card:hover {
  border-color: rgba(141, 198, 63, 0.28);
  box-shadow: 0 12px 36px rgba(30, 33, 36, 0.09);
  transform: translateY(-4px);
}

/* ─── Features ────────────────────────────────────────── */
.features-section {
  margin-bottom: 3rem;
}

.features-section__header {
  display: flex;
  align-items: center;
  gap: 1rem;
  margin-bottom: 1.5rem;
}

.features-section__tag {
  font-size: 1.05rem;
  font-weight: 700;
  color: #5a8f24;
  text-transform: uppercase;
  letter-spacing: 0.08em;
}

.features-grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 0.9rem 1.5rem;
  list-style: none;
  margin: 0;
  padding: 1.6rem;
  background: #fff;
  border: 1px solid rgba(30, 33, 36, 0.07);
  border-radius: 20px;
  box-shadow: 0 4px 20px rgba(30, 33, 36, 0.05);
}

.feature-item {
  display: flex;
  align-items: flex-start;
  gap: 0.7rem;
  font-size: 0.94rem;
  line-height: 1.6;
  color: #3d444d;
}

.feature-item__check {
  flex-shrink: 0;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 24px;
  height: 24px;
  margin-top: 1px;
  border-radius: 50%;
  background: rgba(141, 198, 63, 0.16);
  color: #5a8f24;
  font-size: 0.62rem;
}

.awards-intro {
  margin: -0.5rem 0 1.5rem;
  font-size: 0.95rem;
  line-height: 1.7;
  color: #5c6370;
  max-width: 720px;
}

/* ─── CTA ─────────────────────────────────────────────── */
.about-cta {
  position: relative;
  overflow: hidden;
  background: #1a2010;
  border-radius: 26px;
  padding: 2.75rem;
  box-shadow: 0 20px 60px rgba(26, 32, 16, 0.3);
  text-align: center;
}

.about-cta__glow {
  position: absolute;
  top: -60px;
  left: 50%;
  transform: translateX(-50%);
  width: 420px;
  height: 300px;
  background: radial-gradient(ellipse, rgba(141, 198, 63, 0.22) 0%, transparent 70%);
  pointer-events: none;
  z-index: 0;
  animation: about-glow-pulse 5s ease-in-out infinite;
}

@keyframes about-glow-pulse {
  0%, 100% { opacity: 0.7; transform: scale(1); }
  50%       { opacity: 1;   transform: scale(1.1); }
}

.about-cta__inner {
  position: relative;
  z-index: 1;
}

.about-cta__badge {
  display: inline-block;
  font-size: 2.2rem;
  margin-bottom: 1rem;
  opacity: 0.55;
  animation: about-deco-float 6s ease-in-out infinite;
}

.about-cta__inner h2 {
  color: #fff;
  font-size: clamp(1.5rem, 3.5vw, 2rem);
  font-weight: 800;
  margin: 0 0 0.75rem;
  line-height: 1.25;
  letter-spacing: -0.02em;
}

.about-cta__inner p {
  color: rgba(255, 255, 255, 0.72);
  margin: 0 0 1.75rem;
  font-size: 1rem;
  line-height: 1.7;
}

.about-cta__inner p a {
  color: #8dc63f;
  font-weight: 600;
  text-decoration: none;
  transition: color 0.22s ease;
}

.about-cta__inner p a:hover {
  color: #aadb4b;
  text-decoration: underline;
}

.about-cta__btn {
  display: inline-flex;
  align-items: center;
  gap: 0.6rem;
  padding: 0.8rem 1.75rem;
  border-radius: 50px;
  font-size: 0.95rem;
  font-weight: 600;
  text-decoration: none;
  background: linear-gradient(135deg, #8dc63f, #6fa82e);
  color: #fff;
  box-shadow: 0 4px 18px rgba(141, 198, 63, 0.38);
  transition: all 0.28s cubic-bezier(0.34, 1.56, 0.64, 1);
}

.about-cta__btn i {
  font-size: 0.82rem;
}

.about-cta__btn:hover {
  background: linear-gradient(135deg, #9dd44a, #7db832);
  transform: translateY(-3px) scale(1.02);
  box-shadow: 0 8px 30px rgba(141, 198, 63, 0.52);
}

/* ─── Responsive ──────────────────────────────────────── */
@media (max-width: 900px) {
  .story-grid,
  .awards-grid {
    grid-template-columns: 1fr;
  }

  .features-grid {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 768px) {
  .about-page {
    padding-top: 64px;
  }

  .about-hero {
    min-height: 34vh;
    padding: 3.5rem 1rem 3rem;
  }

  .about-main {
    padding: 2.75rem 1rem 3.5rem;
  }

  .about-cta {
    padding: 2rem 1.5rem;
    border-radius: 22px;
  }
}
</style>
