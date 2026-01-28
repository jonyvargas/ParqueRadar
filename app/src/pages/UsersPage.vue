<template>
  <q-page class="q-pa-md">
    <div class="row q-mb-md items-center justify-between">
      <div class="col-auto">
        <div class="text-h5">Gerenciar Usuários</div>
        <div class="text-caption text-grey-7">Lista de usuários do sistema</div>
      </div>
      <div class="col-auto row q-gutter-sm">
        <q-btn
          color="secondary"
          icon="print"
          label="Imprimir"
          @click="openPrintDialog"
          outline
        />
        <q-btn
          color="positive"
          icon="file_download"
          label="Exportar Excel"
          @click="exportToExcel"
          outline
        />
        <q-btn
          color="grey-8"
          icon="settings"
          label="Configuração"
          @click="openConfigDialog"
          outline
        />
        <q-btn
          color="primary"
          icon="add"
          label="Novo Usuário"
          @click="goToCreate"
          unelevated
        />
      </div>
    </div>

    <!-- Barra de busca -->
    <q-card class="q-mb-md">
      <q-card-section>
        <!-- Área de filtros ativos -->
        <div v-if="activeFilters.length > 0" class="q-mb-md">
          <div class="row items-center justify-between q-mb-sm">
            <div class="text-caption text-grey-7">Filtros aplicados ({{ activeFilters.length }}):</div>
            <q-btn
              flat
              dense
              size="sm"
              color="negative"
              icon="clear_all"
              label="Limpar todos"
              @click="clearAllFilters"
            />
          </div>
          <div class="row q-gutter-xs">
            <q-chip
              v-for="(filter, index) in activeFilters"
              :key="index"
              removable
              color="primary"
              text-color="white"
              @remove="removeFilter(index)"
            >
              <q-icon name="filter_alt" size="xs" class="q-mr-xs" />
              {{ getFilterLabel(filter) }}
            </q-chip>
          </div>
        </div>

        <div class="row q-gutter-md items-end">
          <!-- Campo de pesquisa -->
          <div class="col-12 col-sm-3">
            <q-select
              v-model="currentFilter.field"
              :options="searchFieldOptions"
              label="Campo"
              outlined
              dense
              emit-value
              map-options
            />
          </div>

          <!-- Operação -->
          <div class="col-12 col-sm-3">
            <q-select
              v-model="currentFilter.operation"
              :options="searchOperationOptions"
              label="Operação"
              outlined
              dense
              emit-value
              map-options
            />
          </div>

          <!-- Valor da busca -->
          <div class="col-12 col-sm-4">
            <q-input
              v-model="currentFilter.value"
              :placeholder="getSearchPlaceholder()"
              outlined
              dense
              clearable
              @keyup.enter="addFilter"
            >
              <template v-slot:prepend>
                <q-icon name="search" />
              </template>
            </q-input>
          </div>

          <!-- Botão adicionar filtro -->
          <div class="col-12 col-sm-2">
            <q-btn
              color="primary"
              icon="add"
              label="Adicionar"
              @click="addFilter"
              :disable="!currentFilter.value || currentFilter.value.trim() === ''"
              :loading="userStore.loading"
              unelevated
              class="full-width"
            />
          </div>
        </div>
      </q-card-section>
    </q-card>

    <!-- Tabela de usuários -->
    <q-card>
      <q-table
        :rows="userStore.users"
        :columns="columns"
        :loading="userStore.loading"
        row-key="id"
        :pagination="pagination"
        @request="onRequest"
        no-data-label="Nenhum usuário encontrado"
        loading-label="Carregando usuários..."
        :rows-per-page-options="[10, 15, 25, 50, 100]"
        binary-state-sort
        hide-pagination
        flat
      >
        <template v-slot:body-cell-tipo_usuario="props">
          <q-td :props="props">
            <q-badge
              :color="props.row.is_admin ? 'negative' : 'primary'"
              :label="props.row.is_admin ? 'Administrador' : 'Usuário'"
            >
              <q-icon
                :name="props.row.is_admin ? 'admin_panel_settings' : 'card_membership'"
                size="14px"
                class="q-mr-xs"
              />
            </q-badge>
          </q-td>
        </template>

        <template v-slot:body-cell-actions="props">
          <q-td :props="props">
            <q-btn
              flat
              dense
              round
              icon="edit"
              color="primary"
              @click="editUser(props.row)"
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
            <!-- Informações de paginação -->
            <div class="col-auto">
              <div class="text-body2 text-grey-7">
                Mostrando
                <strong>{{ startRecord }}</strong>
                até
                <strong>{{ endRecord }}</strong>
                de
                <strong>{{ pagination.rowsNumber }}</strong>
                {{ pagination.rowsNumber === 1 ? 'usuário' : 'usuários' }}
              </div>
            </div>

            <!-- Controles de paginação -->
            <div class="col-auto row items-center q-gutter-sm">
              <!-- Itens por página -->
              <div class="row items-center q-gutter-xs">
                <span class="text-body2 text-grey-7">Itens por página:</span>
                <q-select
                  v-model="pagination.rowsPerPage"
                  :options="[10, 15, 25, 50, 100]"
                  dense
                  outlined
                  style="min-width: 80px"
                  @update:model-value="changeRowsPerPage"
                />
              </div>

              <q-separator vertical />

              <!-- Botões de navegação -->
              <div class="row items-center q-gutter-xs">
                <q-btn
                  flat
                  dense
                  round
                  icon="first_page"
                  :disable="pagination.page === 1 || userStore.loading"
                  @click="goToFirstPage"
                >
                  <q-tooltip>Primeira página</q-tooltip>
                </q-btn>
                <q-btn
                  flat
                  dense
                  round
                  icon="chevron_left"
                  :disable="pagination.page === 1 || userStore.loading"
                  @click="goToPreviousPage"
                >
                  <q-tooltip>Página anterior</q-tooltip>
                </q-btn>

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
                    @keyup.enter="goToPage"
                  />
                  <span class="text-body2">de {{ totalPages }}</span>
                </div>

                <q-btn
                  flat
                  dense
                  round
                  icon="chevron_right"
                  :disable="pagination.page >= totalPages || userStore.loading"
                  @click="goToNextPage"
                >
                  <q-tooltip>Próxima página</q-tooltip>
                </q-btn>
                <q-btn
                  flat
                  dense
                  round
                  icon="last_page"
                  :disable="pagination.page >= totalPages || userStore.loading"
                  @click="goToLastPage"
                >
                  <q-tooltip>Última página</q-tooltip>
                </q-btn>
              </div>
            </div>
          </div>
        </template>
      </q-table>
    </q-card>

    <!-- Diálogo de Impressão -->
    <q-dialog v-model="showPrintDialog" persistent>
      <q-card style="min-width: 400px">
        <q-card-section>
          <div class="text-h6">Selecionar Documento para Impressão</div>
        </q-card-section>

        <q-card-section>
          <div class="text-body2 text-grey-7 q-mb-md">
            Selecione o tipo de documento que deseja imprimir:
          </div>
          <q-list>
            <q-item
              v-for="doc in printDocuments"
              :key="doc.id"
              clickable
              v-ripple
              @click="selectPrintDocument(doc)"
            >
              <q-item-section avatar>
                <q-icon :name="doc.icon" :color="doc.color" />
              </q-item-section>
              <q-item-section>
                <q-item-label>{{ doc.name }}</q-item-label>
                <q-item-label caption>{{ doc.description }}</q-item-label>
              </q-item-section>
            </q-item>
          </q-list>
        </q-card-section>

        <q-card-actions align="right">
          <q-btn flat label="Cancelar" color="grey" v-close-popup />
        </q-card-actions>
      </q-card>
    </q-dialog>

    <!-- Diálogo de Configuração -->
    <q-dialog v-model="showConfigDialog" persistent>
      <q-card style="min-width: 500px">
        <q-card-section>
          <div class="text-h6">Configuração de Colunas</div>
          <div class="text-caption text-grey-7">
            Selecione quais colunas deseja exibir na tabela
          </div>
        </q-card-section>

        <q-card-section>
          <div class="text-body2 text-grey-7 q-mb-md">
            <q-icon name="info" class="q-mr-xs" />
            Use os botões de seta para reordenar as colunas na tabela
          </div>
          <q-list>
            <q-item
              v-for="(col, index) in orderedColumns"
              :key="col.name"
              tag="label"
              v-ripple
              class="q-mb-xs"
              style="border: 1px solid #e0e0e0; border-radius: 4px; cursor: move"
            >
              <q-item-section avatar>
                <q-checkbox
                  v-model="visibleColumns"
                  :val="col.name"
                  @update:model-value="saveColumnConfig"
                />
              </q-item-section>
              <q-item-section>
                <q-item-label>
                  <q-icon name="drag_handle" color="grey-6" size="xs" class="q-mr-xs" />
                  {{ col.label }}
                </q-item-label>
                <q-item-label caption v-if="col.field">
                  Campo: {{ col.field }}
                </q-item-label>
              </q-item-section>
              <q-item-section side>
                <div class="row q-gutter-xs">
                  <q-btn
                    flat
                    dense
                    round
                    icon="arrow_upward"
                    size="sm"
                    color="primary"
                    :disable="index === 0"
                    @click.stop="moveColumnUp(index)"
                  >
                    <q-tooltip>Mover para cima</q-tooltip>
                  </q-btn>
                  <q-btn
                    flat
                    dense
                    round
                    icon="arrow_downward"
                    size="sm"
                    color="primary"
                    :disable="index === orderedColumns.length - 1"
                    @click.stop="moveColumnDown(index)"
                  >
                    <q-tooltip>Mover para baixo</q-tooltip>
                  </q-btn>
                </div>
              </q-item-section>
            </q-item>
          </q-list>
        </q-card-section>

        <q-separator />

        <q-card-section>
          <div class="text-h6 q-mb-md">Campo Padrão de Pesquisa</div>
          <div class="text-body2 text-grey-7 q-mb-md">
            <q-icon name="info" class="q-mr-xs" />
            Selecione o campo que será usado por padrão na busca de usuários
          </div>
          <q-select
            v-model="defaultSearchField"
            :options="searchFieldOptions"
            label="Campo Padrão de Pesquisa"
            outlined
            emit-value
            map-options
            @update:model-value="saveDefaultSearchField"
          />
        </q-card-section>

        <q-card-actions align="right">
          <q-btn
            flat
            label="Selecionar Todos"
            color="primary"
            @click="selectAllColumns"
          />
          <q-btn
            flat
            label="Desselecionar Todos"
            color="primary"
            @click="deselectAllColumns"
          />
          <q-space />
          <q-btn flat label="Fechar" color="grey" v-close-popup />
        </q-card-actions>
      </q-card>
    </q-dialog>
  </q-page>
