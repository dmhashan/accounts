<template>
  <div>
    <PageHeader title="Member" back="/members" back-label="Back to members" />

    <div class="v2-body">
      <p v-if="error" class="v2-error">
        {{ error }}
      </p>
      <div v-if="loading && !member" class="v2-skeleton" style="height: 140px" />

      <section v-if="member" class="v2-card" aria-label="Member">
        <div class="v2-row" style="flex-wrap: nowrap; gap: 14px">
          <MemberAvatar :name="member.name" :photo="member.photo_url" :px="56" />
          <div style="min-width: 0; flex: 1">
            <h1 style="margin: 0; font-size: 18px; font-weight: 700">
              {{ member.name }}
            </h1>
            <p class="v2-sm v2-muted" style="margin: 2px 0 0">
              {{ heroSub }}
            </p>
          </div>
        </div>
        <div class="v2-row" style="margin-top: 14px; gap: 8px">
          <button
            v-if="!isMine"
            type="button"
            class="v2-btn"
            :disabled="claiming"
            @click="claim"
          >
            <UserPlus :size="18" aria-hidden="true" /> {{ claiming ? 'Saving…' : 'Take on as my member' }}
          </button>
          <RouterLink :to="`/members/${member.id}/check-in`" class="v2-btn primary">
            <ClipboardPlus :size="18" aria-hidden="true" /> New check-in
          </RouterLink>
          <RouterLink
            v-if="p.workoutAssignments"
            :to="{ path: '/workout/assignments/new', query: { member_id: member.id } }"
            class="v2-btn t"
          >
            <Dumbbell :size="18" aria-hidden="true" /> Assign workout
          </RouterLink>
        </div>
      </section>

      <div class="v2-grid v2-grid-4">
        <div class="v2-mini">
          <small>Weight</small>
          <b>{{ latest ? `${latest.weight} kg` : '—' }}</b>
          <small v-if="weightChangeNote">{{ weightChangeNote }}</small>
        </div>
        <div class="v2-mini">
          <small>Check-ins</small>
          <b>{{ checkIns.length }}</b>
        </div>
        <div class="v2-mini">
          <small>Visits</small>
          <b>{{ data?.stats?.visits_30_days ?? '—' }}</b>
          <small>Last 30 days</small>
        </div>
        <div class="v2-mini">
          <small>Last</small>
          <b>{{ data?.stats?.last_visit ? shortDate(data.stats.last_visit) : '—' }}</b>
        </div>
      </div>

      <section class="v2-card" aria-labelledby="trend-title">
        <div class="v2-card-head">
          <div>
            <h2 id="trend-title" class="v2-card-title">
              {{ trendLabel }} over time
            </h2>
            <p class="v2-card-sub">
              Each dot is a check-in
            </p>
          </div>
          <div class="v2-seg" role="tablist" aria-label="Measurement to chart">
            <button
              v-for="option in trendOptions"
              :key="option.key"
              type="button"
              role="tab"
              :aria-selected="trendKey === option.key"
              :class="{ 'is-on': trendKey === option.key }"
              @click="trendKey = option.key"
            >
              {{ option.label }}
            </button>
          </div>
        </div>
        <div v-if="loading" class="v2-skeleton" style="height: 200px" />
        <p v-else-if="trendValues.length < 2" class="v2-empty">
          Two or more check-ins are needed to draw a chart.
        </p>
        <LineChart v-else :values="trendValues" :aria-label="trendAria" />
      </section>

      <div class="v2-cols">
        <section class="v2-card" aria-labelledby="history-title">
          <div class="v2-card-head">
            <h2 id="history-title" class="v2-card-title">
              Check-in history
            </h2>
          </div>
          <p v-if="!loading && !checkIns.length" class="v2-empty">
            No check-ins yet.
          </p>
          <div v-else style="overflow-x: auto">
            <table style="width: 100%; border-collapse: collapse; font-size: 14px">
              <thead>
                <tr class="v2-stat-label" style="text-align: left">
                  <th style="padding: 8px">
                    Date
                  </th>
                  <th style="padding: 8px; text-align: right">
                    Weight
                  </th>
                  <th v-for="field in tableFields" :key="field.key" style="padding: 8px; text-align: right">
                    {{ field.label }}
                  </th>
                  <th style="padding: 8px">
                    Note
                  </th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="row in checkIns" :key="row.id" style="border-top: 1px solid var(--v2-line)">
                  <td class="v2-strong" style="padding: 10px 8px; white-space: nowrap">
                    {{ shortDate(row.measurement_date) }}
                  </td>
                  <td class="v2-num" style="padding: 10px 8px; text-align: right">
                    {{ row.weight }}
                  </td>
                  <td
                    v-for="field in tableFields"
                    :key="field.key"
                    class="v2-num"
                    style="padding: 10px 8px; text-align: right"
                  >
                    {{ row.measurements?.[field.key] ?? '—' }}
                  </td>
                  <td class="v2-sm v2-muted" style="padding: 10px 8px">
                    {{ row.notes || '' }}
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </section>

        <div class="v2-stack">
          <section class="v2-card" aria-labelledby="meal-title">
            <div class="v2-card-head">
              <h2 id="meal-title" class="v2-card-title">
                Meal plan
              </h2>
              <RouterLink v-if="p.mealPlans && member" :to="`/members/${member.id}/meal-plan`" class="v2-btn sm">
                {{ mealPlan ? 'Edit' : 'Add' }}
              </RouterLink>
            </div>
            <template v-if="mealPlan">
              <div class="v2-strong">
                {{ mealPlan.title }}
              </div>
              <div class="v2-sm v2-muted" style="margin-top: 4px">
                <template v-if="mealPlan.daily_calories">
                  {{ mealPlan.daily_calories.toLocaleString() }} kcal ·
                </template>
                Protein {{ mealPlan.protein_g ?? '—' }} g · Carbs {{ mealPlan.carbs_g ?? '—' }} g · Fat {{ mealPlan.fat_g ?? '—' }} g
              </div>
              <div class="v2-sm v2-muted" style="margin-top: 4px">
                {{ mealPlan.meals.length }} meals<template v-if="mealPlan.review_date">
                  · review {{ shortDate(mealPlan.review_date) }}
                </template>
              </div>
            </template>
            <p v-else class="v2-empty" style="padding: 8px 0">
              No meal plan yet.
            </p>
          </section>

          <section class="v2-card" aria-labelledby="workout-title">
            <div class="v2-card-head">
              <h2 id="workout-title" class="v2-card-title">
                Workouts
              </h2>
              <RouterLink v-if="p.workoutAssignments && member" :to="{ path: '/workout/assignments/new', query: { member_id: member.id } }" class="v2-btn sm">
                Assign
              </RouterLink>
            </div>
            <p v-if="!workouts.length" class="v2-empty" style="padding: 8px 0">
              No workout assigned.
            </p>
            <RouterLink
              v-for="w in workouts"
              :key="w.id"
              :to="`/workout/assignments/${w.id}`"
              class="v2-list-item"
            >
              <span class="v2-list-main">
                <span class="v2-list-title" style="display: block">{{ w.title || 'Workout' }}</span>
                <span class="v2-list-sub" style="display: block">From {{ shortDate(w.effective_date) }}</span>
              </span>
              <ChevronRight :size="18" aria-hidden="true" />
            </RouterLink>
          </section>

          <button
            v-if="isMine"
            type="button"
            class="v2-btn"
            :disabled="claiming"
            @click="release"
          >
            Remove from my members
          </button>
          <p v-if="claimError" class="v2-error">
            {{ claimError }}
          </p>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { useRoute } from 'vue-router';
