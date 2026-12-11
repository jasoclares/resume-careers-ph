<template>
  <section class="stats-section">
    <div aria-hidden="true" class="stats-grain" />
    <div class="stats-inner">
      <div
        v-for="(stat, i) in stats"
        :key="i"
        class="stat-item"
      >
        <div aria-hidden="true" class="stat-item__icon">
          <i :class="stat.icon" />
        </div>
        <div class="stat-item__value">{{ stat.value }}</div>
        <div class="stat-item__label">{{ stat.label }}</div>
      </div>
    </div>
  </section>
</template>

<script>
  export default {
    name: 'StatsSection',
    data () {
      return {
        stats: [
          {
            icon: 'fas fa-file-alt',
            value: 'Free',
            label: 'No Cost',
          },
          {
            icon: 'fas fa-globe',
            value: 'Browser',
            label: 'No App Needed',
          },
          {
            icon: 'fas fa-user-shield',
            value: 'Private',
            label: 'Local Draft',
          },
          {
            icon: 'fas fa-bolt',
            value: 'Fast',
            label: 'Start Instantly',
          },
          {
            icon: 'fas fa-heart',
            value: 'Filipino',
            label: 'For Job Seekers',
          },
        ],
      }
    },
  }
</script>

<style scoped>
* { box-sizing: border-box; }

.stats-section {
  position: relative;
  overflow: hidden;
  background: #1a2010;
  font-family: 'Poppins', sans-serif;
}

.stats-grain {
  position: absolute;
  inset: -50%;
  width: 200%;
  height: 200%;
  background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 256 256' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.85' numOctaves='4' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)' opacity='1'/%3E%3C/svg%3E");
  opacity: 0.04;
  pointer-events: none;
  z-index: 0;
}

.stats-inner {
  position: relative;
  z-index: 1;
  max-width: 1100px;
  margin: 0 auto;
  display: grid;
  grid-template-columns: repeat(5, 1fr);
  padding: 0 1.5rem;
}

.stat-item + .stat-item {
  border-left: 1px solid rgba(255, 255, 255, 0.07);
}

.stat-item {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 0.35rem;
  padding: 2.25rem 1rem;
  text-align: center;
  transition: background 0.25s ease;
  cursor: default;
}

.stat-item:hover {
  background: rgba(141, 198, 63, 0.06);
}

.stat-item__icon {
  width: 36px;
  height: 36px;
  border-radius: 10px;
  background: rgba(141, 198, 63, 0.12);
  color: #8dc63f;
  font-size: 0.85rem;
  display: flex;
  align-items: center;
  justify-content: center;
  margin-bottom: 0.25rem;
  transition: transform 0.28s cubic-bezier(0.34, 1.56, 0.64, 1), background 0.25s ease;
}

.stat-item:hover .stat-item__icon {
  transform: scale(1.15) rotate(-5deg);
  background: rgba(141, 198, 63, 0.22);
}

.stat-item__value {
  font-size: clamp(1.5rem, 3vw, 2rem);
  font-weight: 800;
  color: #fff;
  line-height: 1;
  letter-spacing: -0.02em;
}

.stat-item__label {
  font-size: 0.68rem;
  font-weight: 500;
  color: rgba(255, 255, 255, 0.42);
  text-transform: uppercase;
  letter-spacing: 0.12em;
  line-height: 1.3;
}

/* ── Responsive ───────────────────────────────────────── */
@media (max-width: 900px) {
  .stats-inner {
    grid-template-columns: repeat(3, 1fr);
  }

  .stat-item:nth-child(4) {
    border-left: none;
  }
}

@media (max-width: 600px) {
  .stats-inner {
    grid-template-columns: repeat(2, 1fr);
    padding: 0 1rem;
  }

  /* reset all then set only right-column items */
  .stat-item + .stat-item { border-left: none; }
  .stat-item:nth-child(even) {
    border-left: 1px solid rgba(255, 255, 255, 0.07);
  }

  .stat-item {
    padding: 1.75rem 0.75rem;
  }

  /* 5th item spans full width when odd */
  .stat-item:last-child:nth-child(odd) {
    grid-column: 1 / -1;
    border-left: none;
    border-top: 1px solid rgba(255, 255, 255, 0.07);
  }
}
</style>
