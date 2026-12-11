<template>
  <footer class="site-footer">
    <div class="footer-inner">
      <div class="footer-brand">
        <router-link aria-label="Resume PH Careers home" class="footer-logo" to="/">
          <img
            alt=""
            class="footer-logo__img"
            src="@/assets/images/resume-ph-careers-logo-dark.png"
          >
        </router-link>
        <p class="footer-brand__tagline">
          A Filipino-owned online resume builder helping Filipinos create professional resumes and prepare for better career opportunities.
        </p>
      </div>

      <div class="footer-col">
        <h3 class="footer-col__title">Product</h3>
        <ul class="footer-links">
          <li>
            <router-link to="/resume-builder">Resume Builder</router-link>
          </li>
          <li>
            <a href="#features" @click.prevent="scrollTo('features')">Features</a>
          </li>
          <li>
            <a href="#get-started" @click.prevent="scrollTo('get-started')">Get Started</a>
          </li>
          <li>
            <a href="#get-started" @click.prevent="scrollTo('get-started')">How It Works</a>
          </li>
          <li>
            <a href="#download" @click.prevent="scrollTo('download')">Build Resume</a>
          </li>
        </ul>
      </div>

      <div class="footer-col">
        <h3 class="footer-col__title">Company</h3>
        <ul class="footer-links">
          <li>
            <router-link to="/about">About Us</router-link>
          </li>
          <li>
            <router-link to="/contact">Contact</router-link>
          </li>
          <li>
            <router-link to="/sponsor">Sponsorships</router-link>
          </li>
          <li v-if="supportEmail">
            <a :href="`mailto:${supportEmail}`">Support</a>
          </li>
        </ul>
      </div>

      <div class="footer-col">
        <h3 class="footer-col__title">Legal</h3>
        <ul class="footer-links">
          <li>
            <router-link to="/privacy">Privacy Policy</router-link>
          </li>
          <li>
            <router-link to="/terms">Terms &amp; Conditions</router-link>
          </li>
        </ul>
      </div>
    </div>

    <div class="footer-bottom">
      <div class="footer-bottom__inner">
        <p class="footer-bottom__copy">
          &copy; {{ year }} Resume PH Careers. All rights reserved.
        </p>
        <span class="footer-bottom__mark">Built for Filipino careers</span>
      </div>
    </div>
  </footer>
</template>

<script>
  import { APP_LINKS } from '@/config/appLinks.js'
  import { goToSectionThenScroll } from '@/composables/useSectionScroll.js'

  export default {
    name: 'GlobalFooter',
    data () {
      return {
        year: new Date().getFullYear(),
        supportEmail: APP_LINKS.supportEmail,
      }
    },
    methods: {
      scrollTo (id) {
        goToSectionThenScroll(id, this.$router)
      },
    },
  }
</script>

<style scoped>
* { box-sizing: border-box; }

.site-footer {
  position: relative;
  overflow: hidden;
  background: #f7f8f5;
  padding: clamp(4rem, 7vw, 6rem) clamp(1.25rem, 5vw, 5rem) 0;
  font-family: 'Poppins', sans-serif;
  color: #29312d;
}

.footer-inner {
  position: relative;
  z-index: 1;
  max-width: 1240px;
  margin: 0 auto;
  display: grid;
  grid-template-columns: minmax(260px, 1.7fr) repeat(3, minmax(140px, 1fr));
  gap: clamp(2rem, 5vw, 5rem);
  padding-bottom: clamp(3rem, 5vw, 4.5rem);
}

.footer-brand {
  display: flex;
  flex-direction: column;
  gap: 1rem;
}

.footer-logo__img {
  height: 42px;
  width: auto;
  object-fit: contain;
  display: block;
}

.footer-brand__tagline {
  font-size: 0.85rem;
  line-height: 1.7;
  color: #66716b;
  margin: 0;
  max-width: 300px;
}

.footer-col {
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
}

.footer-col__title {
  font-size: 0.72rem;
  font-weight: 700;
  letter-spacing: 0.18em;
  text-transform: uppercase;
  color: #5a8d26;
  margin: 0 0 0.5rem;
}

.footer-links {
  list-style: none;
  padding: 0;
  margin: 0;
  display: flex;
  flex-direction: column;
  gap: 0.7rem;
}

.footer-links a {
  display: inline-flex;
  align-items: center;
  font-size: 0.88rem;
  color: #59645e;
  text-decoration: none;
  transition: color 0.22s ease;
  cursor: pointer;
}

.footer-links a:hover {
  color: #8dc63f;
}

.footer-bottom {
  position: relative;
  z-index: 1;
}

.footer-bottom__inner {
  max-width: 1240px;
  margin: 0 auto;
  padding: 1.35rem 0;
  display: flex;
  align-items: center;
  justify-content: space-between;
  border-top: 1px solid #dde3dc;
  gap: 1rem;
}

.footer-bottom__copy {
  font-size: 0.78rem;
  color: #6a746e;
  margin: 0;
}

.footer-bottom__mark {
  font-size: 0.78rem;
  font-weight: 600;
  color: #5a8d26;
}

/* --- Responsive --- */
@media (max-width: 960px) {
  .footer-inner {
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 2.5rem;
  }

  .footer-brand {
    grid-column: 1 / -1;
  }
}

@media (max-width: 600px) {
  .site-footer { padding: 3.5rem 1.25rem 0; }

  .footer-inner {
    grid-template-columns: 1fr;
    gap: 2rem;
  }

  .footer-brand { grid-column: 1; }

  .footer-bottom__inner {
    flex-direction: column;
    align-items: center;
    text-align: center;
  }
}
</style>
