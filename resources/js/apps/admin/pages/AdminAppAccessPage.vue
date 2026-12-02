<template>
  <div>
    <ScreenHero title="App access" subtitle="Who can sign in to which app. The full app (/#/) stays open to everyone as today.">
      <template #actions>
        <RouterLink v-if="p.roles" to="/roles" class="ra-btn on-hero">
          All permissions
        </RouterLink>
      </template>
    </ScreenHero>

    <div class="ra-body">
      <p v-if="loadError" class="ra-error">
        {{ loadError }}
      </p>

      <div class="ra-grid-3 ra-stack-sm" style="gap: 12px">
        <div v-for="app in apps" :key="app.key" class="ra-card">
          <div style="display: flex; align-items: center; gap: 8px">
            <span class="ra-app-dot" :style="{ background: COLORS[app.key] }" />
            <span class="ra-strong">{{ app.label }}</span>
            <span class="ra-chip" style="margin-left: auto">{{ app.path }}</span>
          </div>
          <div class="ra-stat-value">
            {{ app.people }} {{ app.people === 1 ? 'person' : 'people' }}
          </div>
          <div class="ra-stat-note">
            {{ app.description }}
          </div>
        </div>
      </div>

      <section class="ra-card" aria-labelledby="roles-title">
        <div class="ra-card-head">
          <div>
            <h2 id="roles-title" class="ra-card-title">
              Roles
            </h2>
            <p class="ra-card-sub">
              Turn an app on for a role. People with that role see it on the app switcher.
            </p>
          </div>
        </div>
        <div v-if="loading" class="ra-skeleton" style="height: 180px" />
        <div v-else style="overflow-x: auto">
          <table style="width: 100%; border-collapse: collapse; font-size: 14px; min-width: 520px">
            <thead>
              <tr class="ra-stat-label" style="text-align: left">
                <th style="padding: 10px 8px">
                  Role
                </th>
                <th style="padding: 10px 8px">
                  People
                </th>
                <th v-for="app in apps" :key="app.key" style="padding: 10px 8px; text-align: center">
                  {{ app.label }}
                </th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="role in roles" :key="role.id" style="border-top: 1px solid var(--ra-line)">
                <td style="padding: 12px 8px">
                  <div class="ra-strong">
                    {{ role.name }}
                  </div>
                  <div class="ra-sm ra-muted">
                    {{ roleNote(role) }}
                  </div>
                </td>
                <td class="ra-num" style="padding: 12px 8px">
                  {{ role.users_count }}
                </td>
                <template v-if="role.is_member_role">
                  <td :colspan="apps.length" class="ra-sm ra-muted" style="padding: 12px 8px; text-align: center">
                    Members sign in to /member with their phone
                  </td>
                </template>
                <td v-for="app in role.is_member_role ? [] : apps" :key="app.key" style="padding: 12px 8px; text-align: center">
                  <button
                    type="button"
                    role="switch"
                    class="ra-switch"
                    :class="{ 'is-on': role.apps[app.key] }"
                    :aria-checked="role.apps[app.key] ? 'true' : 'false'"
                    :aria-label="`${app.label} app for ${role.name}`"
                    :disabled="role.locked || !canEdit || busyKey === `${role.id}-${app.key}`"
                    @click="toggle(role, app.key)"
                  />
                </td>
              </tr>
            </tbody>
          </table>
          <p v-if="saveError" class="ra-error" style="margin-top: 12px">
            {{ saveError }}
          </p>
          <p v-if="!canEdit" class="ra-sm ra-muted" style="margin: 12px 0 0">
            You can see app access but not change it.
          </p>
        </div>
      </section>

      <section class="ra-card" aria-labelledby="coaches-title">
        <div class="ra-card-head">
          <div>
            <h2 id="coaches-title" class="ra-card-title">
              Coaches and their members
            </h2>
            <p class="ra-card-sub">
              Coaches take members on from the Coach app. Anyone with the Coach app counts as a coach.
            </p>
          </div>
        </div>
        <p v-if="!loading && !coaches.length" class="ra-empty">
          No coaches yet. Turn on the Coach app for your trainers' role.
        </p>
        <div v-for="coach in coaches" :key="coach.id" class="ra-list-item">
          <span class="ra-mini-avatar" style="background: #d1fae5; color: #065f46">{{ initials(coach.name) }}</span>
          <span class="ra-list-main">
            <span class="ra-list-title" style="display: block">{{ coach.name }}</span>
            <span class="ra-list-sub" style="display: block">{{ coach.role }}</span>
          </span>
          <span class="ra-chip" :class="coach.members_count ? 'ok' : ''">{{ coach.members_count }} members</span>
        </div>
      </section>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import { apiRequest } from '../../../spa/composables/useApiClient';
import { useAppContext } from '../../../spa/composables/useAppContext';
import ScreenHero from '../../shared/ScreenHero.vue';
import { errorMessage, initials } from '../../shared/format';

const COLORS = { staff: '#b91c1c', admin: '#4338ca', coach: '#047857' };

const ctx = useAppContext();
const p = computed(() => ctx.permissions || {});
const loading = ref(true);
const loadError = ref('');
const saveError = ref('');
const busyKey = ref('');
const apps = ref([]);
const roles = ref([]);
const coaches = ref([]);
const canEdit = ref(false);

function roleNote(role) {
  if (role.locked) return 'Has every app. Cannot be changed.';
  return role.description || '';
}

async function load() {
  loading.value = true;
  loadError.value = '';
  try {
    const response = await apiRequest('/api/admin/app-access');
    apps.value = response.apps || [];
    roles.value = response.roles || [];
    coaches.value = response.coaches || [];
    canEdit.value = Boolean(response.can_edit);
  } catch (error) {
    loadError.value = errorMessage(error, 'Could not load app access.');
  } finally {
    loading.value = false;
  }
}

async function toggle(role, appKey) {
  const enabled = !role.apps[appKey];
  busyKey.value = `${role.id}-${appKey}`;
  saveError.value = '';
  role.apps[appKey] = enabled;
  try {
    await apiRequest(`/api/admin/app-access/${role.id}`, { method: 'put', data: { app: appKey, enabled } });
    const fresh = await apiRequest('/api/admin/app-access');
    apps.value = fresh.apps || apps.value;
    coaches.value = fresh.coaches || coaches.value;
  } catch (error) {
    role.apps[appKey] = !enabled;
    saveError.value = errorMessage(error, 'Could not change app access.');
  } finally {
    busyKey.value = '';
  }
}

onMounted(load);
</script>
