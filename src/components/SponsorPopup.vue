<template>
  <v-dialog
    v-model="open"
    aria-label="Sponsor popup"
    max-width="480"
  >
    <v-card class="sponsor-popup-card">
      <div class="sponsor-popup__header">
        <span class="sponsor-popup__label">Sponsored</span>
        <button
          aria-label="Close sponsor popup"
          class="sponsor-popup__close"
          type="button"
          @click="close"
        >
          <i aria-hidden="true" class="fas fa-times" />
        </button>
      </div>

      <v-card-text class="sponsor-popup__body">
        <div
          v-for="sponsor in visibleSponsors"
          :key="sponsor.name"
          class="sponsor-popup__item"
        >
          <a
            class="sponsor-popup__link"
            :href="sponsor.link"
            rel="noopener noreferrer sponsored"
            target="_blank"
            @click.stop
          >
            <div class="sponsor-popup__media">
              <img
                v-if="sponsor.logo && !imgFailed"
                :alt="sponsor.name + ' logo'"
                class="sponsor-popup__logo"
                :src="sponsor.logo"
                @error="imgFailed = true"
              >
              <span v-else aria-hidden="true" class="sponsor-popup__initials">{{ initials(sponsor.name) }}</span>
            </div>
            <div class="sponsor-popup__text">
              <strong class="sponsor-popup__name">{{ sponsor.name }}</strong>
              <span v-if="sponsor.tagline" class="sponsor-popup__tagline">{{ sponsor.tagline }}</span>
            </div>
            <span class="sponsor-popup__visit">Visit</span>
          </a>
        </div>
      </v-card-text>
    </v-card>
  </v-dialog>
</template>

<script setup lang="ts">
  import { computed, onMounted, ref } from 'vue'

  const SESSION_KEY = 'kabaro:sponsor-popup:v1'
  const OPEN_DELAY_MS = 1000
  const MAX_SPONSORS = 3

  const SPONSORS = []

  const open = ref(false)
  const imgFailed = ref(false)

  const visibleSponsors = computed(() => {
    if (!SPONSORS.length) return []
    return SPONSORS
      .filter(s => typeof s.link === 'string' && s.link.startsWith('https://'))
      .slice(0, MAX_SPONSORS)
  })

  function initials (name: string) {
    return name
      .split(/\s+/)
      .filter(Boolean)
      .slice(0, 2)
      .map(w => w[0].toUpperCase())
      .join('')
  }

  function close () {
    open.value = false
  }

  onMounted(() => {
    if (sessionStorage.getItem(SESSION_KEY)) return

    setTimeout(() => {
      if (visibleSponsors.value.length > 0) {
        sessionStorage.setItem(SESSION_KEY, '1')
        open.value = true
      }
    }, OPEN_DELAY_MS)
  })
</script>

<style scoped>
.sponsor-popup-card {
  border: 1px solid #e3edda;
  border-radius: 16px;
  background: #fff;
  color: #1a2010;
  font-family: 'Poppins', sans-serif;
}

.sponsor-popup__header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 1rem 1.25rem;
  border-bottom: 1px solid #eceff1;
}

.sponsor-popup__label {
  font-size: 0.75rem;
  font-weight: 600;
  letter-spacing: 0.08em;
  text-transform: uppercase;
  color: #8dc63f;
}

.sponsor-popup__close {
  background: none;
  border: none;
  cursor: pointer;
  padding: 0.25rem;
  border-radius: 50%;
  color: #6b7684;
  line-height: 1;
}

.sponsor-popup__close:hover {
  background: rgba(26, 32, 40, 0.06);
  color: #1a2010;
}

.sponsor-popup__close i {
  font-size: 1.25rem;
}

.sponsor-popup__body {
  padding: 1.25rem;
}

.sponsor-popup__item {
  display: flex;
  align-items: center;
  gap: 1rem;
  padding: 0.9rem 1rem;
  border: 1px solid #e3edda;
  border-radius: 12px;
  background: #f7faf4;
  margin-bottom: 0.75rem;
  transition: border-color 0.2s ease;
}

.sponsor-popup__item:last-child {
  margin-bottom: 0;
}

.sponsor-popup__link {
  display: flex;
  align-items: center;
  gap: 1rem;
  width: 100%;
  text-decoration: none;
  color: inherit;
}

.sponsor-popup__media {
  flex-shrink: 0;
  width: 64px;
  height: 48px;
  overflow: hidden;
  border-radius: 8px;
  background: #eef3e8;
  display: grid;
  place-items: center;
}

.sponsor-popup__logo {
  width: 100%;
  height: 100%;
  object-fit: contain;
}

.sponsor-popup__initials {
  font-size: 1.25rem;
  font-weight: 800;
  color: #4a7a1e;
}

.sponsor-popup__text {
  display: flex;
  flex: 1;
  flex-direction: column;
  min-width: 0;
  gap: 0.15rem;
}

.sponsor-popup__name {
  font-size: 0.95rem;
  font-weight: 700;
  line-height: 1.3;
  color: #1a2010;
}

.sponsor-popup__tagline {
  font-size: 0.83rem;
  line-height: 1.45;
  color: #37414d;
  overflow: hidden;
  text-overflow: ellipsis;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
}

.sponsor-popup__visit {
  font-size: 0.85rem;
  font-weight: 600;
  color: #8dc63f;
  white-space: nowrap;
}
</style>
