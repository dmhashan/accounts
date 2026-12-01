<template>
  <section class="app-page-frame">
    <div class="app-page-scroll">
      <div class="max-w-4xl mx-auto px-0 pb-8 space-y-4">
        <!-- Alerts -->
        <div v-if="errorMessage" class="mx-4 mt-4 rounded-xl border border-red-200 dark:border-red-800 bg-red-50 dark:bg-red-900/20 px-4 py-3 text-sm text-red-700 dark:text-red-200">
          {{ errorMessage }}
        </div>
        <div v-if="successMessage" class="mx-4 mt-4 rounded-xl border border-green-200 dark:border-green-800 bg-green-50 dark:bg-green-900/20 px-4 py-3 text-sm text-green-700 dark:text-green-200">
          {{ successMessage }}
        </div>

        <div v-if="loading" class="mt-8 p-8 text-center text-sm text-secondary-400 dark:text-secondary-500">
          Loading...
        </div>

        <template v-else-if="member">
          <!-- Hero Card -->
          <MemberHeroCard
            :member="member"
            :permissions="permissions"
            :action-in-progress="actionInProgress"
            @toggle-status="toggleStatus"
            @toggle-verification="toggleVerification"
            @remove="removeMember"
            @open-topup="handleOpenTopup"
            @open-redeem="handleOpenRedeem"
            @update:photo-url="member.profile_photo_url = $event"
          />

          <!-- Front-desk actions -->
          <div v-if="canTakePayment || canSell" class="member-quick-actions mx-4">
            <RouterLink
              v-if="canTakePayment"
              :to="{ path: '/accounting/payments/membership', query: { member: member.id } }"
              class="member-quick-action member-quick-action-primary"
            >
              <WalletCards class="h-5 w-5" />
              Take payment
            </RouterLink>
            <RouterLink
              v-if="canSell"
              :to="{ path: '/sales/new', query: { member_id: member.id } }"
              class="member-quick-action"
            >
              <ShoppingBag class="h-5 w-5" />
              New sale
            </RouterLink>
          </div>

          <!-- Forms marked "Show after a member is added" that this member hasn't signed -->
          <RouterLink
            v-if="pendingForms > 0"
            :to="`/members/${member.id}/welcome`"
            class="mx-4 flex items-center gap-3 rounded-xl border border-amber-200 dark:border-amber-800 bg-amber-50 dark:bg-amber-900/20 px-4 py-3 text-sm text-amber-800 dark:text-amber-200"
          >
            <FileSignature class="h-5 w-5 shrink-0" />
            <span class="flex-1 font-semibold">{{ pendingForms }} {{ pendingForms === 1 ? 'form' : 'forms' }} to sign</span>
            <span class="text-xs font-semibold underline">Sign now</span>
          </RouterLink>

          <!-- Tabs: labelled, sticky while scrolling, swipe for more -->
          <div class="member-tabs">
            <nav ref="tabsNavRef" class="member-tabs-scroll" aria-label="Member tabs">
              <button
                v-for="tab in tabs"
                :key="tab.id"
                type="button"
                class="member-tab"
                :class="activeTab === tab.id ? 'member-tab-active' : ''"
                :data-tab="tab.id"
                :aria-current="activeTab === tab.id ? 'page' : undefined"
                @click="switchTab(tab.id)"
              >
                <component :is="tab.icon" class="hidden h-4 w-4 shrink-0 md:block" />
                <span class="whitespace-nowrap">{{ tab.label }}</span>
                <span v-if="tab.badge" class="member-tab-badge">{{ tab.badge }}</span>
              </button>
            </nav>
          </div>

          <!-- Tab content -->
          <MemberOverviewTab v-if="activeTab === 'overview'" :member="member" />

          <MemberBodyMeasurementsTab
            v-if="activeTab === 'measurements'"
            ref="measurementsTabRef"
            :member-id="member.id"
            :can-manage="permissions.edit"
          />

          <MemberWalletTab
            v-if="activeTab === 'wallet'"
            ref="walletTabRef"
            :member-id="member.id"
            :current-balance="member.current_balance"
            :can-manage="permissions.edit"
            @balance-updated="member = { ...member, current_balance: $event }"
          />

          <MemberPaymentsTab
            v-if="activeTab === 'payments'"
            ref="paymentsTabRef"
            :member-id="member.id"
          />

          <MemberSalesTab
            v-if="activeTab === 'sales'"
            ref="salesTabRef"
            :member-id="member.id"
          />

          <MemberWorkoutsTab
            v-if="activeTab === 'workouts'"
            ref="workoutsTabRef"
            :member-id="member.id"
          />

          <MemberDocumentsTab
            v-if="activeTab === 'documents'"
            ref="documentsTabRef"
            :member-id="member.id"
            :member="member"
            :can-manage="permissions.edit"
          />

          <MemberAttendanceTab
            v-if="activeTab === 'calendar'"
            ref="attendanceTabRef"
            :member-id="member.id"
            :joined-date="member.joined_date"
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
        </template>

        <div v-else-if="!loading" class="p-8 text-center text-sm text-secondary-400 dark:text-secondary-500">
          Member details are unavailable.
        </div>
      </div><!-- max-w-4xl -->
    </div><!-- app-page-scroll -->
  </section>

  <AppConfirmModal
    v-if="deleteMemberConfirm"
    title="Delete Member"
    message="Are you sure you want to delete this member? This cannot be undone."
    confirm-label="Delete"
    loading-label="Deleting..."
    :loading="actionInProgress === 'delete'"
    @confirm="confirmRemoveMember"
    @cancel="deleteMemberConfirm = false"
  />
