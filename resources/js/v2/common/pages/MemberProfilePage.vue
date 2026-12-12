<template>
  <div class="v2-page">
    <RouterLink to="/members" class="v2-back">
      <ChevronLeft :size="18" aria-hidden="true" /> Members
    </RouterLink>

    <p v-if="loadError" class="v2-error" role="alert">
      {{ loadError }}
    </p>
    <div v-if="loading && !member" class="v2-skeleton" style="height: 160px" />

    <template v-if="member">
      <!-- Member hero -->
      <section class="v2-card">
        <div class="v2-row" style="align-items: flex-start; flex-wrap: nowrap; gap: 14px">
          <MemberAvatar :name="member.name" :photo="member.profile_photo_url" size="lg" />
          <div style="min-width: 0; flex: 1">
            <h1 class="v2-page-title" style="font-size: 20px">
              {{ member.name }}
            </h1>
            <p class="v2-page-sub">
              {{ [member.biometric_member_id && `ID ${member.biometric_member_id}`, member.phone_number].filter(Boolean).join(' · ') || 'No phone number' }}
            </p>
            <div class="v2-row" style="margin-top: 8px">
              <span class="v2-badge" :class="statusTone">{{ statusLabel }}</span>
              <span v-if="!member.is_active" class="v2-badge">Inactive</span>
              <span v-if="member.is_temp" class="v2-badge new">Temporary</span>
              <span v-if="pendingForms > 0" class="v2-badge warn">{{ pendingForms }} form{{ pendingForms === 1 ? '' : 's' }} to sign</span>
            </div>
          </div>
        </div>
        <div class="v2-row" style="margin-top: 14px">
          <RouterLink v-if="p.paymentsManage" :to="{ path: '/accounting/payments/membership', query: { member: member.id } }" class="v2-btn primary">
            <RefreshCw :size="18" aria-hidden="true" /> Renew
          </RouterLink>
          <RouterLink v-if="p.salesCreate" :to="{ path: '/sales/new', query: { member_id: member.id } }" class="v2-btn">
            <ShoppingCart :size="18" aria-hidden="true" /> Sell
          </RouterLink>
          <RouterLink v-if="permissions.edit" :to="`/members/${member.id}/edit`" class="v2-btn">
            <Pencil :size="18" aria-hidden="true" /> Edit
          </RouterLink>
          <button
            v-if="permissions.edit"
            type="button"
            class="v2-btn ghost"
            :disabled="statusBusy"
            @click="toggleStatus"
          >
            {{ member.is_active ? 'Mark inactive' : 'Mark active' }}
          </button>
        </div>
        <p
          v-if="actionMessage"
          class="v2-sm v2-ok"
          role="status"
          style="margin-top: 10px"
        >
          {{ actionMessage }}
        </p>
      </section>

      <!-- Tabs -->
      <nav class="v2-tabline" aria-label="Member sections">
        <button
          v-for="tab in visibleTabs"
          :key="tab.id"
          type="button"
          :class="{ 'is-on': activeTab === tab.id }"
          :aria-current="activeTab === tab.id ? 'page' : undefined"
          @click="switchTab(tab.id)"
        >
          {{ tab.label }}
        </button>
      </nav>

      <div v-if="activeTab === 'overview'" class="v2-cols">
        <section class="v2-card">
          <div class="v2-card-head">
            <h2 class="v2-card-title">
              Membership
            </h2>
            <span class="v2-badge" :class="statusTone">{{ statusLabel }}</span>
          </div>
          <dl class="v2-kv">
            <dt>Plan</dt>
            <dd>{{ paymentInfo?.current_plan?.name || member.payment_plan || '—' }}</dd>
            <dt>Ends</dt>
            <dd>{{ shortDateLong(paymentInfo?.last_payment?.end_date) }}</dd>
            <dt>Last paid</dt>
            <dd>{{ shortDateLong(paymentInfo?.last_payment?.payment_date) }}</dd>
            <dt>Next start date</dt>
            <dd>{{ shortDateLong(paymentInfo?.next_start_date) }}</dd>
            <dt>Wallet</dt>
            <dd class="v2-num">
              {{ money(member.current_balance || 0) }}
            </dd>
          </dl>
        </section>
        <section class="v2-card">
          <div class="v2-card-head">
            <h2 class="v2-card-title">
              Details
            </h2>
          </div>
          <dl class="v2-kv">
            <dt>Phone</dt>
            <dd>{{ member.phone_number || '—' }}</dd>
            <dt>WhatsApp</dt>
            <dd>{{ member.whatsapp_number || (member.allow_whatsapp ? member.phone_number : '—') || '—' }}</dd>
            <dt>Email</dt>
            <dd style="overflow-wrap: anywhere">
              {{ member.email || '—' }}
            </dd>
            <dt>NIC</dt>
            <dd>{{ member.nic || '—' }}</dd>
            <dt>Date of birth</dt>
            <dd>{{ shortDateLong(member.date_of_birth) }}</dd>
            <dt>Joined</dt>
            <dd>{{ shortDateLong(member.joined_date) }}</dd>
            <dt>Address</dt>
            <dd>{{ member.address || '—' }}</dd>
          </dl>
          <p v-if="member.comment" class="v2-sm v2-muted" style="margin: 12px 0 0">
            {{ member.comment }}
          </p>
        </section>
      </div>

      <!-- The other tabs reuse the current app's member tab parts as they are -->
      <section v-else class="v2-card">
        <MemberPaymentsTab v-if="activeTab === 'payments'" ref="paymentsTabRef" :member-id="member.id" />
        <MemberAttendanceTab
          v-if="activeTab === 'attendance'"
          ref="attendanceTabRef"
          :member-id="member.id"
          :joined-date="member.joined_date"
        />
        <MemberWalletTab
          v-if="activeTab === 'wallet'"
          ref="walletTabRef"
          :member-id="member.id"
          :current-balance="Number(member.current_balance || 0)"
          :can-manage="permissions.edit"
          @balance-updated="member = { ...member, current_balance: $event }"
        />
        <MemberSalesTab v-if="activeTab === 'sales'" ref="salesTabRef" :member-id="member.id" />
        <MemberWorkoutsTab v-if="activeTab === 'workouts'" ref="workoutsTabRef" :member-id="member.id" />
        <MemberBodyMeasurementsTab
          v-if="activeTab === 'measurements'"
          ref="measurementsTabRef"
          :member-id="member.id"
          :can-manage="permissions.edit"
        />
        <MemberDocumentsTab
          v-if="activeTab === 'documents'"
          ref="documentsTabRef"
          :member-id="member.id"
          :member="member"
          :can-manage="permissions.edit"
        />
        <MemberBiometricTab
          v-if="activeTab === 'biometric'"
          :member-id="member.id"
          :biometric-member-id="member.biometric_member_id"
          :last-synced-at="member.biometric_last_synced_at"
          :profile-photo-url="member.profile_photo_url"
          :can-sync="permissions.edit"
          @synced="member = { ...member, biometric_last_synced_at: $event }"
          @assigned="member = { ...member, biometric_member_id: $event }"
          @photo-uploaded="member = { ...member, profile_photo_url: $event }"
        />
      </section>
    </template>
  </div>
