<template>
  <div>
    <PageHeader home :title="`Hi ${firstName}`" :subtitle="`Coach · ${subtitle}`">
      <RouterLink
        :to="{ path: '/members', query: { pick: 'check-in' } }"
        class="v2-ib a"
        aria-label="New check-in"
      >
        <ClipboardPlus :size="18" aria-hidden="true" />
      </RouterLink>
    </PageHeader>

    <div class="v2-page v2-stack">
      <p v-if="loadError" class="v2-error">
        {{ loadError }}
        <button
          type="button"
          class="v2-btn sm"
          style="margin-left: 8px"
          @click="load"
        >
          Try again
        </button>
      </p>

      <div class="v2-grid v2-grid-4">
        <StatTile
          :icon="Users"
          label="My members"
          :value="counts.my_members ?? '—'"
          note="You are their coach"
          :loading="loading"
          to="/members?scope=mine"
        />
        <StatTile
          :icon="Dumbbell"
          label="Trained this week"
          :value="counts.trained_this_week ?? '—'"
          :note="weekNote"
          tone="ok"
          :loading="loading"
        />
        <StatTile
          :icon="ClipboardCheck"
          label="Check-ins due"
          :value="counts.check_ins_due ?? '—'"
          :note="`Not measured in ${DUE_DAYS} days`"
          :tone="counts.check_ins_due ? 'warn' : ''"
          :loading="loading"
          to="/members?scope=due"
        />
        <StatTile
          :icon="Utensils"
          label="No meal plan"
          :value="counts.without_meal_plan ?? '—'"
          note="Of your members"
          :loading="loading"
          to="/meals"
        />
      </div>

      <div class="v2-cols2">
        <section class="v2-card flush" aria-labelledby="in-today">
          <div class="v2-card-head">
            <h2 id="in-today" class="v2-card-title">
              Your members in today
            </h2>
            <span class="v2-badge v2-tone-info"><i />{{ inToday.length }}</span>
          </div>
          <div v-if="loading" class="v2-card-pad">
            <div class="v2-skeleton" style="height: 120px" />
          </div>
          <p v-else-if="!inToday.length" class="v2-empty">
            None of your members has come in yet today.
          </p>
          <CoachMemberRow
            v-for="member in inToday"
            v-else
            :key="member.id"
            :member="member"
          />
        </section>

        <section class="v2-card" aria-labelledby="visits-title">
          <div class="v2-card-head">
            <h2 id="visits-title" class="v2-card-title">
              Visits, last 7 days
            </h2>
          </div>
          <div v-if="loading" class="v2-skeleton" style="height: 140px" />
          <MiniBars
            v-else
            :rows="visitRows"
            :label="visitsLabel"
          />
        </section>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import { ClipboardCheck, ClipboardPlus, Dumbbell, Users, Utensils } from 'lucide-vue-next';
import { apiRequest } from '../../../spa/composables/useApiClient';
import { useAppContext } from '../../../spa/composables/useAppContext';
import MiniBars from '../../common/components/MiniBars.vue';
import PageHeader from '../../common/components/PageHeader.vue';
import StatTile from '../../common/components/StatTile.vue';
import { errorMessage } from '../../common/format';
import CoachMemberRow from '../CoachMemberRow.vue';

const DUE_DAYS = 30;

const ctx = useAppContext();
const firstName = computed(() => String(ctx.user?.name || '').split(' ')[0] || 'coach');
const subtitle = computed(() => new Date().toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'long' }));

const loading = ref(true);
const loadError = ref('');
const data = ref(null);

const counts = computed(() => data.value?.counts || {});
const inToday = computed(() => data.value?.in_today || []);
const visitRows = computed(() => (data.value?.visits_by_day || []).map((row, i, all) => ({
  label: i === all.length - 1 ? 'Today' : new Date(`${row.date}T00:00:00`).toLocaleDateString('en-GB', { weekday: 'short' }),
  value: row.visits,
})));
const visitsLabel = computed(() => visitRows.value.map((r) => `${r.label} ${r.value}`).join(', '));
const weekNote = computed(() => {
  const total = counts.value.my_members;
  if (!total) return 'Last 7 days';
  return `${Math.round((counts.value.trained_this_week / total) * 100)}% of your members`;
});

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
