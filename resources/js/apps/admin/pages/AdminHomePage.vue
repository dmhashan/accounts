<template>
  <div>
    <ScreenHero :title="`${greeting()}, ${firstName}`" :subtitle="`${data?.month_label || ''} so far · ${ctx.tenant?.name || ''}`">
      <template #actions>
        <RouterLink v-if="p.reportsDailySummary" to="/reports/daily-summary" class="ra-btn on-hero">
          Daily summary
        </RouterLink>
        <RouterLink v-if="p.employeesManage" to="/employees" class="ra-btn light">
          People
        </RouterLink>
      </template>
    </ScreenHero>

    <div class="ra-body">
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

      <div class="ra-grid">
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

      <div class="ra-cols">
        <section v-if="loading || data?.money" class="ra-card" aria-labelledby="money-title">
          <div class="ra-card-head">
            <div>
              <h2 id="money-title" class="ra-card-title">
                Income and expenses
              </h2>
              <p class="ra-card-sub">
                Last 6 months. Income is member payments and sales collected.
              </p>
            </div>
            <span v-if="net !== null" class="ra-chip" :class="net >= 0 ? 'ok' : 'bad'">Net {{ money(net) }}</span>
          </div>
          <div v-if="loading" class="ra-skeleton" style="height: 200px" />
          <BarChart
            v-else
            :rows="data.money.months"
            :series="[
              { key: 'income', label: 'Income', color: 'var(--ra-accent)' },
              { key: 'expenses', label: 'Expenses', color: '#f59e0b' },
            ]"
            :aria-label="chartLabel"
          />
        </section>

        <div class="ra-stack">
          <section v-if="data?.people" class="ra-card" aria-labelledby="people-title">
            <div class="ra-card-head">
              <h2 id="people-title" class="ra-card-title">
                People today
              </h2>
              <RouterLink to="/employees" class="ra-sm ra-strong" style="color: var(--ra-accent)">
                All employees
              </RouterLink>
            </div>
            <div class="ra-grid-3">
              <div>
                <div class="ra-stat-label">
                  Present
                </div><div class="ra-stat-value">
                  {{ data.people.present_today }}
                </div>
              </div>
              <div>
                <div class="ra-stat-label">
                  On leave
                </div><div class="ra-stat-value">
                  {{ data.people.on_leave_today }}
                </div>
              </div>
              <div>
                <div class="ra-stat-label">
                  Absent
                </div><div class="ra-stat-value">
                  {{ data.people.absent_today }}
                </div>
              </div>
            </div>
            <p class="ra-sm ra-muted" style="margin: 10px 0 0">
              {{ data.people.active }} active employees
            </p>
          </section>

          <section class="ra-card" aria-labelledby="go-title">
            <h2 id="go-title" class="ra-card-title" style="margin-bottom: 4px">
              Go to
            </h2>
            <RouterLink
              v-for="link in links"
              :key="link.to"
              :to="link.to"
              class="ra-list-item"
            >
              <span class="ra-mini-avatar"><component :is="link.icon" :size="18" aria-hidden="true" /></span>
              <span class="ra-list-main">
                <span class="ra-list-title" style="display: block">{{ link.label }}</span>
                <span class="ra-list-sub" style="display: block">{{ link.note }}</span>
              </span>
              <ChevronRight :size="18" aria-hidden="true" class="ra-muted" />
            </RouterLink>
          </section>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import { BadgeDollarSign, BarChart3, ChevronRight, KeyRound, Settings, Users, WalletCards } from 'lucide-vue-next';
import { apiRequest } from '../../../spa/composables/useApiClient';
import { useAppContext } from '../../../spa/composables/useAppContext';
import BarChart from '../../shared/BarChart.vue';
import ScreenHero from '../../shared/ScreenHero.vue';
import StatCard from '../../shared/StatCard.vue';
import { errorMessage, greeting, money } from '../../shared/format';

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
