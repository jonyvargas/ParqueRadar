<template>
  <q-layout view="hHh lpR fFf">
    <q-page-container>
      <q-page class="q-pa-md">
        <!-- Cabeçalho -->
        <header class="full-width q-pa-md q-mb-lg" style="background: rgba(255,255,255,0.95); backdrop-filter: blur(10px); box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
          <div class="row items-center justify-between">
            <div class="col-auto row items-center">
              <q-btn
                flat
                dense
                round
                icon="arrow_back"
                @click="$router.push('/')"
                class="q-mr-sm"
              />
              <div class="text-h5 text-weight-bold text-primary">Meus Planejamentos</div>
            </div>
            <div class="col-auto">
              <q-btn
                color="primary"
                icon="add"
                label="Novo Planejamento"
                @click="$router.push('/planejamento')"
                unelevated
              />
            </div>
          </div>
        </header>

        <!-- Calendário de Planejamentos -->
        <q-card v-if="!loading && planejamentos.length > 0" class="q-mb-lg">
          <q-card-section>
            <div class="text-h6 q-mb-md">
              <q-icon name="calendar_month" class="q-mr-sm" />
              Calendário de Planejamentos
            </div>
            <div class="row q-gutter-md">
              <div class="col-12 col-md-6">
                <q-date
                  v-model="dataSelecionada"
                  :events="verificarDataComPlanejamento"
                  event-color="positive"
                  @update:model-value="onDataSelecionada"
                  mask="YYYY-MM-DD"
                  class="full-width calendario-planejamentos"
                  :options="opcoesData"
                />
              </div>
              <div class="col-12 col-md-6">
                <div class="text-subtitle2 q-mb-sm">
                  <q-icon name="info" size="16px" class="q-mr-xs" />
                  Legenda:
                </div>
                <div class="q-gutter-sm q-mb-md">
                  <q-chip 
                    color="positive" 
                    text-color="white" 
                    size="sm" 
                    icon="event"
                    style="border: 2px solid var(--q-positive);"
                  >
                    Dias com planejamentos ({{ datasComPlanejamentos.length }} dias)
                  </q-chip>
                  <q-chip color="grey-3" text-color="grey-8" size="sm">
                    Dias sem planejamentos
                  </q-chip>
                </div>
                <div class="text-caption text-grey-7 q-mb-sm">
                  <q-icon name="lightbulb" size="14px" class="q-mr-xs" />
                  Clique em um dia destacado para ver os detalhes do planejamento.
                </div>
                <div v-if="planejamentoDataSelecionada" class="q-mt-md">
                  <q-separator class="q-mb-md" />
                  <div class="text-subtitle2 q-mb-sm">
                    <q-icon name="event_available" class="q-mr-xs" />
                    Planejamento para {{ formatarData(dataSelecionada) }}:
                  </div>
                  <q-card flat bordered class="q-pa-md bg-primary text-white">
                    <div class="text-h6 text-weight-bold q-mb-sm">
                      {{ planejamentoDataSelecionada.nome || `Planejamento #${planejamentoDataSelecionada.id}` }}
                    </div>
                    
                    <!-- Período da Viagem -->
                    <div v-if="planejamentoDataSelecionada.periodo" class="q-mb-sm">
                      <div class="text-caption q-mb-xs">Período da Viagem:</div>
                      <div class="row q-gutter-xs items-center">
                        <q-chip size="sm" color="white" text-color="primary" icon="event">
                          <span class="text-weight-medium">Início:</span> {{ formatarData(planejamentoDataSelecionada.periodo.data_inicio) }}
                        </q-chip>
                        <q-icon name="arrow_forward" color="white" size="16px" />
                        <q-chip size="sm" color="white" text-color="primary" icon="event">
                          <span class="text-weight-medium">Fim:</span> {{ formatarData(planejamentoDataSelecionada.periodo.data_fim) }}
                        </q-chip>
                      </div>
                    </div>
                    
                    <div class="row q-gutter-md q-mb-sm">
                      <div class="col-12 col-sm-6">
                        <q-icon name="attractions" size="16px" class="q-mr-xs" />
                        <span class="text-body2">{{ getTotalAtracoes(planejamentoDataSelecionada) }} atração(ões)</span>
                      </div>
                      <div v-if="planejamentoDataSelecionada.parques && planejamentoDataSelecionada.parques.length > 0" class="col-12 col-sm-6">
                        <q-icon name="park" size="16px" class="q-mr-xs" />
                        <span class="text-body2">{{ planejamentoDataSelecionada.parques.length }} parque(s)</span>
                      </div>
                    </div>
                    <div v-if="getDatasEspecificasData(planejamentoDataSelecionada, dataSelecionada).length > 0" class="q-mt-sm">
                      <div class="text-caption q-mb-xs">Períodos agendados:</div>
                      <div class="q-gutter-xs">
                        <q-chip
                          v-for="periodo in getDatasEspecificasData(planejamentoDataSelecionada, dataSelecionada)"
                          :key="periodo"
                          :color="getPeriodoColor(periodo)"
                          text-color="white"
                          size="sm"
                          :icon="getPeriodoIcon(periodo)"
                        >
                          {{ formatarPeriodo(periodo) }}
                        </q-chip>
                      </div>
                    </div>
                    <div class="q-mt-md row q-gutter-sm">
                      <q-btn
                        flat
                        dense
                        size="sm"
                        color="white"
                        text-color="primary"
                        icon="visibility"
                        label="Ver Detalhes"
                        @click="verDetalhes(planejamentoDataSelecionada)"
                      />
                      <q-btn
                        flat
                        dense
                        size="sm"
                        color="white"
                        text-color="primary"
                        icon="edit"
                        label="Editar"
                        @click="editarPlanejamento(planejamentoDataSelecionada)"
                      />
                    </div>
                  </q-card>
                </div>
                <div v-else-if="dataSelecionada && !planejamentoDataSelecionada" class="q-mt-md">
                  <q-banner class="bg-grey-3">
                    <template v-slot:avatar>
                      <q-icon name="info" color="grey-7" />
                    </template>
                    Nenhum planejamento encontrado para esta data.
                  </q-banner>
                </div>
              </div>
            </div>
          </q-card-section>
        </q-card>

        <!-- Loading -->
        <div v-if="loading" class="text-center q-pa-xl">
          <q-spinner color="primary" size="3em" />
          <div class="text-body2 text-grey-7 q-mt-md">Carregando planejamentos...</div>
        </div>

        <!-- Lista Vazia -->
        <div v-else-if="planejamentos.length === 0" class="text-center q-pa-xl">
          <q-icon name="event_note" size="4em" color="grey-5" />
          <div class="text-h6 text-grey-7 q-mt-md">Nenhum planejamento encontrado</div>
          <div class="text-caption text-grey-6 q-mt-sm">
            Crie seu primeiro planejamento clicando no botão acima.
          </div>
        </div>

        <!-- Lista de Planejamentos -->
        <div v-else class="q-gutter-md">
          <q-card
            v-for="planejamento in planejamentos"
            :key="planejamento.id"
            flat
            bordered
            class="q-mb-md planejamento-card"
          >
            <q-card-section>
              <div class="row items-center justify-between q-mb-md">
                <div class="col">
                  <div class="text-h6 text-weight-bold text-primary">
                    {{ planejamento.nome || `Planejamento #${planejamento.id}` }}
                  </div>
                  <div class="text-caption text-grey-7 q-mt-xs">
                    <q-icon name="event" size="14px" class="q-mr-xs" />
                    Criado em {{ formatarData(planejamento.created_at) }}
                    <span v-if="planejamento.updated_at && planejamento.updated_at !== planejamento.created_at">
                      • Atualizado em {{ formatarData(planejamento.updated_at) }}
                    </span>
                  </div>
                </div>
                <div class="col-auto q-gutter-sm">
                  <q-btn
                    flat
                    dense
                    icon="visibility"
                    color="info"
                    @click="verDetalhes(planejamento)"
                  >
                    <q-tooltip>Ver Detalhes</q-tooltip>
                  </q-btn>
                  <q-btn
                    flat
                    dense
                    icon="edit"
                    color="primary"
                    @click="editarPlanejamento(planejamento)"
                  >
                    <q-tooltip>Editar</q-tooltip>
                  </q-btn>
                  <q-btn
                    flat
                    dense
                    icon="delete"
                    color="negative"
                    @click="confirmarExclusao(planejamento)"
                  >
                    <q-tooltip>Excluir</q-tooltip>
                  </q-btn>
                </div>
              </div>

              <q-separator class="q-mb-md" />

              <!-- Período -->
              <div v-if="planejamento.periodo" class="q-mb-md">
                <div class="text-subtitle2 q-mb-sm">
                  <q-icon name="calendar_today" size="16px" class="q-mr-xs" />
                  Período da Viagem:
                </div>
                <div class="row q-gutter-sm items-center">
                  <q-chip color="primary" text-color="white" icon="event">
                    <span class="text-weight-medium">Início:</span> {{ formatarData(planejamento.periodo.data_inicio) }}
                  </q-chip>
                  <q-icon name="arrow_forward" color="primary" size="20px" />
                  <q-chip color="primary" text-color="white" icon="event">
                    <span class="text-weight-medium">Fim:</span> {{ formatarData(planejamento.periodo.data_fim) }}
                  </q-chip>
                </div>
              </div>

              <!-- Destinos -->
              <div v-if="planejamento.destinos && planejamento.destinos.length > 0" class="q-mb-md">
                <div class="text-subtitle2 q-mb-sm">
                  <q-icon name="place" size="16px" class="q-mr-xs" />
                  Destinos:
                </div>
                <div class="q-gutter-xs">
                  <q-chip
                    v-for="destino in planejamento.destinos"
                    :key="destino.id"
                    color="info"
                    text-color="white"
                    icon="location_on"
                  >
                    {{ destino.nome }}
                  </q-chip>
                </div>
              </div>

              <!-- Parques -->
              <div v-if="planejamento.parques && planejamento.parques.length > 0" class="q-mb-md">
                <div class="text-subtitle2 q-mb-sm">
                  <q-icon name="attractions" size="16px" class="q-mr-xs" />
                  Parques:
                </div>
                <div class="q-gutter-xs">
                  <q-chip
                    v-for="parque in planejamento.parques"
                    :key="parque.id"
                    color="primary"
                    text-color="white"
                    icon="park"
                  >
                    {{ parque.nome }}
                  </q-chip>
                </div>
              </div>

              <!-- Resumo de Atrações e Datas -->
              <div class="row q-gutter-md">
                <div v-if="planejamento.atracoes && planejamento.atracoes.length > 0" class="col-12 col-sm-6">
                  <div class="text-subtitle2 q-mb-sm">
                    <q-icon name="star" size="16px" class="q-mr-xs" />
                    Atrações Selecionadas:
                  </div>
                  <div class="text-body2 text-grey-8">
                    {{ getTotalAtracoes(planejamento) }} atração(ões) em {{ planejamento.atracoes.length }} parque(s)
                  </div>
                </div>
                <div v-if="planejamento.datas && planejamento.datas.length > 0" class="col-12 col-sm-6">
                  <div class="text-subtitle2 q-mb-sm">
                    <q-icon name="event_available" size="16px" class="q-mr-xs" />
                    Datas Agendadas:
                  </div>
                  <div class="text-body2 text-grey-8">
                    {{ planejamento.datas.length }} data(s) com visita(s) planejada(s)
                  </div>
                </div>
              </div>
            </q-card-section>
          </q-card>
        </div>

        <!-- Dialog de Detalhes - Modal Responsivo -->
        <q-dialog 
          v-model="dialogDetalhes" 
          persistent
          :maximized="$q.screen.lt.md"
          :full-width="$q.screen.lt.md"
        >
          <q-card 
            :style="$q.screen.lt.md 
              ? 'width: 100%; height: 100%' 
              : 'min-width: 900px; max-width: 95vw; max-height: 90vh'"
            class="modal-detalhes"
          >
            <q-card-section class="row items-center q-pb-none bg-primary text-white">
              <div class="text-h5 text-weight-bold">Detalhes do Planejamento</div>
              <q-space />
              <q-btn 
                icon="close" 
                flat 
                round 
                dense 
                v-close-popup
                color="white"
              />
            </q-card-section>

            <q-card-section class="q-pt-md modal-content" :class="{'q-pa-md': $q.screen.lt.md}">
              <div v-if="planejamentoDetalhes">
                <!-- Nome -->
                <div class="text-h5 text-weight-bold text-primary q-mb-lg" :class="{'text-h6': $q.screen.lt.md}">
                  <q-icon name="event_note" size="28px" class="q-mr-sm" />
                  {{ planejamentoDetalhes.nome || `Planejamento #${planejamentoDetalhes.id}` }}
                </div>

                <!-- Período -->
                <div v-if="planejamentoDetalhes.periodo" class="q-mb-lg">
                  <div class="text-subtitle1 q-mb-sm text-weight-medium">
                    <q-icon name="calendar_today" class="q-mr-xs" />
                    Período da Viagem
                  </div>
                  <div class="row q-gutter-sm items-center" :class="{'column': $q.screen.lt.sm}">
                    <q-chip color="primary" text-color="white" size="md" icon="event">
                      <span class="text-weight-medium">Início:</span> {{ formatarData(planejamentoDetalhes.periodo.data_inicio) }}
                    </q-chip>
                    <q-icon name="arrow_forward" color="primary" size="20px" />
                    <q-chip color="primary" text-color="white" size="md" icon="event">
                      <span class="text-weight-medium">Fim:</span> {{ formatarData(planejamentoDetalhes.periodo.data_fim) }}
                    </q-chip>
                  </div>
                </div>

                <!-- Destinos -->
                <div v-if="planejamentoDetalhes.destinos && planejamentoDetalhes.destinos.length > 0" class="q-mb-lg">
                  <div class="text-subtitle1 q-mb-sm text-weight-medium">
                    <q-icon name="place" class="q-mr-xs" />
                    Destinos
                  </div>
                  <div class="q-gutter-xs">
                    <q-chip
                      v-for="destino in planejamentoDetalhes.destinos"
                      :key="destino.id"
                      color="info"
                      text-color="white"
                      :size="$q.screen.lt.md ? 'md' : 'md'"
                      icon="location_on"
                    >
                      {{ destino.nome }}
                    </q-chip>
                  </div>
                </div>

                <!-- Parques -->
                <div v-if="planejamentoDetalhes.parques && planejamentoDetalhes.parques.length > 0" class="q-mb-lg">
                  <div class="text-subtitle1 q-mb-sm text-weight-medium">
                    <q-icon name="attractions" class="q-mr-xs" />
                    Parques
                  </div>
                  <div class="q-gutter-xs">
                    <q-chip
                      v-for="parque in planejamentoDetalhes.parques"
                      :key="parque.id"
                      color="primary"
                      text-color="white"
                      :size="$q.screen.lt.md ? 'md' : 'md'"
                      icon="park"
                    >
                      {{ parque.nome }}
                    </q-chip>
                  </div>
                </div>

                <!-- Atrações e Datas -->
                <div v-if="planejamentoDetalhes.datas && planejamentoDetalhes.datas.length > 0" class="q-mb-lg">
                  <div class="row items-center justify-between q-mb-md">
                    <div class="text-subtitle1 text-weight-medium">
                      <q-icon name="event_available" class="q-mr-xs" />
                      Atrações e Datas de Visita
                    </div>
                    <q-btn
                      v-if="carregandoTempos"
                      flat
                      dense
                      size="sm"
                      :loading="carregandoTempos"
                      label="Atualizando tempos..."
                    />
                    <q-btn
                      v-else
                      flat
                      dense
                      size="sm"
                      icon="refresh"
                      label="Atualizar Tempos"
                      color="primary"
                      @click="carregarTemposEspera"
                    />
                  </div>
                  <div class="row q-col-gutter-md">
                    <div 
                      v-for="(dataItem, index) in atracoesOrdenadas"
                      :key="index"
                      :class="$q.screen.lt.md ? 'col-12' : 'col-12 col-md-6'"
                    >
                      <q-card
                        flat
                        bordered
                        class="q-mb-sm card-atracao"
                      >
                        <q-card-section>
                          <div class="text-weight-medium q-mb-sm text-body1">
                            <q-icon name="park" size="16px" class="q-mr-xs text-primary" />
                            {{ getNomeParqueDetalhes(dataItem.parque_id) }}
                          </div>
                          <div class="text-body2 text-grey-7 q-mb-sm">
                            <q-icon name="star" size="14px" class="q-mr-xs" />
                            {{ getNomeAtracaoDetalhes(dataItem.parque_id, dataItem.atracao_id) }}
                          </div>
                          <q-separator class="q-mb-sm" />
                          <div class="row items-center q-gutter-sm q-mb-sm" :class="{'column items-start': $q.screen.lt.xs}">
                            <q-chip
                              color="primary"
                              text-color="white"
                              icon="event"
                              :size="$q.screen.lt.md ? 'sm' : 'md'"
                            >
                              {{ formatarData(dataItem.data) }}
                            </q-chip>
                            <q-chip
                              v-for="periodo in dataItem.periodos"
                              :key="periodo"
                              :color="getPeriodoColor(periodo)"
                              text-color="white"
                              :icon="getPeriodoIcon(periodo)"
                              :size="$q.screen.lt.md ? 'sm' : 'md'"
                            >
                              {{ formatarPeriodo(periodo) }}
                            </q-chip>
                          </div>
                          <!-- Tempo de Espera -->
                          <div class="row items-center q-gutter-xs">
                            <q-icon name="schedule" size="16px" :color="getTempoEsperaColor(dataItem.atracao_id)" />
                            <span class="text-body2 text-weight-medium" :class="getTempoEsperaTextColor(dataItem.atracao_id)">
                              Tempo de Fila: 
                              <strong>{{ getTempoEsperaFormatado(dataItem.atracao_id) }}</strong>
                            </span>
                          </div>
                        </q-card-section>
                      </q-card>
                    </div>
                  </div>
                </div>

                <!-- Atrações Selecionadas (sem datas específicas) -->
                <div v-if="planejamentoDetalhes.atracoes && planejamentoDetalhes.atracoes.length > 0" class="q-mb-lg">
                  <div class="text-subtitle1 q-mb-sm text-weight-medium">
                    <q-icon name="star" class="q-mr-xs" />
                    Atrações Preferidas
                  </div>
                  <q-card
                    v-for="atracaoItem in planejamentoDetalhes.atracoes"
                    :key="atracaoItem.parque_id"
                    flat
                    bordered
                    class="q-mb-sm"
                  >
                    <q-card-section>
                      <div class="text-weight-medium q-mb-xs">
                        <q-icon name="park" size="16px" class="q-mr-xs text-primary" />
                        {{ getNomeParqueDetalhes(atracaoItem.parque_id) }}
                      </div>
                      <div class="text-body2 text-grey-7">
                        <q-icon name="attractions" size="14px" class="q-mr-xs" />
                        {{ atracaoItem.entity_ids?.length || 0 }} atração(ões) selecionada(s)
                      </div>
                    </q-card-section>
                  </q-card>
                </div>
              </div>
            </q-card-section>

            <q-card-actions 
              align="right" 
              class="q-pa-md bg-grey-1"
              :class="{'q-pa-sm': $q.screen.lt.md}"
            >
              <q-btn 
                flat 
                label="Fechar" 
                color="grey-8"
                icon="close"
                :size="$q.screen.lt.md ? 'md' : 'sm'"
                v-close-popup 
              />
              <q-btn
                unelevated
                label="Editar"
                color="primary"
                icon="edit"
                :size="$q.screen.lt.md ? 'md' : 'sm'"
                @click="dialogDetalhes = false; editarPlanejamento(planejamentoDetalhes)"
              />
            </q-card-actions>
          </q-card>
        </q-dialog>

        <!-- Dialog de Edição -->
        <q-dialog v-model="dialogEdicao" persistent maximized>
          <q-card>
            <q-card-section class="row items-center q-pb-none">
              <div class="text-h6">Editar Planejamento</div>
              <q-space />
              <q-btn icon="close" flat round dense v-close-popup />
            </q-card-section>

            <q-card-section>
              <!-- Formulário de edição similar ao de criação -->
              <div class="text-h6 q-mb-md">Parques Selecionados</div>
              <div class="q-gutter-xs q-mb-md">
                <q-chip
                  v-for="parque in planejamentoEditando?.parques"
                  :key="parque.id"
                  color="primary"
                  text-color="white"
                >
                  {{ parque.nome }}
                </q-chip>
              </div>

              <q-separator class="q-mb-md" />

              <!-- Editar Datas -->
              <div class="q-mb-md">
                <div class="text-h6 q-mb-md">Datas de Visita</div>
                <div v-for="dataItem in planejamentoEditando?.datas" :key="dataItem.parque_id" class="q-mb-md">
                  <div class="text-weight-medium q-mb-sm">
                    {{ getNomeParque(dataItem.parque_id) }}:
                  </div>
                  <div class="q-gutter-sm">
                    <q-chip
                      v-for="(data, index) in dataItem.datas"
                      :key="index"
                      removable
                      @remove="removerDataEdicao(dataItem.parque_id, index)"
                      outline
                      color="primary"
                    >
                      {{ formatarDataCompleta(data) }}
                    </q-chip>
                    <q-btn
                      icon="add"
                      label="Adicionar Data"
                      color="primary"
                      outline
                      size="sm"
                      @click="mostrarDialogDataEdicao(dataItem.parque_id)"
                    />
                  </div>
                </div>
              </div>

              <q-separator class="q-mb-md" />

              <!-- Adicionar Atrações -->
              <div class="q-mb-md">
                <div class="text-h6 q-mb-md">Adicionar Mais Atrações</div>
                <q-select
                  v-model="novoParqueAtracao"
                  :options="parquesEditando"
                  option-label="nome"
                  option-value="id"
                  label="Selecionar Parque"
                  outlined
                  dense
                  class="q-mb-md"
                  @update:model-value="carregarAtracoesEdicao"
                />
                <div v-if="atracoesDisponiveisEdicao.length > 0" class="q-gutter-sm">
                  <q-chip
                    v-for="atracao in atracoesDisponiveisEdicao"
                    :key="atracao.id"
                    :class="{'bg-primary text-white': atracaoJaSelecionada(atracao.id)}"
                    clickable
                    @click="toggleAtracaoEdicao(atracao)"
                  >
                    {{ atracao.name }}
                  </q-chip>
                </div>
              </div>
            </q-card-section>

            <q-card-actions align="right">
              <q-btn flat label="Cancelar" color="primary" v-close-popup />
              <q-btn
                flat
                label="Salvar"
                color="primary"
                @click="salvarEdicao"
                :loading="salvandoEdicao"
              />
            </q-card-actions>
          </q-card>
        </q-dialog>

        <!-- Dialog para adicionar data na edição -->
        <q-dialog v-model="dialogDataEdicao" persistent>
          <q-card style="min-width: 300px">
            <q-card-section>
              <div class="text-h6">Adicionar Data</div>
              <div class="text-caption text-grey-7 q-mb-md">
                {{ getNomeParque(parqueDataEdicaoId) }}
              </div>
            </q-card-section>

            <q-card-section>
              <q-date v-model="novaDataEdicao" mask="YYYY-MM-DD" />
            </q-card-section>

            <q-card-actions align="right">
              <q-btn flat label="Cancelar" color="primary" v-close-popup />
              <q-btn flat label="Adicionar" color="primary" @click="adicionarDataEdicao" />
            </q-card-actions>
          </q-card>
        </q-dialog>
      </q-page>
    </q-page-container>
  </q-layout>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useQuasar } from 'quasar'
