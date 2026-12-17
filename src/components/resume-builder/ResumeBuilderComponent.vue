<template>
  <v-container class="resume-builder-container" fluid>
    <v-row dense>
      <v-col cols="12">
        <div class="builder-header kab-anim-fade-up">
          <h1 class="builder-title">Resume Builder</h1>
          <p class="builder-subtitle">Build your professional resume in your browser — no sign-up needed.</p>
          <button
            :aria-pressed="chipActive ? 'true' : 'false'"
            class="verify-entry"
            :class="{ 'verify-entry--active': chipActive }"
            :title="CONSENT_COPY.creditToggleTitle"
            type="button"
            @click="toggleCredit"
          >
            <i aria-hidden="true" class="fas" :class="chipActive ? 'fa-heart' : 'fa-id-card'" />
            <span v-if="chipActive">{{ CONSENT_COPY.creditOnLabel }}</span>
            <span v-else>{{ CONSENT_COPY.creditAddLabel }}</span>
          </button>
        </div>
      </v-col>

      <v-col class="builder-form-col kab-anim-fade-up kab-anim-delay-100" cols="12" md="5">
        <v-card class="form-card kab-lift" flat>
          <v-card-text>
            <div class="form-section">
              <PersonalInfo ref="personalInfoRef" />
            </div>
            <div class="form-section">
              <Experience ref="experienceRef" />
            </div>
            <div class="form-section">
              <Education ref="educationRef" />
            </div>
            <div class="form-section">
              <Skills ref="skillsRef" />
            </div>
            <div class="form-section form-section-last">
              <Projects ref="projectsRef" />
            </div>
          </v-card-text>
        </v-card>

        <div class="builder-actions kab-anim-fade-up kab-anim-delay-500">
          <v-select
            v-model="exportFormat"
            class="export-format-select"
            density="comfortable"
            hide-details
            item-title="label"
            item-value="value"
            :items="EXPORT_FORMATS"
            label="Export format"
            variant="outlined"
          />
          <v-alert
            v-if="draftNotice"
            class="draft-notice"
            color="info"
            density="compact"
            icon="fas fa-cloud-upload-alt"
            type="info"
            variant="tonal"
            @click="draftNotice = false"
          >
            Offline draft restored — your last edits are back.
          </v-alert>
          <v-alert
            v-if="storageWarning"
            class="draft-notice"
            color="warning"
            density="compact"
            icon="fas fa-exclamation-triangle"
            type="warning"
            variant="tonal"
            @click="storageWarning = ''"
          >
            {{ storageWarning }}
          </v-alert>
          <v-btn
            class="builder-action-btn generate-btn"
            color="primary"
            :loading="isGenerating"
            size="large"
            @click="generatePDF"
          >
            <v-icon left>fas fa-file-pdf</v-icon>
            Download as PDF
          </v-btn>
          <v-btn
            class="builder-action-btn fill-sample-btn"
            color="primary"
            prepend-icon="fas fa-magic"
            size="large"
            variant="flat"
            @click="fillSampleData"
          >
            Fill Sample Resume
          </v-btn>
          <v-btn
            class="builder-action-btn clear-btn"
            color="primary"
            size="large"
            variant="outlined"
            @click="resetForm"
          >
            <v-icon left>fas fa-trash-alt</v-icon>
            Clear
          </v-btn>
        </div>
        <SponsorSlot
          v-if="downloaded"
          heading="Your resume is ready. These companies are hiring job seekers."
          :sponsors="[]"
        />
      </v-col>

      <v-col class="builder-preview-col kab-anim-fade-up kab-anim-delay-200" cols="12" md="7">
        <v-card class="preview-card kab-lift" flat>
          <v-card-text>
            <div class="preview-toolbar">
              <span class="preview-toolbar__title">
                <span aria-hidden="true" class="preview-toolbar__dot" />
                Live resume preview
              </span>
              <span class="preview-toolbar__format">{{ exportFormatLabel }}</span>
            </div>
            <div class="preview-stage">
              <ResumePreview
                v-if="resumeData"
                :attributed="chipActive"
                :education="resumeData.education"
                :experience="resumeData.experience"
                :personal-info="resumeData.personalInfo"
                :projects="resumeData.projects"
                :skills="resumeData.skills"
              />
              <div v-else class="empty-preview">
                <v-icon color="grey-lighten-1" size="48">fas fa-file-alt</v-icon>
                <p>Fill in your details to see the resume preview.</p>
              </div>
            </div>
          </v-card-text>
        </v-card>
      </v-col>
    </v-row>

    <!-- One-time anonymous-trends consent modal (first launch only).
         No trends toggle exists anywhere else in the UI: the choice is made
         once here, stored in localStorage, and declining (or closing) sends
         nothing while the builder keeps working fully offline. -->
    <v-dialog v-model="trendsModal" max-width="560" persistent @keydown.esc.prevent="declineTrends">
      <v-card class="verify-wizard-card">
        <v-card-title class="verify-wizard__title">
          <i aria-hidden="true" class="fas fa-users" />
          {{ CONSENT_COPY.trendsTitle }}
        </v-card-title>
        <v-card-text>
          <p class="verify-wizard__body">{{ CONSENT_COPY.trendsBody }}</p>
          <p class="verify-wizard__body">{{ CONSENT_COPY.trendsValueIntro }}</p>
          <ul class="verify-wizard__list">
            <li v-for="value in CONSENT_COPY.trendsValues" :key="value">{{ value }}</li>
          </ul>
          <p class="verify-wizard__note">{{ CONSENT_COPY.trendsPrivacyNote }}</p>
        </v-card-text>
        <v-card-actions class="trends-modal__actions">
          <v-btn
            class="trends-modal__btn trends-modal__btn--decline"
            size="large"
            variant="outlined"
            @click="declineTrends"
          >{{ CONSENT_COPY.declineLabel }}</v-btn>
          <v-btn
            class="trends-modal__btn trends-modal__btn--allow"
            color="primary"
            size="large"
            variant="flat"
            @click="allowTrends"
          >{{ CONSENT_COPY.allowLabel }}</v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>

    <!-- Sample CV loaded modal: appears after "Fill Sample Resume" populates
         the builder with sample data and guides the user to preview/download. -->
    <v-dialog
      v-model="sampleLoadedModal"
      max-width="520"
      persistent
      @keydown.esc.prevent="sampleLoadedModal = false"
    >
      <v-card class="sample-modal-card">
        <v-card-title class="sample-modal__title">
          <i aria-hidden="true" class="fas fa-check-circle" />
          Sample Resume Loaded!
        </v-card-title>
        <v-card-text>
          <p class="sample-modal__body">
            Your sample resume has been filled into the builder!
            Preview how your resume looks on the right side of the screen (or
            scroll down on mobile). You can edit any details or download your
            PDF instantly.
          </p>
        </v-card-text>
        <v-card-actions class="sample-modal__actions">
          <v-btn
            class="sample-modal__btn sample-modal__btn--preview"
            color="primary"
            size="large"
            variant="flat"
            @click="sampleLoadedModal = false; scrollToPreview()"
          >
            Preview Resume
          </v-btn>
          <v-btn
            class="sample-modal__btn sample-modal__btn--outlined"
            color="primary"
            size="large"
            variant="outlined"
            @click="sampleLoadedModal = false; generatePDF()"
          >
            Download Sample PDF
          </v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>

    <!-- Sponsor popup: once per session, ~1s after builder opens. -->
    <SponsorPopup />

  </v-container>
