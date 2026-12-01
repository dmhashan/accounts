<template>
  <section class="app-page-frame">
    <AppPageHeader show-back />

    <div class="app-page-scroll">
      <div v-if="errorMessage" class="mb-4 rounded-lg border border-red-200 dark:border-red-800 bg-red-50 dark:bg-red-900/20 px-4 py-3 text-sm text-red-700 dark:text-red-200">
        {{ errorMessage }}
      </div>

      <form ref="formRef" class="space-y-4" @submit.prevent="submit()">
        <!-- Essentials: all a new member needs -->
        <div class="app-surface rounded-2xl p-5 md:p-6">
          <h2 class="text-xs font-semibold text-secondary-500 dark:text-secondary-400 uppercase tracking-widest mb-4">
            Essentials
          </h2>
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <AppFormField label="Full Name" required>
              <AppFormInput v-model="form.name" required autocomplete="off" />
            </AppFormField>
            <AppFormField label="Phone Number" required>
              <AppFormPhoneInput v-model="form.phone_number" required />
            </AppFormField>
            <AppFormField label="Payment Plan" required>
              <AppSearchableDropdown
                v-model="form.payment_plan_id"
                :options="paymentPlans"
                :option-label="option => option.name"
                :option-key="option => option.id"
                placeholder="Select payment plan"
                no-results-text="No plans found."
                searchable
                required
              />
            </AppFormField>
            <AppFormField label="Price" required>
              <AppFormInput
                v-model="form.price"
                type="number"
                step="0.01"
                min="0"
                readonly
                required
              />
            </AppFormField>
          </div>
        </div>

        <!-- Everything else is optional; collapsed when adding a member -->
        <div class="app-surface rounded-2xl">
          <button
            type="button"
            class="flex w-full items-center justify-between gap-3 px-5 py-4 text-left md:px-6"
            :aria-expanded="showMore"
            aria-controls="member-more-details"
            @click="showMore = !showMore"
          >
            <span>
              <span class="block text-xs font-semibold text-secondary-500 dark:text-secondary-400 uppercase tracking-widest">More details</span>
              <span class="mt-0.5 block text-xs text-secondary-400 dark:text-secondary-500">NIC, gender, birthday, email, address, admission fee, joined date</span>
            </span>
            <ChevronDown class="h-5 w-5 shrink-0 text-secondary-400 transition-transform" :class="showMore ? 'rotate-180' : ''" />
          </button>
          <div v-show="showMore" id="member-more-details" class="grid grid-cols-1 md:grid-cols-2 gap-4 px-5 pb-5 md:px-6 md:pb-6">
            <AppFormField label="NIC" optional>
              <AppFormInput v-model="form.nic" placeholder="Old (9+V/X) or New (12 digits)" />
              <div v-if="nicValidation.status === 'valid'" class="mt-1.5 flex items-center gap-1.5 text-xs text-green-600 dark:text-green-400">
                <CheckCircle class="h-3.5 w-3.5 shrink-0" />
                <span>{{ nicValidation.gender === 'male' ? 'Male' : 'Female' }} · Born {{ nicValidation.dateOfBirth }}</span>
              </div>
              <div v-else-if="nicValidation.status === 'invalid'" class="mt-1.5 flex items-center gap-1.5 text-xs text-red-500 dark:text-red-400">
                <AlertCircle class="h-3.5 w-3.5 shrink-0" />
                <span>{{ nicValidation.message }}</span>
              </div>
            </AppFormField>
            <AppFormField label="Gender" optional>
              <AppSearchableDropdown
                v-model="form.gender"
                :options="[
                  { id: 'male', label: 'Male' },
                  { id: 'female', label: 'Female' }
                ]"
                :option-label="option => option.label"
                :option-key="option => option.id"
                placeholder="Select gender"
                no-results-text="No gender found."
                :searchable="false"
              />
            </AppFormField>
            <AppFormField label="Date of Birth" optional>
              <AppFormDateInput v-model="form.date_of_birth" />
              <p v-if="age !== null" class="mt-1 text-xs text-secondary-500 dark:text-secondary-400">
                Age {{ age }}
              </p>
            </AppFormField>
            <AppFormField label="Email" optional>
              <AppFormInput v-model="form.email" type="email" />
            </AppFormField>
            <div class="md:col-span-2 flex flex-col sm:flex-row gap-4">
              <label class="flex items-center gap-3 cursor-pointer select-none group">
                <button
                  type="button"
                  role="switch"
                  :aria-checked="form.allow_sms"
                  class="relative inline-flex h-5 w-9 shrink-0 rounded-full border-2 border-transparent transition-colors duration-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                  :class="form.allow_sms ? 'bg-primary-600' : 'bg-secondary-300 dark:bg-secondary-600'"
                  @click="form.allow_sms = !form.allow_sms"
                >
                  <span
                    class="pointer-events-none inline-block h-4 w-4 rounded-full bg-white shadow-sm ring-0 transition-transform duration-200"
                    :class="form.allow_sms ? 'translate-x-4' : 'translate-x-0'"
                  />
                </button>
                <span class="text-sm text-secondary-700 dark:text-secondary-300">
                  Receives SMS
                  <span class="block text-xs text-secondary-400 dark:text-secondary-500 font-normal">Mobile number can receive SMS notifications</span>
                </span>
              </label>
              <label class="flex items-center gap-3 cursor-pointer select-none group">
                <button
                  type="button"
                  role="switch"
                  :aria-checked="form.allow_whatsapp"
                  class="relative inline-flex h-5 w-9 shrink-0 rounded-full border-2 border-transparent transition-colors duration-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                  :class="form.allow_whatsapp ? 'bg-green-500' : 'bg-secondary-300 dark:bg-secondary-600'"
                  @click="form.allow_whatsapp = !form.allow_whatsapp"
                >
                  <span
                    class="pointer-events-none inline-block h-4 w-4 rounded-full bg-white shadow-sm ring-0 transition-transform duration-200"
                    :class="form.allow_whatsapp ? 'translate-x-4' : 'translate-x-0'"
                  />
                </button>
                <span class="text-sm text-secondary-700 dark:text-secondary-300">
                  Has WhatsApp
                  <span class="block text-xs text-secondary-400 dark:text-secondary-500 font-normal">Mobile number has WhatsApp</span>
                </span>
              </label>
            </div>
            <AppFormField
              v-if="!form.allow_whatsapp"
              label="WhatsApp Number"
              optional
              class="md:col-span-2"
            >
              <AppFormPhoneInput v-model="form.whatsapp_number" />
              <p class="mt-1 text-xs text-secondary-400 dark:text-secondary-500">
                Provide a separate WhatsApp number if different from mobile
              </p>
            </AppFormField>
            <AppFormField label="Address" class="md:col-span-2" optional>
              <AppFormTextarea v-model="form.address" rows="2" />
            </AppFormField>
            <AppFormField label="Admission Fee" optional>
              <AppFormInput
                v-model="form.admission_fee"
                type="number"
                step="0.01"
                min="0"
              />
            </AppFormField>
            <AppFormField label="Joined Date" required>
              <AppFormDateInput v-model="form.joined_date" required />
            </AppFormField>
            <AppFormField label="Comment" class="md:col-span-2" optional>
              <AppFormTextarea v-model="form.comment" rows="2" />
            </AppFormField>
          </div>
        </div>

        <div class="member-form-actions">
          <template v-if="isEdit">
            <button type="submit" class="h-12 px-5 bg-primary-600 hover:bg-primary-700 text-white rounded-xl font-semibold disabled:opacity-60" :disabled="submitting">
              {{ submitting ? 'Saving...' : 'Update Member' }}
            </button>
          </template>
          <template v-else>
            <button
              type="button"
              class="h-12 px-5 rounded-xl border border-secondary-300 dark:border-secondary-700 text-secondary-700 dark:text-secondary-200 font-semibold disabled:opacity-60"
              :disabled="submitting"
              @click="submit()"
            >
              Save
            </button>
            <button
              v-if="canTakePayment"
              type="button"
              class="h-12 px-5 bg-primary-600 hover:bg-primary-700 text-white rounded-xl font-semibold disabled:opacity-60"
              :disabled="submitting"
              @click="submit({ takePayment: true })"
            >
              {{ submitting ? 'Saving...' : 'Save & take payment' }}
            </button>
          </template>
        </div>
      </form>
    </div>
  </section>
