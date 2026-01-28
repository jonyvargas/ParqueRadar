<template>
  <q-page class="q-pa-md">
    <div class="row q-mb-md items-center justify-between">
      <div class="col-auto">
        <div class="text-h5">Monitoramento do Cron Job</div>
        <div class="text-caption text-grey-7">
          Gerencie e monitore a execução automática do scheduler
        </div>
      </div>
      <div class="col-auto">
        <q-toggle
          v-model="cronJobStore.autoRefresh"
          label="Auto-refresh"
          @update:model-value="toggleAutoRefresh"
          color="primary"
        />
        <q-btn
          flat
          round
          icon="refresh"
          @click="refreshAll"
          :loading="cronJobStore.loading"
          class="q-ml-sm"
        >
          <q-tooltip>Atualizar</q-tooltip>
        </q-btn>
      </div>
    </div>

    <!-- Status Card -->
    <q-card class="q-mb-md">
      <q-card-section>
        <div class="text-h6 q-mb-md">Status do Cron Job</div>
        
        <!-- Mensagem quando tarefa não existe -->
        <q-banner
          v-if="cronJobStore.status && !cronJobStore.status.exists"
          class="bg-warning text-white q-mb-md"
        >
          <template v-slot:avatar>
            <q-icon name="warning" color="white" />
          </template>
          <div class="text-weight-bold">Tarefa agendada não encontrada</div>
          <div class="text-caption q-mt-xs">
            A tarefa agendada do Windows não está configurada. Clique em "Criar Tarefa" para configurá-la automaticamente.
            <br />
            <strong>Nota:</strong> Se a criação automática falhar, você precisará executar como Administrador:
            <code class="q-ml-xs" style="background: rgba(0,0,0,0.2); padding: 2px 6px; border-radius: 3px;">
              cd api && .\setup-cron-job.ps1
            </code>
          </div>
        </q-banner>

        <div v-if="cronJobStore.loading && !cronJobStore.status" class="text-center q-pa-lg">
          <q-spinner color="primary" size="3em" />
          <div class="q-mt-md">Carregando...</div>
        </div>
        <div v-else-if="cronJobStore.status" class="row q-col-gutter-md">
          <div class="col-12 col-md-6">
            <q-item>
              <q-item-section avatar>
                <q-icon
                  :name="cronJobStore.status.exists ? 'check_circle' : 'cancel'"
                  :color="cronJobStore.status.exists ? 'positive' : 'negative'"
                  size="2em"
                />
              </q-item-section>
              <q-item-section>
                <q-item-label>Status</q-item-label>
                <q-item-label caption>
                  {{
                    cronJobStore.status.exists
                      ? 'Tarefa agendada configurada'
                      : 'Tarefa agendada não encontrada'
                  }}
                </q-item-label>
              </q-item-section>
            </q-item>
          </div>
          <div class="col-12 col-md-6" v-if="cronJobStore.status.exists">
            <q-item>
              <q-item-section avatar>
                <q-icon
                  :name="cronJobStore.status.isRunning ? 'play_circle' : 'pause_circle'"
                  :color="cronJobStore.status.isRunning ? 'positive' : 'warning'"
                  size="2em"
                />
              </q-item-section>
              <q-item-section>
                <q-item-label>Execução</q-item-label>
                <q-item-label caption>
                  {{ cronJobStore.status.isRunning ? 'Em execução' : 'Pausado' }}
                </q-item-label>
              </q-item-section>
            </q-item>
          </div>
          <div class="col-12 col-md-6" v-if="cronJobStore.status.lastRunTime">
            <q-item>
              <q-item-section avatar>
                <q-icon name="schedule" color="info" size="2em" />
              </q-item-section>
              <q-item-section>
                <q-item-label>Última Execução</q-item-label>
                <q-item-label caption>
                  {{ formatDateTime(cronJobStore.status.lastRunTime) }}
                </q-item-label>
              </q-item-section>
            </q-item>
          </div>
          <div class="col-12 col-md-6" v-if="cronJobStore.status.nextRunTime">
            <q-item>
              <q-item-section avatar>
                <q-icon name="schedule" color="primary" size="2em" />
              </q-item-section>
              <q-item-section>
                <q-item-label>Próxima Execução</q-item-label>
                <q-item-label caption>
                  {{ formatDateTime(cronJobStore.status.nextRunTime) }}
                </q-item-label>
              </q-item-section>
            </q-item>
          </div>
        </div>
      </q-card-section>
      <q-card-actions align="right">
        <q-btn
          v-if="cronJobStore.status && !cronJobStore.status.exists"
          label="Criar Tarefa"
          color="primary"
          icon="add"
          @click="handleEnable"
          :loading="cronJobStore.loading"
          class="q-mr-sm"
        />
        <q-btn
          v-else-if="cronJobStore.status && cronJobStore.status.exists"
          :label="cronJobStore.status.isRunning ? 'Parar' : 'Iniciar'"
          :color="cronJobStore.status.isRunning ? 'negative' : 'positive'"
          :icon="cronJobStore.status.isRunning ? 'stop' : 'play_arrow'"
          @click="handleToggle"
          :loading="cronJobStore.loading"
          class="q-mr-sm"
        />
        <q-btn
          v-if="cronJobStore.status && cronJobStore.status.exists"
          label="Habilitar"
          color="positive"
          icon="check_circle"
          @click="handleEnable"
          :loading="cronJobStore.loading"
          class="q-mr-sm"
        />
        <q-btn
          label="Forçar Execução"
          color="primary"
          icon="play_arrow"
          @click="handleForceRun"
          :loading="cronJobStore.loading"
        />
      </q-card-actions>
    </q-card>

    <!-- Tarefas Agendadas -->
    <q-card class="q-mb-md">
      <q-card-section>
        <div class="text-h6 q-mb-md">Tarefas Agendadas</div>
        <q-banner
          v-if="cronJobStore.tasks.length === 0 && !cronJobStore.loading"
          class="bg-grey-2 q-mb-md"
        >
          <template v-slot:avatar>
            <q-icon name="info" color="grey-7" />
          </template>
          Nenhuma tarefa agendada encontrada. Configure a tarefa usando o botão "Criar Tarefa" acima.
        </q-banner>
        <q-table
          :rows="cronJobStore.tasks"
          :columns="taskColumns"
          row-key="name"
          :loading="cronJobStore.loading"
          flat
          :rows-per-page-options="[10, 25, 50]"
          :no-data-label="cronJobStore.loading ? 'Carregando...' : 'Nenhuma tarefa encontrada'"
        >
          <template v-slot:body-cell-status="props">
            <q-td :props="props">
              <q-chip
                :color="props.value === 'Ready' ? 'positive' : 'warning'"
                text-color="white"
                size="sm"
              >
                {{ props.value }}
              </q-chip>
            </q-td>
          </template>
          <template v-slot:body-cell-isRunning="props">
            <q-td :props="props">
              <q-icon
                :name="props.value ? 'play_circle' : 'pause_circle'"
                :color="props.value ? 'positive' : 'grey'"
              />
            </q-td>
          </template>
        </q-table>
      </q-card-section>
    </q-card>

    <!-- Histórico de Execuções -->
    <q-card>
      <q-card-section>
        <div class="row items-center justify-between q-mb-md">
          <div class="text-h6">Histórico de Execuções</div>
          <q-btn
            flat
            round
            icon="refresh"
            @click="refreshHistory"
            :loading="cronJobStore.loading"
            size="sm"
          >
            <q-tooltip>Atualizar histórico</q-tooltip>
          </q-btn>
        </div>
        <q-timeline v-if="cronJobStore.history.length > 0" color="secondary">
          <q-timeline-entry
            v-for="(entry, index) in cronJobStore.history"
            :key="index"
            :title="getLogTitle(entry.message)"
            :subtitle="formatDateTime(entry.timestamp)"
            :icon="getLogIcon(entry.type)"
            :color="getLogColor(entry.type)"
          >
            <div class="text-caption text-grey-7 q-mt-xs">
              {{ entry.message }}
            </div>
          </q-timeline-entry>
        </q-timeline>
        <div v-else class="text-center q-pa-lg text-grey-7">
          Nenhum histórico disponível
        </div>
      </q-card-section>
    </q-card>
  </q-page>