import { usePlanejamentoStore } from 'stores/planejamento-store'
import { api } from 'boot/axios'

const $q = useQuasar()
const planejamentoStore = usePlanejamentoStore()

const loading = ref(false)
const planejamentos = ref([])
const dataSelecionada = ref(null)

// Estado para detalhes
const dialogDetalhes = ref(false)
const planejamentoDetalhes = ref(null)
const temposEspera = ref({}) // { atracaoId: waitTime }
const carregandoTempos = ref(false)

// Estado para edição
const dialogEdicao = ref(false)
const planejamentoEditando = ref(null)
const salvandoEdicao = ref(false)
const novoParqueAtracao = ref(null)
const atracoesDisponiveisEdicao = ref([])
const parquesEditando = computed(() => {
  if (!planejamentoEditando.value) return []
  return planejamentoEditando.value.parques || []
})

// Estado para adicionar data na edição
const dialogDataEdicao = ref(false)
const parqueDataEdicaoId = ref(null)
const novaDataEdicao = ref(null)

// Métodos
const formatarData = (data) => {
  const dataStr = typeof data === 'object' && data !== null ? data.data : data
  const date = new Date(dataStr)
  return date.toLocaleDateString('pt-BR')
}

const formatarDataCompleta = (data) => {
  const dataStr = typeof data === 'object' && data !== null ? data.data : data
  const date = new Date(dataStr)
  const dataFormatada = date.toLocaleDateString('pt-BR')
  
  // Adicionar períodos se existirem
  if (typeof data === 'object' && data !== null && data.periodos && data.periodos.length > 0) {
    const periodosMap = {
      manha: 'Manhã',
      tarde: 'Tarde',
      noite: 'Noite'
    }
    const periodos = data.periodos.map(p => periodosMap[p] || p).join(', ')
    return `${dataFormatada} (${periodos})`
  }
  
  return dataFormatada
}