</template>

<script setup>
import { ageFromBirthday } from '../utils/age';
import { computed, onMounted, ref, watch } from 'vue';
import { CheckCircle, AlertCircle, ChevronDown } from 'lucide-vue-next';
import { useRoute, useRouter } from 'vue-router';
import { apiRequest } from '../composables/useApiClient';
import { useAppContext } from '../composables/useAppContext';
import AppPageHeader from '../components/AppPageHeader.vue';
import AppFormField from '../components/forms/AppFormField.vue';
import AppFormInput from '../components/forms/AppFormInput.vue';
import AppFormPhoneInput from '../components/forms/AppFormPhoneInput.vue';
import AppFormDateInput from '../components/forms/AppFormDateInput.vue';
import AppSearchableDropdown from '../components/forms/AppSearchableDropdown.vue';
import AppFormTextarea from '../components/forms/AppFormTextarea.vue';

const route = useRoute();
const router = useRouter();
const appContext = useAppContext();
const isEdit = computed(() => Boolean(route.params.id));
// Only name, phone and plan are needed to add a member; the rest starts folded away.
const showMore = ref(isEdit.value);
const formRef = ref(null);
const canTakePayment = computed(() => Boolean(appContext.permissions?.paymentsManage));
const submitting = ref(false);
const errorMessage = ref('');
const paymentPlans = ref([]);

