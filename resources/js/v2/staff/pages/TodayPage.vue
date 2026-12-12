<template>
  <div>
    <ScreenHero :title="`${greeting()}, ${firstName}`" :subtitle="subtitle">
      <template #actions>
        <RouterLink v-if="p.membersCreate" to="/members/new" class="v2-btn primary">
          <UserRoundPlus :size="18" aria-hidden="true" /> New member
        </RouterLink>
      </template>
      <form
        class="v2-search"
        style="margin-top: 16px"
        role="search"
        @submit.prevent="runSearch"
      >
        <Search :size="18" aria-hidden="true" />
        <label for="staff-member-search" class="v2-sr-only">Find a member</label>
        <input
          id="staff-member-search"
          v-model="query"
          type="search"
          autocomplete="off"
          placeholder="Find a member by name, phone or ID"
          @input="onSearchInput"
        />
      </form>
    </ScreenHero>

    <div class="v2-body">
      <section
        v-if="query.trim().length >= 2"
        class="v2-card"
        aria-labelledby="search-title"
        aria-live="polite"
      >
        <div class="v2-card-head">
          <h2 id="search-title" class="v2-card-title">
            Members
          </h2>
          <RouterLink to="/members" class="v2-sm v2-strong" style="color: var(--v2-accent)">
            See all
          </RouterLink>
        </div>
        <div v-if="searching" class="v2-skeleton" style="height: 56px" />
        <p v-else-if="searchError" class="v2-error">
          {{ searchError }}
        </p>
        <p v-else-if="!results.length" class="v2-empty">
          No member matches “{{ query.trim() }}”.
        </p>
        <div v-else>
          <div v-for="member in results" :key="member.id" class="v2-list-item">
            <RouterLink :to="`/members/${member.id}`" class="v2-mini-avatar" :aria-label="`Open ${member.name}`">
              <img v-if="member.profile_photo_url" :src="member.profile_photo_url" alt="" />
              <span v-else>{{ initials(member.name) }}</span>
            </RouterLink>
            <RouterLink :to="`/members/${member.id}`" class="v2-list-main" style="color: inherit; text-decoration: none">
              <div class="v2-list-title">
                {{ member.name }}
              </div>
              <div class="v2-list-sub">
                {{ member.biometric_member_id }} · {{ member.phone_number || 'No phone' }}
              </div>
            </RouterLink>
            <span class="v2-chip" :class="expiryTone(member.days_until_payment_expiry)">{{ expiryLabel(member.days_until_payment_expiry) }}</span>
            <RouterLink v-if="p.paymentsManage" :to="{ path: '/accounting/payments/membership', query: { member: member.id } }" class="v2-btn sm">
              Renew
            </RouterLink>
          </div>
        </div>
      </section>

      <div class="v2-grid">
        <StatTile
          v-if="totals.collected !== null"
          label="Collected today"
          :icon="Wallet"
          tone="ok"
          :value="money(totals.collected)"
          :note="collectedNote"
          :loading="loading"
          :to="p.payments || p.paymentsManage ? '/money' : null"
        />
        <StatTile
          label="Visits today"
          :icon="DoorOpen"
          tone="info"
          :value="counts.visits ?? '—'"
          note="From the door scanner"
          :loading="loading"
        />
        <StatTile
          label="New members"
          :icon="UserRoundPlus"
          :value="counts.new_members ?? '—'"
          note="Joined today"
          :loading="loading"
        />
        <StatTile
          v-if="totals.expenses !== null"
          label="Expenses today"
          :icon="Receipt"
          tone="bad"
          :value="money(totals.expenses)"
          note="Paid out"
          :loading="loading"
          :to="p.expenses ? '/money?tab=expenses' : null"
        />
        <StatTile
          v-else
          label="Renewals due"
          :icon="CalendarClock"
          tone="warn"
          :value="counts.expiring ?? '—'"
          note="Ending within 7 days"
          :loading="loading"
        />
      </div>

      <section aria-labelledby="quick-title">
        <h2 id="quick-title" class="v2-sr-only">
          Quick actions
        </h2>
        <div class="v2-action-grid">
          <RouterLink v-if="p.paymentsManage" to="/accounting/payments/membership" class="v2-action">
            <span class="v2-action-icon info"><WalletCards :size="20" aria-hidden="true" /></span>Take payment
          </RouterLink>
          <RouterLink v-if="p.salesCreate" to="/sales/new" class="v2-action">
            <span class="v2-action-icon warn"><ShoppingCart :size="20" aria-hidden="true" /></span>Sell
          </RouterLink>
          <RouterLink v-if="p.expenses" to="/accounting/expenses/new" class="v2-action">
            <span class="v2-action-icon bad"><Receipt :size="20" aria-hidden="true" /></span>Add expense
          </RouterLink>
          <RouterLink v-if="p.inventoryStock" to="/inventory/stock/new" class="v2-action">
            <span class="v2-action-icon new"><PackagePlus :size="20" aria-hidden="true" /></span>Add stock
          </RouterLink>
          <RouterLink v-if="p.inventoryDisplay" to="/inventory/display" class="v2-action">
            <span class="v2-action-icon ok"><Store :size="20" aria-hidden="true" /></span>Display
          </RouterLink>
        </div>
      </section>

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

      <div class="v2-cols">
        <section class="v2-card" aria-labelledby="recent-title">
          <div class="v2-card-head">
            <div>
              <h2 id="recent-title" class="v2-card-title">
                Today at the desk
              </h2>
              <p class="v2-card-sub">
                Payments, sales and expenses, newest first
              </p>
            </div>
          </div>
          <div v-if="loading" class="v2-skeleton" style="height: 120px" />
          <p v-else-if="!recent.length" class="v2-empty">
            Nothing recorded yet today.
          </p>
          <div v-else>
            <RouterLink
              v-for="item in recent"
              :key="`${item.type}-${item.id}`"
              :to="recentLink(item)"
              class="v2-list-item"
            >
              <span class="v2-mini-avatar" :style="recentStyle(item.type)">
                <component :is="recentIcon(item.type)" :size="18" aria-hidden="true" />
              </span>
              <span class="v2-list-main">
                <span class="v2-list-title" style="display: block">{{ item.title }}</span>
                <span class="v2-list-sub" style="display: block">{{ item.subtitle }} · {{ time(item.at) }}</span>
              </span>
              <span class="v2-strong v2-num" :style="{ color: item.amount < 0 ? 'var(--v2-bad)' : 'var(--v2-ok)' }">{{ money(item.amount) }}</span>
            </RouterLink>
          </div>
        </section>

        <section class="v2-card" aria-labelledby="expiring-title">
          <div class="v2-card-head">
            <div>
              <h2 id="expiring-title" class="v2-card-title">
                Renewals due
              </h2>
              <p class="v2-card-sub">
                Ended in the last 3 days or ending within 7
              </p>
            </div>
            <span class="v2-chip warn">{{ expiring.length }}</span>
          </div>
          <div v-if="loading" class="v2-skeleton" style="height: 120px" />
          <p v-else-if="!expiring.length" class="v2-empty">
            No renewals due this week.
          </p>
          <div v-else>
            <div v-for="member in expiring" :key="member.id" class="v2-list-item">
              <RouterLink :to="`/members/${member.id}`" class="v2-list-main" style="color: inherit; text-decoration: none">
                <div class="v2-list-title">
                  {{ member.name }}
                </div>
                <div class="v2-list-sub">
                  {{ expiryLabel(member.days_left) }} · {{ shortDate(member.end_date) }}
                </div>
              </RouterLink>
              <RouterLink v-if="p.paymentsManage" :to="{ path: '/accounting/payments/membership', query: { member: member.id } }" class="v2-btn sm">
                Renew
              </RouterLink>
            </div>
          </div>
        </section>
      </div>
    </div>
  </div>
