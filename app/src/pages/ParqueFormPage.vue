<template>
  <q-page class="q-pa-md">
    <div class="row q-mb-md items-center justify-between">
      <div class="col-auto row items-center">
        <q-btn flat dense round icon="arrow_back" @click="goBack" class="q-mr-sm" />
        <div>
          <div class="text-h5">
            {{ isEdit ? 'Editar Parque / Atração' : 'Novo Parque / Atração' }}
          </div>
          <div class="text-caption text-grey-7">
            {{ isEdit ? 'Edite as informações do parque / atração' : 'Preencha os dados do novo parque / atração' }}
          </div>
        </div>
      </div>
    </div>

    <q-card>
      <q-tabs
        v-model="tab"
        dense
        class="text-grey"
        active-color="primary"
        indicator-color="primary"
        align="justify"
        narrow-indicator
      >
        <q-tab name="formulario" label="Formulário" icon="edit" />
        <q-tab
          v-if="isEdit && form.park_id"
          name="informacoes"
          label="Informações"
          icon="info"
        />
      </q-tabs>

      <q-separator />

      <q-tab-panels v-model="tab" animated>
        <!-- Aba de Formulário -->
        <q-tab-panel name="formulario">
          <q-form @submit="onSubmit" class="q-gutter-md">
          <q-select
            v-model="form.destino_id"
            :options="destinosOptions"
            label="Destino *"
            :rules="[(val) => !!val || 'Destino é obrigatório']"
            outlined
            emit-value
            map-options
            :loading="destinoStore.loading || parqueStore.loading"
            :disable="isEdit"
          >
            <template v-slot:prepend>
              <q-icon name="place" />
            </template>
          </q-select>

          <q-input
            v-model="form.park_name"
            label="Nome do Parque / Atração *"
            :rules="[(val) => !!val || 'Nome é obrigatório']"
            outlined
            :loading="parqueStore.loading"
          >
            <template v-slot:prepend>
              <q-icon name="attractions" />
            </template>
          </q-input>

          <q-input
            v-model="form.park_slug"
            label="Slug"
            hint="Versão amigável para URLs (opcional)"
            outlined
            :loading="parqueStore.loading"
          >
            <template v-slot:prepend>
              <q-icon name="link" />
            </template>
          </q-input>

          <q-input
            v-model="form.timezone"
            label="Fuso Horário"
            hint="Ex: America/Sao_Paulo"
            outlined
            :loading="parqueStore.loading"
          >
            <template v-slot:prepend>
              <q-icon name="schedule" />
            </template>
          </q-input>

          <q-input
            v-model="form.park_id"
            label="ID da API"
            hint="ID do parque na API ThemeParks (opcional)"
            outlined
            :loading="parqueStore.loading"
            :disable="isEdit"
          >
            <template v-slot:prepend>
              <q-icon name="tag" />
            </template>
          </q-input>

          <q-toggle
            v-model="form.ativo"
            label="Ativo"
            :true-value="true"
            :false-value="false"
            color="positive"
          />

          <div v-if="error" class="text-negative text-caption q-mt-sm">
            {{ error }}
          </div>

          <div class="row q-mt-lg justify-end">
            <q-btn
              flat
              label="Cancelar"
              @click="goBack"
              class="q-mr-sm"
              :disable="parqueStore.loading"
            />
            <q-btn
              type="submit"
              :label="isEdit ? 'Atualizar' : 'Criar'"
              color="primary"
              :loading="parqueStore.loading"
              unelevated
            />
          </div>
          </q-form>
        </q-tab-panel>

        <!-- Aba de Informações -->
        <q-tab-panel v-if="isEdit && form.park_id" name="informacoes">
          <div class="row q-mb-md justify-end">
            <q-btn
              color="primary"
              icon="refresh"
              label="Atualizar Todos"
              @click="loadAllInfo"
              :loading="loadingAll"
              unelevated
            />
          </div>
          <div class="q-gutter-md">
            <!-- Seção: Documentos -->
            <q-card>
              <q-card-section>
                <div class="row items-center q-mb-md">
                  <div class="col">
                    <div class="text-h6">Documentos</div>
                    <div class="text-caption text-grey-7">
                      Informações básicas do parque / atração
                    </div>
                  </div>
                  <div class="col-auto">
                    <q-btn
                      color="primary"
                      icon="refresh"
                      label="Atualizar"
                      @click="loadDocumentos"
                      :loading="loadingDocumentos"
                      outline
                      dense
                    />
                  </div>
                </div>
                <q-separator class="q-mb-md" />
                <div v-if="loadingDocumentos" class="text-center q-pa-md">
                  <q-spinner color="primary" size="3em" />
                  <div class="text-body2 q-mt-md">Carregando documentos...</div>
                </div>
                <div v-else-if="documentosError" class="text-negative q-pa-md">
                  {{ documentosError }}
                </div>
                <div v-else-if="documentosRows.length > 0">
                  <q-table
                    :rows="documentosRows"
                    :columns="documentosColumns"
                    :loading="loadingDocumentos"
                    row-key="key"
                    flat
                    dense
                    hide-pagination
                  >
                    <template v-slot:body-cell-value="props">
                      <q-td :props="props">
                        <div v-if="typeof props.value === 'object' && props.value !== null">
                          <pre class="q-ma-none" style="font-size: 0.85em;">{{ JSON.stringify(props.value, null, 2) }}</pre>
                        </div>
                        <div v-else>{{ props.value }}</div>
                      </q-td>
                    </template>
                  </q-table>
                </div>
                <div v-else-if="documentos" class="text-grey-6 text-center q-pa-md">
                  Nenhum dado disponível
                </div>
                <div v-else class="text-grey-6 text-center q-pa-md">
                  Clique em "Atualizar" para carregar os documentos
                </div>
              </q-card-section>
            </q-card>

            <!-- Seção: Detalhes -->
            <q-card>
              <q-card-section>
                <div class="row items-center q-mb-md">
                  <div class="col">
                    <div class="text-h6">Detalhes</div>
                    <div class="text-caption text-grey-7">
                      Informações sobre filhos/entidades relacionadas
                    </div>
                  </div>
                  <div class="col-auto">
                    <q-btn
                      color="primary"
                      icon="refresh"
                      label="Atualizar"
                      @click="loadDetalhes"
                      :loading="loadingDetalhes"
                      outline
                      dense
                    />
                  </div>
                </div>
                <q-separator class="q-mb-md" />
                <div v-if="loadingDetalhes" class="text-center q-pa-md">
                  <q-spinner color="primary" size="3em" />
                  <div class="text-body2 q-mt-md">Carregando detalhes...</div>
                </div>
                <div v-else-if="detalhesError" class="text-negative q-pa-md">
                  {{ detalhesError }}
                </div>
                <div v-else-if="detalhesRows.length > 0">
                  <q-table
                    :rows="detalhesRows"
                    :columns="detalhesColumns"
                    :loading="loadingDetalhes"
                    row-key="id"
                    flat
                    dense
                    hide-pagination
                  >
                    <template v-slot:body="props">
                      <!-- Linha principal da atração -->
                      <q-tr :props="props">
                        <q-td key="id" :props="props">{{ props.row.id }}</q-td>
                        <q-td key="name" :props="props">{{ props.row.name }}</q-td>
                        <q-td key="entityType" :props="props">
                          {{ props.row.entityType }}
                        </q-td>
                        <q-td key="location" :props="props">
                          <div v-if="props.row.location">
                            Lat: {{ props.row.location.latitude }}, Lng: {{ props.row.location.longitude }}
                          </div>
                          <span v-else class="text-grey-5">-</span>
                        </q-td>
                        <q-td key="timezone" :props="props">
                          {{ props.row.timezone }}
                        </q-td>
                        <q-td key="actions" :props="props" auto-width>
                          <q-btn
                            flat
                            dense
                            round
                            icon="schedule"
                            color="primary"
                            @click.stop="toggleDetalheLive(props.row)"
                          >
                            <q-tooltip>Ver tempos</q-tooltip>
                          </q-btn>
                        </q-td>
                      </q-tr>

                      <!-- Linha expandida com grid de tempos -->
                      <q-tr
                        v-if="detalhesLiveMap[props.row.id]?.expanded"
                        :props="props"
                      >
                        <q-td :colspan="detalhesColumns.length + 1">
                          <div class="q-ml-xl q-mt-sm q-mb-md">
                            <div
                              v-if="detalhesLiveMap[props.row.id].loading"
                              class="text-center q-pa-md"
                            >
                              <q-spinner color="primary" size="2em" />
                              <div class="text-body2 q-mt-sm">
                                Carregando tempos da atração...
                              </div>
                            </div>

                            <div
                              v-else-if="detalhesLiveMap[props.row.id].error"
                              class="text-negative q-pa-md"
                            >
                              {{ detalhesLiveMap[props.row.id].error }}
                            </div>

                            <div
                              v-else-if="detalhesLiveMap[props.row.id].rows.length > 0"
                            >
                              <q-table
                                :rows="detalhesLiveMap[props.row.id].rows"
                                :columns="detalhesLiveColumns"
                                row-key="startTime"
                                flat
                                dense
                                hide-pagination
                              >
                                <template v-slot:body-cell-startTime="p">
                                  <q-td :props="p">
                                    {{
                                      p.value
                                        ? new Date(p.value).toLocaleString('pt-BR')
                                        : '-'
                                    }}
                                  </q-td>
                                </template>
                                <template v-slot:body-cell-endTime="p">
                                  <q-td :props="p">
                                    {{
                                      p.value
                                        ? new Date(p.value).toLocaleString('pt-BR')
                                        : '-'
                                    }}
                                  </q-td>
                                </template>
                              </q-table>
                            </div>

                            <div
                              v-else
                              class="text-grey-6 text-center q-pa-sm"
                            >
                              Nenhuma informação de tempo disponível para esta atração.
                            </div>
                          </div>
                        </q-td>
                      </q-tr>
                    </template>
                  </q-table>
                </div>
                <div v-else-if="detalhes" class="text-grey-6 text-center q-pa-md">
                  Nenhum dado disponível
                </div>
                <div v-else class="text-grey-6 text-center q-pa-md">
                  Clique em "Atualizar" para carregar os detalhes
                </div>
              </q-card-section>
            </q-card>

            <!-- Seção: Agendamentos -->
            <q-card>
              <q-card-section>
                <div class="row items-center q-mb-md">
                  <div class="col">
                    <div class="text-h6">Agendamentos</div>
                    <div class="text-caption text-grey-7">
                      Horários e agendamentos do parque / atração
                    </div>
                  </div>
                  <div class="col-auto row q-gutter-sm">
                    <q-btn
                      color="info"
                      icon="schedule"
                      label="Próximos"
                      @click="loadAgendamentosUpcoming"
                      :loading="loadingAgendamentosUpcoming"
                      outline
                      dense
                    />
                    <q-input
                      v-model="scheduleYear"
                      label="Ano"
                      type="number"
                      outlined
                      dense
                      style="width: 100px"
                    />
                    <q-input
                      v-model="scheduleMonth"
                      label="Mês"
                      type="number"
                      min="1"
                      max="12"
                      outlined
                      dense
                      style="width: 100px"
                    />
                    <q-btn
                      color="primary"
                      icon="refresh"
                      label="Atualizar"
                      @click="loadAgendamentos"
                      :loading="loadingAgendamentos"
                      outline
                      dense
                    />
                  </div>
                </div>
                <q-separator class="q-mb-md" />
                <div v-if="loadingAgendamentos" class="text-center q-pa-md">
                  <q-spinner color="primary" size="3em" />
                  <div class="text-body2 q-mt-md">Carregando agendamentos...</div>
                </div>
                <q-tabs
                  v-model="scheduleTab"
                  dense
                  class="q-mb-md"
                  active-color="primary"
                  indicator-color="primary"
                >
                  <q-tab name="all" label="Todos" />
                  <q-tab name="upcoming" label="Próximos" />
                </q-tabs>

                <q-tab-panels v-model="scheduleTab" animated>
                  <!-- Tab: Todos os Agendamentos -->
                  <q-tab-panel name="all">
                    <div v-if="loadingAgendamentos" class="text-center q-pa-md">
                      <q-spinner color="primary" size="3em" />
                      <div class="text-body2 q-mt-md">Carregando agendamentos...</div>
                    </div>
                    <div v-else-if="agendamentosError" class="text-negative q-pa-md">
                      {{ agendamentosError }}
                    </div>
                    <div v-else-if="agendamentosRows.length > 0">
                      <q-table
                        :rows="agendamentosRows"
                        :columns="agendamentosColumns"
                        :loading="loadingAgendamentos"
                        row-key="date"
                        flat
                        dense
                        hide-pagination
                      >
                        <template v-slot:body-cell-openingTime="props">
                          <q-td :props="props">
                            {{ props.value ? new Date(props.value).toLocaleString('pt-BR') : '-' }}
                          </q-td>
                        </template>
                        <template v-slot:body-cell-closingTime="props">
                          <q-td :props="props">
                            {{ props.value ? new Date(props.value).toLocaleString('pt-BR') : '-' }}
                          </q-td>
                        </template>
                      </q-table>
                    </div>
                    <div v-else-if="agendamentos" class="text-grey-6 text-center q-pa-md">
                      Nenhum dado disponível
                    </div>
                    <div v-else class="text-grey-6 text-center q-pa-md">
                      Clique em "Atualizar" para carregar os agendamentos
                    </div>
                  </q-tab-panel>

                  <!-- Tab: Próximos Agendamentos -->
                  <q-tab-panel name="upcoming">
                    <div v-if="loadingAgendamentosUpcoming" class="text-center q-pa-md">
                      <q-spinner color="primary" size="3em" />
                      <div class="text-body2 q-mt-md">Carregando próximos agendamentos...</div>
                    </div>
                    <div v-else-if="agendamentosUpcomingError" class="text-negative q-pa-md">
                      {{ agendamentosUpcomingError }}
                    </div>
                    <div v-else-if="agendamentosUpcomingRows.length > 0">
                      <q-table
                        :rows="agendamentosUpcomingRows"
                        :columns="agendamentosColumns"
                        :loading="loadingAgendamentosUpcoming"
                        row-key="date"
                        flat
                        dense
                        hide-pagination
                      >
                        <template v-slot:body-cell-openingTime="props">
                          <q-td :props="props">
                            {{ props.value ? new Date(props.value).toLocaleString('pt-BR') : '-' }}
                          </q-td>
                        </template>
                        <template v-slot:body-cell-closingTime="props">
                          <q-td :props="props">
                            {{ props.value ? new Date(props.value).toLocaleString('pt-BR') : '-' }}
                          </q-td>
                        </template>
                      </q-table>
                    </div>
                    <div v-else-if="agendamentosUpcoming" class="text-grey-6 text-center q-pa-md">
                      Nenhum agendamento futuro disponível
                    </div>
                    <div v-else class="text-grey-6 text-center q-pa-md">
                      Clique em "Próximos" para carregar os próximos agendamentos
                    </div>
                  </q-tab-panel>
                </q-tab-panels>
              </q-card-section>
            </q-card>
          </div>
        </q-tab-panel>
      </q-tab-panels>
    </q-card>
  </q-page>
