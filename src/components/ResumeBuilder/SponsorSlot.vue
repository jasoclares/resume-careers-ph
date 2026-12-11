<template>
  <aside v-if="filled.length > 0" aria-label="Sponsored" class="builder-sponsors">
    <div class="builder-sponsors__head">
      <span class="builder-sponsors__label">Sponsored</span>
      <p v-if="heading" class="builder-sponsors__heading">{{ heading }}</p>
    </div>
    <ul class="builder-sponsors__list">
      <li v-for="sponsor in filled" :key="sponsor.id || sponsor.slot">
        <SponsorCard :sponsor="sponsor" @click="onClick" />
      </li>
    </ul>
  </aside>
</template>

<script setup>
  import { computed } from 'vue'
  import SponsorCard from '@/components/sponsors/SponsorCard.vue'
  import { trackSponsorClick } from '@/services/analyticsService.ts'

  const props = defineProps({
    sponsors: { type: Array, default: () => [] },
    heading: { type: String, default: '' },
  })

  const filled = computed(() => (props.sponsors || []).filter(s => s.name && s.linkUrl))

  function onClick (sponsor) {
    trackSponsorClick({ sponsor_id: sponsor.id, slot: sponsor.slot, platform: 'web' })
  }
</script>

<style scoped>
@import '../sponsors/sponsors-shared.css';
.builder-sponsors {
  box-sizing: border-box;
  margin-top: 1.5rem;
  padding: 1rem 1.1rem 1.1rem;
  border: 1px solid #e3edda;
  border-radius: 16px;
  background: #f7faf4;
  font-family: 'Poppins', sans-serif;
}
.builder-sponsors__head {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 0.6rem;
  margin-bottom: 0.8rem;
}
.builder-sponsors__label {
  padding: 0.15rem 0.6rem;
  border: 1px solid #dfe8d4;
  border-radius: 999px;
  background: #eef3e8;
  color: #4a5a3a;
  font-size: 0.68rem;
  font-weight: 600;
  letter-spacing: 0.08em;
  text-transform: uppercase;
}
.builder-sponsors__heading {
  margin: 0;
  font-size: 0.9rem;
  font-weight: 600;
  color: #1a2010;
}
.builder-sponsors__list {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(min(100%, 240px), 1fr));
  gap: 0.75rem;
  margin: 0;
  padding: 0;
  list-style: none;
}
.builder-sponsors__list > li { min-width: 0; }
@media (prefers-reduced-motion: reduce) {
  .builder-sponsors * { transition: none !important; animation: none !important; }
}
</style>
