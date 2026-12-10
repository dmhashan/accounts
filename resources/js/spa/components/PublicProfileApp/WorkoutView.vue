<template>
  <div class="space-y-4 pb-6">
    <div class="pt-2">
      <h1 class="text-2xl font-black text-gray-900 dark:text-white tracking-tight">
        Workout plans
      </h1>
      <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5 font-medium">
        Plans your coach assigned to you
      </p>
    </div>

    <!-- Empty State -->
    <div
      v-if="!workoutsData.length"
      class="pp-glass-card rounded-3xl p-10 flex flex-col items-center justify-center text-center gap-3"
    >
      <div class="w-14 h-14 rounded-2xl bg-gray-100 dark:bg-zinc-800 text-gray-400 flex items-center justify-center">
        <Dumbbell class="w-7 h-7" :stroke-width="1.6" />
      </div>
      <p class="text-sm font-bold text-gray-800 dark:text-gray-200">
        No workout plans yet
      </p>
      <p class="text-xs text-gray-500 dark:text-gray-400 max-w-xs">
        When your coach assigns a plan, it will show up here.
      </p>
    </div>

    <template v-else>
      <SegmentedControl v-model="tab" :options="tabs" />

      <div class="space-y-3 sm:space-y-0 sm:grid sm:grid-cols-2 sm:gap-3 sm:items-start">
        <article
          v-for="plan in shownPlans"
          :key="plan.id"
          class="pp-glass-card rounded-3xl p-4 space-y-3"
          :class="plan === current ? 'ring-1 ring-red-500/30' : ''"
        >
          <div class="flex items-start justify-between gap-2">
            <div class="min-w-0">
              <div class="flex flex-wrap gap-1.5">
                <span
                  class="px-2 py-0.5 rounded-md text-[10px] font-extrabold uppercase"
                  :class="plan === current ? 'bg-red-500 text-white' : 'bg-gray-100 dark:bg-zinc-800 text-gray-600 dark:text-gray-300'"
                >{{ plan === current ? 'Active' : 'Earlier' }}</span>
                <span class="px-2 py-0.5 rounded-md text-[10px] font-bold uppercase bg-gray-100 dark:bg-zinc-800 text-gray-500 dark:text-gray-400">{{ planKind(plan) }}</span>
              </div>
              <h3 class="text-base font-black text-gray-900 dark:text-white pt-2 leading-snug">
                {{ planTitle(plan) }}
              </h3>
              <p class="text-xs text-gray-500 dark:text-gray-400">
                {{ subtitle(plan) }}
              </p>
              <p v-if="plan.file_name && planTitle(plan) !== plan.title" class="text-[11px] text-gray-400 dark:text-gray-500 font-mono mt-1 truncate">
                {{ plan.file_name }}
              </p>
            </div>
            <span class="w-10 h-10 rounded-xl bg-gray-100 dark:bg-zinc-800 text-red-500 flex items-center justify-center shrink-0">
              <component :is="iconFor(plan)" class="w-5 h-5" :stroke-width="2" />
            </span>
          </div>

          <!-- Program days -->
          <div v-if="plan.days?.length" class="rounded-2xl border border-gray-200/70 dark:border-zinc-800 divide-y divide-gray-200/70 dark:divide-zinc-800 overflow-hidden">
            <div v-for="day in plan.days" :key="day.day_number">
              <button
                type="button"
                class="w-full px-3 py-2.5 flex items-center justify-between gap-2 text-left"
                :aria-expanded="isOpen(plan, day)"
                @click="toggle(plan, day)"
              >
                <div class="min-w-0">
                  <p class="text-xs font-bold text-gray-900 dark:text-white truncate">
                    Day {{ day.day_number }}<template v-if="day.title">
                      : {{ day.title }}
                    </template>
                  </p>
                  <p class="text-[11px] text-gray-500 dark:text-gray-400">
                    {{ exerciseCount(day) }} exercise{{ exerciseCount(day) === 1 ? '' : 's' }}
                  </p>
                </div>
                <ChevronDown class="w-4 h-4 text-gray-400 shrink-0 transition-transform" :class="isOpen(plan, day) ? 'rotate-180' : ''" />
              </button>
              <ul v-if="isOpen(plan, day)" class="px-3 pb-3 space-y-1.5">
                <li
                  v-for="(ex, i) in day.exercises"
                  :key="i"
                  class="flex items-center justify-between gap-2 rounded-xl bg-gray-50 dark:bg-zinc-950/60 px-3 py-2"
                >
                  <span class="text-xs font-semibold text-gray-800 dark:text-gray-200 min-w-0 truncate">{{ ex.exercise_name }}</span>
                  <span class="text-[11px] text-gray-500 dark:text-gray-400 shrink-0">
                    <template v-if="ex.sets">{{ ex.sets }} × {{ ex.reps || '—' }}</template>
                    <template v-if="ex.rest_seconds"> · {{ ex.rest_seconds }}s rest</template>
                  </span>
                </li>
                <li v-if="!day.exercises?.length" class="text-[11px] text-gray-400 px-1">
                  No exercises listed for this day.
                </li>
              </ul>
            </div>
          </div>

          <div class="flex justify-between gap-2 pt-2 border-t border-gray-100 dark:border-zinc-800 text-xs text-gray-500 dark:text-gray-400">
            <span class="truncate">{{ plan.creator_name ? `By ${plan.creator_name}` : 'From your gym' }}</span>
            <span v-if="plan.effective_date" class="shrink-0">From {{ formatShortDate(plan.effective_date) }}</span>
          </div>

          <button
            type="button"
            class="w-full py-2.5 rounded-xl text-xs font-bold flex items-center justify-center gap-1.5 transition"
            :class="plan === current ? 'bg-red-500 hover:bg-red-600 text-white' : 'bg-gray-100 dark:bg-zinc-800 text-gray-800 dark:text-white'"
            @click="$emit('open-workout', plan)"
          >
            {{ actionLabel(plan) }} <ChevronRight class="w-4 h-4" />
          </button>
        </article>
      </div>
    </template>
  </div>