</template>

<script setup>
import { ref, onMounted, computed, watch } from 'vue'
import { useRouter } from 'vue-router'
import { useQuasar } from 'quasar'
import { useUserStore } from 'stores/user-store'

const router = useRouter()
const $q = useQuasar()
const userStore = useUserStore()

// Sistema de múltiplos filtros
const activeFilters = ref([])
const currentFilter = ref({
  field: 'name',
  operation: 'containing',
  value: '',
})
const defaultSearchField = ref('name')
let searchTimeout = null

const searchFieldOptions = [
  { label: 'Nome', value: 'name' },
  { label: 'E-mail', value: 'email' },
  { label: 'ID', value: 'id' },
]

const searchOperationOptions = [
  { label: 'Contendo', value: 'containing' },
  { label: 'Começa com', value: 'starts_with' },
]

const getSearchPlaceholder = () => {
  const fieldLabel = searchFieldOptions.find((f) => f.value === currentFilter.value.field)?.label || 'valor'
  const operationLabel =
    searchOperationOptions.find((o) => o.value === currentFilter.value.operation)?.label || 'contendo'
  return `Digite o ${fieldLabel.toLowerCase()} ${operationLabel.toLowerCase()}...`
}

const getFilterLabel = (filter) => {
  const fieldLabel = searchFieldOptions.find((f) => f.value === filter.field)?.label || filter.field
  const operationLabel =
    searchOperationOptions.find((o) => o.value === filter.operation)?.label || filter.operation
  return `${fieldLabel} ${operationLabel.toLowerCase()}: "${filter.value}"`
}

