<template>
  <div class="app-surface flex min-h-0 flex-col gap-3 rounded-xl border border-secondary-200/70 p-3.5 dark:border-secondary-700/70 sm:gap-4 sm:p-4 xl:p-5">
    <div class="flex flex-wrap items-start justify-between gap-3">
      <div class="min-w-0">
        <p class="text-xs font-semibold uppercase tracking-[0.08em]" style="color: var(--text-muted)">
          Joins &amp; membership payments
        </p>
        <p class="mt-1 text-xs sm:text-sm" style="color: var(--text-muted)">
          New members and paid membership payments each month.
        </p>
      </div>
      <label class="sr-only" for="membership-trend-year">Year</label>
      <select
        id="membership-trend-year"
        v-model.number="year"
        class="h-10 rounded-lg border border-secondary-300 bg-white px-2 text-sm font-semibold dark:border-secondary-700 dark:bg-secondary-900"
        style="color: var(--text-strong)"
      >
        <option v-for="option in yearOptions" :key="option" :value="option">
          {{ option }}
        </option>
      </select>
    </div>

    <!-- Headline numbers -->
    <div class="flex flex-wrap gap-x-6 gap-y-2">
      <div>
        <p class="flex items-center gap-1.5 text-xs" style="color: var(--text-muted)">
          <span class="trend-key trend-key-joins" aria-hidden="true" />New joins
        </p>
        <p class="text-2xl font-bold tabular-nums" style="color: var(--text-strong)">
          {{ loading ? '–' : formatNumber(data.totals.joins) }}
        </p>
      </div>
      <div>
        <p class="flex items-center gap-1.5 text-xs" style="color: var(--text-muted)">
          <span class="trend-key trend-key-payments" aria-hidden="true" />Membership payments
        </p>
        <p class="text-2xl font-bold tabular-nums" style="color: var(--text-strong)">
          {{ loading ? '–' : formatNumber(data.totals.membership_payments) }}
        </p>
      </div>
      <div v-if="bestMonth">
        <p class="text-xs" style="color: var(--text-muted)">
          Best month for joins
        </p>
        <p class="text-2xl font-bold" style="color: var(--text-strong)">
          {{ bestMonth }}
        </p>
      </div>
    </div>

    <div v-if="error" class="app-alert app-alert-error">
      {{ error }}
    </div>

    <!-- Chart: one count axis, two lines -->
    <div
      ref="plotRef"
      class="trend-plot relative"
      @pointermove="onPointerMove"
      @pointerleave="hoverIndex = null"
    >
      <svg
        v-if="width > 0"
        :width="width"
        :height="HEIGHT"
        role="img"
        :aria-label="`New joins and membership payments by month, ${year}`"
      >
        <defs>
          <linearGradient
            :id="gradientId"
            x1="0"
            x2="0"
            y1="0"
            y2="1"
          >
            <stop offset="0" stop-color="var(--trend-joins)" stop-opacity="0.28" />
            <stop offset="1" stop-color="var(--trend-joins)" stop-opacity="0" />
          </linearGradient>
        </defs>

        <!-- Grid + y labels -->
        <g v-for="tick in yTicks" :key="tick">
          <line
            :x1="PAD_LEFT"
            :x2="width - padRight + 6"
            :y1="y(tick)"
            :y2="y(tick)"
            class="trend-grid"
            :stroke-dasharray="tick === 0 ? '' : '2 4'"
          />
          <text
            :x="PAD_LEFT - 6"
            :y="y(tick) + 4"
            text-anchor="end"
            class="trend-axis"
          >{{ tick }}</text>
        </g>

        <!-- Month labels -->
        <text
          v-for="(label, i) in monthLabels"
          :key="label + i"
          :x="x(i)"
          :y="HEIGHT - 6"
          text-anchor="middle"
          class="trend-axis"
        >{{ label }}</text>

        <!-- Line 2: membership payments (dotted grey) -->
        <path v-if="paymentPoints.length > 1" :d="smooth(paymentPoints)" class="trend-line-payments" />

        <!-- Line 1: joins (solid accent with area) -->
        <path v-if="joinPoints.length > 1" :d="area(joinPoints)" :fill="`url(#${gradientId})`" />
        <path v-if="joinPoints.length > 1" :d="smooth(joinPoints)" class="trend-line-joins" />
        <circle
          v-for="point in joinPoints"
          :key="'j' + point[0]"
          :cx="point[0]"
          :cy="point[1]"
          r="4"
          class="trend-dot-joins"
        />

        <!-- End-of-line labels -->
        <g v-if="lastPayment" :transform="`translate(${lastPayment[0] + 8}, ${chipY(lastPayment[1], lastJoin?.[1])})`">
          <rect
            :width="chipWidth"
            height="22"
            y="-11"
            rx="11"
            class="trend-chip-payments"
          />
          <text
            :x="chipWidth / 2"
            y="4"
            text-anchor="middle"
            class="trend-chip-text"
          >{{ narrow ? 'Paid' : 'Payments' }}</text>
        </g>
        <g v-if="lastJoin" :transform="`translate(${lastJoin[0] + 8}, ${lastJoin[1]})`">
          <rect
            :width="chipWidth"
            height="22"
            y="-11"
            rx="11"
            class="trend-chip-joins"
          />
          <text
            :x="chipWidth / 2"
            y="4"
            text-anchor="middle"
            class="trend-chip-text"
          >{{ narrow ? 'Joins' : 'New joins' }}</text>
        </g>

        <!-- Hover crosshair -->
        <line
          v-if="hover"
          :x1="x(hoverIndex)"
          :x2="x(hoverIndex)"
          :y1="PAD_TOP"
          :y2="HEIGHT - PAD_BOTTOM"
          class="trend-crosshair"
        />
      </svg>

      <div
        v-if="hover"
        class="trend-tooltip"
        :style="{ left: `${tooltipLeft}px` }"
        role="status"
      >
        <p class="font-semibold">
          {{ MONTHS[hoverIndex] }} {{ year }}
        </p>
        <p><span class="trend-key trend-key-joins" />{{ hover.joins }} new {{ hover.joins === 1 ? 'join' : 'joins' }}</p>
        <p><span class="trend-key trend-key-payments" />{{ hover.membership_payments }} membership {{ hover.membership_payments === 1 ? 'payment' : 'payments' }}</p>
        <p class="opacity-75">
          {{ formatMoney(hover.membership_amount) }} collected
        </p>
      </div>
    </div>

    <!-- Same numbers as a table, for screen readers -->
    <table class="sr-only">
      <caption>New joins and membership payments by month, {{ year }}</caption>
      <thead>
        <tr><th>Month</th><th>New joins</th><th>Membership payments</th></tr>
      </thead>
      <tbody>
        <tr v-for="(row, i) in data.months" :key="i">
          <td>{{ MONTHS[i] }}</td>
          <td>{{ row.joins ?? '—' }}</td>
          <td>{{ row.membership_payments ?? '—' }}</td>
        </tr>
      </tbody>
    </table>
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { apiRequest } from '../../composables/useApiClient';

