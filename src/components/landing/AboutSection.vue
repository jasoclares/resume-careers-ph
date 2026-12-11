<template>
  <div id="about" class="about-content">

    <!-- ══════════════════════════════════════════════════ -->
    <!--  HERO                                              -->
    <!-- ══════════════════════════════════════════════════ -->
    <div id="about-hero-section" class="hero-section">
      <!-- grain texture (same as HeroSection) -->
      <div aria-hidden="true" class="hero-grain" />

      <!-- animated radial blobs -->
      <div aria-hidden="true" class="hero-accent hero-accent--left" />
      <div aria-hidden="true" class="hero-accent hero-accent--right" />

      <!-- floating resume-themed icons -->
      <span aria-hidden="true" class="deco deco--document">📄</span>
      <span aria-hidden="true" class="deco deco--briefcase">💼</span>

      <div class="hero-content">
        <p class="hero-eyebrow">
          <span class="eyebrow-line" />
          About
          <span class="eyebrow-line" />
        </p>
        <h1>Resume Builder for Filipino Job Seekers</h1>
        <p class="hero-tagline">
          Build professional resumes and apply for jobs — the Filipino resume builder.
        </p>

        <!-- scroll cue -->
        <div aria-hidden="true" class="hero-scroll-cue" @click="scrollToNextSection">
          <div class="scroll-chevron" />
          <div class="scroll-chevron" />
        </div>
      </div>
    </div>

    <!-- ══════════════════════════════════════════════════ -->
    <!--  MAIN                                              -->
    <!-- ══════════════════════════════════════════════════ -->
    <div class="main-content">
      <div class="content-container">

        <!-- ── Story cards ──────────────────────────────── -->
        <div class="story-grid">
          <article
            v-for="block in storyBlocks"
            :key="block.id"
            class="story-card"
          >
            <div aria-hidden="true" class="story-card__icon-wrap">
              <i :class="block.icon" />
            </div>
            <h3>{{ block.title }}</h3>
            <p>{{ block.body }}</p>
          </article>
        </div>

        <!-- ── Features panel ───────────────────────────── -->
        <section class="features-panel">
          <div class="features-panel__header">
            <div aria-hidden="true" class="features-panel__badge">
              <i class="fas fa-mobile-alt" />
            </div>
            <div>
              <h3>What you get</h3>
              <p>Build professional resumes and apply for jobs — the Filipino resume builder.</p>
            </div>
          </div>
          <ul class="features-grid">
            <li
              v-for="(item, index) in appFeatures"
              :key="index"
              class="feature-item"
            >
              <span aria-hidden="true" class="feature-check">
                <i class="fas fa-check" />
              </span>
              <span>{{ item }}</span>
            </li>
          </ul>
        </section>

        <!-- ── Recognition ──────────────────────────────── -->
        <section class="awards-section">
          <div class="awards-section__header">
            <span class="awards-section__tag">Recognition</span>
            <span class="awards-divider" />
          </div>
          <div class="awards-grid">
            <article
              v-for="(achievement, index) in achievements"
              :key="index"
              class="award-card"
            >
              <div class="award-card__top">
                <span class="award-card__year">{{ achievement.year }}</span>
                <span aria-hidden="true" class="award-card__trophy">🏆</span>
              </div>
              <h4>{{ achievement.title }}</h4>
              <p>{{ achievement.description }}</p>
            </article>
          </div>
        </section>

        <!-- ── CTA ──────────────────────────────────────── -->
        <section class="cta-section">
          <div aria-hidden="true" class="cta-glow" />
          <!-- subtle grain on dark card -->
          <div aria-hidden="true" class="cta-grain" />
          <div class="cta-inner">
            <span aria-hidden="true" class="cta-badge">📄</span>
            <h2>Ready for your next<br>career opportunity</h2>
            <p>Build a professional resume for your next career opportunity.</p>
            <div class="cta-actions">
              <router-link
                class="cta-btn cta-btn--secondary"
                :to="{ path: '/', hash: '#get-started' }"
              >
                <span>Setup guide</span>
                <i class="fas fa-arrow-right" />
              </router-link>
            </div>
          </div>
        </section>

      </div>
    </div>
  </div>
</template>

