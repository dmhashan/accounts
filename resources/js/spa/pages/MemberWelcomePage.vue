<template>
  <section class="app-page-frame">
    <AppPageHeader show-back />

    <div ref="scrollRef" class="app-page-scroll">
      <div v-if="errorMessage" class="mb-4 rounded-lg border border-red-200 dark:border-red-800 bg-red-50 dark:bg-red-900/20 px-4 py-3 text-sm text-red-700 dark:text-red-200" role="alert">
        {{ errorMessage }}
      </div>

      <div v-if="loading" class="py-16 text-center text-sm text-secondary-400">
        Loading…
      </div>

      <!-- Signing one form: replaces the welcome view, Back returns to it -->
      <div v-else-if="signing" class="space-y-4">
        <div class="app-surface rounded-2xl p-5 md:p-6">
          <h2 class="text-lg font-semibold text-secondary-900 dark:text-white">
            {{ signing.title }}
          </h2>
          <p class="mt-0.5 mb-4 text-xs text-secondary-500 dark:text-secondary-400">
            For {{ summary?.member?.name }}
          </p>
          <div v-if="signError" class="mb-4 rounded-lg border border-red-200 dark:border-red-800 bg-red-50 dark:bg-red-900/20 px-3 py-2 text-sm text-red-700 dark:text-red-200" role="alert">
            {{ signError }}
          </div>
          <FormTemplateFill v-model:language="signLanguage" :template="signing" :responses="signResponses" />
        </div>
        <div class="member-form-actions">
          <button
            type="button"
            class="h-12 px-5 rounded-xl border border-secondary-300 dark:border-secondary-700 text-secondary-700 dark:text-secondary-200 font-semibold"
            :disabled="signSubmitting"
            @click="closeSign"
          >
            Back
          </button>
          <button
            type="button"
            class="h-12 px-5 bg-primary-600 hover:bg-primary-700 text-white rounded-xl font-semibold disabled:opacity-60"
            :disabled="signSubmitting"
            @click="submitSign"
          >
            {{ signSubmitting ? 'Signing…' : 'Submit & sign' }}
          </button>
        </div>
      </div>

      <div v-else-if="summary" class="space-y-4">
        <div class="member-welcome-hello">
          <p class="text-2xl font-bold leading-tight">
            Welcome, {{ summary.member.first_name || summary.member.name }}!
          </p>
          <p class="mt-1 text-sm opacity-90">
            <span v-if="summary.member.member_id">Member #{{ summary.member.member_id }}</span>
            <span v-if="summary.member.package"> · {{ summary.member.package }}</span>
          </p>
        </div>

        <div class="app-surface rounded-2xl p-5 md:p-6">
          <div class="mb-3 flex items-baseline justify-between gap-3">
            <h2 class="text-sm font-semibold text-secondary-800 dark:text-secondary-100">
              Body measurements
            </h2>
            <span class="text-xs text-secondary-400">optional</span>
          </div>
          <div class="grid grid-cols-2 gap-3">
            <AppFormField label="Weight">
              <div class="relative">
                <AppFormInput
                  v-model="weight"
                  type="number"
                  inputmode="decimal"
                  min="1"
                  max="500"
                  step="0.1"
                  class="pr-10"
                />
                <span class="pointer-events-none absolute right-4 top-1/2 -translate-y-1/2 text-sm text-secondary-400">kg</span>
              </div>
            </AppFormField>
            <AppFormField label="Height">
              <div class="relative">
                <AppFormInput
                  v-model="height"
                  type="number"
                  inputmode="decimal"
                  min="30"
                  max="300"
                  step="0.1"
                  class="pr-10"
                />
                <span class="pointer-events-none absolute right-4 top-1/2 -translate-y-1/2 text-sm text-secondary-400">cm</span>
              </div>
            </AppFormField>
          </div>
          <p v-if="measurementError" class="mt-2 text-xs text-red-600 dark:text-red-400">
            {{ measurementError }}
          </p>
          <p v-else-if="bmi" class="mt-2 text-sm text-secondary-500 dark:text-secondary-400">
            BMI <strong :class="bmi.tone">{{ bmi.value }} · {{ bmi.band }}</strong>
          </p>
        </div>

        <div v-if="summary.forms.length" class="app-surface rounded-2xl p-5 md:p-6">
          <div class="mb-1 flex items-baseline justify-between gap-3">
            <h2 class="text-sm font-semibold text-secondary-800 dark:text-secondary-100">
              Forms to sign
            </h2>
            <span class="text-xs text-secondary-400">{{ signedCount }} of {{ summary.forms.length }} signed</span>
          </div>
          <ul class="divide-y divide-secondary-100 dark:divide-secondary-800">
            <li v-for="form in summary.forms" :key="form.id" class="flex items-center gap-3 py-3">
              <div class="min-w-0 flex-1">
                <p class="text-sm font-semibold text-secondary-900 dark:text-white">
                  {{ form.title }}
                </p>
                <p class="text-xs text-secondary-500 dark:text-secondary-400">
                  <template v-if="form.signed">
                    Signed {{ formatTime(form.signed_at) }}
                  </template>
                  <template v-else>
                    {{ languageNames(form) }}
                  </template>
                </p>
              </div>
              <span v-if="form.signed" class="inline-flex items-center gap-1 text-sm font-semibold text-green-600 dark:text-green-400">
                <Check class="h-4 w-4" /> Signed
              </span>
              <button
                v-else
                type="button"
                class="h-10 px-4 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-sm font-semibold"
                @click="openSign(form)"
              >
                Sign
              </button>
            </li>
          </ul>
        </div>

        <div class="member-form-actions">
          <button
            type="button"
            class="h-12 px-5 rounded-xl font-semibold disabled:opacity-60"
            :class="canTakePayment ? 'border border-secondary-300 dark:border-secondary-700 text-secondary-700 dark:text-secondary-200' : 'bg-primary-600 hover:bg-primary-700 text-white'"
            :disabled="saving"
            @click="finish(false)"
          >
            Finish
          </button>
          <button
            v-if="canTakePayment"
            type="button"
            class="h-12 px-5 bg-primary-600 hover:bg-primary-700 text-white rounded-xl font-semibold disabled:opacity-60"
            :disabled="saving"
            @click="finish(true)"
          >
            {{ saving ? 'Saving…' : 'Take payment' }}
          </button>
        </div>
      </div>

      <div v-else-if="!loading" class="member-form-actions">
        <button type="button" class="h-12 px-5 bg-primary-600 hover:bg-primary-700 text-white rounded-xl font-semibold" @click="openMember">
          Open member
        </button>
      </div>
    </div>
  </section>
