<template>
  <section
    id="get-started"
    :class="['get-started', { 'is-highlighted': isHighlighted }]"
    @animationend="onHighlightAnimationEnd"
  >

    <div aria-hidden="true" class="bg-grain" />
    <div aria-hidden="true" class="bg-blob bg-blob--left" />
    <div aria-hidden="true" class="bg-blob bg-blob--right" />

    <div class="section-inner">

      <!-- ── Header ──────────────────────────────────── -->
      <div class="section-header">
        <p class="section-eyebrow">
          <span class="eyebrow-line" />
          How It Works
          <span class="eyebrow-line" />
        </p>
        <h2 class="section-title">
          Up and running<br><em>in minutes</em>
        </h2>
        <p class="section-intro">
          No account. No sign-up. Open the resume builder and start creating
          your professional resume.
        </p>
      </div>

      <!-- ── Steps ───────────────────────────────────── -->
      <ol class="steps-list">
        <li
          v-for="(step, index) in steps"
          :key="index"
          class="step-item"
        >
          <div v-if="index < steps.length - 1" aria-hidden="true" class="step-connector" />

          <div class="step-number" :class="{ 'step-number--active': index === 0 }">
            {{ index + 1 }}
          </div>

          <div class="step-content">
            <div class="step-content__inner">
              <div aria-hidden="true" class="step-icon">
                <i :class="step.icon" />
              </div>
              <div>
                <h3>{{ step.title }}</h3>
                <p>{{ step.description }}</p>
              </div>
            </div>
          </div>
        </li>
      </ol>

      <!-- ── Requirements card ───────────────────────── -->
      <div class="requirements-card">
        <div aria-hidden="true" class="req-grain" />
        <div aria-hidden="true" class="req-glow" />

        <div class="req-inner">
          <div class="req-header">
            <div aria-hidden="true" class="req-icon">
              <i class="fas fa-desktop" />
            </div>
            <div>
              <h3>What you need</h3>
              <p>That's it. Nothing complicated.</p>
            </div>
          </div>

          <ul class="req-list">
            <li>
              <span class="req-check"><i class="fas fa-check" /></span>
              <span>A modern browser on a desktop or mobile device</span>
            </li>
            <li>
              <span class="req-check"><i class="fas fa-check" /></span>
              <span>Browser storage enabled for local draft saving</span>
            </li>
            <li>
              <span class="req-check"><i class="fas fa-check" /></span>
              <span>An internet connection to open the web page</span>
            </li>
          </ul>
        </div>
      </div>

    </div>
  </section>
</template>

<script>
  import { useAppStore } from '@/stores/app.js'

  export default {
    name: 'GetStartedSection',
    data () {
      return {
        isHighlighted: false,
        steps: [
          {
            icon: 'fas fa-file-alt',
            title: 'Open the Resume Builder',
            description:
              'Start in your browser. No account or sign-up required.',
          },
          {
            icon: 'fas fa-pen',
            title: 'Add Personal Details',
            description:
              'Enter your contact details and desired job title.',
          },
          {
            icon: 'fas fa-file-alt',
            title: 'Add Experience & Education',
            description:
              'Add your work history, education, and key achievements.',
          },
          {
            icon: 'fas fa-tasks',
            title: 'Add Skills & Projects',
            description:
              'Highlight professional skills, projects, and certifications.',
          },
          {
            icon: 'fas fa-file-pdf',
            title: 'Preview & Export',
            description:
              'Review your resume and export a clean PDF for your next application.',
          },
        ],
      }
    },

    computed: {
      appStore () {
        return useAppStore()
      },
    },

    watch: {
      'appStore.getStartedHighlight' () {
        // Restart the animation so pressing the button repeatedly re-triggers it.
        this.isHighlighted = false
        this.$nextTick(() => {
          this.isHighlighted = true
        })
      },
    },

    methods: {
      onHighlightAnimationEnd (event) {
        // `animationend` bubbles from children; only react to our own animation.
        if (event.target === this.$el) {
          this.isHighlighted = false
        }
      },
    },
  }
</script>

<style scoped>
* { box-sizing: border-box; }

