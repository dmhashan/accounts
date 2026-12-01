<template>
  <section class="app-page-frame">
    <AppPageHeader show-back />

    <div class="app-page-scroll">
      <div v-if="errorMessage" class="mb-4 rounded-lg border border-red-200 dark:border-red-800 bg-red-50 dark:bg-red-900/20 px-4 py-3 text-sm text-red-700 dark:text-red-200">
        {{ errorMessage }}
      </div>

      <form class="app-surface rounded-2xl p-4 md:p-6" @submit.prevent="submit">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <AppFormField label="Account" required>
            <AppSearchableDropdown
              v-model="form.company_account_id"
              :options="accounts"
              :option-label="option => option.name + (option.current_balance != null ? ' • ' + money(option.current_balance) : '')"
              :option-key="option => option.id"
              placeholder="Select account..."
              search-placeholder="Search account..."
              no-results-text="No accounts found."
            />
          </AppFormField>

          <AppFormField label="Category" required>
            <AppFormInput
              v-if="form.category_custom"
              v-model="form.category"
              type="text"
              required
              maxlength="255"
              placeholder="Enter custom category"
            />
            <AppFormSelect
              v-else
              v-model="form.category"
              required
              @change="handleCategoryChange"
            >
              <option value="">
                Select category
              </option>
              <option v-for="cat in expenseCategories" :key="cat" :value="cat">
                {{ cat }}
              </option>
              <option value="__other__">
                Other (custom)
              </option>
            </AppFormSelect>
            <button
              v-if="form.category_custom"
              type="button"
              class="mt-1 text-xs text-primary-600 dark:text-primary-400 hover:underline"
              @click="resetCategoryToSelect"
            >
              Choose from list
            </button>
          </AppFormField>

          <AppFormField label="Amount" required>
            <AppFormInput
              v-model="form.amount"
              type="number"
              min="0.01"
              step="0.01"
              required
            />
          </AppFormField>

          <AppFormField label="Expense Date" required>
            <AppFormDateInput v-model="form.expense_date" required />
          </AppFormField>

          <AppFormField
            label="Reference"
            class="md:col-span-2"
            help="Invoice number, receipt ID, etc."
            optional
          >
            <AppFormInput
              v-model="form.reference_number"
              type="text"
              maxlength="255"
              placeholder="Invoice number, receipt ID, etc."
            />
          </AppFormField>

          <AppFormField label="Notes" class="md:col-span-2" optional>
            <AppFormTextarea v-model="form.notes" rows="3" maxlength="1000" />
          </AppFormField>

          <AppFormField
            label="Documents"
            class="md:col-span-2"
            optional
          >
            <input
              type="file"
              multiple
              accept=".pdf,.jpg,.jpeg,.png,.webp,.gif,.doc,.docx,.xls,.xlsx,.txt"
              class="w-full rounded-lg border border-secondary-300 dark:border-secondary-600 bg-white dark:bg-secondary-800 px-3 py-2 text-sm text-secondary-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-primary-500 file:mr-3 file:py-1 file:px-2 file:rounded file:border-0 file:text-xs file:font-semibold file:bg-primary-50 file:text-primary-600 dark:file:bg-primary-900/30 dark:file:text-primary-400"
              @change="handleDocumentChange"
            />

            <div v-if="selectedDocuments.length" class="mt-3 flex flex-wrap gap-2">
              <span
                v-for="file in selectedDocuments"
                :key="file.name + file.size"
                class="inline-flex max-w-full items-center gap-2 rounded-lg border border-secondary-200 dark:border-secondary-700 bg-secondary-50 dark:bg-secondary-800 px-2.5 py-1.5 text-xs text-secondary-700 dark:text-secondary-200"
              >
                <span class="truncate">{{ file.name }}</span>
                <span class="shrink-0 text-secondary-400">{{ formatFileSize(file.size) }}</span>
              </span>
            </div>

            <div v-if="isEdit && existingDocuments.length" class="mt-3 space-y-2">
              <p class="text-xs font-medium text-secondary-500 dark:text-secondary-400">
                Current documents
              </p>
              <div
                v-for="doc in existingDocuments"
                :key="doc.id"
                class="flex items-center justify-between gap-3 rounded-lg border border-secondary-200 dark:border-secondary-700 px-3 py-2 text-sm"
              >
                <span class="min-w-0 truncate text-secondary-800 dark:text-secondary-200">
                  {{ doc.original_filename }}
                </span>
                <span class="shrink-0 text-xs text-secondary-400">
                  {{ formatFileSize(doc.file_size) }}
                </span>
              </div>
            </div>
          </AppFormField>
        </div>

        <div class="mt-5 flex items-center justify-end gap-2">
          <button type="button" class="px-4 py-2 border border-secondary-300 dark:border-secondary-700 rounded-lg text-sm text-secondary-700 dark:text-secondary-300" @click="formDrawer.cancel('/accounting/expenses')">
            Cancel
          </button>
          <button type="submit" class="px-4 py-2 bg-primary-600 hover:bg-primary-700 text-white rounded-lg text-sm" :disabled="submitting">
            {{ submitting ? 'Saving...' : (isEdit ? 'Update Expense' : 'Record Expense') }}
          </button>
        </div>
      </form>
    </div>
  </section>