const getNomeParque = (parqueId) => {
  if (!planejamentoEditando.value) {
    // Buscar no planejamento atual da lista
    const planej = planejamentos.value.find((p) =>
      p.parques?.some((parque) => parque.id === parqueId)
    )
    if (planej) {
      const parque = planej.parques.find((p) => p.id === parqueId)
      return parque?.nome || 'Parque desconhecido'
    }
    return 'Parque desconhecido'
  }
  const parque = planejamentoEditando.value.parques.find((p) => p.id === parqueId)
  return parque?.nome || 'Parque desconhecido'
}

const getNomeParqueDetalhes = (parqueId) => {
  if (!planejamentoDetalhes.value) return 'Parque desconhecido'
  const parque = planejamentoDetalhes.value.parques?.find((p) => p.id === parqueId)
  return parque?.nome || 'Parque desconhecido'
}

const getNomeAtracaoDetalhes = (parqueId, atracaoId) => {
  // Por enquanto retornar apenas o ID, mas poderia buscar da API se necessário
  return `Atração #${atracaoId}`
}

const getTotalAtracoes = (planejamento) => {
  if (!planejamento.atracoes || planejamento.atracoes.length === 0) return 0
  return planejamento.atracoes.reduce((total, item) => {
    return total + (item.entity_ids?.length || 0)
  }, 0)
}