<script>
  export default {
    name: 'AboutUsComponent',
    data () {
      return {
        storyBlocks: [
          {
            id: 'mission',
            icon: 'fas fa-file-alt',
            title: 'What we do',
            body: 'Resume PH Careers is a Filipino-owned, browser-based resume builder designed to help Filipino job seekers create professional resumes.',
          },
          {
            id: 'privacy',
            icon: 'fas fa-shield-alt',
            title: 'Privacy by design',
            body: 'Create and manage your resume through a straightforward experience designed to make resume creation accessible.',
          },
          {
            id: 'story',
            icon: 'fas fa-book-open',
            title: 'Our purpose',
            body: 'We aim to help fresh graduates, experienced professionals, and other Filipino job seekers prepare for their next career opportunity.',
          },
        ],
        appFeatures: [
          'Build professional resumes right in your browser',
          'Made for Filipino job seekers across all industries',
          'Suitable for fresh graduates and experienced professionals',
        ],
        achievements: [
          {
            year: '2023',
            title: 'DICT STEP UP Program',
            description: 'Selected among 33 startups nationwide for the Digital Startup Development and Acceleration Program.',
          },
          {
            year: '2024',
            title: 'DTI Best in Pitch',
            description: 'Awarded Best in Pitch at the DTI Moonshot TNK Pitching Competition in Iloilo City.',
          },
        ],
      }
    },
    methods: {
      scrollToNextSection () {
        const heroSection = document.getElementById('about-hero-section')
        if (heroSection && heroSection.nextElementSibling) {
          heroSection.nextElementSibling.scrollIntoView({
            behavior: 'smooth',
          })
        }
      },
    },
  }
</script>

<style scoped>
/* ─── Base ────────────────────────────────────────────── */
* { box-sizing: border-box; }

.about-content {
  width: 100%;
  font-family: 'Poppins', sans-serif;
}

/* ══════════════════════════════════════════════════════ */
/*  HERO                                                  */
/* ══════════════════════════════════════════════════════ */
.hero-section {
  position: relative;
  overflow: hidden;
  display: flex;
  align-items: center;
  justify-content: center;
  text-align: center;
  /* taller, full-bleed feel */
  min-height: 52vh;
  padding: 6rem 1.5rem 5rem;
  background: linear-gradient(160deg, #ffffff 0%, #f2fbea 50%, #e6f5d4 100%);
  border-bottom: 1px solid rgba(141, 198, 63, 0.18);
}

/* ── Grain (identical to HeroSection) ──────────────── */
.hero-grain {
  position: absolute;
  inset: -50%;
  width: 200%;
  height: 200%;
  background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 256 256' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.85' numOctaves='4' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)' opacity='1'/%3E%3C/svg%3E");
  opacity: 0.032;
  pointer-events: none;
  z-index: 0;
  animation: grain-shift 8s steps(2) infinite;
}

@keyframes grain-shift {
  0%   { transform: translate(0, 0); }
  25%  { transform: translate(-2%, -3%); }
  50%  { transform: translate(3%, 1%); }
  75%  { transform: translate(-1%, 3%); }
  100% { transform: translate(0, 0); }
}

/* ── Radial blobs ───────────────────────────────────── */
.hero-accent {
  position: absolute;
  border-radius: 50%;
  pointer-events: none;
  z-index: 0;
}

.hero-accent--left {
  width: 420px;
  height: 420px;
  top: -110px;
  left: -90px;
  background: radial-gradient(circle, rgba(141, 198, 63, 0.24) 0%, transparent 70%);
  animation: blob-drift 9s ease-in-out infinite alternate;
}

.hero-accent--right {
  width: 460px;
  height: 460px;
  bottom: -130px;
  right: -110px;
  background: radial-gradient(circle, rgba(141, 198, 63, 0.15) 0%, transparent 70%);
  animation: blob-drift 12s ease-in-out infinite alternate-reverse;
}

@keyframes blob-drift {
  from { transform: translate(0, 0) scale(1); }
  to   { transform: translate(22px, 16px) scale(1.08); }
}

/* ── Floating deco ──────────────────────────────────── */
.deco {
  position: absolute;
  pointer-events: none;
  z-index: 0;
  user-select: none;
  opacity: 0.07;
}

.deco--document {
  top: 16%;
  left: 7%;
  font-size: 4rem;
  animation: deco-float 7s ease-in-out infinite;
}

.deco--briefcase {
  bottom: 18%;
  right: 8%;
  font-size: 3.2rem;
  animation: deco-float 9s ease-in-out infinite reverse;
}

@keyframes deco-float {
  0%, 100% { transform: translateY(0) rotate(-5deg); }
  50%       { transform: translateY(-14px) rotate(5deg); }
}