</template>

<script setup>
import { onMounted, onUnmounted } from 'vue'
import { useQuasar } from 'quasar'
import { useCronJobStore } from 'src/stores/cron-job-store'

const $q = useQuasar()
const cronJobStore = useCronJobStore()

const taskColumns = [
  {
    name: 'name',
    required: true,
    label: 'Nome da Tarefa',
    align: 'left',
    field: 'name',
    sortable: true,
  },
  {
    name: 'status',
    label: 'Status',
    align: 'center',
    field: 'status',
    sortable: true,
  },
  {
    name: 'isRunning',
    label: 'Executando',
    align: 'center',
    field: 'isRunning',
  },
  {
    name: 'lastRunTime',
    label: 'Última Execução',
    align: 'left',
    field: 'lastRunTime',
    format: (val) => (val ? formatDateTime(val) : 'N/A'),
  },
  {
    name: 'nextRunTime',
    label: 'Próxima Execução',
    align: 'left',
    field: 'nextRunTime',
    format: (val) => (val ? formatDateTime(val) : 'N/A'),
  },
]

const refreshAll = async () => {
  await Promise.all([
    cronJobStore.fetchStatus(),
    cronJobStore.fetchTasks(),
    cronJobStore.fetchHistory(),
  ])
}

const refreshHistory = async () => {
  await cronJobStore.fetchHistory()
}