</template>

<script setup>
import { ref, computed, onMounted, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useQuasar } from 'quasar'
import { useParqueStore } from 'src/stores/parque-store'
import { useDestinoStore } from 'src/stores/destino-store'

const route = useRoute()
const router = useRouter()
const $q = useQuasar()
const parqueStore = useParqueStore()
const destinoStore = useDestinoStore()

const isEdit = computed(() => !!route.params.id)
const parqueId = computed(() => route.params.id)
const tab = ref('formulario')
const scheduleTab = ref('all')

const form = ref({
  park_name: '',
  park_slug: '',
  timezone: '',
  park_id: '',
  destino_id: null,
  ativo: true,
})

const destinosOptions = ref([])
const error = ref('')

// Estados para informações da API
const documentos = ref(null)
const loadingDocumentos = ref(false)
const documentosError = ref('')

const detalhes = ref(null)
const loadingDetalhes = ref(false)
const detalhesError = ref('')

const tempos = ref(null)
const loadingTempos = ref(false)
const temposError = ref('')

const agendamentos = ref(null)
const loadingAgendamentos = ref(false)
const agendamentosError = ref('')
const agendamentosUpcoming = ref(null)
const loadingAgendamentosUpcoming = ref(false)
const agendamentosUpcomingError = ref('')
const scheduleYear = ref(new Date().getFullYear())
const scheduleMonth = ref(new Date().getMonth() + 1)
const loadingAll = ref(false)

