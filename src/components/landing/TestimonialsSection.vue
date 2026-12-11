<template>
  <section class="testimonials-section">
    <div aria-hidden="true" class="bg-grain" />
    <div aria-hidden="true" class="bg-blob bg-blob--left" />
    <div aria-hidden="true" class="bg-blob bg-blob--right" />

    <div class="section-inner">

      <!-- ── Header ──────────────────────────────────── -->
      <div class="section-header">
        <p class="section-eyebrow">
          <span class="eyebrow-line" />
          Community
          <span class="eyebrow-line" />
        </p>
        <h2 class="section-title">
          Trusted by thousands of<br><em>Pinoy seafarers</em>
        </h2>
        <p class="section-intro">
          Kabaro has been the go-to community for Filipino mariners since 2017.
          Kabaro Ready! is built by the same team—so you can apply, manage your
          career, and stay contract-ready with full confidence.
        </p>

        <!-- trust bridge pill -->
        <div class="trust-bridge">
          <div class="trust-bridge__brand">
            <i class="fas fa-anchor" />
            <span>Kabaro Community</span>
          </div>
          <div class="trust-bridge__arrow">
            <i class="fas fa-long-arrow-alt-right" />
          </div>
          <div class="trust-bridge__brand trust-bridge__brand--ready">
            <i class="fas fa-mobile-alt" />
            <span>Kabaro Ready!</span>
          </div>
        </div>

        <!-- source note -->
        <p class="source-note">
          <i class="fab fa-google-play" />
          Reviews from the Kabaro App community on Google Play
        </p>
      </div>

      <!-- ── Cards ───────────────────────────────────── -->
      <div class="cards-grid">
        <article
          v-for="(review, i) in reviews"
          :key="i"
          class="review-card"
          :class="{ 'review-card--featured': review.featured }"
        >
          <div class="review-card__top">
            <div class="review-card__avatar" :style="{ background: review.color }">
              {{ review.initials }}
            </div>
            <div class="review-card__meta">
              <div class="review-card__name">{{ review.name }}</div>
              <div class="review-card__date">{{ review.date }}</div>
            </div>
            <div aria-label="5 stars" class="review-card__stars">
              <i v-for="s in 5" :key="s" class="fas fa-star" />
            </div>
          </div>

          <p class="review-card__body">"{{ review.body }}"</p>

          <div v-if="review.helpful" class="review-card__footer">
            <i class="fas fa-thumbs-up" />
            {{ review.helpful }} {{ review.helpful === 1 ? 'person' : 'people' }} found this helpful
          </div>
        </article>
      </div>

      <!-- ── Bottom CTA ──────────────────────────────── -->
      <div class="bottom-cta">
        <div class="bottom-cta__text">
          <strong>Ready to experience Kabaro Ready!?</strong>
          Be among the first seafarers to use it.
        </div>
        <a
          class="bottom-cta__btn"
          href="https://play.google.com/store/apps/details?id=com.kabaro.app"
          rel="noopener noreferrer"
          target="_blank"
        >
          <i class="fab fa-google-play" />
          <span>Join the Community</span>
          <i class="fas fa-arrow-right" />
        </a>
      </div>

    </div>
  </section>
</template>

<script>
  export default {
    name: 'TestimonialsSection',
    data () {
      return {
        reviews: [
          {
            name: 'TJ Magallanes',
            initials: 'TJ',
            color: 'linear-gradient(135deg, #1a5fa8, #3a9bd5)',
            date: 'January 2025',
            body: 'Kabaro App helps me and give me work. Thanks ng marami, Kabaro!',
            helpful: 3,
            featured: true,
          },
          {
            name: 'Jose Camacho',
            initials: 'JC',
            color: 'linear-gradient(135deg, #8dc63f, #5a8f24)',
            date: 'January 2025',
            body: 'Itong app ay nakaka tulong sa akin. Ika duwa na anak na seaman kasi nag apply nang mabuting companya. Salamat kabaro app 😊',
            helpful: 1,
            featured: true,
          },
          {
            name: 'edgar agapinan',
            initials: 'EA',
            color: 'linear-gradient(135deg, #8b5cf6, #6d28d9)',
            date: 'June 2023',
            body: 'Very informative and updated. Thank you Kabaro.',
            helpful: 10,
            featured: false,
          },
          {
            name: 'mike calubayan',
            initials: 'MC',
            color: 'linear-gradient(135deg, #e63535, #c02020)',
            date: 'May 2024',
            body: 'One stop jobs application for seafarers. Good job Kudos. Looking forward for more easy features.',
            helpful: 6,
            featured: false,
          },
          {
            name: 'Joshua Libao',
            initials: 'JL',
            color: 'linear-gradient(135deg, #10b981, #059669)',
            date: 'February 2022',
            body: 'Best app for applying seafarer jobs.',
            helpful: 8,
            featured: false,
          },
          {
            name: 'markjohn gomez',
            initials: 'MG',
            color: 'linear-gradient(135deg, #f59e0b, #d97706)',
            date: 'March 2024',
            body: 'Madaling gamitin walang gaano kaartihan. Pagmay problema sa app inaayos agad nila at nagrereply sila. Sana madami matulungan ang app na to.',
            helpful: 1,
            featured: false,
          },
          {
            name: 'fredz caranzo jr.',
            initials: 'FC',
            color: 'linear-gradient(135deg, #ec4899, #db2777)',
            date: 'July 2023',
            body: "I'm happy with this app. It replies quickly. Thank you Kabaro Apps.",
            helpful: 7,
            featured: false,
          },
          {
            name: 'Reyjan Caduyac',
            initials: 'RC',
            color: 'linear-gradient(135deg, #0ea5e9, #0284c7)',
            date: 'September 2022',
            body: 'Maganda gamitin ang apps na to. Makikita mo lahat ang mga hiring na company, at madali itong gamitin para sa mga mag-apply online.',
            helpful: 5,
            featured: false,
          },
          {
            name: 'Shean Michael Andagan',
            initials: 'SM',
            color: 'linear-gradient(135deg, #6366f1, #4f46e5)',
            date: 'June 2022',
            body: 'Malaking tulong sa seaman. Thanks po.',
            helpful: 5,
            featured: false,
          },
        ],
      }
    },
  }
