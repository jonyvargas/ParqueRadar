import { defineStore, acceptHMRUpdate } from 'pinia'
import { api } from 'boot/axios'

export const useApiStore = defineStore('api', {
  state: () => ({
    apis: [],
    currentApi: null,
    loading: false,
    pagination: {
      page: 1,
      perPage: 15,
      total: 0,
      lastPage: 1,
    },
  }),

  getters: {
    hasApis: (state) => state.apis.length > 0,
  },

  actions: {
    async fetchApis(params = {}) {
      this.loading = true
      try {
        const response = await api.get('/apis', { params })
        this.apis = response.data.data
        this.pagination = {
          page: response.data.current_page,
          perPage: response.data.per_page,
          total: response.data.total,
          lastPage: response.data.last_page,
        }
        return { success: true, data: response.data }
      } catch (error) {
        console.error('Erro ao buscar APIs:', error)
        return {
          success: false,
          message: error.response?.data?.message || 'Erro ao buscar APIs',
        }
      } finally {
        this.loading = false
      }
    },

    async fetchApi(id) {
      this.loading = true
      try {
        const response = await api.get(`/apis/${id}`)
        this.currentApi = response.data
        return { success: true, api: response.data }
      } catch (error) {
        console.error('Erro ao buscar API:', error)
        return {
          success: false,
          message: error.response?.data?.message || 'Erro ao buscar API',
        }
      } finally {
        this.loading = false
      }
    },

    async createApi(apiData) {
      this.loading = true
      try {
        const response = await api.post('/apis', apiData)
        this.apis.unshift(response.data.api)
        return { success: true, api: response.data.api }
      } catch (error) {
        console.error('Erro ao criar API:', error)
        return {
          success: false,
          message:
            error.response?.data?.message ||
            error.response?.data?.errors ||
            'Erro ao criar API',
        }
      } finally {
        this.loading = false
      }
    },

    async updateApi(id, apiData) {
      this.loading = true
      try {
        const response = await api.put(`/apis/${id}`, apiData)
        const index = this.apis.findIndex((a) => a.id === id)
        if (index !== -1) {
          this.apis[index] = response.data.api
        }
        if (this.currentApi?.id === id) {
          this.currentApi = response.data.api
        }
        return { success: true, api: response.data.api }
      } catch (error) {
        console.error('Erro ao atualizar API:', error)
        return {
          success: false,
          message:
            error.response?.data?.message ||
            error.response?.data?.errors ||
            'Erro ao atualizar API',
        }
      } finally {
        this.loading = false
      }
    },

    async deleteApi(id) {
      this.loading = true
      try {
        await api.delete(`/apis/${id}`)
        this.apis = this.apis.filter((a) => a.id !== id)
        if (this.currentApi?.id === id) {
          this.currentApi = null
        }
        return { success: true }
      } catch (error) {
        console.error('Erro ao deletar API:', error)
        return {
          success: false,
          message: error.response?.data?.message || 'Erro ao deletar API',
        }
      } finally {
        this.loading = false
      }
    },

    clearCurrentApi() {
      this.currentApi = null
    },
  },
})

if (import.meta.hot) {
  import.meta.hot.accept(acceptHMRUpdate(useApiStore, import.meta.hot))
}
