<template>
  <section class="flex h-full min-h-0 flex-col overflow-y-auto">
    <AppPageHeader show-back>
      <template #extra-slot>
        <div class="flex flex-wrap items-center gap-2 pb-1">
          <div class="inline-flex shrink-0 rounded-lg border border-secondary-200 dark:border-secondary-700 overflow-hidden">
            <button
              type="button"
              class="inline-flex h-11 w-11 items-center justify-center"
              :class="form.customer_type === 'local' ? 'bg-primary-600 text-white' : 'text-secondary-700 dark:text-secondary-300 hover:bg-secondary-100 dark:hover:bg-secondary-700'"
              title="Local"
              aria-label="Local"
              :disabled="hasUnavailableHistoricalItems && form.customer_type !== 'local'"
              @click="setCustomerType('local')"
            >
              <House class="h-4 w-4" />
            </button>
            <button
              type="button"
              class="inline-flex h-11 w-11 items-center justify-center"
              :class="form.customer_type === 'foreign' ? 'bg-primary-600 text-white' : 'text-secondary-700 dark:text-secondary-300 hover:bg-secondary-100 dark:hover:bg-secondary-700'"
              title="Foreign"
              aria-label="Foreign"
              :disabled="hasUnavailableHistoricalItems && form.customer_type !== 'foreign'"
              @click="setCustomerType('foreign')"
            >
              <Globe class="h-4 w-4" />
            </button>
          </div>

          <div class="min-w-[12rem] flex-1 md:max-w-md">
            <AppSearchableDropdown
              v-model="form.customer_member_id"
              :options="[...members]"
              :option-label="option => option.label"
              :option-key="option => option.id"
              placeholder="Walk-in (optional)"
              search-placeholder="Search customer..."
              no-results-text="No customers found."
              @update:model-value="selectCustomer"
            />
          </div>
        </div>
      </template>
    </AppPageHeader>

    <div v-if="errorMessage" class="mb-4 rounded-lg border border-red-200 dark:border-red-800 bg-red-50 dark:bg-red-900/20 px-4 py-3 text-sm text-red-700 dark:text-red-200">
      {{ errorMessage }}
    </div>
    <p v-if="hasUnavailableHistoricalItems" class="mb-3 rounded-lg border border-amber-200 bg-amber-50 px-4 py-2 text-sm text-amber-800 dark:border-amber-800 dark:bg-amber-900/20 dark:text-amber-200">
      Customer type cannot be changed while a disabled or unavailable historical item remains in the cart.
    </p>

    <form class="flex min-h-0 flex-1 flex-col" @submit.prevent="handleFormSubmit">
      <div class="grid min-h-0 flex-1 grid-cols-1 gap-3 lg:min-h-[calc(100vh-280px)] lg:grid-cols-12 lg:gap-4">
        <div class="flex min-h-[22rem] flex-col rounded-xl border border-secondary-200 bg-white p-3 dark:border-secondary-700 dark:bg-secondary-900 md:p-4 lg:col-span-6 lg:h-auto lg:min-h-[20rem]">
          <div class="mb-3 flex items-center justify-between gap-3">
            <h3 class="text-base font-semibold text-secondary-900 dark:text-white">
              Products
            </h3>
          </div>
          <div class="mb-3">
            <AppFormInput
              v-model="productSearch"
              type="text"
              placeholder="Search product..."
            />
          </div>
          <div class="mb-3 flex shrink-0 gap-2 overflow-x-auto pb-1" role="group" aria-label="Product categories">
            <button
              type="button"
              class="inline-flex min-h-11 shrink-0 items-center gap-2 rounded-xl border px-4 py-2 text-sm font-semibold transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-500"
              :class="selectedCategoryId === null ? 'border-primary-600 bg-primary-600 text-white' : 'border-secondary-200 text-secondary-700 hover:bg-secondary-100 dark:border-secondary-700 dark:text-secondary-200 dark:hover:bg-secondary-800'"
              :aria-pressed="selectedCategoryId === null"
              @click="selectedCategoryId = null"
            >
              <LayoutGrid class="h-4 w-4" aria-hidden="true" />
              All
            </button>
            <button
              v-for="category in categories"
              :key="category.id"
              type="button"
              class="inline-flex min-h-11 shrink-0 items-center gap-2 rounded-xl border px-4 py-2 text-sm font-semibold transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-500"
              :class="[getColorClasses(category.color).bg, getColorClasses(category.color).text, getColorClasses(category.color).border, selectedCategoryId === category.id ? 'ring-2 ring-primary-500 ring-offset-2 dark:ring-offset-secondary-900' : 'hover:opacity-80']"
              :aria-pressed="selectedCategoryId === category.id"
              @click="selectedCategoryId = category.id"
            >
              <component :is="categoryIcon(category.icon)" class="h-4 w-4" aria-hidden="true" />
              {{ category.name }}
            </button>
          </div>
          <div class="min-h-0 flex-1 overflow-y-auto pr-1">
            <div class="grid grid-cols-1 gap-2 md:grid-cols-2 lg:grid-cols-1 2xl:grid-cols-2">
              <article
                v-for="variation in filteredVariationOptions"
                :key="variation.id"
                role="button"
                tabindex="0"
                class="border border-secondary-200 dark:border-secondary-700 rounded-lg p-2 md:p-3 flex items-center justify-between gap-2 md:gap-3 transition-colors"
                :class="[
                  'cursor-pointer hover:bg-secondary-100 dark:hover:bg-secondary-800',
                  activeProductId === variation.id ? 'ring-2 ring-primary-500/60 bg-primary-50 dark:bg-primary-900/20' : ''
                ]"
                @click="handleProductActivate(variation)"
                @keydown.enter.prevent="handleProductActivate(variation)"
                @keydown.space.prevent="handleProductActivate(variation)"
              >
                <div class="flex min-w-0 flex-1 items-center gap-3">
                  <img
                    v-if="variation.image_url && !failedImages.has(variation.image_url)"
                    :src="variation.image_url"
                    alt=""
                    class="h-12 w-12 shrink-0 rounded-lg object-cover"
                    @error="failedImages.add(variation.image_url)"
                  />
                  <span v-else class="flex h-12 w-12 shrink-0 items-center justify-center rounded-lg bg-secondary-100 text-secondary-400 dark:bg-secondary-800 dark:text-secondary-500" aria-hidden="true">
                    <Package class="h-5 w-5" />
                  </span>
                  <div class="min-w-0">
                    <p class="text-sm font-semibold text-secondary-900 dark:text-white truncate">
                      {{ variation.label }}
                    </p>
                    <p class="text-xs text-secondary-500 dark:text-secondary-400">
                      {{ availabilityLabel(variation) }} • {{ variationPrice(variation) === null ? 'Price not set' : money(variationPrice(variation)) }}
                    </p>
                  </div>
                </div>
                <span
                  v-if="cartQuantityFor(variation.id) > 0"
                  class="inline-flex h-7 min-w-7 shrink-0 items-center justify-center rounded-full bg-primary-600 px-2 text-xs font-bold text-white"
                  :aria-label="`${cartQuantityFor(variation.id)} in cart`"
                >
                  {{ cartQuantityFor(variation.id) }}
                </span>
                <Plus v-else class="h-5 w-5 shrink-0 text-secondary-400" aria-hidden="true" />
              </article>
              <p v-if="filteredVariationOptions.length === 0" class="col-span-full text-sm text-secondary-500 dark:text-secondary-400">
                No products found.
              </p>
            </div>
          </div>
        </div>

        <div
          v-if="cartSheetOpen"
          class="fixed inset-0 z-[55] bg-black/45 lg:hidden"
          aria-hidden="true"
          @click="cartSheetOpen = false"
        />
        <div
          class="pos-cart-panel flex-col border border-secondary-200 bg-white p-3 dark:border-secondary-700 dark:bg-secondary-900 md:p-4 lg:col-span-6 lg:flex lg:max-h-none lg:min-h-[14rem] lg:rounded-xl"
          :class="cartSheetOpen ? 'pos-cart-sheet flex' : 'hidden'"
          :role="cartSheetOpen ? 'dialog' : undefined"
          :aria-modal="cartSheetOpen ? 'true' : undefined"
          aria-label="Cart"
        >
          <div class="mx-auto mb-2 h-1.5 w-10 shrink-0 rounded-full bg-secondary-300 dark:bg-secondary-600 lg:hidden" aria-hidden="true" />
          <div class="mb-3 flex items-center justify-between gap-2">
            <h3 class="text-base font-semibold text-secondary-900 dark:text-white">
              Cart <span v-if="cartItemCount > 0" class="text-sm font-medium text-secondary-500 dark:text-secondary-400">({{ cartItemCount }})</span>
            </h3>
            <button
              type="button"
              class="inline-flex h-10 items-center gap-1 rounded-lg px-3 text-sm font-semibold text-secondary-600 hover:bg-secondary-100 dark:text-secondary-300 dark:hover:bg-secondary-800 lg:hidden"
              aria-label="Close cart"
              @click="cartSheetOpen = false"
            >
              <ChevronDown class="h-5 w-5" aria-hidden="true" />
            </button>
          </div>

          <div ref="cartListRef" class="min-h-0 flex-1 overflow-y-auto space-y-2 pr-1">
            <article
              v-for="item in form.items"
              :key="item.key"
              :ref="(element) => setCartItemRef(item.key, element)"
              class="border border-secondary-200 dark:border-secondary-700 rounded-lg p-3 transition-colors"
              :class="activeCartKey === item.key ? 'ring-2 ring-primary-500/50 bg-primary-50/60 dark:bg-primary-900/20' : ''"
            >
              <div class="flex items-start justify-between gap-2">
                <div>
                  <p class="text-sm font-semibold text-secondary-900 dark:text-white">
                    {{ itemLabel(item) }}
                  </p>
                  <p class="text-xs text-secondary-500 dark:text-secondary-400">
                    Unit: {{ unitPrice(item) === null ? 'Price required' : money(unitPrice(item)) }}
                  </p>
                  <p v-if="!selectedVariation(item.product_variation_id) || selectedVariation(item.product_variation_id).is_active === false" class="text-xs text-amber-700 dark:text-amber-400">
                    {{ selectedVariation(item.product_variation_id) ? 'Disabled product — keep this historical line unchanged or remove it' : 'Product unavailable — keep this historical line unchanged or remove it; price shown is historical' }}
                  </p>
                  <label v-if="selectedVariation(item.product_variation_id)?.track_stock === false && selectedVariation(item.product_variation_id)?.is_active !== false" class="mt-1 block text-xs text-secondary-500 dark:text-secondary-400">
                    Unit price
                    <input
                      v-model.number="item.untrackedPrice"
                      type="number"
                      min="0"
                      step="0.01"
                      required
                      class="ml-2 w-24 rounded border border-secondary-300 bg-white px-2 py-1 text-sm text-secondary-900 dark:border-secondary-600 dark:bg-secondary-800 dark:text-white"
                      :aria-label="`Unit price for ${itemLabel(item)}`"
                      @input="item.untrackedPriceOverridden = true"
                    />
                  </label>
                </div>
                <button type="button" class="-mr-1 -mt-1 inline-flex h-9 shrink-0 items-center rounded-lg px-2 text-xs font-semibold text-red-600 hover:bg-red-50 dark:text-red-400 dark:hover:bg-red-900/20" @click="removeByKey(item.key)">
                  Remove
                </button>
              </div>

              <div class="mt-2 flex items-center justify-between">
                <div class="inline-flex rounded-lg border border-secondary-200 dark:border-secondary-700 overflow-hidden">
                  <button
                    type="button"
                    class="inline-flex h-10 w-11 items-center justify-center text-lg font-semibold disabled:opacity-40"
                    :disabled="isUnavailableHistorical(item)"
                    aria-label="Decrease quantity"
                    @click="decrementQty(item)"
                  >
                    -
                  </button>
                  <div class="flex h-10 min-w-10 items-center justify-center px-2 text-base font-semibold tabular-nums" aria-live="polite">
                    {{ item.quantity }}
                  </div>
                  <button
                    type="button"
                    class="inline-flex h-10 w-11 items-center justify-center text-lg font-semibold disabled:opacity-40"
                    :disabled="isUnavailableHistorical(item)"
                    aria-label="Increase quantity"
                    @click="incrementQty(item)"
                  >
                    +
                  </button>
                </div>
                <p class="text-sm font-semibold text-secondary-900 dark:text-white">
                  {{ money(itemSubtotal(item)) }}
                </p>
              </div>
            </article>

            <div v-if="form.items.length === 0" class="text-sm text-secondary-500 dark:text-secondary-400">
              No items in cart.
            </div>
          </div>
        </div>
      </div>

      <div
        class="pos-action-bar sticky bottom-0 mt-3 flex items-center justify-between gap-2 rounded-xl border border-secondary-200 bg-white/95 px-3 py-3 shadow-lg backdrop-blur dark:border-secondary-700 dark:bg-secondary-900/95 sm:px-4 lg:mt-8"
        :class="cartSheetOpen ? 'z-[60]' : 'z-10'"
      >
        <button
          type="button"
          class="flex min-w-0 flex-1 items-center gap-2 rounded-lg text-left lg:hidden"
          :aria-expanded="cartSheetOpen"
          aria-label="View cart"
          @click="cartSheetOpen = !cartSheetOpen"
        >
          <span class="relative inline-flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-secondary-100 text-secondary-700 dark:bg-secondary-800 dark:text-secondary-200">
            <ShoppingCart class="h-5 w-5" aria-hidden="true" />
            <span v-if="cartItemCount > 0" class="absolute -right-1.5 -top-1.5 inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-primary-600 px-1 text-[11px] font-bold text-white">
              {{ cartItemCount }}
            </span>
          </span>
          <span class="min-w-0">
            <span class="block text-[11px] text-secondary-500 dark:text-secondary-400">Total</span>
            <span class="block truncate text-lg font-bold leading-tight text-secondary-900 dark:text-white tabular-nums">{{ money(totalAmount) }}</span>
          </span>
        </button>
        <div class="hidden lg:block">
          <p class="text-xs text-secondary-500 dark:text-secondary-400">
            Grand Total
          </p>
          <p class="text-xl font-bold text-secondary-900 dark:text-white">
            {{ money(totalAmount) }}
          </p>
        </div>
        <button
          v-if="isEdit && canEditSale"
          type="submit"
          class="h-12 shrink-0 px-5 text-base font-semibold bg-primary-600 hover:bg-primary-700 text-white rounded-lg disabled:opacity-50 sm:px-6"
          :disabled="submitDisabled"
        >
          {{ submitting ? 'Updating...' : 'Update Sale' }}
        </button>
        <div v-else-if="canCreateSale" class="flex shrink-0 items-center gap-2">
          <button
            type="button"
            class="h-12 px-3 text-base font-semibold border border-secondary-300 dark:border-secondary-600 text-secondary-800 dark:text-secondary-100 rounded-lg hover:bg-secondary-100 dark:hover:bg-secondary-800 disabled:opacity-50"
            :disabled="saveDisabled"
            @click="submitSale('save')"
          >
            {{ submitting ? 'Saving...' : 'Save' }}
          </button>
          <button
            type="button"
            class="h-12 px-4 text-base font-semibold bg-primary-600 hover:bg-primary-700 text-white rounded-lg disabled:opacity-50 sm:px-6"
            :disabled="submitDisabled"
            @click="openPayNowModal"
          >
            {{ submitting ? 'Processing...' : 'Pay Now' }}
          </button>
        </div>
      </div>
    </form>

    <div v-if="payNowModalOpen" class="fixed inset-0 z-[65] flex items-end justify-center sm:items-center sm:p-4">
      <div class="absolute inset-0 bg-black/45" @click="closePayNowModal" />
      <div
        class="app-sheet relative z-10 w-full max-w-md rounded-t-2xl border border-secondary-200 dark:border-secondary-700 bg-white dark:bg-secondary-900 p-4 md:p-5 shadow-xl sm:rounded-xl"
        role="dialog"
        aria-modal="true"
        aria-label="Select company account"
      >
        <div class="flex items-start justify-between gap-3">
          <div>
            <h3 class="text-lg font-semibold text-secondary-900 dark:text-white">
              Select Company Account
            </h3>
            <p class="text-sm text-secondary-500 dark:text-secondary-400 mt-1">
              Choose where this sale payment should be recorded.
            </p>
          </div>
          <button
            type="button"
            class="-mr-2 -mt-2 inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg text-secondary-500 hover:bg-secondary-100 hover:text-secondary-700 dark:hover:bg-secondary-800 dark:hover:text-secondary-200"
            aria-label="Close"
            @click="closePayNowModal"
          >
            <X class="h-5 w-5" aria-hidden="true" />
          </button>
        </div>

        <div class="mt-4">
          <AppFormField label="Company Account">
            <AppPaymentMethodSelect
              v-model="selectedPayNowAccountId"
              :methods="paymentMethods"
              :member-id="selectedMember?.id ?? undefined"
              :amount="totalAmount"
            />
          </AppFormField>
          <p v-if="paymentMethods.length === 0 && !selectedMember" class="mt-2 text-sm text-red-600 dark:text-red-400">
            No payment method found. Add one before using Pay Now.
          </p>
        </div>

        <div class="mt-5 grid grid-cols-2 gap-2 sm:flex sm:items-center sm:justify-end">
          <button type="button" class="h-12 px-4 text-sm font-semibold rounded-lg border sm:h-10 border-secondary-300 dark:border-secondary-600 text-secondary-700 dark:text-secondary-100 hover:bg-secondary-100 dark:hover:bg-secondary-800" @click="closePayNowModal">
            Cancel
          </button>
          <button
            type="button"
            class="h-12 px-4 text-sm font-semibold rounded-lg bg-primary-600 hover:bg-primary-700 text-white disabled:opacity-50 sm:h-10"
            :disabled="submitting || !selectedPayNowAccountId"
            @click="submitSale('pay_now')"
          >
            {{ submitting ? 'Processing...' : 'Confirm Payment' }}
          </button>
        </div>
      </div>
    </div>

    <!-- Post-sale success modal -->
    <div v-if="successModalOpen" class="fixed inset-0 z-[65] flex items-end justify-center sm:items-center sm:p-4">
      <div class="absolute inset-0 bg-black/50" />
      <div class="app-sheet relative z-10 w-full max-w-lg rounded-t-2xl sm:rounded-2xl border border-secondary-200 dark:border-secondary-700 bg-white dark:bg-secondary-900 shadow-2xl overflow-hidden flex flex-col max-h-[92vh]">
        <!-- Header -->
        <div class="px-5 py-4 border-b border-secondary-200 dark:border-secondary-700 flex items-center gap-3 shrink-0">
          <div class="h-9 w-9 rounded-full bg-green-100 dark:bg-green-900/40 flex items-center justify-center shrink-0">
            <CheckCircle class="h-5 w-5 text-green-600 dark:text-green-400" />
          </div>
          <div>
            <h3 class="text-base font-semibold text-secondary-900 dark:text-white">
              {{ saleResult?.isPaid ? 'Payment Complete' : 'Sale Saved' }}
            </h3>
            <p class="text-xs text-secondary-500 dark:text-secondary-400">
              {{ saleResult?.isPaid ? 'Sale has been paid and recorded.' : 'Sale saved as outstanding.' }}
            </p>
          </div>
        </div>

        <!-- Body -->
        <div class="overflow-y-auto flex-1 p-5">
          <!-- Available Stock — large -->
          <div v-if="updatedStockItems.length > 0" class="grid grid-cols-2 gap-2">
            <div
              v-for="stock in updatedStockItems"
              :key="stock.id"
              class="rounded-xl bg-secondary-50 dark:bg-secondary-800 px-4 py-3"
            >
              <p class="text-sm font-medium text-secondary-600 dark:text-secondary-300 leading-tight mb-1 truncate">
                {{ stock.label }}
              </p>
              <p
                class="text-4xl font-bold leading-none"
                :class="stock.track_stock === false || stock.available_stock > 0 ? 'text-secondary-900 dark:text-white' : 'text-red-500 dark:text-red-400'"
              >
                {{ stock.track_stock === false ? 'Unlimited' : stock.available_stock }}
              </p>
              <p class="text-xs text-secondary-400 dark:text-secondary-500 mt-0.5">
                {{ stock.track_stock === false ? 'Stock not tracked' : 'units left' }}
              </p>
            </div>
          </div>
          <p v-else class="text-sm text-secondary-500 dark:text-secondary-400">
            No stock data available.
          </p>
        </div>

        <!-- Footer actions -->
        <div class="px-5 py-4 border-t border-secondary-200 dark:border-secondary-700 flex items-center gap-2 shrink-0">
          <button
            type="button"
            class="h-12 flex-1 px-4 text-sm font-semibold rounded-lg border border-secondary-300 dark:border-secondary-600 text-secondary-700 dark:text-secondary-100 hover:bg-secondary-100 dark:hover:bg-secondary-800"
            @click="resetForNewSale"
          >
            New Sale
          </button>
          <button
            type="button"
            class="h-12 flex-1 px-4 text-sm font-semibold rounded-lg bg-primary-600 hover:bg-primary-700 text-white"
            @click="goToSales"
          >
            View Sales
          </button>
        </div>
      </div>
    </div>
  </section>
