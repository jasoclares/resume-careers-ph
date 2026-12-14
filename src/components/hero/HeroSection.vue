<template>
  <section id="hero-section" class="hero-section">
    <video
      ref="videoPlayer"
      autoplay
      class="hero-video"
      controlslist="nodownload noplaybackrate"
      disablepictureinpicture
      disableremoteplayback
      loop
      muted
      playsinline
      preload="auto"
      :src="videoSource"
      @canplay="handleCanPlay"
      @error="handleError"
      @loadedmetadata="startPlayback"
      @suspend="handleSuspend"
    />

    <!-- Multi-layer overlay for depth -->
    <div class="hero-overlay" />
    <div class="hero-overlay-vignette" />
    <div class="hero-overlay-bottom" />

    <!-- Animated grain texture -->
    <div class="hero-grain" />

    <div class="hero-content">

      <!-- Logo only — no title text -->
      <div class="hero-logo-wrap">
        <img
          alt="Resume PH Careers"
          class="hero-logo"
          :src="logoSource"
        >
        <div class="hero-logo-glow" />
      </div>

      <!-- Tagline -->
      <p class="hero-subtitle">Build professional resumes for your career journey</p>

      <!-- Decorative divider -->
      <div class="hero-divider">
        <span class="divider-line" />
        <span aria-hidden="true" class="divider-icon">📄</span>
        <span class="divider-line" />
      </div>

      <p class="hero-description">
        Create professional resumes and apply for jobs - the Filipino resume builder. Build your future with easy-to-use resume tools designed for fresh graduates, experienced professionals, and government-job applicants.
      </p>

      <div class="hero-buttons">
        <router-link
          class="primary-btn"
          to="/resume-builder"
        >
          <span>Build Your Resume Now — Free</span>
        </router-link>
        <a
          class="secondary-btn"
          href="#get-started"
          @click.prevent="scrollToHowItWorks"
        >
          <span>See How It Works</span>
          <i class="fas fa-arrow-right" />
        </a>
      </div>

      <!-- Scroll cue -->
      <div aria-hidden="true" class="hero-scroll-cue" @click="scrollToNextSection">
        <div class="scroll-chevron" />
        <div class="scroll-chevron" />
      </div>
    </div>
  </section>
</template>

<script>
  import videoSource from '@/assets/videos/hero_section_loop.mp4'
  import logoSource from '@/assets/images/resume-ph-careers-logo-dark.png'
  import { useAppStore } from '@/stores/app.js'

  export default {
    name: 'HeroSection',

    data () {
      return {
        videoSource,
        logoSource,
        isVideoLoaded: false,
        playAttempts: 0,
        maxPlayAttempts: 3,
      }
    },

    mounted () {
      this.$nextTick(() => {
        this.initializeVideo()

        const observer = new IntersectionObserver(
          entries => {
            entries.forEach(entry => {
              if (entry.isIntersecting) {
                this.startPlayback()
              } else {
                if (this.$refs.videoPlayer) this.$refs.videoPlayer.pause()
              }
            })
          },
          { threshold: 0.1 }
        )

        if (this.$el) observer.observe(this.$el)

        this._observer = observer
      })
    },

    beforeUnmount () {
      if (this._observer && this.$el) {
        this._observer.disconnect()
      }
      if (this.$refs.videoPlayer) {
        this.$refs.videoPlayer.pause()
        this.$refs.videoPlayer.removeAttribute('src')
        this.$refs.videoPlayer.load()
      }
    },

    methods: {
      handleCanPlay () {
        this.isVideoLoaded = true
        this.startPlayback()
      },

      startPlayback () {
        const video = this.$refs.videoPlayer
        if (!video || this.playAttempts >= this.maxPlayAttempts) return

        const playPromise = video.play()
        if (playPromise !== undefined) {
          playPromise
            .then(() => {
              this.playAttempts = 0
            })
            .catch(() => {
              this.playAttempts++
              if (this.playAttempts < this.maxPlayAttempts) {
                setTimeout(() => this.startPlayback(), 1000)
              }
            })
        }
      },

      handleSuspend () {
        if (!this.isVideoLoaded) this.startPlayback()
      },

      handleError (error) {
        console.error('Video error:', error)
      },

      initializeVideo () {
        const video = this.$refs.videoPlayer
        if (video) {
          video.defaultMuted = true
          video.muted = true
          this.startPlayback()
        }
      },

      scrollToNextSection () {
        const heroSection = document.getElementById('hero-section')
        if (heroSection && heroSection.nextElementSibling) {
          heroSection.nextElementSibling.scrollIntoView({
            behavior: 'smooth',
          })
        }
      },

      scrollToHowItWorks () {
        // Signal the GetStartedSection so it plays its highlight animation.
        const appStore = useAppStore()
        appStore.highlightGetStarted()

        // Smooth-scroll down to the "How It Works" section. The target uses
        // `scroll-margin-top` so the sticky header won't overlap it.
        const target = document.getElementById('get-started')
        if (target) {
          target.scrollIntoView({ behavior: 'smooth' })
        }
      },
    },
  }
</script>

