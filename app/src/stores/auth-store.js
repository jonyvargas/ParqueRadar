import { defineStore, acceptHMRUpdate } from 'pinia'
import { api, webApi } from 'boot/axios'

export const useAuthStore = defineStore('auth', {
  state: () => ({
    user: null,
    token: null,
    isAuthenticated: false,
    loading: false,
    csrfCookieObtained: false, // Flag para evitar chamadas duplicadas
  }),

  getters: {
    isLoggedIn: (state) => state.isAuthenticated && state.user !== null,
  },

  actions: {
    async getCsrfCookie() {
      // Evitar chamadas duplicadas se já foi obtido recentemente
      if (this.csrfCookieObtained) {
        return true
      }

      try {
        // A rota /sanctum/csrf-cookie está em web.php, não em api.php
        // Por isso usamos webApi que aponta para a base sem /api
        await webApi.get('/sanctum/csrf-cookie')
        this.csrfCookieObtained = true
        return true
      } catch (error) {
        console.error('Erro ao obter cookie CSRF:', error)
        this.csrfCookieObtained = false
        return false
      }
    },

    async login(credentials) {
      this.loading = true
      try {
        // Garantir que o cookie CSRF está disponível antes do login
        // getCsrfCookie verifica internamente se já foi obtido
        await this.getCsrfCookie()

        // Fazer login
        const response = await api.post('/login', credentials)

        if (response.data.user) {
          this.user = response.data.user
          this.token = response.data.token
          this.isAuthenticated = true

          // Salvar token no localStorage (opcional)
          if (this.token) {
            localStorage.setItem('auth_token', this.token)
          }

          return { success: true, data: response.data }
        }

        return { success: false, message: 'Erro ao fazer login' }
      } catch (error) {
        // Se for erro 419 (CSRF token mismatch), resetar flag para tentar novamente
        if (error.response?.status === 419) {
          this.csrfCookieObtained = false
        }

        const message =
          error.response?.data?.message ||
          error.response?.data?.email?.[0] ||
          'Erro ao fazer login. Verifique suas credenciais.'
        return { success: false, message }
      } finally {
        this.loading = false
      }
    },

    async register(payload) {
      this.loading = true
      try {
        await this.getCsrfCookie()

        const response = await api.post('/register', payload)

        // Se o backend retornou user e token, fazer login automático
        if (response.data.user && response.data.token) {
          this.user = response.data.user
          this.token = response.data.token
          this.isAuthenticated = true

          // Salvar token no localStorage
          if (this.token) {
            localStorage.setItem('auth_token', this.token)
          }
        }

        return {
          success: true,
          data: response.data,
          message: response.data?.message || 'Cadastro realizado com sucesso!',
        }
      } catch (error) {
        const message =
          error.response?.data?.message ||
          (error.response?.data && Object.values(error.response.data)[0]?.[0]) ||
          'Erro ao realizar cadastro.'

        return { success: false, message }
      } finally {
        this.loading = false
      }
    },

    async logout(router) {
      this.loading = true
      try {
        await api.post('/logout')
        this.user = null
        this.token = null
        this.isAuthenticated = false
        this.csrfCookieObtained = false // Resetar flag para obter novo cookie na próxima vez
        localStorage.removeItem('auth_token')

        if (router) {
          router.push('/login')
        }

        return { success: true }
      } catch (error) {
        console.error('Erro ao fazer logout:', error)
        // Mesmo com erro, limpar o estado local
        this.user = null
        this.token = null
        this.isAuthenticated = false
        this.csrfCookieObtained = false // Resetar flag
        localStorage.removeItem('auth_token')

        if (router) {
          router.push('/login')
        }

        return { success: false, message: 'Erro ao fazer logout' }
      } finally {
        this.loading = false
      }
    },

    async fetchUser() {
      try {
        const response = await api.get('/user')
        if (response.data.user) {
          this.user = response.data.user
          this.isAuthenticated = true
          return { success: true, user: response.data.user }
        }
        return { success: false }
      } catch {
        this.user = null
        this.isAuthenticated = false
        return { success: false }
      }
    },

    checkAuth() {
      // Verificar se há token salvo
      const savedToken = localStorage.getItem('auth_token')
      if (savedToken) {
        this.token = savedToken
        // Tentar buscar dados do usuário
        this.fetchUser()
      }
    },
  },
})

if (import.meta.hot) {
  import.meta.hot.accept(acceptHMRUpdate(useAuthStore, import.meta.hot))
}

