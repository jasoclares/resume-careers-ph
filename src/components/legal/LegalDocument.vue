<template>
  <div class="legal-page">
    <GlobalHeader />

    <!-- Hero -->
    <div class="legal-hero">
      <div aria-hidden="true" class="legal-grain" />
      <div aria-hidden="true" class="legal-accent legal-accent--left" />
      <div aria-hidden="true" class="legal-accent legal-accent--right" />

      <div class="legal-hero__content">
        <p class="legal-eyebrow">
          <span class="eyebrow-line" />
          {{ eyebrow }}
          <span class="eyebrow-line" />
        </p>
        <h1>{{ title }}<em v-if="accent"> {{ accent }}</em></h1>
        <p v-if="intro" class="legal-tagline">{{ intro }}</p>
      </div>
    </div>

    <main class="legal-main">
      <div class="legal-container">
        <slot name="top" />

        <nav
          v-if="showToc"
          aria-label="On this page"
          class="legal-toc"
        >
          <h2>This page includes:</h2>
          <ul>
            <li
              v-for="section in sections"
              :key="section.id"
            >
              <a :href="`#${section.id}`">
                <i class="fas fa-chevron-right" />
                {{ section.title }}
              </a>
            </li>
          </ul>
        </nav>

        <section
          v-for="section in sections"
          :id="section.id"
          :key="section.id"
          class="legal-section"
        >
          <h2>{{ section.title }}</h2>
          <p v-if="section.lead" class="legal-section__lead">{{ section.lead }}</p>

          <ol>
            <li
              v-for="(item, index) in section.items"
              :key="index"
            >
              <span
                aria-hidden="true"
                class="legal-item__num"
              >{{ toRoman(index + 1) }}</span>
              <div class="legal-item__body">
                <p>{{ item.text }}</p>
                <p v-if="item.link" class="legal-item__link">
                  <a :href="item.link.href">{{ item.link.label }}</a>
                </p>
                <ul v-if="item.subitems" class="legal-sublist">
                  <li
                    v-for="(sub, subIndex) in item.subitems"
                    :key="subIndex"
                  >{{ sub }}</li>
                </ul>
              </div>
            </li>
          </ol>

          <p v-if="section.note" class="legal-section__note">{{ section.note }}</p>
        </section>

        <p v-if="contact" class="legal-contact">
          {{ contact.text }}
          <a :href="contact.href">{{ contact.hrefLabel }}</a>
        </p>

        <router-link
          v-if="backLink"
          class="legal-back-link"
          :to="backLink"
        >
          <i class="fas fa-arrow-left" />
          Back to Home
        </router-link>
      </div>
    </main>

    <GlobalFooter />
  </div>
</template>

<script>
  import GlobalHeader from '@/components/global/GlobalHeader.vue'
  import GlobalFooter from '@/components/global/GlobalFooter.vue'

  export default {
    name: 'LegalDocument',
    components: {
      GlobalHeader,
      GlobalFooter,
    },

    props: {
      eyebrow: { type: String, required: true },
      title: { type: String, required: true },
      accent: { type: String, default: '' },
      intro: { type: String, default: '' },
      showToc: { type: Boolean, default: false },
      /**
       * One entry per numbered chapter, e.g. "Privacy Policy".
       * { id, title, lead?, note?, items: [{ text, subitems?: [] }] }
       */
      sections: { type: Array, default: () => [] },
      /** Bottom contact bar. { text, href, hrefLabel } */
      contact: { type: Object, default: null },
      backLink: { type: String, default: '' },
    },

    methods: {
      toRoman (n) {
        const numerals = [
          [1000, 'm'], [900, 'cm'], [500, 'd'], [400, 'cd'],
          [100, 'c'], [90, 'xc'], [50, 'l'], [40, 'xl'],
          [10, 'x'], [9, 'ix'], [5, 'v'], [4, 'iv'], [1, 'i'],
        ]
        let out = ''
        for (const [value, symbol] of numerals) {
          while (n >= value) {
            out += symbol
            n -= value
          }
        }
        return out
      },
    },
  }
</script>

<style scoped>
* { box-sizing: border-box; }

/* ─── Page ────────────────────────────────────────────── */
.legal-page {
  position: relative;
  min-height: 100vh;
  padding-top: 72px;
  background: #fff;
  font-family: 'Poppins', sans-serif;
}

