<template>
  <section id="resume-builder" class="resume-builder-section">
    <div aria-hidden="true" class="glow glow--left" />
    <div aria-hidden="true" class="glow glow--right" />

    <div class="rb-inner">
      <!-- ── Copy column ─────────────────────────────── -->
      <div class="rb-copy">
        <p class="rb-eyebrow">
          <span class="eyebrow-line" />
          Resume Builder
          <span class="eyebrow-line" />
        </p>

        <h2 class="rb-title">
          Build a professional resume —<br>
          <em>right here, right now</em>
        </h2>

        <p class="rb-intro">
          Enter your details, work experience, education, skills, and projects,
          then preview your resume live and export a clean PDF. No sign-up.
        </p>

        <ul class="rb-checklist">
          <li v-for="feature in features" :key="feature">
            <i class="fas fa-check-circle" />
            <span>{{ feature }}</span>
          </li>
        </ul>

        <div class="rb-actions">
          <router-link class="rb-cta" to="/resume-builder">
            <i class="fas fa-file-alt" />
            Open the Resume Builder
          </router-link>
          <router-link class="rb-alt" to="/resume-builder">
            <i class="fas fa-arrow-right" />
            Try our resume builder — no sign in, no sign up
          </router-link>
        </div>
      </div>

      <!-- ── Mock document graphic ───────────────────── -->
      <div aria-hidden="true" class="rb-mock">
        <div class="mock-card">
          <div class="mock-card__header">
            <div class="mock-avatar" />
            <div class="mock-heading">
              <div class="mock-line mock-line--name" />
              <div class="mock-line mock-line--rank" />
            </div>
          </div>

          <div class="mock-block">
            <div class="mock-block__title mock-strip mock-strip--green" />
            <div class="mock-line" />
            <div class="mock-line mock-line--short" />
          </div>

          <div class="mock-block">
            <div class="mock-block__title mock-strip mock-strip--green" />
            <div class="mock-line" />
            <div class="mock-line mock-line--short" />
          </div>

          <div class="mock-tags">
            <span class="mock-tag" />
            <span class="mock-tag" />
            <span class="mock-tag" />
          </div>
        </div>

        <div class="mock-badge">
          <i class="fas fa-file-pdf" />
          <span>resume.pdf</span>
        </div>
      </div>
    </div>
  </section>
</template>

<script>
  export default {
    name: 'ResumeBuilderSection',
    data () {
      return {
        features: [
          'Personal info and desired job title',
          'Work experience and education entries',
          'Skills, projects and certifications',
          'Live preview with one-tap PDF export',
        ],
      }
    },
  }
</script>

<style scoped>
* { box-sizing: border-box; }

/* ─── Section ────────────────────────────────────────── */
.resume-builder-section {
  position: relative;
  overflow: hidden;
  padding: 5.5rem 1.5rem;
  font-family: 'Poppins', sans-serif;
  background:
    radial-gradient(55rem 28rem at 12% -8%, rgba(141, 198, 63, 0.14), transparent 62%),
    radial-gradient(50rem 26rem at 92% 108%, rgba(141, 198, 63, 0.1), transparent 60%),
    #f7faf1;
}

.glow {
  position: absolute;
  border-radius: 50%;
  filter: blur(70px);
  opacity: 0.35;
  pointer-events: none;
}

.glow--left {
  top: -5rem;
  left: -6rem;
  width: 22rem;
  height: 22rem;
  background: rgba(140, 198, 62, 0.35);
}

.glow--right {
  bottom: -6rem;
  right: -5rem;
  width: 18rem;
  height: 18rem;
  background: rgba(154, 213, 74, 0.3);
}

.rb-inner {
  position: relative;
  z-index: 1;
  max-width: 1150px;
  margin: 0 auto;
  display: grid;
  grid-template-columns: minmax(0, 1.05fr) minmax(0, 0.95fr);
  gap: 3.5rem;
  align-items: center;
}

/* ─── Copy ──────────────────────────────────────────── */
.rb-eyebrow {
  display: inline-flex;
  align-items: center;
  gap: 0.75rem;
  font-size: 0.78rem;
  font-weight: 600;
  letter-spacing: 0.14em;
  text-transform: uppercase;
  color: #5a8f24;
  margin: 0 0 1rem;
}