</template>

<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useRouter, useRoute } from 'vue-router';
import { Apple, Beef, Boxes, CheckCircle, ChevronDown, Coffee, CupSoda, Droplets, Dumbbell, Gift, Globe, Heart, House, LayoutGrid, Package, Pill, Plus, Shirt, ShoppingBag, ShoppingCart, Sparkles, Tag, Utensils, Wine, X } from 'lucide-vue-next';
import { useAppContext } from '../composables/useAppContext';
import { apiRequest } from '../composables/useApiClient';
import { getColorClasses } from '../utils/paymentMethodHelper';
import AppPageHeader from '../components/AppPageHeader.vue';
import AppFormField from '../components/forms/AppFormField.vue';
import AppFormInput from '../components/forms/AppFormInput.vue';
import AppSearchableDropdown from '../components/forms/AppSearchableDropdown.vue';
import AppPaymentMethodSelect from '../components/forms/AppPaymentMethodSelect.vue';

const router = useRouter();
const route = useRoute();
const context = useAppContext();

const loadingMeta = ref(false);
const loadingSale = ref(false);
const submitting = ref(false);
const errorMessage = ref('');
const variationOptions = ref([]);
const categories = ref([]);
const selectedCategoryId = ref(null);
const failedImages = ref(new Set());
const productSearch = ref('');
const members = ref([]);
const activeProductId = ref(null);
const activeCartKey = ref(null);
const cartListRef = ref(null);
const cartItemRefs = ref({});
const companyAccounts = ref([]);
const paymentMethods = ref([]);
const payNowModalOpen = ref(false);
const selectedPayNowAccountId = ref(null);
const saleLocked = ref(false);
const successModalOpen = ref(false);
const saleResult = ref(null);
const soldVariationIds = ref([]);
const originalQuantities = ref({});
const originalCustomerType = ref(null);
const saleLoadFailed = ref(false);
const cartSheetOpen = ref(false);

