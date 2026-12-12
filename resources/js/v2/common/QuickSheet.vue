<template>
  <div class="v2-sheet-backdrop" @click.self="$emit('close')">
    <section
      ref="sheetRef"
      class="v2-sheet"
      role="dialog"
      aria-modal="true"
      aria-labelledby="v2-quick-title"
      tabindex="-1"
      @keydown.esc="$emit('close')"
    >
      <div class="v2-sheet-handle" />
      <div class="v2-sheet-head">
        <h2 id="v2-quick-title" class="v2-sheet-title">
          Quick actions
        </h2>
        <button
          type="button"
          class="v2-ib"
          aria-label="Close"
          @click="$emit('close')"
        >
          <X :size="20" />
        </button>
      </div>

      <div v-if="actions.length" class="v2-qa-grid">
        <button
          v-for="action in actions"
          :key="action.id"
          type="button"
          class="v2-qa"
          @click="run(action)"
        >
          <LeadIcon :icon="action.icon" :tone="action.tone || 'nu'" />
          {{ action.label }}
        </button>
      </div>

      <template v-if="showDoors">
        <div class="v2-section-label">
          Doors
        </div>
        <p v-if="doorChecking" class="v2-muted v2-sm">
          Checking the door…
        </p>
        <p v-else-if="!doorConnected" class="v2-muted v2-sm">
          The door device is not connected, so the door buttons are hidden.
        </p>
        <template v-else-if="confirmKeepOpen">
          <div class="v2-banner bad">
            <TriangleAlert :size="20" aria-hidden="true" />
            <div class="v2-banner-main">
              <div class="v2-banner-title">
                Keep the door unlocked?
              </div>
              It stays open to everyone until you reset it. Only do this while staff are watching the entrance.
            </div>
          </div>
          <div class="v2-row" style="margin-top: 10px">
            <button
              type="button"
              class="v2-btn"
              :disabled="doorBusy"
              @click="confirmKeepOpen = false"
            >
              Cancel
            </button>
            <button
              type="button"
              class="v2-btn primary"
              :disabled="doorBusy"
              @click="keepUnlocked"
            >
              {{ doorBusy ? 'Unlocking…' : 'Keep door unlocked' }}
            </button>
          </div>
        </template>
        <div v-else-if="doorKeptOpen" class="v2-stack" style="gap: 8px">
          <div class="v2-banner warn">
            <LockOpen :size="20" aria-hidden="true" />
            <div class="v2-banner-main">
              The door is being kept unlocked.
            </div>
          </div>
          <button
            type="button"
            class="v2-action"
            :disabled="doorBusy"
            @click="resetDoor"
          >
            <span class="v2-action-icon warn"><RotateCcw :size="20" aria-hidden="true" /></span>
            Reset to usual access
          </button>
        </div>
        <div v-else class="v2-card flush">
          <div class="v2-list-item">
            <LeadIcon :icon="DoorOpen" tone="info" />
            <span class="v2-list-main">
              <span class="v2-list-title" style="display: block">Front door</span>
              <span class="v2-list-sub" style="display: block">Connected</span>
            </span>
            <button
              type="button"
              class="v2-btn sm t"
              :disabled="doorBusy"
              @click="unlockOnce"
            >
              <LockOpen :size="16" aria-hidden="true" /> Unlock
            </button>
            <button
              type="button"
              class="v2-btn sm"
              :disabled="doorBusy"
              @click="confirmKeepOpen = true"
            >
              Keep open
            </button>
          </div>
        </div>
      </template>

      <template v-if="roleApp.quickExtras?.calculator">
        <div class="v2-section-label">
          Calculator
        </div>
        <button type="button" class="v2-card v2-list-item v2-row-btn" @click="calculatorOpen = true">
          <LeadIcon :icon="Calculator" tone="info" />
          <span class="v2-list-main">
            <span class="v2-list-title" style="display: block">Open the calculator</span>
            <span class="v2-list-sub" style="display: block">Add up a bill or work out change</span>
          </span>
        </button>
      </template>

      <p
        v-if="feedback"
        class="v2-sm"
        :class="feedbackBad ? 'v2-bad' : 'v2-ok'"
        role="status"
        style="margin-top: 12px"
      >
        {{ feedback }}
      </p>
    </section>

    <CalculatorModal v-if="calculatorOpen" @close="calculatorOpen = false" />
  </div>
