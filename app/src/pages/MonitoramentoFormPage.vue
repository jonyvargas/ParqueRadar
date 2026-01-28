<template>
  <q-page class="q-pa-md">
    <div class="row q-mb-md items-center justify-between">
      <div class="col-auto row items-center">
        <q-btn
          flat
          dense
          round
          icon="arrow_back"
          @click="goBack"
          class="q-mr-sm"
        />
        <div>
          <div class="text-h5">
            {{ isEdit ? 'Editar Monitoramento' : 'Novo Monitoramento' }}
          </div>
          <div class="text-caption text-grey-7">
            {{
              isEdit
                ? 'Edite as configurações de monitoração'
                : 'Defina o parque, atrações e janela de monitoração'
            }}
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
        <q-tab name="config" label="Configuração" icon="settings" />
        <q-tab name="programacao" label="Programação" icon="event" />
        <q-tab
          name="entidades"
          label="Atrações / Shows"
          icon="attractions"
          :disable="!form.parque_id"
        />
        <q-tab
          name="historico"
          label="Histórico"
          icon="history"
          :disable="!isEdit"
        />
      </q-tabs>

      <q-separator />

      <q-tab-panels v-model="tab" animated>
        <!-- Configuração -->
        <q-tab-panel name="config">
          <q-card-section>
            <q-form @submit="onSubmit" class="q-gutter-md">
              <q-select
                v-model="form.parque_id"
                :options="filteredParquesOptions"
                label="Parque / Atração *"
                :rules="[(val) => !!val || 'Parque é obrigatório']"
                outlined
                emit-value
                map-options
                use-input
                input-debounce="0"
                fill-input
                hide-selected
                :loading="parqueStore.loading || monitoramentoStore.loading"
                @update:model-value="onParqueChange"
                @filter="filterParques"
              >
                <template v-slot:prepend>
                  <q-icon name="attractions" />
                </template>
                <template v-slot:no-option>
                  <q-item>
                    <q-item-section class="text-grey">
                      Nenhum parque encontrado
                    </q-item-section>
                  </q-item>
                </template>
              </q-select>

              <q-input
                v-model="form.nome"
                label="Nome do Monitoramento *"
                :rules="[(val) => !!val || 'Nome é obrigatório']"
                outlined
                :loading="monitoramentoStore.loading"
              >
                <template v-slot:prepend>
                  <q-icon name="monitor_heart" />
                </template>
              </q-input>

              <q-input
                v-model="form.descricao"
                label="Descrição"
                type="textarea"
                rows="3"
                outlined
                :loading="monitoramentoStore.loading"
              >
                <template v-slot:prepend>
                  <q-icon name="description" />
                </template>
              </q-input>

              <q-input
                v-if="isEdit"
                :model-value="totalRegistros !== null ? totalRegistros.toLocaleString('pt-BR') : 'Carregando...'"
                label="Total de Registros"
                outlined
                readonly
                :loading="loadingTotalRegistros"
              >
                <template v-slot:prepend>
                  <q-icon name="storage" />
                </template>
                <template v-slot:append>
                  <q-btn
                    flat
                    dense
                    round
                    icon="refresh"
                    @click="loadTotalRegistros"
                    :loading="loadingTotalRegistros"
                    size="sm"
                  >
                    <q-tooltip>Atualizar contagem</q-tooltip>
                  </q-btn>
                </template>
              </q-input>

              <div class="text-caption text-grey-7">
                As atrações/shows a serem monitorados são definidos na aba
                "Atrações / Shows".
              </div>

              <div
                v-if="error"
                class="text-negative text-caption q-mt-sm"
              >
                {{ error }}
              </div>

              <div class="row q-mt-lg justify-end">
                <q-btn
                  flat
                  label="Cancelar"
                  @click="goBack"
                  class="q-mr-sm"
                  :disable="monitoramentoStore.loading"
                />
                <q-btn
                  type="submit"
                  :label="isEdit ? 'Atualizar' : 'Criar'"
                  color="primary"
                  :loading="monitoramentoStore.loading"
                  unelevated
                />
              </div>
            </q-form>
          </q-card-section>
        </q-tab-panel>

        <!-- Programação -->
        <q-tab-panel name="programacao">
          <q-card-section class="q-gutter-md">
            <div class="row q-col-gutter-md">
              <div class="col-12 col-sm-6 col-md-4">
                <q-input
                  v-model.number="form.intervalo_segundos"
                  type="number"
                  label="Intervalo em segundos *"
                  :rules="[
                    (val) => !!val || 'Informe o intervalo',
                    (val) => val >= 10 || 'Mínimo de 10 segundos',
                  ]"
                  outlined
                  :loading="monitoramentoStore.loading"
                >
                  <template v-slot:prepend>
                    <q-icon name="schedule" />
                  </template>
                </q-input>
              </div>

              <div class="col-12 col-sm-6 col-md-4">
                <q-input
                  v-model="inicioData"
                  label="Data inicial *"
                  mask="##/##/####"
                  outlined
                  :loading="monitoramentoStore.loading"
                >
                  <template v-slot:prepend>
                    <q-icon name="event" />
                  </template>
                  <template v-slot:append>
                    <q-icon name="event" class="cursor-pointer">
                      <q-popup-proxy cover transition-show="scale" transition-hide="scale">
                        <q-date
                          v-model="inicioData"
                          mask="DD/MM/YYYY"
                          locale="pt-BR"
                        />
                      </q-popup-proxy>
                    </q-icon>
                  </template>
                </q-input>
              </div>

              <div class="col-12 col-sm-6 col-md-4">
                <q-input
                  v-model="inicioHora"
                  label="Hora inicial *"
                  mask="##:##"
                  outlined
                  :loading="monitoramentoStore.loading"
                >
                  <template v-slot:prepend>
                    <q-icon name="access_time" />
                  </template>
                </q-input>
              </div>
            </div>

            <div class="row q-col-gutter-md">
              <div class="col-12 col-sm-6 col-md-4">
                <q-input
                  v-model="fimData"
                  label="Data final"
                  mask="##/##/####"
                  outlined
                  :loading="monitoramentoStore.loading"
                >
                  <template v-slot:prepend>
                    <q-icon name="event" />
                  </template>
                  <template v-slot:append>
                    <q-icon name="event" class="cursor-pointer">
                      <q-popup-proxy cover transition-show="scale" transition-hide="scale">
                        <q-date
                          v-model="fimData"
                          mask="DD/MM/YYYY"
                          locale="pt-BR"
                        />
                      </q-popup-proxy>
                    </q-icon>
                  </template>
                </q-input>
              </div>

              <div class="col-12 col-sm-6 col-md-4">
                <q-input
                  v-model="fimHora"
                  label="Hora final"
                  mask="##:##"
                  outlined
                  :loading="monitoramentoStore.loading"
                >
                  <template v-slot:prepend>
                    <q-icon name="access_time" />
                  </template>
                </q-input>
              </div>

              <div class="col-12 col-sm-6 col-md-4 flex items-center">
                <q-toggle
                  v-model="form.ativo"
                  label="Ativo"
                  :true-value="true"
                  :false-value="false"
                  color="positive"
                />
              </div>
            </div>
          </q-card-section>
        </q-tab-panel>

        <!-- Seleção de Atrações / Shows -->
        <q-tab-panel name="entidades">
          <q-card-section>
            <div class="row q-mb-md items-center justify-between">
              <div class="col-auto">
                <div class="text-h6">
                  Atrações / Shows para Monitoração
                </div>
                <div class="text-caption text-grey-7">
                  Selecione as entidades (atrações, shows, etc.) que deseja
                  monitorar
                </div>
              </div>
              <div class="col-auto row q-gutter-sm items-center">
                <q-btn
                  color="primary"
                  icon="refresh"
                  label="Recarregar da API"
                  outline
                  @click="loadEntidades"
                  :loading="loadingEntidades"
                />
                <q-badge color="primary" outline>
                  Selecionados: {{ selectedEntidadesIds.length }}
                </q-badge>
              </div>
            </div>

            <q-table
              :rows="entidadesRows"
              :columns="entidadesColumns"
              row-key="id"
              flat
              dense
              :loading="loadingEntidades"
              selection="multiple"
              v-model:selected="selectedEntidades"
              no-data-label="Nenhuma entidade encontrada para este parque"
              loading-label="Carregando entidades..."
            >
              <template v-slot:body-cell-entityType="props">
                <q-td :props="props">
                  <q-badge color="info" outline>
                    {{ props.value || '-' }}
                  </q-badge>
                </q-td>
              </template>
              <template v-slot:body-cell-situacao="props">
                <q-td :props="props">
                  <q-toggle
                    :model-value="props.row.ativo !== false"
                    @update:model-value="(val) => toggleEntidadeSituacao(props.row, val)"
                    :true-value="true"
                    :false-value="false"
                    :color="props.row.ativo !== false ? 'positive' : 'grey'"
                    size="sm"
                    :disable="!selectedEntidades.some(e => e.id === props.row.id)"
                    :label="props.row.ativo !== false ? 'Ativo' : 'Inativo'"
                  />
                </q-td>
              </template>
            </q-table>
          </q-card-section>
        </q-tab-panel>

        <!-- Histórico de Registros -->
        <q-tab-panel name="historico">
          <q-card-section>
            <div class="row q-mb-md items-center justify-between">
              <div class="col-auto">
                <div class="text-h6">Histórico de Coletas</div>
                <div class="text-caption text-grey-7">
                  Registros salvos das coletas realizadas
                </div>
              </div>
              <div class="col-auto row q-gutter-sm items-center">
                <q-input
                  v-model="searchRegistros"
                  placeholder="Buscar por nome, ID ou status..."
                  outlined
                  dense
                  clearable
                  @keyup.enter="loadRegistros"
                  style="min-width: 250px"
                >
                  <template v-slot:prepend>
                    <q-icon name="search" />
                  </template>
                </q-input>
                <q-btn
                  color="primary"
                  icon="refresh"
                  label="Atualizar"
                  outline
                  @click="loadRegistros"
                  :loading="loadingRegistros"
                />
              </div>
            </div>

            <!-- Visualização Agrupada por Atração -->
            <div v-if="groupedRegistros.length > 0" class="q-mt-md">
              <div
                v-for="(grupo, grupoIndex) in groupedRegistros"
                :key="grupoIndex"
                class="q-mb-md"
              >
                <!-- Cabeçalho da Atração -->
                <q-card flat bordered class="q-mb-sm">
                  <q-card-section class="bg-primary text-white q-pa-sm">
                    <div class="row items-center justify-between q-mb-sm">
                      <div class="col-auto">
                        <div class="text-subtitle1 text-weight-bold">
                          {{ grupo.attractionName || 'Atração Desconhecida' }}
                        </div>
                        <div class="text-caption q-mt-xs">
                          {{ grupo.registros.length }}
                          {{ grupo.registros.length === 1 ? 'registro' : 'registros' }}
                        </div>
                      </div>
                      <div class="col-auto row q-gutter-xs">
                        <q-badge
                          v-if="grupo.entityType"
                          color="white"
                          text-color="primary"
                          outline
                        >
                          {{ grupo.entityType }}
                        </q-badge>
                        <q-badge
                          v-if="grupo.entityId"
                          color="white"
                          text-color="primary"
                          class="text-caption"
                        >
                          ID: {{ grupo.entityId.substring(0, 8) }}...
                        </q-badge>
                      </div>
                    </div>
                    
                    <!-- Resumo de Status -->
                    <div
                      v-if="grupo.resumoStatus"
                      class="q-mt-md q-pa-md"
                      style="border-top: 2px solid rgba(255,255,255,0.3); background: rgba(0,0,0,0.05); border-radius: 8px;"
                    >
                      <div class="text-subtitle2 q-mb-md text-weight-bold text-primary">
                        <q-icon name="analytics" class="q-mr-xs" />
                        Resumo de Status
                      </div>
                      <div class="row q-gutter-md">
                        <template
                          v-for="(duracao, status) in grupo.resumoStatus"
                          :key="status"
                        >
                          <q-card
                            v-if="duracao > 0"
                            flat
                            :class="`bg-${getStatusColor(status)}`"
                            style="min-width: 200px; flex: 1 1 auto;"
                          >
                            <q-card-section class="q-pa-md">
                              <div class="row items-center q-mb-xs">
                                <q-icon
                                  name="schedule"
                                  size="24px"
                                  class="q-mr-sm"
                                  color="white"
                                />
                                <div class="text-h6 text-weight-bold text-white">
                                  {{ formatDuration(duracao) }}
                                </div>
                              </div>
                              <div class="text-body1 text-weight-medium text-white">
                                {{ getStatusLabel(status) }}
                              </div>
                            </q-card-section>
                          </q-card>
                        </template>
                      </div>
                    </div>
                  </q-card-section>

                  <!-- Tabela de Registros da Atração -->
                  <q-table
                    :rows="grupo.registros"
                    :columns="registrosColumns"
                    row-key="id"
                    flat
                    dense
                    :loading="loadingRegistros"
                    hide-pagination
                    :hide-header="grupoIndex > 0"
                    class="q-mt-none"
                  >
                    <template v-slot:body="props">
                      <q-tr :props="props">
                        <q-td key="id" :props="props">{{ props.row.id }}</q-td>
                        <q-td key="entity_name" :props="props">
                          <span class="text-grey-7 text-caption">
                            {{ props.row.entity_name || '-' }}
                          </span>
                        </q-td>
                        <q-td key="entity_id" :props="props">
                          <div class="text-caption text-grey-7">
                            {{ props.row.entity_id }}
                          </div>
                        </q-td>
                        <q-td key="entity_type" :props="props">
                          <q-badge color="info" outline>
                            {{ props.row.entity_type || '-' }}
                          </q-badge>
                        </q-td>
                        <q-td key="status" :props="props">
                          <q-badge
                            :color="
                              props.row.status === 'OPERATING'
                                ? 'positive'
                                : props.row.status === 'CLOSED'
                                  ? 'negative'
                                  : 'warning'
                            "
                          >
                            {{ props.row.status || '-' }}
                          </q-badge>
                        </q-td>
                        <q-td key="tempo_espera" :props="props">
                          <!-- Mostrar tempo de espera diretamente do banco de dados ou extrair do payload -->
                          <div v-if="getWaitTime(props.row) !== null && getWaitTime(props.row) !== undefined">
                            <q-badge color="primary" outline>
                              {{ getWaitTime(props.row) }} min
                            </q-badge>
                          </div>
                          <span v-else class="text-grey-5">-</span>
                        </q-td>
                        <q-td key="variacao_espera" :props="props">
                          <!-- Não mostrar variação para SHOW -->
                          <div
                            v-if="props.row.entity_type === 'SHOW' || props.row.payload?.entityType === 'SHOW'"
                          >
                            <span class="text-grey-5">-</span>
                          </div>
                          <!-- Mostrar variação para ATTRACTION -->
                          <div v-else>
                            <div v-if="props.row.variacao_espera !== null && props.row.variacao_espera !== undefined">
                              <q-badge
                                :color="
                                  props.row.variacao_espera > 0
                                    ? 'negative'
                                    : props.row.variacao_espera < 0
                                      ? 'positive'
                                      : 'grey'
                                "
                                :outline="props.row.variacao_espera === 0"
                              >
                                <q-icon
                                  :name="
                                    props.row.variacao_espera > 0
                                      ? 'arrow_upward'
                                      : props.row.variacao_espera < 0
                                        ? 'arrow_downward'
                                        : 'remove'
                                  "
                                  size="14px"
                                  class="q-mr-xs"
                                />
                                {{ formatVariacao(props.row.variacao_espera) }}
                              </q-badge>
                            </div>
                            <span v-else class="text-grey-5">-</span>
                          </div>
                        </q-td>
                        <q-td key="horario_operacao" :props="props">
                          <div v-if="getHorarioOperacao(props.row.payload)">
                            {{ getHorarioOperacao(props.row.payload) }}
                          </div>
                          <span v-else class="text-grey-5">-</span>
                        </q-td>
                        <q-td key="evento_especial" :props="props">
                          <div v-if="getEventoEspecial(props.row.payload)">
                            <q-badge color="info" outline>
                              {{ getEventoEspecial(props.row.payload) }}
                            </q-badge>
                          </div>
                          <span v-else class="text-grey-5">-</span>
                        </q-td>
                        <q-td key="coletado_em" :props="props">
                          {{
                            props.row.coletado_em
                              ? new Date(
                                  props.row.coletado_em
                                ).toLocaleString('pt-BR')
                              : '-'
                          }}
                        </q-td>
                        <q-td key="actions" :props="props" auto-width>
                          <q-btn
                            flat
                            dense
                            round
                            icon="visibility"
                            color="primary"
                            @click="togglePayload(props.row)"
                          >
                            <q-tooltip>Ver payload completo</q-tooltip>
                          </q-btn>
                        </q-td>
                      </q-tr>
                      <q-tr
                        v-if="expandedPayloads[props.row.id]"
                        :props="props"
                      >
                        <q-td :colspan="registrosColumns.length">
                          <div class="q-pa-md bg-grey-1">
                            <div class="text-subtitle2 q-mb-sm">
                              Payload Completo:
                            </div>
                            <pre
                              class="q-ma-none"
                              style="
                                font-size: 0.85em;
                                max-height: 400px;
                                overflow: auto;
                              "
                            >{{ JSON.stringify(props.row.payload, null, 2) }}</pre>
                          </div>
                        </q-td>
                      </q-tr>
                    </template>
                  </q-table>
                </q-card>
              </div>
            </div>

            <!-- Mensagem quando não há registros -->
            <div
              v-else-if="!loadingRegistros"
              class="text-center q-pa-xl text-grey-7"
            >
              <q-icon name="inbox" size="4em" class="q-mb-md" />
              <div class="text-h6">Nenhum registro encontrado</div>
            </div>

            <!-- Paginação -->
            <div
              v-if="groupedRegistros.length > 0"
              class="row full-width items-center justify-between q-pa-md q-mt-md"
              style="border-top: 1px solid #e0e0e0"
            >
              <div class="col-auto">
                <div class="text-body2 text-grey-7">
                  Mostrando
                  <strong>{{ startRecordRegistros }}</strong>
                  até
                  <strong>{{ endRecordRegistros }}</strong>
                  de
                  <strong>{{ paginationRegistros.rowsNumber }}</strong>
                  {{ paginationRegistros.rowsNumber === 1 ? 'registro' : 'registros' }}
                  <span class="q-ml-sm text-primary">
                    ({{ groupedRegistros.length }}
                    {{ groupedRegistros.length === 1 ? 'atração' : 'atrações' }})
                  </span>
                </div>
              </div>
              <div class="col-auto row items-center q-gutter-sm">
                <div class="row items-center q-gutter-xs">
                  <span class="text-body2 text-grey-7">Itens por página:</span>
                  <q-select
                    v-model="paginationRegistros.rowsPerPage"
                    :options="[10, 15, 25, 50, 100]"
                    dense
                    outlined
                    style="min-width: 80px"
                    @update:model-value="changeRowsPerPageRegistros"
                  />
                </div>
                <q-separator vertical />
                <div class="row items-center q-gutter-xs">
                  <q-btn
                    flat
                    dense
                    round
                    icon="first_page"
                    :disable="paginationRegistros.page === 1"
                    @click="goToFirstPageRegistros"
                  />
                  <q-btn
                    flat
                    dense
                    round
                    icon="chevron_left"
                    :disable="paginationRegistros.page === 1"
                    @click="goToPreviousPageRegistros"
                  />
                  <div class="row items-center q-gutter-xs q-px-sm">
                    <span class="text-body2">Página</span>
                    <q-input
                      v-model.number="currentPageInputRegistros"
                      type="number"
                      dense
                      outlined
                      style="width: 70px"
                      :min="1"
                      :max="totalPagesRegistros"
                      @update:model-value="goToPageRegistros"
                    />
                    <span class="text-body2">de {{ totalPagesRegistros }}</span>
                  </div>
                  <q-btn
                    flat
                    dense
                    round
                    icon="chevron_right"
                    :disable="paginationRegistros.page >= totalPagesRegistros"
                    @click="goToNextPageRegistros"
                  />
                  <q-btn
                    flat
                    dense
                    round
                    icon="last_page"
                    :disable="paginationRegistros.page >= totalPagesRegistros"
                    @click="goToLastPageRegistros"
                  />
                </div>
              </div>
            </div>
          </q-card-section>
        </q-tab-panel>
      </q-tab-panels>
    </q-card>
  </q-page>