import { ChevronRight, ClipboardPlus, Dumbbell, UserPlus } from 'lucide-vue-next';
import { apiRequest } from '../../../spa/composables/useApiClient';
import { useAppContext } from '../../../spa/composables/useAppContext';
import LineChart from '../../common/components/LineChart.vue';
import MemberAvatar from '../../common/components/MemberAvatar.vue';
import PageHeader from '../../common/components/PageHeader.vue';
import { errorMessage, shortDate } from '../../common/format';

const route = useRoute();
const ctx = useAppContext();
const p = computed(() => ctx.permissions || {});

const loading = ref(true);
const error = ref('');
const data = ref(null);
const claiming = ref(false);
const claimError = ref('');
const trendKey = ref('weight');

const member = computed(() => data.value?.member || null);
const checkIns = computed(() => data.value?.check_ins || []);
const workouts = computed(() => data.value?.workouts || []);
const mealPlan = computed(() => data.value?.meal_plan || null);
const fields = computed(() => data.value?.measurement_fields || []);
const tableFields = computed(() => fields.value.slice(0, 3));
const latest = computed(() => checkIns.value[0] || null);
const isMine = computed(() => member.value?.coach?.id === ctx.user?.id);

const heroSub = computed(() => {
  if (!member.value) return '';
  return [member.value.member_code, member.value.phone_number, member.value.joined_date ? `Joined ${shortDate(member.value.joined_date)}` : null]
    .filter(Boolean)
    .join(' · ');
});

const weightChangeNote = computed(() => {
  const list = checkIns.value;
  if (list.length < 2) return 'Since first check-in';
  const change = Math.round((list[0].weight - list[list.length - 1].weight) * 10) / 10;
  return `${change > 0 ? '+' : change < 0 ? '−' : ''}${Math.abs(change)} kg since first check-in`;
});

const trendOptions = computed(() => [{ key: 'weight', label: 'Weight' }, ...fields.value.slice(0, 3).map((f) => ({ key: f.key, label: f.label }))]);
const trendLabel = computed(() => trendOptions.value.find((o) => o.key === trendKey.value)?.label || 'Weight');
const trendValues = computed(() => [...checkIns.value]
  .reverse()
  .map((row) => ({
    label: shortDate(row.measurement_date),
    value: trendKey.value === 'weight' ? row.weight : row.measurements?.[trendKey.value],
  }))
  .filter((row) => row.value !== null && row.value !== undefined && row.value !== ''));
const trendAria = computed(() => `${trendLabel.value}: ${trendValues.value.map((v) => `${v.label} ${v.value}`).join(', ')}`);

async function load() {
  loading.value = true;
  error.value = '';
  try {
    data.value = await apiRequest(`/api/coach/members/${route.params.id}`);
  } catch (err) {
    error.value = errorMessage(err, 'Could not load this member.');
  } finally {
    loading.value = false;
  }
}

async function claim() {
  claiming.value = true;
  claimError.value = '';
  try {
    await apiRequest(`/api/coach/members/${member.value.id}/claim`, { method: 'post' });
    await load();
  } catch (err) {
    claimError.value = errorMessage(err);
  } finally {
    claiming.value = false;
  }
}

async function release() {
  claiming.value = true;
  claimError.value = '';
  try {
    await apiRequest(`/api/coach/members/${member.value.id}/claim`, { method: 'delete' });
    await load();
  } catch (err) {
    claimError.value = errorMessage(err);
  } finally {
    claiming.value = false;
  }
}

watch(() => route.params.id, (id, old) => { if (id && id !== old) load(); });
onMounted(load);
</script>
