<template>
  <div class="resume-preview">
    <div class="preview-head">
      <div v-if="personalInfo.photo" class="preview-head__photo">
        <img alt="Profile photo" class="preview-photo" :src="personalInfo.photo">
      </div>
      <h1 class="preview-name">{{ displayName }}</h1>
      <p class="preview-rank">{{ rankText }}</p>
      <p v-if="contactLine" class="preview-contact-line">{{ contactLine }}</p>
    </div>

    <div class="preview-body">
      <div v-if="experience && experience.length && experience.some(e => e.company || e.position)" class="preview-section">
        <h2 class="preview-section-title">Work Experience</h2>
        <div v-for="(item, i) in experience" :key="`exp-${i}`" class="preview-item">
          <div class="preview-item__header">
            <span class="preview-item__title">{{ item.position || 'Position' }}</span>
            <span class="preview-item__sub">{{ item.company || 'Company' }}</span>
          </div>
          <div v-if="item.vessel" class="preview-item__sub">{{ item.vessel }}</div>
          <div v-if="item.duration" class="preview-item__duration">{{ item.duration }}</div>
          <p v-if="item.description" class="preview-item__desc">{{ item.description }}</p>
        </div>
      </div>
      <div v-if="education && education.length && education.some(e => e.school || e.degree)" class="preview-section">
        <h2 class="preview-section-title">Education</h2>
        <div v-for="(item, i) in education" :key="`edu-${i}`" class="preview-item">
          <div class="preview-item__header">
            <span class="preview-item__title">{{ item.degree || 'Degree' }}</span>
            <span class="preview-item__sub">{{ item.school || 'School' }}</span>
          </div>
          <div v-if="item.year" class="preview-item__duration">{{ item.year }}</div>
          <p v-if="item.description" class="preview-item__desc">{{ item.description }}</p>
        </div>
      </div>
      <div v-if="skills && skills.length" class="preview-section">
        <h2 class="preview-section-title">Skills</h2>
        <ul class="preview-skills">
          <li v-for="(skill, i) in skills" :key="`skill-${i}`">{{ skill }}</li>
        </ul>
      </div>
      <div v-if="projects && projects.length && projects.some(p => p.title || p.link)" class="preview-section">
        <h2 class="preview-section-title">Projects / Licenses</h2>
        <div v-for="(item, i) in projects" :key="`proj-${i}`" class="preview-item">
          <div class="preview-item__header">
            <span class="preview-item__title">{{ item.title || 'Title' }}</span>
            <span v-if="item.link" class="preview-item__sub">{{ item.link }}</span>
          </div>
          <p v-if="item.description" class="preview-item__desc">{{ item.description }}</p>
        </div>
      </div>
    </div>

    <div v-if="attributed" class="preview-made-with" data-testid="resume-ph-careers-chip">
      <img alt="Resume PH Careers" class="preview-made-with__logo" src="@/assets/images/resume-ph-careers-logo-dark.png">
      <span>Made with Resume PH Careers</span>
    </div>
  </div>
</template>