/* ══════════════════════════════════════════════════════ */
/*  HERO                                                  */
/* ══════════════════════════════════════════════════════ */
.legal-hero {
  position: relative;
  overflow: hidden;
  display: flex;
  align-items: center;
  justify-content: center;
  text-align: center;
  min-height: 40vh;
  padding: 5.5rem 1.5rem 4.5rem;
  background: linear-gradient(160deg, #ffffff 0%, #f2fbea 50%, #e6f5d4 100%);
  border-bottom: 1px solid rgba(141, 198, 63, 0.18);
}

.legal-grain {
  position: absolute;
  inset: -50%;
  width: 200%;
  height: 200%;
  background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 256 256' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.85' numOctaves='4' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)' opacity='1'/%3E%3C/svg%3E");
  opacity: 0.032;
  pointer-events: none;
  z-index: 0;
}

.legal-accent {
  position: absolute;
  border-radius: 50%;
  pointer-events: none;
  z-index: 0;
}

.legal-accent--left {
  width: 420px;
  height: 420px;
  top: -110px;
  left: -90px;
  background: radial-gradient(circle, rgba(141, 198, 63, 0.24) 0%, transparent 70%);
  animation: legal-blob-drift 9s ease-in-out infinite alternate;
}

.legal-accent--right {
  width: 460px;
  height: 460px;
  bottom: -130px;
  right: -110px;
  background: radial-gradient(circle, rgba(141, 198, 63, 0.15) 0%, transparent 70%);
  animation: legal-blob-drift 12s ease-in-out infinite alternate-reverse;
}

@keyframes legal-blob-drift {
  from { transform: translate(0, 0) scale(1); }
  to   { transform: translate(22px, 16px) scale(1.08); }
}

.legal-hero__content {
  position: relative;
  z-index: 1;
  max-width: 720px;
  margin: 0 auto;
  animation: legal-content-rise 0.9s cubic-bezier(0.22, 1, 0.36, 1) both;
}

@keyframes legal-content-rise {
  from { opacity: 0; transform: translateY(22px); }
  to   { opacity: 1; transform: translateY(0); }
}

