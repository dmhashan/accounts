<template>
  <div class="v2-card v2-stat">
    <div class="v2-stat-label">
      {{ label }}
    </div>
    <div v-if="loading" class="v2-skeleton" style="height: 28px; margin-top: 6px" />
    <div v-else class="v2-stat-value" :style="tone ? { color: tone } : null">
      {{ value }}
    </div>
    <div v-if="note" class="v2-stat-note">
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
