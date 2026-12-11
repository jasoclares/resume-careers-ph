<template>
  <header :class="['site-header', { 'header-scrolled': isScrolled }]">
    <nav class="navbar">
      <div class="navbar-brand">
        <router-link class="brand-link" to="/">
          <img alt="Resume PH Careers" class="logo logo--main" src="@/assets/images/resume-ph-careers-logo-dark.png">
          <span class="brand-text">Resume PH Careers</span>
        </router-link>
      </div>

      <button aria-label="Toggle menu" class="hamburger-btn" @click="toggleMobileMenu">
        <span class="hamburger-line" />
        <span class="hamburger-line" />
        <span class="hamburger-line" />
      </button>

      <div v-if="isMobileMenuOpen" class="mobile-menu-overlay" @click="closeMobileMenu" />

      <div :class="['nav-container', { 'mobile-menu-active': isMobileMenuOpen }]">
        <ul class="nav-links">
          <li>
            <a class="nav-link" href="#resume-builder" @click.prevent="scrollTo('resume-builder')">
              Resume Builder
            </a>
          </li>
          <li>
            <a class="nav-link" href="#features" @click.prevent="scrollTo('features')">
              Features
            </a>
          </li>
          <li>
            <a class="nav-link" href="#get-started" @click.prevent="scrollTo('get-started')">
              Get Started
            </a>
          </li>
          <li>
            <router-link class="nav-link" to="/about">
              About
            </router-link>
          </li>
          <li>
            <router-link class="nav-link" to="/privacy">
              Privacy
            </router-link>
          </li>
          <li>
            <router-link class="nav-link" to="/contact">
              Contact
            </router-link>
          </li>
        </ul>

        <div class="nav-actions">
          <a
            class="download-btn"
            href="#download"
            @click.prevent="scrollTo('download')"
          >
            <i class="fas fa-file-alt" />
            Build Resume
          </a>
        </div>
      </div>
    </nav>
  </header>
</template>

<script>
  import { goToSectionThenScroll } from '@/composables/useSectionScroll.js'

  export default {
    name: 'GlobalHeader',
    data () {
      return {
        isScrolled: false,
        isMobileMenuOpen: false,
        isMobile: false,
        scrollThreshold: 80,
      }
    },
    mounted () {
      window.addEventListener('scroll', this.handleScroll)
      window.addEventListener('resize', this.checkMobile)
      this.checkMobile()
    },
    beforeUnmount () {
      window.removeEventListener('scroll', this.handleScroll)
      window.removeEventListener('resize', this.checkMobile)
    },
    methods: {
      scrollTo (id) {
        this.closeMobileMenu()
        goToSectionThenScroll(id, this.$router)
      },
      handleScroll () {
        const currentScrollPosition = window.scrollY
        this.isScrolled = currentScrollPosition > this.scrollThreshold
      },
      checkMobile () {
        this.isMobile = window.innerWidth < 900
        if (!this.isMobile) {
          this.closeMobileMenu()
        }
      },
      toggleMobileMenu () {
        this.isMobileMenuOpen = !this.isMobileMenuOpen
        document.body.style.overflow = this.isMobileMenuOpen ? 'hidden' : ''
      },
      closeMobileMenu () {
        this.isMobileMenuOpen = false
        document.body.style.overflow = ''
      },
    },
  }
</script>

<style scoped>
.site-header {
  background-color: rgba(255, 255, 255, 0.98);
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  z-index: 1000;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
  transition: all 0.3s ease;
  padding: 1.2rem 2rem;
  /* Pin the header's own typography. Without this the header inherited
     whatever font stack the surrounding page set: the home page fell back to
     Roboto (500) while the legal/about pages inherited Poppins (which only
     ships 400/600), so the nav looked noticeably heavier on the home page.
     Declaring it here keeps every page pixel-identical. */
  font-family: 'Poppins', 'Segoe UI', Roboto, -apple-system, BlinkMacSystemFont, sans-serif;
  font-weight: 500;
  -webkit-font-smoothing: antialiased;
  -moz-osx-font-smoothing: grayscale;
  text-rendering: optimizeLegibility;
}

.header-scrolled {
  padding: 0.6rem 2rem;
  background-color: rgba(255, 255, 255, 0.98);
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
}

.navbar {
  max-width: 1200px;
  margin: 0 auto;
  display: flex;
  justify-content: space-between;
  align-items: center;
  position: relative;
}

/* ── Brand / logos ────────────────────────────────────── */
.brand-link {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  text-decoration: none;
}

.logo {
  object-fit: contain;
  transition: all 0.3s ease;
  display: block;
}

.logo--main {
  width: 36px;
  height: 36px;
}

.brand-text {
  font-size: 1.15rem;
  font-weight: 600;
  color: #1a2010;
  letter-spacing: -0.01em;
}