.legal-eyebrow {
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

.legal-hero__content h1 {
  font-size: clamp(2rem, 5vw, 2.9rem);
  font-weight: 800;
  color: #1a2010;
  line-height: 1.18;
  letter-spacing: -0.025em;
  /* Breathing room below the headline so the accent underline never crowds
     the lead paragraph (scales down gently on small screens). */
  margin: 0 0 clamp(1.7rem, 3.4vw, 2.25rem);
}

.legal-hero__content h1 em {
  font-style: normal;
  color: #5a8f24;
  position: relative;
}

.legal-hero__content h1 em::after {
  content: '';
  position: absolute;
  left: 0;
  bottom: -4px;
  width: 100%;
  height: 3px;
  background: linear-gradient(90deg, #8dc63f, #5a8f24);
  border-radius: 2px;
  transform-origin: left;
  animation: legal-underline-grow 0.75s cubic-bezier(0.22, 1, 0.36, 1) 0.5s both;
}

@keyframes legal-underline-grow {
  from { transform: scaleX(0); }
  to   { transform: scaleX(1); }
}

.legal-tagline {
  font-size: 1.02rem;
  line-height: 1.7;
  color: #5c6370;
  margin: 0;
  max-width: 620px;
  margin-left: auto;
  margin-right: auto;
}

/* ══════════════════════════════════════════════════════ */
/*  MAIN                                                  */
/* ══════════════════════════════════════════════════════ */
.legal-main {
  position: relative;
  padding: 3.5rem 1.5rem 5rem;
}

.legal-container {
  position: relative;
  z-index: 1;
  max-width: 860px;
  margin: 0 auto;
}

/* ─── Table of contents ───────────────────────────────── */
.legal-toc {
  background: #fff;
  border: 1px solid rgba(30, 33, 36, 0.07);
  border-radius: 18px;
  padding: 1.5rem 1.75rem;
  box-shadow: 0 4px 18px rgba(30, 33, 36, 0.05);
  margin-bottom: 2.5rem;
}

.legal-toc h2 {
  margin: 0 0 0.75rem;
  font-size: 0.95rem;
  font-weight: 700;
  color: #1a2010;
  text-transform: uppercase;
  letter-spacing: 0.06em;
}

.legal-toc ul {
  list-style: none;
  padding: 0;
  margin: 0;
  display: flex;
  flex-direction: column;
  gap: 0.45rem;
}

.legal-toc a {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  font-size: 0.92rem;
  color: #4a7a1e;
  text-decoration: none;
  transition: color 0.22s ease, gap 0.22s ease;
}

.legal-toc a i {
  font-size: 0.5rem;
  color: rgba(141, 198, 63, 0.6);
}

.legal-toc a:hover {
  color: #1a2010;
  gap: 0.65rem;
}

/* ─── Sections ────────────────────────────────────────── */
.legal-section {
  scroll-margin-top: 96px;
  margin-top: 1.75rem;
}

.legal-section h2 {
  display: flex;
  align-items: flex-start;
  gap: 0.9rem;
  font-size: clamp(1.25rem, 3vw, 1.6rem);
  font-weight: 800;
  color: #1a2010;
  line-height: 1.3;
  letter-spacing: -0.015em;
  margin: 0 0 0.4rem;
}

.legal-section h2::before {
  content: '';
  flex-shrink: 0;
  width: 5px;
  height: 24px;
  border-radius: 3px;
  background: linear-gradient(to bottom, #8dc63f, #5a8f24);
}

.legal-section__lead {
  font-size: 1rem;
  line-height: 1.7;
  color: #5c6370;
  margin: 0 0 1.25rem;
}

.legal-section ol {
  list-style: none;
  padding: 0;
  margin: 0;
  display: flex;
  flex-direction: column;
  gap: 1rem;
}

.legal-section ol li {
  display: flex;
  align-items: flex-start;
  gap: 1rem;
  font-size: 0.98rem;
  line-height: 1.8;
  color: #37414d;
}

.legal-item__num {
  flex-shrink: 0;
  min-width: 38px;
  height: 38px;
  padding: 0 0.35rem;
  border-radius: 50%;
  background: linear-gradient(135deg, #8dc63f, #5a8f24);
  color: #fff;
  font-size: 0.8rem;
  font-weight: 700;
  font-style: italic;
  display: flex;
  align-items: center;
  justify-content: center;
  margin-top: 0.1rem;
  box-shadow: 0 2px 10px rgba(141, 198, 63, 0.3);
}

.legal-item__body {
  flex: 1;
}

.legal-item__body p {
  margin: 0;
}

.legal-item__link {
  margin: 0;
}

.legal-item__link a {
  color: #4a7a1e;
  font-weight: 600;
  text-decoration: none;
  transition: color 0.22s ease;
}

.legal-item__link a:hover {
  color: #5a8f24;
  text-decoration: underline;
}

.legal-item__body p + ul {
  margin-top: 0.6rem;
}

.legal-sublist {
  list-style: disc;
  padding-left: 1.25rem;
  margin: 0.6rem 0 0;
  display: flex;
  flex-direction: column;
  gap: 0.35rem;
  color: #37414d;
  font-size: 0.96rem;
  line-height: 1.65;
}

.legal-section__note {
  font-size: 0.95rem;
  line-height: 1.7;
  color: #5c6370;
  border-left: 3px solid rgba(141, 198, 63, 0.45);
  padding: 0.75rem 1rem;
  background: rgba(141, 198, 63, 0.05);
  border-radius: 0 10px 10px 0;
  margin-top: 1.25rem;
}

/* ─── Contact + back link ─────────────────────────────── */
.legal-contact {
  margin-top: 3rem;
  font-size: 1rem;
  color: #37414d;
}

.legal-contact a {
  color: #4a7a1e;
  font-weight: 600;
  text-decoration: none;
  transition: color 0.22s ease;
}

.legal-contact a:hover {
  color: #5a8f24;
  text-decoration: underline;
}

.legal-back-link {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  margin-top: 1.1rem;
  font-size: 0.92rem;
  font-weight: 600;
  color: #4a7a1e;
  text-decoration: none;
  transition: color 0.22s ease, gap 0.22s ease;
}

.legal-back-link i {
  font-size: 0.8rem;
  color: rgba(141, 198, 63, 0.7);
}

.legal-back-link:hover {
  color: #1a2010;
  gap: 0.7rem;
}

/* ─── Responsive ──────────────────────────────────────── */
@media (max-width: 768px) {
  .legal-page {
    padding-top: 64px;
  }

  .legal-hero {
    min-height: 34vh;
    padding: 3.5rem 1rem 3rem;
  }

  .legal-main {
    padding: 2.75rem 1rem 3.5rem;
  }

  .legal-toc {
    padding: 1.25rem 1.25rem;
  }
}
</style>