</template>

<script setup>
import { computed, ref } from 'vue';
import { ChevronDown, ChevronRight, Dumbbell, FileText, Image as ImageIcon } from 'lucide-vue-next';
import SegmentedControl from './SegmentedControl.vue';
import { exerciseCount, formatShortDate, isPdf, planKind, planTitle } from './portalFormat.js';

const props = defineProps({
    workoutsData: { type: Array, default: () => [] },
});

defineEmits(['open-workout']);

const tab = ref('current');
const current = computed(() => props.workoutsData[0] || null);
const history = computed(() => props.workoutsData.slice(1));
const tabs = computed(() => [
    { value: 'current', label: 'Current', count: current.value ? 1 : 0 },
    { value: 'history', label: 'History', count: history.value.length },
]);
const shownPlans = computed(() => (tab.value === 'current' ? (current.value ? [current.value] : []) : history.value));

const open = ref(new Set());
const dayKey = (plan, day) => `${plan.id}:${day.day_number}`;
function isOpen(plan, day) { return open.value.has(dayKey(plan, day)); }
function toggle(plan, day) {
    const next = new Set(open.value);
    const k = dayKey(plan, day);
    next.has(k) ? next.delete(k) : next.add(k);
    open.value = next;
}

function subtitle(plan) {
    if (plan.days?.length) {
        return [`${plan.days.length} day${plan.days.length === 1 ? '' : 's'}`, plan.duration_weeks ? `${plan.duration_weeks} weeks` : null].filter(Boolean).join(' · ');
    }
    if (plan.type === 'file') return isPdf(plan) ? 'PDF from your coach' : 'Image from your coach';
    if (plan.type === 'text') return 'Written plan from your coach';
    return 'Workout plan';
}

function iconFor(plan) {
    if (plan.type === 'file') return isPdf(plan) ? FileText : ImageIcon;
    if (plan.type === 'text') return FileText;
    return Dumbbell;
}

function actionLabel(plan) {
    if (plan.type === 'file') return isPdf(plan) ? 'Open PDF' : 'View image';
    if (plan.type === 'text') return 'Read plan';
    return 'Open program';
}
</script>
