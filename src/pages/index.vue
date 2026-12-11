<template>
  <div class="main-container">
    <!-- Home page content -->
    <Home />

    <!-- Resume Builder quick navigation -->
    <router-link
      aria-label="Go to the Resume Builder"
      :class="['resume-b-nav', { 'resume-b-nav--visible': isNavVisible }]"
      to="/resume-builder"
    >
      <i aria-hidden="true" class="fas fa-file-alt" />
      <span>Resume Builder</span>
    </router-link>
  </div>
</template>

<script>
  import Home from '@/pages/Home.vue'

  export default {
    name: 'Index',
    components: {
      Home,
    },

    data () {
      return {
        isNavVisible: false,
        lastScrollY: 0,
        navHideTimer: null,
      }
    },

    mounted () {
      this.lastScrollY = window.scrollY || 0
      window.addEventListener('scroll', this.handleNavScroll, { passive: true })
    },

    beforeUnmount () {
      window.removeEventListener('scroll', this.handleNavScroll)
      if (this.navHideTimer) {
        clearTimeout(this.navHideTimer)
        this.navHideTimer = null
      }
    },

    methods: {
      /**
       * Hidden by default. While scrolling DOWN the button draws up from the
       * bottom edge; scrolling UP hides it again. When shown it auto-hides
       * after 5 seconds of no further downward scrolling.
       */
      handleNavScroll () {
        const scrollY = window.scrollY || 0
        const scrollingDown = scrollY > this.lastScrollY
        this.lastScrollY = scrollY

        if (scrollingDown) {
          this.showNav()
        } else {
          this.hideNav()
        }
      },

      showNav () {
        if (this.navHideTimer) {
          clearTimeout(this.navHideTimer)
        }
        this.isNavVisible = true
        this.navHideTimer = setTimeout(() => {
          this.hideNav()
        }, 5000)
      },

      hideNav () {
        if (this.navHideTimer) {
          clearTimeout(this.navHideTimer)
          this.navHideTimer = null
        }
        this.isNavVisible = false
      },
    },
  }
</script>

<style scoped>
.main-container {
  position: relative;
  min-height: 100vh;
}

/* ── Resume Builder quick navigation ─────────────────── */
.resume-b-nav {
  position: fixed;
  right: 1.5rem;
  bottom: 1.5rem;
  /* Stay clear of the phone's bottom system nav / gesture bar */
  bottom: max(1.5rem, calc(env(safe-area-inset-bottom, 0px) + 1rem));
  z-index: 900;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.6rem;
  max-width: calc(100vw - 3rem);
  white-space: nowrap;
  padding: 0.85rem 1.5rem;
  border-radius: 50px;
  background: linear-gradient(135deg, #8cc63e, #6fa82e);
  color: #ffffff;
  font-family: 'Poppins', sans-serif;
  font-size: 0.95rem;
  font-weight: 600;
  text-align: center;
  text-decoration: none;
  box-shadow: 0 8px 24px rgba(140, 198, 62, 0.45);
  /* Hidden by default: tucked below the bottom edge */
  opacity: 0;
  visibility: hidden;
  pointer-events: none;
  transform: translateY(calc(100% + 0.75rem));
  transition:
    transform 0.4s cubic-bezier(0.22, 1, 0.36, 1),
    opacity 0.4s ease,
    visibility 0.4s ease,
    box-shadow 0.25s ease;
}

/* Visible: draws up from the bottom edge */
.resume-b-nav--visible {
  opacity: 1;
  visibility: visible;
  pointer-events: auto;
  transform: translateY(0);
}

.resume-b-nav--visible:hover {
  transform: translateY(-3px);
  box-shadow: 0 12px 30px rgba(140, 198, 62, 0.55);
}

.resume-b-nav--visible:active {
  transform: translateY(-1px) scale(0.98);
}

@media (max-width: 640px) {
  .resume-b-nav {
    right: 0.75rem;
    bottom: max(0.75rem, calc(env(safe-area-inset-bottom, 0px) + 0.5rem));
    padding: 0.65rem 1.1rem;
    font-size: 0.85rem;
    gap: 0.45rem;
  }

  .resume-b-nav--visible:hover {
    transform: translateY(0);
  }
}
</style>