// Dados processados para tabelas
const documentosRows = computed(() => {
  if (!documentos.value) return []
  return objectToRows(documentos.value)
})

const detalhesRows = computed(() => {
  if (!detalhes.value) return []
  // Se for um objeto com propriedade children ou similar
  if (detalhes.value.children && Array.isArray(detalhes.value.children)) {
    return detalhes.value.children
  }
  // Se for um array direto
  if (Array.isArray(detalhes.value)) {
    return detalhes.value
  }
  // Se for um objeto único, converter para array
  return [detalhes.value]
})

// Mapa com dados ao vivo por entidade (atração)
const detalhesLiveMap = ref({})

const agendamentosRows = computed(() => {
  if (!agendamentos.value) return []
  // Se for um objeto com propriedade schedule ou similar
  if (agendamentos.value.schedule && Array.isArray(agendamentos.value.schedule)) {
    return agendamentos.value.schedule
  }
  // Se for um array direto
  if (Array.isArray(agendamentos.value)) {
    return agendamentos.value
  }
  // Se for um objeto único, converter para array
  return [agendamentos.value]
})

const agendamentosUpcomingRows = computed(() => {
  if (!agendamentosUpcoming.value) return []
  // Se for um objeto com propriedade schedule ou similar
  if (agendamentosUpcoming.value.schedule && Array.isArray(agendamentosUpcoming.value.schedule)) {
    return agendamentosUpcoming.value.schedule
  }
  // Se for um array direto
  if (Array.isArray(agendamentosUpcoming.value)) {
    return agendamentosUpcoming.value
  }
  // Se for um objeto único, converter para array
  return [agendamentosUpcoming.value]
})

