<template>
  <div>
    <PageHeader title="Member" back="/members" back-label="Back to members">
      <div v-if="member && permissions.edit" style="position: relative">
        <button
          type="button"
          class="v2-ib o"
          aria-label="More actions"
          :aria-expanded="menuOpen ? 'true' : 'false'"
          @click="menuOpen = !menuOpen"
        >
          <Ellipsis :size="18" aria-hidden="true" />
        </button>
        <div v-if="menuOpen" class="v2-card v2-menu" role="menu">
          <button
            type="button"
            role="menuitem"
            class="v2-list-item"
            :disabled="statusBusy"
            @click="toggleStatus"
          >
            {{ member.is_active ? 'Mark inactive' : 'Mark active' }}
          </button>
        </div>
      </div>
    </PageHeader>

    <div class="v2-page v2-stack" style="gap: 14px">
      <p v-if="loadError" class="v2-error" role="alert">
        {{ loadError }}
      </p>
      <div v-if="loading && !member" class="v2-skeleton" style="height: 160px" />

      <template v-if="member">
        <!-- Profile card -->
        <section class="v2-card">
          <div class="v2-row" style="align-items: flex-start; flex-wrap: nowrap; gap: 14px">
            <MemberAvatar :name="member.name" :photo="member.profile_photo_url" :px="56" />
            <div style="min-width: 0; flex: 1">
              <h1 style="margin: 0; font-size: 18px; font-weight: 700">
                {{ member.name }}
              </h1>
              <p class="v2-sm v2-muted" style="margin: 2px 0 0">
                {{ [member.biometric_member_id && `#${member.biometric_member_id}`, member.phone_number].filter(Boolean).join(' · ') || 'No phone number' }}
              </p>
              <div class="v2-row" style="margin-top: 8px; gap: 6px">
                <span v-if="!member.is_active" class="v2-badge v2-tone-nu"><i />Inactive</span>
                <span v-else class="v2-badge v2-tone-ok"><i />Active</span>
                <span v-if="member.is_verified" class="v2-badge v2-tone-info"><i />Verified</span>
                <span v-if="daysLeft !== null" class="v2-badge" :class="`v2-tone-${statusTone}`"><i />{{ statusLabel }}</span>
                <span v-if="member.is_temp" class="v2-badge v2-tone-new"><i />Temporary</span>
                <span v-if="pendingForms > 0" class="v2-badge v2-tone-warn"><i />{{ pendingForms }} form{{ pendingForms === 1 ? '' : 's' }} to sign</span>
              </div>
            </div>
          </div>
          <div class="v2-row" style="margin-top: 14px; flex-wrap: nowrap">
            <RouterLink
              v-if="p.paymentsManage"
              :to="{ path: '/accounting/payments/membership', query: { member: member.id } }"
              class="v2-btn primary full"
            >
              <RefreshCw :size="18" aria-hidden="true" /> Renew
            </RouterLink>
            <RouterLink v-if="permissions.edit" :to="`/members/${member.id}/edit`" class="v2-btn full">
              <Pencil :size="18" aria-hidden="true" /> Edit
            </RouterLink>
            <a
              v-if="member.phone_number"
              :href="`tel:${member.phone_number}`"
              class="v2-ib o"
              :aria-label="`Call ${member.name}`"
            >
              <Phone :size="18" aria-hidden="true" />
            </a>
          </div>
          <p
            v-if="actionMessage"
            class="v2-sm v2-ok"
            role="status"
            style="margin: 10px 0 0"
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

        <div v-if="activeTab === 'overview'" class="v2-stack" style="gap: 14px">
          <div class="v2-grid-3">
            <div class="v2-mini">
              <small>Plan</small>
              <b>{{ paymentInfo?.current_plan?.name || member.payment_plan || '—' }}</b>
            </div>
            <div class="v2-mini">
              <small>Joined</small>
              <b>{{ shortDateLong(member.joined_date) }}</b>
            </div>
            <div class="v2-mini">
              <small>Wallet</small>
              <b class="v2-num">{{ money(member.current_balance || 0) }}</b>
            </div>
          </div>

          <section class="v2-card" aria-label="Membership and details">
            <div class="v2-kvr">
              <span>Ends</span><b>{{ shortDateLong(paymentInfo?.last_payment?.end_date) }}</b>
            </div>
            <div class="v2-kvr">
              <span>Last paid</span><b>{{ shortDateLong(paymentInfo?.last_payment?.payment_date) }}</b>
            </div>
            <div class="v2-kvr">
              <span>Next start date</span><b>{{ shortDateLong(paymentInfo?.next_start_date) }}</b>
            </div>
            <div class="v2-kvr">
              <span>Phone</span><b>{{ member.phone_number || '—' }}</b>
            </div>
            <div class="v2-kvr">
              <span>WhatsApp</span><b>{{ member.whatsapp_number || (member.allow_whatsapp ? member.phone_number : '—') || '—' }}</b>
            </div>
            <div class="v2-kvr">
              <span>Email</span><b style="overflow-wrap: anywhere">{{ member.email || '—' }}</b>
            </div>
            <div class="v2-kvr">
              <span>NIC</span><b>{{ member.nic || '—' }}</b>
            </div>
            <div class="v2-kvr">
              <span>Date of birth</span><b>{{ shortDateLong(member.date_of_birth) }}</b>
            </div>
            <div class="v2-kvr">
              <span>Address</span><b>{{ member.address || '—' }}</b>
            </div>
            <p v-if="member.comment" class="v2-sm v2-muted" style="margin: 12px 0 0">
              {{ member.comment }}
            </p>
          </section>

          <div class="v2-row" style="gap: 8px">
            <button
              v-for="tab in extraTabs"
              :key="tab.id"
              type="button"
              class="v2-btn sm"
              @click="switchTab(tab.id)"
            >
              {{ tab.label }}
            </button>
            <RouterLink v-if="p.salesCreate" :to="{ path: '/sales/new', query: { member_id: member.id } }" class="v2-btn sm">
              <ShoppingCart :size="16" aria-hidden="true" /> Sell
            </RouterLink>
          </div>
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
  </div>
</template>

<script setup>
// Member profile for the v2 front desk and admin apps. The hero and Overview are
// new; the other tabs use the current app's member tab parts unchanged, so every
// action they have (top-ups, receipts, biometric sync…) keeps working.
import { computed, nextTick, onMounted, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { Ellipsis, Pencil, Phone, RefreshCw, ShoppingCart } from 'lucide-vue-next';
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
import PageHeader from '../components/PageHeader.vue';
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

// The design keeps five tabs; any others open from the buttons under Overview.
const MAIN_TABS = ['overview', 'payments', 'attendance', 'wallet', 'biometric'];
const allowedTabs = computed(() => ALL_TABS.filter((tab) => props.tabs.includes(tab.id)));
const visibleTabs = computed(() => {
  const main = allowedTabs.value.filter((tab) => MAIN_TABS.includes(tab.id));
  const current = allowedTabs.value.find((tab) => tab.id === activeTab.value && !MAIN_TABS.includes(tab.id));
  return current ? [...main, current] : main;
});
const extraTabs = computed(() => allowedTabs.value.filter((tab) => !MAIN_TABS.includes(tab.id)));
const menuOpen = ref(false);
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
  menuOpen.value = false;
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
