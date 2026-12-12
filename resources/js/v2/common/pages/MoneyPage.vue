<template>
  <div class="v2-page">
    <PageHeader title="Money" :subtitle="subtitle">
      <RouterLink v-if="p.paymentsManage" to="/accounting/payments/membership" class="v2-btn primary">
        <WalletCards :size="18" aria-hidden="true" /> Membership payment
      </RouterLink>
      <RouterLink v-if="p.paymentsManage" to="/accounting/payments/new" class="v2-btn">
        <Plus :size="18" aria-hidden="true" /> Other payment
      </RouterLink>
      <RouterLink v-if="p.expenses" to="/accounting/expenses/new" class="v2-btn">
        <Receipt :size="18" aria-hidden="true" /> Expense
      </RouterLink>
    </PageHeader>

    <div class="v2-seg" role="tablist" aria-label="Money">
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
      <div v-if="loading && !rows.length" style="padding: 16px">
        <div class="v2-skeleton" style="height: 160px" />
      </div>
      <p v-else-if="!rows.length" class="v2-empty">
        {{ currentTab?.empty }}
      </p>
      <RouterLink
        v-for="row in rows"
        :key="`${row.kind}-${row.id}`"
        :to="row.to"
        class="v2-list-item"
      >
        <span class="v2-mini-avatar" :style="iconStyle(row)">
          <component :is="row.icon" :size="18" aria-hidden="true" />
        </span>
        <span class="v2-list-main">
          <span class="v2-list-title" style="display: block">{{ row.title }}</span>
          <span class="v2-list-sub" style="display: block">{{ row.sub }}</span>
        </span>
        <span class="v2-list-end">
          <span class="v2-strong v2-num" :class="row.amount < 0 ? 'v2-bad' : ''">{{ money(row.amount) }}</span>
          <span v-if="row.badge" class="v2-badge" :class="row.badgeTone">{{ row.badge }}</span>
        </span>
      </RouterLink>
      <ListPager :meta="meta" :loading="loading" @page="load" />
    </section>
  </div>
</template>

<script setup>
// Money: payments, money still due, expenses and sales in one place (v2 design:
// Money). Lists come from the same endpoints as the current app; opening a row or
// a form uses the current app's screens at the same paths.
import { computed, onMounted, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { ArrowLeftRight, Banknote, Landmark, Plus, Receipt, ShoppingBag, Ticket, WalletCards } from 'lucide-vue-next';
import { apiRequest } from '../../../spa/composables/useApiClient';
import { useAppContext } from '../../../spa/composables/useAppContext';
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
const rows = ref([]);
const meta = ref(null);
const loading = ref(false);
const loadError = ref('');
let seq = 0;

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

const TONES = {
  ok: { background: 'var(--v2-ok-bg)', color: 'var(--v2-ok)' },
  bad: { background: 'var(--v2-bad-bg)', color: 'var(--v2-bad)' },
  info: { background: 'var(--v2-info-bg)', color: 'var(--v2-info)' },
};

function iconStyle(row) {
  return TONES[row.tone] || null;
}

onMounted(load);
</script>
