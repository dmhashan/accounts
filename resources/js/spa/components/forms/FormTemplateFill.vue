<template>
  <div class="space-y-4" :dir="dir">
    <div v-if="languages.length > 1" class="flex items-center gap-2">
      <span class="text-xs font-medium text-secondary-500 dark:text-secondary-400 shrink-0">Language:</span>
      <div class="flex flex-wrap gap-1.5">
        <button
          v-for="lang in languages"
          :key="lang.code"
          type="button"
          class="min-h-9 px-3 py-1 rounded-md text-xs font-medium border transition-colors"
          :class="language === lang.code
            ? 'bg-primary-600 border-primary-600 text-white'
            : 'border-secondary-300 dark:border-secondary-600 text-secondary-600 dark:text-secondary-300 hover:bg-secondary-100 dark:hover:bg-secondary-800'"
          @click="setLanguage(lang.code)"
        >
          {{ lang.label }}
        </button>
      </div>
    </div>
    <template v-for="field in fields" :key="field.id">
      <div v-if="field.type === 'heading'">
        <h3 class="text-base font-bold text-secondary-900 dark:text-white border-b border-secondary-200 dark:border-secondary-700 pb-1">
          {{ field.label }}
        </h3>
      </div>
      <div v-else-if="field.type === 'paragraph'">
        <pre class="text-sm text-secondary-500 dark:text-secondary-400 italic whitespace-pre-wrap font-sans">{{ field.label }}</pre>
      </div>
      <div v-else-if="field.type === 'checkbox'" class="flex items-start gap-2.5">
        <input
          :id="`ff-${field.id}`"
          v-model="answers[field.id]"
          type="checkbox"
          class="mt-0.5 h-5 w-5 rounded border-secondary-300 dark:border-secondary-600 text-primary-600 focus:ring-primary-500 shrink-0"
        />
        <label :for="`ff-${field.id}`" class="text-sm text-secondary-700 dark:text-secondary-300">{{ field.label }}<span v-if="field.required" class="text-red-500 ml-0.5">*</span></label>
      </div>
      <div v-else-if="field.type === 'radio'">
        <p class="text-sm font-medium text-secondary-700 dark:text-secondary-300 mb-2">
          {{ field.label }}<span v-if="field.required" class="text-red-500 ml-0.5">*</span>
        </p>
        <div class="space-y-1.5">
          <div v-for="opt in field.options" :key="opt" class="flex items-center gap-2">
            <input
              :id="`ff-${field.id}_${opt}`"
              v-model="answers[field.id]"
              type="radio"
              :name="`ff-${field.id}`"
              :value="opt"
              class="h-4 w-4 border-secondary-300 dark:border-secondary-600 text-primary-600 focus:ring-primary-500"
            />
            <label :for="`ff-${field.id}_${opt}`" class="text-sm text-secondary-700 dark:text-secondary-300">{{ opt }}</label>
          </div>
        </div>
      </div>
      <div v-else-if="field.type === 'select'">
        <label class="block text-sm font-medium text-secondary-700 dark:text-secondary-300 mb-1">{{ field.label }}<span v-if="field.required" class="text-red-500 ml-0.5">*</span></label>
        <select v-model="answers[field.id]" :class="inputClass">
          <option value="">
            {{ field.placeholder || 'Select…' }}
          </option>
          <option v-for="opt in field.options" :key="opt" :value="opt">
            {{ opt }}
          </option>
        </select>
      </div>
      <div v-else-if="field.type === 'textarea'">
        <label class="block text-sm font-medium text-secondary-700 dark:text-secondary-300 mb-1">{{ field.label }}<span v-if="field.required" class="text-red-500 ml-0.5">*</span></label>
        <textarea
          v-model="answers[field.id]"
          rows="3"
          :placeholder="field.placeholder || ''"
          :class="[inputClass, 'resize-none']"
        />
      </div>
      <div v-else-if="field.type === 'date'">
        <label class="block text-sm font-medium text-secondary-700 dark:text-secondary-300 mb-1">{{ field.label }}<span v-if="field.required" class="text-red-500 ml-0.5">*</span></label>
        <AppFormDateInput v-model="answers[field.id]" :input-class="inputClass" />
      </div>
      <div v-else-if="field.type === 'number'">
        <label class="block text-sm font-medium text-secondary-700 dark:text-secondary-300 mb-1">{{ field.label }}<span v-if="field.required" class="text-red-500 ml-0.5">*</span></label>
        <input
          v-model="answers[field.id]"
          type="number"
          :placeholder="field.placeholder || ''"
          :class="inputClass"
        />
      </div>
      <div v-else-if="field.type === 'signature'">
        <label class="block text-sm font-medium text-secondary-700 dark:text-secondary-300 mb-1">{{ field.label }}<span v-if="field.required" class="text-red-500 ml-0.5">*</span></label>
        <AppSignaturePad v-model="answers[field.id]" :height="160" />
      </div>
      <div v-else>
        <label class="block text-sm font-medium text-secondary-700 dark:text-secondary-300 mb-1">{{ field.label }}<span v-if="field.required" class="text-red-500 ml-0.5">*</span></label>
        <input
          v-model="answers[field.id]"
          type="text"
          :placeholder="field.placeholder || ''"
          :class="inputClass"
        />
      </div>
    </template>
  </div>
</template>

<script setup>
import { computed } from 'vue';
import AppSignaturePad from '../AppSignaturePad.vue';
import AppFormDateInput from './AppFormDateInput.vue';
import { FORM_LANGUAGES, RTL_LANGUAGES } from '../../utils/formTemplateFill';

/**
 * Renders a form template's fields in the chosen language. `responses` is a
 * reactive object keyed by field id that this component fills in place.
 */
const props = defineProps({
    template: { type: Object, required: true },
    responses: { type: Object, required: true },
    language: { type: String, default: 'en' },
});

const emit = defineEmits(['update:language']);

// The parent owns the answers object; fields write into it in place.
const answers = computed(() => props.responses);

const inputClass = 'w-full rounded-lg border border-secondary-300 dark:border-secondary-600 bg-white dark:bg-secondary-800 px-3 py-2 text-base sm:text-sm text-secondary-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-primary-500';

const dir = computed(() => (RTL_LANGUAGES.includes(props.language) ? 'rtl' : 'ltr'));

const languages = computed(() => {
    const trans = props.template?.translations ?? {};
    return FORM_LANGUAGES.filter(l => l.code === 'en' || trans[l.code]);
});

const fields = computed(() => {
    const trans = props.template?.translations?.[props.language]?.fields ?? {};
    return (props.template?.fields ?? []).map((field) => {
        const t = trans[field.id] ?? {};
        return { ...field, label: t.label ?? field.label, options: t.options ?? field.options };
    });
});

function setLanguage(code) {
    if (code === props.language) return;
    // Choice answers are language-specific text, so clear them on switch.
    for (const field of (props.template?.fields ?? [])) {
        if (field.type === 'radio' || field.type === 'select') {
            answers.value[field.id] = '';
        }
    }
    emit('update:language', code);
}
</script>