<style scoped>
/* ─── Reset & base ─────────────────────────────────────── */
* {
  box-sizing: border-box;
}

/* ─── Section ───────────────────────────────────────────── */
.hero-section {
  position: relative;
  height: 100vh;
  min-height: 600px;
  overflow: hidden;
  background-color: #0d1117;
}

/* Fallback bg before video loads */
.hero-section::before {
  content: '';
  position: absolute;
  inset: 0;
  background: radial-gradient(ellipse at 60% 40%, #1e3a1e 0%, #0d1117 70%);
  z-index: 0;
}

/* ─── Video ─────────────────────────────────────────────── */
.hero-video {
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
  object-fit: cover;
  z-index: 1;
  pointer-events: none;
}

/* Hide all native controls */
.hero-video::-webkit-media-controls,
.hero-video::-webkit-media-controls-panel,
.hero-video::-webkit-media-controls-play-button,
.hero-video::-webkit-media-controls-start-playback-button,
.hero-video::-webkit-media-controls-cast-button,
.hero-video::-webkit-media-controls-overlay-play-button,
.hero-video::-webkit-media-controls-enclosure {
  display: none !important;
  opacity: 0 !important;
}

/* ─── Overlay layers ────────────────────────────────────── */
.hero-overlay {
  position: absolute;
  inset: 0;
  background: rgba(10, 14, 10, 0.52);
  z-index: 2;
}

/* Radial vignette — darkens edges, brightens center-bottom */
.hero-overlay-vignette {
  position: absolute;
  inset: 0;
  background: radial-gradient(
    ellipse at 50% 60%,
    transparent 30%,
    rgba(0, 0, 0, 0.55) 100%
  );
  z-index: 3;
}

/* Strong bottom fade so content lifts off cleanly */
.hero-overlay-bottom {
  position: absolute;
  bottom: 0;
  left: 0;
  right: 0;
  height: 35%;
  background: linear-gradient(to top, rgba(10, 14, 10, 0.75), transparent);
  z-index: 3;
}

/* ─── Grain texture ─────────────────────────────────────── */
.hero-grain {
  position: absolute;
  inset: -50%;
  width: 200%;
  height: 200%;
  background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 256 256' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='noise'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.9' numOctaves='4' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23noise)' opacity='1'/%3E%3C/svg%3E");
  opacity: 0.035;
  z-index: 4;
  pointer-events: none;
  animation: grain-shift 8s steps(2) infinite;
}

@keyframes grain-shift {
  0%   { transform: translate(0, 0); }
  25%  { transform: translate(-2%, -3%); }
  50%  { transform: translate(3%, 1%); }
  75%  { transform: translate(-1%, 3%); }
  100% { transform: translate(0, 0); }
}

/* ─── Content ───────────────────────────────────────────── */
.hero-content {
  position: relative;
  z-index: 10;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  height: 100%;
  padding: 2rem 1.5rem 5rem;
  text-align: center;
  color: #fff;
  user-select: none;
  -webkit-user-select: none;
  animation: content-rise 1s cubic-bezier(0.22, 1, 0.36, 1) both;
}