// Extrair todas as datas dos planejamentos
const extrairDatasPlanejamentos = () => {
  const datas = new Set()
  
  planejamentos.value.forEach(planejamento => {
    // Adicionar datas do período
    if (planejamento.periodo) {
      const inicio = new Date(planejamento.periodo.data_inicio)
      const fim = new Date(planejamento.periodo.data_fim)
      
      for (let d = new Date(inicio); d <= fim; d.setDate(d.getDate() + 1)) {
        const dataStr = d.toISOString().split('T')[0]
        datas.add(dataStr)
      }
    }
    
    // Adicionar datas específicas agendadas
    if (planejamento.datas && Array.isArray(planejamento.datas)) {
      planejamento.datas.forEach(dataItem => {
        if (dataItem.data) {
          const dataStr = typeof dataItem.data === 'string' 
            ? dataItem.data 
            : dataItem.data.split('T')[0]
          datas.add(dataStr)
        }
      })
    }
    
    // Adicionar datas dos dias dos parques
    if (planejamento.diasParques && Array.isArray(planejamento.diasParques)) {
      planejamento.diasParques.forEach(parqueDias => {
        if (parqueDias.datas && Array.isArray(parqueDias.datas)) {
          parqueDias.datas.forEach(data => {
            const dataStr = typeof data === 'string' 
              ? data 
              : data.split('T')[0]
            datas.add(dataStr)
          })
        }
      })
    }
  })
  
  return Array.from(datas)
}