</template>

<script setup>
import { useFormDrawer } from '../composables/useFormDrawer';
import { computed, onMounted, ref } from 'vue';
import { useRoute } from 'vue-router';
import { apiRequest } from '../composables/useApiClient';
import AppPageHeader from '../components/AppPageHeader.vue';
import AppSearchableDropdown from '../components/forms/AppSearchableDropdown.vue';
import AppFormField from '../components/forms/AppFormField.vue';
import AppFormInput from '../components/forms/AppFormInput.vue';
import AppFormDateInput from '../components/forms/AppFormDateInput.vue';
import AppFormSelect from '../components/forms/AppFormSelect.vue';
import AppFormTextarea from '../components/forms/AppFormTextarea.vue';

const route = useRoute();
const formDrawer = useFormDrawer();
const isEdit = computed(() => Boolean(route.params.id));
const submitting = ref(false);
const errorMessage = ref('');
const accounts = ref([]);
const selectedDocuments = ref([]);
const existingDocuments = ref([]);

const expenseCategories = [
    'Building Rent',
    'Electricity',
    'Water',
    'Internet',
    'Equipment Maintenance',
    'Equipment Purchase',
    'Cleaning Supplies',
    'Staff Salaries',
    'Insurance',
    'Marketing',
    'Printing & Stationery',
    'Fuel & Transport',
    'Miscellaneous',
];

const form = ref({
    company_account_id: null,
    category: '',
    category_custom: false,
    amount: '',
    expense_date: new Date().toISOString().slice(0, 10),
    reference_number: '',
    notes: '',
});

function money(value) {
    return Number(value || 0).toFixed(2);
}

function handleCategoryChange() {
    if (form.value.category === '__other__') {
        form.value.category = '';
        form.value.category_custom = true;
    }
}

function resetCategoryToSelect() {
    form.value.category = '';
    form.value.category_custom = false;
}

async function loadMeta() {
    const response = await apiRequest('/api/accounts/meta');
    accounts.value = response.accounts || [];
    if (!isEdit.value && accounts.value.length > 0) {
        form.value.company_account_id = accounts.value[0].id;
    }
}

async function loadExpense() {
    if (!isEdit.value) {
        return;
    }

    const response = await apiRequest(`/api/accounts/expenses/${route.params.id}`);
    const expense = response.data || {};

    const isKnownCategory = expenseCategories.includes(expense.category);

    form.value = {
        company_account_id: expense.company_account_id ?? null,
        category: expense.category || '',
        category_custom: !isKnownCategory && Boolean(expense.category),
        amount: expense.amount !== null ? String(expense.amount) : '',
        expense_date: expense.expense_date || new Date().toISOString().slice(0, 10),
        reference_number: expense.reference_number || '',
        notes: expense.notes || '',
    };
    existingDocuments.value = expense.documents || [];
}

function handleDocumentChange(event) {
    selectedDocuments.value = Array.from(event.target.files || []);
}

function appendExpenseFormData(payload) {
    const formData = new FormData();

    Object.entries(payload).forEach(([key, value]) => {
        formData.append(key, value ?? '');
    });

    selectedDocuments.value.forEach((file) => {
        formData.append('documents[]', file);
    });

    return formData;
}

function formatFileSize(bytes) {
    if (!bytes) return '0 B';
    const units = ['B', 'KB', 'MB', 'GB'];
    let size = Number(bytes);
    let index = 0;
    while (size >= 1024 && index < units.length - 1) {
        size /= 1024;
        index += 1;
    }
    return `${size.toFixed(index === 0 ? 0 : 1)} ${units[index]}`;
}

async function submit() {
    submitting.value = true;
    errorMessage.value = '';

    try {
        const payload = {
            company_account_id: form.value.company_account_id,
            category: form.value.category,
            amount: form.value.amount,
            expense_date: form.value.expense_date,
            reference_number: form.value.reference_number || null,
            notes: form.value.notes || null,
        };

        if (isEdit.value) {
            const data = selectedDocuments.value.length ? appendExpenseFormData({ ...payload, _method: 'PUT' }) : payload;
            await apiRequest(`/api/accounts/expenses/${route.params.id}`, {
                method: selectedDocuments.value.length ? 'post' : 'put',
                data,
            });
        } else {
            await apiRequest('/api/accounts/expenses', {
                method: 'post',
                data: selectedDocuments.value.length ? appendExpenseFormData(payload) : payload,
            });
        }

        formDrawer.finish('/accounting/expenses');
    } catch (error) {
        errorMessage.value = error?.response?.data?.message || 'Failed to save expense.';
    } finally {
        submitting.value = false;
    }
}

onMounted(async () => {
    try {
        await loadMeta();
        await loadExpense();
    } catch (error) {
        errorMessage.value = error?.response?.data?.message || 'Failed to load expense data.';
    }
});
</script>
