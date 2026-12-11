<template>
  <v-card class="mb-4">
    <v-card-title class="section-title">
      Skills
      <v-chip v-if="skills.length" color="primary" size="x-small" variant="tonal">{{ skills.length }}</v-chip>
    </v-card-title>

    <v-card-text>
      <v-combobox
        v-model="skills"
        chips
        closable-chips
        density="compact"
        hide-selected
        label="Add a skill and press Enter"
        multiple
        placeholder="Communication, Leadership, Microsoft Excel, Project Management…"
        variant="outlined"
      >
        <template #chip="{ props: chipProps, item }">
          <v-chip
            v-bind="chipProps"
            color="primary"
            size="small"
            variant="tonal"
          >
            {{ item.title }}
          </v-chip>
        </template>
      </v-combobox>

      <p class="hint">Press Enter or comma after each skill. Drag-free, no formatting needed.</p>
    </v-card-text>
  </v-card>
</template>

<script setup lang="ts">
  import { ref, watch } from 'vue'

  const skills = ref<string[]>([])

  // Keep entries trimmed and free of accidental duplicates/blank tags.
  watch(skills, value => {
    const cleaned = [...new Set(value.map(s => s.trim()).filter(Boolean))]
    if (JSON.stringify(cleaned) !== JSON.stringify(value)) {
      skills.value = cleaned
    }
  })

  defineExpose({ skills })
</script>

<style scoped>
.section-title {
  display: flex;
  align-items: center;
  gap: 0.6rem;
}
.hint {
  font-size: 0.78rem;
  color: #8a8f98;
  margin: 0.4rem 0 0;
}
</style>