/* ─── Section ─────────────────────────────────────────── */
.get-started {
  position: relative;
  overflow: hidden;
  padding: 6rem 1.5rem 5.5rem;
  background: linear-gradient(170deg, #f7faf4 0%, #eef5e6 50%, #f0f4ec 100%);
  scroll-margin-top: 88px;
  font-family: 'Poppins', sans-serif;
}

/* ─── Highlight animation (triggered by "See How It Works") ── */
.get-started.is-highlighted {
  animation: section-highlight 1.5s cubic-bezier(0.22, 1, 0.36, 1);
}

.get-started::after {
  content: '';
  position: absolute;
  inset: 0;
  z-index: 0;
  pointer-events: none;
  opacity: 0;
  box-shadow: inset 0 0 0 0 rgba(141, 198, 63, 0);
}

.get-started.is-highlighted::after {
  animation: highlight-ring 1.5s ease forwards;
}

/* subtle pop on the header and step cards when highlighted */
.get-started.is-highlighted .section-header {
  animation: highlight-pop 0.7s cubic-bezier(0.34, 1.56, 0.64, 1) both;
}

.get-started.is-highlighted .step-item {
  animation: highlight-pop 0.55s cubic-bezier(0.34, 1.56, 0.64, 1) both;
}

.get-started.is-highlighted .step-item:nth-child(1) { animation-delay: 0.05s; }
.get-started.is-highlighted .step-item:nth-child(2) { animation-delay: 0.12s; }
.get-started.is-highlighted .step-item:nth-child(3) { animation-delay: 0.19s; }
.get-started.is-highlighted .step-item:nth-child(4) { animation-delay: 0.26s; }
.get-started.is-highlighted .step-item:nth-child(5) { animation-delay: 0.33s; }

@keyframes section-highlight {
  0%   { box-shadow: 0 0 0 0 rgba(141, 198, 63, 0.55); }
  55%  { box-shadow: 0 0 60px 8px rgba(141, 198, 63, 0.45); }
  100% { box-shadow: 0 0 0 0 rgba(141, 198, 63, 0); }
}

@keyframes highlight-ring {
  0%   { opacity: 1; box-shadow: inset 0 0 0 0 rgba(141, 198, 63, 0.6); }
  60%  { opacity: 1; box-shadow: inset 0 0 0 8px rgba(141, 198, 63, 0.18); }
  100% { opacity: 0; box-shadow: inset 0 0 0 0 rgba(141, 198, 63, 0); }
}

@keyframes highlight-pop {
  0%   { opacity: 0.4; transform: scale(0.97) translateY(6px); }
  60%  { opacity: 1;   transform: scale(1.015); }
  100% { opacity: 1;   transform: scale(1) translateY(0); }
}

/* ── Grain ────────────────────────────────────────────── */
.bg-grain {
  position: absolute;
  inset: -50%;
  width: 200%;
  height: 200%;
  background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 256 256' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.85' numOctaves='4' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)' opacity='1'/%3E%3C/svg%3E");
  opacity: 0.028;
  pointer-events: none;
  z-index: 0;
}

/* ── Blobs ────────────────────────────────────────────── */
.bg-blob {
  position: absolute;
  border-radius: 50%;
  pointer-events: none;
  z-index: 0;
}

.bg-blob--left {
  width: 420px;
  height: 420px;
  top: -100px;
  left: -120px;
  background: radial-gradient(circle, rgba(141, 198, 63, 0.18) 0%, transparent 70%);
  animation: blob-drift 10s ease-in-out infinite alternate;
}

.bg-blob--right {
  width: 360px;
  height: 360px;
  bottom: -80px;
  right: -100px;
  background: radial-gradient(circle, rgba(141, 198, 63, 0.12) 0%, transparent 70%);
  animation: blob-drift 13s ease-in-out infinite alternate-reverse;
}

@keyframes blob-drift {
  from { transform: translate(0, 0) scale(1); }
  to   { transform: translate(20px, 16px) scale(1.07); }
}

/* ─── Inner ───────────────────────────────────────────── */
.section-inner {
  position: relative;
  z-index: 1;
  max-width: 780px;
  margin: 0 auto;
}

