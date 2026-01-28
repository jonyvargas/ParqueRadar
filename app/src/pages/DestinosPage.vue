<template>
  <q-page class="q-pa-md">
    <div class="row q-mb-md items-center justify-between">
      <div class="col-auto">
        <div class="text-h5">Gerenciar Destinos</div>
        <div class="text-caption text-grey-7">Lista de destinos do sistema</div>
      </div>
      <div class="col-auto row q-gutter-sm">
        <q-btn
          color="info"
          icon="sync"
          label="Sincronizar API"
          @click="() => { console.log('Click no botão detectado'); syncFromApi() }"
          outline
          :loading="destinoStore.loading || syncLoading"
          :disable="destinoStore.loading || syncLoading"
        />
        <q-btn
          color="primary"
          icon="add"
          label="Novo Destino"
          @click="goToCreate"
          unelevated
        />
      </div>
    </div>

    <!-- Barra de busca -->
    <q-card class="q-mb-md">
      <q-card-section>
        <div class="row q-gutter-md items-end">
          <div class="col-12 col-sm-6">
            <q-input
              v-model="search"
              placeholder="Buscar por nome ou slug..."
              outlined
              dense
              clearable
              @keyup.enter="loadDestinos"
            >
              <template v-slot:prepend>
                <q-icon name="search" />
              </template>
            </q-input>
          </div>
          <div class="col-12 col-sm-3">
            <q-select
              v-model="filterAtivo"
              :options="statusOptions"
              label="Situação"
              outlined
              dense
              clearable
              emit-value
              map-options
              @update:model-value="loadDestinos"
            />
          </div>
          <div class="col-12 col-sm-3">
            <q-btn
              color="primary"
              icon="search"
              label="Buscar"
              @click="loadDestinos"
              :loading="destinoStore.loading"
              unelevated
              class="full-width"
            />
          </div>
        </div>
      </q-card-section>
    </q-card>

    <!-- Tabela de destinos -->
    <q-card>
      <q-table
        :rows="destinoStore.destinos"
        :columns="columns"
        :loading="destinoStore.loading"
        row-key="id"
        :pagination="pagination"
        @request="onRequest"
        no-data-label="Nenhum destino encontrado"
        loading-label="Carregando destinos..."
        :rows-per-page-options="[10, 15, 25, 50]"
        binary-state-sort
        hide-pagination
        flat
      >
        <template v-slot:body-cell-photo="props">
          <q-td :props="props">
            <q-avatar v-if="props.value" size="50px">
              <img :src="getPhotoUrl(props.value)" />
            </q-avatar>
            <q-icon v-else name="image" size="30px" color="grey-5" />
          </q-td>
        </template>

        <template v-slot:body-cell-ativo="props">
          <q-td :props="props">
            <q-badge :color="props.value ? 'positive' : 'negative'">
              {{ props.value ? 'Ativo' : 'Inativo' }}
            </q-badge>
          </q-td>
        </template>

        <template v-slot:body-cell-actions="props">
          <q-td :props="props">
            <q-btn
              flat
              dense
              round
              icon="refresh"
              color="info"
              @click="refreshFromApi(props.row)"
              class="q-mr-xs"
            >
              <q-tooltip>Atualizar da API</q-tooltip>
            </q-btn>
            <q-btn
              flat
              dense
              round
              icon="edit"
              color="primary"
              @click="editDestino(props.row)"
              class="q-mr-xs"
            >
              <q-tooltip>Editar</q-tooltip>
            </q-btn>
            <q-btn
              flat
              dense
              round
              icon="delete"
              color="negative"
              @click="confirmDelete(props.row)"
            >
              <q-tooltip>Excluir</q-tooltip>
            </q-btn>
          </q-td>
        </template>

        <template v-slot:bottom>
          <div class="row full-width items-center justify-between q-pa-md">
            <div class="col-auto">
              <div class="text-body2 text-grey-7">
                Mostrando
                <strong>{{ startRecord }}</strong>
                até
                <strong>{{ endRecord }}</strong>
                de
                <strong>{{ pagination.rowsNumber }}</strong>
                {{ pagination.rowsNumber === 1 ? 'destino' : 'destinos' }}
              </div>
            </div>
            <div class="col-auto row items-center q-gutter-sm">
              <div class="row items-center q-gutter-xs">
                <span class="text-body2 text-grey-7">Itens por página:</span>
                <q-select
                  v-model="pagination.rowsPerPage"
                  :options="[10, 15, 25, 50]"
                  dense
                  outlined
                  style="min-width: 80px"
                  @update:model-value="changeRowsPerPage"
                />
              </div>
              <q-separator vertical />
              <div class="row items-center q-gutter-xs">
                <q-btn
                  flat
                  dense
                  round
                  icon="first_page"
                  :disable="pagination.page === 1"
                  @click="goToFirstPage"
                />
                <q-btn
                  flat
                  dense
                  round
                  icon="chevron_left"
                  :disable="pagination.page === 1"
                  @click="goToPreviousPage"
                />
                <div class="row items-center q-gutter-xs q-px-sm">
                  <span class="text-body2">Página</span>
                  <q-input
                    v-model.number="currentPageInput"
                    type="number"
                    dense
                    outlined
                    style="width: 70px"
                    :min="1"
                    :max="totalPages"
                    @update:model-value="goToPage"
                  />
                  <span class="text-body2">de {{ totalPages }}</span>
                </div>
                <q-btn
                  flat
                  dense
                  round
                  icon="chevron_right"
                  :disable="pagination.page >= totalPages"
                  @click="goToNextPage"
                />
                <q-btn
                  flat
                  dense
                  round
                  icon="last_page"
                  :disable="pagination.page >= totalPages"
                  @click="goToLastPage"
                />
              </div>
            </div>
          </div>
        </template>
      </q-table>
    </q-card>

    <!-- Diálogo de Sincronização -->
    <q-dialog v-model="showSyncDialog" persistent>
      <q-card style="min-width: 800px; max-width: 90vw">
        <q-card-section class="row items-center q-pb-none">
          <div class="text-h6">Sincronizando Destinos da API</div>
          <q-space />
          <q-btn icon="close" flat round dense @click="closeSyncDialog" />
        </q-card-section>

        <q-card-section>
          <div class="row q-mb-md">
            <div class="col-12 col-md-4 q-pa-sm">
              <q-card class="bg-primary text-white">
                <q-card-section>
                  <div class="text-h6">{{ syncStats.total }}</div>
                  <div class="text-caption">Total processado</div>
                </q-card-section>
              </q-card>
            </div>
            <div class="col-12 col-md-4 q-pa-sm">
              <q-card class="bg-positive text-white">
                <q-card-section>
                  <div class="text-h6">{{ syncStats.created }}</div>
                  <div class="text-caption">Criados</div>
                </q-card-section>
              </q-card>
            </div>
            <div class="col-12 col-md-4 q-pa-sm">
              <q-card class="bg-info text-white">
                <q-card-section>
                  <div class="text-h6">{{ syncStats.updated }}</div>
                  <div class="text-caption">Atualizados</div>
                </q-card-section>
              </q-card>
            </div>
          </div>

          <q-separator class="q-mb-md" />

          <div class="text-subtitle2 q-mb-sm">Destinos Processados:</div>
          <q-scroll-area style="height: 400px">
            <q-list>
              <q-item
                v-for="(item, index) in syncProcessed"
                :key="index"
                :class="getSyncItemClass(item.action)"
              >
                <q-item-section avatar>
                  <q-icon
                    :name="getSyncIcon(item.action)"
                    :color="getSyncColor(item.action)"
                    size="md"
                  />
                </q-item-section>
                <q-item-section>
                  <q-item-label>{{ item.name }}</q-item-label>
                  <q-item-label caption>
                    <div v-if="item.destination_id">
                      ID: {{ item.destination_id }}
                    </div>
                    <div v-if="item.slug">Slug: {{ item.slug }}</div>
                    <div v-if="item.timezone">Timezone: {{ item.timezone }}</div>
                    <div v-if="item.old_name && item.action === 'updated'">
                      Nome anterior: {{ item.old_name }}
                    </div>
                    <div v-if="item.reason">{{ item.reason }}</div>
                  </q-item-label>
                </q-item-section>
                <q-item-section side>
                  <q-badge :color="getSyncBadgeColor(item.action)">
                    {{ getSyncActionLabel(item.action) }}
                  </q-badge>
                </q-item-section>
              </q-item>
            </q-list>
          </q-scroll-area>
        </q-card-section>

        <q-card-section v-if="syncLoading" class="text-center">
          <q-spinner color="primary" size="3em" />
          <div class="text-body2 q-mt-md">Processando destinos...</div>
        </q-card-section>

        <q-card-actions align="right">
          <q-btn
            flat
            label="Fechar"
            color="primary"
            @click="closeSyncDialog"
            :disable="syncLoading"
          />
        </q-card-actions>
      </q-card>
    </q-dialog>
  </q-page>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useQuasar } from 'quasar'