</template>

<script setup>
// v2 front desk Today. Copied from resources/js/apps/staff/pages/StaffTodayPage.vue
// and changed to the v2 design: stat tiles with icons, tinted quick actions.
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { CalendarClock, DoorOpen, PackagePlus, Receipt, Search, ShoppingCart, Store, UserRoundPlus, Wallet, WalletCards } from 'lucide-vue-next';
import { apiRequest } from '../../../spa/composables/useApiClient';
import { useAppContext } from '../../../spa/composables/useAppContext';
import ScreenHero from '../../common/components/ScreenHero.vue';
import StatTile from '../../common/components/StatTile.vue';
import { errorMessage, greeting, initials, money, shortDate, time } from '../../common/format';

const ctx = useAppContext();
const p = computed(() => ctx.permissions || {});
const firstName = computed(() => String(ctx.user?.name || '').split(' ')[0] || 'there');

const loading = ref(true);
const loadError = ref('');
const data = ref(null);

const totals = computed(() => data.value?.totals || { collected: null, expenses: null });
const counts = computed(() => data.value?.counts || {});
const recent = computed(() => data.value?.recent || []);
const expiring = computed(() => data.value?.expiring || []);

const subtitle = computed(() => new Date().toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'long' }) + ` · ${ctx.tenant?.name || ''}`);
const collectedNote = computed(() => {
  const parts = [];
  if (totals.value.payment_count !== null && totals.value.payment_count !== undefined) parts.push(plural(totals.value.payment_count, 'payment'));
  if (totals.value.sale_count !== null && totals.value.sale_count !== undefined) parts.push(plural(totals.value.sale_count, 'sale'));
  return parts.join(' · ');
});

