<template>
  <div class="v2-table-wrap v2-dtable-wrap">
    <table class="v2-table v2-dtable" :aria-label="label || undefined">
      <thead>
        <tr>
          <th
            v-for="col in columns"
            :key="col.key"
            :class="headClass(col)"
            :style="col.width ? { width: col.width } : undefined"
            scope="col"
          >
            {{ col.label }}
          </th>
          <th v-if="hasEnd" class="v2-dtable-chev" scope="col">
            <span class="v2-sr-only">Open</span>
          </th>
        </tr>
      </thead>
      <tbody>
        <tr v-if="loading && !rows.length">
          <td :colspan="span">
            <div class="v2-skeleton" style="height: 120px" />
          </td>
        </tr>
        <tr v-else-if="!rows.length">
          <td :colspan="span" class="v2-empty">
            <slot name="empty">
              {{ empty }}
            </slot>
          </td>
        </tr>
        <tr
          v-for="(row, index) in rows"
          v-else
          :key="keyOf(row, index)"
          :class="{ 'is-link': Boolean(linkOf(row)) || Boolean(rowButton), 'is-open': Boolean(rowExpanded && rowExpanded(row)) }"
          @click="openRow($event, row)"
          @auxclick="openRow($event, row)"
        >
          <td
            v-for="(col, colIndex) in columns"
            :key="col.key"
            :class="cellClass(col)"
          >
            <RouterLink
              v-if="colIndex === 0 && linkOf(row)"
              :to="linkOf(row)"
              class="v2-row-link"
            >
              <slot :name="`cell-${col.key}`" :row="row" :index="index">
                {{ cellText(row, col) }}
              </slot>
            </RouterLink>
            <button
              v-else-if="colIndex === 0 && rowButton"
              type="button"
              class="v2-row-link"
              :aria-expanded="rowExpanded ? String(Boolean(rowExpanded(row))) : undefined"
              @click.stop="rowButton(row)"
            >
              <slot :name="`cell-${col.key}`" :row="row" :index="index">
                {{ cellText(row, col) }}
              </slot>
            </button>
            <slot
              v-else
              :name="`cell-${col.key}`"
              :row="row"
              :index="index"
            >
              {{ cellText(row, col) }}
            </slot>
          </td>
          <td v-if="hasEnd" class="v2-dtable-chev">
            <ChevronRight v-if="linkOf(row)" :size="16" aria-hidden="true" />
            <ChevronDown
              v-else-if="rowButton"
              :size="16"
              class="v2-dtable-caret"
              aria-hidden="true"
            />
          </td>
        </tr>
      </tbody>
    </table>
  </div>
</template>

<script setup>
// One table for every v2 list (phone, tablet and desktop).
//
// - Each column can step back on small screens: hide 'sm' hides it below 700px,
//   hide 'md' below 1024px. Phones keep the two or three columns that matter.
// - When rowLink returns a route, the whole row opens it: a click or tap anywhere
//   on the row, Ctrl or Cmd click and middle click for a new tab, and a real link in
//   the first cell for the keyboard and screen readers (Tab, then Enter).
// - Buttons and links inside other cells keep working and don't open the row.
//   The first cell sits inside the row link, so it must hold no buttons.
import { computed } from 'vue';
import { useRouter } from 'vue-router';
import { ChevronDown, ChevronRight } from 'lucide-vue-next';

const props = defineProps({
  // [{ key, label, hide: 'sm' | 'md', align: 'end', width, value: (row) => text, class }]
  columns: { type: Array, required: true },
  rows: { type: Array, default: () => [] },
  rowKey: { type: [String, Function], default: 'id' },
  rowLink: { type: Function, default: null },
  // Instead of a link: the whole row runs rowButton(row), for rows that open a
  // panel on the same page. rowExpanded(row) tells screen readers it is open.
  rowButton: { type: Function, default: null },
  rowExpanded: { type: Function, default: null },
  loading: { type: Boolean, default: false },
  empty: { type: String, default: 'Nothing to show yet.' },
  label: { type: String, default: '' },
});

const router = useRouter();

const hasEnd = computed(() => Boolean(props.rowLink || props.rowButton));
const span = computed(() => props.columns.length + (hasEnd.value ? 1 : 0));

function keyOf(row, index) {
  if (typeof props.rowKey === 'function') return props.rowKey(row, index);
  return row?.[props.rowKey] ?? index;
}

function linkOf(row) {
  return props.rowLink ? props.rowLink(row) || null : null;
}

function cellText(row, col) {
  const value = col.value ? col.value(row) : row?.[col.key];
  return value === null || value === undefined || value === '' ? '—' : value;
}

function hideClass(col) {
  if (col.hide === 'sm') return 'v2-hide-sm';
  if (col.hide === 'md') return 'v2-hide-md';
  return '';
}

function headClass(col) {
  return [hideClass(col), col.align === 'end' ? 'num' : ''];
}

function cellClass(col) {
  return [hideClass(col), col.align === 'end' ? 'num' : '', col.class || ''];
}

const INTERACTIVE = 'a, button, input, select, textarea, label, summary, [role="button"], [role="checkbox"], [role="switch"]';

function openRow(event, row) {
  const to = linkOf(row);
  if (!to && !props.rowButton) return;
  if (event.type === 'auxclick' && (event.button !== 1 || !to)) return;
  if (event.target instanceof Element && event.target.closest(INTERACTIVE)) return;
  // Leave text that someone is selecting alone.
  if (window.getSelection?.()?.toString()) return;
  if (!to) {
    props.rowButton(row);
    return;
  }
  const newTab = event.button === 1 || event.metaKey || event.ctrlKey;
  if (newTab) {
    window.open(router.resolve(to).href, '_blank', 'noopener');
    return;
  }
  router.push(to);
}
</script>
