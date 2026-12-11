<template>
  <section id="features" class="key-features">

    <!-- ── Header ─────────────────────────────────────── -->
    <div class="features-header">
      <p class="features-eyebrow">
        <span class="eyebrow-line" />
        What's Inside
        <span class="eyebrow-line" />
      </p>
      <h2 class="features-title">Everything You Need. Right in Your Browser.</h2>
      <p class="features-intro">
        Build your resume, review it live, and export a PDF — without creating
        an account.
      </p>
    </div>

    <!-- ── Grid ───────────────────────────────────────── -->
    <div class="features-grid">
      <div
        v-for="(feature, index) in features"
        :key="index"
        class="feature-card"
      >
        <div aria-hidden="true" class="feature-card__icon">
          <i :class="feature.icon" />
        </div>
        <div class="feature-card__body">
          <h3>{{ feature.title }}</h3>
          <p>{{ feature.description }}</p>
          <a
            v-if="feature.cta"
            class="feature-card__cta"
            :href="feature.cta.href"
          >
            {{ feature.cta.label }}
            <i aria-hidden="true" class="fas fa-arrow-right" />
          </a>
        </div>
        <div v-if="feature.tag" class="feature-card__tag">{{ feature.tag }}</div>
      </div>
    </div>

    <!-- ── Divider ────────────────────────────────────── -->
    <div class="features-break">
      <span class="break-line" />
    </div>

    <!-- ── Resume Builder highlight ─────────────────────── -->
    <div class="features-highlight">
      <div aria-hidden="true" class="features-highlight__icon">
        <i class="fas fa-bolt" />
      </div>
      <div class="features-highlight__body">
        <p class="features-highlight__eyebrow">Resume Builder</p>
        <h3 class="features-highlight__title">No Sign-Up. No Sign-In. Just Start.</h3>
        <p class="features-highlight__text">
          Open the resume builder and start right away — no account to create,
          no password to remember, and no email to verify. Your draft is saved
          in your browser.
        </p>
      </div>
    </div>

  </section>
</template>

<script>
  export default {
    name: 'KeyFeatures',
    data () {
      return {
        features: [
          {
            icon: 'fas fa-file-alt',
            title: 'Build Your Resume',
            description:
              'Create a professional resume for any industry. Add personal details, experience, education, skills, and projects.',
            tag: null,
            cta: null,
          },
          {
            icon: 'fas fa-folder-open',
            title: 'Organize Your Experience',
            description:
              'Add work history, education, certifications, and projects in clear, easy-to-edit sections.',
            tag: null,
            cta: null,
          },
          {
            icon: 'fas fa-file-pdf',
            title: 'Export as PDF',
            description:
              'Save your resume as a PDF with one tap. Send it by email or print it — anytime, anywhere.',
            tag: null,
            cta: null,
          },
          {
            icon: 'fas fa-mobile-screen-button',
            title: 'Review Anytime',
            description:
              'Return to your browser to review your draft, make quick edits, and prepare it for your next application.',
            tag: null,
            cta: null,
          },
          {
            icon: 'fas fa-globe',
            title: 'Use on Desktop or Mobile',
            description:
              'Open the resume builder in a modern browser on your desktop or mobile device. No app download required.',
            tag: null,
            cta: {
              label: 'Open the resume builder',
              href: '/resume-builder',
            },
          },
          {
            icon: 'fas fa-map-signs',
            title: 'Easy to Learn',
            description:
              'Clear sections and a live preview guide you through creating your resume.',
            tag: null,
            cta: null,
          },
          {
            icon: 'fas fa-user-shield',
            title: 'Your Info Is Private',
            description:
              'Nothing is shared without your permission. Your personal details stay on your device.',
            tag: null,
            cta: null,
          },
        ],
      }
    },
  }
</script>

<style scoped>
/* ─── Base ────────────────────────────────────────────── */
* { box-sizing: border-box; }

.key-features {
  padding: 5rem 1.5rem;
  background: #fff;
  max-width: 100%;
  scroll-margin-top: 88px;
  font-family: 'Poppins', sans-serif;
}

/* ─── Header ──────────────────────────────────────────── */
.features-header {
  text-align: center;
  margin-bottom: 3.5rem;
  max-width: 720px;
  margin-left: auto;
  margin-right: auto;
}

