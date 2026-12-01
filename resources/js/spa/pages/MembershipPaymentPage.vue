<template>
  <section class="app-page-frame">
    <div class="app-page-scroll">
      <PaymentMembershipForm
        :accounts="meta.accounts"
        :payment-methods="meta.paymentMethods"
        :plans="meta.plans"
        :members="meta.members"
        :member-id="memberId"
        :saving="saving"
        :error="error"
        @submit="submit"
        @cancel="cancel"
      />
    </div>
  </section>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import PaymentMembershipForm from '../components/forms/PaymentMembershipForm.vue';
import { apiRequest } from '../composables/useApiClient';
import { useFormDrawer } from '../composables/useFormDrawer';

/**
 * Membership payment as its own (drawer) route, so it can be opened from anywhere:
 * Assistive Touch, the Payments page, or right after adding a member
 * (`?member=<id>` pre-selects the member).
 */
const route = useRoute();
const router = useRouter();
const drawer = useFormDrawer();

const meta = ref({ accounts: [], paymentMethods: [], plans: [], members: [] });
const saving = ref(false);
const error = ref('');

const memberId = computed(() => {
    const id = Number(route.query.member);
    return Number.isInteger(id) && id > 0 ? id : null;
});

async function loadMeta() {
    try {
        const response = await apiRequest('/api/payments/meta');
        meta.value = {
            accounts: response.accounts || [],
            paymentMethods: response.payment_methods || [],
            plans: (response.plans || []).filter((plan) => plan.is_active !== false),
            members: response.members || [],
        };
    } catch {
        error.value = 'Could not load payment options. Check your connection and try again.';
    }
}

async function submit(payload) {
    saving.value = true;
    error.value = '';
    try {
        await apiRequest('/api/payments', { method: 'post', data: payload });
        drawer.finish(memberId.value ? `/members/${memberId.value}` : '/accounting/payments');
    } catch (err) {
        error.value = err?.response?.data?.message || 'Failed to record payment.';
    } finally {
        saving.value = false;
    }
}

function cancel() {
    if (drawer.inDrawer) drawer.close();
    else router.push('/accounting/payments');
}

onMounted(loadMeta);
</script>