const addFilter = () => {
  if (!currentFilter.value.value || currentFilter.value.value.trim() === '') {
    return
  }

  // Adicionar filtro à lista
  activeFilters.value.push({
    field: currentFilter.value.field,
    operation: currentFilter.value.operation,
    value: currentFilter.value.value.trim(),
  })

  // Limpar campo de valor, mas manter campo e operação
  currentFilter.value.value = ''

  // Aplicar busca imediatamente
  handleSearch()
}

const removeFilter = (index) => {
  activeFilters.value.splice(index, 1)
  // Aplicar busca após remover filtro
  handleSearch()
}

const clearAllFilters = () => {
  activeFilters.value = []
  currentFilter.value = {
    field: defaultSearchField.value,
    operation: 'containing',
    value: '',
  }
  handleSearch()
}

// Todas as colunas disponíveis
const allColumns = [
  {
    name: 'id',
    label: 'ID',
    field: 'id',
    align: 'left',
    sortable: true,
  },
  {
    name: 'name',
    label: 'Nome',
    field: 'name',
    align: 'left',
    sortable: true,
  },
  {
    name: 'email',
    label: 'E-mail',
    field: 'email',
    align: 'left',
    sortable: true,
  },
  {
    name: 'tipo_usuario',
    label: 'Tipo de Usuário',
    field: 'is_admin',
    align: 'center',
    sortable: true,
    style: 'width: 180px',
  },
  {
    name: 'email_verified_at',
    label: 'Verificado',
    field: 'email_verified_at',
    align: 'center',
    format: (val) => (val ? 'Sim' : 'Não'),
  },
  {
    name: 'created_at',
    label: 'Criado em',
    field: 'created_at',
    align: 'left',
    format: (val) => (val ? new Date(val).toLocaleDateString('pt-BR') : '-'),
  },
  {
    name: 'actions',
    label: 'Ações',
    field: 'actions',
    align: 'center',
  },
]

