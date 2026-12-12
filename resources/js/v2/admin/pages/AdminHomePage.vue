<template>
  <div>
    <PageHeader
      home
      search
      :title="`${greeting()}, ${firstName}`"
      :subtitle="`${data?.month_label || 'This month'} so far · ${ctx.tenant?.name || ''}`"
    >
      <RouterLink
        v-if="p.notifications"
        to="/settings/notifications"
        class="v2-ib o"
        aria-label="Notifications"
      >
        <Bell :size="18" aria-hidden="true" />
      </RouterLink>
      <RouterLink v-if="p.reportsDailySummary" to="/reports/daily-summary" class="v2-btn primary">
        Daily summary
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
          v-if="loading || data?.money"
          :icon="Banknote"
          label="Income this month"
          :value="money(data?.money?.income)"
          :note="`Today ${money(data?.money?.today_income)}`"
          tone="ok"
          :loading="loading"
          to="/money"
        />
        <StatTile
          :icon="UsersRound"
          label="Active members"
          :value="data?.members?.active ?? '—'"
          :note="`${data?.members?.new_this_month ?? 0} joined this month`"
          :loading="loading"
          to="/members"
        />
        <StatTile
          :icon="CalendarCheck"
          label="Renewals due"
          :value="data?.members?.renewals_due ?? '—'"
          note="Ending within 7 days"
          :tone="data?.members?.renewals_due ? 'warn' : ''"
          :loading="loading"
          :to="{ path: '/members', query: { filter: 'expiring' } }"
        />
        <StatTile
          v-if="loading || data?.money"
          :icon="Receipt"
          label="Expenses"
          :value="money(data?.money?.expenses)"
          note="Including payroll paid"
          :loading="loading"
          :to="{ path: '/money', query: { tab: 'expenses' } }"
        />
        <StatTile
          v-else
          :icon="UserCheck"
          label="Visits today"
          :value="data?.members?.visits_today ?? '—'"
          note="From the door scanner"
        />
      </div>

      <div class="v2-cols2">
        <section v-if="loading || data?.money" class="v2-card" aria-labelledby="income-title">
          <div class="v2-card-head">
            <h2 id="income-title" class="v2-card-title">
              Income by month
            </h2>
            <span v-if="net !== null" class="v2-badge" :class="net >= 0 ? 'v2-tone-ok' : 'v2-tone-bad'"><i />Net {{ money(net) }}</span>
          </div>
          <div v-if="loading" class="v2-skeleton" style="height: 200px" />
          <BarChart
            v-else
            :rows="data.money.months"
            :series="[
              { key: 'income', label: 'Income', color: 'var(--v2-accent)' },
              { key: 'expenses', label: 'Expenses', color: '#f59e0b' },
            ]"
            :aria-label="chartLabel"
          />
        </section>

        <section class="v2-card" aria-labelledby="needs-title">
          <h2 id="needs-title" class="v2-card-title" style="margin-bottom: 10px">
            Needs you
          </h2>
          <div v-if="loading" class="v2-skeleton" style="height: 140px" />
          <div v-else-if="needs.length" class="v2-stack" style="gap: 10px">
            <div
              v-for="item in needs"
              :key="item.title"
              class="v2-banner"
              :class="item.tone"
            >
              <component :is="item.icon" :size="20" aria-hidden="true" />
              <div class="v2-banner-main">
                <div class="v2-banner-title">
                  {{ item.title }}
                </div>
                <small>{{ item.body }}</small>
              </div>
              <RouterLink :to="item.to" class="v2-btn sm t v2-banner-act">
                {{ item.action }}
              </RouterLink>
            </div>
          </div>
          <p v-else class="v2-empty" style="padding: 16px 0">
            Nothing needs you right now.
          </p>
        </section>
      </div>

      <div class="v2-cols2">
        <section v-if="p.payments || p.paymentsManage" class="v2-card flush" aria-labelledby="latest-title">
          <div class="v2-card-head">
            <h2 id="latest-title" class="v2-card-title">
              Latest payments
            </h2>
            <RouterLink to="/money" class="v2-card-link">
              See all
            </RouterLink>
          </div>
          <DataTable
            :columns="paymentColumns"
            :rows="payments"
            :row-link="(item) => `/accounting/payments/${item.id}`"
            :loading="paymentsLoading"
            empty="No payments yet."
            label="Latest payments"
          >
            <template #cell-member_name="{ row: item }">
              <span class="v2-dtable-who">
                <MemberAvatar class="v2-hide-sm" :name="item.member_name || '?'" :px="32" />
                <span class="v2-dtable-who-text">
                  <b>{{ item.member_name || 'Payment' }}</b>
                  <small class="v2-only-sm">{{ paymentSub(item) }}</small>
                </span>
              </span>
            </template>
            <template #cell-amount="{ row: item }">
              <span class="v2-strong v2-num">{{ money(item.amount) }}</span>
            </template>
          </DataTable>
        </section>

        <section v-if="p.dashboard" class="v2-card" aria-labelledby="assistant-title">
          <div class="v2-row" style="gap: 10px; margin-bottom: 10px; flex-wrap: nowrap">
            <LeadIcon :icon="Sparkles" tone="new" />
            <div>
              <h2 id="assistant-title" class="v2-card-title">
                Assistant
              </h2>
              <small class="v2-muted">Ask about members, money or stock</small>
            </div>
          </div>
          <div class="v2-row" style="gap: 8px; margin-bottom: 12px">
            <RouterLink
              v-for="hint in hints"
              :key="hint"
              to="/chatbot"
              class="v2-chip-btn"
            >
              {{ hint }}
            </RouterLink>
          </div>
          <RouterLink to="/chatbot" class="v2-btn t full">
            Open assistant
          </RouterLink>
        </section>
      </div>
    </div>
  </div>