</template>

<script setup>
import { ref, computed, onMounted, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useQuasar } from 'quasar'
import { useMonitoramentoStore } from 'src/stores/monitoramento-store'
import { useParqueStore } from 'src/stores/parque-store'

const route = useRoute()
const router = useRouter()
const $q = useQuasar()
const monitoramentoStore = useMonitoramentoStore()
const parqueStore = useParqueStore()

const tab = ref('config')
const isEdit = computed(() => !!route.params.id)
const monitoramentoId = computed(() => route.params.id)

const form = ref({
  parque_id: null,
  nome: '',
  descricao: '',
  intervalo_segundos: 60,
  inicio_em: null,
  fim_em: null,
  ativo: true,
  entidades: [],
})

const inicioData = ref('')
const inicioHora = ref('')
const fimData = ref('')
const fimHora = ref('')

const parquesOptions = ref([])
const filteredParquesOptions = ref([])
const entidadesRows = ref([])
const selectedEntidades = ref([])
const loadingEntidades = ref(false)
const error = ref('')

// Variáveis para histórico de registros
const registrosRows = ref([])
const loadingRegistros = ref(false)
const searchRegistros = ref('')
const expandedPayloads = ref({})
const paginationRegistros = ref({
  page: 1,
  rowsPerPage: 15,
  rowsNumber: 0,
})
const currentPageInputRegistros = ref(1)