let rowKey = 0;
let productUiTimer = null;
let cartFocusTimer = null;

const categoryIcons = { Apple, Beef, Boxes, Coffee, CupSoda, Droplets, Dumbbell, Gift, Heart, Package, Pill, Shirt, ShoppingBag, Sparkles, Tag, Utensils, Wine };

function categoryIcon(icon) {
  return Object.hasOwn(categoryIcons, icon) ? categoryIcons[icon] : Tag;
}

const isEdit = computed(() => Boolean(route.params.id));
const canCreateSale = computed(() => Boolean(context.permissions?.salesCreate));
const canEditSale = computed(() => Boolean(context.permissions?.salesEdit));
const hasActionPermission = computed(() => (isEdit.value ? canEditSale.value : canCreateSale.value));

const form = ref({
    customer_name: '',
    customer_member_id: null,
    customer_type: 'local',
    payment_method: 'cash',
    reference_number: '',
    paid_amount: 0,
    items: [],
});

const selectedMember = computed(() => {
    if (!form.value.customer_member_id) {
        return null;
    }

    return members.value.find((member) => member.id === form.value.customer_member_id) || null;
});

const hasUnavailableHistoricalItems = computed(() => form.value.items.some(isUnavailableHistorical));

const filteredVariationOptions = computed(() => {
    const term = productSearch.value.trim().toLowerCase();

    return variationOptions.value.filter((variation) => {
        if (variation.is_active === false || maxQuantity(variation) <= 0) {
            return false;
        }

        if (selectedCategoryId.value !== null && (variation.category_id === null || variation.category_id === undefined || String(variation.category_id) !== String(selectedCategoryId.value))) {
          return false;
        }

        if (!term) {
            return true;
        }

        return String(variation?.label || '').toLowerCase().includes(term);
    });
});

