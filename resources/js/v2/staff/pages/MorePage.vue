<template>
  <div>
    <PageHeader title="More" />
    <div class="v2-page v2-stack" style="gap: 16px">
      <section class="v2-card" aria-label="You">
        <div class="v2-row" style="flex-wrap: nowrap; gap: 12px">
          <MemberAvatar :name="userName" :px="48" tone="ac" />
          <div style="min-width: 0">
            <b style="display: block; font-size: 16px">{{ userName }}</b>
            <small class="v2-muted">Front desk · {{ ctx.tenant?.name || 'Gym' }}</small>
          </div>
        </div>
      </section>

      <template v-for="group in groups" :key="group.label">
        <section v-if="group.items.length" class="v2-card flush" :aria-label="group.label">
          <h2 class="v2-group-title">
            {{ group.label }}
          </h2>
          <ListRow
            v-for="item in group.items"
            :key="item.to"
            :title="item.label"
            :sub="item.note"
            :to="item.to"
          >
            <template #lead>
              <LeadIcon :icon="item.icon" :tone="item.tone || 'nu'" />
            </template>
          </ListRow>
          <button
            v-if="group.tools"
            type="button"
            class="v2-list-item v2-row-btn"
            @click="openQuick"
          >
            <LeadIcon :icon="Calculator" tone="info" />
            <span class="v2-list-main">
              <span class="v2-list-title" style="display: block">Calculator and doors</span>
              <span class="v2-list-sub" style="display: block">Unlock the front door or work out a sum</span>
            </span>
            <ChevronRight :size="18" class="v2-list-chev" aria-hidden="true" />
          </button>
        </section>
      </template>

      <section class="v2-card flush" aria-label="Account">
        <h2 class="v2-group-title">
          Account
        </h2>
        <button type="button" class="v2-list-item v2-row-btn" @click="openAccount">
          <LeadIcon :icon="ArrowLeftRight" tone="nu" />
          <span class="v2-list-main">
            <span class="v2-list-title" style="display: block">Switch app, dark mode, sign out</span>
            <span class="v2-list-sub" style="display: block">Open another app or change how this one looks</span>
          </span>
          <ChevronRight :size="18" class="v2-list-chev" aria-hidden="true" />
        </button>
      </section>
    </div>
  </div>
</template>

<script setup>
// Front desk "More", laid out as the design's Staff-More screen. Links open the current app's screens at
// the same paths, so stock, sales history and daily summaries keep a home here.
import { computed, inject } from 'vue';
import { ArrowLeftRight, Calculator, ChevronRight, Boxes, ClipboardCheck, ClipboardList, FileClock, LayoutDashboard, PackagePlus, ShoppingBag, Store, UserRoundPlus, Users } from 'lucide-vue-next';
import { useAppContext } from '../../../spa/composables/useAppContext';
import LeadIcon from '../../common/components/LeadIcon.vue';
import ListRow from '../../common/components/ListRow.vue';
import MemberAvatar from '../../common/components/MemberAvatar.vue';
import PageHeader from '../../common/components/PageHeader.vue';

const ctx = useAppContext();
const p = computed(() => ctx.permissions || {});
const userName = computed(() => ctx.user?.name || 'Me');
const openQuick = inject('v2OpenQuick', () => {});
const openAccount = inject('v2OpenAccount', () => {});

const groups = computed(() => [
  {
    label: 'Front desk',
    tools: true,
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
      p.value.reportsDailySummary && { label: 'Close the day', note: 'Count the cash and close today', to: '/reports/daily-summary', icon: FileClock, tone: 'bad' },
      p.value.reportsDailySummary && { label: 'Daily summaries', note: 'Earlier days', to: '/reports/daily-summary/history', icon: FileClock },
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