// Colunas das tabelas
const documentosColumns = [
  { name: 'key', label: 'Campo', field: 'key', align: 'left', sortable: true },
  { name: 'value', label: 'Valor', field: 'value', align: 'left', sortable: false },
]

const detalhesColumns = [
  { name: 'id', label: 'ID', field: 'id', align: 'left', sortable: true },
  { name: 'name', label: 'Nome', field: 'name', align: 'left', sortable: true },
  { name: 'entityType', label: 'Tipo', field: 'entityType', align: 'left', sortable: true },
  { name: 'location', label: 'Localização', field: 'location', align: 'left', sortable: false },
  { name: 'timezone', label: 'Fuso Horário', field: 'timezone', align: 'left', sortable: true },
  { name: 'actions', label: 'Tempos', field: 'actions', align: 'center', sortable: false },
]

const detalhesLiveColumns = [
  { name: 'type', label: 'Tipo', field: 'type', align: 'left', sortable: false },
  { name: 'startTime', label: 'Início', field: 'startTime', align: 'left', sortable: true },
  { name: 'endTime', label: 'Fim', field: 'endTime', align: 'left', sortable: true },
  { name: 'status', label: 'Status', field: 'status', align: 'left', sortable: false },
]

const agendamentosColumns = [
  { name: 'date', label: 'Data', field: 'date', align: 'left', sortable: true },
  { name: 'openingTime', label: 'Abertura', field: 'openingTime', align: 'left', sortable: true },
  { name: 'closingTime', label: 'Fechamento', field: 'closingTime', align: 'left', sortable: true },
  { name: 'type', label: 'Tipo', field: 'type', align: 'left', sortable: true },
]