// Computed para datas com planejamentos
const datasComPlanejamentos = computed(() => {
  const datas = extrairDatasPlanejamentos()
  // Garantir que todas as datas estão no formato YYYY-MM-DD
  return datas.map(d => {
    if (typeof d === 'string' && d.includes('T')) {
      return d.split('T')[0]
    }
    return d
  })
})

// Função para verificar se uma data tem planejamento (usada pelo q-date)
const verificarDataComPlanejamento = (date) => {
  if (!date) return false
  
  const datas = datasComPlanejamentos.value
  // O q-date passa a data no formato da máscara (YYYY-MM-DD)
  // Garantir que a data está no formato correto
  const dataFormatada = typeof date === 'string' 
    ? date 
    : (date instanceof Date ? date.toISOString().split('T')[0] : date.split('T')[0])
  
  return datas.includes(dataFormatada)
}

// Função para opções de data (permitir todas as datas)
const opcoesData = () => {
  return true
}

// Função para encontrar planejamento por data (prioriza datas específicas)
const encontrarPlanejamentoPorData = (data) => {
  if (!data) return null
  
  const dataStr = typeof data === 'string' 
    ? data 
    : new Date(data).toISOString().split('T')[0]
  
  const planejamentosComData = []
  
  // Buscar todos os planejamentos que têm esta data
  for (const planejamento of planejamentos.value) {
    let temData = false
    let prioridade = 0 // 0 = período geral, 1 = dia parque, 2 = data específica agendada
    
    // Verificar datas específicas agendadas (maior prioridade)
    if (planejamento.datas && Array.isArray(planejamento.datas)) {
      const temDataEspecifica = planejamento.datas.some(dataItem => {
        const dataItemStr = typeof dataItem.data === 'string' 
          ? dataItem.data 
          : (dataItem.data?.split('T')?.[0] || dataItem.data)
        return dataItemStr === dataStr
      })
      if (temDataEspecifica) {
        temData = true
        prioridade = 2
      }
    }
    
    // Verificar dias dos parques (prioridade média)
    if (!temData && planejamento.diasParques && Array.isArray(planejamento.diasParques)) {
      const temDiaParque = planejamento.diasParques.some(parqueDias => {
        return parqueDias.datas && parqueDias.datas.some(d => {
          const dStr = typeof d === 'string' ? d : (d.split('T')?.[0] || d)
          return dStr === dataStr
        })
      })
      if (temDiaParque) {
        temData = true
        prioridade = 1
      }
    }
    
    // Verificar se está no período (menor prioridade)
    if (!temData && planejamento.periodo) {
      const inicio = new Date(planejamento.periodo.data_inicio)
      const fim = new Date(planejamento.periodo.data_fim)
      const dataAtual = new Date(dataStr)
      
      if (dataAtual >= inicio && dataAtual <= fim) {
        temData = true
        prioridade = 0
      }
    }
    
    if (temData) {
      planejamentosComData.push({ planejamento, prioridade })
    }
  }
  
  // Retornar o planejamento com maior prioridade
  if (planejamentosComData.length > 0) {
    planejamentosComData.sort((a, b) => b.prioridade - a.prioridade)
    return planejamentosComData[0].planejamento
  }
  
  return null
}

