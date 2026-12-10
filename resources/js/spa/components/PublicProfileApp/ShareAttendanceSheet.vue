<template>
  <Teleport to="body">
    <div
      v-if="open"
      class="fixed inset-0 z-50 flex items-end sm:items-center justify-center sm:p-4"
      role="dialog"
      aria-modal="true"
      aria-labelledby="share-sheet-title"
    >
      <div class="fixed inset-0 bg-black/60 backdrop-blur-sm" @click="$emit('close')" />

      <div class="relative z-10 w-full sm:max-w-2xl max-h-[94vh] overflow-y-auto bg-white dark:bg-zinc-900 border border-gray-200/70 dark:border-zinc-800 rounded-t-[2rem] sm:rounded-[2rem] shadow-2xl p-5 pb-[calc(1.25rem+var(--app-safe-area-bottom))] sm:pb-5">
        <div class="w-10 h-1 rounded-full bg-gray-300 dark:bg-zinc-700 mx-auto mb-4 sm:hidden" />

        <div class="flex items-center justify-between mb-4">
          <h3 id="share-sheet-title" class="text-base font-black text-gray-900 dark:text-white">
            Share your consistency
          </h3>
          <button
            type="button"
            class="w-9 h-9 rounded-full bg-gray-100 dark:bg-zinc-800 text-gray-500 dark:text-gray-300 flex items-center justify-center"
            aria-label="Close"
            @click="$emit('close')"
          >
            <X class="w-4 h-4" :stroke-width="2.2" />
          </button>
        </div>

        <div class="sm:grid sm:grid-cols-[minmax(0,240px)_minmax(0,1fr)] sm:gap-5">
          <!-- Preview -->
          <div class="flex items-center justify-center rounded-2xl bg-gray-100 dark:bg-zinc-950 p-3 mb-4 sm:mb-0">
            <img
              v-if="previewUrl"
              :src="previewUrl"
              :alt="`${stats.label}: ${stats.visits} gym visits`"
              class="rounded-xl shadow-xl object-contain"
              :class="format === 'story' ? 'h-[300px] sm:h-[400px]' : 'h-[260px] sm:h-[300px]'"
            />
            <div v-else class="h-[300px] flex items-center justify-center text-xs text-gray-400">
              Preparing image…
            </div>
          </div>

          <!-- Controls -->
          <div class="space-y-3">
            <SegmentedControl v-model="period" :options="periodOptions" />

            <div class="flex items-center justify-between gap-2 px-1">
              <button
                type="button"
                class="p-2 rounded-xl bg-gray-100 dark:bg-zinc-800 text-gray-600 dark:text-gray-300"
                aria-label="Previous period"
                @click="step(-1)"
              >
                <ChevronLeft class="w-4 h-4" />
              </button>
              <p class="text-sm font-bold text-gray-900 dark:text-white text-center">
                {{ stats.label }} · {{ stats.visits }} visit{{ stats.visits === 1 ? '' : 's' }}
              </p>
              <button
                type="button"
                class="p-2 rounded-xl bg-gray-100 dark:bg-zinc-800 text-gray-600 dark:text-gray-300 disabled:opacity-30"
                aria-label="Next period"
                :disabled="isCurrentPeriod"
                @click="step(1)"
              >
                <ChevronRight class="w-4 h-4" />
              </button>
            </div>

            <div class="grid grid-cols-2 gap-2">
              <SegmentedControl v-model="format" :options="formatOptions" />
              <SegmentedControl v-model="theme" :options="themeOptions" />
            </div>

            <div class="rounded-2xl bg-gray-50 dark:bg-zinc-950 border border-gray-200/70 dark:border-zinc-800 px-3 py-2.5">
              <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400 dark:text-gray-500 mb-2">
                Name on the image
              </p>
              <SegmentedControl v-model="nameMode" :options="nameOptions" />
            </div>

            <p v-if="error" class="text-xs text-red-600 dark:text-red-400">
              {{ error }}
            </p>

            <div class="grid grid-cols-[minmax(0,1fr)_auto] gap-2 pt-1">
              <button
                type="button"
                class="flex items-center justify-center gap-2 py-3 rounded-2xl bg-red-500 hover:bg-red-600 text-white text-sm font-extrabold shadow-lg shadow-red-500/25 active:scale-[0.98] transition disabled:opacity-50"
                :disabled="!blob"
                @click="share"
              >
                <Share2 class="w-4 h-4" :stroke-width="2.2" />
                {{ canShareFiles ? 'Share image' : 'Download image' }}
              </button>
              <button
                v-if="canShareFiles"
                type="button"
                class="flex items-center justify-center gap-1.5 px-4 py-3 rounded-2xl bg-gray-100 dark:bg-zinc-800 text-gray-800 dark:text-white text-sm font-bold disabled:opacity-50"
                :disabled="!blob"
                @click="save"
              >
                <Download class="w-4 h-4" :stroke-width="2.2" />
                Save
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>
  </Teleport>
