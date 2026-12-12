<template>
  <div>
    <PageHeader
      home
      :title="`${greeting()}, ${firstName}`"
      :subtitle="dateLabel"
    >
      <button
        type="button"
        class="v2-ib"
        style="padding: 0"
        :aria-label="`${userName}: switch app, dark mode or sign out`"
        @click="openAccount"
      >
        <MemberAvatar :name="userName" :px="40" tone="ac" />
      </button>
    </PageHeader>

    <div class="v2-page">
      <RouterLink
        v-if="p.members || p.membersList"
        :to="{ path: '/members', query: { focus: 'search' } }"
        class="v2-search"
      >
        <Search :size="18" aria-hidden="true" />
        <span class="v2-search-ph">Search name, phone or card no.</span>
        <ScanLine :size="18" aria-hidden="true" />
      </RouterLink>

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

      <div class="v2-grid">
        <StatTile
          v-if="loading || totals.collected !== null"
          :icon="Banknote"
          label="Collected"
          :value="amount(totals.collected)"
          :note="collectedNote"
          :loading="loading"
          :to="p.payments || p.paymentsManage ? '/money' : null"
        />
        <StatTile
          :icon="UserCheck"
          label="Visits"
          :value="counts.visits ?? '—'"
          note="Door scans today"
          :loading="loading"
        />
        <StatTile
          :icon="UserPlus"
          label="New members"
          :value="counts.new_members ?? '—'"
          note="Joined today"
          :loading="loading"
        />
        <StatTile
          :icon="CalendarCheck"
          label="Renewals due"
          :value="counts.expiring ?? '—'"
          :note="renewalNote"
          :tone="endingToday ? 'warn' : ''"
          :loading="loading"
          :to="{ path: '/members', query: { filter: 'expiring' } }"
        />
      </div>

      <div class="v2-qa-grid">
        <RouterLink v-if="p.paymentsManage" to="/accounting/payments/membership" class="v2-qa">
          <LeadIcon :icon="CreditCard" tone="ac" />Payment
        </RouterLink>
        <RouterLink v-if="p.salesCreate" to="/sales/new" class="v2-qa">
          <LeadIcon :icon="ShoppingCart" tone="ac" />Sell
        </RouterLink>
        <RouterLink v-if="p.expenses" to="/accounting/expenses/new" class="v2-qa">
          <LeadIcon :icon="Receipt" tone="warn" />Expense
        </RouterLink>
        <button
          v-if="p.settingsBiometric"
          type="button"
          class="v2-qa"
          @click="openQuick"
        >
          <LeadIcon :icon="DoorOpen" tone="info" />Door
        </button>
        <RouterLink v-else-if="p.membersCreate" to="/members/new" class="v2-qa">
          <LeadIcon :icon="UserPlus" tone="ok" />Member
        </RouterLink>
      </div>

      <section class="v2-card flush" aria-labelledby="renewals-title">
        <div class="v2-card-head">
          <h2 id="renewals-title" class="v2-card-title">
            Renewals due
          </h2>
          <RouterLink
            v-if="expiring.length"
            :to="{ path: '/members', query: { filter: 'expiring' } }"
            class="v2-card-link"
          >
            See all {{ expiring.length }}
          </RouterLink>
        </div>
        <DataTable
          :columns="renewColumns"
          :rows="expiring.slice(0, 5)"
          :row-link="(member) => `/members/${member.id}`"
          :loading="loading"
          empty="No renewals due this week."
          label="Renewals due"
        >
          <template #cell-name="{ row: member }">
            <span class="v2-dtable-who">
              <MemberAvatar class="v2-hide-sm" :name="member.name" :px="32" />
              <span class="v2-dtable-who-text">
                <b>{{ member.name }}</b>
                <small class="v2-only-sm">{{ renewSub(member) }}</small>
                <small class="v2-hide-sm">{{ member.member_code }}</small>
              </span>
            </span>
          </template>
          <template #cell-renew="{ row: member }">
            <RouterLink
              v-if="p.paymentsManage"
              :to="{ path: '/accounting/payments/membership', query: { member: member.id } }"
              class="v2-btn sm t"
            >
              Renew
            </RouterLink>
          </template>
        </DataTable>
      </section>
    </div>
  </div>
</template>

<script setup>
// v2 front desk Today, laid out as the design's Staff-Today screen: greeting,
// member search, four stats, four quick actions and the renewals due list.
import { computed, inject, onMounted, ref } from 'vue';
import { Banknote, CalendarCheck, CreditCard, DoorOpen, Receipt, ScanLine, Search, ShoppingCart, UserCheck, UserPlus } from 'lucide-vue-next';
import { apiRequest } from '../../../spa/composables/useApiClient';
import { useAppContext } from '../../../spa/composables/useAppContext';
import LeadIcon from '../../common/components/LeadIcon.vue';
import DataTable from '../../common/components/DataTable.vue';
import MemberAvatar from '../../common/components/MemberAvatar.vue';
import PageHeader from '../../common/components/PageHeader.vue';
import StatTile from '../../common/components/StatTile.vue';
import { errorMessage, greeting, plural, shortDate } from '../../common/format';

const ctx = useAppContext();
const openQuick = inject('v2OpenQuick', () => {});
const openAccount = inject('v2OpenAccount', () => {});
const p = computed(() => ctx.permissions || {});
const userName = computed(() => ctx.user?.name || 'Me');
const firstName = computed(() => String(userName.value).split(' ')[0] || 'there');
const dateLabel = new Date().toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'long' });

const loading = ref(true);
const loadError = ref('');
const data = ref(null);

const totals = computed(() => data.value?.totals || { collected: null, expenses: null });
const counts = computed(() => data.value?.counts || {});
const expiring = computed(() => data.value?.expiring || []);
const endingToday = computed(() => expiring.value.filter((m) => m.days_left === 0).length);

const collectedNote = computed(() => {
  const parts = ['LKR'];
  if (totals.value.payment_count !== null && totals.value.payment_count !== undefined) parts.push(plural(totals.value.payment_count, 'payment'));
  return parts.join(' · ');
});
const renewColumns = computed(() => [
  { key: 'name', label: 'Member' },
  { key: 'phone_number', label: 'Phone', hide: 'md' },
  { key: 'end_date', label: 'Ends', hide: 'sm', value: renewWhen },
  p.value.paymentsManage && { key: 'renew', label: '', align: 'end', width: '1%' },
].filter(Boolean));

const renewalNote = computed(() => (endingToday.value ? `${endingToday.value} expire today` : 'Next 7 days'));

function amount(value) {
  return new Intl.NumberFormat('en-LK', { maximumFractionDigits: 0 }).format(Number(value) || 0);
}

function renewWhen(member) {
  const days = member.days_left;
  if (days === 0) return 'Today';
  if (days === 1) return 'Tomorrow';
  return shortDate(member.end_date);
}

function renewSub(member) {
  const days = member.days_left;
  let when = `ends ${shortDate(member.end_date)}`;
  if (days === 0) when = 'expires today';
  else if (days === 1) when = 'expires tomorrow';
  else if (days < 0) when = `ended ${shortDate(member.end_date)}`;
  return [member.member_code, when].filter(Boolean).join(' · ');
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

onMounted(load);
</script>
