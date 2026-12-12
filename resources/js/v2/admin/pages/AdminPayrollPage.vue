<template>
  <div>
    <PageHeader
      title="Payroll"
      subtitle="Monthly pay runs built from attendance, leave and daily rates"
      back="/people"
      back-label="Back to people"
    >
      <button type="button" class="v2-btn primary" @click="formOpen = !formOpen">
        <Plus :size="18" aria-hidden="true" /> New pay run
      </button>
    </PageHeader>

    <div class="v2-body">
      <section v-if="formOpen" class="v2-card" aria-labelledby="new-run-title">
        <h2 id="new-run-title" class="v2-card-title" style="margin-bottom: 12px">
          New pay run
        </h2>
        <form style="display: grid; gap: 14px" @submit.prevent="generate">
          <div class="v2-grid" style="grid-template-columns: repeat(auto-fit, minmax(180px, 1fr))">
            <div class="v2-field">
              <label for="run-month">Month</label>
              <input
                id="run-month"
                v-model="form.month"
                type="month"
                class="v2-input"
                required
              />
            </div>
            <div class="v2-field">
              <label for="run-account">Pay from</label>
              <select id="run-account" v-model="form.company_account_id" class="v2-input">
                <option value="">
                  Choose later
                </option>
                <option v-for="account in accounts" :key="account.id" :value="account.id">
                  {{ account.name }}
                </option>
              </select>
            </div>
          </div>
          <div class="v2-field">
            <label for="run-notes">Notes</label>
            <input
              id="run-notes"
              v-model="form.notes"
              class="v2-input"
              maxlength="1000"
              placeholder="Optional"
            />
          </div>
          <p v-if="formError" class="v2-error">
            {{ formError }}
          </p>
          <div style="display: flex; gap: 10px; flex-wrap: wrap">
            <button type="submit" class="v2-btn primary" :disabled="saving">
              {{ saving ? 'Building…' : 'Build pay run' }}
            </button>
            <button type="button" class="v2-btn" @click="formOpen = false">
              Cancel
            </button>
          </div>
          <p class="v2-sm v2-muted" style="margin: 0">
            Every active employee is included. You can check each line before marking it paid.
          </p>
        </form>
      </section>

      <p v-if="loadError" class="v2-error">
        {{ loadError }}
      </p>

      <div class="v2-cols" style="grid-template-columns: minmax(0, 1fr)">
        <section class="v2-card" aria-labelledby="runs-title">
          <div class="v2-card-head">
            <h2 id="runs-title" class="v2-card-title">
              Pay runs
            </h2>
            <span class="v2-chip">{{ runs.length }}</span>
          </div>
          <div v-if="loading" class="v2-skeleton" style="height: 140px" />
          <p v-else-if="!runs.length" class="v2-empty">
            No pay runs yet. Build one for last month to start.
          </p>
          <div v-else>
            <button
              v-for="run in runs"
              :key="run.id"
              type="button"
              class="v2-list-item"
              style="width: 100%; background: none; border-left: none; border-right: none; border-bottom: none; font: inherit; color: inherit; text-align: left; cursor: pointer"
              :aria-expanded="openRunId === run.id"
              @click="toggleRun(run.id)"
            >
              <span class="v2-list-main">
                <span class="v2-list-title" style="display: block">{{ periodLabel(run) }}</span>
                <span class="v2-list-sub" style="display: block">{{ run.items_count }} employees · {{ run.account_name || 'No account yet' }}</span>
              </span>
              <span class="v2-strong v2-num">{{ money(run.total_net) }}</span>
              <span class="v2-chip" :class="run.status === 'paid' ? 'ok' : 'warn'">{{ run.status === 'paid' ? 'Paid' : 'To pay' }}</span>
            </button>
          </div>
        </section>

        <section v-if="openRunId" class="v2-card" aria-labelledby="run-title">
          <div class="v2-card-head">
            <div>
              <h2 id="run-title" class="v2-card-title">
                {{ openRun ? periodLabel(openRun) : 'Pay run' }}
              </h2>
              <p class="v2-card-sub">
                Gross {{ money(openRun?.total_gross) }} · Deductions {{ money(openRun?.total_deductions) }} · Net {{ money(openRun?.total_net) }}
              </p>
            </div>
          </div>
          <div v-if="runLoading" class="v2-skeleton" style="height: 160px" />
          <div v-else style="overflow-x: auto">
            <table class="w-full" style="width: 100%; border-collapse: collapse; font-size: 14px; min-width: 560px">
              <thead>
                <tr class="v2-stat-label" style="text-align: left">
                  <th style="padding: 10px 8px">
                    Employee
                  </th>
                  <th style="padding: 10px 8px; text-align: right">
                    Days
                  </th>
                  <th style="padding: 10px 8px; text-align: right">
                    Gross
                  </th>
                  <th style="padding: 10px 8px; text-align: right">
                    Deductions
                  </th>
                  <th style="padding: 10px 8px; text-align: right">
                    Net
                  </th>
                  <th style="padding: 10px 8px" />
                </tr>
              </thead>
              <tbody>
                <tr v-for="item in runItems" :key="item.id" style="border-top: 1px solid var(--v2-line)">
                  <td style="padding: 10px 8px">
                    <RouterLink :to="`/employees/${item.employee_id}`" class="v2-strong" style="color: inherit">
                      {{ item.employee_name }}
                    </RouterLink>
                    <div class="v2-sm v2-muted">
                      {{ item.job_title || item.employee_code }}
                    </div>
                  </td>
                  <td class="v2-num" style="padding: 10px 8px; text-align: right">
                    {{ item.payable_days }}
                  </td>
                  <td class="v2-num" style="padding: 10px 8px; text-align: right">
                    {{ money(item.gross_pay) }}
                  </td>
                  <td class="v2-num" style="padding: 10px 8px; text-align: right">
                    {{ money(item.deductions) }}
                  </td>
                  <td class="v2-num v2-strong" style="padding: 10px 8px; text-align: right">
                    {{ money(item.net_pay) }}
                  </td>
                  <td style="padding: 10px 8px; text-align: right; white-space: nowrap">
                    <a :href="`/api/employees/${item.employee_id}/pay-sheets/${item.id}/pdf`" class="v2-btn sm" :aria-label="`Pay slip for ${item.employee_name}`">Slip</a>
                    <span v-if="item.status === 'paid'" class="v2-chip ok" style="margin-left: 6px">Paid</span>
                    <button
                      v-else
                      type="button"
                      class="v2-btn sm primary"
                      style="margin-left: 6px"
                      :disabled="payingId === item.id"
                      @click="markPaid(item)"
                    >
                      {{ payingId === item.id ? 'Paying…' : 'Mark paid' }}
                    </button>
                  </td>
                </tr>
              </tbody>
            </table>
            <div v-if="openRun && openRun.status !== 'paid'" class="v2-field" style="max-width: 320px; margin-top: 14px">
              <label for="pay-account">Pay from account</label>
              <select id="pay-account" v-model="payAccountId" class="v2-input">
                <option v-for="account in accounts" :key="account.id" :value="account.id">
                  {{ account.name }}
                </option>
              </select>
            </div>
            <p v-if="payError" class="v2-error" style="margin-top: 12px">
              {{ payError }}
            </p>
          </div>
        </section>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { Plus } from 'lucide-vue-next';
