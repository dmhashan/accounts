<template>
  <div class="v2-page">
    <PageHeader title="More" subtitle="Everything else the front desk does" />

    <template v-for="group in groups" :key="group.label">
      <section v-if="group.items.length" :aria-label="group.label">
        <div class="v2-section-label" style="margin-top: 0">
          {{ group.label }}
        </div>
        <div class="v2-tiles">
          <RouterLink
            v-for="item in group.items"
            :key="item.to"
            :to="item.to"
            class="v2-tile"
          >
            <span class="v2-action-icon" :class="item.tone"><component :is="item.icon" :size="20" aria-hidden="true" /></span>
            <span>
              <span class="v2-tile-title" style="display: block">{{ item.label }}</span>
              <span class="v2-tile-sub" style="display: block">{{ item.note }}</span>
            </span>
          </RouterLink>
        </div>
      </section>
    </template>

    <p class="v2-sm v2-muted">
      The door buttons and the calculator are under the + button. Switch app, dark mode and sign out are under your initials at the top.
    </p>
  </div>
</template>

<script setup>
// Front desk "More" (v2 design: More). Links open the current app's screens at
// the same paths, so stock, sales history and daily summaries keep a home here.
import { computed } from 'vue';
import { Boxes, ClipboardCheck, ClipboardList, FileClock, LayoutDashboard, PackagePlus, ShoppingBag, Store, UserRoundPlus, Users } from 'lucide-vue-next';
import { useAppContext } from '../../../spa/composables/useAppContext';
import PageHeader from '../../common/components/PageHeader.vue';

const ctx = useAppContext();
const p = computed(() => ctx.permissions || {});

const groups = computed(() => [
  {
    label: 'Sales and stock',
    items: [
      (p.value.salesOutstanding || p.value.salesPaid || p.value.sales) && { label: 'Sales', note: 'Past sales and money still owed', to: '/sales', icon: ShoppingBag, tone: 'warn' },
      p.value.inventoryStock && { label: 'Stock', note: 'Stock in and stock entries', to: '/inventory/stock', icon: Boxes, tone: 'new' },
      p.value.inventoryStock && { label: 'Add stock', note: 'Record new stock', to: '/inventory/stock/new', icon: PackagePlus, tone: 'new' },
      p.value.inventoryDisplay && { label: 'Display', note: 'What is on the shelf', to: '/inventory/display', icon: Store, tone: 'ok' },
      p.value.inventoryProducts && { label: 'Products', note: 'Product list and prices', to: '/inventory', icon: ClipboardList, tone: 'info' },
      p.value.inventoryAudit && { label: 'Stock audit', note: 'Changes to stock, by who and when', to: '/inventory/audit', icon: ClipboardCheck, tone: 'info' },
    ].filter(Boolean),
  },
  {
    label: 'End of day',
    items: [
      p.value.reportsDailySummary && { label: 'Daily summary', note: 'Close the day and count the cash', to: '/reports/daily-summary', icon: FileClock, tone: 'bad' },
      p.value.reportsDailySummary && { label: 'Past summaries', note: 'Earlier days', to: '/reports/daily-summary/history', icon: FileClock },
    ].filter(Boolean),
  },
  {
    label: 'Members',
    items: [
      p.value.membersCreate && { label: 'New member', note: 'Add a member', to: '/members/new', icon: UserRoundPlus, tone: 'ok' },
      p.value.membersTemp && { label: 'Temporary members', note: 'Walk-ins and trial visits', to: '/members/temp', icon: Users },
      p.value.dashboard && { label: 'Classic dashboard', note: 'Opens the full app', to: '/dashboard', icon: LayoutDashboard },
    ].filter(Boolean),
  },
]);
</script>
