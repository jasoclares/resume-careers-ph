// Utilities
import { defineStore } from 'pinia'

export const useAppStore = defineStore('app', {
  state: () => ({
    // Incremented each time a section should be highlighted (e.g. when the
    // "See How It Works" button on the hero triggers a scroll to #get-started).
    getStartedHighlight: 0,
  }),
  actions: {
    /**
     * Increment the counter so the GetStartedSection can react to a *new*
     * highlight request even when pressed repeatedly.
     */
    highlightGetStarted () {
      this.getStartedHighlight++
    },
  },
})