import { apiRequest } from '../../../spa/composables/useApiClient';
import PageHeader from '../../common/components/PageHeader.vue';
import { errorMessage, money, todayIso } from '../../common/format';

const loading = ref(true);
const loadError = ref('');
const runs = ref([]);
const accounts = ref([]);

const formOpen = ref(false);
const saving = ref(false);
const formError = ref('');
const form = reactive({ month: lastMonth(), company_account_id: '', notes: '' });

const openRunId = ref(null);
const runLoading = ref(false);
const runItems = ref([]);
const payAccountId = ref('');
const payingId = ref(null);
const payError = ref('');

const openRun = computed(() => runs.value.find((run) => run.id === openRunId.value) || null);

function lastMonth() {
  const [year, month] = todayIso().split('-').map(Number);
  const date = new Date(year, month - 2, 1);
  return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}`;
}

function periodLabel(run) {
  const start = new Date(`${run.period_start}T00:00:00`);
  return start.toLocaleDateString('en-GB', { month: 'long', year: 'numeric' });
}

async function load() {
  loading.value = true;
  loadError.value = '';
  try {
    const [list, meta] = await Promise.all([
      apiRequest('/api/employee-pay-sheets', { params: { per_page: 24 } }),
      apiRequest('/api/employee-pay-sheets/meta'),
    ]);
    runs.value = list?.data || [];
    accounts.value = meta?.accounts || [];
    if (!payAccountId.value && accounts.value.length) payAccountId.value = accounts.value[0].id;
  } catch (error) {
    loadError.value = errorMessage(error, 'Could not load pay runs.');
  } finally {
    loading.value = false;
  }
}

async function generate() {
  saving.value = true;
  formError.value = '';
  const [year, month] = form.month.split('-').map(Number);
  const lastDay = new Date(year, month, 0).getDate();
  try {
    const response = await apiRequest('/api/employee-pay-sheets/generate', {
      method: 'post',
      data: {
        period_start: `${form.month}-01`,
        period_end: `${form.month}-${String(lastDay).padStart(2, '0')}`,
        company_account_id: form.company_account_id || null,
        notes: form.notes || null,
      },
    });
    formOpen.value = false;
    await load();
    if (response?.data?.id) await openRunDetail(response.data.id);
  } catch (error) {
    formError.value = errorMessage(error, 'Could not build the pay run.');
  } finally {
    saving.value = false;
  }
}

async function toggleRun(id) {
  if (openRunId.value === id) {
    openRunId.value = null;
    return;
  }
  await openRunDetail(id);
}

async function openRunDetail(id) {
  openRunId.value = id;
  runLoading.value = true;
  payError.value = '';
  try {
    const response = await apiRequest(`/api/employee-pay-sheets/${id}`);
    runItems.value = response?.data?.items || [];
    if (response?.data?.company_account_id) payAccountId.value = response.data.company_account_id;
  } catch (error) {
    payError.value = errorMessage(error, 'Could not load this pay run.');
  } finally {
    runLoading.value = false;
  }
}

async function markPaid(item) {
  if (!payAccountId.value) {
    payError.value = 'Choose the account to pay from first.';
    return;
  }
  payingId.value = item.id;
  payError.value = '';
  try {
    await apiRequest(`/api/employee-pay-sheets/${openRunId.value}/mark-paid`, {
      method: 'post',
      data: { employee_pay_sheet_item_id: item.id, company_account_id: payAccountId.value, paid_at: todayIso() },
    });
    await Promise.all([load(), openRunDetail(openRunId.value)]);
  } catch (error) {
    payError.value = errorMessage(error, 'Could not mark this line as paid.');
  } finally {
    payingId.value = null;
  }
}

onMounted(load);
</script>