function plural(count, word) {
  return `${count} ${word}${count === 1 ? '' : 's'}`;
}

async function load() {
  loading.value = true;
  loadError.value = '';
  try {
    data.value = await apiRequest('/api/staff/today');
  } catch (error) {
    loadError.value = errorMessage(error, 'Could not load today’s numbers.');
  } finally {
    loading.value = false;
  }
}

// ── Member search ───────────────────────────────────────────────────────────
const query = ref('');
const results = ref([]);
const searching = ref(false);
const searchError = ref('');
let searchTimer = null;
let searchSeq = 0;

function onSearchInput() {
  clearTimeout(searchTimer);
  searchTimer = setTimeout(runSearch, 250);
}

async function runSearch() {
  const term = query.value.trim();
  if (term.length < 2) {
    results.value = [];
    return;
  }
  const seq = ++searchSeq;
  searching.value = true;
  searchError.value = '';
  try {
    const response = await apiRequest('/api/members', { params: { search: term, per_page: 8 } });
    if (seq === searchSeq) results.value = response?.data || [];
  } catch (error) {
    if (seq === searchSeq) searchError.value = errorMessage(error, 'Search failed.');
  } finally {
    if (seq === searchSeq) searching.value = false;
  }
}

function expiryLabel(days) {
  if (days === null || days === undefined) return 'No plan';
  if (days < 0) return `Ended ${Math.abs(days)} d ago`;
  if (days === 0) return 'Ends today';
  return `${days} d left`;
}

function expiryTone(days) {
  if (days === null || days === undefined || days < 0) return 'bad';
  if (days <= 7) return 'warn';
  return 'ok';
}

function recentLink(item) {
  if (item.type === 'payment') return `/accounting/payments/${item.id}`;
  if (item.type === 'sale') return `/sales/${item.id}`;
  return `/accounting/expenses/${item.id}`;
}

function recentIcon(type) {
  return { payment: Wallet, sale: ShoppingCart, expense: Receipt }[type] || Wallet;
}

function recentStyle(type) {
  return {
    payment: { background: 'var(--v2-ok-bg)', color: 'var(--v2-ok)' },
    sale: { background: 'var(--v2-info-bg)', color: 'var(--v2-info)' },
    expense: { background: 'var(--v2-bad-bg)', color: 'var(--v2-bad)' },
  }[type];
}

onMounted(load);
onUnmounted(() => clearTimeout(searchTimer));
</script>
