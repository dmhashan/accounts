<template>
  <div class="space-y-4 pb-6">
    <div class="pt-2">
      <h1 class="text-2xl font-black text-gray-900 dark:text-white tracking-tight">
        Progress
      </h1>
      <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5 font-medium">
        Gym visits and body stats
      </p>
    </div>

    <SegmentedControl :model-value="tab" :options="tabs" @update:model-value="switchTab" />

    <!-- ── ATTENDANCE ─────────────────────────────── -->
    <div v-if="tab === 'attendance'" class="space-y-4 sm:space-y-0 sm:grid sm:grid-cols-2 sm:gap-4 sm:items-start">
      <div class="space-y-4">
        <div class="grid grid-cols-3 gap-2.5">
          <div class="pp-glass-card rounded-3xl p-3">
            <p class="text-[10px] font-extrabold uppercase tracking-wider text-gray-400 dark:text-gray-500">
              This month
            </p>
            <p class="text-2xl font-black text-gray-900 dark:text-white mt-1">
              {{ monthStats.visits }}
            </p>
            <p class="text-[11px] text-gray-500 dark:text-gray-400">
              visits
            </p>
          </div>
          <div class="pp-glass-card rounded-3xl p-3">
            <p class="text-[10px] font-extrabold uppercase tracking-wider text-gray-400 dark:text-gray-500">
              Week streak
            </p>
            <p class="text-2xl font-black text-red-600 dark:text-red-400 mt-1">
              {{ monthStats.weekStreak }}
            </p>
            <p class="text-[11px] text-gray-500 dark:text-gray-400">
              week{{ monthStats.weekStreak === 1 ? '' : 's' }}
            </p>
          </div>
          <div class="pp-glass-card rounded-3xl p-3">
            <p class="text-[10px] font-extrabold uppercase tracking-wider text-gray-400 dark:text-gray-500">
              This year
            </p>
            <p class="text-2xl font-black text-gray-900 dark:text-white mt-1">
              {{ yearStats.visits }}
            </p>
            <p class="text-[11px] text-gray-500 dark:text-gray-400">
              visits
            </p>
          </div>
        </div>

        <!-- Share entry point -->
        <button
          type="button"
          class="w-full text-left relative overflow-hidden rounded-3xl p-4 bg-gradient-to-br from-red-600 to-rose-700 text-white flex items-center gap-4 shadow-lg shadow-red-500/20 active:scale-[0.99] transition"
          @click="$emit('open-share', 'month')"
        >
          <div class="w-14 h-20 shrink-0 rounded-lg bg-zinc-950 ring-1 ring-white/25 shadow-xl -rotate-3 p-1.5 flex flex-col justify-between">
            <div class="h-1.5 w-6 rounded bg-white/70" />
            <p class="text-lg font-black leading-none">
              {{ monthStats.visits }}
            </p>
            <div class="grid grid-cols-4 gap-0.5">
              <span
                v-for="i in 12"
                :key="i"
                class="h-1 rounded-sm"
                :class="i % 3 ? 'bg-red-500' : 'bg-white/20'"
              />
            </div>
            <div class="h-2 -mx-1.5 -mb-1.5 rounded-b-lg bg-red-500" />
          </div>
          <div class="flex-1 min-w-0">
            <p class="text-sm font-black">
              Share your consistency
            </p>
            <p class="text-xs text-red-100 mt-0.5">
              Weekly, monthly or yearly card with the gym logo, sized for Stories and posts
            </p>
          </div>
          <span class="shrink-0 inline-flex items-center gap-1 px-3 py-2 rounded-xl bg-white text-red-600 text-xs font-extrabold">
            <Share2 class="w-3.5 h-3.5" :stroke-width="2.4" /> Share
          </span>
        </button>
      </div>

      <div class="space-y-4">
        <!-- Month calendar -->
        <section class="pp-glass-card rounded-3xl p-4">
          <div class="flex items-center justify-between mb-3">
            <h2 class="text-sm font-black text-gray-900 dark:text-white">
              {{ viewStats.label }}
            </h2>
            <div class="flex items-center gap-1">
              <button
                type="button"
                class="p-2 rounded-xl bg-gray-100 dark:bg-zinc-800 text-gray-600 dark:text-gray-300"
                aria-label="Previous month"
                @click="viewAnchor = shiftAnchor('month', viewAnchor, -1)"
              >
                <ChevronLeft class="w-4 h-4" />
              </button>
              <button
                type="button"
                class="p-2 rounded-xl bg-gray-100 dark:bg-zinc-800 text-gray-600 dark:text-gray-300 disabled:opacity-30"
                aria-label="Next month"
                :disabled="isCurrentMonth"
                @click="viewAnchor = shiftAnchor('month', viewAnchor, 1)"
              >
                <ChevronRight class="w-4 h-4" />
              </button>
            </div>
          </div>

          <div class="grid grid-cols-7 text-center text-[10px] font-extrabold text-gray-400 dark:text-gray-500 mb-2">
            <span v-for="d in ['MON', 'TUE', 'WED', 'THU', 'FRI', 'SAT', 'SUN']" :key="d">{{ d }}</span>
          </div>
          <div class="grid grid-cols-7 gap-y-1.5">
            <div v-for="n in viewStats.days[0].dow" :key="`pad-${n}`" />
            <button
              v-for="d in viewStats.days"
              :key="d.date"
              type="button"
              class="mx-auto w-10 h-10 rounded-xl flex flex-col items-center justify-center text-xs font-semibold transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-red-500/50"
              :class="dayClass(d)"
              :aria-label="`${d.date}${d.attended ? ', visited' : ''}`"
              @click="selected = d.date"
            >
              {{ d.day }}
              <span v-if="d.attended" class="w-1 h-1 rounded-full mt-0.5" :class="d.date === today ? 'bg-white' : 'bg-emerald-500'" />
            </button>
          </div>
          <div class="flex items-center justify-between gap-3 mt-3 pt-3 border-t border-gray-100 dark:border-zinc-800 text-[11px] text-gray-500 dark:text-gray-400">
            <span class="flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-emerald-500" /> Gym visit</span>
            <span>{{ viewStats.visits }} visit{{ viewStats.visits === 1 ? '' : 's' }} this month</span>
          </div>
        </section>

        <section class="pp-glass-card rounded-3xl p-3.5 flex items-center justify-between gap-3">
          <div>
            <p class="text-xs font-bold text-gray-900 dark:text-white">
              {{ selectedLabel }}
            </p>
            <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">
              {{ selectedVisited ? 'Checked in at the gym' : (selected > today ? 'Not here yet' : 'No check-in recorded') }}
            </p>
          </div>
          <span v-if="selectedVisited" class="px-2 py-1 rounded-lg bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 text-[10px] font-extrabold">VISITED</span>
        </section>

        <p v-if="loading" class="text-xs text-center text-gray-400">
          Loading your full visit history…
        </p>
      </div>
    </div>

    <!-- ── BODY STATS ─────────────────────────────── -->
    <BodyMeasurementsView
      v-else
      embedded
      :body-measurements="bodyMeasurements"
      :body-measurement-fields="bodyMeasurementFields"
      :body-measurement-latest="bodyMeasurementLatest"
      :body-measurement-previous="bodyMeasurementPrevious"
    />
  </div>