// Função auxiliar para converter objeto em linhas de tabela
const objectToRows = (obj) => {
  if (!obj || typeof obj !== 'object') return []
  return Object.keys(obj).map((key) => ({
    key,
    value: obj[key],
  }))
}

const loadDestinos = async () => {
  const result = await destinoStore.fetchDestinos({ per_page: 100 })
  if (result.success) {
    destinosOptions.value = destinoStore.destinos.map((d) => ({
      label: d.destination_name,
      value: d.id,
    }))
  }
}

const loadParque = async () => {
  if (!isEdit.value) return

  const result = await parqueStore.fetchParque(parqueId.value)
  if (result.success) {
    form.value = {
      park_name: result.parque.park_name || '',
      park_slug: result.parque.park_slug || '',
      timezone: result.parque.timezone || '',
      park_id: result.parque.park_id || '',
      destino_id: result.parque.destino_id || null,
      ativo: result.parque.ativo !== undefined ? result.parque.ativo : true,
    }
  } else {
    $q.notify({
      type: 'negative',
      message: result.message || 'Erro ao carregar parque',
    })
    goBack()
  }
}

const onSubmit = async () => {
  error.value = ''

  const formData = {
    park_name: form.value.park_name,
    park_slug: form.value.park_slug || null,
    timezone: form.value.timezone || null,
    destino_id: form.value.destino_id,
    ativo: form.value.ativo,
  }

  if (!isEdit.value && form.value.park_id) {
    formData.park_id = form.value.park_id
  }

  let result
  if (isEdit.value) {
    result = await parqueStore.updateParque(parqueId.value, formData)
  } else {
    result = await parqueStore.createParque(formData)
  }

  if (result.success) {
    $q.notify({
      type: 'positive',
      message: isEdit.value
        ? 'Parque / Atração atualizado com sucesso!'
        : 'Parque / Atração criado com sucesso!',
    })
    goBack()
  } else {
    error.value =
      typeof result.message === 'string'
        ? result.message
        : JSON.stringify(result.message)
    $q.notify({
      type: 'negative',
      message: error.value,
    })
  }
}

