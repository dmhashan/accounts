<template>
  <div>
    <ScreenHero title="Meal plan" :subtitle="member ? `For ${member.name}` : ''">
      <template #lead>
        <RouterLink :to="`/members/${route.params.id}`" class="v2-btn sm on-hero" aria-label="Back to member">
          <ChevronLeft :size="18" aria-hidden="true" />
        </RouterLink>
      </template>
    </ScreenHero>

    <div class="v2-body" style="max-width: 760px">
      <p v-if="loadError" class="v2-error">
        {{ loadError }}
      </p>
      <div v-if="loading" class="v2-card">
        <div class="v2-skeleton" style="height: 260px" />
      </div>

      <form v-else class="v2-stack" @submit.prevent="save">
        <section v-if="!planId" class="v2-card">
          <div class="v2-label">
            Start from a template
          </div>
          <div class="v2-seg" role="group" aria-label="Template">
            <button
              v-for="t in templates"
              :key="t.key"
              type="button"
              :class="{ 'is-on': template === t.key }"
              @click="applyTemplate(t.key)"
            >
              {{ t.label }}
            </button>
          </div>
        </section>

        <section class="v2-card" style="display: grid; gap: 14px" aria-labelledby="target-title">
          <h2 id="target-title" class="v2-card-title">
            Daily target
          </h2>
          <div class="v2-field">
            <label for="mp-title">Plan name</label>
            <input
              id="mp-title"
              v-model="form.title"
              class="v2-input"
              maxlength="150"
              required
            />
          </div>
          <div class="v2-grid" style="grid-template-columns: repeat(auto-fit, minmax(130px, 1fr))">
            <div class="v2-field">
              <label for="mp-kcal">Calories (kcal)</label><input
                id="mp-kcal"
                v-model="form.daily_calories"
                class="v2-input"
                type="number"
                inputmode="numeric"
                min="0"
                max="10000"
              />
            </div>
            <div class="v2-field">
              <label for="mp-p">Protein (g)</label><input
                id="mp-p"
                v-model="form.protein_g"
                class="v2-input"
                type="number"
                inputmode="numeric"
                min="0"
                max="1000"
              />
            </div>
            <div class="v2-field">
              <label for="mp-c">Carbs (g)</label><input
                id="mp-c"
                v-model="form.carbs_g"
                class="v2-input"
                type="number"
                inputmode="numeric"
                min="0"
                max="2000"
              />
            </div>
            <div class="v2-field">
              <label for="mp-f">Fat (g)</label><input
                id="mp-f"
                v-model="form.fat_g"
                class="v2-input"
                type="number"
                inputmode="numeric"
                min="0"
                max="1000"
              />
            </div>
          </div>
          <div
            v-if="macroTotal"
            style="display: flex; height: 10px; border-radius: 999px; overflow: hidden"
            role="img"
            :aria-label="macroAria"
          >
            <i :style="{ width: `${macroPct.protein}%`, background: 'var(--v2-accent)' }" />
            <i :style="{ width: `${macroPct.carbs}%`, background: '#34d399' }" />
            <i :style="{ width: `${macroPct.fat}%`, background: '#fbbf24' }" />
          </div>
          <div class="v2-grid" style="grid-template-columns: repeat(auto-fit, minmax(160px, 1fr))">
            <div class="v2-field">
              <label for="mp-start">Starts</label><input
                id="mp-start"
                v-model="form.start_date"
                class="v2-input"
                type="date"
              />
            </div>
            <div class="v2-field">
              <label for="mp-review">Review on</label><input
                id="mp-review"
                v-model="form.review_date"
                class="v2-input"
                type="date"
                :min="form.start_date || undefined"
              />
            </div>
          </div>
        </section>

        <section class="v2-card" aria-labelledby="meals-title">
          <div class="v2-card-head">
            <h2 id="meals-title" class="v2-card-title">
              Meals
            </h2>
            <span class="v2-sm v2-muted">{{ form.meals.length }} meals · {{ mealsCalories.toLocaleString() }} kcal</span>
          </div>
          <div v-for="(meal, i) in form.meals" :key="i" style="display: grid; gap: 8px; padding: 12px 0; border-top: 1px solid var(--v2-line)">
            <div style="display: grid; grid-template-columns: 110px minmax(0, 1fr) 90px 44px; gap: 8px; align-items: end">
              <div class="v2-field">
                <label :for="`meal-time-${i}`">Time</label><input
                  :id="`meal-time-${i}`"
                  v-model="meal.time"
                  class="v2-input"
                  maxlength="30"
                  placeholder="7:00 AM"
                />
              </div>
              <div class="v2-field">
                <label :for="`meal-name-${i}`">Meal</label><input
                  :id="`meal-name-${i}`"
                  v-model="meal.name"
                  class="v2-input"
                  maxlength="60"
                  required
                />
              </div>
              <div class="v2-field">
                <label :for="`meal-kcal-${i}`">kcal</label><input
                  :id="`meal-kcal-${i}`"
                  v-model="meal.calories"
                  class="v2-input"
                  type="number"
                  inputmode="numeric"
                  min="0"
                  max="5000"
                />
              </div>
              <button
                type="button"
                class="v2-icon-btn"
                :aria-label="`Remove ${meal.name || 'meal'}`"
                @click="form.meals.splice(i, 1)"
              >
                <Trash2 :size="18" />
              </button>
            </div>
            <div class="v2-field">
              <label :for="`meal-items-${i}`" class="v2-sr-only">What to eat</label>
              <input
                :id="`meal-items-${i}`"
                v-model="meal.items"
                class="v2-input"
                maxlength="500"
                placeholder="What to eat, e.g. Oats with milk, 2 boiled eggs, banana"
              />
            </div>
          </div>
          <button
            type="button"
            class="v2-btn block"
            style="margin-top: 8px"
            @click="addMeal"
          >
            <Plus :size="18" aria-hidden="true" /> Add a meal
          </button>
        </section>

        <section class="v2-card">
          <div class="v2-field">
            <label for="mp-notes">Notes for the member</label>
            <textarea
              id="mp-notes"
              v-model="form.notes"
              class="v2-input"
              maxlength="1000"
              placeholder="e.g. Drink 3 litres of water a day"
            />
          </div>
        </section>

        <p v-if="saveError" class="v2-error">
          {{ saveError }}
        </p>
        <button type="submit" class="v2-btn primary block" :disabled="saving">
          {{ saving ? 'Saving…' : planId ? 'Save changes' : `Give plan to ${firstName}` }}
        </button>
        <button
          v-if="planId"
          type="button"
          class="v2-btn block"
          :disabled="saving"
          @click="endPlan"
        >
          End this plan
        </button>
        <p class="v2-sm v2-muted" style="text-align: center; margin: 0">
          {{ firstName }} sees this plan in the member app.
        </p>
      </form>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { ChevronLeft, Plus, Trash2 } from 'lucide-vue-next';
