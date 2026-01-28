<template>
  <q-layout view="lHh Lpr lFf">
    <q-header elevated>
      <q-toolbar>
        <q-btn flat dense round icon="menu" aria-label="Menu" @click="toggleLeftDrawer" />

        <q-toolbar-title> Parque Radar </q-toolbar-title>

        <q-space />

        <!-- Controle de Execução Automática Global -->
        <div v-if="authStore.isAuthenticated" class="q-mr-md">
          <q-card flat class="q-pa-xs" style="min-width: 280px; background: transparent;">
            <div class="row items-center q-gutter-sm">
              <div class="col-auto">
                <q-badge
                  color="primary"
                  class="q-pa-xs"
                  style="font-size: 0.9em; font-weight: bold; min-width: auto;"
                >
                  Monitoramento de Atrações
                </q-badge>
              </div>
              <div class="col-auto row items-center q-gutter-xs">
                <q-toggle
                  :model-value="autoExecucaoStore.ativo"
                  @update:model-value="autoExecucaoStore.toggleAutoExecutar"
                  color="positive"
                  size="sm"
                  dense
                />
                <q-badge
                  color="positive"
                  class="q-pa-xs"
                  style="font-size: 0.9em; font-weight: bold; min-width: auto;"
                >
                  Execução Automática
                </q-badge>
              </div>
              <div v-if="autoExecucaoStore.ativo" class="col-auto row items-center q-gutter-xs">
                <span class="text-caption text-white">Intervalo:</span>
                <q-input
                  :model-value="autoExecucaoStore.intervalo"
                  @update:model-value="autoExecucaoStore.updateIntervalo"
                  type="number"
                  dense
                  outlined
                  style="width: 70px"
                  :min="10"
                  :max="3600"
                  class="bg-white"
                />
                <span class="text-caption text-white">seg</span>
              </div>
              <div v-if="autoExecucaoStore.ativo" class="col-auto row items-center q-gutter-xs">
                <q-badge
                  :color="autoExecucaoStore.countdown <= 10 ? 'negative' : 'primary'"
                  class="q-pa-xs"
                  style="font-size: 1em; font-weight: bold; min-width: 50px; text-align: center;"
                >
                  {{ autoExecucaoStore.formatCountdown }}
                </q-badge>
                <q-badge
                  v-if="autoExecucaoStore.executando && autoExecucaoStore.formatProgresso"
                  color="info"
                  class="q-pa-xs"
                  style="font-size: 1em; font-weight: bold; min-width: 60px; text-align: center;"
                >
                  <q-spinner
                    v-if="autoExecucaoStore.executando"
                    color="white"
                    size="12px"
                    class="q-mr-xs"
                  />
                  {{ autoExecucaoStore.formatProgresso }}
                </q-badge>
              </div>
            </div>
          </q-card>
        </div>

        <!-- Ícone de Notificações -->
        <NotificationBell v-if="authStore.isAuthenticated" />

        <!-- Barra de Informações do Usuário -->
        <div v-if="authStore.isAuthenticated && authStore.user" class="q-mr-md">
          <q-card flat class="q-pa-sm" style="background: rgba(255, 255, 255, 0.15); backdrop-filter: blur(10px);">
            <div class="row items-center q-gutter-md">
              <div class="row items-center q-gutter-xs">
                <q-icon name="person" color="white" size="18px" />
                <span class="text-white text-weight-medium">{{ authStore.user.name }}</span>
              </div>
              <q-separator vertical color="white" style="opacity: 0.3;" />
              <div class="row items-center q-gutter-xs">
                <q-icon name="schedule" color="white" size="18px" />
                <span class="text-white text-weight-medium">{{ currentDateTime }}</span>
              </div>
              <q-separator vertical color="white" style="opacity: 0.3;" />
              <q-btn
                flat
                dense
                icon="logout"
                label="Sair"
                color="white"
                text-color="white"
                aria-label="Sair"
                @click="handleLogout"
                size="sm"
                class="text-weight-medium"
              />
            </div>
          </q-card>
        </div>
      </q-toolbar>
    </q-header>

    <q-drawer v-model="leftDrawerOpen" show-if-above bordered>
      <q-list>
        <q-item-label header> Essential Links </q-item-label>

        <EssentialLink v-for="link in linksList" :key="link.title" v-bind="link" />
      </q-list>
    </q-drawer>

    <q-page-container>
      <router-view />
    </q-page-container>
  </q-layout>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { useRouter } from 'vue-router'