const goBack = () => {
  router.push('/dashboard/parques')
}

const loadDocumentos = async () => {
  if (!form.value.park_id) {
    documentosError.value = 'Parque não possui ID da API'
    return
  }
  
  loadingDocumentos.value = true
  documentosError.value = ''
  
  const result = await parqueStore.fetchParqueInfo(parqueId.value)
  if (result.success) {
    documentos.value = result.data
  } else {
    documentosError.value = result.message || 'Erro ao carregar documentos'
  }
  
  loadingDocumentos.value = false
}

const loadDetalhes = async () => {
  if (!form.value.park_id) {
    detalhesError.value = 'Parque não possui ID da API'
    return
  }
  
  loadingDetalhes.value = true
  detalhesError.value = ''
  
  const result = await parqueStore.fetchParqueDetails(parqueId.value)
  if (result.success) {
    detalhes.value = result.data
  } else {
    detalhesError.value = result.message || 'Erro ao carregar detalhes'
  }
  
  loadingDetalhes.value = false
}

const loadTempos = async () => {
  if (!form.value.park_id) {
    temposError.value = 'Parque não possui ID da API'
    return
  }
  
  loadingTempos.value = true
  temposError.value = ''
  
  const result = await parqueStore.fetchParqueLive(parqueId.value)
  if (result.success) {
    tempos.value = result.data
  } else {
    temposError.value = result.message || 'Erro ao carregar tempos'
  }

  loadingTempos.value = false
}