.eyebrow-line {
  width: 2.25rem;
  height: 2px;
  border-radius: 2px;
  background: linear-gradient(90deg, #8cc63e, #5a8f24);
}

.rb-title {
  font-size: clamp(1.7rem, 3.4vw, 2.5rem);
  font-weight: 800;
  line-height: 1.18;
  color: #1a2010;
  letter-spacing: -0.025em;
  margin: 0 0 1.1rem;
}

.rb-title em {
  font-style: italic;
  color: #5a8f24;
}

.rb-intro {
  font-size: 0.98rem;
  line-height: 1.75;
  color: #5c6370;
  margin: 0 0 1.75rem;
  max-width: 32rem;
}

.rb-checklist {
  list-style: none;
  margin: 0 0 2rem;
  padding: 0;
  display: grid;
  gap: 0.7rem;
  max-width: 30rem;
}

.rb-checklist li {
  display: flex;
  align-items: center;
  gap: 0.7rem;
  font-size: 0.92rem;
  font-weight: 500;
  color: #2c3e50;
}

.rb-checklist i {
  color: #8cc63e;
  font-size: 1.05rem;
  flex-shrink: 0;
}

.rb-actions {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 1.1rem;
}

.rb-cta {
  display: inline-flex;
  align-items: center;
  gap: 0.6rem;
  padding: 0.85rem 1.85rem;
  border-radius: 50px;
  background: linear-gradient(135deg, #8cc63e 0%, #6fa82e 100%);
  color: #fff;
  font-weight: 600;
  font-size: 0.97rem;
  letter-spacing: 0.02em;
  text-decoration: none;
  box-shadow: 0 4px 20px rgba(140, 198, 62, 0.35);
  transition: all 0.28s cubic-bezier(0.34, 1.56, 0.64, 1);
}

.rb-cta:hover {
  transform: translateY(-3px) scale(1.02);
  box-shadow: 0 8px 28px rgba(140, 198, 62, 0.5);
}

.rb-cta:active {
  transform: translateY(-1px) scale(0.99);
}

.rb-cta i {
  font-size: 1rem;
}

.rb-alt {
  display: inline-flex;
  align-items: center;
  gap: 0.55rem;
  padding: 0.55rem 1.1rem;
  border-radius: 50px;
  background: rgba(140, 198, 62, 0.12);
  border: 1px solid rgba(140, 198, 62, 0.35);
  color: #4a7a1e;
  font-weight: 600;
  font-size: 0.9rem;
  text-decoration: none;
  transition: all 0.28s cubic-bezier(0.34, 1.56, 0.64, 1);
}

.rb-alt:hover {
  background: rgba(140, 198, 62, 0.2);
  border-color: rgba(140, 198, 62, 0.6);
  transform: translateY(-2px);
}

.rb-alt i {
  transition: transform 0.2s ease;
}

.rb-alt:hover i {
  transform: translateX(3px);
}
/* ─── Mock document ─────────────────────────────────── */
.rb-mock {
  position: relative;
  display: flex;
  justify-content: center;
}

.mock-card {
  position: relative;
  width: 100%;
  max-width: 420px;
  background: #fff;
  border: 1px solid rgba(30, 33, 36, 0.08);
  border-radius: 18px;
  padding: 1.75rem;
  box-shadow: 0 24px 60px rgba(26, 32, 16, 0.14);
  transform: rotate(-2deg);
  transition: transform 0.35s cubic-bezier(0.34, 1.56, 0.64, 1);
  animation: mock-float 6s ease-in-out infinite;
}

.rb-mock:hover .mock-card {
  transform: rotate(0deg) translateY(-6px);
  animation-play-state: paused;
}

.mock-card__header {
  display: flex;
  align-items: center;
  gap: 0.9rem;
  padding-bottom: 1.1rem;
  border-bottom: 2px solid #8cc63e;
  margin-bottom: 1.15rem;
}

.mock-avatar {
  width: 52px;
  height: 52px;
  border-radius: 12px;
  background: linear-gradient(145deg, #e4f5cc, #cdeaa8);
}

.mock-heading {
  flex: 1;
  display: grid;
  gap: 0.5rem;
}

.mock-block {
  margin-bottom: 1.1rem;
  display: grid;
  gap: 0.55rem;
}

.mock-strip {
  height: 9px;
  border-radius: 6px;
}

.mock-strip--green {
  width: 42%;
  background: linear-gradient(90deg, #8cc63e, #a8e05a);
}

.mock-line {
  height: 8px;
  border-radius: 6px;
  background: rgba(30, 33, 36, 0.1);
}

.mock-line--name {
  height: 15px;
  width: 70%;
  background: rgba(30, 33, 36, 0.2);
}

.mock-line--rank {
  height: 9px;
  width: 46%;
}

.mock-line--short {
  width: 66%;
}

.mock-tags {
  display: flex;
  gap: 0.5rem;
  margin-top: 0.25rem;
}

.mock-tag {
  height: 22px;
  width: 74px;
  border-radius: 20px;
  background: rgba(141, 198, 63, 0.14);
}

.mock-badge {
  position: absolute;
  right: -2%;
  bottom: -1.4rem;
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  padding: 0.55rem 1.1rem;
  border-radius: 12px;
  background: #1a2010;
  color: #fff;
  font-size: 0.78rem;
  font-weight: 600;
  box-shadow: 0 12px 28px rgba(26, 32, 16, 0.28);
}

.mock-badge i {
  color: #8cc63e;
}

@keyframes mock-float {
  0%, 100% { margin-top: 0; }
  50% { margin-top: -10px; }
}

/* ─── Responsive ────────────────────────────────────── */
@media (max-width: 960px) {
  .rb-inner {
    grid-template-columns: 1fr;
    gap: 3rem;
  }

  .rb-copy {
    text-align: center;
  }

  .rb-eyebrow,
  .rb-intro,
  .rb-checklist {
    margin-left: auto;
    margin-right: auto;
  }

  .rb-actions {
    justify-content: center;
  }

  .rb-checklist {
    text-align: left;
    max-width: 30rem;
    width: 100%;
  }
}

@media (max-width: 480px) {
  .resume-builder-section {
    padding: 4rem 1rem;
  }

  .rb-actions {
    flex-direction: column;
  }

  .rb-cta,
  .rb-alt {
    width: 100%;
    justify-content: center;
  }
}

@media (prefers-reduced-motion: reduce) {
  .mock-card {
    animation: none;
  }
}
</style>
