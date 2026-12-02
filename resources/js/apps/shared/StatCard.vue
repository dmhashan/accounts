<template>
  <div class="ra-card">
    <div class="ra-stat-label">
      {{ label }}
    </div>
    <div v-if="loading" class="ra-skeleton" style="height: 28px; margin-top: 6px" />
    <div v-else class="ra-stat-value" :style="tone ? { color: tone } : null">
      {{ value }}
    </div>
    <div v-if="note" class="ra-stat-note">
      {{ note }}
    </div>
  </div>
</template>

<script setup>
defineProps({
  label: { type: String, required: true },
  value: { type: [String, Number], default: '—' },
  note: { type: String, default: '' },
  tone: { type: String, default: '' },
  loading: { type: Boolean, default: false },
});
</script>