const showReferenceField = computed(() => {
    return form.value.payment_method === 'bank' || form.value.payment_method === 'card';
});

const cartItemCount = computed(() => form.value.items.reduce((sum, item) => sum + (Number(item.quantity) || 0), 0));

function cartQuantityFor(variationId) {
  return form.value.items
    .filter((item) => item.product_variation_id === variationId)
    .reduce((sum, item) => sum + (Number(item.quantity) || 0), 0);
}

watch(cartItemCount, (count) => {
  if (count === 0) cartSheetOpen.value = false;
});

const totalAmount = computed(() => {
    return form.value.items.reduce((sum, item) => sum + itemSubtotal(item), 0);
});

const updatedStockItems = computed(() => {
    if (!soldVariationIds.value.length) return [];
    return variationOptions.value.filter((v) => soldVariationIds.value.includes(v.id));
});

const submitDisabled = computed(() => {
    if (saleLocked.value) return true;
    if (!hasActionPermission.value) return true;
    if (submitting.value || loadingMeta.value || loadingSale.value || saleLoadFailed.value || form.value.items.length === 0) return true;
    return false;
});

const saveDisabled = computed(() => {
    return !hasActionPermission.value || submitting.value || loadingMeta.value || form.value.items.length === 0;
});

function money(value) {
    return Number(value || 0).toFixed(2);
}