const toggleAutoRefresh = (value) => {
  if (value) {
    cronJobStore.startAutoRefresh(10000) // 10 segundos
  } else {
    cronJobStore.stopAutoRefresh()
  }
}

const handleToggle = async () => {
  if (cronJobStore.status.isRunning) {
    const result = await cronJobStore.stop()
    if (result.success) {
      $q.notify({
        type: 'positive',
        message: result.message || 'Cron job parado com sucesso',
      })
    } else {
      $q.notify({
        type: 'negative',
        message: result.message || 'Erro ao parar cron job',
      })
    }
  } else {
    const result = await cronJobStore.start()
    if (result.success) {
      $q.notify({
        type: 'positive',
        message: result.message || 'Cron job iniciado com sucesso',
      })
    } else {
      $q.notify({
        type: 'negative',
        message: result.message || 'Erro ao iniciar cron job',
      })
    }
  }
}

const handleEnable = async () => {
  const isCreating = !cronJobStore.status || !cronJobStore.status.exists
  
  $q.dialog({
    title: isCreating ? 'Criar Tarefa Agendada' : 'Habilitar Tarefa',
    message: isCreating
      ? 'Deseja criar a tarefa agendada do Windows? Isso tentará criar automaticamente. Se um prompt UAC aparecer, aprove-o para permitir a criação.'
      : 'Deseja habilitar a tarefa agendada?',
    cancel: true,
    persistent: true,
  }).onOk(async () => {
    const result = await cronJobStore.enable()
    
    // Aguardar um pouco para a tarefa ser criada (se foi solicitada elevação)
    if (result.elevation_attempted) {
      $q.notify({
        type: 'info',
        message: 'Aguardando criação da tarefa... Se um prompt UAC apareceu, aprove-o.',
        timeout: 3000,
      })
      // Aguardar mais tempo se foi solicitada elevação
      await new Promise(resolve => setTimeout(resolve, 4000))
    }
    
    // Atualizar status após criar
    await refreshAll()
    
    if (result.success) {
      $q.notify({
        type: 'positive',
        message: result.message || 'Tarefa criada/habilitada com sucesso',
        timeout: 3000,
      })
    } else {
      // Verificar novamente após aguardar
      await new Promise(resolve => setTimeout(resolve, 2000))
      await refreshAll()
      
      // Se ainda não existe, mostrar erro
      if (!cronJobStore.status || !cronJobStore.status.exists) {
        $q.notify({
          type: 'negative',
          message: result.message || 'Erro ao criar/habilitar tarefa. Verifique se aprovou o prompt UAC.',
          timeout: 7000,
          actions: [
            {
              label: 'Ver Instruções',
              color: 'white',
              handler: () => {
                $q.dialog({
                  title: 'Como Configurar Manualmente',
                  message: `
                    <div>
                      <p><strong>Opção 1: Script PowerShell (Recomendado)</strong></p>
                      <ol>
                        <li>Abra o PowerShell como <strong>Administrador</strong></li>
                        <li>Execute: <code>cd C:\\laragon\\www\\ParqueRadar\\api</code></li>
                        <li>Execute: <code>.\\setup-cron-job.ps1</code></li>
                      </ol>
                      <p><strong>Opção 2: Script Batch</strong></p>
                      <ol>
                        <li>Navegue até: <code>C:\\laragon\\www\\ParqueRadar\\api</code></li>
                        <li>Clique com botão direito em <code>setup-cron-job.bat</code></li>
                        <li>Selecione "Executar como administrador"</li>
                      </ol>
                    </div>
                  `,
                  html: true,
                })
              },
            },
          ],
        })
      } else {
        // Se agora existe, mostrar sucesso
        $q.notify({
          type: 'positive',
          message: 'Tarefa criada com sucesso!',
          timeout: 3000,
        })
      }
    }
  })
}