// Computed para planejamento da data selecionada
const planejamentoDataSelecionada = computed(() => {
  if (!dataSelecionada.value) return null
  return encontrarPlanejamentoPorData(dataSelecionada.value)
})

// Função para obter períodos agendados para uma data específica
const getDatasEspecificasData = (planejamento, data) => {
  if (!planejamento || !data || !planejamento.datas) return []
  
  const dataStr = typeof data === 'string' 
    ? data 
    : new Date(data).toISOString().split('T')[0]
  
  const periodos = []
  
  planejamento.datas.forEach(dataItem => {
    const dataItemStr = typeof dataItem.data === 'string' 
      ? dataItem.data 
      : (dataItem.data?.split('T')?.[0] || dataItem.data)
    
    if (dataItemStr === dataStr && dataItem.periodos && Array.isArray(dataItem.periodos)) {
      periodos.push(...dataItem.periodos)
    }
  })
  
  return [...new Set(periodos)] // Remove duplicatas
}

// Função chamada quando uma data é selecionada
const onDataSelecionada = (data) => {
  dataSelecionada.value = data
  // O planejamento será carregado automaticamente pelo computed
}

const formatarPeriodo = (periodo) => {
  const periodosMap = {
    manha: 'Manhã',
    tarde: 'Tarde',
    noite: 'Noite'
  }
  return periodosMap[periodo] || periodo
}

