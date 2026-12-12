<template>
  <div>
    <PageHeader title="Reports" subtitle="Pick a report. Each opens with today's numbers." search />
    <div class="v2-page">
      <div v-if="items.length" class="v2-cols3">
        <RouterLink
          v-for="item in items"
          :key="item.to"
          :to="item.to"
          class="v2-card v2-link-card"
        >
          <LeadIcon :icon="item.icon" :tone="item.tone || 'nu'" />
          <span style="min-width: 0">
            <b>{{ item.label }}</b>
            <small>{{ item.note }}</small>
          </span>
        </RouterLink>
      </div>
      <p v-else class="v2-empty">
        Your role has no reports.
      </p>
    </div>
  </div>
</template>

<script setup>
// Reports hub, laid out as the design's Admin-Reports screen: one card per
// report in three columns. Each report is the current app's screen at the
// same path, shown with the same permission check as its menu.
import { computed } from 'vue';
import { Activity, BarChart3, FileClock, LineChart, Package, PieChart, TrendingUp, UserSearch, Users } from 'lucide-vue-next';
import { useAppContext } from '../../../spa/composables/useAppContext';
import LeadIcon from '../../common/components/LeadIcon.vue';
import PageHeader from '../../common/components/PageHeader.vue';

const ctx = useAppContext();

const groups = computed(() => {
  const p = ctx.permissions || {};
  const item = (show, label, note, to, icon, tone = '') => (show ? { label, note, to, icon, tone } : null);
  return [
    {
      label: 'Money',
      items: [
        item(p.reportsDailySummary, 'Daily summary', 'Close a day and count the cash', '/reports/daily-summary', FileClock, 'warn'),
        item(p.reportsDailySummary, 'Past daily summaries', 'Every closed day', '/reports/daily-summary/history', FileClock),
        item(p.reportsRealProfit, 'Real profit', 'Income less every cost, by month', '/reports/real-profit', TrendingUp, 'ok'),
        item(p.stats, 'Sales and cash flow', 'What sells, and when', '/stats', LineChart, 'info'),
      ].filter(Boolean),
    },
    {
      label: 'Members',
      items: [
        item(p.reportsMemberAnalysis, 'Member analysis', 'Joins, renewals and drop-offs', '/reports/member-analysis', UserSearch, 'new'),
        item(p.reportsStatistics, 'Statistics', 'Members, visits and payments over time', '/reports', BarChart3, 'new'),
        item(p.reportsCustomers, 'Customers', 'Who buys and how much', '/reports/customers', Users, 'new'),
        item(p.activity, 'Activity log', 'Who changed what', '/activity', Activity),
      ].filter(Boolean),
    },
    {
      label: 'Stock',
      items: [
        item(p.reportsProducts, 'Products', 'Sales and stock by product', '/reports/products', Package, 'info'),
        item(p.inventoryAudit, 'Stock audit', 'Every stock change', '/inventory/audit', PieChart, 'info'),
      ].filter(Boolean),
    },
  ];
});

const items = computed(() => groups.value.flatMap((group) => group.items));
</script>
