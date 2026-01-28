import { defineBoot } from '#q-app/wrappers'
import { useAuthStore } from 'stores/auth-store'

export default defineBoot(async () => {
  const authStore = useAuthStore()
  
  // Restaurar autenticação ao iniciar a aplicação
  if (typeof window !== 'undefined') {
    // Verificar se há token salvo
    const savedToken = localStorage.getItem('auth_token')
    if (savedToken) {
      authStore.token = savedToken
      // Tentar buscar dados do usuário para verificar se a sessão ainda é válida
      try {
        await authStore.fetchUser()
      } catch (error) {
        // Se falhar, limpar o token inválido
        console.warn('Sessão inválida, limpando autenticação:', error)
        localStorage.removeItem('auth_token')
        authStore.token = null
        authStore.isAuthenticated = false
        authStore.user = null
      }
    }
  }
})