// Função para formatar duração
const formatDuration = (segundos) => {
  if (!segundos || segundos <= 0) return '0m'
  
  const dias = Math.floor(segundos / 86400)
  const horas = Math.floor((segundos % 86400) / 3600)
  const minutos = Math.floor((segundos % 3600) / 60)
  
  const partes = []
  if (dias > 0) partes.push(`${dias}d`)
  if (horas > 0) partes.push(`${horas}H`)
  if (minutos > 0 && dias === 0) partes.push(`${minutos}m`)
  
  return partes.length > 0 ? partes.join(' ') : '0m'
}

// Função para calcular resumo de status de uma atração
const calcularResumoStatus = (registros) => {
  if (!registros || registros.length === 0) return {}
  
  // Ordenar registros por data de coleta (mais antigo primeiro)
  const registrosOrdenados = [...registros].sort((a, b) => {
    const dataA = new Date(a.coletado_em || 0)
    const dataB = new Date(b.coletado_em || 0)
    return dataA - dataB
  })
  
  const resumo = {
    OPERATING: 0,
    DOWN: 0,
    CLOSED: 0,
    REFURBISHMENT: 0,
    UNKNOWN: 0,
  }
  
  // Calcular duração de cada status
  for (let i = 0; i < registrosOrdenados.length; i++) {
    const registro = registrosOrdenados[i]
    
    // Tentar obter status de diferentes fontes
    let status = registro.status
    if (!status && registro.payload && typeof registro.payload === 'object') {
      status = registro.payload.status
    }
    status = (status || 'UNKNOWN').toUpperCase()
    
    const dataAtual = new Date(registro.coletado_em)
    
    if (i < registrosOrdenados.length - 1) {
      // Tempo até o próximo registro
      const proximoRegistro = registrosOrdenados[i + 1]
      const dataProximo = new Date(proximoRegistro.coletado_em)
      const duracaoSegundos = Math.max(0, (dataProximo - dataAtual) / 1000)
      
      if (resumo[status] !== undefined) {
        resumo[status] += duracaoSegundos
      } else {
        resumo.UNKNOWN += duracaoSegundos
      }
    } else {
      // Último registro: calcular até agora
      const agora = new Date()
      const duracaoSegundos = Math.max(0, (agora - dataAtual) / 1000)
      
      if (resumo[status] !== undefined) {
        resumo[status] += duracaoSegundos
      } else {
        resumo.UNKNOWN += duracaoSegundos
      }
    }
  }
  
  return resumo
}