const handleForceRun = async () => {
  $q.dialog({
    title: 'Confirmar',
    message: 'Deseja forçar a execução do schedule agora?',
    cancel: true,
    persistent: true,
  }).onOk(async () => {
    const result = await cronJobStore.forceRun()
    if (result.success) {
      $q.notify({
        type: 'positive',
        message: result.message || 'Schedule executado com sucesso',
        timeout: 3000,
      })
      await refreshHistory()
    } else {
      $q.notify({
        type: 'negative',
        message: result.message || 'Erro ao executar schedule',
      })
    }
  })
}

const formatDateTime = (dateTime) => {
  if (!dateTime) return 'N/A'
  try {
    return new Date(dateTime).toLocaleString('pt-BR')
  } catch {
    return dateTime
  }
}

const getLogTitle = (message) => {
  if (message.includes('schedule:run')) return 'Schedule Executado'
  if (message.includes('monitoramentos:run')) return 'Monitoramentos Executados'
  if (message.includes('Tarefa agendada')) return 'Tarefa Agendada'
  if (message.includes('Verificando')) return 'Verificação'
  return 'Execução'
}

const getLogIcon = (type) => {
  switch (type) {
    case 'error':
      return 'error'
    case 'warning':
      return 'warning'
    case 'info':
      return 'info'
    default:
      return 'schedule'
  }
}

const getLogColor = (type) => {
  switch (type) {
    case 'error':
      return 'negative'
    case 'warning':
      return 'warning'
    case 'info':
      return 'positive'
    default:
      return 'secondary'
  }
}

onMounted(async () => {
  await refreshAll()
  // Iniciar auto-refresh por padrão (atualiza a cada 10 segundos)
  cronJobStore.startAutoRefresh(10000)
  
  // Também verificar periodicamente se a tarefa foi criada (útil após aprovar UAC)
  const checkInterval = setInterval(async () => {
    if (!cronJobStore.status || !cronJobStore.status.exists) {
      // Se não existe, verificar novamente
      await cronJobStore.fetchStatus()
      await cronJobStore.fetchTasks()
      
      // Se agora existe, atualizar tudo
      if (cronJobStore.status && cronJobStore.status.exists) {
        await refreshAll()
        $q.notify({
          type: 'positive',
          message: 'Tarefa agendada detectada!',
          timeout: 3000,
        })
      }
    }
  }, 5000) // Verificar a cada 5 segundos
  
  // Armazenar intervalo para limpar depois
  window._cronJobCheckInterval = checkInterval
})

onUnmounted(() => {
  cronJobStore.stopAutoRefresh()
  if (window._cronJobCheckInterval) {
    clearInterval(window._cronJobCheckInterval)
    delete window._cronJobCheckInterval
  }
})
</script>
