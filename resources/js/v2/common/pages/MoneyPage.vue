<template>
  <div>
    <PageHeader title="Money" :subtitle="showAccounts ? subtitle : ''" :search="showAccounts">
      <RouterLink v-if="p.reportsDailySummary" to="/reports/daily-summary" class="v2-btn sm">
        <FileClock :size="16" aria-hidden="true" /> Close day
      </RouterLink>
      <RouterLink v-if="showAccounts && p.paymentsManage" to="/accounting/payments/membership" class="v2-btn primary">
        <WalletCards :size="18" aria-hidden="true" /> Membership payment
      </RouterLink>
      <RouterLink v-if="showAccounts && p.paymentsManage" to="/accounting/payments/new" class="v2-btn">
        <Plus :size="18" aria-hidden="true" /> Other payment
      </RouterLink>
    </PageHeader>

    <div class="v2-page v2-stack" style="gap: 14px">
      <div
        class="v2-seg"
        :class="{ fit: showAccounts }"
        role="tablist"
        aria-label="Money"
      >
        <button
          v-for="tab in tabs"
          :key="tab.id"
          type="button"
          role="tab"
          :aria-selected="active === tab.id ? 'true' : 'false'"
          :class="{ 'is-on': active === tab.id }"
          @click="setTab(tab.id)"
        >
          {{ tab.label }}
        </button>
      </div>

      <section v-if="today" class="v2-card" aria-label="Today so far">
        <div class="v2-grid-3">
          <div>
            <small class="v2-muted">In today</small>
            <b class="v2-num v2-ok" style="display: block; font-size: 18px">{{ money(today.totals.collected) }}</b>
          </div>
          <div>
            <small class="v2-muted">Out today</small>
            <b class="v2-num v2-bad" style="display: block; font-size: 18px">{{ money(today.totals.expenses) }}</b>
          </div>
          <div>
            <small class="v2-muted">Cash in till</small>
            <b class="v2-num" style="display: block; font-size: 18px">{{ money((today.totals.collected || 0) - (today.totals.expenses || 0)) }}</b>
          </div>
        </div>
      </section>

      <div v-if="!showAccounts" class="v2-row" style="gap: 8px">
        <RouterLink v-if="p.paymentsManage" to="/accounting/payments/new" class="v2-btn sm">
          <Plus :size="16" aria-hidden="true" /> Other payment
        </RouterLink>
        <RouterLink v-if="p.expenses" to="/accounting/expenses/new" class="v2-btn sm">
          <Receipt :size="16" aria-hidden="true" /> Add expense
        </RouterLink>
      </div>

      <div v-if="extraLinks.length" class="v2-row">
        <RouterLink
          v-for="link in extraLinks"
          :key="link.to"
          :to="link.to"
          class="v2-btn sm"
        >
          <component :is="link.icon" :size="16" aria-hidden="true" /> {{ link.label }}
        </RouterLink>
      </div>

      <p v-if="loadError" class="v2-error" role="alert">
        {{ loadError }}
      </p>

      <section class="v2-card flush" :aria-label="currentTab?.label">
        <DataTable
          :columns="columns"
          :rows="rows"
          :row-key="(row) => `${row.kind}-${row.id}`"
          :row-link="(row) => row.to"
          :loading="loading"
          :empty="currentTab?.empty"
          :label="currentTab?.label"
        >
          <template #cell-title="{ row }">
            <span class="v2-dtable-who">
              <LeadIcon
                class="v2-hide-sm"
                :icon="row.icon"
                :tone="row.tone"
                :size="32"
              />
              <span class="v2-dtable-who-text">
                <b>{{ row.title }}</b>
                <small class="v2-only-sm">{{ row.sub }}</small>
              </span>
            </span>
          </template>
          <template #cell-badge="{ row }">
            <span v-if="row.badge" class="v2-badge" :class="`v2-tone-${row.badgeTone}`"><i />{{ row.badge }}</span>
            <span v-else class="v2-muted">Paid</span>
          </template>
          <template #cell-amount="{ row }">
            <span class="v2-strong v2-num" :class="row.amount < 0 ? 'v2-bad' : ''">{{ money(row.amount) }}</span>
          </template>
        </DataTable>
        <ListPager :meta="meta" :loading="loading" @page="load" />
      </section>
    </div>
  </div>
</template>