const getPeriodoColor = (periodo) => {
  const coresMap = {
    manha: 'orange',
    tarde: 'blue',
    noite: 'purple'
  }
  return coresMap[periodo] || 'grey'
}

const getPeriodoIcon = (periodo) => {
  const iconsMap = {
    manha: 'wb_sunny',
    tarde: 'brightness_5',
    noite: 'nights_stay'
  }
  return iconsMap[periodo] || 'schedule'
}

// Computed para atrações ordenadas por tempo de espera
const atracoesOrdenadas = computed(() => {
  if (!planejamentoDetalhes.value || !planejamentoDetalhes.value.datas) {
    return []
  }
  
  const datas = [...planejamentoDetalhes.value.datas]
  
  // Ordenar por tempo de espera (menor para maior)
  return datas.sort((a, b) => {
    const tempoA = temposEspera.value[a.atracao_id] || Infinity
    const tempoB = temposEspera.value[b.atracao_id] || Infinity
    
    // Se ambos têm tempo, ordenar por tempo
    if (tempoA !== Infinity && tempoB !== Infinity) {
      return tempoA - tempoB
    }
    
    // Se apenas um tem tempo, ele vem primeiro
    if (tempoA !== Infinity) return -1
    if (tempoB !== Infinity) return 1
    
    // Se nenhum tem tempo, manter ordem original
    return 0
  })
})

// Função para buscar tempos de espera de todas as atrações
const carregarTemposEspera = async () => {
  if (!planejamentoDetalhes.value || !planejamentoDetalhes.value.datas) {
    return
  }
  
  carregandoTempos.value = true
  temposEspera.value = {}
  
  // Buscar tempo de espera de cada atração única
  const atracoesUnicas = new Set()
  planejamentoDetalhes.value.datas.forEach(dataItem => {
    if (dataItem.atracao_id) {
      atracoesUnicas.add(dataItem.atracao_id)
    }
  })
  
  // Buscar tempos em paralelo
  const promises = Array.from(atracoesUnicas).map(async (atracaoId) => {
    try {
      const response = await api.get(`/entity/${atracaoId}/live`)
      const liveData = response.data?.liveData || []
      
      // Procurar tempo de espera no primeiro item de liveData
      if (liveData.length > 0) {
        const item = liveData[0]
        if (item.queue?.STANDBY?.waitTime !== undefined) {
          temposEspera.value[atracaoId] = item.queue.STANDBY.waitTime
        }
      }
    } catch (error) {
      console.error(`Erro ao buscar tempo de espera da atração ${atracaoId}:`, error)
      // Não definir tempo se houver erro
    }
  })
  
  await Promise.all(promises)
  carregandoTempos.value = false
}

// Função para obter tempo de espera formatado
const getTempoEsperaFormatado = (atracaoId) => {
  const tempo = temposEspera.value[atracaoId]
  if (tempo === undefined || tempo === null) {
    return 'Carregando...'
  }
  if (tempo === 0) {
    return 'Sem fila'
  }
  return `${tempo} min`
}

// Função para obter cor do tempo de espera
const getTempoEsperaColor = (atracaoId) => {
  const tempo = temposEspera.value[atracaoId]
  if (tempo === undefined || tempo === null) return 'grey'
  if (tempo === 0) return 'positive'
  if (tempo <= 30) return 'positive'
  if (tempo <= 60) return 'warning'
  return 'negative'
}

// Função para obter cor do texto do tempo de espera
const getTempoEsperaTextColor = (atracaoId) => {
  const tempo = temposEspera.value[atracaoId]
  if (tempo === undefined || tempo === null) return 'text-grey-7'
  if (tempo === 0) return 'text-positive'
  if (tempo <= 30) return 'text-positive'
  if (tempo <= 60) return 'text-warning'
  return 'text-negative'
}

const verDetalhes = async (planejamento) => {
  const result = await planejamentoStore.fetchPlanejamento(planejamento.id)
  if (result.success) {
    planejamentoDetalhes.value = result.data
    dialogDetalhes.value = true
    // Carregar tempos de espera automaticamente
    await carregarTemposEspera()
  } else {
    $q.notify({
      type: 'negative',
      message: result.message || 'Erro ao carregar detalhes do planejamento',
      position: 'top',
    })
  }
}

const editarPlanejamento = async (planejamento) => {
  // Carregar dados completos do planejamento
  const result = await planejamentoStore.fetchPlanejamento(planejamento.id)
  if (result.success) {
    planejamentoEditando.value = JSON.parse(JSON.stringify(result.data))
    dialogEdicao.value = true
  }
}

const confirmarExclusao = (planejamento) => {
  $q.dialog({
    title: 'Confirmar Exclusão',
    message: 'Tem certeza que deseja excluir este planejamento?',
    cancel: true,
    persistent: true,
  }).onOk(async () => {
    const result = await planejamentoStore.deletePlanejamento(planejamento.id)
    if (result.success) {
      $q.notify({
        type: 'positive',
        message: 'Planejamento excluído com sucesso!',
        position: 'top',
      })
      await carregarPlanejamentos()
    } else {
      $q.notify({
        type: 'negative',
        message: result.message || 'Erro ao excluir planejamento',
        position: 'top',
      })
    }
  })
}

const mostrarDialogDataEdicao = (parqueId) => {
  parqueDataEdicaoId.value = parqueId
  novaDataEdicao.value = null
  dialogDataEdicao.value = true
}

const adicionarDataEdicao = () => {
  if (!novaDataEdicao.value || !parqueDataEdicaoId.value) return

  const dataItem = planejamentoEditando.value.datas.find(
    (d) => d.parque_id === parqueDataEdicaoId.value
  )

  if (dataItem) {
    if (!dataItem.datas.includes(novaDataEdicao.value)) {
      dataItem.datas.push(novaDataEdicao.value)
      dataItem.datas.sort()
    }
  }

  dialogDataEdicao.value = false
  novaDataEdicao.value = null
}

