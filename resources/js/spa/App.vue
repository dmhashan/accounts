<template>
  <div class="app-shell flex overflow-hidden">
    <div class="pointer-events-none fixed inset-0 -z-10">
      <div class="absolute -top-24 -right-32 h-96 w-96 rounded-full bg-primary-500/15 blur-3xl dark:bg-primary-700/10" />
      <div class="absolute -bottom-36 left-0 h-[26rem] w-[26rem] rounded-full bg-emerald-500/12 blur-3xl dark:bg-emerald-700/10" />
    </div>

    <AppSidebar />

    <AppMobileDrawer :open="mobileMenuOpen" @close="mobileMenuOpen = false" />

    <AppRouteDrawer :open="drawerOpen" @close="closeRouteDrawer" />

    <div class="app-shell-viewport relative flex min-w-0 flex-1 flex-col overflow-hidden">
      <AppMobileTopBar :menu-open="mobileMenuOpen" @open-menu="mobileMenuOpen = true" />
      <div v-if="routeLoader.loading" class="app-progress-bar shrink-0" />

      <main class="app-main">
        <div class="flex min-h-0 flex-1 flex-col overflow-hidden">
          <!-- While a form drawer is open, the page underneath keeps rendering its own route. -->
          <AppBaseRouteView :route="baseRoute" :view-key="baseKey" />
        </div>
      </main>
    </div>

    <!-- AssistiveTouch -->
    <AssistiveTouchButton :hidden="mobileMenuOpen || drawerOpen" :actions="assistiveActions" @menu-open="handleAssistiveMenuOpen" />

    <div
      v-if="assistiveFeedback.show"
      class="fixed top-4 left-1/2 -translate-x-1/2 z-[70] pointer-events-none rounded-xl border px-4 py-2.5 text-sm font-medium shadow-xl"
      :class="assistiveFeedback.type === 'success'
        ? 'border-green-200 bg-green-50 text-green-800 dark:border-green-800 dark:bg-green-900 dark:text-green-100'
        : 'border-red-200 bg-red-50 text-red-800 dark:border-red-800 dark:bg-red-900 dark:text-red-100'
      "
    >
      {{ assistiveFeedback.message }}
    </div>

    <CalculatorModal v-if="calculatorOpen" @close="calculatorOpen = false" />
    <AppConfirmModal
      v-if="keepUnlockConfirmOpen"
      title="Danger: Keep Door Unlocked?"
      confirm-label="Keep Door Unlocked"
      cancel-label="Cancel"
      loading-label="Unlocking..."
      variant="danger"
      :loading="keepUnlockConfirmLoading"
      @confirm="confirmDoorKeepUnlock"
      @cancel="cancelDoorKeepUnlock"
    >
      <div class="flex gap-3">
        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-red-100 text-red-700 dark:bg-red-950 dark:text-red-300">
          <TriangleAlert class="h-5 w-5" />
        </div>
        <p class="text-sm font-medium text-red-800 dark:text-red-200">
          This will leave the door open to everyone until it is reset to usual access. Only continue if staff are actively monitoring the entrance.
        </p>
      </div>
    </AppConfirmModal>
  </div>
</template>