// Colunas visíveis e ordem
const visibleColumns = ref([])
const columnOrder = ref([])

// Carregar configuração de colunas do localStorage
const loadColumnConfig = () => {
  const saved = localStorage.getItem('users_table_columns')
  const savedOrder = localStorage.getItem('users_table_column_order')

  if (saved) {
    try {
      visibleColumns.value = JSON.parse(saved)
    } catch {
      // Se houver erro, usar todas as colunas
      visibleColumns.value = allColumns.map((col) => col.name)
    }
  } else {
    // Por padrão, mostrar todas exceto actions (que sempre deve estar visível)
    visibleColumns.value = allColumns
      .filter((col) => col.name !== 'actions')
      .map((col) => col.name)
    visibleColumns.value.push('actions') // Actions sempre visível
  }

  // Carregar ordem das colunas
  if (savedOrder) {
    try {
      columnOrder.value = JSON.parse(savedOrder)
      // Garantir que todas as colunas visíveis estão na ordem
      const missing = visibleColumns.value.filter(
        (name) => !columnOrder.value.includes(name)
      )
      columnOrder.value = [
        ...columnOrder.value.filter((name) => visibleColumns.value.includes(name)),
        ...missing,
      ]
    } catch {
      // Se houver erro, usar ordem padrão
      columnOrder.value = [...visibleColumns.value]
    }
  } else {
    // Ordem padrão baseada na ordem original
    columnOrder.value = allColumns
      .filter((col) => visibleColumns.value.includes(col.name))
      .map((col) => col.name)
  }

  // Carregar campo padrão de pesquisa
  loadDefaultSearchField()
}