const today = new Date().toISOString().slice(0, 10);

const form = ref({
    name: '',
    gender: '',
    email: '',
    phone_number: '',
    allow_sms: true,
    allow_whatsapp: true,
    whatsapp_number: '',
    nic: '',
    date_of_birth: '',
    address: '',
    admission_fee: '',
    payment_plan_id: '',
    price: '',
    joined_date: today,
    comment: '',
});

// ── Sri Lanka NIC parser ──────────────────────────────────────────────────────
// Old NIC: 9 digits + V or X  →  YY (birth year, 1900+) + DDD (day-of-year) + SSSS + V|X
// New NIC: 12 digits           →  YYYY + DDD + NNNNN
// Day-of-year ≥ 500 → female (subtract 500 to get actual day)
function parseSriLankaNIC(nic) {
    if (!nic) return null;
    nic = nic.trim().toUpperCase();

    let year, dayOfYear;

    if (/^\d{9}[VX]$/.test(nic)) {
        year = 1900 + parseInt(nic.substring(0, 2), 10);
        dayOfYear = parseInt(nic.substring(2, 5), 10);
    } else if (/^\d{12}$/.test(nic)) {
        year = parseInt(nic.substring(0, 4), 10);
        dayOfYear = parseInt(nic.substring(4, 7), 10);
    } else {
        return null;
    }

    const gender = dayOfYear >= 500 ? 'female' : 'male';
    if (gender === 'female') dayOfYear -= 500;

    if (dayOfYear < 1 || dayOfYear > 366) return null;

    const date = new Date(year, 0, dayOfYear);
    if (date.getFullYear() !== year) return null; // day 366 in non-leap year overflows

    return { dateOfBirth: date.toISOString().slice(0, 10), gender };
}

const nicValidation = computed(() => {
    const nic = (form.value.nic || '').trim();
    if (!nic) return { status: 'empty' };

    const len = nic.length;
    if (len > 12) return { status: 'invalid', message: 'NIC is too long (max 12 characters).' };
    if (len !== 10 && len !== 12) return { status: 'typing' };

    const parsed = parseSriLankaNIC(nic);
    if (!parsed) return { status: 'invalid', message: 'Invalid NIC — check the number and try again.' };

    return { status: 'valid', ...parsed };
});

watch(nicValidation, (validation) => {
    if (validation.status === 'valid') {
        form.value.date_of_birth = validation.dateOfBirth;
        form.value.gender = validation.gender;
    }
});

/** Age is shown only when the birthday is known. */
const age = computed(() => ageFromBirthday(form.value.date_of_birth));

watch(() => form.value.payment_plan_id, (planId) => {
    const plan = paymentPlans.value.find(p => p.id === planId);
    form.value.price = plan ? plan.price : '';
});

async function loadMember() {
    if (!isEdit.value) return;
    const response = await apiRequest(`/api/members/${route.params.id}`);
    form.value = {
        ...form.value,
        ...response.data,
        allow_sms: response.data?.allow_sms ?? true,
        allow_whatsapp: response.data?.allow_whatsapp ?? true,
        whatsapp_number: response.data?.whatsapp_number ?? '',
        admission_fee: response.data?.admission_fee ?? '',
        payment_plan_id: response.data?.payment_plan_id ?? '',
        price: response.data?.price ?? '',
    };
}

async function loadPaymentPlans() {
    const response = await apiRequest('/api/members/form/payment-plans');
    paymentPlans.value = response?.data ?? [];
}

async function submit({ takePayment = false } = {}) {
    // Buttons outside the native submit path still need the browser's required-field check.
    if (formRef.value && !formRef.value.reportValidity()) return;

    submitting.value = true;
    errorMessage.value = '';

    try {
        let memberId = route.params.id;
        const payload = {
            ...form.value,
            email: form.value.email?.trim() || null,
            nic: form.value.nic?.trim() || null,
            gender: form.value.gender || null,
            date_of_birth: form.value.date_of_birth || null,
        };

        if (isEdit.value) {
            await apiRequest(`/api/members/${route.params.id}`, { method: 'put', data: payload });
        } else {
            const response = await apiRequest('/api/members', { method: 'post', data: payload });
            memberId = response?.data?.id;
        }

        if (takePayment && memberId) {
            // Straight into the membership payment drawer with this member picked.
            router.push({ path: '/accounting/payments/membership', query: { member: memberId } });
            return;
        }

        router.push(memberId ? `/members/${memberId}` : '/members');
    } catch (error) {
        errorMessage.value = error?.response?.data?.message || 'Failed to save member.';
    } finally {
        submitting.value = false;
    }
}

onMounted(async () => {
    try {
        await Promise.all([loadPaymentPlans(), loadMember()]);
    } catch (error) {
        errorMessage.value = error?.response?.data?.message || 'Failed to load member.';
    }
});
</script>
