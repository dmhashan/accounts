<template>
  <div>
    <ScreenHero title="New check-in" :subtitle="member ? `${member.name}${latest ? ` · last on ${shortDate(latest.measurement_date)}` : ''}` : ''">
      <template #lead>
        <RouterLink :to="`/members/${route.params.id}`" class="ra-btn sm on-hero" aria-label="Back to member">
          <ChevronLeft :size="18" aria-hidden="true" />
        </RouterLink>
      </template>
    </ScreenHero>

    <div class="ra-body" style="max-width: 720px">
      <p v-if="loadError" class="ra-error">
        {{ loadError }}
      </p>
      <div v-if="loading" class="ra-card">
        <div class="ra-skeleton" style="height: 240px" />
      </div>

      <form v-else class="ra-stack" @submit.prevent="save">
        <section class="ra-card" aria-labelledby="core-title" style="display: grid; gap: 14px">
          <h2 id="core-title" class="ra-card-title">
            Measurements
          </h2>
          <div class="ra-grid" style="grid-template-columns: repeat(auto-fit, minmax(150px, 1fr))">
            <div class="ra-field">
              <label for="ci-weight">Weight (kg)</label>
              <input
                id="ci-weight"
                v-model="form.weight"
                class="ra-input"
                type="number"
                inputmode="decimal"
                step="0.1"
                min="0.1"
                max="1000"
                required
              />
              <div v-if="latest" class="ra-sm ra-muted" style="margin-top: 4px">
                Last: {{ latest.weight }}
              </div>
            </div>
            <div class="ra-field">
              <label for="ci-height">Height (cm)</label>
              <input
                id="ci-height"
                v-model="form.height"
                class="ra-input"
                type="number"
                inputmode="decimal"
                step="0.1"
                min="1"
                max="300"
                required
              />
            </div>
            <div class="ra-field">
              <label for="ci-date">Date</label>
              <input
                id="ci-date"
                v-model="form.measurement_date"
                class="ra-input"
                type="date"
                :max="todayIso()"
                required
              />
            </div>
          </div>
          <div v-if="fields.length" class="ra-grid" style="grid-template-columns: repeat(auto-fit, minmax(150px, 1fr))">
            <div v-for="field in fields" :key="field.key" class="ra-field">
              <label :for="`ci-${field.key}`">{{ field.label }}</label>
              <input
                :id="`ci-${field.key}`"
                v-model="form.measurements[field.key]"
                class="ra-input"
                type="number"
                inputmode="decimal"
                step="0.1"
                min="0"
                max="1000"
              />
              <div v-if="latest?.measurements?.[field.key] != null" class="ra-sm ra-muted" style="margin-top: 4px">
                Last: {{ latest.measurements[field.key] }}
              </div>
            </div>
          </div>
        </section>

        <section class="ra-card">
          <div class="ra-field">
            <label for="ci-notes">Coach note (the member sees this)</label>
            <textarea
              id="ci-notes"
              v-model="form.notes"
              class="ra-input"
              maxlength="1000"
              placeholder="e.g. Good week. Keep protein up, add one more cardio day."
            />
          </div>
        </section>

        <p v-if="saveError" class="ra-error">
          {{ saveError }}
        </p>
        <button type="submit" class="ra-btn primary block" :disabled="saving">
          {{ saving ? 'Saving…' : 'Save check-in' }}
        </button>
      </form>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { ChevronLeft } from 'lucide-vue-next';
import { apiRequest } from '../../../spa/composables/useApiClient';
import ScreenHero from '../../shared/ScreenHero.vue';
import { errorMessage, shortDate, todayIso } from '../../shared/format';

const route = useRoute();
const router = useRouter();

const loading = ref(true);
const loadError = ref('');
const saving = ref(false);
const saveError = ref('');
const data = ref(null);
const form = reactive({ weight: '', height: '', measurement_date: todayIso(), measurements: {}, notes: '' });

const member = computed(() => data.value?.member || null);
const latest = computed(() => data.value?.check_ins?.[0] || null);
const fields = computed(() => data.value?.measurement_fields || []);

async function load() {
  loading.value = true;
  try {
    data.value = await apiRequest(`/api/coach/members/${route.params.id}`);
    if (latest.value) form.height = latest.value.height;
  } catch (err) {
    loadError.value = errorMessage(err, 'Could not load this member.');
  } finally {
    loading.value = false;
  }
}

async function save() {
  saving.value = true;
  saveError.value = '';
  const measurements = Object.fromEntries(Object.entries(form.measurements).filter(([, v]) => v !== '' && v !== null && v !== undefined));
  try {
    await apiRequest(`/api/coach/members/${route.params.id}/check-ins`, {
      method: 'post',
      data: { ...form, measurements, notes: form.notes || null },
    });
    router.push(`/members/${route.params.id}`);
  } catch (err) {
    saveError.value = errorMessage(err, 'Could not save the check-in.');
  } finally {
    saving.value = false;
  }
}

onMounted(load);
</script>
