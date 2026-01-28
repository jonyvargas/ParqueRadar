import { defineRouter } from '#q-app/wrappers'
import {
  createRouter,
  createMemoryHistory,
  createWebHistory,
  createWebHashHistory,
} from 'vue-router'
import routes from './routes'
import { useAuthStore } from 'stores/auth-store'

/*
 * If not building with SSR mode, you can
 * directly export the Router instantiation;
 *
 * The function below can be async too; either use
 * async/await or return a Promise which resolves
 * with the Router instance.
 */

export default defineRouter(function (/* { store, ssrContext } */) {
  const createHistory = process.env.SERVER
    ? createMemoryHistory
    : process.env.VUE_ROUTER_MODE === 'history'
      ? createWebHistory
      : createWebHashHistory

  const Router = createRouter({
    scrollBehavior: () => ({ left: 0, top: 0 }),
    routes,

    // Leave this as is and make changes in quasar.conf.js instead!
    // quasar.conf.js -> build -> vueRouterMode
    // quasar.conf.js -> build -> publicPath
    history: createHistory(process.env.VUE_ROUTER_BASE),
  })

  // Função auxiliar para verificar permissões do perfil
  function verificarPermissaoPerfil(user, rota) {
    // Administradores sempre podem acessar todas as páginas públicas
    if (user.is_admin) {
      return true
    }

    // Se não tem perfil, permitir apenas páginas básicas
    if (!user.perfil) {
      const paginasBasicas = ['/', '/destinos', '/atracoes', '/tempos', '/favoritos', '/planejamento']
      // Verificar se a rota começa com alguma das páginas básicas (para rotas com parâmetros)
      return paginasBasicas.some(pagina => rota === pagina || rota.startsWith(pagina + '/'))
    }

    // Verificar se o perfil permite acesso
    const paginasPermitidas = user.perfil.paginas_permitidas || []
    
    // Verificar correspondência exata ou se a rota começa com alguma página permitida
    return paginasPermitidas.some(pagina => {
      if (rota === pagina) return true
      // Para rotas com parâmetros, verificar se começa com a página permitida
      if (rota.startsWith(pagina + '/')) return true
      return false
    })
  }

  // Navigation guard para proteger rotas
  Router.beforeEach((to, from, next) => {
    const authStore = useAuthStore()

    // Páginas públicas que não requerem autenticação
    const paginasPublicasSemAuth = ['/login', '/register']
    if (paginasPublicasSemAuth.includes(to.path)) {
      // Se já estiver autenticado e tentar acessar login/register
      if (authStore.isAuthenticated) {
        if (authStore.user?.is_admin) {
          next('/dashboard')
        } else {
          next('/')
        }
      } else {
        next()
      }
      return
    }

    // Se a rota requer autenticação (dashboard)
    if (to.matched.some((record) => record.meta.requiresAuth)) {
      // Se não estiver autenticado, redirecionar para login
      if (!authStore.isAuthenticated) {
        next({ path: '/login', query: { redirect: to.fullPath } })
      } else {
        // Se a rota requer admin, verificar se o usuário é admin
        if (to.matched.some((record) => record.meta.requiresAdmin)) {
          if (!authStore.user?.is_admin) {
            next({ path: '/', query: { error: 'Acesso negado. Apenas administradores podem acessar a área de administração.' } })
          } else {
            next()
          }
        } else {
          next()
        }
      }
    } else {
      // Rotas públicas - verificar permissões baseadas no perfil se autenticado
      if (authStore.isAuthenticated && authStore.user) {
        const user = authStore.user
        
        // Verificar permissões do perfil
        const podeAcessar = verificarPermissaoPerfil(user, to.path)
        
        if (!podeAcessar) {
          next({ path: '/', query: { error: 'Acesso negado. Você não tem permissão para acessar esta página.' } })
        } else {
          // Se for admin e acessar a landing page, redirecionar para dashboard
          if (to.path === '/' && user.is_admin) {
            next('/dashboard')
          } else {
            next()
          }
        }
      } else {
        // Não autenticado - permitir acesso a páginas públicas
        next()
      }
    }
  })

  return Router
})