// Função para obter cor do status
const getStatusColor = (status) => {
  const cores = {
    OPERATING: 'positive',
    DOWN: 'negative',
    CLOSED: 'warning',
    REFURBISHMENT: 'info',
    UNKNOWN: 'grey',
  }
  return cores[status] || 'grey'
}

// Função para obter label do status
const getStatusLabel = (status) => {
  const labels = {
    OPERATING: 'Funcionando / Aberto',
    DOWN: 'Parado / Fora de Operação',
    CLOSED: 'Fechado',
    REFURBISHMENT: 'Fechado para Reforma',
    UNKNOWN: 'Desconhecido',
  }
  return labels[status] || status
}

// Função para obter tempo de espera (do banco ou do payload)
const getWaitTime = (row) => {
  // Primeiro, tentar usar o campo tempo_espera do banco de dados
  if (row.tempo_espera !== null && row.tempo_espera !== undefined) {
    return row.tempo_espera
  }
  
  // Se não estiver disponível, extrair do payload
  const payload = row.payload
  if (!payload || typeof payload !== 'object') return null
  
  // Tentar extrair de queue.STANDBY.waitTime (mais comum)
  if (payload.queue?.STANDBY?.waitTime !== null && payload.queue?.STANDBY?.waitTime !== undefined) {
    return payload.queue.STANDBY.waitTime
  }
  
  // Tentar SINGLE_RIDER
  if (payload.queue?.SINGLE_RIDER?.waitTime !== null && payload.queue?.SINGLE_RIDER?.waitTime !== undefined) {
    return payload.queue.SINGLE_RIDER.waitTime
  }
  
  // Tentar qualquer tipo de fila que tenha waitTime
  if (payload.queue && typeof payload.queue === 'object') {
    for (const queueType in payload.queue) {
      const queueData = payload.queue[queueType]
      if (queueData && typeof queueData === 'object' && queueData.waitTime !== null && queueData.waitTime !== undefined) {
        return queueData.waitTime
      }
    }
  }
  
  return null
}

