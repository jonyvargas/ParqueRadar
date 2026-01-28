import { defineStore, acceptHMRUpdate } from 'pinia'
import { api } from 'boot/axios'

export const useUserStore = defineStore('user', {
  state: () => ({
    users: [],
    currentUser: null,
    loading: false,
    pagination: {
      page: 1,
      perPage: 15,
      total: 0,
      lastPage: 1,
    },
  }),

  getters: {
    hasUsers: (state) => state.users.length > 0,
  },

  actions: {
    async fetchUsers(params = {}) {
      this.loading = true
      try {
        const response = await api.get('/users', { params })
        this.users = response.data.data
        this.pagination = {
          page: response.data.current_page,
          perPage: response.data.per_page,
          total: response.data.total,
          lastPage: response.data.last_page,
        }
        return { success: true, data: response.data }
      } catch (error) {
        console.error('Erro ao buscar usuários:', error)
        return {
          success: false,
          message: error.response?.data?.message || 'Erro ao buscar usuários',
        }
      } finally {
        this.loading = false
      }
    },

    async fetchUser(id) {
      this.loading = true
      try {
        const response = await api.get(`/users/${id}`)
        this.currentUser = response.data
        return { success: true, user: response.data }
      } catch (error) {
        console.error('Erro ao buscar usuário:', error)
        return {
          success: false,
          message: error.response?.data?.message || 'Erro ao buscar usuário',
        }
      } finally {
        this.loading = false
      }
    },

    async createUser(userData) {
      this.loading = true
      try {
        const response = await api.post('/users', userData)
        // Adicionar à lista
        this.users.unshift(response.data.user)
        return { success: true, user: response.data.user }
      } catch (error) {
        console.error('Erro ao criar usuário:', error)
        return {
          success: false,
          message:
            error.response?.data?.message ||
            error.response?.data?.errors ||
            'Erro ao criar usuário',
        }
      } finally {
        this.loading = false
      }
    },

    async updateUser(id, userData) {
      this.loading = true
      try {
        const response = await api.put(`/users/${id}`, userData)
        // Atualizar na lista
        const index = this.users.findIndex((u) => u.id === id)
        if (index !== -1) {
          this.users[index] = response.data.user
        }
        // Se for o usuário atual, atualizar também
        if (this.currentUser?.id === id) {
          this.currentUser = response.data.user
        }
        return { success: true, user: response.data.user }
      } catch (error) {
        console.error('Erro ao atualizar usuário:', error)
        return {
          success: false,
          message:
            error.response?.data?.message ||
            error.response?.data?.errors ||
            'Erro ao atualizar usuário',
        }
      } finally {
        this.loading = false
      }
    },

    async deleteUser(id) {
      this.loading = true
      try {
        await api.delete(`/users/${id}`)
        // Remover da lista
        this.users = this.users.filter((u) => u.id !== id)
        // Se for o usuário atual, limpar
        if (this.currentUser?.id === id) {
          this.currentUser = null
        }
        return { success: true }
      } catch (error) {
        console.error('Erro ao deletar usuário:', error)
        return {
          success: false,
          message: error.response?.data?.message || 'Erro ao deletar usuário',
        }
      } finally {
        this.loading = false
      }
    },

    clearCurrentUser() {
      this.currentUser = null
    },
  },
})

if (import.meta.hot) {
  import.meta.hot.accept(acceptHMRUpdate(useUserStore, import.meta.hot))
}

