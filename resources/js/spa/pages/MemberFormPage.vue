<template>
  <section class="app-page-frame">
    <AppPageHeader show-back />

    <div class="app-page-scroll">
      <div v-if="errorMessage" class="mb-4 rounded-lg border border-red-200 dark:border-red-800 bg-red-50 dark:bg-red-900/20 px-4 py-3 text-sm text-red-700 dark:text-red-200" role="alert">
        {{ errorMessage }}
      </div>

      <form
        ref="formRef"
        class="space-y-4"
        novalidate
        @submit.prevent="submit()"
      >
        <div class="app-surface rounded-2xl p-5 md:p-6">
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <AppFormField label="Full name" required wrapper-class="sm:col-span-2">
              <AppFormInput id="member-name" v-model="form.name" autocomplete="off" />
              <p v-if="fieldErrors.name" class="mt-1.5 text-xs text-red-600 dark:text-red-400">
                {{ fieldErrors.name }}
              </p>
            </AppFormField>

            <AppFormField label="Gender" :required="!isEdit">
              <div
                id="member-gender"
                role="radiogroup"
                aria-label="Gender"
                class="member-gender-switch"
                :class="{ 'is-invalid': fieldErrors.gender }"
              >
                <label v-for="option in genderOptions" :key="option.id" :class="{ 'is-on': form.gender === option.id }">
                  <input
                    v-model="form.gender"
                    type="radio"
                    name="gender"
                    :value="option.id"
                    class="sr-only"
                  />
                  {{ option.label }}
                </label>
              </div>
              <p v-if="fieldErrors.gender" class="mt-1.5 text-xs text-red-600 dark:text-red-400">
                {{ fieldErrors.gender }}
              </p>
              <p v-else-if="isEdit && !form.gender" class="mt-1.5 text-xs text-amber-600 dark:text-amber-400">
                Missing
              </p>
            </AppFormField>

            <AppFormField label="Date of birth" :required="!isEdit">
              <div id="member-dob" :class="{ 'member-field-invalid': fieldErrors.date_of_birth }">
                <AppFormDateInput
                  v-model="form.date_of_birth"
                  birthday
                  :max="today"
                  min="1900-01-02"
                />
              </div>
              <p v-if="fieldErrors.date_of_birth" class="mt-1.5 text-xs text-red-600 dark:text-red-400">
                {{ fieldErrors.date_of_birth }}
              </p>
              <p v-else-if="age !== null" class="mt-1.5 text-xs" :class="age < 12 ? 'text-amber-600 dark:text-amber-400' : 'text-secondary-500 dark:text-secondary-400'">
                Age {{ age }}<template v-if="age < 12">
                  · please double-check the year
                </template>
              </p>
              <p v-else-if="isEdit" class="mt-1.5 text-xs text-amber-600 dark:text-amber-400">
                Missing
              </p>
            </AppFormField>

            <AppFormField label="Contact number" optional help="Needed for SMS, WhatsApp and member portal login">
              <AppFormPhoneInput v-model="form.phone_number" />
            </AppFormField>

            <AppFormField label="Email" optional>
              <AppFormInput v-model="form.email" type="email" autocomplete="off" />
            </AppFormField>

            <AppFormField label="Package" required wrapper-class="sm:col-span-2">
              <div id="member-package" :class="{ 'member-field-invalid': fieldErrors.payment_plan_id }">
                <AppSearchableDropdown
                  v-model="form.payment_plan_id"
                  :options="paymentPlans"
                  :option-label="option => option.name"
                  :option-key="option => option.id"
                  placeholder="Select package"
                  no-results-text="No packages found."
                  searchable
                />
              </div>
              <p v-if="fieldErrors.payment_plan_id" class="mt-1.5 text-xs text-red-600 dark:text-red-400">
                {{ fieldErrors.payment_plan_id }}
              </p>
              <p v-else-if="form.price !== '' && form.price !== null" class="mt-1.5 text-xs text-secondary-500 dark:text-secondary-400">
                {{ formatPrice(form.price) }}
              </p>
            </AppFormField>

            <div v-if="hasPhone" class="sm:col-span-2 flex flex-col sm:flex-row gap-4">
              <label class="flex items-center gap-3 cursor-pointer select-none">
                <button
                  type="button"
                  role="switch"
                  :aria-checked="form.allow_sms"
                  class="relative inline-flex h-5 w-9 shrink-0 rounded-full border-2 border-transparent transition-colors duration-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                  :class="form.allow_sms ? 'bg-primary-600' : 'bg-secondary-300 dark:bg-secondary-600'"
                  @click="form.allow_sms = !form.allow_sms"
                >
                  <span class="pointer-events-none inline-block h-4 w-4 rounded-full bg-white shadow-sm transition-transform duration-200" :class="form.allow_sms ? 'translate-x-4' : 'translate-x-0'" />
                </button>
                <span class="text-sm text-secondary-700 dark:text-secondary-300">Receives SMS</span>
              </label>
              <label class="flex items-center gap-3 cursor-pointer select-none">
                <button
                  type="button"
                  role="switch"
                  :aria-checked="form.allow_whatsapp"
                  class="relative inline-flex h-5 w-9 shrink-0 rounded-full border-2 border-transparent transition-colors duration-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                  :class="form.allow_whatsapp ? 'bg-green-500' : 'bg-secondary-300 dark:bg-secondary-600'"
                  @click="form.allow_whatsapp = !form.allow_whatsapp"
                >
                  <span class="pointer-events-none inline-block h-4 w-4 rounded-full bg-white shadow-sm transition-transform duration-200" :class="form.allow_whatsapp ? 'translate-x-4' : 'translate-x-0'" />
                </button>
                <span class="text-sm text-secondary-700 dark:text-secondary-300">Has WhatsApp</span>
              </label>
            </div>
          </div>
        </div>

        <!-- Everything else is optional; folded away when adding a member -->
        <div class="app-surface rounded-2xl">
          <button
            type="button"
            class="flex w-full items-center justify-between gap-3 px-5 py-4 text-left md:px-6"
            :aria-expanded="showMore"
            aria-controls="member-more-details"
            @click="showMore = !showMore"
          >
            <span>
              <span class="block text-sm font-semibold text-secondary-700 dark:text-secondary-200">More details</span>
              <span class="mt-0.5 block text-xs text-secondary-400 dark:text-secondary-500">Address, admission fee, joined date, comment</span>
            </span>
            <ChevronDown class="h-5 w-5 shrink-0 text-secondary-400 transition-transform" :class="showMore ? 'rotate-180' : ''" />
          </button>
          <div v-show="showMore" id="member-more-details" class="grid grid-cols-1 sm:grid-cols-2 gap-4 px-5 pb-5 md:px-6 md:pb-6">
            <AppFormField
              v-if="hasPhone && !form.allow_whatsapp"
              label="WhatsApp number"
              optional
              class="sm:col-span-2"
              help="If WhatsApp is on a different number"
            >
              <AppFormPhoneInput v-model="form.whatsapp_number" />
            </AppFormField>
            <AppFormField label="Address" class="sm:col-span-2" optional>
              <AppFormTextarea v-model="form.address" rows="2" />
            </AppFormField>
            <AppFormField label="Admission fee" optional>
              <AppFormInput
                v-model="form.admission_fee"
                type="number"
                step="0.01"
                min="0"
                inputmode="decimal"
              />
            </AppFormField>
            <AppFormField label="Joined date" required>
              <AppFormDateInput v-model="form.joined_date" />
            </AppFormField>
            <AppFormField label="Comment" class="sm:col-span-2" optional>
              <AppFormTextarea v-model="form.comment" rows="2" />
            </AppFormField>
          </div>
        </div>

        <div class="member-form-actions">
          <button type="submit" class="h-12 px-5 bg-primary-600 hover:bg-primary-700 text-white rounded-xl font-semibold disabled:opacity-60" :disabled="submitting">
            <template v-if="isEdit">
              {{ submitting ? 'Saving...' : 'Update Member' }}
            </template>
            <template v-else>
              {{ submitting ? 'Saving...' : 'Save & continue' }}
            </template>
          </button>
        </div>
      </form>
    </div>
  </section>
