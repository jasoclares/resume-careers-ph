<template>
  <v-card class="mb-4">
    <v-card-title class="section-title">
      Work Experience
      <v-chip v-if="items.length" color="primary" size="x-small" variant="tonal">{{ items.length }}</v-chip>
    </v-card-title>

    <v-card-text>
      <p v-if="!items.length" class="empty-state">
        No experience added yet. Start with your most recent posting.
      </p>

      <TransitionGroup name="entry" tag="div">
        <div
          v-for="(item, index) in items"
          :key="item.id"
          class="entry-card"
        >
          <div class="entry-card__head">
            <span class="entry-card__index">{{ index + 1 }}</span>
            <v-btn
              aria-label="Remove experience entry"
              color="error"
              density="comfortable"
              icon="fas fa-trash"
              size="x-small"
              variant="text"
              @click="removeItem(index)"
            />
          </div>

          <div class="experience-grid">
            <div class="experience-field experience-field--company">
              <v-text-field
                v-model="item.company"
                autocomplete="organization"
                density="compact"
                label="Company / Employer"
                variant="outlined"
              />
            </div>
            <div class="experience-field experience-field--position">
              <v-text-field
                v-model="item.position"
                autocomplete="organization-title"
                density="compact"
                label="Job Title"
                variant="outlined"
              />
            </div>
            <div class="experience-field experience-field--location">
              <v-text-field
                v-model="item.vessel"
                autocomplete="off"
                density="compact"
                label="Company Office Location"
                variant="outlined"
              />
            </div>
            <div class="experience-field experience-field--start">
              <v-text-field
                v-model="item.startDate"
                autocomplete="off"
                density="compact"
                label="From"
                type="date"
                variant="outlined"
              />
            </div>
            <div class="experience-field experience-field--end">
              <v-text-field
                v-model="item.endDate"
                autocomplete="off"
                density="compact"
                label="To"
                type="date"
                variant="outlined"
              />
            </div>
            <div class="experience-field experience-field--description">
              <v-textarea
                v-model="item.description"
                autocomplete="off"
                density="compact"
                label="Description / Duties"
                rows="5"
                auto-grow
                variant="outlined"
              />
            </div>
          </div>
        </div>
      </TransitionGroup>

      <v-btn
        color="primary"
        prepend-icon="fas fa-plus"
        size="small"
        variant="tonal"
        @click="addItem"
      >
        Add Experience
      </v-btn>
    </v-card-text>
  </v-card>
</template>

<script setup lang="ts">
  import { ref, watch } from 'vue'

  let nextId = 1
  const makeItem = () => ({ id: nextId++, company: '', position: '', vessel: '', startDate: '', endDate: '', duration: '', description: '' })

  const items = ref([makeItem()])

  const addItem = () => {
    // Find next available ID: max existing + 1, or 1 if array empty
    const newId = items.value.length > 0
      ? Math.max(...items.value.map(e => e.id), 0) + 1
      : 1
    items.value.push({ id: newId, company: '', position: '', vessel: '', startDate: '', endDate: '', duration: '', description: '' })
  }

  const removeItem = (index: number) => {
    items.value.splice(index, 1)
  }

  const formatDate = (value: string) => {
    if (!value) return ''
    const [year, month] = value.split('-')
    const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec']
    const monthIndex = Number(month) - 1
    return monthIndex >= 0 && monthIndex < 12 ? `${months[monthIndex]} ${year}` : value
  }

  watch(items, (entries) => {
    entries.forEach((item: any) => {
      if (!item.startDate && !item.endDate) return
      const start = formatDate(item.startDate)
      const end = item.endDate ? formatDate(item.endDate) : 'Present'
      const duration = start ? `${start} – ${end}` : end
      if (item.duration !== duration) item.duration = duration
    })
  }, { deep: true })

  defineExpose({ experience: items })
</script>

<style scoped>
.section-title {
  display: flex;
  align-items: center;
  gap: 0.6rem;
}
.empty-state {
  font-size: 0.85rem;
  color: #8a8f98;
  background: #f5f6f8;
  border: 1px dashed #dcdfe4;
  border-radius: 8px;
  padding: 0.85rem 1rem;
  margin: 0 0 1rem;
}
.entry-card {
  border: 1px solid #e8eaed;
  border-radius: 10px;
  padding: 0.85rem 1rem 0.25rem;
  margin-bottom: 0.85rem;
  background: #fff;
  container-type: inline-size;
}
.experience-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0.25rem 0.75rem;
}
.experience-field { min-width: 0; }
.experience-field--location,
.experience-field--description { grid-column: 1 / -1; }
.experience-field :deep(.v-field),
.experience-field :deep(.v-input) { min-width: 0; width: 100%; }
.experience-field :deep(.v-field__input) {
  min-width: 0;
  width: 100%;
}
.experience-field :deep(input[type='date']) {
  min-width: 0;
  width: 100%;
}
@container (max-width: 520px) {
  .experience-grid {
    grid-template-columns: minmax(0, 1fr);
  }
  .experience-field--company,
  .experience-field--position,
  .experience-field--location,
  .experience-field--start,
  .experience-field--end,
  .experience-field--description {
    grid-column: 1;
  }
  .experience-field--start,
  .experience-field--end {
    width: 100%;
  }
}
.entry-card__head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 0.4rem;
}
.entry-card__index {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 20px;
  height: 20px;
  border-radius: 50%;
  background: rgba(141, 198, 63, 0.15);
  color: #5a8f24;
  font-size: 0.7rem;
  font-weight: 700;
}
.entry-enter-active,
.entry-leave-active { transition: all 0.2s ease; }
.entry-enter-from,
.entry-leave-to { opacity: 0; transform: translateY(-6px); }
</style>