</template>

<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { ChevronLeft, ChevronRight, Download, Share2, X } from 'lucide-vue-next';
import SegmentedControl from './SegmentedControl.vue';
import { computeStats, dateKey, parseDate, periodRange, shiftAnchor } from './share/attendanceStats.js';
import { drawAttendanceCard } from './share/shareCard.js';

const props = defineProps({
    open:          { type: Boolean, default: false },
    initialPeriod: { type: String,  default: 'month' },
    dates:         { type: Array,   default: () => [] },
    ranks:         { type: Object,  default: () => ({}) },
    today:         { type: String,  default: '' },
    meta:          { type: Object,  default: () => ({}) },
    tenant:        { type: Object,  default: () => ({}) },
    token:         { type: String,  default: '' },
});

const emit = defineEmits(['close', 'track']);

const periodOptions = [{ value: 'week', label: 'Week' }, { value: 'month', label: 'Month' }, { value: 'year', label: 'Year' }];
const formatOptions = [{ value: 'story', label: 'Story' }, { value: 'post', label: 'Post' }];
const themeOptions  = [{ value: 'dark', label: 'Dark' }, { value: 'light', label: 'Light' }];

const period   = ref(props.initialPeriod);
const format   = ref('story');
const theme    = ref('dark');
const nameMode = ref('short');

const todayDate = computed(() => (props.today ? parseDate(props.today) : new Date()));
const anchor    = ref(todayDate.value);

const names = computed(() => {
    const parts = (props.meta.name || '').trim().split(/\s+/).filter(Boolean);
    const short = parts.length > 1 ? `${parts[0]} ${parts[parts.length - 1][0]}.` : (parts[0] || '');
    return { short, full: parts.join(' ') };
});
const nameOptions = computed(() => [
    { value: 'short', label: names.value.short || 'Short' },
    { value: 'full', label: 'Full name' },
    { value: 'hidden', label: 'Hide' },
]);

const stats = computed(() => computeStats(props.dates, period.value, anchor.value, todayDate.value));

const isCurrentPeriod = computed(() => {
    const cur = periodRange(period.value, todayDate.value);
    return dateKey(periodRange(period.value, anchor.value).start) === dateKey(cur.start);
});

const rankText = computed(() => {
    if (!isCurrentPeriod.value) return null;
    const pct = props.ranks?.[period.value]?.top_percent;
    if (!pct || pct > 25) return null;
    const shown = pct <= 5 ? 5 : pct <= 10 ? 10 : pct <= 20 ? 20 : 25;
    return `Top ${shown}% most consistent at ${props.tenant.name || 'the gym'}`;
});

function step(dir) {
    if (dir > 0 && isCurrentPeriod.value) return;
    anchor.value = shiftAnchor(period.value, anchor.value, dir);
}

watch(period, () => { anchor.value = todayDate.value; });
watch(() => props.open, (isOpen) => {
    if (isOpen) {
        period.value = props.initialPeriod;
        anchor.value = todayDate.value;
        loadImages().then(render);
    }
});

// ── Same-origin images (a cross-origin image would block canvas export) ──
const logoImg  = ref(null);
const photoImg = ref(null);
let imagesLoaded = false;

async function fetchImage(url, headers = {}) {
    try {
        const res = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest', ...headers } });
        if (!res.ok) return null;
        const blob = await res.blob();
        if (typeof createImageBitmap === 'function') return await createImageBitmap(blob);
        return await new Promise((resolve) => {
            const img = new Image();
            img.onload = () => resolve(img);
            img.onerror = () => resolve(null);
            img.src = URL.createObjectURL(blob);
        });
    } catch {
        return null;
    }
}

