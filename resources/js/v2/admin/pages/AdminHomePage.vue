<template>
  <div>
    <ScreenHero :title="`${greeting()}, ${firstName}`" :subtitle="`${data?.month_label || ''} so far · ${ctx.tenant?.name || ''}`">
      <template #actions>
        <RouterLink v-if="p.reportsDailySummary" to="/reports/daily-summary" class="v2-btn on-hero">
          Daily summary
        </RouterLink>
        <RouterLink v-if="p.employeesManage" to="/employees" class="v2-btn light">
          People
        </RouterLink>
      </template>
    </ScreenHero>

    <div class="v2-body">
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

      <div class="v2-grid">
        <template v-if="loading || data?.money">
          <StatCard
            label="Income this month"
            :value="money(data?.money?.income)"
            :note="`Today ${money(data?.money?.today_income)}`"
            :loading="loading"
          />
          <StatCard
            label="Expenses this month"
            :value="money(data?.money?.expenses)"
            note="Including payroll paid"
            :loading="loading"
          />
        </template>
        <StatCard
          label="Active members"
          :value="data?.members?.active ?? '—'"
          :note="`${data?.members?.new_this_month ?? 0} joined this month`"
          :loading="loading"
        />
        <StatCard
          label="Renewals due"
          :value="data?.members?.renewals_due ?? '—'"
          note="Ending within 7 days"
          :loading="loading"
        />
        <template v-if="!loading && !data?.money">
          <StatCard label="Visits today" :value="data?.members?.visits_today ?? '—'" note="From the door scanner" />
        </template>
      </div>

      <RouterLink
        v-if="p.dashboard"
        to="/chatbot"
        class="v2-banner"
        style="text-decoration: none"
      >
        <Sparkles :size="20" aria-hidden="true" />
        <span class="v2-banner-main">
          <span class="v2-banner-title" style="display: block">Ask the assistant</span>
          Questions about members, money or stock, answered from your own data.
        </span>
        <ChevronRight :size="18" aria-hidden="true" />
      </RouterLink>

      <div class="v2-cols">
        <section v-if="loading || data?.money" class="v2-card" aria-labelledby="money-title">
          <div class="v2-card-head">
            <div>
              <h2 id="money-title" class="v2-card-title">
                Income and expenses
              </h2>
              <p class="v2-card-sub">
                Last 6 months. Income is member payments and sales collected.
              </p>
            </div>
            <span v-if="net !== null" class="v2-chip" :class="net >= 0 ? 'ok' : 'bad'">Net {{ money(net) }}</span>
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

        <div class="v2-stack">
          <section v-if="data?.people" class="v2-card" aria-labelledby="people-title">
            <div class="v2-card-head">
              <h2 id="people-title" class="v2-card-title">
                People today
              </h2>
              <RouterLink to="/employees" class="v2-sm v2-strong" style="color: var(--v2-accent)">
                All employees
              </RouterLink>
            </div>
            <div class="v2-grid-3">
              <div>
                <div class="v2-stat-label">
                  Present
                </div><div class="v2-stat-value">
                  {{ data.people.present_today }}
                </div>
              </div>
              <div>
                <div class="v2-stat-label">
                  On leave
                </div><div class="v2-stat-value">
                  {{ data.people.on_leave_today }}
                </div>
              </div>
              <div>
                <div class="v2-stat-label">
                  Absent
                </div><div class="v2-stat-value">
                  {{ data.people.absent_today }}
                </div>
              </div>
            </div>
            <p class="v2-sm v2-muted" style="margin: 10px 0 0">
              {{ data.people.active }} active employees
            </p>
          </section>

          <section class="v2-card" aria-labelledby="go-title">
            <h2 id="go-title" class="v2-card-title" style="margin-bottom: 4px">
              Go to
            </h2>
            <RouterLink
              v-for="link in links"
              :key="link.to"
              :to="link.to"
              class="v2-list-item"
            >
              <span class="v2-mini-avatar"><component :is="link.icon" :size="18" aria-hidden="true" /></span>
              <span class="v2-list-main">
                <span class="v2-list-title" style="display: block">{{ link.label }}</span>
                <span class="v2-list-sub" style="display: block">{{ link.note }}</span>
              </span>
              <ChevronRight :size="18" aria-hidden="true" class="v2-muted" />
            </RouterLink>
          </section>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
// v2 admin home. Copied from resources/js/apps/admin/pages/AdminHomePage.vue;
// the v2 look comes from v2.css, and it adds the assistant link.
import { computed, onMounted, ref } from 'vue';
import { BadgeDollarSign, BarChart3, ChevronRight, KeyRound, Settings, Sparkles, Users, WalletCards } from 'lucide-vue-next';
import { apiRequest } from '../../../spa/composables/useApiClient';
import { useAppContext } from '../../../spa/composables/useAppContext';
import BarChart from '../../common/components/BarChart.vue';
import ScreenHero from '../../common/components/ScreenHero.vue';
import StatCard from '../../common/components/StatCard.vue';
import { errorMessage, greeting, money } from '../../common/format';

const ctx = useAppContext();
const p = computed(() => ctx.permissions || {});
const firstName = computed(() => String(ctx.user?.name || '').split(' ')[0] || 'there');

const loading = ref(true);
const loadError = ref('');
const data = ref(null);

const net = computed(() => (data.value?.money ? data.value.money.income - data.value.money.expenses : null));
const chartLabel = computed(() => (data.value?.money?.months || [])
  .map((m) => `${m.label}: income ${money(m.income)}, expenses ${money(m.expenses)}`)
  .join('; '));

const links = computed(() => [
  p.value.employeesManage && { to: '/employees', label: 'People', note: 'Employees, attendance and leave', icon: Users },
  p.value.employeePaySheetsManage && { to: '/payroll', label: 'Payroll', note: 'Monthly pay runs and pay slips', icon: BadgeDollarSign },
  p.value.accounts && { to: '/accounting/transactions', label: 'Money', note: 'Accounts, transfers and adjustments', icon: WalletCards },
  p.value.reports && { to: '/reports', label: 'Reports', note: 'Daily summary, profit and members', icon: BarChart3 },
  p.value.roles && { to: '/app-access', label: 'App access', note: 'Which roles open Staff, Admin and Coach', icon: KeyRound },
  p.value.settings && { to: '/settings', label: 'Settings', note: 'Gym details, plans, SMS and devices', icon: Settings },
].filter(Boolean));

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

onMounted(load);
</script>
