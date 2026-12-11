<template>
  <v-card class="mb-4">
    <v-card-title class="section-title">
      Personal Information
    </v-card-title>

    <v-card-text>
      <p class="section-label">Identity</p>
      <v-row dense>
        <v-col cols="12" sm="6">
          <v-text-field
            v-model="form.fullName"
            autocomplete="name"
            density="compact"
            label="Full Name"
            placeholder="Juan Dela Cruz"
            variant="outlined"
          />
        </v-col>
        <v-col cols="12" sm="6">
          <v-text-field
            v-model="form.rank"
            autocomplete="organization-title"
            density="compact"
            label="Desired Job Title"
            placeholder="Software Developer"
            variant="outlined"
          />
        </v-col>
      </v-row>

      <p class="section-label">Contact</p>
      <v-row dense>
        <v-col cols="12" sm="6">
          <v-text-field
            v-model="form.email"
            autocomplete="email"
            density="compact"
            inputmode="email"
            label="Email"
            type="email"
            variant="outlined"
          />
        </v-col>
        <v-col cols="12" sm="6">
          <v-text-field
            v-model="form.phone"
            autocomplete="tel"
            density="compact"
            inputmode="tel"
            label="Phone"
            placeholder="+63 912 345 6789"
            type="tel"
            variant="outlined"
          />
        </v-col>
        <v-col cols="12" sm="6">
          <v-text-field
            v-model="form.nationality"
            autocomplete="country-name"
            density="compact"
            label="Nationality"
            variant="outlined"
          />
        </v-col>
        <v-col cols="12" sm="6">
          <v-text-field
            v-model="form.dateOfBirth"
            density="compact"
            label="Date of Birth"
            type="date"
            variant="outlined"
          />
        </v-col>
        <v-col cols="12">
          <v-text-field
            v-model="form.address"
            autocomplete="street-address"
            density="compact"
            label="Current Address"
            variant="outlined"
          />
        </v-col>
      </v-row>

      <p class="section-label">Photo</p>
      <div class="photo-upload">
        <button
          aria-label="Upload photo"
          class="avatar-picker"
          type="button"
          @click="browseImage"
        >
          <v-img
            v-if="form.photo"
            alt="Profile preview"
            class="avatar-picker__img"
            cover
            :src="form.photo"
          />
          <i v-else aria-hidden="true" class="fas fa-user avatar-picker__placeholder" />
          <span class="avatar-picker__edit">
            <i aria-hidden="true" class="fas fa-camera" />
          </span>
        </button>

        <input
          ref="fileInputRef"
          accept="image/*"
          class="d-none"
          type="file"
          @change="onFileChange"
        >

        <div class="photo-upload__meta">
          <v-btn
            color="primary"
            size="small"
            variant="outlined"
            @click="browseImage"
          >
            {{ form.photo ? 'Change Photo' : 'Upload Photo' }}
          </v-btn>
          <v-btn
            v-if="form.photo"
            class="ml-2"
            color="error"
            size="small"
            variant="text"
            @click="removePhoto"
          >
            Remove
          </v-btn>
          <p class="photo-upload__hint">JPG or PNG, shown as a circular thumbnail on your resume.</p>
        </div>
      </div>
    </v-card-text>
  </v-card>
</template>

<script setup lang="ts">
  import { reactive, ref } from 'vue'

  // Personal info is collected for the resume itself but stays 100% local:
  // it lives in this component + the localStorage draft and is NEVER sent to
  // any server or database. Only anonymous, NON-PERSONAL data ever leaves
  // (see consentCopy.ts for the exact wording shown to the user).
  const form = reactive({
    fullName: '',
    rank: '',
    email: '',
    phone: '',
    nationality: '',
    dateOfBirth: '',
    address: '',
    photo: null as string | null,
  })

  defineExpose({ personalInfo: form })

  const fileInputRef = ref<HTMLInputElement | null>(null)

  const browseImage = () => {
    fileInputRef.value?.click()
  }

  const removePhoto = () => {
    form.photo = null
    if (fileInputRef.value) fileInputRef.value.value = ''
  }

  const onFileChange = (e: Event) => {
    const target = e.target as HTMLInputElement
    const file = target?.files?.[0]
    if (!file) return

    const reader = new FileReader()
    reader.onload = () => {
      const dataUrl = reader.result as string
      downscalePhoto(dataUrl).then(url => { form.photo = url }).catch(() => { form.photo = dataUrl })
    }
    reader.readAsDataURL(file)
  }

  // Keep stored photos small so the autosaved draft never overflows
  // localStorage (a raw phone photo can be several MB as a data URL, which
  // would silently break autosave). The preview/PDF render at ~100-200px.
  function downscalePhoto (dataUrl: string, maxSize = 512): Promise<string> {
    return new Promise((resolve, reject) => {
      const img = new Image()
      img.onload = () => {
        const scale = Math.min(1, maxSize / Math.max(img.width, img.height))
        if (scale === 1) { resolve(dataUrl); return }
        const canvas = document.createElement('canvas')
        canvas.width = Math.round(img.width * scale)
        canvas.height = Math.round(img.height * scale)
        const ctx = canvas.getContext('2d')
        if (!ctx) { reject(new Error('no 2d context')); return }
        ctx.fillStyle = '#ffffff'
        ctx.fillRect(0, 0, canvas.width, canvas.height)
        ctx.drawImage(img, 0, 0, canvas.width, canvas.height)
        resolve(canvas.toDataURL('image/jpeg', 0.85))
      }
      img.onerror = () => reject(new Error('image load failed'))
      img.src = dataUrl
    })
  }
</script>

<style scoped>
.section-title {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.75rem;
  flex-wrap: wrap;
}
.privacy-chip {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  font-size: 0.72rem;
  font-weight: 600;
  letter-spacing: 0.2px;
  color: #5a8f24;
  background: rgba(141, 198, 63, 0.12);
  padding: 0.25rem 0.6rem;
  border-radius: 999px;
}
.privacy-chip .fas { font-size: 0.68rem; }

.section-label {
  font-size: 0.72rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.5px;
  color: #8a8f98;
  margin: 0 0 0.5rem;
}
.section-label:not(:first-child) { margin-top: 1.25rem; }

.photo-upload {
  display: flex;
  align-items: center;
  gap: 1.25rem;
}
.avatar-picker {
  position: relative;
  width: 72px;
  height: 72px;
  min-width: 72px;
  border-radius: 50%;
  border: 2px dashed #c7ccd4;
  background: #f5f6f8;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  overflow: hidden;
  padding: 0;
}
.avatar-picker:hover { border-color: #8dc63f; }
.avatar-picker__img { width: 100%; height: 100%; }
.avatar-picker__placeholder { font-size: 1.6rem; color: #b0b5bd; }
.avatar-picker__edit {
  position: absolute;
  bottom: -1px;
  right: -1px;
  width: 22px;
  height: 22px;
  border-radius: 50%;
  background: #5a8f24;
  color: #fff;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 0.6rem;
  border: 2px solid #fff;
}
.photo-upload__meta { display: flex; flex-wrap: wrap; align-items: center; }
.photo-upload__hint {
  flex-basis: 100%;
  margin: 0.5rem 0 0;
  font-size: 0.78rem;
  color: #8a8f98;
}
</style>
