<template>
  <div
    class="v2-bars"
    role="img"
    :aria-label="label"
    :style="`height:${height + 24}px`"
  >
    <div v-for="(row, index) in rows" :key="index">
      <i :style="`height:${barHeight(row.value)}px`" />
      <small>{{ row.label }}</small>
    </div>
  </div>
</template>

<script setup>
// Simple bar chart from the v2 design: the last bar in the accent colour.
import { computed } from 'vue';

const props = defineProps({
  rows: { type: Array, default: () => [] },
  height: { type: Number, default: 140 },
  label: { type: String, default: 'Chart' },
});

const max = computed(() => Math.max(1, ...props.rows.map((row) => Number(row.value) || 0)));
function barHeight(value) {
  return Math.max(4, Math.round(((Number(value) || 0) / max.value) * props.height));
}
</script>
