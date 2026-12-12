<template>
  <div>
    <PageHeader :title="pageTitle" :subtitle="pageSub" />

    <div class="v2-page v2-stack" style="gap: 12px">
      <div class="v2-seg" role="tablist" :aria-label="meals ? 'Meal plans' : 'Which members'">
        <button
          v-for="option in scopes"
          :key="option.value"
          type="button"
          role="tab"
          :aria-selected="scope === option.value ? 'true' : 'false'"
          :class="{ 'is-on': scope === option.value }"
          @click="setScope(option.value)"
        >
          {{ option.label }}
        </button>
      </div>

      <form
        v-if="!meals"
        class="v2-search"
        role="search"
        @submit.prevent="load(1)"
      >
        <Search :size="18" aria-hidden="true" />
        <label for="coach-search" class="v2-sr-only">Search members</label>
        <input
          id="coach-search"
          v-model="search"
          type="search"
          autocomplete="off"
          placeholder="Search by name, phone or ID"
          @input="onInput"
        />
      </form>

      <p v-if="error" class="v2-error">
        {{ error }}
      </p>

      <section class="v2-card flush" aria-live="polite" :aria-busy="loading">
        <div v-if="loading && !shown.length" class="v2-card-pad">
          <div class="v2-skeleton" style="height: 200px" />
        </div>
        <div v-else-if="!shown.length" class="v2-empty">
          <template v-if="meals">
            {{ scope === 'needs' ? 'Every one of your members has a meal plan.' : 'None of your members has a meal plan yet.' }}
          </template>
          <template v-else-if="scope === 'mine' && !search">
            You have no members yet. Open <strong>All members</strong> and take someone on.
          </template>
          <template v-else-if="scope === 'due'">
            Everyone on your list has a recent check-in.
          </template>
          <template v-else>
            No member matches “{{ search }}”.
          </template>
        </div>
        <CoachMemberRow
          v-for="member in shown"
          v-else
          :key="member.id"
          :member="member"
          :show-coach="scope === 'all'"
          :to="rowLink(member)"
        />
        <div v-if="!meals && meta.last_page > 1" class="v2-pager">
          <span>Page {{ meta.current_page }} of {{ meta.last_page }} · {{ meta.total }} members</span>
          <span class="v2-row">
            <button
              type="button"
              class="v2-btn sm"
              :disabled="meta.current_page <= 1 || loading"
              @click="load(meta.current_page - 1)"
            >
              Previous
            </button>
            <button
              type="button"
              class="v2-btn sm"
              :disabled="meta.current_page >= meta.last_page || loading"
              @click="load(meta.current_page + 1)"
            >
              Next
            </button>
          </span>
        </div>
      </section>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { Search } from 'lucide-vue-next';
import { apiRequest } from '../../../spa/composables/useApiClient';
import PageHeader from '../../common/components/PageHeader.vue';
import { errorMessage } from '../../common/format';
import CoachMemberRow from '../CoachMemberRow.vue';

const props = defineProps({
  // Meals tab: your members split by whether they have a meal plan.
  meals: { type: Boolean, default: false },
});

const route = useRoute();
const router = useRouter();

const scopes = props.meals
  ? [{ value: 'needs', label: 'Needs a plan' }, { value: 'has', label: 'Has a plan' }]
  : [{ value: 'mine', label: 'My members' }, { value: 'due', label: 'Check-in due' }, { value: 'all', label: 'All members' }];
const scopeIds = scopes.map((option) => option.value);

const scope = ref(scopeIds.includes(route.query.scope) ? route.query.scope : scopes[0].value);
const search = ref('');
const members = ref([]);
const meta = ref({ current_page: 1, last_page: 1, total: 0 });
const loading = ref(false);
const error = ref('');
const picking = computed(() => route.query.pick === 'check-in');
const pageTitle = computed(() => {
  if (props.meals) return 'Meals';
  return picking.value ? 'Who are you checking in?' : 'Members';
});
const pageSub = computed(() => {
  if (props.meals) return 'Meal plans for your members';
  return picking.value ? 'Pick a member to record weight and measurements' : '';
});
const shown = computed(() => {
  if (!props.meals) return members.value;
  return members.value.filter((member) => (scope.value === 'needs' ? !member.has_meal_plan : member.has_meal_plan));
});

function rowLink(member) {
  if (props.meals) return `/members/${member.id}/meal-plan`;
  return picking.value ? `/members/${member.id}/check-in` : `/members/${member.id}`;
}
let timer = null;
let seq = 0;

function setScope(value) {
  scope.value = value;
  router.replace({ query: { ...route.query, scope: value } });
  if (!props.meals) load(1);
}

function onInput() {
  clearTimeout(timer);
  timer = setTimeout(() => {
    // Searching looks through the whole gym, not only your list.
    if (search.value.trim() && scope.value !== 'all') scope.value = 'all';
    load(1);
  }, 250);
}

// Meals: all of your members (up to 10 pages of 50), split on the page.
async function loadMeals() {
  const current = ++seq;
  loading.value = true;
  error.value = '';
  try {
    const all = [];
    for (let page = 1; page <= 10; page += 1) {
      const response = await apiRequest('/api/coach/members', { params: { scope: 'mine', page, per_page: 50 } });
      if (current !== seq) return;
      all.push(...(response.data || []));
      if (!response.meta || response.meta.current_page >= response.meta.last_page) break;
    }
    members.value = all;
  } catch (err) {
    if (current === seq) error.value = errorMessage(err, 'Could not load members.');
  } finally {
    if (current === seq) loading.value = false;
  }
}

async function load(page = 1) {
  if (props.meals) {
    loadMeals();
    return;
  }
  const current = ++seq;
  loading.value = true;
  error.value = '';
  try {
    const response = await apiRequest('/api/coach/members', {
      params: { scope: scope.value, search: search.value.trim() || undefined, page, per_page: 20 },
    });
    if (current !== seq) return;
    members.value = response.data || [];
    meta.value = response.meta || meta.value;
  } catch (err) {
    if (current === seq) error.value = errorMessage(err, 'Could not load members.');
  } finally {
    if (current === seq) loading.value = false;
  }
}

watch(() => route.query.scope, (value) => {
  if (scopeIds.includes(value) && value !== scope.value) {
    scope.value = value;
    if (!props.meals) load(1);
  }
});

onMounted(() => load(1));
onUnmounted(() => clearTimeout(timer));
</script>