import { apiRequest } from '../../../spa/composables/useApiClient';
import ScreenHero from '../../common/components/ScreenHero.vue';
import { errorMessage, todayIso } from '../../common/format';

const route = useRoute();
const router = useRouter();

const TEMPLATES = {
  fat_loss: {
    title: 'Fat loss', goal: 'fat_loss', daily_calories: 1600, protein_g: 110, carbs_g: 160, fat_g: 55,
    meals: [
      { time: '7:00 AM', name: 'Breakfast', items: 'Oats with low-fat milk, 2 boiled eggs', calories: 380 },
      { time: '10:30 AM', name: 'Snack', items: 'Curd (no sugar) with fruit', calories: 180 },
      { time: '1:00 PM', name: 'Lunch', items: 'Red rice (1/2 cup), grilled chicken, dhal, greens', calories: 520 },
      { time: 'After gym', name: 'Post-workout', items: 'Whey shake or 2 egg whites and a banana', calories: 200 },
      { time: '8:00 PM', name: 'Dinner', items: 'String hoppers (5), fish curry, salad', calories: 320 },
    ],
  },
  muscle_gain: {
    title: 'Muscle gain', goal: 'muscle_gain', daily_calories: 2600, protein_g: 160, carbs_g: 325, fat_g: 72,
    meals: [
      { time: '7:00 AM', name: 'Breakfast', items: 'Oats with milk, 2 boiled eggs, banana', calories: 620 },
      { time: '10:30 AM', name: 'Snack', items: 'Curd with fruit, handful of nuts', calories: 380 },
      { time: '1:00 PM', name: 'Lunch', items: 'Rice (1 cup), chicken curry, dhal, greens', calories: 720 },
      { time: 'After gym', name: 'Post-workout', items: 'Whey shake or milk, 2 slices bread', calories: 390 },
      { time: '8:00 PM', name: 'Dinner', items: 'String hoppers, fish, salad', calories: 470 },
    ],
  },
  blank: { title: 'Meal plan', goal: null, daily_calories: '', protein_g: '', carbs_g: '', fat_g: '', meals: [] },
};

const templates = [
  { key: 'muscle_gain', label: 'Muscle gain' },
  { key: 'fat_loss', label: 'Fat loss' },
  { key: 'blank', label: 'Blank' },
];

