<template>
  <component
    :is="to ? 'RouterLink' : 'div'"
    :to="to || undefined"
    class="v2-card v2-stat"
    :style="to ? 'text-decoration: none; color: inherit' : ''"
  >
    <span class="v2-stat-label">
      <span v-if="icon" class="v2-stat-chip"><component :is="icon" :size="16" aria-hidden="true" /></span>
      {{ label }}
    </span>
    <span v-if="loading" class="v2-skeleton" style="height: 30px; width: 70%" />
    <strong v-else class="v2-stat-value v2-num">{{ value }}</strong>
    <small v-if="note && !loading" class="v2-stat-note" :class="tone">{{ note }}</small>
  </component>
</template>

<script setup>
// Stat card from the v2 design: small icon chip beside the label, a 26px value
// and a short note coloured by tone (ok, warn, bad).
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