</template>

<script setup>
import { ageFromBirthday } from '../utils/age';
import { computed, onMounted, ref, watch } from 'vue';
import { ChevronDown } from 'lucide-vue-next';
import { useRoute, useRouter } from 'vue-router';
import { apiRequest } from '../composables/useApiClient';
import AppPageHeader from '../components/AppPageHeader.vue';
import AppFormField from '../components/forms/AppFormField.vue';
import AppFormInput from '../components/forms/AppFormInput.vue';
import AppFormPhoneInput from '../components/forms/AppFormPhoneInput.vue';
import AppFormDateInput from '../components/forms/AppFormDateInput.vue';
import AppSearchableDropdown from '../components/forms/AppSearchableDropdown.vue';
import AppFormTextarea from '../components/forms/AppFormTextarea.vue';

const route = useRoute();
const router = useRouter();
const isEdit = computed(() => Boolean(route.params.id));
const showMore = ref(isEdit.value);
const formRef = ref(null);
const submitting = ref(false);
const errorMessage = ref('');
const fieldErrors = ref({});
const paymentPlans = ref([]);

const genderOptions = [
    { id: 'male', label: 'Male' },
    { id: 'female', label: 'Female' },
];

const today = new Date().toISOString().slice(0, 10);

const form = ref({
    name: '',
    gender: '',
    email: '',
    phone_number: '',
    allow_sms: true,
    allow_whatsapp: true,
    whatsapp_number: '',
    date_of_birth: '',
    address: '',
    admission_fee: '',
    payment_plan_id: '',
    price: '',
    joined_date: today,
    comment: '',
});