const removerDataEdicao = (parqueId, index) => {
  const dataItem = planejamentoEditando.value.datas.find((d) => d.parque_id === parqueId)
  if (dataItem) {
    dataItem.datas.splice(index, 1)
  }
}

const carregarAtracoesEdicao = async () => {
  if (!novoParqueAtracao.value) {
    atracoesDisponiveisEdicao.value = []
    return
  }

  try {
    const response = await api.get(`/parques/${novoParqueAtracao.value.id}/details`)
    const atracoes = (response.data.children || []).filter(
      (entity) => entity.entityType === 'ATTRACTION'
    )
    atracoesDisponiveisEdicao.value = atracoes
  } catch (error) {
    console.error('Erro ao carregar atrações:', error)
    atracoesDisponiveisEdicao.value = []
  }
}

const atracaoJaSelecionada = (atracaoId) => {
  if (!planejamentoEditando.value) return false
  for (const atracaoItem of planejamentoEditando.value.atracoes || []) {
    if (atracaoItem.entity_ids?.includes(atracaoId)) {
      return true
    }
  }
  return false
}

const toggleAtracaoEdicao = (atracao) => {
  if (!novoParqueAtracao.value || !planejamentoEditando.value) return

  let atracaoItem = planejamentoEditando.value.atracoes.find(
    (a) => a.parque_id === novoParqueAtracao.value.id
  )

  if (!atracaoItem) {
    atracaoItem = {
      parque_id: novoParqueAtracao.value.id,
      entity_ids: [],
    }
    if (!planejamentoEditando.value.atracoes) {
      planejamentoEditando.value.atracoes = []
    }
    planejamentoEditando.value.atracoes.push(atracaoItem)
  }

  const index = atracaoItem.entity_ids.indexOf(atracao.id)
  if (index === -1) {
    atracaoItem.entity_ids.push(atracao.id)
  } else {
    atracaoItem.entity_ids.splice(index, 1)
  }
}

const salvarEdicao = async () => {
  salvandoEdicao.value = true
  const result = await planejamentoStore.updatePlanejamento(
    planejamentoEditando.value.id,
    planejamentoEditando.value
  )

  if (result.success) {
    $q.notify({
      type: 'positive',
      message: 'Planejamento atualizado com sucesso!',
      position: 'top',
    })
    dialogEdicao.value = false
    await carregarPlanejamentos()
  } else {
    $q.notify({
      type: 'negative',
      message: result.message || 'Erro ao atualizar planejamento',
      position: 'top',
    })
  }
  salvandoEdicao.value = false
}

const carregarPlanejamentos = async () => {
  loading.value = true
  const result = await planejamentoStore.fetchPlanejamentos()
  if (result.success) {
    planejamentos.value = result.data
  } else {
    $q.notify({
      type: 'negative',
      message: 'Erro ao carregar planejamentos',
      position: 'top',
    })
  }
  loading.value = false
}

onMounted(async () => {
  await carregarPlanejamentos()
})
</script>

<style scoped>
.planejamento-card {
  transition: all 0.3s ease;
}

.planejamento-card:hover {
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
  transform: translateY(-2px);
}

/* Estilos para o calendário - destacar dias com planejamentos em VERDE */
:deep(.calendario-planejamentos) {
  /* Garantir que os eventos sejam visíveis */
}

:deep(.calendario-planejamentos .q-date__calendar-item) {
  position: relative;
}

/* Estilo para dias com eventos (planejamentos) - VERDE */
:deep(.calendario-planejamentos .q-date__calendar-item--event),
:deep(.calendario-planejamentos .q-date__calendar-item[data-event="true"]) {
  background-color: rgba(76, 175, 80, 0.25) !important;
  border: 2px solid #4caf50 !important;
  border-radius: 50% !important;
  font-weight: 600 !important;
  color: #2e7d32 !important;
}

:deep(.calendario-planejamentos .q-date__calendar-item--event:hover),
:deep(.calendario-planejamentos .q-date__calendar-item[data-event="true"]:hover) {
  background-color: rgba(76, 175, 80, 0.4) !important;
  transform: scale(1.05);
  transition: all 0.2s ease;
}

/* Estilo para dia selecionado */
:deep(.calendario-planejamentos .q-date__calendar-item--selected) {
  background-color: #1976d2 !important;
  color: white !important;
  font-weight: bold !important;
}

/* Estilo para dia selecionado que também tem evento - Verde com borda azul quando selecionado */
:deep(.calendario-planejamentos .q-date__calendar-item--event.q-date__calendar-item--selected),
:deep(.calendario-planejamentos .q-date__calendar-item[data-event="true"].q-date__calendar-item--selected) {
  background-color: #1976d2 !important;
  color: white !important;
  border: 3px solid #4caf50 !important;
  box-shadow: 0 0 0 2px rgba(76, 175, 80, 0.3) !important;
}

/* Estilos para o modal de detalhes responsivo */
.modal-detalhes {
  display: flex;
  flex-direction: column;
}

.modal-content {
  flex: 1;
  overflow-y: auto;
  max-height: calc(90vh - 120px);
}

@media (max-width: 768px) {
  .modal-content {
    max-height: calc(100vh - 140px);
  }
}

.card-atracao {
  transition: all 0.3s ease;
}

.card-atracao:hover {
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
  transform: translateY(-2px);
}
</style>