function selectedVariation(variationId) {
    if (!variationId) {
        return null;
    }

    return variationOptions.value.find((variation) => variation.id === variationId) || null;
}

function originalQuantity(variationId) {
  return Number(originalQuantities.value[variationId] || 0);
}

function maxQuantity(variation) {
  if (!variation) return 0;
  if (variation.is_active === false) return originalQuantity(variation.id);
  if (variation.track_stock === false) return Infinity;
  return Math.max(0, Number(variation.available_stock || 0)) + originalQuantity(variation.id);
}

function availabilityLabel(variation) {
  if (variation.track_stock === false) return 'Unlimited · Stock not tracked';
  const reserved = originalQuantity(variation.id);
  return `Stock: ${variation.available_stock ?? 0}${reserved ? ` (+ ${reserved} in this sale)` : ''}`;
}

function itemLabel(item) {
  return selectedVariation(item.product_variation_id)?.label || item.historicalLabel || `Product variation #${item.product_variation_id}`;
}

function isUnavailableHistorical(item) {
  const variation = selectedVariation(item.product_variation_id);
  return isEdit.value && item.originalQuantity !== null && item.originalQuantity !== undefined && (!variation || variation.is_active === false);
}

function variationPrice(variation, customerType = form.value.customer_type) {
    const raw = variation?.prices?.[customerType];
    if (raw === null || raw === undefined || raw === '' || !Number.isFinite(Number(raw)) || Number(raw) < 0) {
        return variation?.track_stock === false ? null : 0;
    }
    return Number(raw);
}