<script setup lang="ts">
  import { computed } from 'vue'

  // Renders the full resume preview. Personal info is display-only here:
  // it stays on the device and is never transmitted anywhere.
  interface PersonalInfo {
    fullName: string
    rank: string
    email: string
    phone: string
    nationality: string
    dateOfBirth: string
    address: string
    photo: string | null
  }
  interface ListItem { [key: string]: string }

  const props = defineProps<{
    personalInfo: PersonalInfo
    experience: ListItem[]
    education: ListItem[]
    skills: string[]
    projects: ListItem[]
    attributed?: boolean
  }>()

  /**
   * Smart name formatting: capitalizes words that were typed all-lowercase
   * ("juan dela cruz" → "Juan Dela Cruz", "dela-cruz" → "Dela-Cruz") while
   * leaving legitimate mixed-case names untouched ("McDonald", "O'Neil").
   */
  function prettifyName (raw: string): string {
    const value = (raw || '').trim()
    if (!value) return ''
    return value
      .split(/\s+/)
      .map(word => {
        if (!word) return word
        if (word === word.toLowerCase()) {
          return word
            .toLowerCase()
            .replace(/(^|[-'\s])([a-z])/g, (_, sep, ch) => sep + ch.toUpperCase())
        }
        return word
      })
      .join(' ')
  }

  const displayName = computed(() => prettifyName(props.personalInfo?.fullName) || 'Your Name')
  const rankText = computed(() => (props.personalInfo?.rank || '').trim() || 'Job Title')

  const contactLine = computed(() => {
    const p = props.personalInfo || {}
    return [p.email, p.phone, p.nationality, p.address].filter(Boolean).join('  ·  ')
  })
</script>

<style scoped>
.resume-preview {
  font-family: 'Segoe UI', 'Roboto', sans-serif;
  background: #fff;
  border: 1px solid rgba(0, 0, 0, 0.1);
  border-radius: 12px;
  padding: 2rem;
  box-shadow: 0 8px 24px rgba(0, 0, 0, 0.08);
  color: #1a1a1a;
  max-width: 100%;
}
.preview-head {
  text-align: center;
  padding-bottom: 1.1rem;
  margin-bottom: 1.25rem;
  border-bottom: 2px solid #8dc63f;
}
.preview-head__photo { display: flex; justify-content: center; margin-bottom: 0.85rem; }
.preview-photo {
  width: 96px;
  height: 96px;
  border-radius: 50%;
  object-fit: cover;
  border: 3px solid #8dc63f;
  box-shadow: 0 2px 10px rgba(0, 0, 0, 0.12);
}
.preview-body { display: flex; flex-direction: column; gap: 1rem; }
.preview-name {
  font-size: clamp(1.7rem, 4vw, 2.15rem);
  font-weight: 800;
  color: #1a2028;
  margin: 0;
  letter-spacing: -0.5px;
  line-height: 1.15;
}
.preview-rank {
  font-size: 0.95rem;
  text-transform: uppercase;
  letter-spacing: 0.6px;
  color: #5a8f24;
  font-weight: 700;
  margin: 0.4rem 0 0;
}
.preview-contact-line { font-size: 0.82rem; color: #666; margin: 0.55rem 0 0; }
.preview-made-with {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 0.4rem;
  margin-top: 1rem;
  padding-top: 0.75rem;
  border-top: 1px solid #eceff1;
  color: #9aa0a8;
  font-size: 0.72rem;
  letter-spacing: 0.2px;
}
.preview-made-with__logo {
  width: 15px;
  height: 15px;
  border-radius: 3px;
}
.preview-section-title { font-size: 0.85rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: #5a8f24; margin: 0 0 0.5rem; border-bottom: 1px solid #e5e5e5; padding-bottom: 0.25rem; display: flex; align-items: center; gap: 0.5rem; }
.preview-section-title::before { content: ''; display: inline-block; width: 4px; height: 1rem; background: linear-gradient(180deg, #8dc63f, #5a8f24); border-radius: 2px; }
.preview-skills { list-style: none; margin: 0; padding: 0; display: flex; flex-wrap: wrap; gap: 0.4rem; }
.preview-skills li { font-size: 0.8rem; color: #333; background: rgba(141, 198, 63, 0.08); padding: 0.2rem 0.7rem; border-radius: 16px; font-weight: 500; }
.preview-item { margin-bottom: 0.6rem; }
.preview-item__header { display: flex; justify-content: space-between; gap: 1rem; align-items: baseline; flex-wrap: wrap; }
.preview-item__title { font-size: 0.9rem; font-weight: 600; color: #1a1a1a; }
.preview-item__sub { font-size: 0.82rem; color: #666; font-style: italic; }
.preview-item__duration { font-size: 0.78rem; color: #8dc63f; font-weight: 600; margin: 0.15rem 0; }
.preview-item__desc { font-size: 0.8rem; color: #555; line-height: 1.5; margin: 0.2rem 0 0; }
@media (max-width: 600px) {
  .resume-preview { padding: 1.25rem; }
  .preview-name { font-size: 1.5rem; }
  .preview-head__photo { margin-bottom: 0.6rem; }
}
</style>
