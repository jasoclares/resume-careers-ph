<template>
  <!-- Filled sponsor slot -->
  <a
    v-if="isFilled"
    :aria-label="`Sponsored: ${sponsor.name}${domain ? `, opens ${domain}` : ''}`"
    class="sponsor-card"
    :href="sponsor.linkUrl"
    ontouchstart=""
    rel="noopener noreferrer sponsored"
    target="_blank"
    @click="emit('click', sponsor)"
  >
    <span class="sponsor-card__media">
      <img
        v-if="sponsor.logoUrl && !imgFailed"
        :alt="`${sponsor.name} logo`"
        class="sponsor-card__logo"
        height="120"
        loading="lazy"
        referrerpolicy="no-referrer"
        :src="sponsor.logoUrl"
        width="160"
        @error="imgFailed = true"
      >
      <span v-else aria-hidden="true" class="sponsor-card__initials">{{ initials }}</span>
    </span>
    <span class="sponsor-card__body">
      <span class="sponsor-card__row">
        <strong class="sponsor-card__name">{{ sponsor.name }}</strong>
        <span class="sponsor-card__pill">Sponsored</span>
      </span>
      <span v-if="sponsor.tagline" class="sponsor-card__tagline">{{ sponsor.tagline }}</span>
      <span v-if="sponsor.credential" class="sponsor-card__credential">
        <i aria-hidden="true" class="fas fa-shield-alt" />{{ sponsor.credential }}
      </span>
      <span v-if="domain" class="sponsor-card__domain">{{ domain }}</span>
    </span>
  </a>
  <!-- Empty slot placeholder -->
  <a
    v-else
    v-if="inquiryHref"
    :aria-label="`Slot ${sponsor.slot} open — become a sponsor`"
    class="sponsor-card sponsor-card--empty"
    :href="inquiryHref"
    ontouchstart=""
  >
    <span aria-hidden="true" class="sponsor-card__plus"><i class="fas fa-plus" /></span>
    <span class="sponsor-card__body">
      <strong class="sponsor-card__name">Your logo here</strong>
      <span class="sponsor-card__tagline">Sponsor spot {{ String(sponsor.slot).padStart(2, '0') }}</span>
    </span>
  </a>
</template>

<script setup>
  import { computed, ref } from 'vue'
  import { APP_LINKS } from '@/config/appLinks.js'

  const props = defineProps({
    sponsor: { type: Object, required: true },
  })
  const emit = defineEmits(['click'])
  const imgFailed = ref(false)

  const isFilled = computed(() => !!(props.sponsor.name && props.sponsor.linkUrl))
  const initials = computed(() => (props.sponsor.name || '')
    .split(/\s+/).filter(Boolean).slice(0, 2).map(w => w[0].toUpperCase()).join(''))
  const domain = computed(() => {
    try { return new URL(props.sponsor.linkUrl).hostname } catch { return '' }
  })
  const inquiryHref = computed(() => {
    const subject = encodeURIComponent('Becoming a sponsor (Slot ' + props.sponsor.slot + ')')
    return `mailto:${APP_LINKS.supportEmail}?subject=${subject}`
  })
</script>

<style scoped>
@import './sponsors-shared.css';
</style>
