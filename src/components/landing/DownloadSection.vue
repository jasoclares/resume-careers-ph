<template>
  <section id="download" class="download-section">
    <div class="section-inner">

      <div class="download-card">
        <div aria-hidden="true" class="card-grain" />
        <div aria-hidden="true" class="card-glow" />

        <!-- ── Left: Text ─────────────────────────────── -->
        <div class="download-text">

          <p class="section-eyebrow">
            <span class="eyebrow-line" />
            Browser Resume Builder
            <span class="eyebrow-line" />
          </p>

          <h2 class="section-title">
            Build your resume.<br><em>Right in your browser.</em>
          </h2>

          <p class="section-intro">
            Create, preview, and export a professional resume without creating
            an account or downloading an app.
          </p>

          <ul class="highlights">
            <li>
              <span class="highlight-icon"><i class="fas fa-check" /></span>
              Free to use
            </li>
            <li>
              <span class="highlight-icon"><i class="fas fa-check" /></span>
              No account or sign-up required
            </li>
            <li>
              <span class="highlight-icon"><i class="fas fa-check" /></span>
              Your draft stays in your browser
            </li>
          </ul>

          <!-- Resume builder button -->
          <div class="store-actions">
            <router-link
              class="store-btn"
              to="/resume-builder"
            >
              <i class="fas fa-file-alt" />
              <span>
                <small>Free · Browser-based</small>
                Open Resume Builder
              </span>
            </router-link>
          </div>

          <!-- Browser hint -->
          <p class="install-hint">
            <i class="fas fa-shield-alt" />
            <span>
              Use a modern browser on desktop or mobile. No app download required.
            </span>
          </p>

        </div>

        <!-- ── Right: Screenshot ──────────────────────── -->
        <div class="download-visual">
          <div class="browser-frame">
            <div class="browser-inner">
              <img
                alt="Resume PH Careers resume builder"
                class="resume-logo"
                :src="appScreenshot"
              >
            </div>
          </div>
        </div>

      </div>
    </div>
  </section>
</template>

<script>
  import appScreenshot from '@/assets/images/resume-ph-careers-logo-dark.png'

  export default {
    name: 'DownloadSection',
    data () {
      return {
        appScreenshot,
      }
    },
  }
</script>

<style scoped>
* { box-sizing: border-box; }

.download-section {
  padding: 5rem 1.5rem;
  background: #f0f4ec;
  scroll-margin-top: 88px;
  font-family: 'Poppins', sans-serif;
}

.section-inner {
  max-width: 1100px;
  margin: 0 auto;
}

/* ─── Card ────────────────────────────────────────────── */
.download-card {
  position: relative;
  overflow: hidden;
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 3rem;
  align-items: center;
  background: #1a2010;
  border-radius: 30px;
  padding: 4rem 3.5rem;
  box-shadow: 0 24px 72px rgba(26, 32, 16, 0.32);
}

.card-grain {
  position: absolute;
  inset: -50%;
  width: 200%;
  height: 200%;
  background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 256 256' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.85' numOctaves='4' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)' opacity='1'/%3E%3C/svg%3E");
  opacity: 0.04;
  pointer-events: none;
  z-index: 0;
}

.card-glow {
  position: absolute;
  top: -80px;
  right: -80px;
  width: 420px;
  height: 420px;
  background: radial-gradient(ellipse, rgba(141, 198, 63, 0.2) 0%, transparent 70%);
  pointer-events: none;
  z-index: 0;
  animation: glow-pulse 5s ease-in-out infinite;
}

@keyframes glow-pulse {
  0%, 100% { opacity: 0.7; transform: scale(1); }
  50%       { opacity: 1;   transform: scale(1.1); }
}

/* ─── Text ────────────────────────────────────────────── */
.download-text {
  position: relative;
  z-index: 1;
  color: #fff;
}

.section-eyebrow {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  margin: 0 0 1.1rem;
  font-size: 0.72rem;
  font-weight: 700;
  letter-spacing: 0.2em;
  text-transform: uppercase;
  color: #8dc63f;
}