const loading = ref(true);
const loadError = ref('');
const saving = ref(false);
const saveError = ref('');
const member = ref(null);
const planId = ref(null);
const template = ref('blank');
const form = reactive(emptyForm());

const firstName = computed(() => String(member.value?.name || 'the member').split(' ')[0]);
const mealsCalories = computed(() => form.meals.reduce((sum, meal) => sum + (Number(meal.calories) || 0), 0));
const macroTotal = computed(() => (Number(form.protein_g) || 0) * 4 + (Number(form.carbs_g) || 0) * 4 + (Number(form.fat_g) || 0) * 9);
const macroPct = computed(() => {
  const total = macroTotal.value || 1;
  return {
    protein: Math.round(((Number(form.protein_g) || 0) * 4 * 100) / total),
    carbs: Math.round(((Number(form.carbs_g) || 0) * 4 * 100) / total),
    fat: Math.round(((Number(form.fat_g) || 0) * 9 * 100) / total),
  };
});
const macroAria = computed(() => `Protein ${macroPct.value.protein} percent, carbs ${macroPct.value.carbs} percent, fat ${macroPct.value.fat} percent of calories`);

function emptyForm() {
  return {
    title: 'Meal plan', goal: null, daily_calories: '', protein_g: '', carbs_g: '', fat_g: '',
    start_date: todayIso(), review_date: addDays(todayIso(), 28), meals: [], notes: '',
  };
}

function addDays(iso, days) {
  const date = new Date(`${iso}T00:00:00`);
  date.setDate(date.getDate() + days);
  const offset = date.getTimezoneOffset() * 60000;
  return new Date(date.getTime() - offset).toISOString().slice(0, 10);
}

function applyTemplate(key) {
  template.value = key;
  const t = TEMPLATES[key];
  Object.assign(form, {
    title: t.title,
    goal: t.goal,
    daily_calories: t.daily_calories,
    protein_g: t.protein_g,
    carbs_g: t.carbs_g,
    fat_g: t.fat_g,
    meals: t.meals.map((meal) => ({ ...meal })),
  });
}

function addMeal() {
  form.meals.push({ time: '', name: '', items: '', calories: '' });
}

function numberOrNull(value) {
  return value === '' || value === null || value === undefined ? null : Number(value);
}

async function load() {
  loading.value = true;
  try {
    const data = await apiRequest(`/api/coach/members/${route.params.id}`);
    member.value = data.member;
    const plan = data.meal_plan;
    if (plan) {
      planId.value = plan.id;
      Object.assign(form, {
        title: plan.title,
        goal: plan.goal,
        daily_calories: plan.daily_calories ?? '',
        protein_g: plan.protein_g ?? '',
        carbs_g: plan.carbs_g ?? '',
        fat_g: plan.fat_g ?? '',
        start_date: plan.start_date || '',
        review_date: plan.review_date || '',
        meals: (plan.meals || []).map((meal) => ({ ...meal, calories: meal.calories ?? '' })),
        notes: plan.notes || '',
      });
    } else {
      applyTemplate('muscle_gain');
    }
  } catch (err) {
    loadError.value = errorMessage(err, 'Could not load this member.');
  } finally {
    loading.value = false;
  }
}

async function save() {
  saving.value = true;
  saveError.value = '';
  const payload = {
    title: form.title,
    goal: form.goal || null,
    daily_calories: numberOrNull(form.daily_calories),
    protein_g: numberOrNull(form.protein_g),
    carbs_g: numberOrNull(form.carbs_g),
    fat_g: numberOrNull(form.fat_g),
    start_date: form.start_date || null,
    review_date: form.review_date || null,
    meals: form.meals.filter((meal) => meal.name).map((meal) => ({ ...meal, calories: numberOrNull(meal.calories) })),
    notes: form.notes || null,
  };
  try {
    if (planId.value) {
      await apiRequest(`/api/coach/meal-plans/${planId.value}`, { method: 'put', data: payload });
    } else {
      await apiRequest(`/api/coach/members/${route.params.id}/meal-plans`, { method: 'post', data: payload });
    }
    router.push(`/members/${route.params.id}`);
  } catch (err) {
    saveError.value = errorMessage(err, 'Could not save the meal plan.');
  } finally {
    saving.value = false;
  }
}

async function endPlan() {
  saving.value = true;
  saveError.value = '';
  try {
    await apiRequest(`/api/coach/meal-plans/${planId.value}`, { method: 'delete' });
    router.push(`/members/${route.params.id}`);
  } catch (err) {
    saveError.value = errorMessage(err, 'Could not end the meal plan.');
  } finally {
    saving.value = false;
  }
}

onMounted(load);
</script>