/** Age is shown only when the birthday is known. */
const age = computed(() => ageFromBirthday(form.value.date_of_birth));

/** SMS and WhatsApp switches only make sense once a number is typed. */
const hasPhone = computed(() => String(form.value.phone_number || '').replace(/\D/g, '').length > 3);

function formatPrice(value) {
    const amount = Number(value);
    return Number.isFinite(amount) ? `Rs ${amount.toLocaleString('en-LK', { maximumFractionDigits: 2 })}` : '';
}

watch(() => form.value.payment_plan_id, (planId) => {
    const plan = paymentPlans.value.find(p => p.id === planId);
    form.value.price = plan ? plan.price : '';
    if (planId) delete fieldErrors.value.payment_plan_id;
});
watch(() => form.value.gender, (value) => { if (value) delete fieldErrors.value.gender; });
watch(() => form.value.date_of_birth, (value) => { if (value) delete fieldErrors.value.date_of_birth; });
watch(() => form.value.name, (value) => { if (value?.trim()) delete fieldErrors.value.name; });

async function loadMember() {
    if (!isEdit.value) return;
    const response = await apiRequest(`/api/members/${route.params.id}`);
    form.value = {
        ...form.value,
        ...response.data,
        gender: response.data?.gender ?? '',
        date_of_birth: response.data?.date_of_birth ?? '',
        phone_number: response.data?.phone_number ?? '',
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

/** Checks the fields the browser can't (custom pickers); returns the first bad field's element id. */
function validate() {
    const errors = {};
    if (!form.value.name?.trim()) errors.name = 'Enter the full name.';
    if (!isEdit.value && !form.value.gender) errors.gender = 'Choose a gender.';
    if (!isEdit.value && !form.value.date_of_birth) errors.date_of_birth = 'Enter the date of birth.';
    if (form.value.date_of_birth && form.value.date_of_birth > today) errors.date_of_birth = "Date of birth can't be in the future.";
    if (!form.value.payment_plan_id) errors.payment_plan_id = 'Choose a package.';
    fieldErrors.value = errors;

    const order = [['name', 'member-name'], ['gender', 'member-gender'], ['date_of_birth', 'member-dob'], ['payment_plan_id', 'member-package']];
    const first = order.find(([key]) => errors[key]);
    return first ? first[1] : null;
}

function focusField(id) {
    const el = document.getElementById(id);
    if (!el) return;
    el.scrollIntoView({ block: 'center', behavior: 'smooth' });
    const focusable = el.matches('input,button') ? el : el.querySelector('input,button');
    focusable?.focus({ preventScroll: true });
}

async function submit() {
    const invalid = validate();
    if (invalid) {
        focusField(invalid);
        return;
    }
    if (formRef.value && !formRef.value.reportValidity()) return;

    submitting.value = true;
    errorMessage.value = '';

    try {
        const payload = {
            ...form.value,
            name: form.value.name.trim(),
            email: form.value.email?.trim() || null,
            phone_number: hasPhone.value ? form.value.phone_number : null,
            whatsapp_number: hasPhone.value ? (form.value.whatsapp_number || null) : null,
            gender: form.value.gender || null,
            date_of_birth: form.value.date_of_birth || null,
        };
        delete payload.nic;

        if (isEdit.value) {
            await apiRequest(`/api/members/${route.params.id}`, { method: 'put', data: payload });
            router.push(`/members/${route.params.id}`);
            return;
        }

        const response = await apiRequest('/api/members', { method: 'post', data: payload });
        const memberId = response?.data?.id;
        // Step 2 in the same drawer: greeting, measurements and forms to sign.
        router.replace(memberId ? `/members/${memberId}/welcome` : '/members');
    } catch (error) {
        const errors = error?.response?.data?.errors ?? {};
        fieldErrors.value = Object.fromEntries(Object.entries(errors).map(([key, messages]) => [key, messages?.[0]]));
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