</template>

<script setup>
import { computed, nextTick, onMounted, ref, watch } from 'vue';
import AppConfirmModal from '../components/AppConfirmModal.vue';
import { Banknote, CalendarDays, Cpu, Dumbbell, FileSignature, FileText, Ruler, ShoppingBag, UserRound, Wallet, WalletCards } from 'lucide-vue-next';
import { useRoute, useRouter } from 'vue-router';
import { apiRequest } from '../composables/useApiClient';
import { useAppContext } from '../composables/useAppContext';
import MemberHeroCard from '../components/member/MemberHeroCard.vue';
import MemberOverviewTab from '../components/member/MemberOverviewTab.vue';
import MemberWalletTab from '../components/member/MemberWalletTab.vue';
import MemberBodyMeasurementsTab from '../components/member/MemberBodyMeasurementsTab.vue';
import MemberPaymentsTab from '../components/member/MemberPaymentsTab.vue';
import MemberSalesTab from '../components/member/MemberSalesTab.vue';
import MemberWorkoutsTab from '../components/member/MemberWorkoutsTab.vue';
import MemberDocumentsTab from '../components/member/MemberDocumentsTab.vue';
import MemberAttendanceTab from '../components/member/MemberAttendanceTab.vue';
import MemberBiometricTab from '../components/member/MemberBiometricTab.vue';

const route = useRoute();
const router = useRouter();

const loading = ref(false);
const actionInProgress = ref('');
const errorMessage = ref('');
const successMessage = ref('');
const member = ref(null);
const permissions = ref({ edit: false, verify: false, delete: false });

// ── Tabs ──
const appContext = useAppContext();
const canTakePayment = computed(() => Boolean(appContext.permissions?.paymentsManage));
const canSell = computed(() => Boolean(appContext.permissions?.salesCreate));

// Ordered by how often the front desk opens them.
const TAB_DEFS = [
    { id: 'overview',     label: 'Overview',     icon: UserRound },
    { id: 'payments',     label: 'Payments',     icon: Banknote },
    { id: 'calendar',     label: 'Attendance',   icon: CalendarDays },
    { id: 'wallet',       label: 'Wallet',       icon: Wallet },
    { id: 'sales',        label: 'Sales',        icon: ShoppingBag },
    { id: 'workouts',     label: 'Workouts',     icon: Dumbbell },
    { id: 'measurements', label: 'Measurements', icon: Ruler },
    { id: 'documents',    label: 'Documents',    icon: FileText },
    { id: 'biometric',    label: 'Biometric',    icon: Cpu },
];
const TAB_IDS = TAB_DEFS.map((tab) => tab.id);

const tabs = computed(() => TAB_DEFS.map((tab) => {
    if (tab.id === 'payments' && Number(member.value?.total_outstanding_amount) > 0) return { ...tab, badge: 'Due' };
    return tab;
}));

// The open tab lives in the URL (?tab=payments) so Back and refresh keep it.
function tabFromQuery() {
    const id = String(route.query.tab || '');
    if (id === 'attendance') return 'calendar';
    return TAB_IDS.includes(id) ? id : 'overview';
}

const activeTab = ref(tabFromQuery());
const tabsNavRef = ref(null);