const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
const HEIGHT = 260;
const PAD_LEFT = 32;
const PAD_TOP = 14;
const PAD_BOTTOM = 24;

const currentYear = new Date().getFullYear();
const year = ref(currentYear);
const yearOptions = Array.from({ length: 5 }, (_, i) => currentYear - i);
const gradientId = `trend-area-${Math.random().toString(36).slice(2, 8)}`;

const emptyData = () => ({ months: [], totals: { joins: 0, membership_payments: 0, membership_amount: 0 } });
const data = ref(emptyData());
const loading = ref(true);
const error = ref('');

const plotRef = ref(null);
const width = ref(0);
const hoverIndex = ref(null);
let resizeObserver = null;

const narrow = computed(() => width.value < 520);
const padRight = computed(() => (narrow.value ? 64 : 96));
const chipWidth = computed(() => (narrow.value ? 50 : 82));
const monthLabels = computed(() => MONTHS.map((m) => (narrow.value ? m[0] : m)));

const maxValue = computed(() => {
    const values = data.value.months.flatMap((m) => [m.joins, m.membership_payments]).filter((v) => v !== null && v !== undefined);
    const max = Math.max(4, ...values);
    const step = niceStep(max / 4);
    return step * 4;
});
const yTicks = computed(() => [0, 1, 2, 3, 4].map((i) => (maxValue.value / 4) * i));

function niceStep(raw) {
    const power = 10 ** Math.floor(Math.log10(raw));
    const n = raw / power;
    return (n <= 1 ? 1 : n <= 2 ? 2 : n <= 5 ? 5 : 10) * power;
}

function x(i) {
    const inner = width.value - PAD_LEFT - padRight.value;
    return PAD_LEFT + (inner / 11) * i;
}

function y(value) {
    const inner = HEIGHT - PAD_TOP - PAD_BOTTOM;
    return PAD_TOP + inner * (1 - value / maxValue.value);
}

function pointsFor(key) {
    return data.value.months
        .map((m, i) => (m[key] === null || m[key] === undefined ? null : [x(i), y(m[key])]))
        .filter(Boolean);
}

const joinPoints = computed(() => pointsFor('joins'));
const paymentPoints = computed(() => pointsFor('membership_payments'));
const lastJoin = computed(() => joinPoints.value.at(-1) ?? null);
const lastPayment = computed(() => paymentPoints.value.at(-1) ?? null);

/** Keep the two end labels from overlapping when the lines end close together. */
function chipY(paymentY, joinY) {
    if (joinY === undefined || Math.abs(paymentY - joinY) >= 24) return paymentY;
    return paymentY <= joinY ? joinY - 24 : joinY + 24;
}

