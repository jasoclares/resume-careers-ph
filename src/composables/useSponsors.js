import { computed, onMounted, ref } from 'vue'

const STORAGE_KEY = 'kabaro:sponsors:v1'

function emptyPayload () {
  return {
    version: 1,
    updatedAt: '',
    slots: 3,
    openSlots: 3,
    sponsors: [1, 2, 3].map(slot => ({
      id: `slot-${slot}-empty`, slot, name: '', logoUrl: '', linkUrl: '', tagline: '', order: slot,
    })),
  }
}

function isHttps (u) {
  try {
    const url = new URL(u, window.location.origin)
    return url.protocol === 'https:' && !!url.hostname
  } catch { return false }
}

function sanitize (payload) {
  if (!payload || !Array.isArray(payload.sponsors)) return emptyPayload()
  const sponsors = payload.sponsors.slice(0, 6).map((s, i) => {
    const slot = Number(s.slot) || (i + 1)
    const linkOk = typeof s.linkUrl === 'string' && s.linkUrl !== '' && isHttps(s.linkUrl)
    const logoOk = typeof s.logoUrl === 'string' && (s.logoUrl === '' || s.logoUrl.startsWith('/') || isHttps(s.logoUrl))
    const hasName = typeof s.name === 'string' && s.name.trim() !== ''
    if (!hasName || !linkOk) {
      return { id: typeof s.id === 'string' ? s.id : `slot-${slot}-empty`, slot, name: '', logoUrl: '', linkUrl: '', tagline: '', order: slot }
    }
    return {
      id: String(s.id || `slot-${slot}`),
      slot,
      name: String(s.name).slice(0, 60),
      logoUrl: logoOk ? s.logoUrl : '',
      linkUrl: s.linkUrl,
      tagline: String(s.tagline || '').slice(0, 90),
      credential: String(s.credential || '').slice(0, 80),
      order: Number(s.order) || slot,
    }
  })
  sponsors.sort((a, b) => a.slot - b.slot)
  const openSlots = sponsors.filter(s => !s.name).length
  return { version: 1, updatedAt: payload.updatedAt || '', slots: sponsors.length || 3, openSlots, sponsors }
}

export function useSponsors () {
  const data = ref(null)
  const loading = ref(true)
  const error = ref(null)

  try {
    const cached = JSON.parse(localStorage.getItem(STORAGE_KEY) || 'null')
    if (cached && cached.payload) data.value = sanitize(cached.payload)
  } catch { /* ignore corrupt cache */ }

  const payload = computed(() => data.value || emptyPayload())
  const sponsors = computed(() => payload.value.sponsors)
  const openSlots = computed(() => payload.value.openSlots)

  async function refresh () {
    data.value = emptyPayload()
    loading.value = false
  }

  onMounted(() => {
    refresh()
  })

  return { sponsors, openSlots, loading, error, refresh }
}
