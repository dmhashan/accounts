<template>
  <svg
    :viewBox="`0 0 ${W} ${H}`"
    class="v2-chart"
    role="img"
    :aria-label="ariaLabel"
  >
    <g v-for="(tick, i) in ticks" :key="i">
      <line
        :x1="PAD_L"
        :x2="W - 10"
        :y1="y(tick)"
        :y2="y(tick)"
        stroke="var(--v2-line)"
      />
      <text
        :x="PAD_L - 8"
        :y="y(tick) + 4"
        font-size="11"
        fill="var(--v2-muted)"
        text-anchor="end"
      >{{ round(tick) }}</text>
    </g>
    <path
      v-if="points.length > 1"
      :d="areaPath"
      fill="var(--v2-accent)"
      opacity="0.08"
    />
    <path
      v-if="points.length > 1"
      :d="linePath"
      fill="none"
      stroke="var(--v2-accent)"
      stroke-width="3"
      stroke-linejoin="round"
      stroke-linecap="round"
    />
    <g v-for="(point, i) in points" :key="i">
      <circle
        :cx="point.x"
        :cy="point.y"
        :r="i === points.length - 1 ? 6 : 4.5"
        :fill="i === points.length - 1 ? 'var(--v2-accent)' : 'var(--v2-card)'"
        stroke="var(--v2-accent)"
        stroke-width="2.5"
      />
      <text
        v-if="showLabel(i)"
        :x="point.x"
        :y="H - 6"
        font-size="11"
        fill="var(--v2-muted)"
        text-anchor="middle"
      >{{ point.label }}</text>
    </g>
  </svg>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
  values: { type: Array, required: true }, // [{ label, value }] oldest first
  ariaLabel: { type: String, default: 'Line chart' },
});

const W = 640;
const H = 200;
const PAD_L = 44;
const PAD_T = 14;
const PAD_B = 26;

const range = computed(() => {
  const nums = props.values.map((v) => Number(v.value)).filter((n) => !Number.isNaN(n));
  if (!nums.length) return { min: 0, max: 1 };
  let min = Math.min(...nums);
  let max = Math.max(...nums);
  if (min === max) { min -= 1; max += 1; }
  const pad = (max - min) * 0.15;
  return { min: Math.floor(min - pad), max: Math.ceil(max + pad) };
});
const ticks = computed(() => [range.value.min, (range.value.min + range.value.max) / 2, range.value.max]);

function y(value) {
  const { min, max } = range.value;
  return PAD_T + (H - PAD_T - PAD_B) * (1 - (value - min) / (max - min));
}

const points = computed(() => {
  const n = props.values.length;
  const span = W - PAD_L - 30;
  return props.values.map((v, i) => ({
    x: PAD_L + 16 + (n === 1 ? span / 2 : (span * i) / (n - 1)),
    y: y(Number(v.value)),
    label: v.label,
  }));
});
const linePath = computed(() => points.value.map((p, i) => `${i ? 'L' : 'M'}${p.x.toFixed(1)} ${p.y.toFixed(1)}`).join(' '));
const areaPath = computed(() => {
  const pts = points.value;
  return `${linePath.value} L${pts[pts.length - 1].x.toFixed(1)} ${H - PAD_B} L${pts[0].x.toFixed(1)} ${H - PAD_B}Z`;
});

function showLabel(i) {
  const n = points.value.length;
  if (n <= 7) return true;
  const step = Math.ceil(n / 6);
  return i === n - 1 || i % step === 0;
}

function round(value) {
  return Math.round(value * 10) / 10;
}
</script>