// Agrupar registros por atração
const groupedRegistros = computed(() => {
  if (!registrosRows.value || registrosRows.value.length === 0) {
    return []
  }

  // Agrupar por entity_name
  const grupos = {}
  registrosRows.value.forEach((registro) => {
    const key = registro.entity_name || registro.entity_id || 'Desconhecido'
    if (!grupos[key]) {
      grupos[key] = {
        attractionName: registro.entity_name || 'Atração Desconhecida',
        entityId: registro.entity_id,
        entityType: registro.entity_type,
        registros: [],
      }
    }
    grupos[key].registros.push(registro)
  })

  // Converter para array, calcular resumos e ordenar por nome da atração
  return Object.values(grupos)
    .map((grupo) => {
      // Ordenar registros por data (mais antigo primeiro)
      grupo.registros.sort((a, b) => {
        const dataA = new Date(a.coletado_em || 0)
        const dataB = new Date(b.coletado_em || 0)
        return dataA - dataB
      })
      
      // Calcular variação de tempo de espera para cada registro (apenas para ATTRACTIONS)
      // Ordenar do mais antigo para o mais recente para calcular corretamente
      grupo.registros.forEach((registro, index) => {
        const entityType = registro.entity_type || registro.payload?.entityType

        // Não calcular variação para SHOWs
        if (entityType === 'SHOW') {
          registro.variacao_espera = null
          return
        }

        // Usar getWaitTime para obter tempo de espera (do banco ou do payload)
        const waitTimeAtual = getWaitTime(registro)
        
        // Para todos os registros exceto o primeiro, calcular variação
        if (index > 0 && waitTimeAtual !== null && waitTimeAtual !== undefined) {
          const registroAnterior = grupo.registros[index - 1]
          const waitTimeAnterior = getWaitTime(registroAnterior)
          
          if (waitTimeAnterior !== null && waitTimeAnterior !== undefined) {
            registro.variacao_espera = waitTimeAtual - waitTimeAnterior
          } else {
            registro.variacao_espera = null
          }
        } else {
          // Primeiro registro não tem variação
          registro.variacao_espera = null
        }
      })
      
      // Inverter ordem para exibir do mais recente para o mais antigo
      grupo.registros.reverse()
      
      // Calcular resumo de status
      grupo.resumoStatus = calcularResumoStatus(grupo.registros)
      
      return grupo
    })
    .sort((a, b) => a.attractionName.localeCompare(b.attractionName))
})