const toggleDetalheLive = async (row) => {
  const id = row.id

  if (!detalhesLiveMap.value[id]) {
    detalhesLiveMap.value[id] = {
      expanded: false,
      loading: false,
      error: '',
      rows: [],
    }
  }

  const entry = detalhesLiveMap.value[id]
  entry.expanded = !entry.expanded

  // Se expandiu e ainda não carregou dados, buscar na API
  if (entry.expanded && entry.rows.length === 0 && !entry.loading) {
    entry.loading = true
    entry.error = ''

    const result = await parqueStore.fetchEntityLive(id)
    if (result.success) {
      const liveData = result.data?.liveData || []
      const rows = []

      liveData.forEach((ld) => {
        ;(ld.showtimes || []).forEach((st) => {
          rows.push({
            type: st.type,
            startTime: st.startTime,
            endTime: st.endTime,
            status: ld.status,
          })
        })
      })

      entry.rows = rows
    } else {
      entry.error = result.message || 'Erro ao carregar tempos da atração'
    }

    entry.loading = false
    detalhesLiveMap.value = { ...detalhesLiveMap.value }
  }
}

const loadAgendamentos = async () => {
  if (!form.value.park_id) {
    agendamentosError.value = 'Parque não possui ID da API'
    return
  }
  
  loadingAgendamentos.value = true
  agendamentosError.value = ''
  
  let result
  if (scheduleYear.value && scheduleMonth.value) {
    result = await parqueStore.fetchParqueScheduleFiltered(
      parqueId.value,
      scheduleYear.value,
      scheduleMonth.value.toString().padStart(2, '0')
    )
  } else {
    result = await parqueStore.fetchParqueSchedule(parqueId.value)
  }
  
  if (result.success) {
    agendamentos.value = result.data
  } else {
    agendamentosError.value = result.message || 'Erro ao carregar agendamentos'
  }
  
  loadingAgendamentos.value = false
}

const loadAgendamentosUpcoming = async () => {
  if (!form.value.park_id) {
    agendamentosUpcomingError.value = 'Parque não possui ID da API'
    return
  }
  
  loadingAgendamentosUpcoming.value = true
  agendamentosUpcomingError.value = ''
  
  const result = await parqueStore.fetchParqueScheduleUpcoming(parqueId.value)
  
  if (result.success) {
    agendamentosUpcoming.value = result.data
  } else {
    agendamentosUpcomingError.value = result.message || 'Erro ao carregar próximos agendamentos'
  }
  
  loadingAgendamentosUpcoming.value = false
}

const loadAllInfo = async () => {
  if (!form.value.park_id) {
    $q.notify({
      type: 'negative',
      message: 'Parque não possui ID da API',
    })
    return
  }
  
  loadingAll.value = true
  
  // Carregar todas as seções em paralelo
  await Promise.all([
    loadDocumentos(),
    loadDetalhes(),
    loadTempos(),
    loadAgendamentos(),
  ])
  
  loadingAll.value = false
  
  $q.notify({
    type: 'positive',
    message: 'Todas as informações foram atualizadas!',
  })
}

// Carregar documentos automaticamente ao abrir a aba de informações
watch(tab, (newTab) => {
  if (newTab === 'informacoes' && form.value.park_id) {
    // Não carregar automaticamente, deixar o usuário clicar
  }
})

onMounted(async () => {
  await loadDestinos()
  if (isEdit.value) {
    await loadParque()
  }
})
</script>
