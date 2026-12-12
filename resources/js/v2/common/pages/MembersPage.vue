<template>
  <div>
    <PageHeader :title="title" :subtitle="layout === 'table' ? subtitle : ''" :search="false">
      <button
        type="button"
        class="v2-ib o"
        :class="{ 'is-on': showAllFilters }"
        aria-label="More filters"
        :aria-pressed="showAllFilters ? 'true' : 'false'"
        @click="showAllFilters = !showAllFilters"
      >
        <SlidersHorizontal :size="18" aria-hidden="true" />
      </button>
      <RouterLink
        v-if="p.membersCreate"
        to="/members/new"
        class="v2-btn primary"
        :class="{ 'icon-only': layout !== 'table' }"
        aria-label="Add member"
      >
        <Plus :size="18" aria-hidden="true" /><span v-if="layout === 'table'">Add member</span>
      </RouterLink>
    </PageHeader>

    <div class="v2-page v2-stack" style="gap: 12px">
      <label class="v2-search">
        <Search :size="18" aria-hidden="true" />
        <span class="v2-sr-only">Search members</span>
        <input
          ref="searchRef"
          v-model="query"
          type="search"
          :placeholder="counts.all != null ? `Search all ${counts.all} members` : 'Search name, phone or card no.'"
          autocomplete="off"
          @input="onSearchInput"
        />
        <ScanLine :size="18" aria-hidden="true" />
      </label>

      <div
        class="v2-chips"
        role="group"
        aria-label="Filter members"
      >
        <button
          v-for="filter in visibleFilters"
          :key="filter.key"
          type="button"
          class="v2-chip-btn"
          :class="{ 'is-on': activeFilter === filter.key }"
          :aria-pressed="activeFilter === filter.key ? 'true' : 'false'"
          @click="setFilter(filter.key)"
        >
          {{ filter.label }}<em v-if="counts[filter.key] != null">{{ counts[filter.key] }}</em>
        </button>
      </div>

      <p v-if="loadError" class="v2-error" role="alert">
        {{ loadError }}
      </p>

      <!-- Table on wide screens (admin), list everywhere else -->
      <section v-if="layout === 'table'" class="v2-card flush" aria-label="Members">
        <div class="v2-table-wrap">
          <table class="v2-table">
            <thead>
              <tr>
                <th>Member</th>
                <th class="v2-hide-sm">
                  Plan
                </th>
                <th class="v2-hide-sm">
                  Valid until
                </th>
                <th>Status</th>
                <th class="num">
                  Due
                </th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="loading && !members.length">
                <td colspan="5">
                  <div class="v2-skeleton" style="height: 120px" />
                </td>
              </tr>
              <tr v-else-if="!members.length">
                <td colspan="5" class="v2-empty">
                  {{ emptyText }}
                </td>
              </tr>
              <tr
                v-for="member in members"
                :key="member.id"
                class="is-link"
                @click="open(member)"
              >
                <td>
                  <RouterLink
                    :to="`/members/${member.id}`"
                    class="v2-row"
                    style="color: inherit; text-decoration: none; flex-wrap: nowrap; gap: 10px"
                    @click.stop
                  >
                    <MemberAvatar :name="member.name" :photo="member.profile_photo_url" :px="32" />
                    <span style="min-width: 0">
                      <b style="display: block; font-weight: 600">{{ member.name }}</b>
                      <small class="v2-muted">{{ member.phone_number || (member.biometric_member_id && `#${member.biometric_member_id}`) || '' }}</small>
                    </span>
                  </RouterLink>
                </td>
                <td class="v2-hide-sm">
                  {{ member.plan_name || '—' }}
                </td>
                <td class="v2-muted v2-hide-sm">
                  {{ member.membership_expiry_date ? shortDate(member.membership_expiry_date) : '—' }}
                </td>
                <td>
                  <span class="v2-badge" :class="`v2-tone-${status(member).tone}`"><i />{{ status(member).label }}</span>
                </td>
                <td class="num" :class="{ 'v2-bad': member.total_outstanding_amount > 0 }">
                  {{ member.total_outstanding_amount > 0 ? money(member.total_outstanding_amount) : '—' }}
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        <ListPager :meta="meta" :loading="loading" @page="load" />
      </section>

      <template v-else>
        <section class="v2-card flush" aria-label="Members">
          <div v-if="loading && !members.length" class="v2-card-pad">
            <div class="v2-skeleton" style="height: 180px" />
          </div>
          <p v-else-if="!members.length" class="v2-empty">
            {{ emptyText }}
          </p>
          <ListRow
            v-for="member in members"
            :key="member.id"
            :title="member.name"
            :sub="rowSub(member)"
            :to="`/members/${member.id}`"
          >
            <template #lead>
              <MemberAvatar :name="member.name" :photo="member.profile_photo_url" />
            </template>
            <span class="v2-badge" :class="`v2-tone-${status(member).tone}`"><i />{{ status(member).label }}</span>
          </ListRow>
        </section>
        <p v-if="meta" class="v2-sm v2-muted" style="text-align: center; margin: 0">
          Showing {{ members.length }} of {{ meta.total }}
        </p>
        <button
          v-if="meta && meta.current_page < meta.last_page"
          type="button"
          class="v2-btn full"
          :disabled="loading"
          @click="loadMore"
        >
          {{ loading ? 'Loading…' : 'Show more' }}
        </button>
      </template>
    </div>
  </div>