/** Smooth curve through the points (Catmull-Rom converted to cubic Béziers). */
function smooth(points) {
    let d = `M${points[0][0]},${points[0][1]}`;
    for (let i = 0; i < points.length - 1; i += 1) {
        const p0 = points[i - 1] || points[i];
        const p1 = points[i];
        const p2 = points[i + 1];
        const p3 = points[i + 2] || p2;
        const c1 = [p1[0] + (p2[0] - p0[0]) / 6, Math.min(y(0), p1[1] + (p2[1] - p0[1]) / 6)];
        const c2 = [p2[0] - (p3[0] - p1[0]) / 6, Math.min(y(0), p2[1] - (p3[1] - p1[1]) / 6)];
        d += ` C${c1[0]},${c1[1]} ${c2[0]},${c2[1]} ${p2[0]},${p2[1]}`;
    }
    return d;
}

function area(points) {
    const base = y(0);
    return `${smooth(points)} L${points.at(-1)[0]},${base} L${points[0][0]},${base} Z`;
}

const hover = computed(() => {
    if (hoverIndex.value === null) return null;
    const row = data.value.months[hoverIndex.value];
    return row && row.joins !== null ? row : null;
});

const tooltipLeft = computed(() => {
    const left = x(hoverIndex.value ?? 0) + 10;
    return Math.max(0, Math.min(left, width.value - 210));
});

const bestMonth = computed(() => {
    let best = null;
    data.value.months.forEach((m, i) => {
        if (m.joins && (best === null || m.joins > data.value.months[best].joins)) best = i;
    });
    return best === null ? '' : MONTHS[best];
});

function onPointerMove(event) {
    const rect = plotRef.value?.getBoundingClientRect();
    if (!rect) return;
    const step = (width.value - PAD_LEFT - padRight.value) / 11;
    const index = Math.round((event.clientX - rect.left - PAD_LEFT) / step);
    hoverIndex.value = index >= 0 && index <= 11 ? index : null;
}

const numberFormat = new Intl.NumberFormat();
function formatNumber(value) {
    return numberFormat.format(Number(value) || 0);
}

function formatMoney(value) {
    return new Intl.NumberFormat(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(Number(value) || 0);
}

async function load() {
    loading.value = true;
    error.value = '';
    try {
        const response = await apiRequest(`/api/dashboard/membership-trend?year=${year.value}`);
        data.value = { ...emptyData(), ...response };
    } catch (err) {
        data.value = emptyData();
        error.value = err?.response?.data?.message || 'Could not load the chart.';
    } finally {
        loading.value = false;
    }
}

watch(year, load);

onMounted(() => {
    load();
    if (plotRef.value) {
        width.value = plotRef.value.clientWidth;
        resizeObserver = new ResizeObserver(([entry]) => {
            width.value = Math.floor(entry.contentRect.width);
        });
        resizeObserver.observe(plotRef.value);
    }
});

onBeforeUnmount(() => resizeObserver?.disconnect());

defineExpose({ reload: load });
</script>

<style scoped>
.trend-plot {
    --trend-joins: var(--color-primary-600);
    --trend-payments: var(--text-muted);
    height: 260px;
    touch-action: pan-y;
}

.trend-grid { stroke: var(--surface-border); }
.trend-axis { font-size: 11px; fill: var(--text-muted); }
.trend-line-joins { fill: none; stroke: var(--trend-joins); stroke-width: 2.5; stroke-linecap: round; }
.trend-line-payments { fill: none; stroke: var(--trend-payments); stroke-width: 2; stroke-dasharray: 2 5; stroke-linecap: round; }
.trend-dot-joins { fill: var(--surface-card); stroke: var(--trend-joins); stroke-width: 2; }
.trend-chip-joins { fill: var(--trend-joins); }
.trend-chip-payments { fill: var(--trend-payments); }
.trend-chip-text { font-size: 11px; font-weight: 600; fill: #fff; }
.trend-crosshair { stroke: var(--text-muted); stroke-dasharray: 3 3; }

.trend-key {
    display: inline-block;
    width: 0.75rem;
    height: 0.1875rem;
    margin-right: 0.375rem;
    border-radius: 2px;
    vertical-align: middle;
}

.trend-key-joins { background: var(--color-primary-600); }
.trend-key-payments {
    background: repeating-linear-gradient(to right, var(--text-muted) 0 2px, transparent 2px 5px);
}

.trend-tooltip {
    position: absolute;
    top: 8px;
    z-index: 2;
    width: 200px;
    padding: 0.5rem 0.75rem;
    border-radius: 0.625rem;
    background: var(--text-strong);
    color: var(--surface-card);
    font-size: 0.75rem;
    line-height: 1.35rem;
    pointer-events: none;
}

.trend-tooltip .trend-key-payments {
    background: repeating-linear-gradient(to right, var(--surface-card) 0 2px, transparent 2px 5px);
}

.trend-tooltip .trend-key-joins {
    background: var(--surface-card);
}
</style>
