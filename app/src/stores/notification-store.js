import { defineStore, acceptHMRUpdate } from 'pinia'
import { api } from 'boot/axios'

export const useNotificationStore = defineStore('notification', {
  state: () => ({
    notifications: [],
    unreadCount: 0,
    loading: false,
    pagination: {
      page: 1,
      perPage: 20,
      total: 0,
      lastPage: 1,
    },
  }),

  getters: {
    unreadNotifications: (state) => state.notifications.filter((n) => !n.read),
    hasUnread: (state) => state.unreadCount > 0,
  },

  actions: {
    async fetchNotifications(params = {}) {
      this.loading = true
      try {
        const response = await api.get('/notifications', { params })
        if (response.data.success) {
          this.notifications = response.data.data
          this.pagination = {
            page: response.data.pagination.current_page,
            perPage: response.data.pagination.per_page,
            total: response.data.pagination.total,
            lastPage: response.data.pagination.last_page,
          }
          return { success: true, data: response.data.data }
        }
        return { success: false, message: response.data.message || 'Erro ao buscar notificações' }
      } catch (error) {
        console.error('Erro ao buscar notificações:', error)
        return {
          success: false,
          message: error.response?.data?.message || 'Erro ao buscar notificações',
        }
      } finally {
        this.loading = false
      }
    },

    async fetchUnreadCount() {
      try {
        const response = await api.get('/notifications/unread-count')
        if (response.data.success) {
          this.unreadCount = response.data.count
          return { success: true, count: response.data.count }
        }
        return { success: false }
      } catch (error) {
        console.error('Erro ao buscar contador de não lidas:', error)
        return { success: false }
      }
    },

    async markAsRead(notificationId) {
      try {
        const response = await api.put(`/notifications/${notificationId}/read`)
        if (response.data.success) {
          const index = this.notifications.findIndex((n) => n.id === notificationId)
          if (index !== -1) {
            this.notifications[index] = response.data.data
          }
          // Atualizar contador
          if (this.unreadCount > 0) {
            this.unreadCount--
          }
          return { success: true }
        }
        return { success: false, message: response.data.message }
      } catch (error) {
        console.error('Erro ao marcar notificação como lida:', error)
        return {
          success: false,
          message: error.response?.data?.message || 'Erro ao marcar notificação como lida',
        }
      }
    },

    async markAllAsRead() {
      try {
        const response = await api.put('/notifications/mark-all-read')
        if (response.data.success) {
          // Atualizar todas as notificações
          this.notifications = this.notifications.map((n) => ({
            ...n,
            read: true,
            read_at: new Date().toISOString(),
          }))
          this.unreadCount = 0
          return { success: true, count: response.data.count }
        }
        return { success: false, message: response.data.message }
      } catch (error) {
        console.error('Erro ao marcar todas como lidas:', error)
        return {
          success: false,
          message: error.response?.data?.message || 'Erro ao marcar todas como lidas',
        }
      }
    },

    async deleteNotification(notificationId) {
      try {
        const response = await api.delete(`/notifications/${notificationId}`)
        if (response.data.success) {
          this.notifications = this.notifications.filter((n) => n.id !== notificationId)
          // Atualizar contador se necessário
          const deleted = this.notifications.find((n) => n.id === notificationId)
          if (deleted && !deleted.read && this.unreadCount > 0) {
            this.unreadCount--
          }
          return { success: true }
        }
        return { success: false, message: response.data.message }
      } catch (error) {
        console.error('Erro ao deletar notificação:', error)
        return {
          success: false,
          message: error.response?.data?.message || 'Erro ao deletar notificação',
        }
      }
    },

    // Método helper para criar notificação (usado pelo backend)
    addNotification(notification) {
      this.notifications.unshift(notification)
      if (!notification.read) {
        this.unreadCount++
      }
    },
  },
})

if (import.meta.hot) {
  import.meta.hot.accept(acceptHMRUpdate(useNotificationStore, import.meta.hot))
}