/* ─── Header ──────────────────────────────────────────── */
.section-header {
  text-align: center;
  margin-bottom: 3.5rem;
  animation: content-rise 0.9s cubic-bezier(0.22, 1, 0.36, 1) both;
}

@keyframes content-rise {
  from { opacity: 0; transform: translateY(20px); }
  to   { opacity: 1; transform: translateY(0); }
}

.section-eyebrow {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 0.75rem;
  margin: 0 0 1rem;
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

.section-title {
  font-size: clamp(2rem, 5vw, 2.9rem);
  font-weight: 800;
  color: #1a2010;
  line-height: 1.15;
  letter-spacing: -0.025em;
  margin: 0 0 1rem;
}

.section-title em {
  font-style: normal;
  color: #5a8f24;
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
  animation: underline-grow 0.75s cubic-bezier(0.22, 1, 0.36, 1) 0.5s both;
}

@keyframes underline-grow {
  from { transform: scaleX(0); }
  to   { transform: scaleX(1); }
}

.section-intro {
  font-size: 1rem;
  line-height: 1.72;
  color: #5c6370;
  margin: 0;
  max-width: 560px;
  margin-left: auto;
  margin-right: auto;
}

/* ─── Steps list ──────────────────────────────────────── */
.steps-list {
  list-style: none;
  padding: 0;
  margin: 0 0 2rem;
  display: flex;
  flex-direction: column;
}

/* ─── Single step ─────────────────────────────────────── */
.step-item {
  display: grid;
  grid-template-columns: 48px 1fr;
  gap: 0 1.25rem;
  position: relative;
}

/* vertical connector line */
.step-connector {
  position: absolute;
  left: 23px;
  top: 48px;
  bottom: 0;
  width: 2px;
  background: linear-gradient(to bottom, rgba(141, 198, 63, 0.5), rgba(141, 198, 63, 0.08));
  z-index: 0;
}

/* number bubble */
.step-number {
  position: relative;
  z-index: 1;
  width: 48px;
  height: 48px;
  flex-shrink: 0;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 50%;
  background: #fff;
  border: 2px solid rgba(141, 198, 63, 0.35);
  font-size: 1rem;
  font-weight: 800;
  color: #5a8f24;
  box-shadow: 0 4px 16px rgba(141, 198, 63, 0.15);
  transition: background 0.25s ease, border-color 0.25s ease, color 0.25s ease, box-shadow 0.25s ease;
}

.step-item:hover .step-number,
.step-number--active {
  background: linear-gradient(135deg, #8dc63f, #5a8f24);
  border-color: transparent;
  color: #fff;
  box-shadow: 0 6px 20px rgba(141, 198, 63, 0.42);
}

/* content card */
.step-content {
  padding-bottom: 1.5rem;
}

.step-content__inner {
  display: flex;
  align-items: flex-start;
  gap: 1rem;
  background: #fff;
  border: 1px solid rgba(30, 33, 36, 0.07);
  border-radius: 20px;
  padding: 1.4rem 1.5rem;
  box-shadow: 0 4px 20px rgba(30, 33, 36, 0.05);
  transition: border-color 0.25s ease, box-shadow 0.25s ease, transform 0.25s ease;
  position: relative;
  overflow: hidden;
}

/* green left accent bar */
.step-content__inner::before {
  content: '';
  position: absolute;
  left: 0; top: 0; bottom: 0;
  width: 3px;
  background: linear-gradient(to bottom, #8dc63f, #5a8f24);
  border-radius: 20px 0 0 20px;
  transform: scaleY(0);
  transform-origin: top;
  transition: transform 0.32s ease;
}

.step-item:hover .step-content__inner::before { transform: scaleY(1); }

.step-item:hover .step-content__inner {
  border-color: rgba(141, 198, 63, 0.28);
  box-shadow: 0 12px 36px rgba(30, 33, 36, 0.09);
  transform: translateX(4px);
}

/* icon */
.step-icon {
  flex-shrink: 0;
  width: 44px;
  height: 44px;
  border-radius: 13px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: linear-gradient(145deg, #e4f5cc, #cdeaa8);
  color: #4a7a1e;
  font-size: 1.1rem;
  box-shadow: 0 3px 10px rgba(141, 198, 63, 0.2);
  transition: transform 0.28s cubic-bezier(0.34, 1.56, 0.64, 1);
}

.step-item:hover .step-icon {
  transform: scale(1.12) rotate(-4deg);
}

.step-content h3 {
  margin: 0 0 0.4rem;
  font-size: 1rem;
  font-weight: 700;
  color: #1a2010;
  line-height: 1.3;
}

.step-content p {
  margin: 0;
  font-size: 0.9rem;
  line-height: 1.7;
  color: #5c6370;
}

/* ─── Requirements card ───────────────────────────────── */
.requirements-card {
  position: relative;
  overflow: hidden;
  background: #1a2010;
  border-radius: 26px;
  padding: 2.5rem;
  box-shadow: 0 20px 60px rgba(26, 32, 16, 0.3);
  margin-top: 0.5rem;
}

.req-grain {
  position: absolute;
  inset: -50%;
  width: 200%;
  height: 200%;
  background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 256 256' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.85' numOctaves='4' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)' opacity='1'/%3E%3C/svg%3E");
  opacity: 0.04;
  pointer-events: none;
  z-index: 0;
}

.req-glow {
  position: absolute;
  top: -60px;
  right: -60px;
  width: 320px;
  height: 320px;
  background: radial-gradient(ellipse, rgba(141, 198, 63, 0.22) 0%, transparent 70%);
  pointer-events: none;
  z-index: 0;
  animation: glow-pulse 5s ease-in-out infinite;
}

@keyframes glow-pulse {
  0%, 100% { opacity: 0.7; transform: scale(1); }
  50%       { opacity: 1;   transform: scale(1.1); }
}

.req-inner {
  position: relative;
  z-index: 1;
}

.req-header {
  display: flex;
  align-items: flex-start;
  gap: 1.1rem;
  margin-bottom: 1.75rem;
  padding-bottom: 1.5rem;
  border-bottom: 1px solid rgba(255, 255, 255, 0.07);
}

.req-icon {
  flex-shrink: 0;
  width: 52px;
  height: 52px;
  border-radius: 15px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: rgba(141, 198, 63, 0.15);
  color: #8dc63f;
  font-size: 1.4rem;
  box-shadow: 0 4px 16px rgba(141, 198, 63, 0.2);
}

.req-header h3 {
  margin: 0 0 0.25rem;
  font-size: 1.2rem;
  font-weight: 700;
  color: #fff;
}

.req-header p {
  margin: 0;
  font-size: 0.88rem;
  color: rgba(255, 255, 255, 0.5);
  line-height: 1.5;
}

.req-list {
  list-style: none;
  padding: 0;
  margin: 0;
  display: flex;
  flex-direction: column;
  gap: 0.85rem;
}

.req-list li {
  display: flex;
  align-items: flex-start;
  gap: 0.85rem;
  font-size: 0.92rem;
  line-height: 1.6;
  color: rgba(255, 255, 255, 0.75);
}

.req-check {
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
  margin-top: 0.15rem;
  box-shadow: 0 2px 8px rgba(141, 198, 63, 0.38);
}

.req-list strong {
  color: #fff;
  font-weight: 700;
}

/* ─── Responsive ──────────────────────────────────────── */
@media (max-width: 768px) {
  .get-started {
    padding: 4rem 1rem 4rem;
  }

  .step-content__inner {
    flex-direction: column;
    gap: 0.75rem;
    padding: 1.25rem;
  }

  .requirements-card {
    padding: 1.75rem 1.5rem;
    border-radius: 22px;
  }

  .req-header {
    flex-direction: column;
    gap: 0.75rem;
  }
}

@media (max-width: 480px) {
  .step-item {
    grid-template-columns: 40px 1fr;
    gap: 0 1rem;
  }

  .step-number {
    width: 40px;
    height: 40px;
    font-size: 0.9rem;
  }

  .step-connector {
    left: 19px;
    top: 40px;
  }
}
</style>
