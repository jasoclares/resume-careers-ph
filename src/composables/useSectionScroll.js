/**
 * Shared helpers for GlobalHeader / GlobalFooter so the landing-page section
 * links work from any page.
 *
 * If the target section isn't on the current page, the page navigates to the
 * landing page with a clean URL (`/`) and then smooth-scrolls to the section
 * as soon as it has rendered — no hashes in the address bar.
 */

// Smooth-scrolls to a section id if it exists on the current page.
// Returns true when found and scrolled, false otherwise.
export function scrollToSection (id) {
  const el = document.getElementById(id)
  if (!el) return false

  const headerHeight = document.querySelector('.site-header')?.offsetHeight || 72
  const top = el.getBoundingClientRect().top + window.scrollY - headerHeight
  window.scrollTo({ top, behavior: 'smooth' })
  return true
}

/**
 * Scrolls to `id` on the current page, or — when the section only exists on
 * the landing page — navigates to `/` (clean URL) and scrolls once rendered.
 */
export function goToSectionThenScroll (id, router) {
  if (scrollToSection(id)) return

  router.push({ path: '/' })

  // Poll briefly for the lazy-loaded landing page to render, then scroll.
  let attempts = 0
  const maxAttempts = 60 // ~3s
  const tick = () => {
    if (scrollToSection(id) || ++attempts >= maxAttempts) return
    setTimeout(tick, 50)
  }
  setTimeout(tick, 50)
}
