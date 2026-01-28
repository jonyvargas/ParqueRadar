<template>
  <div class="notification-bell">
    <q-btn
      flat
      dense
      round
      icon="notifications"
      aria-label="Notificações"
      @click="toggleMenu"
      class="q-mr-sm"
    >
      <q-badge
        v-if="notificationStore.hasUnread"
        :label="notificationStore.unreadCount > 99 ? '99+' : notificationStore.unreadCount"
        color="negative"
        floating
        rounded
      />
      <q-tooltip>Notificações</q-tooltip>
    </q-btn>

    <q-menu
      v-model="showMenu"
      :offset="[0, 8]"
      fit
      style="min-width: 350px; max-width: 450px"
      @show="loadNotifications"
    >
      <q-card>
        <q-card-section class="row items-center justify-between q-pb-sm">
          <div class="text-h6">Notificações</div>
          <div v-if="notificationStore.hasUnread" class="row q-gutter-xs">
            <q-btn
              flat
              dense
              size="sm"
              label="Marcar todas como lidas"
              color="primary"
              @click="markAllAsRead"
              :loading="markingAll"
            />
          </div>
        </q-card-section>

        <q-separator />

        <q-card-section style="max-height: 500px" class="scroll">
          <div v-if="notificationStore.loading" class="text-center q-pa-lg">
            <q-spinner color="primary" size="3em" />
            <div class="text-body2 text-grey-7 q-mt-md">Carregando notificações...</div>
          </div>

          <div v-else-if="notificationStore.notifications.length === 0" class="text-center q-pa-lg">
            <q-icon name="notifications_off" size="48px" color="grey-5" />
            <div class="text-body2 text-grey-7 q-mt-md">Nenhuma notificação</div>
          </div>

          <q-list v-else separator>
            <q-item
              v-for="notification in notificationStore.notifications"
              :key="notification.id"
              :class="{ 'bg-blue-1': !notification.read }"
              clickable
              @click="handleNotificationClick(notification)"
            >
              <q-item-section avatar>
                <q-avatar
                  :color="getTypeColor(notification.type)"
                  text-color="white"
                  :icon="notification.icon || getTypeIcon(notification.type)"
                  size="40px"
                />
              </q-item-section>

              <q-item-section>
                <q-item-label :class="{ 'text-weight-bold': !notification.read }">
                  {{ notification.title }}
                </q-item-label>
                <q-item-label caption lines="2">
                  {{ notification.message }}
                </q-item-label>
                <q-item-label caption class="q-mt-xs">
                  {{ formatDate(notification.created_at) }}
                </q-item-label>
              </q-item-section>

              <q-item-section side>
                <div class="column q-gutter-xs">
                  <q-btn
                    flat
                    dense
                    round
                    size="sm"
                    :icon="notification.read ? 'visibility' : 'fiber_manual_record'"
                    :color="notification.read ? 'grey' : 'primary'"
                    @click.stop="toggleRead(notification)"
                  >
                    <q-tooltip v-if="!notification.read">Marcar como lida</q-tooltip>
                    <q-tooltip v-else>Marcar como não lida</q-tooltip>
                  </q-btn>
                  <q-btn
                    flat
                    dense
                    round
                    size="sm"
                    icon="delete"
                    color="negative"
                    @click.stop="deleteNotification(notification)"
                  >
                    <q-tooltip>Excluir</q-tooltip>
                  </q-btn>
                </div>
              </q-item-section>
            </q-item>
          </q-list>
        </q-card-section>

        <q-separator />

        <q-card-actions v-if="notificationStore.notifications.length > 0" align="right">
          <q-btn
            flat
            label="Ver todas"
            color="primary"
            @click="viewAllNotifications"
          />
        </q-card-actions>
      </q-card>
    </q-menu>
  </div>
</template>

<script setup>
import { ref, onMounted, onUnmounted } from 'vue'
import { useRouter } from 'vue-router'
import { useQuasar } from 'quasar'
import { useNotificationStore } from 'stores/notification-store'