function unitPrice(item) {
    const variation = selectedVariation(item.product_variation_id);
  if (variation?.track_stock === false && variation.is_active !== false) return validUntrackedPrice(item.untrackedPrice) ? Number(item.untrackedPrice) : null;
  if (item.originalQuantity !== null && item.originalQuantity !== undefined && Number(item.quantity) === item.originalQuantity && form.value.customer_type === originalCustomerType.value) {
    return Number(item.historicalUnitPrice ?? 0);
  }
    if (!variation) {
      return Number(item.historicalUnitPrice || 0);
    }

    return variationPrice(variation);
}

function itemSubtotal(item) {
    const quantity = Number(item.quantity || 0);
    if (quantity <= 0) {
        return 0;
    }

    return unitPrice(item) * quantity;
}

function addVariationToCart(variation) {
    const existing = form.value.items.find((item) => item.product_variation_id === variation.id);

    if (existing) {
        incrementQty(existing);
        focusCartItem(variation.id);
        return;
    }

    form.value.items.push({
        key: ++rowKey,
        product_variation_id: variation.id,
        quantity: 1,
        untrackedPrice: variation.track_stock === false ? variationPrice(variation) : null,
        untrackedPriceOverridden: false,
    });

    focusCartItem(variation.id);
}

function handleProductActivate(variation) {
  if (!variation || variation.is_active === false || maxQuantity(variation) <= 0) {
        return;
    }

    activeProductId.value = variation.id;
    if (productUiTimer) {
        clearTimeout(productUiTimer);
    }

    productUiTimer = setTimeout(() => {
        activeProductId.value = null;
    }, 220);

    addVariationToCart(variation);
}

function setCartItemRef(key, element) {
    if (element) {
        cartItemRefs.value[key] = element;
        return;
    }

    delete cartItemRefs.value[key];
}

async function focusCartItem(variationId) {
    await nextTick();

    const cartItem = form.value.items.find((item) => item.product_variation_id === variationId);
    if (!cartItem) {
        return;
    }

    activeCartKey.value = cartItem.key;
    const targetElement = cartItemRefs.value[cartItem.key];

    if (targetElement && typeof targetElement.scrollIntoView === 'function') {
        targetElement.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    } else if (cartListRef.value) {
        cartListRef.value.scrollTo({ top: cartListRef.value.scrollHeight, behavior: 'smooth' });
    }

    if (cartFocusTimer) {
        clearTimeout(cartFocusTimer);
    }

    cartFocusTimer = setTimeout(() => {
        activeCartKey.value = null;
    }, 900);
}

function incrementQty(item) {
  if (isUnavailableHistorical(item)) return;
  const variation = selectedVariation(item.product_variation_id);
  const limit = variation ? maxQuantity(variation) : originalQuantity(item.product_variation_id);
  const total = form.value.items.filter((row) => row.product_variation_id === item.product_variation_id)
    .reduce((sum, row) => sum + Number(row.quantity), 0);
  if (total < limit) {
    item.quantity = Number(item.quantity) + 1;
    }
}