/* ── Hero content ───────────────────────────────────── */
.hero-content {
  position: relative;
  z-index: 1;
  max-width: 680px;
  margin: 0 auto;
  animation: content-rise 0.9s cubic-bezier(0.22, 1, 0.36, 1) both;
}

@keyframes content-rise {
  from { opacity: 0; transform: translateY(22px); }
  to   { opacity: 1; transform: translateY(0); }
}

/* ── Eyebrow ────────────────────────────────────────── */
.hero-eyebrow {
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
  width: 36px;
  height: 1.5px;
  background: linear-gradient(to right, transparent, #8dc63f, transparent);
  border-radius: 2px;
}

/* ── H1 ─────────────────────────────────────────────── */
.hero-content h1 {
  margin: 0 0 1.1rem;
  font-size: clamp(2.1rem, 5.5vw, 3.2rem);
  font-weight: 800;
  color: #1a2010;
  line-height: 1.15;
  letter-spacing: -0.025em;
}

/* ── Tagline ────────────────────────────────────────── */
.hero-tagline {
  margin: 0 auto 2.5rem;
  max-width: 480px;
  font-size: clamp(1rem, 2.5vw, 1.15rem);
  font-weight: 400;
  color: #4b5563;
  line-height: 1.65;
  animation: fade-in 0.9s ease 0.4s both;
}

/* ── Scroll cue (same as HeroSection) ──────────────── */
.hero-scroll-cue {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 4px;
  margin-top: 0.5rem;
  animation: fade-in 1s ease 1s both;
}

.scroll-chevron {
  width: 14px;
  height: 14px;
  border-right: 2px solid rgba(90, 143, 36, 0.5);
  border-bottom: 2px solid rgba(90, 143, 36, 0.5);
  transform: rotate(45deg);
  animation: chevron-bounce 1.8s ease-in-out infinite;
}

.scroll-chevron:nth-child(2) {
  animation-delay: 0.2s;
  opacity: 0.45;
}

@keyframes chevron-bounce {
  0%, 100% { transform: rotate(45deg) translateY(0);   opacity: 0.6; }
  50%       { transform: rotate(45deg) translateY(5px); opacity: 1; }
}

/* ══════════════════════════════════════════════════════ */
/*  MAIN CONTENT                                          */
/* ══════════════════════════════════════════════════════ */
.main-content {
  background: #f0f4ec;
  padding: 3.5rem 1.25rem 5rem;
}

.content-container {
  max-width: 1080px;
  margin: 0 auto;
  display: flex;
  flex-direction: column;
  gap: 1.75rem;
}

/* ══════════════════════════════════════════════════════ */
/*  STORY CARDS                                           */
/* ══════════════════════════════════════════════════════ */
.story-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 1.25rem;
}

.story-card {
  background: #fff;
  border: 1px solid rgba(30, 33, 36, 0.07);
  border-radius: 24px;
  padding: 2rem 1.75rem 2.25rem;
  position: relative;
  overflow: hidden;
  transition: border-color 0.25s ease, box-shadow 0.25s ease, transform 0.25s ease;
}