</template>

<script setup>
// The + button's sheet: the quick actions, the front door buttons and the
// calculator. The door and calculator parts copy the logic of the current app's
// floating menu (resources/js/spa/App.vue), which stays as it is.
import { computed, inject, nextTick, onMounted, ref } from 'vue';
import { Calculator, DoorOpen, LockOpen, RotateCcw, TriangleAlert, X } from 'lucide-vue-next';
import CalculatorModal from '../../spa/components/CalculatorModal.vue';
import { apiRequest } from '../../spa/composables/useApiClient';
import { useAppContext } from '../../spa/composables/useAppContext';
import LeadIcon from './components/LeadIcon.vue';
import { errorMessage } from './format';

const emit = defineEmits(['close']);

const roleApp = inject('roleApp');
const ctx = useAppContext();
const sheetRef = ref(null);
const calculatorOpen = ref(false);
const feedback = ref('');
const feedbackBad = ref(false);

const actions = computed(() => roleApp.quickActions || []);
const showDoors = computed(() => Boolean(roleApp.quickExtras?.doors && ctx.permissions?.settingsBiometric));

function run(action) {
  emit('close');
  action.handler();
}

// ── Front door ──────────────────────────────────────────────────────────────
const doorChecking = ref(false);
const doorConnected = ref(false);
const doorKeptOpen = ref(false);
const doorBusy = ref(false);
const confirmKeepOpen = ref(false);

async function checkDoor() {
  if (!showDoors.value) return;
  doorChecking.value = true;
  try {
    const cfg = await apiRequest('/api/settings/configuration');
    const enabled = (cfg?.data?.['biometric.enabled'] ?? '0') === '1';
    const maker = cfg?.data?.['biometric.device_maker'] ?? '';
    const ip = cfg?.data?.['biometric.device_ip'] ?? '';
    if (!enabled || !maker || !ip) {
      doorConnected.value = false;
      return;
    }
    const result = await apiRequest('/api/settings/biometric/test-connection', { method: 'post' });
    doorConnected.value = Boolean(result?.success);
    if (doorConnected.value) {
      const status = await apiRequest('/api/settings/biometric/door-status');
      doorKeptOpen.value = status?.state === 'keep_unlock';
    }
  } catch {
    doorConnected.value = false;
  } finally {
    doorChecking.value = false;
  }
}

async function doorAction(path, successMessage, onSuccess) {
  doorBusy.value = true;
  feedback.value = '';
  try {
    const response = await apiRequest(path, { method: 'post' });
    feedbackBad.value = false;
    feedback.value = successMessage || response?.message || 'Done.';
    onSuccess?.();
  } catch (error) {
    feedbackBad.value = true;
    feedback.value = errorMessage(error, 'That did not work. Check the door device connection.');
  } finally {
    doorBusy.value = false;
  }
}

function unlockOnce() {
  doorAction('/api/settings/biometric/unlock', 'Door unlocked.');
}

function keepUnlocked() {
  doorAction('/api/settings/biometric/keep-unlock', 'The door will stay unlocked until you reset it.', () => {
    doorKeptOpen.value = true;
    confirmKeepOpen.value = false;
  });
}

function resetDoor() {
  doorAction('/api/settings/biometric/close', 'Door reset to usual access.', () => {
    doorKeptOpen.value = false;
  });
}

onMounted(() => {
  nextTick(() => sheetRef.value?.focus());
  checkDoor();
});
</script>
