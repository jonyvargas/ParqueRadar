<template>
  <q-page class="q-pa-md">
    <div class="row q-mb-md items-center justify-between">
      <div class="col-auto">
        <div class="text-h5">Gerenciar Planos</div>
        <div class="text-caption text-grey-7">Lista de planos cadastrados</div>
      </div>
      <div class="col-auto row q-gutter-sm">
        <q-btn
          color="primary"
          icon="add"
          label="Novo Plano"
          @click="goToCreate"
          unelevated
        />
      </div>
    </div>

    <!-- Filtros -->
    <q-card class="q-mb-md">
      <q-card-section>
        <div class="row q-gutter-md items-end">
          <div class="col-12 col-sm-4">
            <q-input
              v-model="search"
              placeholder="Buscar por nome ou descrição..."
              outlined
              dense
              clearable
              @keyup.enter="loadPlanos"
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
              @update:model-value="loadPlanos"
            />
          </div>
          <div class="col-12 col-sm-2">
            <q-btn
              color="primary"
              icon="search"
              label="Buscar"
              @click="loadPlanos"
              :loading="planStore.loading"
              unelevated
              class="full-width"
            />
          </div>
        </div>
      </q-card-section>
    </q-card>

    <!-- Tabela -->
    <q-card>
      <q-table
        :rows="planStore.planos"
        :columns="columns"
        :loading="planStore.loading"
        row-key="id"
        :pagination="pagination"
        @request="onRequest"
        no-data-label="Nenhum plano encontrado"
        loading-label="Carregando planos..."
        :rows-per-page-options="[10, 15, 25, 50]"
        binary-state-sort
        hide-pagination
        flat
      >
        <template v-slot:body-cell-preco="props">
          <q-td :props="props">
            <strong>
              {{ props.row.moeda }}
              {{ (props.row.preco_centavos / 100).toFixed(2) }}
            </strong>
          </q-td>
        </template>

        <template v-slot:body-cell-tipo_cobranca="props">
          <q-td :props="props">
            <q-badge
              :color="getTipoCobrancaColor(props.value)"
              :label="getTipoCobrancaLabel(props.value)"
            />
          </q-td>
        </template>

        <template v-slot:body-cell-ativo="props">
          <q-td :props="props">
            <q-badge :color="props.value ? 'positive' : 'negative'">
              {{ props.value ? 'Ativo' : 'Inativo' }}
            </q-badge>
          </q-td>
        </template>

        <template v-slot:body-cell-destaque="props">
          <q-td :props="props">
            <q-icon
              :name="props.value ? 'star' : 'star_border'"
              :color="props.value ? 'amber' : 'grey'"
              size="20px"
            />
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
              @click="editPlan(props.row)"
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
                {{ pagination.rowsNumber === 1 ? 'plano' : 'planos' }}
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
  </q-page>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useQuasar } from 'quasar'
import { usePlanStore } from 'src/stores/plan-store'

const router = useRouter()
const $q = useQuasar()
const planStore = usePlanStore()

const search = ref('')
const filterAtivo = ref(null)
const currentPageInput = ref(1)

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
    name: 'nome',
    label: 'Nome',
    field: 'nome',
    align: 'left',
    sortable: true,
  },
  {
    name: 'titulo_exibicao',
    label: 'Título',
    field: 'titulo_exibicao',
    align: 'left',
    sortable: true,
  },
  {
    name: 'preco',
    label: 'Preço',
    field: 'preco_centavos',
    align: 'center',
    sortable: true,
    style: 'width: 120px',
  },
  {
    name: 'tipo_cobranca',
    label: 'Tipo',
    field: 'tipo_cobranca',
    align: 'center',
    sortable: true,
    style: 'width: 130px',
  },
  {
    name: 'duracao_em_dias',
    label: 'Duração (dias)',
    field: 'duracao_em_dias',
    align: 'center',
    sortable: true,
    style: 'width: 120px',
  },
  {
    name: 'ativo',
    label: 'Situação',
    field: 'ativo',
    align: 'center',
    sortable: true,
    style: 'width: 100px',
  },
  {
    name: 'destaque',
    label: 'Destaque',
    field: 'destaque',
    align: 'center',
    sortable: true,
    style: 'width: 80px',
  },
  {
    name: 'ordem',
    label: 'Ordem',
    field: 'ordem',
    align: 'center',
    sortable: true,
    style: 'width: 80px',
  },
  {
    name: 'actions',
    label: 'Ações',
    field: 'actions',
    align: 'center',
    sortable: false,
    style: 'width: 120px',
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
  return Math.ceil(pagination.value.rowsNumber / pagination.value.rowsPerPage)
})

