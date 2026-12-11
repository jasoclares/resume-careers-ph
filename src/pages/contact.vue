<template>
  <div class="contact-page">
    <GlobalHeader />

    <section id="contact-hero" class="contact-hero">
      <div aria-hidden="true" class="contact-hero__glow" />

      <div class="contact-hero__content">
        <p class="contact-eyebrow">
          <span class="eyebrow-line" />
          Questions, support, or partnerships
          <span class="eyebrow-line" />
        </p>
        <h1>Contact Resume PH Careers</h1>
        <p class="contact-intro">
          Questions about the app, your data, or partnerships?
          Send us a message.
        </p>
        <a v-if="supportEmail" class="contact-cta__btn contact-hero__btn" :href="mailtoHref" rel="noopener noreferrer">
          <i aria-hidden="true" class="fas fa-envelope" /> Email us directly
        </a>
      </div>
    </section>

    <main class="contact-main">
      <div class="contact-container">
        <section class="contact-section contact-section--wide" data-reveal>
          <h2>Send us a message</h2>
          <p class="contact-section__sub">
            Pick a topic and write your message. Your email app opens
            with everything pre-filled.
          </p>
          <form class="contact-form" novalidate @submit.prevent="onSubmit">
            <div class="contact-form__grid">
              <label class="contact-field">
                <span class="contact-field__label">Your name</span>
                <input
                  v-model.trim="form.name"
                  autocomplete="name"
                  class="contact-field__input"
                  maxlength="80"
                  placeholder="Juan Dela Cruz"
                  type="text"
                >
              </label>
              <label class="contact-field">
                <span class="contact-field__label">Your email</span>
                <input
                  v-model.trim="form.email"
                  autocomplete="email"
                  class="contact-field__input"
                  maxlength="120"
                  placeholder="you@example.com"
                  type="email"
                >
              </label>
            </div>
            <label class="contact-field">
              <span class="contact-field__label">Topic</span>
              <select v-model="form.topic" class="contact-field__input">
                <option value="general">General question</option>
                <option value="support">App help and support</option>
                <option value="privacy">Privacy or data request</option>
                <option value="sponsor">Sponsorship inquiry</option>
                <option value="feedback">Feedback and suggestions</option>
              </select>
            </label>
            <label class="contact-field">
              <span class="contact-field__label">Message</span>
              <textarea
                v-model.trim="form.message"
                class="contact-field__input contact-field__textarea"
                maxlength="2000"
                placeholder="Tell us how we can help..."
                rows="5"
              />
            </label>
            <p v-if="formError" class="contact-form__error" role="alert">{{ formError }}</p>
            <button v-if="supportEmail" class="contact-cta__btn contact-form__submit" type="submit">
              <i aria-hidden="true" class="fas fa-paper-plane" /> Open email app to send
            </button>
          </form>
        </section>

        <section class="contact-section" data-reveal>
          <h2>Direct channels</h2>
          <ul class="contact-channels">
            <li v-if="supportEmail">
              <span class="contact-channels__icon"><i aria-hidden="true" class="fas fa-envelope" /></span>
              <div>
                <strong>Email</strong>
                <a v-if="supportEmail" :href="mailtoHref">{{ supportEmail }}</a>
              </div>
            </li>
            <li v-if="whatsappUrl">
              <span class="contact-channels__icon"><i aria-hidden="true" class="fab fa-whatsapp" /></span>
              <div>
                <strong>WhatsApp</strong>
                <a :href="whatsappUrl" rel="noopener noreferrer" target="_blank">Chat with us</a>
              </div>
            </li>
            <li v-if="messengerUrl">
              <span class="contact-channels__icon"><i aria-hidden="true" class="fab fa-facebook-messenger" /></span>
              <div>
                <strong>Messenger</strong>
                <a :href="messengerUrl" rel="noopener noreferrer" target="_blank">Message us</a>
              </div>
            </li>
          </ul>
        </section>

        <section class="contact-section" data-reveal>
          <h2>Before you write</h2>
          <ul class="contact-faq">
            <li>
              <strong>App help?</strong>
              <span>Check the <router-link to="/#get-started">setup guide</router-link> first.</span>
            </li>
            <li>
              <strong>Privacy request?</strong>
              <span>See the <router-link to="/privacy">privacy policy</router-link>.</span>
            </li>
            <li>
              <strong>Want to sponsor?</strong>
              <span>Visit the <router-link to="/sponsor">sponsor page</router-link>.</span>
            </li>
            <li>
              <strong>Terms of use?</strong>
              <span>Read the <router-link to="/terms">terms and conditions</router-link>.</span>
            </li>
          </ul>
        </section>
      </div>
    </main>

    <section class="contact-cta" data-reveal>
      <div aria-hidden="true" class="contact-cta__glow" />

      <div class="contact-cta__inner">
        <h2>Prefer email? No forms needed.</h2>
        <a v-if="supportEmail" class="contact-cta__btn" :href="mailtoHref" rel="noopener noreferrer"><i aria-hidden="true" class="fas fa-envelope" /> {{ supportEmail }}</a>
      </div>
    </section>

    <GlobalFooter />
  </div>
