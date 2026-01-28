<template>
  <q-page class="q-pa-md">
    <div class="row q-mb-md items-center justify-between">
      <div class="col-auto">
        <div class="text-h5">Gerenciar Filas dos Usuários</div>
        <div class="text-caption text-grey-7">Lista de filas dos usuários no sistema</div>
      </div>
    </div>

    <!-- Filtros -->
    <q-card class="q-mb-md">
      <q-card-section>
        <div class="row q-gutter-md items-end">
          <div class="col-12 col-sm-4">
            <q-input
              v-model="search"
              placeholder="Buscar por nome da atração ou usuário..."
              outlined
              dense
              clearable
              @keyup.enter="loadQueues"
            >
              <template v-slot:prepend>
                <q-icon name="search" />
              </template>
            </q-input>
          </div>
          <div class="col-12 col-sm-3">
            <q-select
              v-model="filterStatus"
              :options="statusOptions"
              label="Status"
              outlined
              dense
              clearable
              emit-value
              map-options
              @update:model-value="loadQueues"
            />
          </div>
          <div class="col-12 col-sm-2">
            <q-btn
              color="primary"
              icon="search"
              label="Buscar"
              @click="loadQueues"
              :loading="loading"
              unelevated
              class="full-width"
            />
          </div>
          <div class="col-12 col-sm-3">
            <q-btn
              flat
              dense
              label="Limpar Filtros"
              color="primary"
              icon="clear_all"
              @click="clearFilters"
              class="full-width"
            />
          </div>
        </div>
      </q-card-section>
    </q-card>

    <!-- Tabela de Filas -->
    <q-card>
      <q-table
        :rows="queues"
        :columns="columns"
        :loading="loading"
        row-key="id"
        :pagination="pagination"
        @request="onRequest"
        no-data-label="Nenhuma fila encontrada"
        loading-label="Carregando filas..."
        :rows-per-page-options="[10, 15, 25, 50]"
        binary-state-sort
        flat
      >
        <template v-slot:body-cell-user="props">
          <q-td :props="props">
            <div v-if="props.value">
              <div class="text-weight-medium">{{ props.value.name }}</div>
              <div class="text-caption text-grey-7">{{ props.value.email }}</div>
            </div>
            <span v-else class="text-grey-5">-</span>
          </q-td>
        </template>

        <template v-slot:body-cell-status="props">
          <q-td :props="props">
            <q-badge :color="getStatusColor(props.value)">
              {{ formatStatus(props.value) }}
            </q-badge>
          </q-td>
        </template>

        <template v-slot:body-cell-started_at="props">
          <q-td :props="props">
            {{ formatDateTime(props.value) }}
          </q-td>
        </template>

        <template v-slot:body-cell-abandoned_at="props">
          <q-td :props="props">
            <span v-if="props.value">{{ formatDateTime(props.value) }}</span>
            <span v-else class="text-grey-5">-</span>
          </q-td>
        </template>

        <template v-slot:body-cell-entered_at="props">
          <q-td :props="props">
            <span v-if="props.value">{{ formatDateTime(props.value) }}</span>
            <span v-else class="text-grey-5">-</span>
          </q-td>
        </template>

        <template v-slot:body-cell-time_in_queue_before_abandon="props">
          <q-td :props="props">
            <span v-if="props.value">{{ props.value }} min</span>
            <span v-else class="text-grey-5">-</span>
          </q-td>
        </template>

        <template v-slot:body-cell-total_time_in_queue="props">
          <q-td :props="props">
            <span v-if="props.value">{{ props.value }} min</span>
            <span v-else class="text-grey-5">-</span>
          </q-td>
        </template>

        <template v-slot:body-cell-actions="props">
          <q-td :props="props" auto-width>
            <q-btn
              flat
              dense
              round
              icon="visibility"
              color="primary"
              @click="viewQueue(props.row)"
            >
              <q-tooltip>Ver detalhes</q-tooltip>
            </q-btn>
            <q-btn
              flat
              dense
              round
              icon="delete"
              color="negative"
              @click="deleteQueue(props.row)"
            >
              <q-tooltip>Excluir</q-tooltip>
            </q-btn>
          </q-td>
        </template>
      </q-table>
    </q-card>

    <!-- Dialog de Detalhes -->
    <q-dialog v-model="showDetailsDialog">
      <q-card style="min-width: 600px">
        <q-card-section>
          <div class="text-h6">Detalhes da Fila</div>
        </q-card-section>

        <q-card-section v-if="selectedQueue">
          <div class="row q-col-gutter-md">
            <div class="col-12 col-sm-6">
              <div class="text-caption text-grey-7">Usuário</div>
              <div class="text-body1 text-weight-medium">
                {{ selectedQueue.user?.name || '-' }}
              </div>
              <div class="text-caption text-grey-6">
                {{ selectedQueue.user?.email || '-' }}
              </div>
            </div>
            <div class="col-12 col-sm-6">
              <div class="text-caption text-grey-7">Status</div>
              <q-badge :color="getStatusColor(selectedQueue.status)" class="q-mt-xs">
                {{ formatStatus(selectedQueue.status) }}
              </q-badge>
            </div>
            <div class="col-12 col-sm-6">
              <div class="text-caption text-grey-7">Atração</div>
              <div class="text-body1 text-weight-medium">
                {{ selectedQueue.entity_name || '-' }}
              </div>
              <div class="text-caption text-grey-6">
                ID: {{ selectedQueue.entity_id }}
              </div>
            </div>
            <div class="col-12 col-sm-6">
              <div class="text-caption text-grey-7">Tempo de Espera Inicial</div>
              <div class="text-body1">
                {{ selectedQueue.wait_time_at_start ? selectedQueue.wait_time_at_start + ' min' : '-' }}
              </div>
            </div>
            <div class="col-12 col-sm-6">
              <div class="text-caption text-grey-7">Entrou na Fila</div>
              <div class="text-body1">
                {{ formatDateTime(selectedQueue.started_at) }}
              </div>
            </div>
            <div class="col-12 col-sm-6" v-if="selectedQueue.abandoned_at">
              <div class="text-caption text-grey-7">Abandonou a Fila</div>
              <div class="text-body1">
                {{ formatDateTime(selectedQueue.abandoned_at) }}
              </div>
              <div class="text-caption text-grey-6 q-mt-xs">
                Tempo na fila: {{ selectedQueue.time_in_queue_before_abandon }} min
              </div>
            </div>
            <div class="col-12 col-sm-6" v-if="selectedQueue.entered_at">
              <div class="text-caption text-grey-7">Entrou na Atração</div>
              <div class="text-body1">
                {{ formatDateTime(selectedQueue.entered_at) }}
              </div>
              <div class="text-caption text-grey-6 q-mt-xs">
                Tempo total: {{ selectedQueue.total_time_in_queue }} min
              </div>
            </div>
          </div>
        </q-card-section>

        <q-card-actions align="right">
          <q-btn flat label="Fechar" color="primary" v-close-popup />
        </q-card-actions>
      </q-card>
    </q-dialog>
  </q-page>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useQuasar } from 'quasar'
