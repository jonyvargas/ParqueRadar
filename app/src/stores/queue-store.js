import { defineStore, acceptHMRUpdate } from 'pinia'
import { api } from 'boot/axios'

export const useQueueStore = defineStore('queue', {
  state: () => ({
    currentQueue: null,
    loading: false,
  }),

  getters: {
    isInQueue: (state) => state.currentQueue !== null,
  },

  actions: {
    async checkQueue(entityId) {
      if (!entityId) return { success: false, in_queue: false }
      
      try {
        const response = await api.get('/queues/check', {
          params: { entity_id: entityId },
        })
        
        if (response.data.success) {
          this.currentQueue = response.data.data
          return {
            success: true,
            in_queue: response.data.in_queue,
            data: response.data.data,
          }
        }
        
        return { success: false, in_queue: false }
      } catch (error) {
        console.error('Erro ao verificar fila:', error)
        this.currentQueue = null
        return { success: false, in_queue: false }
      }
    },

    async enterQueue(entityId, entityName, waitTime) {
      this.loading = true
      try {
        const response = await api.post('/queues/enter', {
          entity_id: entityId,
          entity_name: entityName,
          wait_time: waitTime,
        })
        
        if (response.data.success) {
          this.currentQueue = response.data.data
          return {
            success: true,
            message: response.data.message,
            data: response.data.data,
          }
        }
        
        return {
          success: false,
          message: response.data.message || 'Erro ao entrar na fila',
        }
      } catch (error) {
        const message =
          error.response?.data?.message ||
          'Erro ao entrar na fila. Verifique se você está logado.'
        return { success: false, message }
      } finally {
        this.loading = false
      }
    },

    async abandonQueue(queueId) {
      this.loading = true
      try {
        const response = await api.post(`/queues/${queueId}/abandon`)
        
        if (response.data.success) {
          this.currentQueue = null
          return {
            success: true,
            message: response.data.message,
            data: response.data.data,
          }
        }
        
        return {
          success: false,
          message: response.data.message || 'Erro ao abandonar fila',
        }
      } catch (error) {
        const message =
          error.response?.data?.message || 'Erro ao abandonar fila'
        return { success: false, message }
      } finally {
        this.loading = false
      }
    },

    async enterAttraction(queueId) {
      this.loading = true
      try {
        const response = await api.post(`/queues/${queueId}/enter-attraction`)
        
        if (response.data.success) {
          this.currentQueue = null
          return {
            success: true,
            message: response.data.message,
            data: response.data.data,
          }
        }
        
        return {
          success: false,
          message: response.data.message || 'Erro ao registrar entrada na atração',
        }
      } catch (error) {
        const message =
          error.response?.data?.message || 'Erro ao registrar entrada na atração'
        return { success: false, message }
      } finally {
        this.loading = false
      }
    },

    clearQueue() {
      this.currentQueue = null
    },

    async getAllActiveQueues() {
      try {
        const response = await api.get('/queues/active')
        
        if (response.data.success) {
          // O backend retorna um objeto já mapeado por entity_id (keyBy)
          // Se vier como array, converter para objeto
          let queuesMap = {}
          if (response.data.data) {
            if (Array.isArray(response.data.data)) {
              // Se for array, converter para objeto
              response.data.data.forEach(queue => {
                queuesMap[queue.entity_id] = queue
              })
            } else {
              // Se já for objeto, usar diretamente
              queuesMap = response.data.data
            }
          }
          return {
            success: true,
            data: queuesMap,
          }
        }
        
        return { success: false, data: {} }
      } catch (error) {
        console.error('Erro ao buscar filas ativas:', error)
        return { success: false, data: {} }
      }
    },
  },
})

if (import.meta.hot) {
  import.meta.hot.accept(acceptHMRUpdate(useQueueStore, import.meta.hot))
}