// Variáveis para contagem de registros
const totalRegistros = ref(null)
const loadingTotalRegistros = ref(false)

const registrosColumns = [
  {
    name: 'id',
    label: 'ID',
    field: 'id',
    align: 'left',
    sortable: true,
    style: 'width: 80px',
  },
  {
    name: 'entity_id',
    label: 'ID da Entidade',
    field: 'entity_id',
    align: 'left',
    sortable: true,
  },
  {
    name: 'entity_type',
    label: 'Tipo',
    field: 'entity_type',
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
    name: 'tempo_espera',
    label: 'Tempo de Espera (min.)',
    field: 'tempo_espera',
    align: 'center',
    sortable: true,
  },
  {
    name: 'variacao_espera',
    label: 'Variação de Espera',
    field: 'variacao_espera',
    align: 'center',
    sortable: false,
  },
  {
    name: 'horario_operacao',
    label: 'Horário de Operação',
    field: 'horario_operacao',
    align: 'left',
    sortable: false,
  },
  {
    name: 'evento_especial',
    label: 'Evento Especial',
    field: 'evento_especial',
    align: 'left',
    sortable: false,
  },
  {
    name: 'coletado_em',
    label: 'Coletado em',
    field: 'coletado_em',
    align: 'left',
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

const entidadesColumns = [
  { name: 'id', label: 'ID', field: 'id', align: 'left', sortable: true },
  {
    name: 'name',
    label: 'Nome',
    field: 'name',
    align: 'left',
    sortable: true,
  },
  {
    name: 'entityType',
    label: 'Tipo',
    field: 'entityType',
    align: 'left',
    sortable: true,
  },
  {
    name: 'situacao',
    label: 'Situação',
    field: 'ativo',
    align: 'center',
    sortable: true,
  },
]

const selectedEntidadesIds = computed(() =>
  selectedEntidades.value.map((e) => e.id),
)

const loadParques = async () => {
  const result = await parqueStore.fetchParques({ per_page: 200 })
  if (result.success) {
    parquesOptions.value = parqueStore.parques.map((p) => ({
      label: `${p.park_name} (${p.destino?.destination_name || '-'})`,
      value: p.id,
      park_name: p.park_name,
      destination_name: p.destino?.destination_name || '',
    }))
    filteredParquesOptions.value = parquesOptions.value
  } else {
    $q.notify({
      type: 'negative',
      message: result.message || 'Erro ao carregar parques',
    })
  }
}

const filterParques = (val, update) => {
  if (val === '') {
    update(() => {
      filteredParquesOptions.value = parquesOptions.value
    })
    return
  }

  update(() => {
    const needle = val.toLowerCase()
    filteredParquesOptions.value = parquesOptions.value.filter(
      (v) =>
        v.label.toLowerCase().indexOf(needle) > -1 ||
        v.park_name.toLowerCase().indexOf(needle) > -1 ||
        v.destination_name.toLowerCase().indexOf(needle) > -1
    )
  })
}

const loadMonitoramento = async () => {
  if (!isEdit.value) return

  const result = await monitoramentoStore.fetchMonitoramento(
    monitoramentoId.value,
  )
  if (result.success) {
    const m = result.monitoramento
    form.value = {
      parque_id: m.parque_id,
      nome: m.nome,
      descricao: m.descricao || '',
      intervalo_segundos: m.intervalo_segundos || 60,
      inicio_em: m.inicio_em,
      fim_em: m.fim_em,
      ativo: m.ativo,
      entidades: m.entidades || [],
    }

    if (m.inicio_em) {
      const d = new Date(m.inicio_em)
      const day = String(d.getDate()).padStart(2, '0')
      const month = String(d.getMonth() + 1).padStart(2, '0')
      const year = d.getFullYear()
      inicioData.value = `${day}/${month}/${year}`
      inicioHora.value = d.toTimeString().slice(0, 5)
    }
    if (m.fim_em) {
      const d = new Date(m.fim_em)
      const day = String(d.getDate()).padStart(2, '0')
      const month = String(d.getMonth() + 1).padStart(2, '0')
      const year = d.getFullYear()
      fimData.value = `${day}/${month}/${year}`
      fimHora.value = d.toTimeString().slice(0, 5)
    }

    await loadEntidades(true)
    // pré-selecionar entidades salvas e restaurar situação
    selectedEntidades.value = entidadesRows.value.filter((e) =>
      (m.entidades || []).some((saved) => saved.id === e.id),
    )
    // Restaurar situação de cada entidade salva
    if (m.entidades && m.entidades.length > 0) {
      m.entidades.forEach((entidadeSalva) => {
        const index = entidadesRows.value.findIndex(
          (e) => e.id === entidadeSalva.id,
        )
        if (index !== -1) {
          entidadesRows.value[index].ativo =
            entidadeSalva.ativo !== undefined ? entidadeSalva.ativo : true
        }
      })
    }

    // Carregar total de registros
    await loadTotalRegistros()
  } else {
    $q.notify({
      type: 'negative',
      message: result.message || 'Erro ao carregar monitoramento',
    })
    goBack()
  }
}

const onParqueChange = async () => {
  if (tab.value === 'entidades' && form.value.parque_id) {
    await loadEntidades()
  }
}

const loadEntidades = async (silent = false) => {
  if (!form.value.parque_id) return

  loadingEntidades.value = true
  if (!silent) {
    entidadesRows.value = []
  }

  const result = await parqueStore.fetchParqueDetails(form.value.parque_id)
  if (result.success) {
    const data = result.data
    const children = data.children || []
    
    // Adicionar campo ativo (padrão true) e restaurar valores salvos se existirem
    const entidadesSalvas = form.value.entidades || []
    entidadesRows.value = children.map((e) => {
      const entidadeSalva = entidadesSalvas.find((saved) => saved.id === e.id)
      return {
        ...e,
        ativo: entidadeSalva?.ativo !== undefined ? entidadeSalva.ativo : true,
      }
    })
  } else {
    $q.notify({
      type: 'negative',
      message: result.message || 'Erro ao carregar entidades do parque',
    })
  }

  loadingEntidades.value = false
}

// Função para alternar situação de uma entidade
const toggleEntidadeSituacao = (entidade, valor) => {
  const index = entidadesRows.value.findIndex((e) => e.id === entidade.id)
  if (index !== -1) {
    entidadesRows.value[index].ativo = valor
  }
}

const buildDateTime = (dataStr, horaStr) => {
  if (!dataStr || !horaStr) return null
  const [day, month, year] = dataStr.split('/').map((v) => parseInt(v, 10))
  const [hour, minute] = horaStr.split(':').map((v) => parseInt(v, 10))
  if (
    !year ||
    !month ||
    !day ||
    Number.isNaN(hour) ||
    Number.isNaN(minute)
  ) {
    return null
  }
  return new Date(year, month - 1, day, hour, minute).toISOString()
}

const onSubmit = async () => {
  error.value = ''

  if (!form.value.parque_id || !form.value.nome) {
    error.value = 'Preencha os campos obrigatórios'
    return
  }

  if (!inicioData.value || !inicioHora.value) {
    error.value = 'Data e hora inicial são obrigatórias'
    return
  }

  if (selectedEntidades.value.length === 0) {
    error.value = 'Selecione pelo menos uma atração/show para monitorar'
    tab.value = 'entidades'
    return
  }

  const inicio = buildDateTime(inicioData.value, inicioHora.value)
  const fim =
    fimData.value && fimHora.value
      ? buildDateTime(fimData.value, fimHora.value)
      : null

  const entidadesToSave = selectedEntidades.value.map((e) => {
    // Buscar a entidade completa em entidadesRows para pegar o status ativo
    const entidadeCompleta = entidadesRows.value.find((row) => row.id === e.id)
    return {
      id: e.id,
      name: e.name,
      entityType: e.entityType,
      ativo: entidadeCompleta?.ativo !== undefined ? entidadeCompleta.ativo : true,
    }
  })

  const payload = {
    parque_id: form.value.parque_id,
    nome: form.value.nome,
    descricao: form.value.descricao || null,
    intervalo_segundos: form.value.intervalo_segundos,
    inicio_em: inicio,
    fim_em: fim,
    ativo: form.value.ativo,
    entidades: entidadesToSave,
  }

  let result
  if (isEdit.value) {
    result = await monitoramentoStore.updateMonitoramento(
      monitoramentoId.value,
      payload,
    )
  } else {
    result = await monitoramentoStore.createMonitoramento(payload)
  }

  if (result.success) {
    $q.notify({
      type: 'positive',
      message: isEdit.value
        ? 'Monitoramento atualizado com sucesso!'
        : 'Monitoramento criado com sucesso!',
    })
    goBack()
  } else {
    error.value =
      typeof result.message === 'string'
        ? result.message
        : JSON.stringify(result.message)
    $q.notify({
      type: 'negative',
      message: error.value || 'Erro ao salvar monitoramento',
    })
  }
}

const goBack = () => {
  router.push('/dashboard/monitoramentos')
}

// Funções para histórico de registros
const loadRegistros = async () => {
  if (!isEdit.value) return

  loadingRegistros.value = true
  const params = {
    page: paginationRegistros.value.page,
    per_page: paginationRegistros.value.rowsPerPage,
  }

  if (searchRegistros.value) {
    params.search = searchRegistros.value
  }

  const result = await monitoramentoStore.fetchRegistros(
    monitoramentoId.value,
    params
  )

  if (result.success) {
    registrosRows.value = result.data.data
    paginationRegistros.value.rowsNumber = result.pagination.total
    paginationRegistros.value.page = result.pagination.page
    // Atualizar total de registros
    totalRegistros.value = result.pagination.total
  } else {
    $q.notify({
      type: 'negative',
      message: result.message || 'Erro ao carregar registros',
    })
  }

  loadingRegistros.value = false
}

const togglePayload = (row) => {
  if (expandedPayloads.value[row.id]) {
    delete expandedPayloads.value[row.id]
  } else {
    expandedPayloads.value[row.id] = true
  }
  expandedPayloads.value = { ...expandedPayloads.value }
}


const changeRowsPerPageRegistros = () => {
  paginationRegistros.value.page = 1
  currentPageInputRegistros.value = 1
  loadRegistros()
}

const totalPagesRegistros = computed(() => {
  return Math.ceil(
    paginationRegistros.value.rowsNumber /
      paginationRegistros.value.rowsPerPage
  )
})

const startRecordRegistros = computed(() => {
  return (
    (paginationRegistros.value.page - 1) *
      paginationRegistros.value.rowsPerPage +
    1
  )
})

const endRecordRegistros = computed(() => {
  const end =
    paginationRegistros.value.page *
    paginationRegistros.value.rowsPerPage
  return end > paginationRegistros.value.rowsNumber
    ? paginationRegistros.value.rowsNumber
    : end
})

const goToFirstPageRegistros = () => {
  paginationRegistros.value.page = 1
  currentPageInputRegistros.value = 1
  loadRegistros()
}

const goToPreviousPageRegistros = () => {
  if (paginationRegistros.value.page > 1) {
    paginationRegistros.value.page--
    currentPageInputRegistros.value = paginationRegistros.value.page
    loadRegistros()
  }
}

const goToNextPageRegistros = () => {
  if (paginationRegistros.value.page < totalPagesRegistros.value) {
    paginationRegistros.value.page++
    currentPageInputRegistros.value = paginationRegistros.value.page
    loadRegistros()
  }
}

const goToLastPageRegistros = () => {
  paginationRegistros.value.page = totalPagesRegistros.value
  currentPageInputRegistros.value = totalPagesRegistros.value
  loadRegistros()
}

const goToPageRegistros = () => {
  const page = parseInt(currentPageInputRegistros.value)
  if (page >= 1 && page <= totalPagesRegistros.value) {
    paginationRegistros.value.page = page
    loadRegistros()
  } else {
    currentPageInputRegistros.value = paginationRegistros.value.page
  }
}

// Função para formatar variação de tempo de espera
const formatVariacao = (variacao) => {
  if (variacao === null || variacao === undefined) return '-'
  if (variacao === 0) return '0 min'
  const sinal = variacao > 0 ? '+' : ''
  return `${sinal}${variacao} min`
}

// Função para obter horário de operação
const getHorarioOperacao = (payload) => {
  if (!payload || typeof payload !== 'object') return null
  
  const operatingHours = payload.operatingHours || []
  
  // Buscar horário de tipo "Operating"
  const operatingHour = operatingHours.find(
    (oh) => oh.type === 'Operating'
  )
  
  if (operatingHour && operatingHour.startTime && operatingHour.endTime) {
    const inicio = new Date(operatingHour.startTime)
    const fim = new Date(operatingHour.endTime)
    
    const inicioStr = inicio.toLocaleTimeString('pt-BR', {
      hour: '2-digit',
      minute: '2-digit',
    })
    const fimStr = fim.toLocaleTimeString('pt-BR', {
      hour: '2-digit',
      minute: '2-digit',
    })
    
    return `${inicioStr} - ${fimStr}`
  }
  
  return null
}

// Função para obter evento especial
const getEventoEspecial = (payload) => {
  if (!payload || typeof payload !== 'object') return null
  
  const operatingHours = payload.operatingHours || []
  
  // Buscar horário de tipo "Special Ticketed Event"
  const eventoEspecial = operatingHours.find(
    (oh) => oh.type === 'Special Ticketed Event'
  )
  
  if (eventoEspecial && eventoEspecial.startTime && eventoEspecial.endTime) {
    const inicio = new Date(eventoEspecial.startTime)
    const fim = new Date(eventoEspecial.endTime)
    
    const inicioStr = inicio.toLocaleString('pt-BR', {
      day: '2-digit',
      month: '2-digit',
      hour: '2-digit',
      minute: '2-digit',
    })
    const fimStr = fim.toLocaleString('pt-BR', {
      day: '2-digit',
      month: '2-digit',
      hour: '2-digit',
      minute: '2-digit',
    })
    
    return `${inicioStr} - ${fimStr}`
  }
  
  return null
}

const loadTotalRegistros = async () => {
  if (!isEdit.value) return

  loadingTotalRegistros.value = true
  const result = await monitoramentoStore.fetchCountRegistros(
    monitoramentoId.value
  )

  if (result.success) {
    totalRegistros.value = result.total
  } else {
    totalRegistros.value = null
  }

  loadingTotalRegistros.value = false
}

watch(tab, (newTab) => {
  if (newTab === 'entidades' && form.value.parque_id) {
    loadEntidades()
  }
  if (newTab === 'historico' && isEdit.value) {
    loadRegistros()
  }
})

onMounted(async () => {
  await loadParques()
  if (isEdit.value) {
    await loadMonitoramento()
    // Verificar se há query param para abrir aba específica
    if (route.query.tab) {
      tab.value = route.query.tab
    }
  } else {
    // Verificar se há parâmetro de parque_id na URL para pré-selecionar
    if (route.query.parque_id) {
      const parqueId = parseInt(route.query.parque_id)
      if (parqueId && parquesOptions.value.some(p => p.value === parqueId)) {
        form.value.parque_id = parqueId
        // Carregar entidades automaticamente se o parque foi pré-selecionado
        await loadEntidades()
      }
    }
  }
})
</script>