</template>

<script setup>
import { computed, nextTick, onMounted, reactive, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { Check } from 'lucide-vue-next';
import { apiRequest } from '../composables/useApiClient';
import { useAppContext } from '../composables/useAppContext';
import AppPageHeader from '../components/AppPageHeader.vue';
import AppFormField from '../components/forms/AppFormField.vue';
import AppFormInput from '../components/forms/AppFormInput.vue';
import FormTemplateFill from '../components/forms/FormTemplateFill.vue';
import { FORM_LANGUAGES, emptyResponses, firstMissingRequired } from '../utils/formTemplateFill';

const route = useRoute();
const router = useRouter();
const appContext = useAppContext();
const memberId = computed(() => route.params.id);
const canTakePayment = computed(() => Boolean(appContext.permissions?.paymentsManage));

const scrollRef = ref(null);
const loading = ref(true);
const errorMessage = ref('');
const summary = ref(null);

// ── Measurements ──
const weight = ref('');
const height = ref('');
const measurementError = ref('');
const saving = ref(false);

const bmi = computed(() => {
    const w = Number(weight.value);
    const h = Number(height.value) / 100;
    if (!w || !h || h < 0.3) return null;
    const value = w / (h * h);
    if (!Number.isFinite(value)) return null;
    if (value < 18.5) return { value: value.toFixed(1), band: 'Underweight', tone: 'text-amber-600 dark:text-amber-400' };
    if (value < 25) return { value: value.toFixed(1), band: 'Normal', tone: 'text-green-600 dark:text-green-400' };
    if (value < 30) return { value: value.toFixed(1), band: 'Overweight', tone: 'text-amber-600 dark:text-amber-400' };
    return { value: value.toFixed(1), band: 'Obese', tone: 'text-red-600 dark:text-red-400' };
});

const signedCount = computed(() => (summary.value?.forms ?? []).filter(f => f.signed).length);

function languageNames(form) {
    const trans = form.translations ?? {};
    return FORM_LANGUAGES.filter(l => l.code === 'en' || trans[l.code]).map(l => l.label).join(', ');
}

function formatTime(iso) {
    if (!iso) return '';
    const date = new Date(iso);
    return Number.isNaN(date.getTime()) ? '' : date.toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' });
}

async function load() {
    loading.value = true;
    errorMessage.value = '';
    try {
        const response = await apiRequest(`/api/members/${memberId.value}/onboarding`);
        summary.value = response?.data ?? null;
        const today = new Date().toISOString().slice(0, 10);
        const m = summary.value?.measurement;
        if (m && m.measurement_date === today) {
            weight.value = String(m.weight);
            height.value = String(m.height);
        }
    } catch (error) {
        errorMessage.value = error?.response?.data?.message || 'Could not load the welcome step.';
    } finally {
        loading.value = false;
    }
}

/** Saves weight and height when either was typed. Returns false when the pair is incomplete. */
async function saveMeasurement() {
    measurementError.value = '';
    const hasWeight = String(weight.value).trim() !== '';
    const hasHeight = String(height.value).trim() !== '';
    if (!hasWeight && !hasHeight) return true;
    if (!hasWeight || !hasHeight) {
        measurementError.value = hasWeight ? 'Enter height as well as weight.' : 'Enter weight as well as height.';
        return false;
    }
    try {
        await apiRequest(`/api/members/${memberId.value}/onboarding/measurement`, {
            method: 'post',
            data: { weight: Number(weight.value), height: Number(height.value) },
        });
        return true;
    } catch (error) {
        measurementError.value = error?.response?.data?.message || 'Could not save measurements.';
        return false;
    }
}

async function finish(takePayment) {
    saving.value = true;
    try {
        if (!(await saveMeasurement())) return;
        if (takePayment) {
            router.replace({ path: '/accounting/payments/membership', query: { member: memberId.value } });
        } else {
            openMember();
        }
    } finally {
        saving.value = false;
    }
}

function openMember() {
    router.replace(`/members/${memberId.value}`);
}

// ── Signing ──
const signing = ref(null);
const signLanguage = ref('en');
const signResponses = reactive({});
const signError = ref('');
const signSubmitting = ref(false);

function openSign(form) {
    Object.keys(signResponses).forEach((key) => delete signResponses[key]);
    Object.assign(signResponses, emptyResponses(form));
    signLanguage.value = 'en';
    signError.value = '';
    signing.value = form;
    nextTick(() => scrollRef.value?.scrollTo?.({ top: 0 }));
}

function closeSign() {
    signing.value = null;
}

async function submitSign() {
    signError.value = '';
    const missing = firstMissingRequired(signing.value, signResponses);
    if (missing) {
        signError.value = `"${missing.label}" is required.`;
        return;
    }
    signSubmitting.value = true;
    try {
        const response = await apiRequest(
            `/api/members/${memberId.value}/onboarding/forms/${signing.value.id}/submit`,
            { method: 'post', data: { responses: { ...signResponses }, language: signLanguage.value } },
        );
        const form = summary.value.forms.find(f => f.id === signing.value.id);
        if (form) {
            form.signed = true;
            form.signed_at = response?.data?.signed_at ?? new Date().toISOString();
        }
        signing.value = null;
    } catch (error) {
        signError.value = error?.response?.data?.message || 'Could not submit the form.';
    } finally {
        signSubmitting.value = false;
    }
}

onMounted(load);
</script>