</template>

<script setup>
// Members, shared by the front desk (list) and admin (table) apps. Uses the same
// /api/members endpoint and filters as the current app's Members page.
import { computed, onMounted, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { Plus, ScanLine, Search, SlidersHorizontal } from 'lucide-vue-next';
import { apiRequest } from '../../../spa/composables/useApiClient';
import { useAppContext } from '../../../spa/composables/useAppContext';
import ListRow from '../components/ListRow.vue';
import MemberAvatar from '../components/MemberAvatar.vue';
import PageHeader from '../components/PageHeader.vue';
import ListPager from '../components/ListPager.vue';
import { errorMessage, money, plural, shortDate } from '../format';
import { FILTER_ALIASES, filtersFor } from '../members';

const props = defineProps({
  layout: { type: String, default: 'list' },
  title: { type: String, default: 'Members' },
});

const ctx = useAppContext();
const route = useRoute();
const router = useRouter();
const p = computed(() => ctx.permissions || {});
const filters = computed(() => filtersFor(p.value));

const searchRef = ref(null);
const query = ref(String(route.query.search || ''));
const askedFilter = FILTER_ALIASES[route.query.filter] || route.query.filter;
const activeFilter = ref(filters.value.some((f) => f.key === askedFilter) ? String(askedFilter) : 'all');
// The design shows five chips; the rest open with the filter button.
const showAllFilters = ref(filters.value.findIndex((f) => f.key === activeFilter.value) > 4);
const visibleFilters = computed(() => (showAllFilters.value ? filters.value : filters.value.slice(0, 5)));
const counts = ref({});
const members = ref([]);
const meta = ref(null);
const loading = ref(false);
const loadError = ref('');
let searchTimer = null;
let seq = 0;

const subtitle = computed(() => (meta.value ? plural(meta.value.total, 'member') : ''));
const emptyText = computed(() => (query.value.trim() ? `No members match “${query.value.trim()}”.` : 'No members in this list.'));

function params(page) {
  const filter = filters.value.find((f) => f.key === activeFilter.value) || filters.value[0];
  return {
    page,
    per_page: props.layout === 'table' ? 20 : 25,
    search: query.value.trim() || undefined,
    is_temp: '0',
    ...filter.params,
  };
}

async function load(page = 1, append = false) {
  const current = ++seq;
  loading.value = true;
  loadError.value = '';
  try {
    const response = await apiRequest('/api/members', { params: params(page) });
    if (current !== seq) return;
    members.value = append ? [...members.value, ...(response?.data || [])] : (response?.data || []);
    meta.value = response?.meta || null;
  } catch (error) {
    if (current === seq) loadError.value = errorMessage(error, 'Could not load members.');
  } finally {
    if (current === seq) loading.value = false;
  }
}

function loadMore() {
  if (meta.value) load(meta.value.current_page + 1, true);
}

function syncQuery() {
  router.replace({ query: { ...route.query, search: query.value.trim() || undefined, filter: activeFilter.value === 'all' ? undefined : activeFilter.value } });
}

function onSearchInput() {
  clearTimeout(searchTimer);
  searchTimer = setTimeout(() => {
    syncQuery();
    load();
  }, 300);
}

function setFilter(key) {
  activeFilter.value = key;
  syncQuery();
  load();
}

function open(member) {
  router.push(`/members/${member.id}`);
}

function status(member) {
  const days = member.days_until_payment_expiry;
  if (!member.is_active) return { label: 'Inactive', tone: 'nu' };
  if (days === null || days === undefined) return { label: 'No plan', tone: 'nu' };
  if (days < 0) return { label: 'Expired', tone: 'bad' };
  if (days === 0) return { label: 'Expires today', tone: 'warn' };
  if (days <= 7) return { label: 'Expiring', tone: 'warn' };
  if (member.total_outstanding_amount > 0) return { label: 'Due', tone: 'bad' };
  return { label: 'Active', tone: 'ok' };
}

function rowSub(member) {
  const days = member.days_until_payment_expiry;
  let when = '';
  if (member.membership_expiry_date) {
    when = days < 0 ? `expired ${shortDate(member.membership_expiry_date)}` : `expires ${shortDate(member.membership_expiry_date)}`;
  }
  return [member.plan_name, when].filter(Boolean).join(' · ') || member.phone_number || 'No plan yet';
}

// Numbers on the All, Expiring and Due chips, one small request each.
async function loadCounts() {
  const wanted = filters.value.filter((filter) => filter.count);
  const results = await Promise.allSettled(wanted.map((filter) => apiRequest('/api/members', {
    params: { page: 1, per_page: 1, is_temp: '0', ...filter.params },
  })));
  const next = {};
  results.forEach((result, index) => {
    if (result.status === 'fulfilled' && result.value?.meta) next[wanted[index].key] = result.value.meta.total;
  });
  counts.value = next;
}

onMounted(() => {
  load();
  loadCounts();
  if (route.query.focus === 'search') searchRef.value?.focus();
});
</script>
