<template>
  <component
    :is="to ? 'RouterLink' : 'div'"
    :to="to || undefined"
    class="v2-card v2-stat"
    :style="to ? 'text-decoration: none; color: inherit' : ''"
  >
    <span v-if="icon" class="v2-stat-icon" :class="tone"><component :is="icon" :size="18" aria-hidden="true" /></span>
    <span class="v2-stat-label">{{ label }}</span>
    <span v-if="loading" class="v2-skeleton" style="height: 30px; width: 70%" />
    <span v-else class="v2-stat-value">{{ value }}</span>
    <span v-if="note && !loading" class="v2-stat-note">{{ note }}</span>
  </component>
</template>

<script setup>
// Stat tile from the v2 design: icon chip, label, big value and a short note.
defineProps({
  label: { type: String, required: true },
  value: { type: [String, Number], default: '—' },
  note: { type: String, default: '' },
  icon: { type: [Object, Function], default: null },
  tone: { type: String, default: '' },
  to: { type: [String, Object], default: null },
  loading: { type: Boolean, default: false },
});
</script>