/* shrink on scroll */
.header-scrolled .logo--main { width: 30px; height: 30px; }

/* ── Nav ──────────────────────────────────────────────── */
.nav-container {
  display: flex;
  align-items: center;
  gap: 2rem;
}

.nav-links {
  display: flex;
  gap: 2rem;
  list-style: none;
  margin: 0;
  padding: 0;
  align-items: center;
}

.nav-link {
  color: #2c3e50;
  text-decoration: none;
  font-size: 1rem;
  font-weight: 500;
  padding: 0.5rem;
  transition: all 0.3s ease;
  white-space: nowrap;
  cursor: pointer;
  position: relative;
}

.header-scrolled .nav-link { font-size: 0.95rem; }

.nav-link:hover { color: #5a8f24; }

/* Active route (About / Privacy / Terms / any other router page). The current
   page gets the brand green plus a short underline indicator so it is obvious
   at a glance on every page — not just on the home page. */
.nav-link.router-link-active,
.nav-link.router-link-exact-active {
  color: #5a8f24;
  font-weight: 600;
}

.nav-link.router-link-active:hover,
.nav-link.router-link-exact-active:hover {
  color: #5a8f24;
}

.nav-link.router-link-active::after,
.nav-link.router-link-exact-active::after {
  content: '';
  position: absolute;
  left: 0.5rem;
  bottom: 0;
  width: 20px;
  height: 2px;
  border-radius: 2px;
  background: linear-gradient(90deg, #8cc63e, #5a8f24);
}

.nav-actions {
  display: flex;
  align-items: center;
}

.download-btn {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  padding: 0.55rem 1.35rem;
  border-radius: 50px;
  font-size: 0.95rem;
  font-weight: 600;
  text-decoration: none;
  background: #8cc63e;
  border: 1px solid #8cc63e;
  color: white;
  transition: all 0.3s ease;
  cursor: pointer;
}

.download-btn:hover {
  background: #7ab52f;
  border-color: #7ab52f;
}

/* ── Hamburger ────────────────────────────────────────── */
.hamburger-btn {
  display: none;
  background: none;
  border: none;
  cursor: pointer;
  padding: 10px;
  z-index: 1001;
  position: relative;
}

.hamburger-line {
  display: block;
  width: 25px;
  height: 2px;
  background-color: #2c3e50;
  margin: 5px 0;
  transition: all 0.3s ease;
}

.mobile-menu-overlay {
  display: none;
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background-color: rgba(0, 0, 0, 0.5);
  z-index: 998;
}

/* Comfort band (tablet/laptop widths). Poppins is a little wider than the
   fallback the home page used before, so tighten the gaps slightly until the
   hamburger takes over at 900px — keeps all five links on one line. */
@media (min-width: 901px) and (max-width: 1120px) {
  .nav-links { gap: 1.15rem; }
  .nav-container { gap: 1.25rem; }
  .nav-link { padding: 0.5rem 0.35rem; font-size: 0.95rem; }
  .nav-link.router-link-active::after,
  .nav-link.router-link-exact-active::after { left: 0.35rem; }
  .download-btn { padding: 0.55rem 1rem; font-size: 0.9rem; }
}

/* ── Mobile ───────────────────────────────────────────── */
@media (max-width: 900px) {
  .site-header {
    padding: 1rem;
  }

  .header-scrolled {
    padding: 0.8rem 1rem;
  }

  .hamburger-btn { display: block; }
  .mobile-menu-overlay { display: block; }

  .nav-container {
    position: fixed;
    top: 0;
    right: -300px;
    width: 280px;
    height: 100vh;
    background-color: white;
    padding: 80px 20px 20px;
    transition: right 0.3s ease;
    z-index: 999;
    overflow-y: auto;
    flex-direction: column;
    align-items: flex-start;
    gap: 0;
  }

  .nav-container.mobile-menu-active {
    right: 0;
    box-shadow: -5px 0 15px rgba(0, 0, 0, 0.1);
  }

  .nav-links {
    flex-direction: column;
    gap: 0;
    width: 100%;
  }

  .nav-link {
    display: block;
    padding: 15px 0;
    border-bottom: 1px solid rgba(0, 0, 0, 0.1);
    font-size: 1.1rem;
  }

  /* active indicator sits under the label, clear of the divider border */
  .nav-link.router-link-active::after,
  .nav-link.router-link-exact-active::after {
    left: 0;
    bottom: 12px;
  }

  .nav-actions {
    margin-top: 20px;
    width: 100%;
  }

  .download-btn {
    width: 100%;
    justify-content: center;
    padding: 0.8rem 1rem;
  }

}

@media (max-width: 640px) {
  .site-header { padding: 0.8rem; }

  .nav-container {
    width: 100%;
    max-width: 300px;
  }
}

@supports (-webkit-touch-callout: none) {
  .nav-container {
    height: -webkit-fill-available;
  }
}
</style>