/* eyebrow — matches site-wide pattern */
.features-eyebrow {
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

.features-title {
  font-size: clamp(2rem, 5vw, 2.9rem);
  font-weight: 800;
  color: #1a2010;
  margin: 0 0 1rem;
  letter-spacing: -0.025em;
  line-height: 1.15;
}

.features-intro {
  font-size: 1rem;
  line-height: 1.72;
  color: #5c6370;
  margin: 0;
}

/* ─── Grid ────────────────────────────────────────────── */
.features-grid {
  display: flex;
  flex-wrap: wrap;
  justify-content: center;
  gap: 1.5rem;
  max-width: 1300px;
  margin: 0 auto;
  padding: 0 1rem;
}

/* ─── Card ────────────────────────────────────────────── */
.feature-card {
  position: relative;
  background: #fff;
  border: 1px solid rgba(30, 33, 36, 0.08);
  border-radius: 20px;
  padding: 2rem 1.75rem;
  display: flex;
  flex-direction: column;
  gap: 1rem;
  transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
  overflow: hidden;
  flex: 1 1 280px;
  max-width: 320px;
}

/* green top bar on hover */
.feature-card::before {
  content: '';
  position: absolute;
  top: 0; left: 0; right: 0;
  height: 3px;
  background: linear-gradient(90deg, #8dc63f, #5a8f24);
  transform: scaleX(0);
  transform-origin: left;
  transition: transform 0.32s ease;
  border-radius: 20px 20px 0 0;
}

.feature-card:hover::before { transform: scaleX(1); }

.feature-card:hover {
  border-color: rgba(141, 198, 63, 0.3);
  box-shadow: 0 16px 40px rgba(30, 33, 36, 0.09);
  transform: translateY(-5px);
}

/* ─── Icon ────────────────────────────────────────────── */
.feature-card__icon {
  width: 48px;
  height: 48px;
  border-radius: 14px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: linear-gradient(145deg, #e4f5cc, #cdeaa8);
  color: #4a7a1e;
  font-size: 1.15rem;
  flex-shrink: 0;
  box-shadow: 0 3px 10px rgba(141, 198, 63, 0.2);
  transition: transform 0.28s cubic-bezier(0.34, 1.56, 0.64, 1);
}

.feature-card:hover .feature-card__icon {
  transform: scale(1.12) rotate(-4deg);
}

/* ─── Body ────────────────────────────────────────────── */
.feature-card__body { flex: 1; }

.feature-card__body h3 {
  font-size: 0.97rem;
  font-weight: 700;
  color: #1a2010;
  margin: 0 0 0.5rem;
  line-height: 1.3;
}

.feature-card__body p {
  font-size: 0.84rem;
  line-height: 1.65;
  color: #5c6370;
  margin: 0;
  transition: color 0.25s ease;
}

.feature-card:hover .feature-card__body p {
  color: #374151;
}

/* ─── Inline CTA link ─────────────────────────────────── */
.feature-card__cta {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  margin-top: 0.85rem;
  font-size: 0.8rem;
  font-weight: 700;
  color: #5a8f24;
  text-decoration: none;
  transition: gap 0.22s ease, color 0.22s ease;
}

.feature-card__cta i {
  font-size: 0.7rem;
  transition: transform 0.22s ease;
}

.feature-card__cta:hover {
  color: #3f6b16;
  gap: 0.6rem;
}

.feature-card__cta:hover i {
  transform: translateX(2px);
}

/* ─── Unique tag ──────────────────────────────────────── */
.feature-card__tag {
  display: inline-flex;
  align-self: flex-start;
  font-size: 0.62rem;
  font-weight: 700;
  letter-spacing: 0.08em;
  text-transform: uppercase;
  color: #5a8f24;
  background: rgba(141, 198, 63, 0.12);
  padding: 3px 8px;
  border-radius: 20px;
}

/* ─── Break / divider ─────────────────────────────────── */
.features-break {
  display: flex;
  justify-content: center;
  max-width: 1300px;
  margin: 3.5rem auto 3rem;
  padding: 0 1rem;
}

.break-line {
  display: block;
  width: 100%;
  height: 1px;
  background: linear-gradient(
    to right,
    transparent,
    rgba(30, 33, 36, 0.1) 50%,
    transparent
  );
}

/* ─── Resume Builder highlight ────────────────────────── */
.features-highlight {
  display: flex;
  align-items: center;
  gap: 1.75rem;
  max-width: 900px;
  margin: 0 auto;
  padding: 2.25rem 2.5rem;
  border-radius: 22px;
  background: linear-gradient(135deg, #eef8dd, #f7fbf0);
  border: 1px solid rgba(141, 198, 63, 0.25);
}

.features-highlight__icon {
  width: 56px;
  height: 56px;
  flex-shrink: 0;
  border-radius: 16px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: linear-gradient(145deg, #8dc63f, #5a8f24);
  color: #fff;
  font-size: 1.35rem;
  box-shadow: 0 6px 16px rgba(90, 143, 36, 0.3);
}

.features-highlight__eyebrow {
  margin: 0 0 0.35rem;
  font-size: 0.7rem;
  font-weight: 700;
  letter-spacing: 0.14em;
  text-transform: uppercase;
  color: #5a8f24;
}

.features-highlight__title {
  margin: 0 0 0.6rem;
  font-size: 1.25rem;
  font-weight: 800;
  color: #1a2010;
  letter-spacing: -0.01em;
  line-height: 1.25;
}

.features-highlight__text {
  margin: 0;
  font-size: 0.9rem;
  line-height: 1.68;
  color: #5c6370;
}

/* ─── Responsive ──────────────────────────────────────── */
@media (max-width: 1100px) {
  .features-grid {
    grid-template-columns: repeat(2, 1fr);
  }
}

@media (max-width: 640px) {
  .key-features {
    padding: 4rem 1rem;
  }

  .features-grid {
    grid-template-columns: 1fr;
    gap: 1rem;
    padding: 0;
  }

  .feature-card {
    padding: 1.4rem 1.25rem;
  }

  .features-break {
    margin: 2.5rem auto 2rem;
  }

  .features-highlight {
    flex-direction: column;
    align-items: flex-start;
    padding: 1.75rem 1.5rem;
    gap: 1rem;
  }
}

* {
  -webkit-font-smoothing: antialiased;
  -moz-osx-font-smoothing: grayscale;
}
</style>