import { api } from 'boot/axios'

const $q = useQuasar()

const queues = ref([])
const loading = ref(false)
const search = ref('')
const filterStatus = ref(null)
const showDetailsDialog = ref(false)
const selectedQueue = ref(null)

const statusOptions = [
  { label: 'Em Fila', value: 'em_fila' },
  { label: 'Abandonada', value: 'abandonada' },
  { label: 'Concluída', value: 'concluida' },
]

const columns = [
  {
    name: 'id',
    label: 'ID',
    field: 'id',
    align: 'left',
    sortable: true,
    style: 'width: 80px',
  },
  {
    name: 'user',
    label: 'Usuário',
    field: (row) => row.user,
    align: 'left',
    sortable: false,
  },
  {
    name: 'entity_name',
    label: 'Atração',
    field: 'entity_name',
    align: 'left',
    sortable: true,
  },
  {
    name: 'status',
    label: 'Status',
    field: 'status',
    align: 'center',
    sortable: true,
  },
  {
    name: 'started_at',
    label: 'Entrou na Fila',
    field: 'started_at',
    align: 'left',
    sortable: true,
  },
  {
    name: 'wait_time_at_start',
    label: 'Tempo Espera Inicial',
    field: 'wait_time_at_start',
    align: 'center',
    sortable: true,
  },
  {
    name: 'abandoned_at',
    label: 'Abandonou',
    field: 'abandoned_at',
    align: 'left',
    sortable: true,
  },
  {
    name: 'time_in_queue_before_abandon',
    label: 'Tempo Antes Abandonar',
    field: 'time_in_queue_before_abandon',
    align: 'center',
    sortable: true,
  },
  {
    name: 'entered_at',
    label: 'Entrou na Atração',
    field: 'entered_at',
    align: 'left',
    sortable: true,
  },
  {
    name: 'total_time_in_queue',
    label: 'Tempo Total',
    field: 'total_time_in_queue',
    align: 'center',
    sortable: true,
  },
  {
    name: 'actions',
    label: 'Ações',
    field: 'actions',
    align: 'center',
    sortable: false,
  },
]