</template>

<script>
  import GlobalHeader from '@/components/global/GlobalHeader.vue'
  import GlobalFooter from '@/components/global/GlobalFooter.vue'
  import { APP_LINKS } from '@/config/appLinks.js'
  import '@/styles/support-pages.css'

  export default {
    name: 'ContactPage',
    components: { GlobalHeader, GlobalFooter },
    data () {
      return {
        form: {
          name: '',
          email: '',
          topic: 'general',
          message: '',
        },
        formError: '',
        revealObserver: null,
      }
    },
    computed: {
      supportEmail () {
        const email = (APP_LINKS.supportEmail || '').trim()
        return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email) ? email : ''
      },
      whatsappUrl () { return APP_LINKS.whatsapp || '' },
      messengerUrl () { return APP_LINKS.messenger || '' },
      mailtoHref () {
        const subject = encodeURIComponent('General question')
        return `mailto:${this.supportEmail}?subject=${subject}`
      },
    },
    mounted () {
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
    },
    methods: {
      onSubmit () {
        this.formError = ''
        if (!this.supportEmail) {
          this.formError = 'Email contact is not currently configured. Please try again later.'
          return
        }
        if (this.form.message.trim().length < 10) {
          this.formError = 'Please write a message of at least 10 characters so we can help you properly.'
          return
        }
        if (this.form.email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(this.form.email)) {
          this.formError = 'That email address does not look right - please check it.'
          return
        }
        const subjects = {
          general: 'General question',
          support: 'App help and support',
          privacy: 'Privacy or data request',
          sponsor: 'Sponsorship inquiry',
          feedback: 'Feedback and suggestions',
        }
        const subject = encodeURIComponent(subjects[this.form.topic] || 'General question')
        const lines = []
        if (this.form.name) lines.push('Name: ' + this.form.name)
        if (this.form.email) lines.push('Reply to: ' + this.form.email)
        if (lines.length > 0) lines.push('')
        lines.push(this.form.message.trim())
        const body = encodeURIComponent(lines.join('\n'))
        window.location.href = 'mailto:' + this.supportEmail + '?subject=' + subject + '&body=' + body
      },
    },
  }
</script>