</template>

<script setup>
import { computed, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { ChevronLeft, ChevronRight, Share2 } from 'lucide-vue-next';
import SegmentedControl from './SegmentedControl.vue';
import BodyMeasurementsView from './BodyMeasurementsView.vue';
import { computeStats, dateKey, parseDate, periodRange, shiftAnchor } from './share/attendanceStats.js';

const props = defineProps({
    attendanceDates:         { type: Array,   default: () => [] },
    attendanceToday:         { type: String,  default: '' },
    attendanceLoading:       { type: Boolean, default: false },
    bodyMeasurements:        { type: Array,   default: () => [] },
    bodyMeasurementFields:   { type: Array,   default: () => [] },
    bodyMeasurementLatest:   { type: Object,  default: null },
    bodyMeasurementPrevious: { type: Object,  default: null },
});

defineEmits(['open-share']);

const route  = useRoute();
const router = useRouter();

const tabs = [{ value: 'attendance', label: 'Attendance' }, { value: 'body', label: 'Body stats' }];
const tab  = computed(() => route.meta.tab || 'attendance');
function switchTab(value) {
    router.replace(value === 'body' ? '/progress/body' : '/progress');
}

const loading   = computed(() => props.attendanceLoading);
const today     = computed(() => props.attendanceToday || dateKey(new Date()));
const todayDate = computed(() => parseDate(today.value));

const monthStats = computed(() => computeStats(props.attendanceDates, 'month', todayDate.value, todayDate.value));
const yearStats  = computed(() => computeStats(props.attendanceDates, 'year', todayDate.value, todayDate.value));

const viewAnchor = ref(todayDate.value);
const viewStats  = computed(() => computeStats(props.attendanceDates, 'month', viewAnchor.value, todayDate.value));
const isCurrentMonth = computed(() => dateKey(periodRange('month', viewAnchor.value).start) === dateKey(periodRange('month', todayDate.value).start));

const selected = ref(today.value);
const visitedSet = computed(() => new Set(props.attendanceDates));
const selectedVisited = computed(() => visitedSet.value.has(selected.value));
const selectedLabel = computed(() => parseDate(selected.value).toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: 'numeric', year: 'numeric' }));

function dayClass(d) {
    if (d.date === today.value) return 'bg-red-500 text-white font-bold shadow-md shadow-red-500/25';
    if (d.date === selected.value) return 'ring-2 ring-gray-400 dark:ring-zinc-500 text-gray-900 dark:text-white';
    if (d.attended) return 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300';
    if (d.future) return 'text-gray-300 dark:text-zinc-600';
    return 'text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-zinc-800';
}
</script>