const pagination = ref({
  page: 1,
  rowsPerPage: 15,
  rowsNumber: 0,
})

const loadQueues = async () => {
  loading.value = true
  try {
    const params = {
      page: pagination.value.page,
      per_page: pagination.value.rowsPerPage,
    }

    if (search.value) {
      params.search = search.value
    }

    if (filterStatus.value) {
      params.status = filterStatus.value
    }

    const response = await api.get('/admin/queues', { params })
    
    if (response.data.success) {
      queues.value = response.data.data.data || []
      pagination.value.rowsNumber = response.data.data.total || 0
      pagination.value.page = response.data.data.current_page || 1
    }
  } catch (error) {
    console.error('Erro ao carregar filas:', error)
    $q.notify({
      type: 'negative',
      message: error.response?.data?.message || 'Erro ao carregar filas',
      position: 'top',
    })
  } finally {
    loading.value = false
  }
}

const onRequest = (props) => {
  pagination.value = props.pagination
  loadQueues()
}

const clearFilters = () => {
  search.value = ''
  filterStatus.value = null
  pagination.value.page = 1
  loadQueues()
}

const formatStatus = (status) => {
  const statusMap = {
    em_fila: 'Em Fila',
    abandonada: 'Abandonada',
    concluida: 'Concluída',
  }
  return statusMap[status] || status
}

const getStatusColor = (status) => {
  const colorMap = {
    em_fila: 'primary',
    abandonada: 'negative',
    concluida: 'positive',
  }
  return colorMap[status] || 'grey'
}

const formatDateTime = (dateString) => {
  if (!dateString) return '-'
  try {
    const date = new Date(dateString)
    return date.toLocaleString('pt-BR', {
      day: '2-digit',
      month: '2-digit',
      year: 'numeric',
      hour: '2-digit',
      minute: '2-digit',
    })
  } catch {
    return dateString
  }
}

const viewQueue = (queue) => {
  selectedQueue.value = queue
  showDetailsDialog.value = true
}

const deleteQueue = (queue) => {
  $q.dialog({
    title: 'Confirmar Exclusão',
    message: `Deseja realmente excluir a fila do usuário "${queue.user?.name || 'N/A'}" para a atração "${queue.entity_name || 'N/A'}"?`,
    cancel: true,
    persistent: true,
  }).onOk(async () => {
    try {
      await api.delete(`/admin/queues/${queue.id}`)
      $q.notify({
        type: 'positive',
        message: 'Fila excluída com sucesso!',
      })
      loadQueues()
    } catch (error) {
      $q.notify({
        type: 'negative',
        message: error.response?.data?.message || 'Erro ao excluir fila',
      })
    }
  })
}

onMounted(() => {
  loadQueues()
})
</script>