// Salvar configuração de colunas
const saveColumnConfig = () => {
  // Garantir que actions sempre está visível
  if (!visibleColumns.value.includes('actions')) {
    visibleColumns.value.push('actions')
    if (!columnOrder.value.includes('actions')) {
      columnOrder.value.push('actions')
    }
  }

  // Atualizar ordem: remover colunas não visíveis e adicionar novas visíveis
  columnOrder.value = columnOrder.value.filter((name) =>
    visibleColumns.value.includes(name)
  )
  const missing = visibleColumns.value.filter(
    (name) => !columnOrder.value.includes(name)
  )
  columnOrder.value.push(...missing)

  localStorage.setItem('users_table_columns', JSON.stringify(visibleColumns.value))
  localStorage.setItem('users_table_column_order', JSON.stringify(columnOrder.value))
}

// Carregar campo padrão de pesquisa do localStorage
const loadDefaultSearchField = () => {
  const saved = localStorage.getItem('users_default_search_field')
  if (saved) {
    try {
      const field = JSON.parse(saved)
      if (searchFieldOptions.find((f) => f.value === field)) {
        defaultSearchField.value = field
        currentFilter.value.field = field
      }
    } catch {
      // Se houver erro, usar padrão
      defaultSearchField.value = 'name'
      currentFilter.value.field = 'name'
    }
  } else {
    // Usar padrão
    defaultSearchField.value = 'name'
    currentFilter.value.field = 'name'
  }
}

// Salvar campo padrão de pesquisa
const saveDefaultSearchField = () => {
  localStorage.setItem('users_default_search_field', JSON.stringify(defaultSearchField.value))
  // Aplicar imediatamente ao campo de pesquisa atual
  currentFilter.value.field = defaultSearchField.value
}

// Colunas ordenadas para exibição no diálogo
const orderedColumns = computed(() => {
  // Criar mapa de ordem
  const orderMap = new Map()
  columnOrder.value.forEach((name, index) => {
    orderMap.set(name, index)
  })

  // Ordenar todas as colunas baseado na ordem salva
  return allColumns
    .filter((col) => visibleColumns.value.includes(col.name))
    .sort((a, b) => {
      const orderA = orderMap.get(a.name) ?? 999
      const orderB = orderMap.get(b.name) ?? 999
      return orderA - orderB
    })
})

// Colunas filtradas e ordenadas para a tabela
const columns = computed(() => {
  const visible = allColumns.filter((col) => visibleColumns.value.includes(col.name))
  // Ordenar baseado na ordem salva
  return visible.sort((a, b) => {
    const indexA = columnOrder.value.indexOf(a.name)
    const indexB = columnOrder.value.indexOf(b.name)
    if (indexA === -1 && indexB === -1) return 0
    if (indexA === -1) return 1
    if (indexB === -1) return -1
    return indexA - indexB
  })
})

// Funções para mover colunas
const moveColumnUp = (index) => {
  if (index > 0) {
    const temp = columnOrder.value[index]
    columnOrder.value[index] = columnOrder.value[index - 1]
    columnOrder.value[index - 1] = temp
    saveColumnConfig()
  }
}

const moveColumnDown = (index) => {
  if (index < columnOrder.value.length - 1) {
    const temp = columnOrder.value[index]
    columnOrder.value[index] = columnOrder.value[index + 1]
    columnOrder.value[index + 1] = temp
    saveColumnConfig()
  }
}

// Diálogos
const showPrintDialog = ref(false)
const showConfigDialog = ref(false)

// Documentos de impressão (será configurado futuramente)
const printDocuments = ref([
  {
    id: 1,
    name: 'Lista de Usuários',
    description: 'Imprime a lista completa de usuários',
    icon: 'list',
    color: 'primary',
  },
  {
    id: 2,
    name: 'Relatório Detalhado',
    description: 'Relatório completo com todas as informações',
    icon: 'description',
    color: 'secondary',
  },
  {
    id: 3,
    name: 'Relatório Resumido',
    description: 'Relatório com informações básicas',
    icon: 'summarize',
    color: 'info',
  },
])