function decrementQty(item) {
  if (isUnavailableHistorical(item)) return;
    if (item.quantity > 1) {
        item.quantity -= 1;
    }
}

function removeByKey(key) {
    form.value.items = form.value.items.filter((item) => item.key !== key);
}

function selectCustomer(memberId) {
    form.value.customer_member_id = memberId;
}

function setCustomerType(type) {
  if (form.value.customer_type === type) return;
  form.value.customer_type = type;
  for (const item of form.value.items) {
    const variation = selectedVariation(item.product_variation_id);
    if (variation?.track_stock === false && variation.is_active !== false && !item.untrackedPriceOverridden) {
      item.untrackedPrice = variationPrice(variation, type);
    }
  }
}

function validUntrackedPrice(price) {
  return price !== '' && price !== null && price !== undefined && Number.isFinite(Number(price)) && Number(price) >= 0;
}

function validateUntrackedPrices() {
  if (form.value.items.some((item) => selectedVariation(item.product_variation_id)?.track_stock === false && selectedVariation(item.product_variation_id)?.is_active !== false && !validUntrackedPrice(item.untrackedPrice))) {
    errorMessage.value = 'Enter a valid non-negative unit price for each untracked product.';
    return false;
  }
  return true;
}

// Removed: handleDocumentClick

async function loadMeta() {
    if (!hasActionPermission.value) {
        return;
    }

    loadingMeta.value = true;
    errorMessage.value = '';

    try {
        const response = await apiRequest('/api/sales/meta');
        variationOptions.value = response.variations || [];
        categories.value = Array.isArray(response.categories) ? response.categories : [];
        if (selectedCategoryId.value !== null && !categories.value.some((category) => category.id === selectedCategoryId.value)) {
          selectedCategoryId.value = null;
        }
        failedImages.value = new Set();
        members.value = response.members || [];
        companyAccounts.value = response.accounts || [];
        paymentMethods.value = response.payment_methods || [];

        if (paymentMethods.value.length > 0 && !selectedPayNowAccountId.value) {
            selectedPayNowAccountId.value = paymentMethods.value[0].id;
        }
    } catch (error) {
        errorMessage.value = error?.response?.data?.message || 'Failed to load sale metadata.';
    } finally {
        loadingMeta.value = false;
    }
}

async function loadSale() {
    if (!isEdit.value || !canEditSale.value) return;
    
    loadingSale.value = true;
    saleLoadFailed.value = false;
    errorMessage.value = '';

    try {
        const response = await apiRequest(`/api/sales/${route.params.id}`);
        const saleData = response.data;

        form.value.customer_name = saleData.customer_name || '';
        form.value.customer_member_id = saleData.customer_member_id || null;
        form.value.customer_type = saleData.customer_type;
        originalCustomerType.value = saleData.customer_type;
        form.value.payment_method = saleData.payment_method;
        form.value.reference_number = saleData.reference_number || '';
        form.value.paid_amount = saleData.paid_amount;
        selectedPayNowAccountId.value = saleData.payment_method_id || saleData.account_id || selectedPayNowAccountId.value;
        saleLocked.value = Boolean(saleData.is_paid);

        if (saleLocked.value) {
            errorMessage.value = 'Paid sales cannot be edited or deleted.';
        }

        originalQuantities.value = {};
        for (const item of saleData.items) {
          originalQuantities.value[item.product_variation_id] = originalQuantity(item.product_variation_id) + Number(item.quantity);
        }
        form.value.items = saleData.items.map((item) => ({
            key: ++rowKey,
            product_variation_id: item.product_variation_id,
          quantity: Number(item.quantity),
            originalQuantity: Number(item.quantity),
          historicalUnitPrice: item.unit_price,
            untrackedPrice: item.unit_price,
            untrackedPriceOverridden: variationPrice(selectedVariation(item.product_variation_id), saleData.customer_type) === null || Number(item.unit_price) !== variationPrice(selectedVariation(item.product_variation_id), saleData.customer_type),
          historicalLabel: item.label || [item.product_name, item.variation_name].filter(Boolean).join(' - '),
        }));
    } catch (error) {
        saleLoadFailed.value = true;
        errorMessage.value = error?.response?.data?.message || 'Failed to load sale details.';
    } finally {
        loadingSale.value = false;
    }
}