async function loadImages() {
    if (imagesLoaded) return;
    imagesLoaded = true;
    const [logo, photo] = await Promise.all([
        props.tenant.logoUrl ? fetchImage('/api/public/share-assets/logo') : null,
        props.meta.profile_photo_url && props.token ? fetchImage('/api/public/share-assets/photo', { 'X-PP-Token': props.token }) : null,
    ]);
    logoImg.value = logo;
    photoImg.value = photo;
}

// ── Rendering ──
const canvas     = typeof document !== 'undefined' ? document.createElement('canvas') : null;
const blob       = ref(null);
const previewUrl = ref('');
const error      = ref('');
let renderToken  = 0;

function memberSince() {
    if (!props.meta.joined_date) return '';
    const d = parseDate(props.meta.joined_date);
    return d.toLocaleDateString('en-US', { month: 'short', year: 'numeric' });
}

function initials() {
    const parts = (props.meta.name || '').trim().split(/\s+/).filter(Boolean);
    if (parts.length >= 2) return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase();
    return (parts[0]?.[0] ?? '?').toUpperCase();
}

async function render() {
    if (!props.open || !canvas) return;
    const myToken = ++renderToken;
    error.value = '';
    try {
        const hideName = nameMode.value === 'hidden';
        drawAttendanceCard(canvas, {
            format: format.value,
            theme: theme.value,
            accent: '#ef4444',
            stats: stats.value,
            rank: rankText.value,
            gym: {
                name: props.tenant.name || 'Our gym',
                address: props.tenant.address || '',
                phone: props.tenant.phone || '',
                website: props.tenant.website || '',
                logo: logoImg.value,
            },
            member: {
                name: hideName ? 'Proud member' : names.value[nameMode.value] || 'Member',
                since: memberSince(),
                initials: hideName ? '' : initials(),
                photo: hideName ? null : photoImg.value,
            },
        });
        const out = await new Promise((resolve) => canvas.toBlob(resolve, 'image/png'));
        if (myToken !== renderToken) return;
        if (!out) throw new Error('empty');
        if (previewUrl.value) URL.revokeObjectURL(previewUrl.value);
        blob.value = out;
        previewUrl.value = URL.createObjectURL(out);
    } catch {
        error.value = 'Could not create the image on this device.';
    }
}

watch([period, anchor, format, theme, nameMode, () => props.dates, () => props.ranks], render);

onBeforeUnmount(() => {
    if (previewUrl.value) URL.revokeObjectURL(previewUrl.value);
});

// ── Share / save ──
const canShareFiles = computed(() => {
    try {
        if (typeof navigator === 'undefined' || !navigator.canShare) return false;
        return navigator.canShare({ files: [new File([new Blob()], 'test.png', { type: 'image/png' })] });
    } catch {
        return false;
    }
});

const fileName = computed(() => {
    const gym = (props.tenant.name || 'gym').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
    return `${gym}-${period.value}-${stats.value.start}-${format.value}.png`;
});

const caption = computed(() => {
    const s = stats.value;
    const when = { week: 'this week', month: 'this month', year: 'this year' }[s.period];
    const periodText = isCurrentPeriod.value ? when : `in ${s.label}`;
    const gym = props.tenant.name || 'the gym';
    return `${s.visits} gym visit${s.visits === 1 ? '' : 's'} ${periodText} at ${gym}${props.tenant.website ? ` · ${props.tenant.website}` : ''}`;
});

function trackShare(action) {
    emit('track', 'attendance_share', {
        metadata: { action, period: period.value, format: format.value, theme: theme.value, visits: stats.value.visits },
    });
}

async function share() {
    if (!blob.value) return;
    if (!canShareFiles.value) return save();
    const file = new File([blob.value], fileName.value, { type: 'image/png' });
    try {
        await navigator.share({ files: [file], text: caption.value, title: caption.value });
        trackShare('shared');
    } catch (e) {
        if (e?.name !== 'AbortError') {
            error.value = 'Sharing was blocked. Use Save to keep the image.';
        }
    }
}

function save() {
    if (!blob.value) return;
    const a = document.createElement('a');
    a.href = previewUrl.value;
    a.download = fileName.value;
    document.body.appendChild(a);
    a.click();
    a.remove();
    trackShare('saved');
}

defineExpose({ caption, stats, rankText });
</script>
