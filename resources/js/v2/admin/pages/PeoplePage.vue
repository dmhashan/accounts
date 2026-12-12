<template>
  <div>
    <PageHeader title="People" subtitle="Staff, attendance, payroll and app access" search>
      <RouterLink
        v-if="p.employeesManage"
        to="/employees/new"
        class="v2-btn primary"
      >
        <UserRoundPlus :size="18" aria-hidden="true" /> Add staff
      </RouterLink>
    </PageHeader>

    <div class="v2-page v2-stack">
      <nav class="v2-tabline" aria-label="People">
        <RouterLink to="/people" class="is-on" aria-current="page">
          Staff
        </RouterLink>
        <RouterLink v-if="p.employeesManage" to="/employees">
          Attendance
        </RouterLink>
        <RouterLink v-if="p.employeesManage" to="/employees">
          Salary advances
        </RouterLink>
        <RouterLink v-if="p.employeePaySheetsManage" to="/payroll">
          Payroll
        </RouterLink>
        <RouterLink v-if="p.roles" to="/app-access">
          App access
        </RouterLink>
      </nav>

      <div v-if="people" class="v2-grid-3">
        <StatTile
          :icon="Users"
          label="Active staff"
          :value="people.active ?? '—'"
          note="On the team now"
        />
        <StatTile
          :icon="UserCheck"
          label="In today"
          :value="people.present_today ?? '—'"
          :note="`${people.absent_today ?? 0} not in yet`"
          tone="ok"
        />
        <StatTile
          :icon="CalendarOff"
          label="On leave"
          :value="people.on_leave_today ?? '—'"
          note="Today"
          :tone="people.on_leave_today ? 'warn' : ''"
        />
      </div>

      <div class="v2-row" style="flex-wrap: wrap; gap: 8px">
        <label class="v2-search" style="flex: 1; min-width: 220px">
          <Search :size="18" aria-hidden="true" />
          <span class="v2-sr-only">Search staff</span>
          <input
            v-model="search"
            type="search"
            placeholder="Search name, role or phone"
            @input="queueSearch"
          />
        </label>
        <RouterLink
          v-if="p.employeePaySheetsManage"
          to="/payroll"
          class="v2-btn"
        >
          <BadgeDollarSign :size="18" aria-hidden="true" /> Run payroll
        </RouterLink>
      </div>

      <p v-if="loadError" class="v2-error">
        {{ loadError }}
      </p>

      <section v-if="p.employeesManage || p.employeePaySheetsManage" class="v2-card flush" aria-label="Staff">
        <div class="v2-table-wrap">
          <table class="v2-table">
            <thead>
              <tr>
                <th>Name</th>
                <th class="v2-hide-sm">
                  Role
                </th>
                <th class="v2-hide-md">
                  Phone
                </th>
                <th class="v2-hide-sm">
                  Joined
                </th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="loading">
                <td colspan="5">
                  <div class="v2-skeleton" style="height: 80px" />
                </td>
              </tr>
              <tr v-else-if="!rows.length">
                <td colspan="5" class="v2-muted">
                  No staff match.
                </td>
              </tr>
              <tr
                v-for="row in rows"
                v-else
                :key="row.id"
                class="is-link"
                @click="router.push(`/employees/${row.id}`)"
              >
                <td>
                  <RouterLink :to="`/employees/${row.id}`" class="v2-row" style="gap: 10px; color: inherit; text-decoration: none">
                    <MemberAvatar :name="row.name" :px="32" />
                    <span>
                      <b style="display: block; font-weight: 600">{{ row.name }}</b>
                      <small class="v2-muted">{{ row.employee_code }}</small>
                    </span>
                  </RouterLink>
                </td>
                <td class="v2-hide-sm">
                  {{ [row.job_title, row.department].filter(Boolean).join(' · ') || '—' }}
                </td>
                <td class="v2-hide-md">
                  {{ row.phone || '—' }}
                </td>
                <td class="v2-hide-sm">
                  {{ row.joined_date ? shortDate(row.joined_date) : '—' }}
                </td>
                <td>
                  <span class="v2-badge" :class="row.status === 'active' ? 'v2-tone-ok' : 'v2-tone-nu'"><i />{{ row.status_label || row.status }}</span>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        <ListPager :meta="meta" :loading="loading" @page="load" />
      </section>
      <p v-else class="v2-empty">
        Your role has nothing to manage here.
      </p>
    </div>
  </div>
</template>

<script setup>
// People, laid out as the design's Admin-People screen: tabs, three staff
// numbers, search and the staff table. Attendance and advances live in the
// current app's Employees screen; payroll and app access are v2 screens.
import { computed, onMounted, ref } from 'vue';
import { useRouter } from 'vue-router';
import { BadgeDollarSign, CalendarOff, Search, UserCheck, UserRoundPlus, Users } from 'lucide-vue-next';
import { apiRequest } from '../../../spa/composables/useApiClient';
import { useAppContext } from '../../../spa/composables/useAppContext';
import ListPager from '../../common/components/ListPager.vue';
import MemberAvatar from '../../common/components/MemberAvatar.vue';
import PageHeader from '../../common/components/PageHeader.vue';
import StatTile from '../../common/components/StatTile.vue';
import { errorMessage, shortDate } from '../../common/format';

const ctx = useAppContext();
const router = useRouter();
const p = computed(() => ctx.permissions || {});

const people = ref(null);
const rows = ref([]);
const meta = ref(null);
const loading = ref(true);
const loadError = ref('');
const search = ref('');
let searchTimer = null;

function queueSearch() {
  clearTimeout(searchTimer);
  searchTimer = setTimeout(() => load(1), 300);
}

async function load(page = 1) {
  if (!p.value.employeesManage && !p.value.employeePaySheetsManage) {
    loading.value = false;
    return;
  }
  loading.value = true;
  loadError.value = '';
  try {
    const response = await apiRequest('/api/employees', { params: { page, per_page: 25, search: search.value || undefined } });
    rows.value = response.data || [];
    meta.value = response.meta || null;
  } catch (error) {
    loadError.value = errorMessage(error, 'Could not load staff.');
  } finally {
    loading.value = false;
  }
}

async function loadNumbers() {
  try {
    const overview = await apiRequest('/api/admin/overview');
    people.value = overview?.people || null;
  } catch {
    people.value = null;
  }
}

onMounted(() => {
  load(1);
  loadNumbers();
});
</script>