/* green top bar slides in on hover */
.story-card::before {
  content: '';
  position: absolute;
  top: 0; left: 0; right: 0;
  height: 3px;
  background: linear-gradient(90deg, #8dc63f, #5a8f24);
  transform: scaleX(0);
  transform-origin: left;
  transition: transform 0.32s ease;
  border-radius: 24px 24px 0 0;
}

.story-card:hover::before { transform: scaleX(1); }

.story-card:hover {
  border-color: rgba(141, 198, 63, 0.28);
  box-shadow: 0 20px 48px rgba(30, 33, 36, 0.09);
  transform: translateY(-5px);
}

.story-card__icon-wrap {
  width: 52px;
  height: 52px;
  border-radius: 15px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: linear-gradient(145deg, #e4f5cc, #cdeaa8);
  color: #4a7a1e;
  font-size: 1.2rem;
  margin-bottom: 1.2rem;
  box-shadow: 0 3px 10px rgba(141, 198, 63, 0.22);
  transition: transform 0.28s cubic-bezier(0.34, 1.56, 0.64, 1);
}

.story-card:hover .story-card__icon-wrap {
  transform: scale(1.12) rotate(-4deg);
}

.story-card h3 {
  margin: 0 0 0.65rem;
  font-size: 1.05rem;
  font-weight: 700;
  color: #1a2010;
  line-height: 1.3;
}

.story-card p {
  margin: 0;
  font-size: 0.9rem;
  line-height: 1.72;
  color: #5c6370;
}

/* ══════════════════════════════════════════════════════ */
/*  FEATURES PANEL                                        */
/* ══════════════════════════════════════════════════════ */
.features-panel {
  background: #fff;
  border: 1px solid rgba(30, 33, 36, 0.07);
  border-radius: 26px;
  padding: 2.5rem;
  box-shadow: 0 4px 28px rgba(30, 33, 36, 0.04);
}

.features-panel__header {
  display: flex;
  align-items: flex-start;
  gap: 1.2rem;
  margin-bottom: 2rem;
  padding-bottom: 1.75rem;
  border-bottom: 1px solid #edf1e8;
}

.features-panel__badge {
  flex-shrink: 0;
  width: 58px;
  height: 58px;
  border-radius: 17px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: #1a2010;
  color: #a8e063;
  font-size: 1.45rem;
  box-shadow: 0 6px 20px rgba(26, 32, 16, 0.28);
}

.features-panel__header h3 {
  margin: 0 0 0.3rem;
  font-size: 1.35rem;
  font-weight: 700;
  color: #1a2010;
}

.features-panel__header p {
  margin: 0;
  font-size: 0.93rem;
  color: #6b7280;
}

.features-grid {
  list-style: none;
  padding: 0;
  margin: 0;
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 0.9rem;
}

.feature-item {
  display: flex;
  align-items: flex-start;
  gap: 0.75rem;
  padding: 0.95rem 1.15rem;
  background: #f6faf2;
  border-radius: 15px;
  border: 1px solid rgba(141, 198, 63, 0.12);
  font-size: 0.9rem;
  line-height: 1.55;
  color: #374151;
  transition: background 0.22s ease, border-color 0.22s ease, transform 0.22s ease;
}

.feature-item:hover {
  background: #edf6e0;
  border-color: rgba(141, 198, 63, 0.32);
  transform: translateX(4px);
}

.feature-check {
  flex-shrink: 0;
  width: 22px;
  height: 22px;
  border-radius: 50%;
  background: linear-gradient(135deg, #8dc63f, #5a8f24);
  color: #fff;
  font-size: 0.5rem;
  display: flex;
  align-items: center;
  justify-content: center;
  margin-top: 0.12rem;
  box-shadow: 0 2px 8px rgba(141, 198, 63, 0.38);
}

/* ══════════════════════════════════════════════════════ */
/*  RECOGNITION                                           */
/* ══════════════════════════════════════════════════════ */
.awards-section__header {
  display: flex;
  align-items: center;
  gap: 0.85rem;
  margin-bottom: 1.1rem;
}

.awards-section__tag {
  font-size: 0.7rem;
  font-weight: 700;
  letter-spacing: 0.16em;
  text-transform: uppercase;
  color: #6b7280;
  white-space: nowrap;
}

.awards-divider {
  flex: 1;
  height: 1px;
  background: linear-gradient(to right, rgba(141, 198, 63, 0.35), transparent);
}

.awards-grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 1.1rem;
}

.award-card {
  background: #fff;
  border: 1px solid rgba(30, 33, 36, 0.07);
  border-radius: 20px;
  padding: 1.6rem 1.75rem;
  position: relative;
  overflow: hidden;
  transition: box-shadow 0.25s ease, transform 0.25s ease;
}

/* green border overlay on hover */
.award-card::after {
  content: '';
  position: absolute;
  inset: 0;
  border-radius: 20px;
  border: 1.5px solid rgba(141, 198, 63, 0);
  transition: border-color 0.25s ease;
  pointer-events: none;
}

.award-card:hover::after  { border-color: rgba(141, 198, 63, 0.42); }
.award-card:hover {
  box-shadow: 0 14px 40px rgba(30, 33, 36, 0.09);
  transform: translateY(-4px);
}

.award-card__top {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 0.9rem;
}

.award-card__year {
  font-size: 0.7rem;
  font-weight: 700;
  letter-spacing: 0.07em;
  color: #4a7a1e;
  background: rgba(141, 198, 63, 0.15);
  padding: 0.28rem 0.7rem;
  border-radius: 6px;
}

.award-card__trophy {
  font-size: 1.3rem;
  opacity: 0.5;
  transition: transform 0.25s ease, opacity 0.25s ease;
}

.award-card:hover .award-card__trophy {
  transform: scale(1.2) rotate(-8deg);
  opacity: 0.8;
}

.award-card h4 {
  margin: 0 0 0.5rem;
  font-size: 1rem;
  font-weight: 700;
  color: #1a2010;
  line-height: 1.3;
}

.award-card p {
  margin: 0;
  font-size: 0.875rem;
  line-height: 1.62;
  color: #6b7280;
}

/* ══════════════════════════════════════════════════════ */
/*  CTA                                                   */
/* ══════════════════════════════════════════════════════ */
.cta-section {
  position: relative;
  overflow: hidden;
  text-align: center;
  background: #1a2010;
  border-radius: 30px;
  padding: 4.5rem 2rem;
  box-shadow: 0 24px 72px rgba(26, 32, 16, 0.32);
}

/* pulsing ambient green glow */
.cta-glow {
  position: absolute;
  top: -70px;
  left: 50%;
  transform: translateX(-50%);
  width: 560px;
  height: 340px;
  background: radial-gradient(ellipse, rgba(141, 198, 63, 0.26) 0%, transparent 70%);
  pointer-events: none;
  z-index: 0;
  animation: cta-glow-pulse 4s ease-in-out infinite;
}

@keyframes cta-glow-pulse {
  0%, 100% { opacity: 0.65; transform: translateX(-50%) scale(1); }
  50%       { opacity: 1;    transform: translateX(-50%) scale(1.12); }
}

/* subtle grain on the dark card */
.cta-grain {
  position: absolute;
  inset: -50%;
  width: 200%;
  height: 200%;
  background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 256 256' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.85' numOctaves='4' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)' opacity='1'/%3E%3C/svg%3E");
  opacity: 0.04;
  pointer-events: none;
  z-index: 0;
}

.cta-inner {
  position: relative;
  z-index: 1;
}

.cta-badge {
  display: inline-block;
  font-size: 2.2rem;
  margin-bottom: 1.1rem;
  opacity: 0.55;
  animation: deco-float 5s ease-in-out infinite;
}

.cta-section h2 {
  color: #fff;
  font-size: clamp(1.65rem, 4vw, 2.2rem);
  font-weight: 800;
  margin: 0 0 0.8rem;
  line-height: 1.22;
  letter-spacing: -0.025em;
}

.cta-section > .cta-inner > p {
  color: rgba(255, 255, 255, 0.62);
  margin: 0 0 2.5rem;
  font-size: 1.02rem;
  line-height: 1.65;
}

.cta-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 1rem;
  justify-content: center;
}