</template>

<script setup>
// Member profile for the v2 front desk and admin apps. The hero and Overview are
// new; the other tabs use the current app's member tab parts unchanged, so every
// action they have (top-ups, receipts, biometric sync…) keeps working.
import { computed, nextTick, onMounted, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { ChevronLeft, Pencil, RefreshCw, ShoppingCart } from 'lucide-vue-next';
import MemberPaymentsTab from '../../../spa/components/member/MemberPaymentsTab.vue';
import MemberAttendanceTab from '../../../spa/components/member/MemberAttendanceTab.vue';
import MemberWalletTab from '../../../spa/components/member/MemberWalletTab.vue';
import MemberSalesTab from '../../../spa/components/member/MemberSalesTab.vue';
import MemberWorkoutsTab from '../../../spa/components/member/MemberWorkoutsTab.vue';
import MemberBodyMeasurementsTab from '../../../spa/components/member/MemberBodyMeasurementsTab.vue';
import MemberDocumentsTab from '../../../spa/components/member/MemberDocumentsTab.vue';
import MemberBiometricTab from '../../../spa/components/member/MemberBiometricTab.vue';
import { apiRequest } from '../../../spa/composables/useApiClient';
import { useAppContext } from '../../../spa/composables/useAppContext';
import MemberAvatar from '../components/MemberAvatar.vue';
import { errorMessage, expiryLabel, expiryTone, money } from '../format';

const props = defineProps({
  // Which tabs this app shows; the front desk keeps the five it uses most.
  tabs: { type: Array, default: () => ['overview', 'payments', 'attendance', 'wallet', 'sales', 'workouts', 'measurements', 'documents', 'biometric'] },
});

const ALL_TABS = [
  { id: 'overview', label: 'Overview' },
  { id: 'payments', label: 'Payments' },
  { id: 'attendance', label: 'Attendance' },
  { id: 'wallet', label: 'Wallet' },
  { id: 'sales', label: 'Sales' },
  { id: 'workouts', label: 'Workouts' },
  { id: 'measurements', label: 'Body' },
  { id: 'documents', label: 'Documents' },
  { id: 'biometric', label: 'Biometric' },
];

const ctx = useAppContext();
const route = useRoute();
const router = useRouter();
const p = computed(() => ctx.permissions || {});

const member = ref(null);
const permissions = ref({ edit: false, delete: false });
const pendingForms = ref(0);
const paymentInfo = ref(null);
const loading = ref(true);
const loadError = ref('');
const statusBusy = ref(false);
const actionMessage = ref('');

const visibleTabs = computed(() => ALL_TABS.filter((tab) => props.tabs.includes(tab.id)));
const activeTab = ref(tabFromQuery());

const paymentsTabRef = ref(null);
const attendanceTabRef = ref(null);
const walletTabRef = ref(null);
const salesTabRef = ref(null);
const workoutsTabRef = ref(null);
const measurementsTabRef = ref(null);
const documentsTabRef = ref(null);

const daysLeft = computed(() => {
  const end = paymentInfo.value?.last_payment?.end_date;
  if (!end) return null;
  const today = new Date();
  today.setHours(0, 0, 0, 0);
  return Math.round((new Date(`${end}T00:00:00`) - today) / 86400000);
});
const statusLabel = computed(() => expiryLabel(daysLeft.value));
const statusTone = computed(() => expiryTone(daysLeft.value));

function tabFromQuery() {
  const id = String(route.query.tab || '');
  return props.tabs.includes(id) ? id : 'overview';
}

function shortDateLong(value) {
  if (!value) return '—';
  const date = new Date(String(value).length <= 10 ? `${value}T00:00:00` : value);
  if (Number.isNaN(date.getTime())) return '—';
  return date.toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' });
}

async function switchTab(id) {
  activeTab.value = id;
  const queryTab = id === 'overview' ? undefined : id;
  if (route.query.tab !== queryTab) router.replace({ query: { ...route.query, tab: queryTab } }).catch(() => {});
  await nextTick();
  // The reused tab parts load when asked, the same way the current app does it.
  if (id === 'payments') paymentsTabRef.value?.loadMemberPayments?.(1);
  if (id === 'attendance') attendanceTabRef.value?.loadAttendance?.();
  if (id === 'wallet') walletTabRef.value?.loadWalletData?.();
  if (id === 'sales') salesTabRef.value?.loadMemberSales?.(1);
  if (id === 'workouts') workoutsTabRef.value?.loadMemberWorkouts?.(1);
  if (id === 'measurements') measurementsTabRef.value?.loadMeasurements?.(1);
  if (id === 'documents') {
    documentsTabRef.value?.loadDocuments?.();
    documentsTabRef.value?.loadMemberForms?.();
  }
}

async function load() {
  loading.value = true;
  loadError.value = '';
  try {
    const response = await apiRequest(`/api/members/${route.params.id}`);
    member.value = response?.data || null;
    permissions.value = response?.permissions || permissions.value;
    pendingForms.value = Number(response?.onboarding?.pending_forms ?? 0);
  } catch (error) {
    loadError.value = errorMessage(error, 'Could not load this member.');
  } finally {
    loading.value = false;
  }
  try {
    paymentInfo.value = await apiRequest(`/api/payments/member/${route.params.id}/payment-info`);
  } catch {
    paymentInfo.value = null;
  }
  if (member.value && activeTab.value !== 'overview') switchTab(activeTab.value);
}

async function toggleStatus() {
  statusBusy.value = true;
  actionMessage.value = '';
  try {
    const response = await apiRequest(`/api/members/${member.value.id}/toggle-status`, { method: 'patch' });
    member.value = { ...member.value, is_active: response.is_active };
    actionMessage.value = response.message || 'Member status updated.';
  } catch (error) {
    loadError.value = errorMessage(error, 'Could not change the member status.');
  } finally {
    statusBusy.value = false;
  }
}

watch(() => route.params.id, (id, old) => {
  if (id && id !== old) load();
});

onMounted(load);
</script>