async function submitSale(mode = 'update') {
    if (!hasActionPermission.value) {
        errorMessage.value = isEdit.value
            ? 'You do not have permission to edit sales.'
            : 'You do not have permission to create sales.';
        return;
    }

    if (!validateUntrackedPrices()) return;

    submitting.value = true;
    errorMessage.value = '';

    try {
        const resolvedCustomerName = selectedMember.value?.customer_name || null;
        const isPayNowMode = mode === 'pay_now';
        const isWalletPayment = isPayNowMode && selectedPayNowAccountId.value === 'member_wallet';

        const paidAmount = isEdit.value
            ? (isWalletPayment ? totalAmount.value : Number(form.value.paid_amount || 0))
            : (isPayNowMode ? totalAmount.value : 0);

        const payload = {
            customer_name: resolvedCustomerName,
            customer_member_id: selectedMember.value?.id || null,
            customer_type: form.value.customer_type,
            payment_method: isPayNowMode && isWalletPayment ? 'member_wallet' : form.value.payment_method,
            payment_method_id: isEdit.value || !isPayNowMode || isWalletPayment ? undefined : Number(selectedPayNowAccountId.value),
            reference_number: showReferenceField.value ? (form.value.reference_number || null) : null,
            paid_amount: paidAmount,
            is_paid: isEdit.value ? undefined : isPayNowMode,
            account_id: null,
            items: form.value.items
                .filter((item) => item.product_variation_id && Number(item.quantity) > 0)
                .map((item) => ({
                    product_variation_id: Number(item.product_variation_id),
                    quantity: Number(item.quantity),
                  ...(selectedVariation(item.product_variation_id)?.track_stock === false && selectedVariation(item.product_variation_id)?.is_active !== false ? { unit_price: Number(item.untrackedPrice) } : {}),
                })),
        };

        if (payload.items.length === 0) {
            errorMessage.value = 'Please add at least one valid sale item.';
            submitting.value = false;
            return;
        }

        // Capture sale info before form is reset
        const soldItems = form.value.items.map((item) => {
            const variation = selectedVariation(item.product_variation_id);
            return {
                variationId: item.product_variation_id,
                label: variation?.label || 'Item',
                quantity: item.quantity,
                unitPrice: unitPrice(item),
                subtotal: itemSubtotal(item),
            };
        });
        const capturedTotal = totalAmount.value;
        const capturedCustomerName = selectedMember.value?.label || form.value.customer_name || null;
        const capturedCustomerType = form.value.customer_type;
        const selectedPaymentMethod = paymentMethods.value.find((method) => method.id === selectedPayNowAccountId.value);
        const capturedPaymentMethodLabel = isWalletPayment ? 'Member Wallet' : (selectedPaymentMethod?.name || form.value.payment_method);
        const capturedIsPaid = mode === 'pay_now';

        if (isEdit.value) {
            await apiRequest(`/api/sales/${route.params.id}`, {
                method: 'put',
                data: payload,
            });
            router.push('/sales');
        } else {
            await apiRequest('/api/sales', {
                method: 'post',
                data: payload,
            });

            payNowModalOpen.value = false;

            // Build result and show success modal
            saleResult.value = {
                items: soldItems,
                totalAmount: capturedTotal,
                customerName: capturedCustomerName,
                customerType: capturedCustomerType,
                paymentMethodLabel: capturedPaymentMethodLabel,
                isPaid: capturedIsPaid,
            };
            soldVariationIds.value = soldItems.map((item) => item.variationId);
            successModalOpen.value = true;

            // Reload meta in background to get fresh stock numbers
            loadMeta();
        }
    } catch (error) {
        errorMessage.value = error?.response?.data?.message || 'Failed to complete sale.';
    } finally {
        submitting.value = false;
    }
}

function handleFormSubmit() {
    if (isEdit.value) {
        submitSale('update');
    }
}

function openPayNowModal() {
    if (submitDisabled.value) return;
  if (!validateUntrackedPrices()) return;
  errorMessage.value = '';
  cartSheetOpen.value = false;
    if (!selectedPayNowAccountId.value && paymentMethods.value.length > 0) {
        selectedPayNowAccountId.value = paymentMethods.value[0].id;
    }
    payNowModalOpen.value = true;
}

function closePayNowModal() {
    if (submitting.value) {
        return;
    }

    payNowModalOpen.value = false;
}

function resetForNewSale() {
    successModalOpen.value = false;
    saleResult.value = null;
    soldVariationIds.value = [];
    originalQuantities.value = {};
    originalCustomerType.value = null;
    form.value = {
        customer_name: '',
        customer_member_id: null,
        customer_type: 'local',
        payment_method: 'cash',
        reference_number: '',
        paid_amount: 0,
        items: [],
    };
    selectedPayNowAccountId.value = paymentMethods.value[0]?.id ?? null;
    productSearch.value = '';
    selectedCategoryId.value = null;
    errorMessage.value = '';
}

function goToSales() {
    router.push('/sales');
}

onMounted(async () => {
    if (!hasActionPermission.value) {
        errorMessage.value = isEdit.value
            ? 'You do not have permission to edit sales.'
            : 'You do not have permission to create sales.';
        return;
    }

    await loadMeta();
    loadSale();

    const qMemberId = route.query.member_id ? Number(route.query.member_id) : null;
    if (qMemberId && !isEdit.value) {
        selectCustomer(qMemberId);
    }
});

onBeforeUnmount(() => {
    if (productUiTimer) {
        clearTimeout(productUiTimer);
    }

    if (cartFocusTimer) {
        clearTimeout(cartFocusTimer);
    }
});

watch(
    () => form.value.customer_member_id,
    (_newId) => {
        if (!selectedMember.value && form.value.payment_method === 'member_wallet') {
            form.value.payment_method = 'cash';
        }
    }
);

watch(
    () => totalAmount.value,
    (value) => {
        if (form.value.payment_method === 'member_wallet') {
            form.value.paid_amount = value;
        }
    }
);
</script>