.eyebrow-line {
  display: block;
  width: 28px;
  height: 1.5px;
  background: linear-gradient(to right, transparent, #8dc63f, transparent);
  border-radius: 2px;
}

.section-title {
  font-size: clamp(1.9rem, 3.5vw, 2.6rem);
  font-weight: 800;
  line-height: 1.18;
  letter-spacing: -0.025em;
  margin: 0 0 1.1rem;
  color: #fff;
}

.section-title em {
  font-style: normal;
  color: #8dc63f;
  position: relative;
}

.section-title em::after {
  content: '';
  position: absolute;
  left: 0;
  bottom: -4px;
  width: 100%;
  height: 3px;
  background: linear-gradient(90deg, #8dc63f, #5a8f24);
  border-radius: 2px;
  transform-origin: left;
  animation: underline-grow 0.75s cubic-bezier(0.22, 1, 0.36, 1) 0.4s both;
}

@keyframes underline-grow {
  from { transform: scaleX(0); }
  to   { transform: scaleX(1); }
}

.section-intro {
  font-size: 0.97rem;
  line-height: 1.72;
  color: rgba(255, 255, 255, 0.65);
  margin: 0 0 1.75rem;
}

/* ── Highlights ───────────────────────────────────────── */
.highlights {
  list-style: none;
  padding: 0;
  margin: 0 0 2rem;
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
}

.highlights li {
  display: flex;
  align-items: center;
  gap: 0.85rem;
  font-size: 0.93rem;
  color: rgba(255, 255, 255, 0.88);
  line-height: 1.4;
}

.highlight-icon {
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
  box-shadow: 0 2px 8px rgba(141, 198, 63, 0.4);
}

/* ── Store button ─────────────────────────────────────── */
.store-actions {
  display: flex;
  margin-bottom: 1rem;
}

.store-btn {
  display: inline-flex;
  align-items: center;
  gap: 0.85rem;
  padding: 0.9rem 1.9rem;
  border-radius: 50px;
  text-decoration: none;
  font-weight: 600;
  background: linear-gradient(135deg, #8dc63f 0%, #6fa82e 100%);
  color: #fff;
  box-shadow: 0 4px 20px rgba(141, 198, 63, 0.42), 0 1px 4px rgba(0,0,0,0.2);
  transition: all 0.28s cubic-bezier(0.34, 1.56, 0.64, 1);
  letter-spacing: 0.01em;
}

.store-btn i {
  font-size: 1.3rem;
  flex-shrink: 0;
}

.store-btn span {
  display: flex;
  flex-direction: column;
  line-height: 1.2;
  font-size: 1.05rem;
}

.store-btn small {
  font-size: 0.65rem;
  font-weight: 400;
  opacity: 0.85;
}

.store-btn:hover {
  background: linear-gradient(135deg, #9dd44a 0%, #7db832 100%);
  transform: translateY(-3px) scale(1.03);
  box-shadow: 0 8px 30px rgba(141, 198, 63, 0.55);
}

/* ── Install hint ─────────────────────────────────────── */
.install-hint {
  display: flex;
  align-items: flex-start;
  gap: 0.65rem;
  font-size: 0.8rem;
  color: rgba(255, 255, 255, 0.45);
  line-height: 1.6;
  margin: 0;
  max-width: 380px;
  text-align: left;
}

.install-hint span {
  flex: 1;
}

.install-hint i {
  color: #8dc63f;
  font-size: 0.8rem;
  flex-shrink: 0;
  margin-top: 2px;
}

.install-hint strong {
  color: rgba(255, 255, 255, 0.75);
}

/* ─── Resume Logo & Browser Frame ───────────────────── */
.download-visual {
  position: relative;
  z-index: 1;
  display: flex;
  justify-content: center;
  align-items: center;
}

.browser-frame {
  position: relative;
  width: 460px;
  height: 320px;
  background: #111;
  border-radius: 16px;
  padding: 12px;
  box-shadow:
    0 0 0 2px #333,
    0 20px 50px rgba(0,0,0,0.6);
  border: 1px solid rgba(255,255,255,0.1);
  transition: transform 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
}

.browser-frame:hover {
  transform: translateY(-8px);
}

.browser-inner {
  position: relative;
  width: 100%;
  height: 100%;
  background: #f4f9ee;
  border-radius: 8px;
  overflow: hidden;
  border: 1px solid rgba(255,255,255,0.05);
  display: flex;
  align-items: center;
  justify-content: center;
}

.resume-logo {
  width: 100%;
  height: 100%;
  object-fit: contain;
  padding: 2.5rem;
  display: block;
}

/* ─── Responsive ──────────────────────────────────────── */
@media (max-width: 900px) {
  .download-card {
    grid-template-columns: 1fr;
    padding: 2.5rem 2rem;
    text-align: center;
  }

  .section-eyebrow { justify-content: center; }
  .highlights li   { justify-content: center; }
  .store-actions   { justify-content: center; }
  .install-hint    { justify-content: center; max-width: 100%; text-align: center; }
}

@media (max-width: 480px) {
  .browser-frame {
    width: 280px;
    height: 205px;
    border-radius: 14px;
  }
}

@media (max-width: 768px) {
  .download-section { padding: 3.5rem 1rem; }

  .download-card {
    padding: 2.25rem 1.5rem;
    border-radius: 24px;
  }

  .section-title { font-size: clamp(1.6rem, 6vw, 2rem); }
}
</style>
