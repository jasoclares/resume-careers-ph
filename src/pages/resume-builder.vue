<!--
@layout none
-->
<template>
  <v-app>
    <v-main>
      <GlobalHeader />

      <v-sheet class="resume-page-bg" theme="light">
        <div class="page-wrapper">
          <ResumeBuilderComponent />
        </div>
      </v-sheet>

      <GlobalFooter />
    </v-main>
  </v-app>
</template>

<script setup lang="ts">
  import GlobalHeader from '@/components/global/GlobalHeader.vue'
  import GlobalFooter from '@/components/global/GlobalFooter.vue'
  import ResumeBuilderComponent from '@/components/resume-builder/ResumeBuilderComponent.vue'
  import '@/styles/resume-builder.css'
</script>

<style scoped>
/* Offset the body past the fixed 72px GlobalHeader so content never sits
   under / butts against the nav bar (mirrors Home.vue's main-container). */
.resume-page-bg {
  background: #f5f6f8;
  min-height: 100vh;
  padding-top: 72px;
}
/* Keep the builder on the same 1200px column as the header navbar so the
   body no longer sticks out beyond the header on either side. */
.page-wrapper {
  max-width: 1200px;
  margin: 0 auto;
  padding: 2rem 1.5rem 4rem;
}
@media (max-width: 768px) {
  .resume-page-bg { padding-top: 64px; }
}
@media (max-width: 600px) {
  .page-wrapper { padding: 1rem 1rem 2rem; }
}
</style>
