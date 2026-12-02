<template>
  <figure style="margin: 0">
    <svg
      :viewBox="`0 0 ${W} ${H}`"
      class="ra-chart"
      role="img"
      :aria-label="ariaLabel"
    >
      <g v-for="(tick, i) in ticks" :key="i">
        <line
          :x1="PAD_L"
          :x2="W - 8"
          :y1="y(tick)"
          :y2="y(tick)"
          stroke="var(--ra-line)"
        />
        <text
          :x="PAD_L - 8"
          :y="y(tick) + 4"
          font-size="11"
          fill="var(--ra-muted)"
          text-anchor="end"
        >{{ compact(tick) }}</text>
      </g>
      <g v-for="(row, i) in rows" :key="row.label">
        <rect
          v-for="(serie, s) in seriesList"
          :key="serie.key"
          :x="groupX(i) + s * (barW + 3)"
          :y="y(row[serie.key] || 0)"
          :width="barW"
          :height="Math.max(0, y(0) - y(row[serie.key] || 0))"
          rx="4"
          :fill="serie.color"
        />
        <text
          :x="groupX(i) + groupW / 2"
          :y="H - 6"
          font-size="12"
          fill="var(--ra-muted)"
          text-anchor="middle"
        >{{ row.label }}</text>
      </g>
    </svg>
    <figcaption class="ra-sm" style="display: flex; gap: 16px; margin-top: 8px; flex-wrap: wrap">
      <span v-for="serie in seriesList" :key="serie.key" style="display: inline-flex; align-items: center; gap: 6px">
        <i :style="{ width: '10px', height: '10px', borderRadius: '3px', background: serie.color, display: 'inline-block' }" />{{ serie.label }}
      </span>
    </figcaption>
  </figure>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
  rows: { type: Array, required: true },
  series: { type: Array, required: true }, // [{ key, label, color }]
  ariaLabel: { type: String, default: 'Bar chart' },
});

const W = 560;
const H = 200;
const PAD_L = 48;
const PAD_T = 10;
const PAD_B = 26;

const seriesList = computed(() => props.series);
const max = computed(() => {
  const values = props.rows.flatMap((row) => props.series.map((s) => Number(row[s.key]) || 0));
  const top = Math.max(1, ...values);
  const magnitude = 10 ** Math.floor(Math.log10(top));
  return Math.ceil(top / magnitude) * magnitude;
});
const ticks = computed(() => [0, max.value / 2, max.value]);
const groupW = computed(() => (W - PAD_L - 8) / Math.max(1, props.rows.length));
const barW = computed(() => Math.max(6, Math.min(26, (groupW.value - 16) / props.series.length - 3)));

function y(value) {
  return PAD_T + (H - PAD_T - PAD_B) * (1 - value / max.value);
}

function groupX(i) {
  const inner = props.series.length * (barW.value + 3) - 3;
  return PAD_L + i * groupW.value + (groupW.value - inner) / 2;
}

function compact(value) {
  if (value >= 1_000_000) return `${(value / 1_000_000).toFixed(value % 1_000_000 ? 1 : 0)}M`;
  if (value >= 1000) return `${Math.round(value / 1000)}k`;
  return String(Math.round(value));
}
</script>
