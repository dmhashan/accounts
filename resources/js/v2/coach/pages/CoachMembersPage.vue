<template>
  <div>
    <ScreenHero :title="picking ? 'Who are you checking in?' : 'Members'" :subtitle="picking ? 'Pick a member to record weight and measurements' : 'Your members first. Search to find anyone in the gym.'">
      <form
        class="v2-search"
        style="margin-top: 16px"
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
    </ScreenHero>

    <div class="v2-body">
      <div class="v2-card" style="padding: 10px">
        <div class="v2-seg" role="tablist" aria-label="Which members">
          <button
            v-for="option in scopes"
            :key="option.value"
            type="button"
            role="tab"
            :aria-selected="scope === option.value"
            :class="{ 'is-on': scope === option.value }"
            @click="setScope(option.value)"
          >
            {{ option.label }}
          </button>
        </div>
      </div>

      <section class="v2-card" aria-live="polite" :aria-busy="loading">
        <p v-if="error" class="v2-error">
          {{ error }}
        </p>
        <div v-else-if="loading && !members.length" class="v2-skeleton" style="height: 200px" />
        <div v-else-if="!members.length" class="v2-empty">
          <template v-if="scope === 'mine' && !search">
            You have no members yet. Open <strong>All members</strong> and take someone on.
          </template>
          <template v-else-if="scope === 'due'">
            Everyone on your list has a recent check-in.
          </template>
          <template v-else>
            No member matches “{{ search }}”.
          </template>
        </div>
        <div v-else>
          <CoachMemberRow
            v-for="member in members"
            :key="member.id"
            :member="member"
            :show-coach="scope === 'all'"
            :to="picking ? `/members/${member.id}/check-in` : `/members/${member.id}`"
          />
        </div>
        <div v-if="meta.last_page > 1" style="display: flex; justify-content: space-between; align-items: center; margin-top: 12px">
          <button
            type="button"
            class="v2-btn sm"
            :disabled="meta.current_page <= 1 || loading"
            @click="load(meta.current_page - 1)"
          >
            Previous
          </button>
          <span class="v2-sm v2-muted">Page {{ meta.current_page }} of {{ meta.last_page }} · {{ meta.total }} members</span>
          <button
            type="button"
            class="v2-btn sm"
            :disabled="meta.current_page >= meta.last_page || loading"
            @click="load(meta.current_page + 1)"
          >
            Next
          </button>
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
import ScreenHero from '../../common/components/ScreenHero.vue';
import { errorMessage } from '../../common/format';
import CoachMemberRow from '../CoachMemberRow.vue';

const route = useRoute();
const router = useRouter();

const scopes = [
  { value: 'mine', label: 'My members' },
  { value: 'due', label: 'Check-in due' },
  { value: 'all', label: 'All members' },
];

const scope = ref(['mine', 'due', 'all'].includes(route.query.scope) ? route.query.scope : 'mine');
const search = ref('');
const members = ref([]);
const meta = ref({ current_page: 1, last_page: 1, total: 0 });
const loading = ref(false);
const error = ref('');
const picking = computed(() => route.query.pick === 'check-in');
let timer = null;
let seq = 0;

function setScope(value) {
  scope.value = value;
  router.replace({ query: { ...route.query, scope: value } });
  load(1);
}

function onInput() {
  clearTimeout(timer);
  timer = setTimeout(() => {
    // Searching looks through the whole gym, not only your list.
    if (search.value.trim() && scope.value !== 'all') scope.value = 'all';
    load(1);
  }, 250);
}

async function load(page = 1) {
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
  if (['mine', 'due', 'all'].includes(value) && value !== scope.value) {
    scope.value = value;
    load(1);
  }
});

onMounted(() => load(1));
onUnmounted(() => clearTimeout(timer));
</script>