/* ── Buttons (match HeroSection exactly) ────────────── */
.cta-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.5rem;
  padding: 0.85rem 2rem;
  border-radius: 50px;
  font-size: 1rem;
  font-weight: 600;
  text-decoration: none;
  transition: all 0.28s cubic-bezier(0.34, 1.56, 0.64, 1);
  letter-spacing: 0.02em;
  white-space: nowrap;
}

.cta-btn--secondary {
  background: rgba(255, 255, 255, 0.08);
  color: #fff;
  border: 1.5px solid rgba(255, 255, 255, 0.28);
  backdrop-filter: blur(8px);
  -webkit-backdrop-filter: blur(8px);
}

.cta-btn--secondary .fas {
  transition: transform 0.25s ease;
}

.cta-btn--secondary:hover {
  background: rgba(255, 255, 255, 0.16);
  border-color: rgba(255, 255, 255, 0.55);
  transform: translateY(-3px) scale(1.02);
}

.cta-btn--secondary:hover .fas {
  transform: translateX(5px);
}

/* ══════════════════════════════════════════════════════ */
/*  SHARED KEYFRAMES                                      */
/* ══════════════════════════════════════════════════════ */
@keyframes fade-in {
  from { opacity: 0; transform: translateY(10px); }
  to   { opacity: 1; transform: translateY(0); }
}

/* ══════════════════════════════════════════════════════ */
/*  RESPONSIVE                                            */
/* ══════════════════════════════════════════════════════ */
@media (max-width: 900px) {
  .story-grid,
  .features-grid,
  .awards-grid {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 768px) {
  .hero-section {
    min-height: 60vh;
    padding: 4rem 1rem 3.5rem;
  }

  .main-content {
    padding: 2.5rem 1rem 4rem;
  }

  .features-panel {
    padding: 1.75rem 1.25rem;
    border-radius: 22px;
  }

  .features-panel__header {
    flex-direction: column;
    gap: 0.85rem;
  }

  .cta-section {
    padding: 3.5rem 1.5rem;
    border-radius: 24px;
  }

  .cta-actions {
    flex-direction: column;
    align-items: stretch;
  }

  .cta-btn { width: 100%; }
}
</style>