<script setup>
import { computed, onMounted, onUnmounted, ref, shallowRef, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import {
  Calculator,
  LayoutDashboard,
  Receipt,
  Search,
  LoaderCircle,
  LockOpen,
  RotateCcw,
  ShoppingBag,
  TriangleAlert,
  UserRoundPlus,
  WalletCards,
} from 'lucide-vue-next';
import AppSidebar from './layout/AppSidebar.vue';
import AppMobileDrawer from './layout/AppMobileDrawer.vue';
import AppMobileTopBar from './layout/AppMobileTopBar.vue';
import AppRouteDrawer from './layout/AppRouteDrawer.vue';
import AppBaseRouteView from './layout/AppBaseRouteView.vue';
import AssistiveTouchButton from './components/AssistiveTouchButton.vue';
import CalculatorModal from './components/CalculatorModal.vue';
import AppConfirmModal from './components/AppConfirmModal.vue';
import { apiMutationCount, apiRequest } from './composables/useApiClient';
import { useAppContext } from './composables/useAppContext';
import { routeLoader } from './routeLoader';
import { drawerParentPath } from './router';

const mobileMenuOpen = ref(false);
const calculatorOpen = ref(false);
const keepUnlockConfirmOpen = ref(false);
const keepUnlockConfirmLoading = ref(false);
const biometricConnected = ref(false);
const doorStatusLoading = ref(false);
const doorKeepUnlocked = ref(false);
const assistiveFeedback = ref({ show: false, type: 'success', message: '' });
const appContext = useAppContext();
const router = useRouter();
const route = useRoute();
let assistiveFeedbackTimer = null;

// ── Form drawers ────────────────────────────────────────────────────────────
// Routes marked meta.drawer (router.js) open in a side drawer over the page you
// were on. That page stays mounted, and reloads only if the form saved something.
const lastBaseRoute = shallowRef(null);
const baseKey = ref(0);
const drawerOpen = computed(() => Boolean(route.meta?.drawer));
let mutationsAtOpen = 0;

const baseRoute = computed(() => {
  if (!drawerOpen.value) return router.currentRoute.value;
  return lastBaseRoute.value ?? router.resolve(drawerParentPath(route));
});

watch(() => route.fullPath, () => {
  if (!route.meta?.drawer && route.matched.length) lastBaseRoute.value = router.currentRoute.value;
}, { immediate: true });

watch(drawerOpen, (open) => {
  if (open) {
    mutationsAtOpen = apiMutationCount.value;
    mobileMenuOpen.value = false;
  } else if (apiMutationCount.value !== mutationsAtOpen) {
    baseKey.value += 1;
  }
}, { immediate: true });

function closeRouteDrawer() {
  const target = baseRoute.value.fullPath;
  if (window.history.state?.back === target) router.back();
  else router.replace(target);
}

function showAssistiveFeedback(type, message) {
  assistiveFeedback.value = { show: true, type, message };
  if (assistiveFeedbackTimer) clearTimeout(assistiveFeedbackTimer);
  assistiveFeedbackTimer = setTimeout(() => {
    assistiveFeedback.value.show = false;
  }, 2400);
}

async function refreshBiometricConnection() {
  if (!appContext.permissions?.settingsBiometric) {
    biometricConnected.value = false;
    doorKeepUnlocked.value = false;
    return;
  }

  try {
    const cfg = await apiRequest('/api/settings/configuration');
    const enabled = (cfg?.data?.['biometric.enabled'] ?? '0') === '1';
    const maker = cfg?.data?.['biometric.device_maker'] ?? '';
    const ip = cfg?.data?.['biometric.device_ip'] ?? '';

    if (!enabled || !maker || !ip) {
      biometricConnected.value = false;
      doorKeepUnlocked.value = false;
      return;
    }

    const result = await apiRequest('/api/settings/biometric/test-connection', { method: 'post' });
    biometricConnected.value = Boolean(result?.success);
    if (!biometricConnected.value) doorKeepUnlocked.value = false;
  } catch {
    biometricConnected.value = false;
    doorKeepUnlocked.value = false;
  }
}

async function triggerBiometricAction(path, options = {}) {
  try {
    const response = await apiRequest(path, { method: 'post' });
    showAssistiveFeedback('success', options.successMessage || response?.message || 'Action completed successfully.');
    if (typeof options.onSuccess === 'function') options.onSuccess();
  } catch (err) {
    biometricConnected.value = false;
    doorKeepUnlocked.value = false;
    showAssistiveFeedback('error', err?.response?.data?.message || 'Action failed. Check biometric connection.');
    if (typeof options.onError === 'function') options.onError(err);
  }
}

function requestDoorKeepUnlock() {
  keepUnlockConfirmOpen.value = true;
}

function cancelDoorKeepUnlock() {
  if (keepUnlockConfirmLoading.value) return;
  keepUnlockConfirmOpen.value = false;
}

async function confirmDoorKeepUnlock() {
  if (keepUnlockConfirmLoading.value) return;
  keepUnlockConfirmLoading.value = true;
  try {
    await triggerBiometricAction('/api/settings/biometric/keep-unlock', {
      onSuccess: () => {
        doorKeepUnlocked.value = true;
        keepUnlockConfirmOpen.value = false;
      },
    });
  } finally {
    keepUnlockConfirmLoading.value = false;
  }
}

async function refreshDoorStatus() {
  if (!biometricConnected.value) return;

  doorStatusLoading.value = true;
  try {
    const response = await apiRequest('/api/settings/biometric/door-status');
    doorKeepUnlocked.value = (response?.state === 'keep_unlock');
  } catch {
    // Keep existing local state if status lookup fails.
  } finally {
    doorStatusLoading.value = false;
  }
}

async function handleAssistiveMenuOpen() {
  if (!biometricConnected.value) {
    await refreshBiometricConnection();
  }
  await refreshDoorStatus();
}

/**
 * AssistiveTouch actions registry.
 * To add a new option later: push a new entry here.
 * Each entry: { id, label, icon (Lucide component), handler }
 */
const assistiveActions = computed(() => {
  // Ordered by how often the front desk uses them: payments and new members first.
  const actions = [];

  if (appContext.permissions?.paymentsManage) {
    actions.push({
      id: 'membership-payment',
      label: 'Membership Payment',
      icon: WalletCards,
      color: 'blue',
      // Opens as a drawer over the current page.
      handler: () => router.push('/accounting/payments/membership'),
    });
  }

  if (appContext.permissions?.membersCreate) {
    actions.push({
      id: 'member-create',
      label: 'Add Member',
      icon: UserRoundPlus,
      color: 'green',
      handler: () => router.push('/members/new'),
    });
  }

  if (appContext.permissions?.salesCreate) {
    actions.push({
      id: 'sale-create',
      label: 'New Sale',
      icon: ShoppingBag,
      color: 'purple',
      handler: () => router.push('/sales/new'),
    });
  }

  if (appContext.permissions?.membersList) {
    actions.push({
      id: 'member-find',
      label: 'Find Member',
      icon: Search,
      color: 'indigo',
      handler: () => router.push({ path: '/members', query: { focus: 'search', open: Date.now() } }),
    });
  }

  if (appContext.permissions?.expenses) {
    actions.push({
      id: 'expense-create',
      label: 'Add Expense',
      icon: Receipt,
      color: 'amber',
      handler: () => router.push('/accounting/expenses/new'),
    });
  }

  actions.push({
    id: 'calculator',
    label: 'Calculator',
    icon: Calculator,
    color: 'orange',
    handler: () => { calculatorOpen.value = true; },
  });

  if (appContext.permissions?.dashboard) {
    actions.push({
      id: 'dashboard',
      label: 'Dashboard',
      icon: LayoutDashboard,
      color: 'primary',
      handler: () => router.push('/dashboard'),
    });
  }

  if (biometricConnected.value) {
    if (doorStatusLoading.value) {
      return [
        ...actions,
        {
          id: 'biometric-status-loading',
          label: 'Checking Door...',
          icon: LoaderCircle,
          color: 'indigo',
          loading: true,
          disabled: true,
          handler: () => {},
        },
      ];
    }

    if (!doorKeepUnlocked.value) {
      return [
        ...actions,
        {
          id: 'biometric-unlock',
          label: 'Door Unlock',
          icon: LockOpen,
          color: 'green',
          handler: () => triggerBiometricAction('/api/settings/biometric/unlock'),
        },
        {
          id: 'biometric-keep-unlock',
          label: 'Door Keep Unlock',
          icon: TriangleAlert,
          color: 'red',
          handler: requestDoorKeepUnlock,
        },
      ];
    }

    return [
      ...actions,
      {
        id: 'biometric-reset-mode',
        label: 'Reset to Usual Access',
        icon: RotateCcw,
        color: 'amber',
        handler: () => triggerBiometricAction('/api/settings/biometric/close', {
          successMessage: 'Door reset to usual mode. Only valid authenticated access is allowed.',
          onSuccess: () => { doorKeepUnlocked.value = false; },
        }),
      },
    ];
  }

  return actions;
});

onMounted(() => {
  refreshBiometricConnection();
});

onUnmounted(() => {
  if (assistiveFeedbackTimer) clearTimeout(assistiveFeedbackTimer);
});
</script>