const pagination = ref({
  page: 1,
  rowsPerPage: 15,
  rowsNumber: 0,
  sortBy: 'id',
  descending: false,
})

// Computed para informações de paginação
const totalPages = computed(() => {
  return Math.ceil(pagination.value.rowsNumber / pagination.value.rowsPerPage) || 1
})

const startRecord = computed(() => {
  if (pagination.value.rowsNumber === 0) return 0
  return (pagination.value.page - 1) * pagination.value.rowsPerPage + 1
})

const endRecord = computed(() => {
  const end = pagination.value.page * pagination.value.rowsPerPage
  return end > pagination.value.rowsNumber
    ? pagination.value.rowsNumber
    : end
})

const currentPageInput = ref(1)

// Sincronizar input com paginação
watch(
  () => pagination.value.page,
  (newPage) => {
    currentPageInput.value = newPage
  },
  { immediate: true }
)

const handleSearch = () => {
  if (searchTimeout) {
    clearTimeout(searchTimeout)
  }
  searchTimeout = setTimeout(() => {
    // Resetar para primeira página ao buscar
    pagination.value.page = 1
    currentPageInput.value = 1
    fetchUsers()
  }, 500)
}

const fetchUsers = async (props = {}) => {
  const params = {
    page: props.pagination?.page || pagination.value.page,
    per_page: props.pagination?.rowsPerPage || pagination.value.rowsPerPage,
  }

  // Enviar múltiplos filtros
  if (activeFilters.value.length > 0) {
    params.filters = activeFilters.value.map((filter) => ({
      field: filter.field,
      operation: filter.operation,
      value: filter.value,
    }))
  }

  const result = await userStore.fetchUsers(params)

  if (result.success) {
    pagination.value.rowsNumber = userStore.pagination.total
    pagination.value.page = userStore.pagination.page
    pagination.value.rowsPerPage = userStore.pagination.perPage
  } else {
    $q.notify({
      type: 'negative',
      message: result.message || 'Erro ao carregar usuários',
      position: 'top',
    })
  }
}

const onRequest = (props) => {
  pagination.value = props.pagination
  currentPageInput.value = props.pagination.page
  fetchUsers(props)
}

const changeRowsPerPage = (rowsPerPage) => {
  pagination.value.rowsPerPage = rowsPerPage
  pagination.value.page = 1
  currentPageInput.value = 1
  fetchUsers()
}

const goToPage = (page) => {
  const pageNum = typeof page === 'number' ? page : parseInt(page)
  if (pageNum >= 1 && pageNum <= totalPages.value && pageNum !== pagination.value.page) {
    pagination.value.page = pageNum
    currentPageInput.value = pageNum
    fetchUsers()
  } else {
    // Resetar se inválido
    currentPageInput.value = pagination.value.page
  }
}

const goToFirstPage = () => {
  if (pagination.value.page > 1) {
    pagination.value.page = 1
    currentPageInput.value = 1
    fetchUsers()
  }
}

const goToPreviousPage = () => {
  if (pagination.value.page > 1) {
    pagination.value.page--
    currentPageInput.value = pagination.value.page
    fetchUsers()
  }
}

const goToNextPage = () => {
  if (pagination.value.page < totalPages.value) {
    pagination.value.page++
    currentPageInput.value = pagination.value.page
    fetchUsers()
  }
}

const goToLastPage = () => {
  if (pagination.value.page < totalPages.value) {
    pagination.value.page = totalPages.value
    currentPageInput.value = totalPages.value
    fetchUsers()
  }
}

const goToCreate = () => {
  router.push('/dashboard/users/create')
}

const editUser = (user) => {
  router.push(`/dashboard/users/${user.id}/edit`)
}