import { useDestinoStore } from 'src/stores/destino-store'

const router = useRouter()
const $q = useQuasar()
const destinoStore = useDestinoStore()

const search = ref('')
const filterAtivo = ref(null)
const currentPageInput = ref(1)
const showSyncDialog = ref(false)
const syncLoading = ref(false)
const syncStats = ref({
  total: 0,
  created: 0,
  updated: 0,
  skipped: 0,
})
const syncProcessed = ref([])

const statusOptions = [
  { label: 'Ativo', value: true },
  { label: 'Inativo', value: false },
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
    name: 'photo',
    label: 'Foto',
    field: 'photo',
    align: 'center',
    sortable: false,
  },
  {
    name: 'destination_name',
    label: 'Nome',
    field: 'destination_name',
    align: 'left',
    sortable: true,
  },
  {
    name: 'destination_slug',
    label: 'Slug',
    field: 'destination_slug',
    align: 'left',
    sortable: true,
  },
  {
    name: 'timezone',
    label: 'Fuso Horário',
    field: 'timezone',
    align: 'left',
    sortable: true,
  },
  {
    name: 'ativo',
    label: 'Situação',
    field: 'ativo',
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

const startRecord = computed(() => {
  return (pagination.value.page - 1) * pagination.value.rowsPerPage + 1
})

const endRecord = computed(() => {
  const end = pagination.value.page * pagination.value.rowsPerPage
  return end > pagination.value.rowsNumber
    ? pagination.value.rowsNumber
    : end
})

const totalPages = computed(() => {
  return Math.ceil(
    pagination.value.rowsNumber / pagination.value.rowsPerPage
  )
})

const getPhotoUrl = (photo) => {
  if (!photo) return ''
  if (photo.startsWith('http')) return photo
  return `${import.meta.env.VITE_API_URL}/storage/${photo}`
}

const loadDestinos = async () => {
  const params = {
    page: pagination.value.page,
    per_page: pagination.value.rowsPerPage,
  }

  if (search.value) {
    params.search = search.value
  }

  if (filterAtivo.value !== null) {
    params.ativo = filterAtivo.value
  }

  const result = await destinoStore.fetchDestinos(params)
  if (result.success) {
    pagination.value.rowsNumber = destinoStore.pagination.total
    pagination.value.page = destinoStore.pagination.page
  }
}

const onRequest = (props) => {
  pagination.value = props.pagination
  loadDestinos()
}

const changeRowsPerPage = () => {
  pagination.value.page = 1
  loadDestinos()
}

const goToFirstPage = () => {
  pagination.value.page = 1
  currentPageInput.value = 1
  loadDestinos()
}

const goToPreviousPage = () => {
  if (pagination.value.page > 1) {
    pagination.value.page--
    currentPageInput.value = pagination.value.page
    loadDestinos()
  }
}

const goToNextPage = () => {
  if (pagination.value.page < totalPages.value) {
    pagination.value.page++
    currentPageInput.value = pagination.value.page
    loadDestinos()
  }
}

const goToLastPage = () => {
  pagination.value.page = totalPages.value
  currentPageInput.value = totalPages.value
  loadDestinos()
}

const goToPage = () => {
  const page = parseInt(currentPageInput.value)
  if (page >= 1 && page <= totalPages.value) {
    pagination.value.page = page
    loadDestinos()
  } else {
    currentPageInput.value = pagination.value.page
  }
}

const goToCreate = () => {
  router.push('/dashboard/destinos/create')
}

const editDestino = (destino) => {
  router.push(`/dashboard/destinos/${destino.id}/edit`)
}

const refreshFromApi = async (destino) => {
  $q.dialog({
    title: 'Atualizar da API',
    message: `Deseja atualizar os dados de "${destino.destination_name}" a partir da API?`,
    cancel: true,
    persistent: true,
  }).onOk(async () => {
    const result = await destinoStore.refreshFromApi(destino.id)
    if (result.success) {
      $q.notify({
        type: 'positive',
        message: 'Destino atualizado com sucesso!',
      })
      loadDestinos()
    } else {
      $q.notify({
        type: 'negative',
        message: result.message || 'Erro ao atualizar destino',
      })
    }
  })
}

const syncFromApi = async () => {
  console.log('Botão Sincronizar API clicado')
  
  try {
    // Abrir diálogo de confirmação
    $q.dialog({
      title: 'Sincronizar da API',
      message: 'Deseja sincronizar todos os destinos da API? Isso pode criar novos destinos e atualizar existentes.',
      cancel: true,
      persistent: true,
    })
      .onOk(async () => {
        console.log('Usuário confirmou a sincronização')
        
        // Abrir diálogo de progresso
        showSyncDialog.value = true
        syncLoading.value = true
        syncStats.value = {
          total: 0,
          created: 0,
          updated: 0,
          skipped: 0,
        }
        syncProcessed.value = []

        try {
          console.log('Iniciando sincronização...')
          const result = await destinoStore.syncFromApi()
          console.log('Resultado da sincronização:', result)
          
          syncLoading.value = false

          if (result.success) {
            const data = result.data
            syncStats.value = {
              total: data.total || 0,
              created: data.created || 0,
              updated: data.updated || 0,
              skipped: data.skipped || 0,
            }
            syncProcessed.value = data.processed || []

            $q.notify({
              type: 'positive',
              message: 'Sincronização concluída com sucesso!',
              timeout: 3000,
            })
            loadDestinos()
          } else {
            $q.notify({
              type: 'negative',
              message: result.message || 'Erro ao sincronizar',
            })
            showSyncDialog.value = false
          }
        } catch (error) {
          syncLoading.value = false
          console.error('Erro na sincronização:', error)
          $q.notify({
            type: 'negative',
            message: 'Erro ao sincronizar: ' + (error.message || 'Erro desconhecido'),
          })
          showSyncDialog.value = false
        }
      })
      .onCancel(() => {
        console.log('Usuário cancelou a sincronização')
      })
  } catch (error) {
    console.error('Erro ao abrir diálogo:', error)
    alert('Erro: ' + error.message)
  }
}

const closeSyncDialog = () => {
  showSyncDialog.value = false
  syncProcessed.value = []
  syncStats.value = {
    total: 0,
    created: 0,
    updated: 0,
    skipped: 0,
  }
}

const getSyncIcon = (action) => {
  switch (action) {
    case 'created':
      return 'add_circle'
    case 'updated':
      return 'update'
    case 'skipped':
      return 'cancel'
    default:
      return 'info'
  }
}

const getSyncColor = (action) => {
  switch (action) {
    case 'created':
      return 'positive'
    case 'updated':
      return 'info'
    case 'skipped':
      return 'warning'
    default:
      return 'grey'
  }
}

const getSyncBadgeColor = (action) => {
  switch (action) {
    case 'created':
      return 'positive'
    case 'updated':
      return 'info'
    case 'skipped':
      return 'warning'
    default:
      return 'grey'
  }
}

const getSyncActionLabel = (action) => {
  switch (action) {
    case 'created':
      return 'CRIADO'
    case 'updated':
      return 'ATUALIZADO'
    case 'skipped':
      return 'IGNORADO'
    default:
      return action.toUpperCase()
  }
}

const getSyncItemClass = (action) => {
  switch (action) {
    case 'created':
      return 'bg-green-1'
    case 'updated':
      return 'bg-blue-1'
    case 'skipped':
      return 'bg-orange-1'
    default:
      return ''
  }
}

const confirmDelete = (destino) => {
  $q.dialog({
    title: 'Confirmar exclusão',
    message: `Deseja realmente excluir o destino "${destino.destination_name}"?`,
    cancel: true,
    persistent: true,
  }).onOk(async () => {
    const result = await destinoStore.deleteDestino(destino.id)
    if (result.success) {
      $q.notify({
        type: 'positive',
        message: 'Destino excluído com sucesso!',
      })
      loadDestinos()
    } else {
      $q.notify({
        type: 'negative',
        message: result.message || 'Erro ao excluir destino',
      })
    }
  })
}

onMounted(() => {
  loadDestinos()
})
</script>
