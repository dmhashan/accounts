<template>
  <div>
    <ScreenHero :title="`${greeting()}, ${firstName}`" :subtitle="subtitle">
      <template #actions>
        <RouterLink v-if="p.membersCreate" to="/members/new" class="ra-btn light">
          <UserRoundPlus :size="18" aria-hidden="true" /> New member
        </RouterLink>
      </template>
      <form
        class="ra-search"
        style="margin-top: 16px"
        role="search"
        @submit.prevent="runSearch"
      >
        <Search :size="18" aria-hidden="true" />
        <label for="staff-member-search" class="ra-sr-only">Find a member</label>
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

    <div class="ra-body">
      <section
        v-if="query.trim().length >= 2"
        class="ra-card"
        aria-labelledby="search-title"
        aria-live="polite"
      >
        <div class="ra-card-head">
          <h2 id="search-title" class="ra-card-title">
            Members
          </h2>
          <RouterLink to="/members" class="ra-sm ra-strong" style="color: var(--ra-accent)">
            See all
          </RouterLink>
        </div>
        <div v-if="searching" class="ra-skeleton" style="height: 56px" />
        <p v-else-if="searchError" class="ra-error">
          {{ searchError }}
        </p>
        <p v-else-if="!results.length" class="ra-empty">
          No member matches “{{ query.trim() }}”.
        </p>
        <div v-else>
          <div v-for="member in results" :key="member.id" class="ra-list-item">
            <RouterLink :to="`/members/${member.id}`" class="ra-mini-avatar" :aria-label="`Open ${member.name}`">
              <img v-if="member.profile_photo_url" :src="member.profile_photo_url" alt="" />
              <span v-else>{{ initials(member.name) }}</span>
            </RouterLink>
            <RouterLink :to="`/members/${member.id}`" class="ra-list-main" style="color: inherit; text-decoration: none">
              <div class="ra-list-title">
                {{ member.name }}
              </div>
              <div class="ra-list-sub">
                {{ member.biometric_member_id }} · {{ member.phone_number || 'No phone' }}
              </div>
            </RouterLink>
            <span class="ra-chip" :class="expiryTone(member.days_until_payment_expiry)">{{ expiryLabel(member.days_until_payment_expiry) }}</span>
            <RouterLink v-if="p.paymentsManage" :to="{ path: '/accounting/payments/membership', query: { member: member.id } }" class="ra-btn sm">
              Renew
            </RouterLink>
          </div>
        </div>
      </section>

      <div class="ra-grid">
        <StatCard
          v-if="totals.collected !== null"
          label="Collected today"
          :value="money(totals.collected)"
          :note="collectedNote"
          :loading="loading"
        />
        <StatCard
          label="Visits today"
          :value="counts.visits ?? '—'"
          note="From the door scanner"
          :loading="loading"
        />
        <StatCard
          label="New members"
          :value="counts.new_members ?? '—'"
          note="Joined today"
          :loading="loading"
        />
        <StatCard
          v-if="totals.expenses !== null"
          label="Expenses today"
          :value="money(totals.expenses)"
          note="Paid out"
          :loading="loading"
        />
        <StatCard
          v-else
          label="Renewals due"
          :value="counts.expiring ?? '—'"
          note="Ending within 7 days"
          :loading="loading"
        />
      </div>

      <section aria-labelledby="quick-title">
        <h2 id="quick-title" class="ra-sr-only">
          Quick actions
        </h2>
        <div class="ra-action-grid">
          <RouterLink v-if="p.paymentsManage" to="/accounting/payments/membership" class="ra-action">
            <span class="ra-action-icon" style="background: #2563eb"><WalletCards :size="20" aria-hidden="true" /></span>Take payment
          </RouterLink>
          <RouterLink v-if="p.salesCreate" to="/sales/new" class="ra-action">
            <span class="ra-action-icon" style="background: #ea580c"><ShoppingCart :size="20" aria-hidden="true" /></span>Sell
          </RouterLink>
          <RouterLink v-if="p.expenses" to="/accounting/expenses/new" class="ra-action">
            <span class="ra-action-icon" style="background: #b91c1c"><Receipt :size="20" aria-hidden="true" /></span>Add expense
          </RouterLink>
          <RouterLink v-if="p.inventoryStock" to="/inventory/stock/new" class="ra-action">
            <span class="ra-action-icon" style="background: #7c3aed"><PackagePlus :size="20" aria-hidden="true" /></span>Add stock
          </RouterLink>
          <RouterLink v-if="p.inventoryDisplay" to="/inventory/display" class="ra-action">
            <span class="ra-action-icon" style="background: #0f766e"><Store :size="20" aria-hidden="true" /></span>Display
          </RouterLink>
        </div>
      </section>

      <p v-if="loadError" class="ra-error">
        {{ loadError }} <button
          type="button"
          class="ra-btn sm"
          style="margin-left: 8px"
          @click="load"
        >
          Try again
        </button>
      </p>

      <div class="ra-cols">
        <section class="ra-card" aria-labelledby="recent-title">
          <div class="ra-card-head">
            <div>
              <h2 id="recent-title" class="ra-card-title">
                Today at the desk
              </h2>
              <p class="ra-card-sub">
                Payments, sales and expenses, newest first
              </p>
            </div>
          </div>
          <div v-if="loading" class="ra-skeleton" style="height: 120px" />
          <p v-else-if="!recent.length" class="ra-empty">
            Nothing recorded yet today.
          </p>
          <div v-else>
            <RouterLink
              v-for="item in recent"
              :key="`${item.type}-${item.id}`"
              :to="recentLink(item)"
              class="ra-list-item"
            >
              <span class="ra-mini-avatar" :style="recentStyle(item.type)">
                <component :is="recentIcon(item.type)" :size="18" aria-hidden="true" />
              </span>
              <span class="ra-list-main">
                <span class="ra-list-title" style="display: block">{{ item.title }}</span>
                <span class="ra-list-sub" style="display: block">{{ item.subtitle }} · {{ time(item.at) }}</span>
              </span>
              <span class="ra-strong ra-num" :style="{ color: item.amount < 0 ? 'var(--ra-bad)' : 'var(--ra-ok)' }">{{ money(item.amount) }}</span>
            </RouterLink>
          </div>
        </section>

        <section class="ra-card" aria-labelledby="expiring-title">
          <div class="ra-card-head">
            <div>
              <h2 id="expiring-title" class="ra-card-title">
                Renewals due
              </h2>
              <p class="ra-card-sub">
                Ended in the last 3 days or ending within 7
              </p>
            </div>
            <span class="ra-chip warn">{{ expiring.length }}</span>
          </div>
          <div v-if="loading" class="ra-skeleton" style="height: 120px" />
          <p v-else-if="!expiring.length" class="ra-empty">
            No renewals due this week.
          </p>
          <div v-else>
            <div v-for="member in expiring" :key="member.id" class="ra-list-item">
              <RouterLink :to="`/members/${member.id}`" class="ra-list-main" style="color: inherit; text-decoration: none">
                <div class="ra-list-title">
                  {{ member.name }}
                </div>
                <div class="ra-list-sub">
                  {{ expiryLabel(member.days_left) }} · {{ shortDate(member.end_date) }}
                </div>
              </RouterLink>
              <RouterLink v-if="p.paymentsManage" :to="{ path: '/accounting/payments/membership', query: { member: member.id } }" class="ra-btn sm">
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
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { PackagePlus, Receipt, Search, ShoppingCart, Store, UserRoundPlus, Wallet, WalletCards } from 'lucide-vue-next';
import { apiRequest } from '../../../spa/composables/useApiClient';
import { useAppContext } from '../../../spa/composables/useAppContext';
import ScreenHero from '../../shared/ScreenHero.vue';
import StatCard from '../../shared/StatCard.vue';
import { errorMessage, greeting, initials, money, shortDate, time } from '../../shared/format';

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
    payment: { background: '#dbeafe', color: '#1d4ed8' },
    sale: { background: '#ffedd5', color: '#c2410c' },
    expense: { background: '#fee2e2', color: '#b91c1c' },
  }[type];
}

onMounted(load);
onUnmounted(() => clearTimeout(searchTimer));
</script>
