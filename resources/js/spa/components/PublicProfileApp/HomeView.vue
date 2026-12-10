<template>
  <div class="space-y-4 pb-6">
    <!-- Greeting -->
    <div class="pt-2">
      <div class="flex flex-wrap items-center gap-2 mb-1">
        <span
          class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[11px] font-bold border"
          :class="membership.class"
        >
          <span class="w-1.5 h-1.5 rounded-full" :class="membership.dot" />
          {{ membership.label }}
        </span>
        <span v-if="meta.member_id" class="text-xs font-mono text-gray-400 dark:text-gray-500">ID {{ String(meta.member_id).replace(/^#/, '') }}</span>
      </div>
      <h1 class="text-2xl sm:text-3xl font-extrabold text-gray-900 dark:text-white tracking-tight leading-tight">
        {{ greeting }}, {{ firstName }}
      </h1>
    </div>

    <!-- Slim dues bar -->
    <router-link
      v-if="dueAmount > 0"
      to="/wallet"
      class="flex items-center justify-between gap-3 px-3.5 py-2.5 rounded-2xl bg-red-50 dark:bg-red-500/10 border border-red-200 dark:border-red-500/25 active:scale-[0.99] transition"
    >
      <div class="flex items-center gap-2.5 min-w-0">
        <span class="w-8 h-8 rounded-xl bg-red-500/15 text-red-600 dark:text-red-400 flex items-center justify-center shrink-0">
          <AlertCircle class="w-4 h-4" :stroke-width="2.2" />
        </span>
        <div class="min-w-0">
          <p class="text-sm font-bold text-gray-900 dark:text-white truncate">
            {{ formatMoney(dueAmount) }} due
          </p>
          <p class="text-[11px] text-red-600/80 dark:text-red-300/80 truncate">
            {{ outstandingCount }} unpaid item{{ outstandingCount === 1 ? '' : 's' }} · pay at the front desk
          </p>
        </div>
      </div>
      <span class="shrink-0 px-3 py-1.5 rounded-xl bg-red-500 text-white text-xs font-bold">View</span>
    </router-link>

    <!-- Quick stats -->
    <div class="grid grid-cols-3 gap-2.5">
      <router-link to="/wallet" class="pp-glass-card rounded-3xl p-3 active:scale-[0.98] transition">
        <span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-500/15 text-emerald-700 dark:text-emerald-400">Wallet</span>
        <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-2">
          Balance
        </p>
        <p class="text-sm font-black text-gray-900 dark:text-white truncate">
          {{ formatMoney(meta.current_balance) }}
        </p>
      </router-link>
      <button
        type="button"
        class="pp-glass-card rounded-3xl p-3 text-left active:scale-[0.98] transition disabled:active:scale-100"
        :disabled="!currentPlan"
        @click="currentPlan && $emit('open-workout', currentPlan)"
      >
        <p class="text-[11px] text-gray-500 dark:text-gray-400">
          Current plan
        </p>
        <p class="text-sm font-black text-gray-900 dark:text-white leading-tight mt-1 line-clamp-2">
          {{ currentPlan ? planTitle(currentPlan) : 'None yet' }}
        </p>
        <p v-if="currentPlan" class="text-[11px] text-gray-500 dark:text-gray-400 mt-1 truncate">
          {{ currentPlan.days?.length ? `${currentPlan.days.length} days` : planKind(currentPlan) }}<template v-if="currentPlan.creator_name">
            · {{ currentPlan.creator_name }}
          </template>
        </p>
      </button>
      <router-link to="/progress" class="pp-glass-card rounded-3xl p-3 active:scale-[0.98] transition">
        <p class="text-[11px] text-gray-500 dark:text-gray-400">
          This week
        </p>
        <p class="text-2xl font-black text-gray-900 dark:text-white leading-tight mt-0.5">
          {{ weekStats.visits }} <span class="text-xs font-semibold text-gray-500 dark:text-gray-400">visit{{ weekStats.visits === 1 ? '' : 's' }}</span>
        </p>
        <p class="text-[11px] font-bold truncate" :class="weekStats.weekStreak ? 'text-red-600 dark:text-red-400' : 'text-gray-400'">
          {{ weekStats.weekStreak ? `${weekStats.weekStreak}-week streak` : 'Start a streak' }}
        </p>
      </router-link>
    </div>

    <div class="space-y-4 sm:space-y-0 sm:grid sm:grid-cols-2 sm:gap-4 sm:items-start">
      <div class="space-y-4">
        <!-- Workout plan hero -->
        <section
          v-if="currentPlan"
          class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-zinc-900 via-zinc-900 to-zinc-950 border border-zinc-800 p-4 text-white shadow-lg"
        >
          <div class="flex items-center justify-between gap-2 mb-2">
            <span class="inline-flex items-center gap-1.5 text-[11px] font-extrabold uppercase tracking-wider text-red-400">
              <Flame class="w-3.5 h-3.5" :stroke-width="2.4" /> Your workout plan
            </span>
            <span v-if="planMeta" class="text-[11px] text-zinc-300 bg-white/10 px-2 py-0.5 rounded-md truncate">{{ planMeta }}</span>
          </div>
          <h2 class="text-xl font-black leading-snug">
            {{ planTitle(currentPlan) }}
          </h2>
          <p class="text-sm text-zinc-400 mt-0.5">
            {{ currentPlan.days?.length ? `${currentPlan.days.length}-day program` : `${planKind(currentPlan)} plan` }}<template v-if="currentPlan.creator_name">
              · by {{ currentPlan.creator_name }}
            </template>
          </p>

          <div v-if="currentPlan.days?.length" class="flex gap-2 mt-3 overflow-x-auto pb-1 -mx-1 px-1 snap-x">
            <span
              v-for="day in currentPlan.days"
              :key="day.day_number"
              class="shrink-0 snap-start px-3 py-1.5 rounded-xl text-xs font-semibold bg-white/10 text-zinc-200"
            >
              Day {{ day.day_number }}<template v-if="day.title"> · {{ day.title }}</template>
            </span>
          </div>

          <div class="flex gap-2.5 mt-4">
            <button
              type="button"
              class="flex-1 flex items-center justify-center gap-2 py-2.5 rounded-xl bg-red-500 hover:bg-red-600 text-white text-sm font-bold shadow-lg shadow-red-500/20 active:scale-[0.98] transition"
              @click="$emit('open-workout', currentPlan)"
            >
              <Play class="w-4 h-4" :stroke-width="2.4" /> Open plan
            </button>
            <router-link to="/workout" class="px-3.5 py-2.5 rounded-xl bg-white/10 text-zinc-200 text-xs font-bold flex items-center">
              All plans
            </router-link>
          </div>
        </section>

        <!-- This week -->
        <section class="pp-glass-card rounded-3xl p-4">
          <div class="flex items-start justify-between gap-2 mb-3">
            <div class="min-w-0">
              <p class="text-[11px] font-extrabold uppercase tracking-wider text-gray-400 dark:text-gray-500">
                This week
              </p>
              <p class="text-sm font-bold text-gray-900 dark:text-white mt-0.5">
                {{ weekStats.visits }} gym visit{{ weekStats.visits === 1 ? '' : 's' }}<template v-if="weekStats.weekStreak">
                  · <span class="text-red-600 dark:text-red-400">{{ weekStats.weekStreak }}-week streak</span>
                </template>
              </p>
            </div>
            <div class="flex items-center gap-1.5 shrink-0">
              <button
                type="button"
                class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl bg-red-500 text-white text-xs font-bold active:scale-95 transition"
                @click="$emit('open-share', 'week')"
              >
                <Share2 class="w-3.5 h-3.5" :stroke-width="2.4" /> Share
              </button>
              <router-link to="/progress" class="inline-flex items-center px-2 py-1.5 rounded-xl bg-gray-100 dark:bg-zinc-800 text-gray-700 dark:text-gray-300 text-xs font-bold">
                History <ChevronRight class="w-3.5 h-3.5" />
              </router-link>
            </div>
          </div>
          <div class="grid grid-cols-7 gap-1.5">
            <div
              v-for="(d, i) in weekStats.days"
              :key="d.date"
              class="flex flex-col items-center py-2 rounded-xl border"
              :class="d.date === today
                ? 'bg-red-500/10 border-red-500/40'
                : 'bg-gray-50 dark:bg-zinc-950/60 border-gray-200/70 dark:border-zinc-800/70'"
            >
              <span class="text-[10px] font-bold" :class="d.date === today ? 'text-red-600 dark:text-red-300' : 'text-gray-400 dark:text-gray-500'">{{ DAY_LETTERS[i] }}</span>
              <span
                v-if="d.attended"
                class="mt-1.5 w-6 h-6 rounded-full bg-emerald-500/20 text-emerald-600 dark:text-emerald-400 flex items-center justify-center"
                :aria-label="`Visited ${d.date}`"
              >
                <Check class="w-3.5 h-3.5" :stroke-width="3" />
              </span>
              <span
                v-else
                class="mt-1.5 w-6 h-6 rounded-full border text-[10px] flex items-center justify-center"
                :class="d.future ? 'border-gray-200 dark:border-zinc-800 text-gray-300 dark:text-zinc-600' : 'border-gray-300 dark:border-zinc-700 text-gray-400 dark:text-zinc-500'"
              >{{ d.day }}</span>
            </div>
          </div>
        </section>
      </div>

      <div class="space-y-4">
        <!-- Meal plan from the member's coach (shows only when there is one) -->
        <MealPlanCard />

        <!-- Upcoming events -->
        <section v-if="eventsLoading || upcomingEvents.length" class="space-y-3">
          <div class="flex items-center justify-between px-1">
            <h2 class="text-[11px] font-extrabold uppercase tracking-wider text-gray-400 dark:text-gray-500">
              Upcoming events
            </h2>
            <router-link v-if="upcomingEvents.length > 2" to="/notifications" class="text-xs font-bold text-red-600 dark:text-red-400">
              See all
            </router-link>
          </div>
          <div v-if="eventsLoading" class="pp-glass-card rounded-3xl p-4 animate-pulse h-20" />
          <router-link
            v-for="event in upcomingEvents"
            v-else
            :key="event.id"
            :to="`/event/${event.slug}`"
            class="block pp-glass-card rounded-3xl p-4 active:scale-[0.99] transition"
          >
            <div class="flex items-center gap-3.5">
              <div class="w-12 h-12 rounded-2xl bg-gray-900 dark:bg-white text-white dark:text-gray-900 flex flex-col items-center justify-center shrink-0">
                <span class="text-[9px] font-extrabold uppercase leading-none opacity-80">{{ eventMonth(event.start_datetime) }}</span>
                <span class="text-lg font-black leading-tight">{{ eventDay(event.start_datetime) }}</span>
              </div>
              <div class="flex-1 min-w-0">
                <p class="text-sm font-bold text-gray-900 dark:text-white truncate">
                  {{ event.name }}
                </p>
                <p class="text-xs text-gray-500 dark:text-gray-400 truncate">
                  {{ eventTime(event.start_datetime) }}<template v-if="event.venue">
                    · {{ event.venue }}
                  </template>
                </p>
              </div>
              <span
                v-if="Number(event.ticket_fee) > 0"
                class="px-2 py-0.5 rounded-full text-xs font-bold bg-gray-100 dark:bg-zinc-800 text-gray-900 dark:text-white"
              >{{ formatMoney(event.ticket_fee) }}</span>
              <span v-else class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-50 text-emerald-600 dark:bg-emerald-950/50 dark:text-emerald-400">FREE</span>
            </div>
          </router-link>
        </section>

        <!-- Nothing assigned yet -->
        <div
          v-if="!currentPlan && !eventsLoading && !upcomingEvents.length"
          class="pp-glass-card rounded-3xl p-6 text-center"
        >
          <div class="w-12 h-12 mx-auto rounded-2xl bg-gray-100 dark:bg-zinc-800 text-gray-400 flex items-center justify-center">
            <Dumbbell class="w-6 h-6" :stroke-width="1.8" />
          </div>
          <p class="text-sm font-bold text-gray-800 dark:text-gray-200 mt-3">
            No workout plan yet
          </p>
          <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
            Ask your coach to assign one. It will show up here.
          </p>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import { AlertCircle, Check, ChevronRight, Dumbbell, Flame, Play, Share2 } from 'lucide-vue-next';
import MealPlanCard from './MealPlanCard.vue';
import { computeStats, dateKey, DAY_LETTERS, parseDate } from './share/attendanceStats.js';
import { formatMoney, formatShortDate, membershipEndDate, parseMoney, planKind, planTitle } from './portalFormat.js';

const props = defineProps({
    meta:               { type: Object, default: () => ({}) },
    greeting:           { type: String, default: '' },
    firstName:          { type: String, default: '' },
    workoutsData:       { type: Array,  default: () => [] },
    salesData:          { type: Array,  default: () => [] },
    paymentsData:       { type: Array,  default: () => [] },
    membershipPayments: { type: Array,  default: () => [] },
    otherPayments:      { type: Array,  default: () => [] },
    attendanceDates:    { type: Array,  default: () => [] },
    attendanceToday:    { type: String, default: '' },
});

defineEmits(['open-workout', 'open-share']);

const today     = computed(() => props.attendanceToday || dateKey(new Date()));
const weekStats = computed(() => computeStats(props.attendanceDates, 'week', parseDate(today.value), parseDate(today.value)));

const currentPlan = computed(() => props.workoutsData[0] || null);
const planMeta = computed(() => {
    const p = currentPlan.value;
    if (!p) return '';
    const parts = [];
    if (p.duration_weeks) parts.push(`${p.duration_weeks} weeks`);
    if (p.effective_date) parts.push(`since ${formatShortDate(p.effective_date).replace(/, \d{4}$/, '')}`);
    return parts.join(' · ');
});

const allPayments = computed(() => (props.paymentsData.length
    ? props.paymentsData
    : [...props.membershipPayments, ...props.otherPayments]));

const outstandingCount = computed(() => props.salesData.filter(s => !s.is_paid).length
    + allPayments.value.filter(p => !p.is_paid).length);
const dueAmount = computed(() => Math.abs(parseMoney(props.meta.total_outstanding)));

const membership = computed(() => {
    const end = membershipEndDate(allPayments.value);
    if (end && end >= today.value) {
        return {
            label: `Active · until ${formatShortDate(end).replace(/, \d{4}$/, '')}`,
            class: 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-400 border-emerald-500/25',
            dot: 'bg-emerald-500',
        };
    }
    if (end) {
        return {
            label: `Membership ended ${formatShortDate(end)}`,
            class: 'bg-amber-500/10 text-amber-700 dark:text-amber-400 border-amber-500/25',
            dot: 'bg-amber-500',
        };
    }
    return {
        label: props.meta.member_role || 'Member',
        class: 'bg-gray-100 dark:bg-zinc-800 text-gray-600 dark:text-gray-300 border-gray-200 dark:border-zinc-700',
        dot: 'bg-gray-400',
    };
});

// ── Upcoming events ──
const upcomingEvents = ref([]);
const eventsLoading  = ref(true);

onMounted(async () => {
    try {
        const res = await fetch('/api/public/upcoming-events?per_page=3');
        if (res.ok) {
            const data = await res.json();
            upcomingEvents.value = data.data ?? [];
        }
    } catch {
        // silent
    }
    eventsLoading.value = false;
});

function eventMonth(iso) { return iso ? new Date(iso).toLocaleDateString(undefined, { month: 'short' }) : ''; }
function eventDay(iso)   { return iso ? new Date(iso).toLocaleDateString(undefined, { day: 'numeric' }) : ''; }
function eventTime(iso)  { return iso ? new Date(iso).toLocaleTimeString(undefined, { hour: '2-digit', minute: '2-digit' }) : ''; }
</script>
