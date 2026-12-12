<template>
  <div class="v2-page">
    <PageHeader :title="title" :subtitle="subtitle">
      <RouterLink v-if="p.membersCreate" to="/members/new" class="v2-btn primary">
        <UserRoundPlus :size="18" aria-hidden="true" /> New member
      </RouterLink>
    </PageHeader>

    <label class="v2-search">
      <Search :size="20" aria-hidden="true" />
      <span class="v2-sr-only">Search members</span>
      <input
        ref="searchRef"
        v-model="query"
        type="search"
        placeholder="Name, phone or member ID"
        autocomplete="off"
        @input="onSearchInput"
      />
    </label>

    <div class="v2-chips" role="group" aria-label="Filter members">
      <button
        v-for="filter in filters"
        :key="filter.key"
        type="button"
        class="v2-chip-btn"
        :class="{ 'is-on': activeFilter === filter.key }"
        :aria-pressed="activeFilter === filter.key ? 'true' : 'false'"
        @click="setFilter(filter.key)"
      >
        {{ filter.label }}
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
              <th>ID</th>
              <th>Phone</th>
              <th>Plan</th>
              <th>Membership</th>
              <th>Last visit</th>
              <th class="num">
                Owes
              </th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="loading && !members.length">
              <td colspan="7">
                <div class="v2-skeleton" style="height: 120px" />
              </td>
            </tr>
            <tr v-else-if="!members.length">
              <td colspan="7" class="v2-empty">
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
                  style="color: inherit; text-decoration: none; flex-wrap: nowrap"
                  @click.stop
                >
                  <MemberAvatar :name="member.name" :photo="member.profile_photo_url" size="sm" />
                  <span class="v2-strong">{{ member.name }}</span>
                  <span v-if="member.is_temp" class="v2-badge new">Temp</span>
                </RouterLink>
              </td>
              <td class="v2-muted">
                {{ member.biometric_member_id || '—' }}
              </td>
              <td class="v2-muted">
                {{ member.phone_number || '—' }}
              </td>
              <td>{{ member.plan_name || '—' }}</td>
              <td>
                <span class="v2-badge" :class="memberTone(member)">{{ memberStatus(member) }}</span>
              </td>
              <td class="v2-muted">
                {{ visitLabel(member) }}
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

    <section v-else class="v2-card flush" aria-label="Members">
      <div v-if="loading && !members.length" style="padding: 16px">
        <div class="v2-skeleton" style="height: 180px" />
      </div>
      <p v-else-if="!members.length" class="v2-empty">
        {{ emptyText }}
      </p>
      <RouterLink
        v-for="member in members"
        :key="member.id"
        :to="`/members/${member.id}`"
        class="v2-list-item"
      >
        <MemberAvatar :name="member.name" :photo="member.profile_photo_url" />
        <span class="v2-list-main">
          <span class="v2-list-title" style="display: block">{{ member.name }}</span>
          <span class="v2-list-sub" style="display: block">
            {{ [member.biometric_member_id && `#${member.biometric_member_id}`, member.phone_number, member.plan_name].filter(Boolean).join(' · ') || 'No details yet' }}
          </span>
        </span>
        <span class="v2-list-end">
          <span class="v2-badge" :class="memberTone(member)">{{ memberStatus(member) }}</span>
          <span v-if="member.total_outstanding_amount > 0" class="v2-sm v2-bad v2-num">Owes {{ money(member.total_outstanding_amount) }}</span>
        </span>
      </RouterLink>
      <div v-if="meta && meta.current_page < meta.last_page" style="padding: 12px 16px">
        <button
          type="button"
          class="v2-btn block"
          :disabled="loading"
          @click="loadMore"
        >
          {{ loading ? 'Loading…' : `Show more (${meta.total - members.length} left)` }}
        </button>
      </div>
    </section>
  </div>
</template>

<script setup>
// Members, shared by the front desk (list) and admin (table) apps. Uses the same
// /api/members endpoint and filters as the current app's Members page.
import { computed, onMounted, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { Search, UserRoundPlus } from 'lucide-vue-next';
import { apiRequest } from '../../../spa/composables/useApiClient';
import { useAppContext } from '../../../spa/composables/useAppContext';
import MemberAvatar from '../components/MemberAvatar.vue';
import PageHeader from '../components/PageHeader.vue';
import ListPager from '../components/ListPager.vue';
import { errorMessage, expiryLabel, expiryTone, money, plural } from '../format';
import { filtersFor } from '../members';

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
const activeFilter = ref(filters.value.some((f) => f.key === route.query.filter) ? String(route.query.filter) : 'all');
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

function memberStatus(member) {
  if (!member.is_active) return 'Inactive';
  return expiryLabel(member.days_until_payment_expiry);
}

function memberTone(member) {
  if (!member.is_active) return '';
  return expiryTone(member.days_until_payment_expiry);
}

function visitLabel(member) {
  const days = member.days_since_last_attendance;
  if (days === null || days === undefined) return 'Never';
  if (days === 0) return 'Today';
  if (days === 1) return 'Yesterday';
  return `${days} days ago`;
}

onMounted(() => {
  load();
  if (route.query.focus === 'search') searchRef.value?.focus();
});
</script>
