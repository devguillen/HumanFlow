import { createRouter, createWebHistory } from 'vue-router'
import NProgress from 'nprogress'
import { useAuthStore } from '@/stores/auth'

const router = createRouter({
  history: createWebHistory(),
  scrollBehavior: () => ({ top: 0 }),
  routes: [
    // Auth
    {
      path: '/login',
      name: 'login',
      component: () => import('@/views/auth/LoginView.vue'),
      meta: { public: true, title: 'Login' },
    },

    // App shell
    {
      path: '/',
      component: () => import('@/layouts/AppLayout.vue'),
      meta: { requiresAuth: true },
      children: [
        {
          path: '',
          redirect: '/dashboard',
        },
        {
          path: 'dashboard',
          name: 'dashboard',
          component: () => import('@/views/DashboardView.vue'),
          meta: { title: 'Dashboard', icon: 'ChartBarIcon' },
        },

        // Employees
        {
          path: 'employees',
          name: 'employees',
          component: () => import('@/views/employees/EmployeeListView.vue'),
          meta: { title: 'Funcionários', permission: 'employees.view' },
        },
        {
          path: 'employees/new',
          name: 'employees.create',
          component: () => import('@/views/employees/EmployeeFormView.vue'),
          meta: { title: 'Novo Funcionário', permission: 'employees.create' },
        },
        {
          path: 'employees/:uuid',
          name: 'employees.show',
          component: () => import('@/views/employees/EmployeeDetailView.vue'),
          meta: { title: 'Funcionário', permission: 'employees.view' },
        },
        {
          path: 'employees/:uuid/edit',
          name: 'employees.edit',
          component: () => import('@/views/employees/EmployeeFormView.vue'),
          meta: { title: 'Editar Funcionário', permission: 'employees.update' },
        },
        {
          path: 'employees/org-chart',
          name: 'employees.orgchart',
          component: () => import('@/views/employees/OrgChartView.vue'),
          meta: { title: 'Organograma' },
        },

        // Departments
        {
          path: 'departments',
          name: 'departments',
          component: () => import('@/views/departments/DepartmentListView.vue'),
          meta: { title: 'Departamentos', permission: 'departments.view' },
        },

        // Positions
        {
          path: 'positions',
          name: 'positions',
          component: () => import('@/views/positions/PositionListView.vue'),
          meta: { title: 'Cargos', permission: 'positions.view' },
        },

        // Vacations
        {
          path: 'vacations',
          name: 'vacations',
          component: () => import('@/views/vacations/VacationListView.vue'),
          meta: { title: 'Férias', permission: 'vacations.view' },
        },
        {
          path: 'vacations/calendar',
          name: 'vacations.calendar',
          component: () => import('@/views/vacations/VacationCalendarView.vue'),
          meta: { title: 'Calendário de Férias' },
        },
        {
          path: 'vacations/:uuid',
          name: 'vacations.show',
          component: () => import('@/views/vacations/VacationDetailView.vue'),
          meta: { title: 'Detalhes das Férias' },
        },

        // Evaluations
        {
          path: 'evaluations',
          name: 'evaluations',
          component: () => import('@/views/evaluations/EvaluationListView.vue'),
          meta: { title: 'Avaliações', permission: 'evaluations.view' },
        },
        {
          path: 'evaluations/cycles',
          name: 'evaluations.cycles',
          component: () => import('@/views/evaluations/EvaluationCycleView.vue'),
          meta: { title: 'Ciclos de Avaliação' },
        },

        // Documents
        {
          path: 'documents',
          name: 'documents',
          component: () => import('@/views/documents/DocumentListView.vue'),
          meta: { title: 'Documentos', permission: 'documents.view' },
        },

        // Reports
        {
          path: 'reports',
          name: 'reports',
          component: () => import('@/views/reports/ReportsView.vue'),
          meta: { title: 'Relatórios', permission: 'reports.view' },
        },

        // Audit
        {
          path: 'audit',
          name: 'audit',
          component: () => import('@/views/audit/AuditView.vue'),
          meta: { title: 'Auditoria', permission: 'audit.view' },
        },

        // Settings
        {
          path: 'settings',
          name: 'settings',
          component: () => import('@/views/settings/SettingsView.vue'),
          meta: { title: 'Configurações' },
        },

        // Profile
        {
          path: 'profile',
          name: 'profile',
          component: () => import('@/views/ProfileView.vue'),
          meta: { title: 'Meu Perfil' },
        },
      ],
    },

    // 404
    {
      path: '/:pathMatch(.*)*',
      name: 'not-found',
      component: () => import('@/views/NotFoundView.vue'),
    },
  ],
})

router.beforeEach(async (to, _from, next) => {
  NProgress.start()

  const auth = useAuthStore()

  if (to.meta.requiresAuth && !auth.isAuthenticated) {
    return next({ name: 'login', query: { redirect: to.fullPath } })
  }

  if (to.meta.public && auth.isAuthenticated) {
    return next({ name: 'dashboard' })
  }

  if (to.meta.permission && !auth.hasPermission(to.meta.permission as string)) {
    return next({ name: 'dashboard' })
  }

  if (to.meta.title) {
    document.title = `${to.meta.title} — HumanFlow`
  }

  next()
})

router.afterEach(() => {
  NProgress.done()
})

export default router