@keyframes content-rise {
  from {
    opacity: 0;
    transform: translateY(24px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

/* ─── Logo ──────────────────────────────────────────────── */
.hero-logo-wrap {
  position: relative;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  margin-bottom: 1.75rem;
  animation: logo-pop 0.9s cubic-bezier(0.34, 1.56, 0.64, 1) 0.2s both;
}

@keyframes logo-pop {
  from {
    opacity: 0;
    transform: scale(0.8);
  }
  to {
    opacity: 1;
    transform: scale(1);
  }
}

.hero-logo {
  /* Fit the logo naturally — no forced size cropping it */
  max-width: min(340px, 70vw);
  max-height: 140px;
  width: auto;
  height: auto;
  object-fit: contain;
  position: relative;
  z-index: 1;
  filter: drop-shadow(0 4px 24px rgba(140, 198, 62, 0.35))
          drop-shadow(0 2px 8px rgba(0, 0, 0, 0.6));
  transition: filter 0.3s ease, transform 0.3s ease;
}

.hero-logo:hover {
  filter: drop-shadow(0 6px 32px rgba(140, 198, 62, 0.55))
          drop-shadow(0 2px 8px rgba(0, 0, 0, 0.6));
  transform: scale(1.03);
}

/* Soft ambient glow behind logo */
.hero-logo-glow {
  position: absolute;
  inset: -20px;
  background: radial-gradient(
    ellipse at 50% 55%,
    rgba(140, 198, 62, 0.18) 0%,
    transparent 70%
  );
  z-index: 0;
  border-radius: 50%;
  pointer-events: none;
  animation: glow-pulse 4s ease-in-out infinite;
}

@keyframes glow-pulse {
  0%, 100% { opacity: 0.7; transform: scale(1); }
  50%       { opacity: 1;   transform: scale(1.08); }
}

/* ─── Subtitle ──────────────────────────────────────────── */
.hero-subtitle {
  font-family: 'Poppins', sans-serif;
  font-size: clamp(0.95rem, 2.5vw, 1.25rem);
  font-weight: 500;
  letter-spacing: 0.06em;
  text-transform: uppercase;
  color: #8cc63e;
  margin: 0 0 1.25rem;
  opacity: 0.92;
  text-shadow: 0 2px 12px rgba(140, 198, 62, 0.3);
  animation: fade-in 0.9s ease 0.5s both;
}

/* ─── Decorative divider ────────────────────────────────── */
.hero-divider {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  margin-bottom: 1.25rem;
  animation: fade-in 0.9s ease 0.65s both;
}

.divider-line {
  display: block;
  width: clamp(40px, 8vw, 80px);
  height: 1px;
  background: linear-gradient(
    to right,
    transparent,
    rgba(140, 198, 62, 0.6),
    transparent
  );
}

.divider-icon {
  font-size: 1rem;
  opacity: 0.7;
}

/* ─── Description ───────────────────────────────────────── */
.hero-description {
  font-family: 'Poppins', sans-serif;
  font-size: clamp(0.875rem, 1.8vw, 1.05rem);
  line-height: 1.7;
  max-width: 660px;
  margin: 0 0 2.25rem;
  color: rgba(255, 255, 255, 0.82);
  text-shadow: 0 1px 4px rgba(0, 0, 0, 0.5);
  animation: fade-in 0.9s ease 0.8s both;
}

/* ─── Buttons ───────────────────────────────────────────── */
.hero-buttons {
  display: flex;
  gap: 1rem;
  flex-wrap: wrap;
  justify-content: center;
  animation: fade-in 0.9s ease 1s both;
}

.primary-btn,
.secondary-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.5rem;
  padding: 0.8rem 2rem;
  border-radius: 50px;
  font-family: 'Poppins', sans-serif;
  font-size: 1rem;
  font-weight: 600;
  text-decoration: none;
  transition: all 0.28s cubic-bezier(0.34, 1.56, 0.64, 1);
  white-space: nowrap;
  min-width: 150px;
}

.primary-btn {
  background: linear-gradient(135deg, #8cc63e 0%, #6fa82e 100%);
  color: #fff;
  border: 2px solid transparent;
  box-shadow: 0 4px 20px rgba(140, 198, 62, 0.35), 0 1px 3px rgba(0,0,0,0.3);
  letter-spacing: 0.02em;
}

.primary-btn:hover {
  background: linear-gradient(135deg, #9dd44a 0%, #7db832 100%);
  transform: translateY(-3px) scale(1.02);
  box-shadow: 0 8px 28px rgba(140, 198, 62, 0.5), 0 2px 6px rgba(0,0,0,0.3);
}

.primary-btn:active {
  transform: translateY(-1px) scale(0.99);
}

.secondary-btn {
  background: rgba(255, 255, 255, 0.07);
  color: #fff;
  border: 2px solid rgba(255, 255, 255, 0.4);
  backdrop-filter: blur(8px);
  -webkit-backdrop-filter: blur(8px);
  letter-spacing: 0.02em;
}

.secondary-btn:hover {
  background: rgba(255, 255, 255, 0.15);
  border-color: rgba(255, 255, 255, 0.7);
  transform: translateY(-3px) scale(1.02);
}

.secondary-btn .fas {
  transition: transform 0.25s ease;
}
.secondary-btn:hover .fas {
  transform: translateX(4px);
}

/* ─── Scroll cue ────────────────────────────────────────── */
.hero-scroll-cue {
  position: absolute;
  bottom: 2rem;
  left: 50%;
  transform: translateX(-50%);
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 4px;
  animation: fade-in 1s ease 1.4s both;
}

.scroll-chevron {
  width: 14px;
  height: 14px;
  border-right: 2px solid rgba(255,255,255,0.45);
  border-bottom: 2px solid rgba(255,255,255,0.45);
  transform: rotate(45deg);
  animation: chevron-bounce 1.8s ease-in-out infinite;
}

.scroll-chevron:nth-child(2) {
  animation-delay: 0.2s;
  opacity: 0.5;
}

@keyframes chevron-bounce {
  0%, 100% { transform: rotate(45deg) translateY(0); opacity: 0.7; }
  50%       { transform: rotate(45deg) translateY(5px); opacity: 1; }
}

/* ─── Shared fade-in ────────────────────────────────────── */
@keyframes fade-in {
  from { opacity: 0; transform: translateY(12px); }
  to   { opacity: 1; transform: translateY(0); }
}

/* ─── Responsive ────────────────────────────────────────── */
@media (max-width: 768px) {
  .hero-section {
    height: 100svh; /* safe area aware */
  }

  .hero-logo {
    max-width: min(260px, 75vw);
    max-height: 110px;
  }

  .hero-buttons {
    flex-direction: column;
    width: 100%;
    max-width: 280px;
  }

  .primary-btn,
  .secondary-btn {
    width: 100%;
    padding: 0.75rem 1.5rem;
    font-size: 0.95rem;
  }
}

@media (max-width: 420px) {
  .hero-logo {
    max-width: min(210px, 80vw);
    max-height: 90px;
  }
}
</style>