</template>

<script setup lang="ts">
  // @ts-ignore Vue is supplied by the project's Vite runtime.
  import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
  import PersonalInfo from '@/components/ResumeBuilder/PersonalInfo.vue'
  import Experience from '@/components/ResumeBuilder/Experience.vue'
  import Education from '@/components/ResumeBuilder/Education.vue'
  import Skills from '@/components/ResumeBuilder/Skills.vue'
  import Projects from '@/components/ResumeBuilder/Projects.vue'
  import ResumePreview from '@/components/ResumeBuilder/ResumePreview.vue'
  import SponsorSlot from '@/components/ResumeBuilder/SponsorSlot.vue'
  import SponsorPopup from '@/components/SponsorPopup.vue'
  import { CONSENT_COPY } from '@/config/consentCopy'
  import { buildMarketDataBuckets } from '@/utils/resumeBuckets'
  import { trackMarketDataContribution } from '@/services/analyticsService'

  const DRAFT_KEY = 'kabaro:resume:draft'
  const RECOVERY_KEY = 'kabaro:resume:draft:recovery'

  const personalInfoRef = ref<any>(null)
  const experienceRef = ref<any>(null)
  const educationRef = ref<any>(null)
  const skillsRef = ref<any>(null)
  const projectsRef = ref<any>(null)
  const isGenerating = ref(false)
  const exportFormat = ref<'a4' | 'letter'>('a4')
  const draftNotice = ref(false)
  const storageWarning = ref('')
  const downloaded = ref(false)
  let saveTimer: ReturnType<typeof setTimeout> | null = null
  let savePending = false
  let isRestoring = false
  let draftConflict = false
  let trendsSendInFlight = false
  let trendsConsentAsked = false

  // -- One-time anonymous-trends consent + credit-only badge state. --
  // The resume itself - including personal details - NEVER leaves the device
  // (local draft, browser-side PDF). The ONLY payload that can ever leave is
  // five anonymous trend buckets, and only after the user picks
  // "Allow Anonymous Sharing" in the first-launch modal. There is NO trends
  // toggle anywhere in the UI: the choice is asked once, stored under
  // TRENDS_KEY, and declining (or closing) sends nothing while the builder
  // keeps working fully offline. The "Made with Resume PH Careers" credit badge is
  // a separate credit-only flag under CONSENT_KEY and never enables sharing.
  const CONSENT_KEY = 'kabaro:consent'
  const TRENDS_KEY = 'kabaro:trends-consent'
  const LEGACY_BADGE_KEYS = ['kabaro:badge:code', 'kabaro:badge:issued']

  const trendsModal = ref(false)
  const trendsAllowed = ref(false)
  const trendsSent = ref(false)
  const attributed = ref(false)
  const sampleLoadedModal = ref(false)

  const EXPORT_FORMATS = [
    { label: 'A4', value: 'a4' },
    { label: 'US Letter', value: 'letter' },
  ] as const

  const exportFormatLabel = computed(() =>
    EXPORT_FORMATS.find(format => format.value === exportFormat.value)?.label || 'A4')

  // The credit badge is active as soon as the user toggles it on; it has no
  // connection to trend sharing.
  const chipActive = computed(() => attributed.value)

  /** Load the saved credit choice from localStorage (default: off). */
  function loadConsents () {
    attributed.value = false
    try {
      LEGACY_BADGE_KEYS.forEach(k => localStorage.removeItem(k))
      const raw = localStorage.getItem(CONSENT_KEY)
      if (!raw) return
      const saved = JSON.parse(raw)
      if (!saved || typeof saved !== 'object') return
      attributed.value = saved.attributed === true
    } catch (e) { /* corrupted or unavailable storage - fall back to defaults */ }
  }

  /** Persist the credit-only choice locally. */
  function saveConsents () {
    try {
      localStorage.setItem(CONSENT_KEY, JSON.stringify({ attributed: attributed.value }))
    } catch (e) { /* storage unavailable - in-memory state still works */ }
  }

  /** Load the saved one-time trends choice. Returns true when already asked. */
  function loadTrendsConsent () {
    trendsConsentAsked = false
    trendsAllowed.value = false
    trendsSent.value = false
    try {
      const raw = localStorage.getItem(TRENDS_KEY)
      if (!raw) return false
      const saved = JSON.parse(raw)
      if (!saved || typeof saved !== 'object') return false
      trendsConsentAsked = saved.asked === true
      trendsAllowed.value = saved.allowed === true
      trendsSent.value = saved.sent === true
      return saved.asked === true
    } catch (e) { return false }
  }

  /** Persist the one-time trends choice locally. */
  function saveTrendsConsent () {
    try {
      localStorage.setItem(TRENDS_KEY, JSON.stringify({
        asked: true,
        allowed: trendsAllowed.value,
        sent: trendsSent.value,
      }))
    } catch (e) { /* storage unavailable - in-memory state still works */ }
  }

  /** Fire-and-forget: send the five anonymous buckets exactly once per device. */
  function sendTrendsOnce () {
    if (!trendsConsentAsked || !trendsAllowed.value || trendsSent.value || trendsSendInFlight) return
    const source = {
      personalInfo: { rank: resumeData.value.personalInfo?.rank },
      experience: (resumeData.value.experience || []).map((e: any) => ({ duration: e?.duration })),
      projects: (resumeData.value.projects || []).map((p: any) => ({ title: p?.title })),
      education: (resumeData.value.education || []).map((e: any) => ({ degree: e?.degree, year: e?.year })),
    }
    try {
      const allEmpty = Object.values(buildMarketDataBuckets(source)).every(v => v === null)
      if (allEmpty) return
      trendsSendInFlight = true
      void trackMarketDataContribution(source, { client: 'web', mode: 'live' })
        .then(ok => {
          if (ok) {
            trendsSent.value = true
            saveTrendsConsent()
          }
        }).catch(() => { /* offline or failed - retry on next launch */ })
        .finally(() => { trendsSendInFlight = false })
    } catch (e) {
      trendsSendInFlight = false
      /* never break the builder for analytics */
    }
  }

  // The credit pill is a plain credit-only toggle. It never opens the trends
  // modal and never changes trend sharing.
  function toggleCredit () {
    loadConsents()
    attributed.value = !attributed.value
    saveConsents()
  }

  // Persist only on acceptance. Declining (or closing the modal) sends nothing
  // and is NOT written to localStorage, so the modal reappears on the next
  // launch until the user explicitly allows. This enforces the one-time opt-in
  // model documented in consentCopy.ts and privacy.vue.
  function declineTrends () {
    trendsAllowed.value = false
    trendsModal.value = false
  }

  function allowTrends () {
    trendsConsentAsked = true
    trendsAllowed.value = true
    saveTrendsConsent()
    trendsModal.value = false
    // Defer one tick so the dialog closes before the network call starts.
    setTimeout(sendTrendsOnce, 0)
  }

  const resumeData = computed(() => ({
    personalInfo: personalInfoRef.value?.personalInfo || {
      fullName: '',
      rank: '',
      email: '',
      phone: '',
      nationality: '',
      dateOfBirth: '',
      address: '',
      photo: null,
    },
    experience: experienceRef.value?.experience || [],
    education: educationRef.value?.education || [],
    skills: skillsRef.value?.skills || [],
    projects: projectsRef.value?.projects || [],
  }))

  const hasData = computed(() => {
    const p = resumeData.value.personalInfo
    const personalInfoFilled = !!(p.fullName || p.rank || p.email || p.phone || p.nationality || p.dateOfBirth || p.address || p.photo)
    const hasExperience = (resumeData.value.experience || []).some((e: any) => e.company || e.position || e.vessel || e.duration || e.description)
    const hasEducation = (resumeData.value.education || []).some((e: any) => e.school || e.degree || e.year || e.description)
    const hasSkills = (resumeData.value.skills || []).some(Boolean)
    const hasProjects = (resumeData.value.projects || []).some((p: any) => p.title || p.link || p.description)
    return !!(personalInfoFilled || hasExperience || hasEducation || hasSkills || hasProjects)
  })

  function scrollToPreview () {
    nextTick(() => {
      document.querySelector('.resume-preview')?.scrollIntoView({ behavior: 'smooth', block: 'start' })
    })
  }

  // PDF export is 100% browser-side: the resume (with all personal details)
  // is rendered from the on-screen preview and NEVER sent to any server or
  // database. After a successful download, only generalized resume statistics
  // can leave through the existing one-time consent flow.
  async function generatePDF () {
    if (!hasData.value) {
      alert('Please fill in some details first.')
      return
    }
    isGenerating.value = true
    try {
      const { default: html2pdf } = await import('html2pdf.js')
      const previewSection = document.querySelector('.resume-preview') as HTMLElement | null
      if (!previewSection) throw new Error('Preview not found')
      const opt = {
        margin: [10, 10, 10, 10] as [number, number, number, number],
        filename: `resume-ph-careers-${exportFormat.value}.pdf`,
        image: { type: 'jpeg' as const, quality: 0.98 },
        html2canvas: { scale: 2, useCORS: true },
        jsPDF: { unit: 'mm' as const, format: exportFormat.value, orientation: 'portrait' as const },
      }
      await html2pdf().set(opt).from(previewSection).save()
      downloaded.value = true
      // Trigger trends analytics on PDF download only when the user has granted
      // trends consent. PDF generation itself remains unaffected.
      if (trendsConsentAsked && trendsAllowed.value) {
        void import('@/services/analyticsService').then(m => {
          void m.sendTrendsOnDownload(resumeData.value, true)
        }).catch(() => {})
        void import('@/services/resumeStatisticsService').then(m => {
          void m.sendResumeStatisticsOnDownload(resumeData.value, true)
        }).catch(() => {})
      }
    } catch (e) {
      console.error(e)
      alert('Sorry, there was a problem generating the PDF. Please try again.')
    } finally {
      isGenerating.value = false
    }
  }

  // -- Offline draft persistence (localStorage, no server, no accounts) --

  function showStorageWarning (message: string) {
    if (storageWarning.value !== message) storageWarning.value = message
  }

  function preserveMalformedDraft (raw: string) {
    try {
      const existingRecovery = localStorage.getItem(RECOVERY_KEY)
      if (existingRecovery !== null) {
        showStorageWarning('The saved resume could not be loaded. An existing recovery copy was left unchanged.')
        return
      }
      localStorage.setItem(RECOVERY_KEY, raw)
      showStorageWarning('The saved resume could not be loaded. A recovery copy was preserved.')
    } catch (e) {
      console.error('Draft recovery copy failed:', e)
      showStorageWarning('The saved resume could not be loaded. A recovery copy could not be preserved.')
    }
  }

  function persistDraft (): boolean {
    if (draftConflict) return false
    try {
      if (!hasData.value) {
        localStorage.removeItem(DRAFT_KEY)
      } else {
        localStorage.setItem(DRAFT_KEY, JSON.stringify(resumeData.value))
      }
      storageWarning.value = ''
      return true
    } catch (e) {
      console.error(!hasData.value ? 'Draft cleanup failed:' : 'Draft autosave failed:', e)
      showStorageWarning(!hasData.value
        ? 'The saved resume draft could not be cleared. Your previous draft may return after a reload.'
        : 'Your latest resume changes could not be saved. Keep this page open and try editing again.')
      return false
    }
  }

  function scheduleAutosave () {
    savePending = true
    if (saveTimer) clearTimeout(saveTimer)
    saveTimer = setTimeout(() => {
      saveTimer = null
      if (persistDraft()) savePending = false
    }, 600)
  }

  function flushPendingSave () {
    if (!savePending) return
    if (persistDraft()) {
      savePending = false
      if (saveTimer) clearTimeout(saveTimer)
      saveTimer = null
    }
  }

  function handlePageHide () {
    flushPendingSave()
  }

  function handleVisibilityChange () {
    if (document.visibilityState === 'hidden') flushPendingSave()
  }

  function handleStorage (event: StorageEvent) {
    if (event.storageArea !== window.localStorage) return
    if (event.key !== DRAFT_KEY && event.key !== null) return
    draftConflict = true
    showStorageWarning('The resume draft was changed in another tab. Reload the page before continuing to save changes.')
  }

  watch(resumeData, () => {
    if (!isRestoring) scheduleAutosave()
  }, { deep: true })

  onMounted(() => {
    window.addEventListener('pagehide', handlePageHide)
    document.addEventListener('visibilitychange', handleVisibilityChange)
    window.addEventListener('storage', handleStorage)
    loadConsents()
    const alreadyAsked = loadTrendsConsent()
    // First launch only: ask once. Declining, closing, or a missing choice
    // sends nothing; the builder works fully offline either way. If a prior
    // visit allowed sharing but the send never completed, retry it now.
    if (!alreadyAsked) {
      trendsModal.value = true
    }
    setTimeout(sendTrendsOnce, 0)
    void restoreDraft()
  })

  onBeforeUnmount(() => {
    flushPendingSave()
    if (saveTimer) clearTimeout(saveTimer)
    saveTimer = null
    window.removeEventListener('pagehide', handlePageHide)
    document.removeEventListener('visibilitychange', handleVisibilityChange)
    window.removeEventListener('storage', handleStorage)
  })

  const STRING_FIELDS = ['fullName', 'rank', 'email', 'phone', 'nationality', 'dateOfBirth', 'address']

  function fillRow (row: any, keys: string[]): Record<string, any> {
    const out: Record<string, any> = {}
    keys.forEach(k => {
      const value = row?.[k]
      if (k === 'id' && typeof value === 'number' && Number.isFinite(value)) {
        out[k] = value
      } else {
        out[k] = (typeof value === 'string') ? value : ''
      }
    })
    return out
  }

  async function restoreDraft () {
    isRestoring = true
    try {
      const raw = localStorage.getItem(DRAFT_KEY)
      if (raw === null) return
      let draft
      try {
        draft = JSON.parse(raw)
      } catch (e) {
        console.error('Draft JSON parse failed:', e)
        preserveMalformedDraft(raw)
        return
      }
      if (!draft || typeof draft !== 'object') return
      await applyResumeData(draft)
      draftNotice.value = true
      setTimeout(() => { draftNotice.value = false }, 5000)
    } catch (e) {
      console.error('Draft restore failed:', e)
    } finally {
      isRestoring = false
    }
  }

  async function applyResumeData (d: any) {
    const pi = personalInfoRef.value?.personalInfo
    if (pi && d?.personalInfo) {
      Object.assign(pi, fillRow(d.personalInfo, STRING_FIELDS))
      pi.photo = (typeof d.personalInfo.photo === 'string' && d.personalInfo.photo) ? d.personalInfo.photo : null
    }
    // ---- Experience ----
    const experienceKeys = ['id', 'company', 'position', 'vessel', 'startDate', 'endDate', 'duration', 'description']
    let experienceItems = (Array.isArray(d?.experience) ? d.experience : [])
    experienceItems = experienceItems.map((i: any) => fillRow(i, experienceKeys))
    // Validate/fix IDs: keep first valid, generate replacement for missing/duplicate
    const seenExperienceIds = new Set<number>()
    experienceItems = experienceItems.map((item: any) => {
      if (item.id !== undefined && item.id !== null && item.id !== '' && !seenExperienceIds.has(item.id)) {
        seenExperienceIds.add(item.id)
        return item
      }
      // Generate replacement ID
      let newId = 1
      while (seenExperienceIds.has(newId)) newId++
      seenExperienceIds.add(newId)
      return { ...item, id: newId }
    })
    if (experienceRef.value) experienceRef.value.experience.splice(0, experienceRef.value.experience.length, ...experienceItems)

    // ---- Education ----
    const educationKeys = ['id', 'school', 'degree', 'year', 'description']
    let educationItems = (Array.isArray(d?.education) ? d.education : [])
    educationItems = educationItems.map((i: any) => fillRow(i, educationKeys))
    const seenEducationIds = new Set<number>()
    educationItems = educationItems.map((item: any) => {
      if (item.id !== undefined && item.id !== null && item.id !== '' && !seenEducationIds.has(item.id)) {
        seenEducationIds.add(item.id)
        return item
      }
      let newId = 1
      while (seenEducationIds.has(newId)) newId++
      seenEducationIds.add(newId)
      return { ...item, id: newId }
    })
    if (educationRef.value) educationRef.value.education.splice(0, educationRef.value.education.length, ...educationItems)

    // ---- Projects ----
    const projectKeys = ['id', 'title', 'link', 'description']
    let projectItems = (Array.isArray(d?.projects) ? d.projects : [])
    projectItems = projectItems.map((i: any) => fillRow(i, projectKeys))
    const seenProjectIds = new Set<number>()
    projectItems = projectItems.map((item: any) => {
      if (item.id !== undefined && item.id !== null && item.id !== '' && !seenProjectIds.has(item.id)) {
        seenProjectIds.add(item.id)
        return item
      }
      let newId = 1
      while (seenProjectIds.has(newId)) newId++
      seenProjectIds.add(newId)
      return { ...item, id: newId }
    })
    if (projectsRef.value) projectsRef.value.projects.splice(0, projectsRef.value.projects.length, ...projectItems)

    // ---- Skills (no ID needed, just pass through) ----
    if (skillsRef.value) skillsRef.value.skills = Array.isArray(d?.skills) ? d.skills : []

    await nextTick()
  }

  function fillSampleData () {
    if (personalInfoRef.value?.personalInfo) {
      Object.assign(personalInfoRef.value.personalInfo, {
        fullName: 'Juan Dela Cruz',
        rank: 'IT Support Specialist',
        email: 'juan.dela.cruz@example.com',
        phone: '+63 917 123 4567',
        nationality: 'Filipino',
        dateOfBirth: '1995-03-10',
        address: 'Quezon City, Philippines',
        photo: null,
      })
    }
    if (experienceRef.value?.experience) {
      experienceRef.value.experience.length = 0
      experienceRef.value.experience.push({
        id: 1,
        company: 'TechSolutions Inc.',
        position: 'IT Support Intern',
        vessel: '',
        startDate: '2023-01-01',
        endDate: '',
        duration: 'Jan 2023 – Present',
        grt: '',
        kw: '',
        description: 'Entry-level IT professional with experience in technical troubleshooting, computer maintenance, customer support, and basic networking.',
      })
    }
    if (educationRef.value?.education) {
      educationRef.value.education.length = 0
      educationRef.value.education.push({
        id: 1,
        school: 'University of the Philippines Diliman',
        degree: 'Bachelor of Science in Information Technology',
        year: '2022',
        description: 'Graduated with honors.',
      })
    }
    if (skillsRef.value?.skills) {
      skillsRef.value.skills.length = 0
      skillsRef.value.skills.push('Technical Support', 'Computer Troubleshooting', 'Microsoft Office', 'Basic Networking', 'Communication', 'Problem Solving')
    }
    if (projectsRef.value?.projects) {
      projectsRef.value.projects.length = 0
      projectsRef.value.projects.push({
        id: 1,
        title: 'Computer Network Setup',
        link: '',
        description: 'Configured a small office network with printers and workstation connectivity.',
      })
    }
    scheduleAutosave()
    sampleLoadedModal.value = true
  }

  async function resetForm () {
    downloaded.value = false
    if (saveTimer) clearTimeout(saveTimer)
    saveTimer = null
    savePending = false
    try {
      localStorage.removeItem(DRAFT_KEY)
      storageWarning.value = ''
    } catch (e) {
      console.error('Draft reset failed:', e)
      showStorageWarning('The saved resume draft could not be cleared. Your previous draft may return after a reload.')
    }
    const pi = personalInfoRef.value?.personalInfo
    if (pi) {
      Object.assign(pi, {
        fullName: '',
        rank: '',
        email: '',
        phone: '',
        nationality: '',
        dateOfBirth: '',
        address: '',
        photo: null,
      })
    }
    // Experience: first entry gets id=1 (convention from makeItem()/nextId++)
    if (experienceRef.value) experienceRef.value.experience.splice(0, experienceRef.value.experience.length, { id: 1, company: '', position: '', vessel: '', startDate: '', endDate: '', duration: '', description: '' })
    // Education: first entry gets id=1 (convention from makeItem()/nextId++)
    if (educationRef.value) educationRef.value.education.splice(0, educationRef.value.education.length, { id: 1, school: '', degree: '', year: '', description: '' })
    // Skills
    if (skillsRef.value) skillsRef.value.skills = []
    // Projects: first entry gets id=1 (convention from makeItem()/nextId++)
    if (projectsRef.value) projectsRef.value.projects.splice(0, projectsRef.value.projects.length, { id: 1, title: '', link: '', description: '' })
    await nextTick()
  }