<style scoped>
  .contact-page {
    font-family: 'Poppins', sans-serif;
    /* Explicit light page background so content never sits on Vuetify dark theme. */
    background: #f4f9ee;
    color: #1a2010;
    overflow-x: hidden;
    /* Offset past the fixed 72px GlobalHeader (mirrors Home.vue / about page). */
    padding-top: 72px;
  }

  .contact-hero {
    position: relative;
    overflow: hidden;
    background: linear-gradient(135deg, #1a2010 0%, #2c4416 100%);
    color: #fff;
    padding: 4rem clamp(1rem, 5vw, 5rem);
    text-align: center;
  }

  .contact-hero__glow {
    position: absolute;
    top: -60px;
    left: 50%;
    transform: translateX(-50%);
    width: 420px;
    height: 300px;
    background: radial-gradient(ellipse, rgba(141, 198, 63, 0.22) 0%, transparent 70%);
    pointer-events: none;
    animation: contact-glow-pulse 5s ease-in-out infinite;
  }

  .contact-hero__content {
    position: relative;
    z-index: 1;
  }

  .contact-eyebrow {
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
    animation: contact-content-rise 0.8s cubic-bezier(0.22, 1, 0.36, 1) both;
  }

  .eyebrow-line {
    display: block;
    width: 32px;
    height: 2px;
    border-radius: 2px;
    background: #8dc63f;
  }

  .contact-hero h1 {
    margin: 0 0 1rem;
    font-size: clamp(1.8rem, 3.2vw, 3rem);
    font-weight: 800;
    line-height: 1.1;
    animation: contact-content-rise 0.9s cubic-bezier(0.22, 1, 0.36, 1) 0.1s both;
  }

  .contact-intro {
    max-width: 640px;
    margin: 0 auto;
    font-size: 0.95rem;
    line-height: 1.65;
    color: rgba(255, 255, 255, 0.88);
    animation: contact-content-rise 0.9s cubic-bezier(0.22, 1, 0.36, 1) 0.2s both;
  }

  /* "backwards" (not "both") so the :hover transform still works after the entrance. */
  .contact-hero__btn {
    margin-top: 1.5rem;
    animation: contact-content-rise 0.9s cubic-bezier(0.22, 1, 0.36, 1) 0.3s backwards;
  }

  .contact-main {
    padding: 2.5rem clamp(1rem, 5vw, 5rem) 3rem;
    max-width: 1100px;
    margin: 0 auto;
  }

  .contact-container {
    display: grid;
    gap: 1.25rem;
  }

  .contact-section {
    min-width: 0;
    padding: 1.5rem 1.75rem;
    border: 1px solid #e3edda;
    border-radius: 16px;
    background: #ffffff;
  }

  .contact-section h2 {
    font-size: 1.25rem;
    font-weight: 800;
    margin: 0 0 0.75rem;
    /* Dark green heading — readable on #F4F9EE (contrast > 4.5:1). */
    color: #2c4416;
  }

  .contact-section h2::after {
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

  .contact-section p {
    margin: 0;
    font-size: 0.95rem;
    line-height: 1.7;
    color: #37414d;
  }

  .contact-section p a {
    overflow-wrap: anywhere;
    color: #2c4416;
    font-weight: 600;
    text-decoration: underline;
    text-decoration-color: #8dc63f;
    text-underline-offset: 3px;
  }

  .contact-section p a:hover {
    color: #5a8a1f;
  }

  /* inquiry form */
  .contact-form {
    display: flex;
    flex-direction: column;
    gap: 1rem;
  }
  .contact-form__grid {
    display: grid;
    gap: 1rem;
  }
  @media (min-width: 640px) {
    .contact-form__grid {
      grid-template-columns: repeat(2, minmax(0, 1fr));
    }
  }
  .contact-field {
    display: flex;
    flex-direction: column;
    gap: 0.4rem;
    min-width: 0;
  }
  .contact-field__label {
    font-size: 0.78rem;
    font-weight: 600;
    color: #2c4416;
  }
  .contact-field__input {
    box-sizing: border-box;
    width: 100%;
    padding: 0.7rem 0.9rem;
    border: 1px solid #e3edda;
    border-radius: 12px;
    background: #fbfdf8;
    color: #1a2010;
    font-family: ''Poppins'', sans-serif;
    font-size: 0.9rem;
    line-height: 1.5;
  }
  .contact-field__input::placeholder {
    color: #9aa5b1;
  }
  .contact-field__input:focus {
    outline: none;
    border-color: #8dc63f;
    box-shadow: 0 0 0 3px rgba(141, 198, 63, 0.18);
    background: #fff;
  }
  .contact-field__textarea {
    resize: vertical;
    min-height: 120px;
  }
  .contact-form__error {
    margin: 0;
    padding: 0.7rem 0.9rem;
    border-radius: 12px;
    background: #fdf0ef;
    border: 1px solid #f0c4c0;
    color: #a33b32;
    font-size: 0.85rem;
    line-height: 1.5;
  }
  .contact-form__submit {
    align-self: flex-start;
    border: none;
    cursor: pointer;
    font-family: ''Poppins'', sans-serif;
  }
  /* direct channels */
  .contact-channels {
    margin: 0;
    padding: 0;
    list-style: none;
    display: flex;
    flex-direction: column;
    gap: 1rem;
  }
  .contact-channels li {
    display: flex;
    gap: 0.9rem;
    align-items: flex-start;
  }
  .contact-channels__icon {
    display: grid;
    place-items: center;
    flex-shrink: 0;
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: rgba(141, 198, 63, 0.16);
    color: #2c4416;
    font-size: 1rem;
  }
  .contact-channels strong {
    display: block;
    font-size: 0.9rem;
    font-weight: 700;
    color: #1a2010;
  }
  .contact-channels a {
    display: inline-block;
    font-size: 0.88rem;
    margin: 0.1rem 0;
  }
  /* faq shortcuts */
  .contact-faq {
    margin: 0;
    padding: 0;
    list-style: none;
    display: flex;
    flex-direction: column;
    gap: 0.9rem;
  }
  .contact-faq strong {
    display: block;
    font-size: 0.9rem;
    font-weight: 700;
    color: #1a2010;
  }
  .contact-faq span {
    font-size: 0.85rem;
    line-height: 1.6;
    color: #37414d;
  }
  .contact-cta {
    position: relative;
    overflow: hidden;
    background: #2c4416;
    padding: 3rem clamp(1rem, 5vw, 5rem);
    margin: 0;
    text-align: center;
    color: #fff;
  }

  .contact-cta__glow {
    position: absolute;
    top: -60px;
    left: 50%;
    transform: translateX(-50%);
    width: 420px;
    height: 300px;
    background: radial-gradient(ellipse, rgba(141, 198, 63, 0.22) 0%, transparent 70%);
    pointer-events: none;
    animation: contact-glow-pulse 5s ease-in-out infinite;
  }

  .contact-cta__inner {
    position: relative;
    z-index: 1;
  }

  .contact-cta__inner h2 {
    color: #fff;
    font-size: clamp(1.5rem, 3.5vw, 2rem);
    font-weight: 800;
    margin: 0 0 0.75rem;
    line-height: 1.25;
  }

  .contact-cta__btn {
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

  .contact-cta__btn i {
    font-size: 0.82rem;
  }

  .contact-cta__btn:hover {
    background: linear-gradient(135deg, #9dd44a, #7db832);
    transform: translateY(-3px) scale(1.02);
    box-shadow: 0 8px 30px rgba(141, 198, 63, 0.52);
  }

  .contact-cta__btn:focus-visible {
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
  .contact-container .contact-section:nth-child(2) { transition-delay: 0.06s; }
  .contact-container .contact-section:nth-child(3) { transition-delay: 0.12s; }
  .contact-container .contact-section:nth-child(4) { transition-delay: 0.18s; }
  .contact-container .contact-section:nth-child(5) { transition-delay: 0.24s; }

  @keyframes contact-content-rise {
    from { opacity: 0; transform: translateY(22px); }
    to   { opacity: 1; transform: translateY(0); }
  }

  @keyframes contact-glow-pulse {
    0%, 100% { opacity: 0.7; transform: translateX(-50%) scale(1); }
    50%      { opacity: 1;  transform: translateX(-50%) scale(1.1); }
  }

  @media (min-width: 1000px) {
    .contact-container { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .contact-section--wide { grid-column: 1 / -1; }
  }

  @media (max-width: 768px) {
    .contact-page { padding-top: 64px; }
    .contact-hero { padding: 3.5rem 1rem 3rem; }
    .contact-main { padding: 2rem 1rem 2.5rem; }
    .contact-section { padding: 1.25rem 1.1rem; }
    .contact-cta { padding: 2.5rem 1.5rem; }
    .contact-form__submit { width: 100%; justify-content: center; }
  }

  @media (max-width: 360px) {
    .contact-main { padding: 1.75rem 0.75rem 2rem; }
    .contact-cta { padding: 2rem 1rem; }
  }

  @media (prefers-reduced-motion: reduce) {
    .contact-eyebrow,
    .contact-hero h1,
    .contact-intro,
    .contact-hero__btn,
    .contact-hero__glow,
    .contact-cta__glow {
      animation: none !important;
    }

    [data-reveal] {
      opacity: 1 !important;
      transform: none !important;
      transition: none !important;
    }

    .contact-section h2::after {
      transform: scaleX(1) !important;
      transition: none !important;
    }

    .contact-cta__btn,
    .contact-field__input {
      transition: none !important;
    }
  }
</style>
