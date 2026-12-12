<template>
  <div>
    <ScreenHero :title="`${greeting()}, ${firstName}`" :subtitle="subtitle">
      <template #actions>
        <RouterLink to="/members?scope=all" class="v2-btn on-hero">
          Find member
        </RouterLink>
        <RouterLink :to="{ path: '/members', query: { pick: 'check-in' } }" class="v2-btn light">
          New check-in
        </RouterLink>
      </template>
    </ScreenHero>

    <div class="v2-body">
      <p v-if="loadError" class="v2-error">
        {{ loadError }} <button
          type="button"
          class="v2-btn sm"
          style="margin-left: 8px"
          @click="load"
        >
          Try again
        </button>
      </p>

      <div class="v2-grid">
        <StatCard
          label="My members"
          :value="counts.my_members ?? '—'"
          note="You are their coach"
          :loading="loading"
        />
        <StatCard
          label="Trained this week"
          :value="counts.trained_this_week ?? '—'"
          :note="weekNote"
          :loading="loading"
        />
        <StatCard
          label="Check-ins due"
          :value="counts.check_ins_due ?? '—'"
          :note="`Not measured in ${DUE_DAYS} days`"
          tone="var(--v2-warn)"
          :loading="loading"
        />
        <StatCard
          label="No meal plan"
          :value="counts.without_meal_plan ?? '—'"
          note="Of your members"
          :loading="loading"
        />
      </div>

      <div class="v2-cols">
        <section class="v2-card" aria-labelledby="in-today">
          <div class="v2-card-head">
            <div>
              <h2 id="in-today" class="v2-card-title">
                Your members in today
              </h2>
              <p class="v2-card-sub">
                From the door scanner
              </p>
            </div>
            <span class="v2-chip info">{{ inToday.length }}</span>
          </div>
          <div v-if="loading" class="v2-skeleton" style="height: 120px" />
          <p v-else-if="!inToday.length" class="v2-empty">
            None of your members has come in yet today.
          </p>
          <div v-else>
            <CoachMemberRow v-for="member in inToday" :key="member.id" :member="member" />
          </div>
        </section>

        <div class="v2-stack">
          <section class="v2-card" aria-labelledby="visits-title">
            <div class="v2-card-head">
              <div>
                <h2 id="visits-title" class="v2-card-title">
                  Visits by your members
                </h2>
                <p class="v2-card-sub">
                  Last 7 days
                </p>
              </div>
            </div>
            <div v-if="loading" class="v2-skeleton" style="height: 160px" />
            <BarChart
              v-else
              :rows="visitRows"
              :series="[{ key: 'visits', label: 'Members who came in', color: 'var(--v2-accent)' }]"
              :aria-label="visitsLabel"
            />
          </section>

          <section class="v2-card" aria-labelledby="needs-title">
            <h2 id="needs-title" class="v2-card-title" style="margin-bottom: 4px">
              Needs you
            </h2>
            <RouterLink to="/members?scope=due" class="v2-list-item">
              <span class="v2-chip warn">Check-in</span>
              <span class="v2-list-main">{{ members(counts.check_ins_due) }} not measured in {{ DUE_DAYS }} days</span>
              <ChevronRight :size="18" aria-hidden="true" />
            </RouterLink>
            <RouterLink to="/members?scope=mine" class="v2-list-item">
              <span class="v2-chip">Meals</span>
              <span class="v2-list-main">{{ members(counts.without_meal_plan) }} without a meal plan</span>
              <ChevronRight :size="18" aria-hidden="true" />
            </RouterLink>
            <RouterLink v-if="p.workoutAssignments" to="/workout/assignments" class="v2-list-item">
              <span class="v2-chip info">Plans</span>
              <span class="v2-list-main">Workout assignments</span>
              <ChevronRight :size="18" aria-hidden="true" />
            </RouterLink>
          </section>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import { ChevronRight } from 'lucide-vue-next';
import { apiRequest } from '../../../spa/composables/useApiClient';
import { useAppContext } from '../../../spa/composables/useAppContext';
import BarChart from '../../common/components/BarChart.vue';
import ScreenHero from '../../common/components/ScreenHero.vue';
import StatCard from '../../common/components/StatCard.vue';
import { errorMessage, greeting } from '../../common/format';
import CoachMemberRow from '../CoachMemberRow.vue';

const DUE_DAYS = 30;

const ctx = useAppContext();
const p = computed(() => ctx.permissions || {});
const firstName = computed(() => String(ctx.user?.name || '').split(' ')[0] || 'coach');
const subtitle = computed(() => new Date().toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'long' }));

const loading = ref(true);
const loadError = ref('');
const data = ref(null);

const counts = computed(() => data.value?.counts || {});
const inToday = computed(() => data.value?.in_today || []);
const visitRows = computed(() => (data.value?.visits_by_day || []).map((row, i, all) => ({
  label: i === all.length - 1 ? 'Today' : new Date(`${row.date}T00:00:00`).toLocaleDateString('en-GB', { weekday: 'short' }),
  visits: row.visits,
})));
const visitsLabel = computed(() => visitRows.value.map((r) => `${r.label} ${r.visits}`).join(', '));
const weekNote = computed(() => {
  const total = counts.value.my_members;
  if (!total) return 'Last 7 days';
  return `${Math.round((counts.value.trained_this_week / total) * 100)}% of your members`;
});

function members(count = 0) {
  return `${count ?? 0} ${count === 1 ? 'member' : 'members'}`;
}

async function load() {
  loading.value = true;
  loadError.value = '';
  try {
    data.value = await apiRequest('/api/coach/overview');
  } catch (error) {
    loadError.value = errorMessage(error, 'Could not load your day.');
  } finally {
    loading.value = false;
  }
}

onMounted(load);
</script>