const router = useRouter()
const $q = useQuasar()
const notificationStore = useNotificationStore()

const showMenu = ref(false)
const markingAll = ref(false)
let refreshInterval = null

const loadNotifications = async () => {
  await notificationStore.fetchNotifications({ per_page: 10 })
  await notificationStore.fetchUnreadCount()
}

const toggleMenu = () => {
  showMenu.value = !showMenu.value
}

const toggleRead = async (notification) => {
  if (!notification.read) {
    await notificationStore.markAsRead(notification.id)
  } else {
    // Implementar marcar como não lida se necessário
    $q.notify({
      type: 'info',
      message: 'Funcionalidade de marcar como não lida será implementada',
    })
  }
}

const markAllAsRead = async () => {
  markingAll.value = true
  try {
    const result = await notificationStore.markAllAsRead()
    if (result.success) {
      $q.notify({
        type: 'positive',
        message: `${result.count} notificação(ões) marcada(s) como lida(s)`,
        position: 'top',
      })
    }
  } finally {
    markingAll.value = false
  }
}

const deleteNotification = async (notification) => {
  $q.dialog({
    title: 'Confirmar',
    message: 'Deseja realmente excluir esta notificação?',
    cancel: true,
    persistent: true,
  }).onOk(async () => {
    const result = await notificationStore.deleteNotification(notification.id)
    if (result.success) {
      $q.notify({
        type: 'positive',
        message: 'Notificação excluída com sucesso',
        position: 'top',
      })
    }
  })
}

const handleNotificationClick = async (notification) => {
  // Marcar como lida ao clicar
  if (!notification.read) {
    await notificationStore.markAsRead(notification.id)
  }

  // Redirecionar se houver action_url
  if (notification.action_url) {
    router.push(notification.action_url)
    showMenu.value = false
  } else if (notification.type === 'error' && notification.data?.falha_id) {
    // Se for uma notificação de erro com falha_id, redirecionar para a página de falhas
    router.push(`/dashboard/falhas`)
    showMenu.value = false
  }
}

const viewAllNotifications = () => {
  // Redirecionar para página de todas as notificações (implementar se necessário)
  $q.notify({
    type: 'info',
    message: 'Página de todas as notificações será implementada',
  })
  showMenu.value = false
}

const getTypeColor = (type) => {
  const colors = {
    info: 'primary',
    success: 'positive',
    warning: 'warning',
    error: 'negative',
  }
  return colors[type] || 'grey'
}

const getTypeIcon = (type) => {
  const icons = {
    info: 'info',
    success: 'check_circle',
    warning: 'warning',
    error: 'error',
  }
  return icons[type] || 'notifications'
}

const formatDate = (dateString) => {
  if (!dateString) return ''
  const date = new Date(dateString)
  const now = new Date()
  const diff = now - date
  const minutes = Math.floor(diff / 60000)
  const hours = Math.floor(diff / 3600000)
  const days = Math.floor(diff / 86400000)

  if (minutes < 1) return 'Agora'
  if (minutes < 60) return `${minutes} min atrás`
  if (hours < 24) return `${hours}h atrás`
  if (days < 7) return `${days} dia(s) atrás`
  return date.toLocaleDateString('pt-BR', {
    day: '2-digit',
    month: '2-digit',
    year: 'numeric',
  })
}

// Atualizar contador periodicamente
const startRefreshInterval = () => {
  refreshInterval = setInterval(async () => {
    await notificationStore.fetchUnreadCount()
  }, 30000) // Atualizar a cada 30 segundos
}

const stopRefreshInterval = () => {
  if (refreshInterval) {
    clearInterval(refreshInterval)
    refreshInterval = null
  }
}

onMounted(async () => {
  await notificationStore.fetchUnreadCount()
  startRefreshInterval()
})

onUnmounted(() => {
  stopRefreshInterval()
})
</script>

<style scoped>
.notification-bell {
  position: relative;
}
</style>