</script>

<style scoped>
* { box-sizing: border-box; }

/* ─── Section ─────────────────────────────────────────── */
.testimonials-section {
  position: relative;
  overflow: hidden;
  padding: 6rem 1.5rem 5.5rem;
  background: linear-gradient(170deg, #f7faf4 0%, #eef5e6 50%, #f0f4ec 100%);
  font-family: 'Poppins', sans-serif;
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
  width: 400px;
  height: 400px;
  top: -80px;
  left: -100px;
  background: radial-gradient(circle, rgba(141, 198, 63, 0.16) 0%, transparent 70%);
  animation: blob-drift 10s ease-in-out infinite alternate;
}

.bg-blob--right {
  width: 360px;
  height: 360px;
  bottom: -60px;
  right: -80px;
  background: radial-gradient(circle, rgba(141, 198, 63, 0.11) 0%, transparent 70%);
  animation: blob-drift 13s ease-in-out infinite alternate-reverse;
}

@keyframes blob-drift {
  from { transform: translate(0, 0) scale(1); }
  to   { transform: translate(18px, 14px) scale(1.07); }
}

/* ─── Inner ───────────────────────────────────────────── */
.section-inner {
  position: relative;
  z-index: 1;
  max-width: 1100px;
  margin: 0 auto;
}

/* ─── Header ──────────────────────────────────────────── */
.section-header {
  text-align: center;
  margin-bottom: 3rem;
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
  margin: 0 0 0.85rem;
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
  font-size: 0.97rem;
  color: #5c6370;
  margin: 0 auto 1.75rem;
  line-height: 1.72;
  max-width: 600px;
}

/* ── Trust bridge pill ────────────────────────────────── */
.trust-bridge {
  display: inline-flex;
  align-items: center;
  gap: 0.75rem;
  background: #fff;
  border: 1px solid rgba(141, 198, 63, 0.22);
  border-radius: 50px;
  padding: 0.55rem 1.25rem;
  box-shadow: 0 4px 20px rgba(30, 33, 36, 0.07);
  margin-bottom: 1rem;
}

.trust-bridge__brand {
  display: flex;
  align-items: center;
  gap: 0.45rem;
  font-size: 0.78rem;
  font-weight: 700;
  color: #1a2010;
}

.trust-bridge__brand i {
  color: #8dc63f;
  font-size: 0.8rem;
}

.trust-bridge__brand--ready {
  color: #5a8f24;
}

.trust-bridge__arrow {
  color: rgba(141, 198, 63, 0.6);
  font-size: 0.9rem;
}

/* ── Source note ──────────────────────────────────────── */
.source-note {
  margin: 0;
  font-size: 0.68rem;
  color: #9ca3af;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 0.4rem;
}

.source-note .fab { color: #8dc63f; }

/* ─── Cards grid ──────────────────────────────────────── */
.cards-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 1.1rem;
  margin-bottom: 2rem;
}

/* ── Single card ──────────────────────────────────────── */
.review-card {
  background: #fff;
  border: 1px solid rgba(30, 33, 36, 0.07);
  border-radius: 20px;
  padding: 1.5rem 1.6rem;
  display: flex;
  flex-direction: column;
  gap: 0.85rem;
  position: relative;
  overflow: hidden;
  transition: border-color 0.25s ease, box-shadow 0.25s ease, transform 0.25s ease;
}

/* green top bar on hover */
.review-card::before {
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

.review-card:hover::before { transform: scaleX(1); }

.review-card:hover {
  border-color: rgba(141, 198, 63, 0.28);
  box-shadow: 0 16px 40px rgba(30, 33, 36, 0.09);
  transform: translateY(-4px);
}

/* featured */
.review-card--featured {
  border-color: rgba(141, 198, 63, 0.22);
  box-shadow: 0 8px 28px rgba(141, 198, 63, 0.12);
}

.review-card--featured::after {
  content: '⭐ Most Helpful';
  position: absolute;
  top: 14px;
  right: 14px;
  font-size: 0.58rem;
  font-weight: 700;
  letter-spacing: 0.06em;
  text-transform: uppercase;
  color: #5a8f24;
  background: rgba(141, 198, 63, 0.12);
  padding: 3px 8px;
  border-radius: 20px;
}

/* ── Card top ─────────────────────────────────────────── */
.review-card__top {
  display: flex;
  align-items: center;
  gap: 0.75rem;
}

.review-card__avatar {
  flex-shrink: 0;
  width: 38px;
  height: 38px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  color: #fff;
  font-size: 0.65rem;
  font-weight: 700;
  letter-spacing: 0.02em;
}

.review-card__meta { flex: 1; min-width: 0; }

.review-card__name {
  font-size: 0.85rem;
  font-weight: 700;
  color: #1a2010;
  line-height: 1.2;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.review-card__date {
  font-size: 0.65rem;
  color: #9ca3af;
  margin-top: 1px;
}

.review-card__stars {
  display: flex;
  gap: 2px;
  color: #f5a623;
  font-size: 0.6rem;
  flex-shrink: 0;
}

/* ── Card body ────────────────────────────────────────── */
.review-card__body {
  margin: 0;
  font-size: 0.88rem;
  line-height: 1.7;
  color: #374151;
  flex: 1;
  font-style: italic;
}

/* ── Card footer ──────────────────────────────────────── */
.review-card__footer {
  display: flex;
  align-items: center;
  gap: 0.45rem;
  font-size: 0.65rem;
  color: #9ca3af;
  border-top: 1px solid #f3f4f6;
  padding-top: 0.75rem;
  margin-top: auto;
}

.review-card__footer .fas { color: #8dc63f; font-size: 0.62rem; }

/* ─── Bottom CTA ──────────────────────────────────────── */
.bottom-cta {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1.5rem;
  background: #1a2010;
  border-radius: 20px;
  padding: 1.75rem 2rem;
  flex-wrap: wrap;
  position: relative;
  overflow: hidden;
}

/* subtle glow inside bottom cta */
.bottom-cta::before {
  content: '';
  position: absolute;
  top: -40px;
  right: -40px;
  width: 200px;
  height: 200px;
  background: radial-gradient(ellipse, rgba(141, 198, 63, 0.2) 0%, transparent 70%);
  pointer-events: none;
}

.bottom-cta__text {
  font-size: 0.97rem;
  color: rgba(255, 255, 255, 0.75);
  line-height: 1.5;
  position: relative;
  z-index: 1;
}

.bottom-cta__text strong {
  display: block;
  color: #fff;
  font-size: 1.05rem;
  margin-bottom: 0.2rem;
}

.bottom-cta__btn {
  display: inline-flex;
  align-items: center;
  gap: 0.6rem;
  padding: 0.85rem 1.75rem;
  border-radius: 50px;
  font-size: 0.95rem;
  font-weight: 600;
  text-decoration: none;
  background: linear-gradient(135deg, #8dc63f 0%, #6fa82e 100%);
  color: #fff;
  box-shadow: 0 4px 20px rgba(141, 198, 63, 0.38);
  transition: all 0.28s cubic-bezier(0.34, 1.56, 0.64, 1);
  white-space: nowrap;
  flex-shrink: 0;
  position: relative;
  z-index: 1;
  letter-spacing: 0.01em;
}

.bottom-cta__btn .fa-arrow-right {
  font-size: 0.75rem;
  transition: transform 0.25s ease;
}

.bottom-cta__btn:hover {
  background: linear-gradient(135deg, #9dd44a 0%, #7db832 100%);
  transform: translateY(-2px) scale(1.02);
  box-shadow: 0 8px 28px rgba(141, 198, 63, 0.52);
}

.bottom-cta__btn:hover .fa-arrow-right {
  transform: translateX(4px);
}

/* ─── Responsive ──────────────────────────────────────── */
@media (max-width: 1024px) {
  .cards-grid { grid-template-columns: repeat(2, 1fr); }
}

@media (max-width: 640px) {
  .testimonials-section { padding: 4rem 1rem 4rem; }
  .cards-grid { grid-template-columns: 1fr; }
  .review-card--featured::after { display: none; }

  .bottom-cta {
    flex-direction: column;
    text-align: center;
    padding: 1.5rem;
  }

  .bottom-cta__btn { width: 100%; justify-content: center; }

  .trust-bridge { flex-wrap: wrap; justify-content: center; }
}
</style>