const confirmDelete = (user) => {
  $q.dialog({
    title: 'Confirmar exclusão',
    message: `Deseja realmente excluir o usuário "${user.name}"?`,
    cancel: true,
    persistent: true,
  }).onOk(async () => {
    const result = await userStore.deleteUser(user.id)
    if (result.success) {
      $q.notify({
        type: 'positive',
        message: 'Usuário excluído com sucesso',
        position: 'top',
      })
      fetchUsers()
    } else {
      $q.notify({
        type: 'negative',
        message: result.message || 'Erro ao excluir usuário',
        position: 'top',
      })
    }
  })
}

// Funções de impressão
const openPrintDialog = () => {
  showPrintDialog.value = true
}

const selectPrintDocument = (doc) => {
  $q.notify({
    type: 'info',
    message: `Documento "${doc.name}" selecionado. Funcionalidade será implementada em breve.`,
    position: 'top',
  })
  showPrintDialog.value = false
}

// Funções de exportação
const exportToExcel = async () => {
  try {
    // Buscar todos os usuários sem paginação para exportar
    const params = {
      per_page: 10000, // Buscar muitos registros
    }

    // Aplicar filtros ativos na exportação
    if (activeFilters.value.length > 0) {
      params.filters = activeFilters.value.map((filter) => ({
        field: filter.field,
        operation: filter.operation,
        value: filter.value,
      }))
    }

    const result = await userStore.fetchUsers(params)

    if (!result.success) {
      $q.notify({
        type: 'negative',
        message: 'Erro ao buscar dados para exportação',
        position: 'top',
      })
      return
    }

    // Preparar dados para Excel
    const data = userStore.users.map((user) => ({
      ID: user.id,
      Nome: user.name,
      'E-mail': user.email,
      Verificado: user.email_verified_at ? 'Sim' : 'Não',
      'Criado em': user.created_at
        ? new Date(user.created_at).toLocaleDateString('pt-BR')
        : '-',
    }))

    // Criar CSV (simples, sem biblioteca externa)
    const headers = Object.keys(data[0] || {})
    const csvContent = [
      headers.join(','),
      ...data.map((row) =>
        headers
          .map((header) => {
            const value = row[header]
            // Escapar vírgulas e aspas
            return typeof value === 'string' && (value.includes(',') || value.includes('"'))
              ? `"${value.replace(/"/g, '""')}"`
              : value
          })
          .join(',')
      ),
    ].join('\n')

    // Criar blob e download
    const blob = new Blob(['\ufeff' + csvContent], { type: 'text/csv;charset=utf-8;' })
    const link = document.createElement('a')
    const url = URL.createObjectURL(blob)
    link.setAttribute('href', url)
    link.setAttribute('download', `usuarios_${new Date().toISOString().split('T')[0]}.csv`)
    link.style.visibility = 'hidden'
    document.body.appendChild(link)
    link.click()
    document.body.removeChild(link)

    $q.notify({
      type: 'positive',
      message: 'Dados exportados com sucesso!',
      position: 'top',
    })

    // Recarregar dados com paginação normal
    fetchUsers()
  } catch (error) {
    console.error('Erro ao exportar:', error)
    $q.notify({
      type: 'negative',
      message: 'Erro ao exportar dados',
      position: 'top',
    })
  }
}

// Funções de configuração
const openConfigDialog = () => {
  // Sincronizar ordem ao abrir o diálogo
  columnOrder.value = columnOrder.value.filter((name) =>
    visibleColumns.value.includes(name)
  )
  const missing = visibleColumns.value.filter(
    (name) => !columnOrder.value.includes(name)
  )
  columnOrder.value.push(...missing)
  saveColumnConfig()
  showConfigDialog.value = true
}

const selectAllColumns = () => {
  visibleColumns.value = allColumns.map((col) => col.name)
  saveColumnConfig()
}

const deselectAllColumns = () => {
  visibleColumns.value = ['actions'] // Manter apenas actions
  saveColumnConfig()
}

onMounted(() => {
  loadColumnConfig()
  fetchUsers()
})
</script>

