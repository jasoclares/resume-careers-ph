<template>
<<<<<<< HEAD
  <v-app>
    <v-main>
      <router-view />
    </v-main>
  </v-app>
</template>

<script setup>
  //
</script>

<style>
/* Brand typeface is requested from index.html (preconnect + <link>) instead of
   a CSS @import here, so it is fetched before first paint and every route gets
   the exact same font file.

   Weights 400/500/600 are all required. The nav uses weight 500, which Poppins
   did not previously ship here (only 400;600 were requested), so a 500 request
   matched down to 400 and made the header look lighter than the home page,
   whose header text resolved to real Roboto 500. Loading 500 resolves it.
   Roboto itself is still supplied by unplugin-fonts for the Vuetify defaults
   and as the .resume-preview fallback. */

/* Remove Vuetify's built-in footer */
.v-footer {
  display: none !important;
}
</style>
=======
  <div class="app-container">
    <router-view />
  </div>
</template>

<script setup>
</script>

<style scoped>
.app-container {
  min-height: 100vh;
  background-color: #f5f5f5;
  padding: 20px;
}
</style>
>>>>>>> origin/main
