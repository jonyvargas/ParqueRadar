const routes = [
  {
    path: '/',
    component: () => import('pages/IndexPage.vue'),
    meta: { requiresAuth: false },
  },
  {
    path: '/login',
    component: () => import('pages/LoginPage.vue'),
  },
  {
    path: '/register',
    component: () => import('pages/RegisterPage.vue'),
    meta: { requiresAuth: false },
  },
  {
    path: '/destinos',
    component: () => import('pages/DestinosPublicPage.vue'),
    meta: { requiresAuth: false },
  },
      {
        path: '/atracoes/:id', // Public attractions page for a destination
        component: () => import('pages/AtracoesPublicPage.vue'),
        meta: { requiresAuth: false },
      },
      {
        path: '/tempos/:id', // Public live times page for an attraction
        component: () => import('pages/TemposPage.vue'),
        meta: { requiresAuth: false },
      },
      {
        path: '/favoritos', // Public favorites page
        component: () => import('pages/FavoritosPage.vue'),
        meta: { requiresAuth: false },
      },
      {
        path: '/planejamento', // Planning page
        component: () => import('pages/PlanejamentoPage.vue'),
        meta: { requiresAuth: false },
      },
      {
        path: '/meus-planejamentos', // My plans page
        component: () => import('pages/MeusPlanejamentosPage.vue'),
        meta: { requiresAuth: true },
      },
      {
        path: '/dashboard',
    component: () => import('layouts/MainLayout.vue'),
    redirect: '/dashboard/planos',
    meta: { requiresAuth: true, requiresAdmin: true },
    children: [
      { path: 'users', component: () => import('pages/UsersPage.vue') },
      {
        path: 'users/create',
        component: () => import('pages/UserFormPage.vue'),
      },
      {
        path: 'users/:id/edit',
        component: () => import('pages/UserFormPage.vue'),
      },
      { path: 'destinos', component: () => import('pages/DestinosPage.vue') },
      {
        path: 'destinos/create',
        component: () => import('pages/DestinoFormPage.vue'),
      },
      {
        path: 'destinos/:id/edit',
        component: () => import('pages/DestinoFormPage.vue'),
      },
      { path: 'parques', component: () => import('pages/ParquesPage.vue') },
      {
        path: 'parques/create',
        component: () => import('pages/ParqueFormPage.vue'),
      },
      {
        path: 'parques/:id/edit',
        component: () => import('pages/ParqueFormPage.vue'),
      },
      { path: 'apis', component: () => import('pages/ApisPage.vue') },
      {
        path: 'apis/create',
        component: () => import('pages/ApiFormPage.vue'),
      },
      {
        path: 'apis/:id/edit',
        component: () => import('pages/ApiFormPage.vue'),
      },
      {
        path: 'monitoramentos',
        component: () => import('pages/MonitoramentosPage.vue'),
      },
      {
        path: 'monitoramentos/create',
        component: () => import('pages/MonitoramentoFormPage.vue'),
      },
      {
        path: 'monitoramentos/:id/edit',
        component: () => import('pages/MonitoramentoFormPage.vue'),
      },
      {
        path: 'whatsapp-api',
        component: () => import('pages/WhatsAppApiFormPage.vue'),
      },
      {
        path: 'cron-job',
        component: () => import('pages/CronJobPage.vue'),
      },
      {
        path: 'planos',
        component: () => import('pages/PlanosPage.vue'),
      },
      {
        path: 'admin/planos',
        component: () => import('pages/PlanosAdminPage.vue'),
        meta: { requiresAdmin: true },
      },
      {
        path: 'admin/planos/create',
        component: () => import('pages/PlanosAdminFormPage.vue'),
        meta: { requiresAdmin: true },
      },
      {
        path: 'admin/planos/:id/edit',
        component: () => import('pages/PlanosAdminFormPage.vue'),
        meta: { requiresAdmin: true },
      },
      {
        path: 'waitmagic',
        component: () => import('pages/WaitMagicPage.vue'),
      },
      {
        path: 'waitmagic/sessions/create',
        component: () => import('pages/WaitMagicSessionFormPage.vue'),
      },
      {
        path: 'waitmagic/sessions/:id',
        component: () => import('pages/WaitMagicSessionPage.vue'),
      },
      {
        path: 'admin/queues',
        component: () => import('pages/UserQueuesPage.vue'),
        meta: { requiresAdmin: true },
      },
      {
        path: 'admin/perfis',
        component: () => import('pages/PerfisPage.vue'),
        meta: { requiresAdmin: true },
      },
      {
        path: 'admin/perfis/create',
        component: () => import('pages/PerfilFormPage.vue'),
        meta: { requiresAdmin: true },
      },
      {
        path: 'admin/perfis/:id/edit',
        component: () => import('pages/PerfilFormPage.vue'),
        meta: { requiresAdmin: true },
      },
      { path: 'parceiros', component: () => import('pages/ParceirosPage.vue') },
      {
        path: 'parceiros/create',
        component: () => import('pages/ParceiroFormPage.vue'),
      },
      {
        path: 'parceiros/:id/edit',
        component: () => import('pages/ParceiroFormPage.vue'),
      },
      {
        path: 'falhas',
        component: () => import('pages/FalhasPage.vue'),
      },
      {
        path: 'falhas/:id',
        component: () => import('pages/FalhasPage.vue'),
      },
    ],
  },

  // Always leave this as last one,
  // but you can also remove it
  {
    path: '/:catchAll(.*)*',
    component: () => import('pages/ErrorNotFound.vue'),
  },
]

export default routes