const loadPlanos = async () => {
  const params = {
    page: pagination.value.page,
    per_page: pagination.value.rowsPerPage,
  }

  if (search.value) {
    // Fazer busca manual no frontend já que a API admin pode não ter filtro de busca
    // Se a API tiver, pode adicionar aqui
  }

  if (filterAtivo.value !== null) {
    params.ativo = filterAtivo.value
  }

  const result = await planStore.fetchPlanos(params)
  if (result.success) {
    // Filtrar por busca localmente se necessário
    if (search.value) {
      const searchLower = search.value.toLowerCase()
      planStore.planos = planStore.planos.filter(
        (p) =>
          p.nome.toLowerCase().includes(searchLower) ||
          (p.descricao &&
            p.descricao.toLowerCase().includes(searchLower)) ||
          (p.titulo_exibicao &&
            p.titulo_exibicao.toLowerCase().includes(searchLower))
      )
    }
    pagination.value.rowsNumber = planStore.planos.length
  } else {
    $q.notify({
      type: 'negative',
      message: result.message || 'Erro ao carregar planos',
    })
  }
}

const onRequest = (props) => {
  pagination.value = props.pagination
  loadPlanos()
}

const changeRowsPerPage = () => {
  pagination.value.page = 1
  loadPlanos()
}

const goToFirstPage = () => {
  pagination.value.page = 1
  currentPageInput.value = 1
  loadPlanos()
}

const goToPreviousPage = () => {
  if (pagination.value.page > 1) {
    pagination.value.page--
    currentPageInput.value = pagination.value.page
    loadPlanos()
  }
}

const goToNextPage = () => {
  if (pagination.value.page < totalPages.value) {
    pagination.value.page++
    currentPageInput.value = pagination.value.page
    loadPlanos()
  }
}

const goToLastPage = () => {
  pagination.value.page = totalPages.value
  currentPageInput.value = totalPages.value
  loadPlanos()
}

const goToPage = () => {
  const page = parseInt(currentPageInput.value)
  if (page >= 1 && page <= totalPages.value) {
    pagination.value.page = page
    loadPlanos()
  } else {
    currentPageInput.value = pagination.value.page
  }
}

const goToCreate = () => {
  router.push('/dashboard/admin/planos/create')
}

const editPlan = (plan) => {
  router.push(`/dashboard/admin/planos/${plan.id}/edit`)
}

const confirmDelete = (plan) => {
  $q.dialog({
    title: 'Confirmar exclusão',
    message: `Deseja realmente excluir o plano "${plan.nome}"?`,
    cancel: true,
    persistent: true,
  }).onOk(async () => {
    const result = await planStore.deletePlan(plan.id)
    if (result.success) {
      $q.notify({
        type: 'positive',
        message: 'Plano excluído com sucesso!',
      })
      loadPlanos()
    } else {
      $q.notify({
        type: 'negative',
        message: result.message || 'Erro ao excluir plano',
      })
    }
  })
}

const getTipoCobrancaLabel = (tipo) => {
  const labels = {
    DIAS: 'Dias',
    MENSAL: 'Mensal',
    ANUAL: 'Anual',
    VITALICIO: 'Vitalício',
  }
  return labels[tipo] || tipo
}

const getTipoCobrancaColor = (tipo) => {
  const colors = {
    DIAS: 'info',
    MENSAL: 'primary',
    ANUAL: 'positive',
    VITALICIO: 'amber',
  }
  return colors[tipo] || 'grey'
}

onMounted(() => {
  loadPlanos()
})
</script>