import { useQuasar } from 'quasar'
import EssentialLink from 'components/EssentialLink.vue'
import NotificationBell from 'components/NotificationBell.vue'
import { useAuthStore } from 'stores/auth-store'
import { useAutoExecucaoStore } from 'stores/auto-execucao-store'

const router = useRouter()
const $q = useQuasar()
const authStore = useAuthStore()
const autoExecucaoStore = useAutoExecucaoStore()

const linksList = computed(() => {
  const links = [
    {
      title: 'Home',
      caption: 'Página inicial',
      icon: 'home',
      link: '/',
    },
    {
      title: 'Usuários',
      caption: 'Gerenciar usuários',
      icon: 'people',
      link: '/dashboard/users',
    },
    {
      title: 'Destinos',
      caption: 'Gerenciar destinos',
      icon: 'place',
      link: '/dashboard/destinos',
    },
    {
      title: 'Parques / Atrações',
      caption: 'Gerenciar parques e atrações',
      icon: 'attractions',
      link: '/dashboard/parques',
    },
    {
      title: 'APIs',
      caption: 'Gerenciar APIs',
      icon: 'api',
      link: '/dashboard/apis',
    },
    {
      title: 'Parceiros',
      caption: 'Gerenciar parceiros',
      icon: 'handshake',
      link: '/dashboard/parceiros',
    },
    {
      title: 'Monitoração',
      caption: 'Monitorar atrações ao vivo',
      icon: 'monitor_heart',
      link: '/dashboard/monitoramentos',
    },
    {
      title: 'Falhas',
      caption: 'Visualizar falhas de monitoramento',
      icon: 'error',
      link: '/dashboard/falhas',
    },
    {
      title: 'WhatsApp API',
      caption: 'Configurar API WhatsApp',
      icon: 'chat',
      link: '/dashboard/whatsapp-api',
    },
    {
      title: 'Cron Job',
      caption: 'Monitorar tarefas agendadas',
      icon: 'schedule',
      link: '/dashboard/cron-job',
    },
    {
      title: 'Planos',
      caption: 'Visualizar e assinar planos',
      icon: 'card_membership',
      link: '/dashboard/planos',
    },
    {
      title: 'WaitMagic',
      caption: 'Buscar horários Lightning Lane',
      icon: 'bolt',
      link: '/dashboard/waitmagic',
    },
  ]

  // Adicionar menu admin se o usuário for admin
  if (authStore.user?.is_admin) {
    links.push({
      title: 'Gerenciar Planos',
      caption: 'Criar, editar e excluir planos',
      icon: 'admin_panel_settings',
      link: '/dashboard/admin/planos',
    })
    links.push({
      title: 'Filas dos Usuários',
      caption: 'Gerenciar filas dos usuários',
      icon: 'queue',
      link: '/dashboard/admin/queues',
    })
    links.push({
      title: 'Perfis',
      caption: 'Gerenciar perfis de acesso',
      icon: 'badge',
      link: '/dashboard/admin/perfis',
    })
  }

  return links
})

const leftDrawerOpen = ref(false)
const currentDateTime = ref('')

// Função para formatar data e hora local
function updateDateTime() {
  const now = new Date()
  const options = {
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
    hour: '2-digit',
    minute: '2-digit',
    second: '2-digit',
    hour12: false,
    timeZoneName: 'short',
  }
  currentDateTime.value = now.toLocaleString('pt-BR', options)
}

function toggleLeftDrawer() {
  leftDrawerOpen.value = !leftDrawerOpen.value
}

async function handleLogout() {
  $q.dialog({
    title: 'Confirmar',
    message: 'Deseja realmente sair?',
    cancel: true,
    persistent: true,
  }).onOk(async () => {
    await authStore.logout(router)
    $q.notify({
      type: 'info',
      message: 'Logout realizado com sucesso',
      position: 'top',
    })
  })
}

let dateTimeInterval = null

onMounted(() => {
  // Verificar autenticação ao montar o layout
  if (!authStore.isAuthenticated) {
    authStore.checkAuth()
  }

  // Configurar callback para notificações
  autoExecucaoStore.setNotifyCallback((notification) => {
    $q.notify(notification)
  })

  // Inicializar e atualizar data/hora
  updateDateTime()
  // Atualizar a cada segundo
  dateTimeInterval = setInterval(updateDateTime, 1000)
})

onUnmounted(() => {
  // Limpar execução automática ao desmontar (se necessário)
  // Não vamos limpar aqui para manter funcionando entre navegações
  // autoExecucaoStore.limpar()

  // Limpar intervalo do relógio
  if (dateTimeInterval) {
    clearInterval(dateTimeInterval)
    dateTimeInterval = null
  }
})
</script>