<script setup>
// Money: payments, money still due, expenses and sales in one place (v2 design:
// Money). Lists come from the same endpoints as the current app; opening a row or
// a form uses the current app's screens at the same paths.
import { computed, onMounted, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { ArrowLeftRight, Banknote, FileClock, Landmark, Plus, Receipt, ShoppingBag, Ticket, WalletCards } from 'lucide-vue-next';
import { apiRequest } from '../../../spa/composables/useApiClient';
import { useAppContext } from '../../../spa/composables/useAppContext';
import DataTable from '../components/DataTable.vue';
import LeadIcon from '../components/LeadIcon.vue';
import PageHeader from '../components/PageHeader.vue';
import ListPager from '../components/ListPager.vue';
import { errorMessage, money, plural, shortDate } from '../format';

const props = defineProps({
  // Admin also sees accounts, transfers and vouchers.
  showAccounts: { type: Boolean, default: false },
});

const ctx = useAppContext();
const route = useRoute();
const router = useRouter();
const p = computed(() => ctx.permissions || {});

const tabs = computed(() => [
  (p.value.payments || p.value.paymentsManage) && { id: 'payments', label: 'Payments', empty: 'No payments yet.' },
  (p.value.payments || p.value.paymentsManage) && { id: 'due', label: 'Due', empty: 'Nothing is due. Every payment is settled.' },
  p.value.expenses && { id: 'expenses', label: 'Expenses', empty: 'No expenses yet.' },
  (p.value.salesOutstanding || p.value.salesPaid || p.value.sales) && { id: 'sales', label: 'Sales', empty: 'No sales yet.' },
].filter(Boolean));

const extraLinks = computed(() => {
  if (!props.showAccounts) return [];
  return [
    p.value.accounts && { label: 'Accounts', to: '/settings/accounts', icon: Landmark },
    p.value.accountsTransfers && { label: 'Transfers', to: '/accounting/transfers', icon: ArrowLeftRight },
    p.value.accountsTransactions && { label: 'Transactions', to: '/accounting/transactions', icon: Banknote },
    p.value.vouchersManage && { label: 'Vouchers', to: '/settings/vouchers', icon: Ticket },
  ].filter(Boolean);
});

const active = ref(tabs.value.some((tab) => tab.id === route.query.tab) ? String(route.query.tab) : (tabs.value[0]?.id || 'payments'));
const currentTab = computed(() => tabs.value.find((tab) => tab.id === active.value));

const FIRST_COLUMN = { payments: 'Member', due: 'Member', expenses: 'Category', sales: 'Customer' };
const columns = computed(() => [
  { key: 'title', label: FIRST_COLUMN[active.value] || 'Item' },
  { key: 'sub', label: 'Details', hide: 'sm', class: 'v2-muted' },
  active.value !== 'expenses' && { key: 'badge', label: 'Status' },
  { key: 'amount', label: 'Amount', align: 'end' },
].filter(Boolean));
const rows = ref([]);
const meta = ref(null);
const loading = ref(false);
const loadError = ref('');
let seq = 0;
// Today's in, out and till for the front desk (design: Staff-Money summary).
const today = ref(null);

async function loadToday() {
  if (props.showAccounts) return;
  try {
    today.value = await apiRequest('/api/staff/today');
  } catch {
    today.value = null;
  }
}

const subtitle = computed(() => (meta.value ? plural(meta.value.total, active.value === 'expenses' ? 'expense' : active.value === 'sales' ? 'sale' : 'payment') : ''));

function paymentRow(item) {
  return {
    kind: 'payment',
    id: item.id,
    to: `/accounting/payments/${item.id}`,
    icon: WalletCards,
    tone: 'ok',
    title: item.member_name,
    sub: [item.payment_plan_name || (item.is_membership ? 'Membership' : 'Payment'), item.payment_method_name, shortDate(item.payment_date)].filter(Boolean).join(' · '),
    amount: item.amount,
    badge: item.is_paid ? '' : `Due ${money(item.balance)}`,
    badgeTone: 'warn',
  };
}

function expenseRow(item) {
  return {
    kind: 'expense',
    id: item.id,
    to: `/accounting/expenses/${item.id}`,
    icon: Receipt,
    tone: 'bad',
    title: item.category,
    sub: [item.account_name, shortDate(item.expense_date), item.reference_number].filter(Boolean).join(' · '),
    amount: -Math.abs(item.amount),
  };
}

function saleRow(item) {
  const names = (item.items || []).map((line) => line.product_name).filter(Boolean);
  return {
    kind: 'sale',
    id: item.id,
    to: `/sales/${item.id}`,
    icon: ShoppingBag,
    tone: 'info',
    title: item.customer_name || 'Walk-in customer',
    sub: [names.slice(0, 2).join(', ') + (names.length > 2 ? ` +${names.length - 2}` : ''), item.payment_method_name, item.created_at].filter(Boolean).join(' · '),
    amount: item.total_amount,
    badge: item.is_paid ? '' : `Due ${money(item.balance)}`,
    badgeTone: 'warn',
  };
}

async function load(page = 1) {
  const current = ++seq;
  loading.value = true;
  loadError.value = '';
  try {
    let response;
    let mapped;
    if (active.value === 'expenses') {
      response = await apiRequest('/api/accounts/expenses', { params: { page, per_page: 20 } });
      mapped = (response?.data || []).map(expenseRow);
    } else if (active.value === 'sales') {
      response = await apiRequest('/api/sales', { params: { page, per_page: 20, status: p.value.salesPaid ? undefined : 'outstanding' } });
      mapped = (response?.data || []).map(saleRow);
    } else {
      response = await apiRequest('/api/payments', { params: { page, per_page: 20, status: active.value === 'due' ? 'outstanding' : 'all' } });
      mapped = (response?.data || []).map(paymentRow);
    }
    if (current !== seq) return;
    rows.value = mapped;
    meta.value = response?.meta || null;
  } catch (error) {
    if (current === seq) {
      rows.value = [];
      loadError.value = errorMessage(error, 'Could not load this list.');
    }
  } finally {
    if (current === seq) loading.value = false;
  }
}

function setTab(id) {
  active.value = id;
  router.replace({ query: { ...route.query, tab: id } });
  load();
}

onMounted(() => {
  load();
  loadToday();
});
</script>
