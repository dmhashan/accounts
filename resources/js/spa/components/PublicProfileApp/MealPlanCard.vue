<template>
  <section v-if="plan" aria-labelledby="meal-plan-title">
    <div class="flex items-center justify-between mb-3">
      <div class="flex items-center gap-2">
        <div class="w-6 h-6 rounded-lg bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center">
          <Utensils class="w-3.5 h-3.5" :stroke-width="2.2" />
        </div>
        <h2 id="meal-plan-title" class="text-sm font-bold text-gray-900 dark:text-white">
          Your meal plan
        </h2>
      </div>
      <span v-if="plan.coach_name" class="text-[11px] font-semibold text-gray-400 dark:text-gray-500">From coach {{ plan.coach_name }}</span>
    </div>

    <div class="rounded-3xl border border-emerald-200 dark:border-emerald-900/60 bg-white dark:bg-zinc-900 p-4 shadow-sm">
      <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
          <p class="text-base font-bold text-gray-900 dark:text-white">
            {{ plan.title }}
          </p>
          <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
            <template v-if="plan.daily_calories">
              {{ Number(plan.daily_calories).toLocaleString() }} kcal a day ·
            </template>
            Protein {{ plan.protein_g ?? '—' }} g · Carbs {{ plan.carbs_g ?? '—' }} g · Fat {{ plan.fat_g ?? '—' }} g
          </p>
        </div>
      </div>

      <div v-if="nextMeal" class="mt-3 rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 px-3 py-2.5">
        <p class="text-[11px] font-bold uppercase tracking-wider text-emerald-700 dark:text-emerald-300">
          Next: {{ nextMeal.name }}<template v-if="nextMeal.time">
            , {{ nextMeal.time }}
          </template>
        </p>
        <p class="text-sm text-gray-800 dark:text-gray-100 mt-0.5">
          {{ nextMeal.items || '—' }}
        </p>
      </div>

      <button
        v-if="plan.meals.length"
        type="button"
        class="mt-3 w-full min-h-11 rounded-2xl text-sm font-semibold text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-900/60"
        :aria-expanded="expanded"
        @click="expanded = !expanded"
      >
        {{ expanded ? 'Hide the full day' : 'See the full day' }}
      </button>

      <ol v-if="expanded" class="mt-3 space-y-2">
        <li v-for="(meal, i) in plan.meals" :key="i" class="flex gap-3 border-t border-gray-100 dark:border-zinc-800 pt-2">
          <span class="w-16 shrink-0 text-xs font-semibold text-gray-500 dark:text-gray-400">{{ meal.time || '' }}</span>
          <span class="min-w-0 flex-1">
            <span class="block text-sm font-semibold text-gray-900 dark:text-white">{{ meal.name }}</span>
            <span class="block text-xs text-gray-500 dark:text-gray-400">{{ meal.items }}</span>
          </span>
          <span v-if="meal.calories" class="text-xs text-gray-500 dark:text-gray-400 whitespace-nowrap">{{ meal.calories }} kcal</span>
        </li>
      </ol>

      <p v-if="plan.notes" class="mt-3 text-xs text-gray-600 dark:text-gray-300">
        {{ plan.notes }}
      </p>
      <p v-if="plan.review_date" class="mt-2 text-[11px] text-gray-400 dark:text-gray-500">
        Your coach reviews this plan on {{ formatDate(plan.review_date) }}
      </p>
    </div>
  </section>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import { Utensils } from 'lucide-vue-next';

const MEMBER_ID_KEY = 'public_profile_member_id';

const plan = ref(null);
const expanded = ref(false);

// The meal whose time is next today; times are free text, so this is a best guess.
const nextMeal = computed(() => {
    const meals = plan.value?.meals || [];
    if (!meals.length) return null;
    const now = new Date();
    const minutesNow = now.getHours() * 60 + now.getMinutes();
    const parsed = meals.map((meal) => ({ meal, minutes: toMinutes(meal.time) }));
    const upcoming = parsed.find((entry) => entry.minutes !== null && entry.minutes >= minutesNow);
    return (upcoming || parsed[0]).meal;
});

function toMinutes(text) {
    const match = String(text || '').trim().match(/^(\d{1,2})(?::(\d{2}))?\s*(am|pm)?$/i);
    if (!match) return null;
    let hours = Number(match[1]) % 12;
    if (!match[3] && Number(match[1]) >= 12) hours = Number(match[1]);
    if (match[3]?.toLowerCase() === 'pm') hours += 12;
    return hours * 60 + Number(match[2] || 0);
}

function formatDate(iso) {
    return new Date(`${iso}T00:00:00`).toLocaleDateString(undefined, { day: 'numeric', month: 'short', year: 'numeric' });
}

onMounted(async () => {
    const token = localStorage.getItem(MEMBER_ID_KEY);
    if (!token) return;
    try {
        const res = await fetch('/api/public/meal-plan', { headers: { 'X-PP-Token': token, Accept: 'application/json' } });
        if (!res.ok) return;
        const body = await res.json();
        plan.value = body?.data || null;
    } catch {
        // No card when the plan cannot be loaded.
    }
});
</script>