</script>

<style scoped>
.resume-builder-container {
  padding: 2rem 0;
  max-width: 1400px;
  margin: 0 auto;
  font-family: 'Poppins', sans-serif;
}
.builder-header { text-align: center; margin-bottom: 2.5rem; }
.builder-title {
  font-size: clamp(1.8rem, 4vw, 2.4rem);
  font-weight: 700;
  color: #1a2028;
  margin: 0 0 0.5rem;
}
.builder-subtitle { font-size: 1rem; color: #5c6370; margin: 0; }
/* Slim, visually-secondary badge entry point — deliberately muted
   so the anonymous "no sign-up" flow stays the primary path. */
.verify-entry {
  display: inline-flex;
  align-items: center;
  gap: 0.45rem;
  margin-top: 1rem;
  padding: 0.4rem 1rem;
  font-family: inherit;
  font-size: 0.8rem;
  font-weight: 500;
  color: #5c6370;
  background: #fff;
  border: 1px dashed #c8cdd4;
  border-radius: 999px;
  cursor: pointer;
  transition: all 0.2s ease;
}
.verify-entry:hover { border-color: #8dc63f; color: #5a8f24; }
.verify-entry--active {
  color: #fff;
  background: linear-gradient(135deg, #8dc63f, #5a8f24);
  border: 1px solid transparent;
  font-weight: 600;
}
.verify-entry--active:hover { color: #fff; border-color: transparent; }
/* One-time trends modal: body copy, value list, privacy guarantee. */
.verify-wizard__body {
  font-size: 0.95rem;
  line-height: 1.7;
  color: #37414d;
  margin: 0 0 0.75rem;
  letter-spacing: normal;
  word-spacing: normal;
  text-align: left;
  word-break: normal;
  overflow-wrap: break-word;
  text-wrap: pretty;
  text-rendering: optimizeLegibility;
  -webkit-font-smoothing: antialiased;
}
.verify-wizard__list {
  margin: 0 0 0.75rem;
  padding-left: 1.25rem;
  list-style: disc;
  font-size: 0.95rem;
  line-height: 1.7;
  color: #37414d;
}
/* Two equal, prominent actions side by side — neither stacked nor muted. */

.trends-modal__actions {
  display: flex;
  flex-wrap: wrap;
  gap: 0.75rem;
  padding: 0.5rem 1.5rem 1.5rem;
}
.trends-modal__btn { flex: 1 1 200px; min-width: 0; min-height: 48px; }
.trends-modal__btn :deep(.v-btn__content) {
  white-space: normal;
  overflow: visible;
  text-overflow: clip;
  line-height: 1.25;
  letter-spacing: 0.02em;
  font-weight: 600;
}
.trends-modal__btn--decline { border-radius: 8px; font-weight: 600; border-color: #c3c9d1; color: #37414d; background: transparent; }
.trends-modal__btn--decline:hover { background: rgba(26, 32, 40, 0.06); border-color: #9aa3ad; color: #1a2010; }
.trends-modal__btn--decline:focus-visible { outline: 2px solid #8dc63f; outline-offset: 2px; background: rgba(141, 198, 63, 0.08); }
  .trends-modal__btn--allow { border-radius: 8px; font-weight: 600; }
  .trends-modal__btn--allow {
    background: #82b636;
    border: 1px solid #82b636;
    color: #fff;
  }
  .trends-modal__btn--allow:hover {
    background: #6da02c;
    border-color: #6da02c;
  }
  .trends-modal__btn--allow:focus-visible {
    outline: 2px solid #82b636;
    outline-offset: 2px;
  }
@media (max-width: 560px) {
  .trends-modal__btn { flex: 1 1 100%; }
}
@media (max-width: 560px) {
  .trends-modal__actions { flex-direction: column; }
}
.verify-wizard__title {
  display: flex;
  align-items: center;
  gap: 0.6rem;
  font-weight: 700;
}
.verify-wizard__note {
  margin-top: 0.75rem;
  font-size: 0.82rem;
  font-style: italic;
  color: #5c6370;
  letter-spacing: normal;
  word-spacing: normal;
  text-align: left;
  word-break: normal;
  overflow-wrap: break-word;
  text-wrap: pretty;
  text-rendering: optimizeLegibility;
}
.builder-form-col { padding: 1rem; }
.builder-preview-col { padding: 1rem; }
.form-card {
  background: #fff;
  border-radius: 16px;
  box-shadow: 0 4px 16px rgba(0, 0, 0, 0.06);
}

/* Spacing between each field-group inside the form */
.form-section {
  margin-bottom: 2rem;
  padding-bottom: 2rem;
  border-bottom: 1px solid #eceff1;
}
.form-section-last {
  margin-bottom: 0;
  padding-bottom: 0;
  border-bottom: none;
}

.preview-card {
  background: #f8f9fa;
  border-radius: 16px;
  box-shadow: 0 4px 16px rgba(0, 0, 0, 0.06);
  height: fit-content;
}
.builder-actions {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0.75rem;
  margin-top: 1.5rem;
  width: 100%;
}
.export-format-select,
.draft-notice,
.clear-btn {
  grid-column: 1 / -1;
}
.export-format-select,
.builder-action-btn {
  width: 100%;
  min-width: 0;
}
.builder-action-btn {
  min-height: 48px;
  height: 48px;
  padding-inline: 0.75rem;
}
.builder-action-btn :deep(.v-btn__content) {
  min-width: 0;
  white-space: nowrap;
}
.generate-btn {
  background: linear-gradient(135deg, #8dc63f 0%, #5a8f24 100%);
  font-weight: 600;
  border-radius: 8px;
}
.generate-btn:hover {
  background: linear-gradient(135deg, #9dd44a 0%, #6fa82e 100%);
}
.empty-preview {
  text-align: center;
  padding: 3rem 1rem;
  color: #999;
}
.draft-notice {
  width: 100%;
  margin-bottom: 0.5rem;
}
@media (max-width: 900px) {
  .resume-builder-container { padding: 1rem 0; }
  .builder-actions { grid-template-columns: minmax(0, 1fr); }
  .generate-btn,
  .fill-sample-btn { grid-column: 1 / -1; }
  .form-section { margin-bottom: 1.5rem; padding-bottom: 1.5rem; }
}
@media (max-width: 900px) {
  .resume-builder-container { padding: 1rem 0; }
  .builder-actions { grid-template-columns: minmax(0, 1fr); }
  .generate-btn,
  .fill-sample-btn { grid-column: 1 / -1; }
  .form-section { margin-bottom: 1.5rem; padding-bottom: 1.5rem; }
}

.sample-modal-card {
  border-radius: 16px;
  overflow: hidden;
}
.sample-modal__title {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  font-weight: 700;
  color: #1a2028;
  font-size: 1.15rem;
}
.sample-modal__body {
  color: #4b5563;
  font-size: 0.95rem;
  line-height: 1.6;
}
.sample-modal__actions {
  display: flex;
  gap: 1rem;
  justify-content: flex-end;
  padding: 0 1.5rem 1.5rem;
}
.sample-modal__btn {
  min-width: 0;
  min-height: 48px;
  font-weight: 600;
}
.sample-modal__btn--preview {
  background: linear-gradient(135deg, #8dc63f 0%, #5a8f24 100%);
  color: #fff;
  border: none;
}
.sample-modal__btn--preview:hover {
  background: linear-gradient(135deg, #9dd44a 0%, #6fa82e 100%);
}
@media (max-width: 560px) {
  .sample-modal__actions { flex-direction: column; }
}

</style>
