// v2 coach app at /v2/coach. Copied from resources/js/apps/coach/main.js; the
// screens are v2 copies, and workouts are the current app's pages at the same paths.
import { ClipboardPlus, Dumbbell, House, Users, Utensils } from 'lucide-vue-next';
import { bootV2App } from '../common/boot';
import { legacyRoutes } from '../common/legacyPages';

const HomePage = () => import('./pages/CoachHomePage.vue');
const MembersPage = () => import('./pages/CoachMembersPage.vue');
const MemberPage = () => import('./pages/CoachMemberPage.vue');
const CheckInPage = () => import('./pages/CoachCheckInPage.vue');
const MealPlanPage = () => import('./pages/CoachMealPlanPage.vue');

bootV2App({
    key: 'coach',
    name: 'Coach',
    routes: [
        { path: '/', component: HomePage, meta: { title: 'Today', screen: true } },
        { path: '/members', component: MembersPage, meta: { title: 'Members', screen: true } },
        { path: '/meals', component: MembersPage, props: { meals: true }, meta: { title: 'Meals', screen: true } },
        { path: '/members/:id(\\d+)', component: MemberPage, meta: { title: 'Progress', screen: true } },
        { path: '/members/:id(\\d+)/check-in', component: CheckInPage, meta: { title: 'New check-in', screen: true } },
        { path: '/members/:id(\\d+)/meal-plan', component: MealPlanPage, meta: { title: 'Meal plan', screen: true } },
        ...legacyRoutes.workouts(),
    ],
    nav: (ctx) => {
        const p = ctx.permissions || {};
        return [
            // Tabs from the v2 design: Today, Members, Workouts, Meals.
            { label: 'Today', to: '/', icon: House },
            p.coachMembers && { label: 'Members', to: '/members', icon: Users, match: ['/members'] },
            p.workout && { label: 'Workouts', to: p.workoutPrograms ? '/workout' : '/workout/assignments', icon: Dumbbell, match: ['/workout'] },
            p.coachMembers && { label: 'Meals', to: '/meals', icon: Utensils, match: ['/meals'] },
        ].filter(Boolean);
    },
    quickActions: (ctx, router) => {
        const p = ctx.permissions || {};
        return [
            p.coachMembers && { id: 'check-in', label: 'New check-in', icon: ClipboardPlus, tone: 'ok', handler: () => router.push({ path: '/members', query: { pick: 'check-in' } }) },
            p.workoutAssignments && { id: 'assign', label: 'Assign a workout', icon: Dumbbell, tone: 'info', handler: () => router.push('/workout/assignments/new') },
        ].filter(Boolean);
    },
});