</template>

<script setup>
// v2 admin home, laid out as the design's Admin-Home screen: four numbers, income
// by month, what needs the owner, latest payments and the assistant.
import { computed, onMounted, ref } from 'vue';
import { Banknote, Bell, CalendarCheck, Receipt, Sparkles, TriangleAlert, UserCheck, UserX, UsersRound } from 'lucide-vue-next';
import { apiRequest } from '../../../spa/composables/useApiClient';
import { useAppContext } from '../../../spa/composables/useAppContext';
import BarChart from '../../common/components/BarChart.vue';
import LeadIcon from '../../common/components/LeadIcon.vue';
import DataTable from '../../common/components/DataTable.vue';
import MemberAvatar from '../../common/components/MemberAvatar.vue';
import PageHeader from '../../common/components/PageHeader.vue';
import StatTile from '../../common/components/StatTile.vue';
import { errorMessage, greeting, money, plural, shortDate } from '../../common/format';

const ctx = useAppContext();
const p = computed(() => ctx.permissions || {});
const firstName = computed(() => String(ctx.user?.name || '').split(' ')[0] || 'there');

const loading = ref(true);
const loadError = ref('');
const data = ref(null);
const payments = ref([]);
const paymentsLoading = ref(true);

function planText(item) {
  return item.payment_plan_name || (item.is_membership ? 'Membership' : 'Payment');
}

function paymentSub(item) {
  return [planText(item), item.payment_method_name, shortDate(item.payment_date)].filter(Boolean).join(' · ');
}

const paymentColumns = [
  { key: 'member_name', label: 'Member' },
  { key: 'plan', label: 'For', hide: 'md', value: planText },
  { key: 'payment_date', label: 'Date', hide: 'sm', class: 'v2-muted', value: (item) => shortDate(item.payment_date) },
  { key: 'amount', label: 'Amount', align: 'end' },
];
const dueCount = ref(0);

const hints = ['Who has not paid?', 'Best selling product', 'Visits this week'];

const net = computed(() => (data.value?.money ? data.value.money.income - data.value.money.expenses : null));
const chartLabel = computed(() => (data.value?.money?.months || [])
  .map((m) => `${m.label}: income ${money(m.income)}, expenses ${money(m.expenses)}`)
  .join('; '));

const needs = computed(() => {
  const list = [];
  const renewals = data.value?.members?.renewals_due || 0;
  if (renewals) {
    list.push({ title: `${plural(renewals, 'renewal')} due`, body: 'Memberships ending within 7 days', to: { path: '/members', query: { filter: 'expiring' } }, action: 'View', icon: CalendarCheck, tone: 'warn' });
  }
  if (dueCount.value) {
    list.push({ title: `${plural(dueCount.value, 'payment')} not settled`, body: 'Money members still owe', to: { path: '/money', query: { tab: 'due' } }, action: 'View', icon: TriangleAlert, tone: 'bad' });
  }
  const absent = data.value?.people?.absent_today || 0;
  if (absent) {
    list.push({ title: `${plural(absent, 'staff member')} not in`, body: 'No check-in today yet', to: '/people', action: 'View', icon: UserX, tone: 'info' });
  }
  return list;
});

async function load() {
  loading.value = true;
  loadError.value = '';
  try {
    data.value = await apiRequest('/api/admin/overview');
  } catch (error) {
    loadError.value = errorMessage(error, 'Could not load the dashboard.');
  } finally {
    loading.value = false;
  }
}

async function loadPayments() {
  if (!p.value.payments && !p.value.paymentsManage) {
    paymentsLoading.value = false;
    return;
  }
  try {
    const [latest, due] = await Promise.all([
      apiRequest('/api/payments', { params: { page: 1, per_page: 5, status: 'all' } }),
      apiRequest('/api/payments', { params: { page: 1, per_page: 1, status: 'outstanding' } }),
    ]);
    payments.value = latest?.data || [];
    dueCount.value = due?.meta?.total || 0;
  } catch {
    payments.value = [];
  } finally {
    paymentsLoading.value = false;
  }
}

onMounted(() => {
  load();
  loadPayments();
});
</script>
