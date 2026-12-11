<template>
  <div class="main-container">
    <GlobalHeader />

    <HeroSection />

    <StatsSection />

    <ResumeBuilderSection />

    <div class="section-spacing">
      <KeyFeatures />
    </div>

    <GetStartedSection />

    <DownloadSection />

    <AboutSection />

    <SponsorSection />

    <GlobalFooter />
  </div>
</template>

<script>
  import GlobalHeader from '@/components/global/GlobalHeader.vue'
  import GlobalFooter from '@/components/global/GlobalFooter.vue'
  import ResumeBuilderSection from '@/components/landing/ResumeBuilderSection.vue'
  import KeyFeatures from '@/components/features/KeyFeatures.vue'
  import HeroSection from '@/components/hero/HeroSection.vue'
  import StatsSection from '@/components/landing/StatsSection.vue'
  import GetStartedSection from '@/components/landing/GetStartedSection.vue'
  import DownloadSection from '@/components/landing/DownloadSection.vue'
  import AboutSection from '@/components/landing/AboutSection.vue'
  import SponsorSection from '@/components/SponsorSection.vue'
  import '@/styles/homepage.css'

  export default {
    name: 'Home',
    components: {
      GlobalHeader,
      GlobalFooter,
      ResumeBuilderSection,
      KeyFeatures,
      HeroSection,
      StatsSection,
      GetStartedSection,
      DownloadSection,
      AboutSection,
      SponsorSection,
    },
  }
</script>

<style scoped>
.main-container {
  background-color: white;
  min-height: 100vh;
  width: 100%;
  padding-top: 72px;
}

.section-spacing {
  margin: 4rem 0;
}

@media (max-width: 768px) {
  .main-container {
    padding-top: 64px;
  }

  .section-spacing {
    margin: 2.5rem 0;
  }
}
</style>