function scrollActiveTabIntoView() {
    const el = tabsNavRef.value?.querySelector(`[data-tab="${activeTab.value}"]`);
    el?.scrollIntoView?.({ block: 'nearest', inline: 'center', behavior: 'smooth' });
}

// Tab component refs for lazy load triggering
const walletTabRef = ref(null);
const measurementsTabRef = ref(null);
const paymentsTabRef = ref(null);
const salesTabRef = ref(null);
const workoutsTabRef = ref(null);
const documentsTabRef = ref(null);
const pendingForms = ref(0);
const attendanceTabRef = ref(null);

async function switchTab(id) {
    activeTab.value = id;
    const queryTab = id === 'overview' ? undefined : (id === 'calendar' ? 'attendance' : id);
    if (route.query.tab !== queryTab) {
        router.replace({ query: { ...route.query, tab: queryTab } }).catch(() => {});
    }
    await nextTick(); // wait for v-if to mount the component before calling exposed methods
    scrollActiveTabIntoView();
    if (!member.value) return;
    if (id === 'measurements') measurementsTabRef.value?.loadMeasurements(1);
    if (id === 'wallet') walletTabRef.value?.loadWalletData();
    if (id === 'payments') paymentsTabRef.value?.loadMemberPayments(1);
    if (id === 'sales') salesTabRef.value?.loadMemberSales(1);
    if (id === 'workouts') workoutsTabRef.value?.loadMemberWorkouts(1);
    if (id === 'documents') {
        documentsTabRef.value?.loadDocuments();
        documentsTabRef.value?.loadMemberForms();
    }
    if (id === 'calendar') attendanceTabRef.value?.loadAttendance();
}

async function handleOpenTopup() {
    if (activeTab.value !== 'wallet') await switchTab('wallet');
    walletTabRef.value?.openTopupModal();
}

async function handleOpenRedeem() {
    if (activeTab.value !== 'wallet') await switchTab('wallet');
    walletTabRef.value?.openRedeemModal();
}

async function loadMember() {
    loading.value = true;
    errorMessage.value = '';
    try {
        const response = await apiRequest(`/api/members/${route.params.id}`);
        member.value = response.data || null;
        permissions.value = response.permissions || permissions.value;
        pendingForms.value = Number(response.onboarding?.pending_forms ?? 0);
    } catch (error) {
        errorMessage.value = error?.response?.data?.message || 'Failed to load member details.';
    } finally {
        loading.value = false;
    }
}

async function toggleStatus() {
    if (!member.value) return;
    actionInProgress.value = 'status';
    errorMessage.value = '';
    successMessage.value = '';
    try {
        const response = await apiRequest(`/api/members/${member.value.id}/toggle-status`, { method: 'patch' });
        member.value = { ...member.value, is_active: response.is_active };
        successMessage.value = response.message || 'Member status updated successfully.';
    } catch (error) {
        errorMessage.value = error?.response?.data?.message || 'Failed to update member status.';
    } finally {
        actionInProgress.value = '';
    }
}

async function toggleVerification() {
    if (!member.value) return;
    actionInProgress.value = 'verification';
    errorMessage.value = '';
    successMessage.value = '';
    try {
        const response = await apiRequest(`/api/members/${member.value.id}/toggle-verification`, { method: 'patch' });
        member.value = { ...member.value, is_verified: response.is_verified };
        successMessage.value = response.message || 'Member verification updated successfully.';
    } catch (error) {
        errorMessage.value = error?.response?.data?.message || 'Failed to update member verification.';
    } finally {
        actionInProgress.value = '';
    }
}

const deleteMemberConfirm = ref(false);

function removeMember() {
    if (!member.value) return;
    deleteMemberConfirm.value = true;
}

async function confirmRemoveMember() {
    actionInProgress.value = 'delete';
    deleteMemberConfirm.value = false;
    errorMessage.value = '';
    successMessage.value = '';
    try {
        await apiRequest(`/api/members/${member.value.id}`, { method: 'delete' });
        router.push('/members');
    } catch (error) {
        errorMessage.value = error?.response?.data?.message || 'Failed to delete member.';
    } finally {
        actionInProgress.value = '';
    }
}

onMounted(async () => {
    await loadMember();
    // Opened on a specific tab (?tab=...): load that tab's data.
    if (activeTab.value !== 'overview') switchTab(activeTab.value);
});

// Browser Back/Forward between tabs.
watch(() => route.query.tab, () => {
    const id = tabFromQuery();
    if (id !== activeTab.value && member.value) switchTab(id);
});
</script>
