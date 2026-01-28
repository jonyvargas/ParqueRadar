<template>
  <q-layout view="hHh lpR fFf">
    <q-page-container>
      <q-page class="q-pa-md" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh;">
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
              <div class="text-h5 text-weight-bold text-primary">Planejamento</div>
            </div>
          </div>
        </header>

        <!-- Conteúdo Principal -->
        <q-card class="q-pa-lg" style="max-width: 900px; margin: 0 auto;">
          <!-- Stepper -->
          <q-stepper
            v-model="step"
            color="primary"
            animated
            flat
            bordered
            class="q-mb-md"
          >
            <!-- Etapa 1: Selecionar Período -->
            <q-step
              :name="1"
              title="Selecionar Período"
              icon="event"
              :done="step > 1"
            >
              <div class="text-h6 q-mb-md">Selecione o período da sua viagem</div>
              
              <div class="row q-gutter-md">
                <div class="col-12 col-sm-6">
                  <q-input
                    v-model="dataInicioFormatada"
                    label="Data de Início"
                    mask="##/##/####"
                    outlined
                    dense
                  >
                    <template v-slot:prepend>
                      <q-icon name="event" />
                    </template>
                    <template v-slot:append>
                      <q-icon name="calendar_today" class="cursor-pointer">
                        <q-popup-proxy cover transition-show="scale" transition-hide="scale">
                          <q-date v-model="periodo.data_inicio" mask="YYYY-MM-DD">
                            <div class="row items-center justify-end">
                              <q-btn v-close-popup label="Fechar" color="primary" flat />
                            </div>
                          </q-date>
                        </q-popup-proxy>
                      </q-icon>
                    </template>
                  </q-input>
                </div>
                <div class="col-12 col-sm-6">
                  <q-input
                    v-model="dataFimFormatada"
                    label="Data de Fim"
                    mask="##/##/####"
                    outlined
                    dense
                  >
                    <template v-slot:prepend>
                      <q-icon name="event" />
                    </template>
                    <template v-slot:append>
                      <q-icon name="calendar_today" class="cursor-pointer">
                        <q-popup-proxy cover transition-show="scale" transition-hide="scale">
                          <q-date v-model="periodo.data_fim" mask="YYYY-MM-DD" :min="periodo.data_inicio">
                            <div class="row items-center justify-end">
                              <q-btn v-close-popup label="Fechar" color="primary" flat />
                            </div>
                          </q-date>
                        </q-popup-proxy>
                      </q-icon>
                    </template>
                  </q-input>
                </div>
              </div>

              <div v-if="periodo.data_inicio && periodo.data_fim" class="q-mt-md">
                <q-banner class="bg-primary text-white">
                  <template v-slot:avatar>
                    <q-icon name="info" />
                  </template>
                  Período selecionado: {{ formatarData(periodo.data_inicio) }} até {{ formatarData(periodo.data_fim) }}
                </q-banner>
              </div>

              <!-- Preferências de Ofertas -->
              <div class="q-mt-lg">
                <div class="row items-center justify-between q-mb-md">
                  <div class="text-subtitle1">
                    Receber melhores ofertas dos parceiros do Parque Radar?
                  </div>
                  <q-btn
                    flat
                    dense
                    color="primary"
                    :icon="todasCategoriasSelecionadas ? 'check_circle' : 'radio_button_unchecked'"
                    :label="todasCategoriasSelecionadas ? 'Desselecionar Todas' : 'Selecionar Todas'"
                    @click="toggleTodasCategorias"
                    size="sm"
                    no-caps
                  />
                </div>
                <div class="row q-gutter-md">
                  <div
                    v-for="categoria in categoriasParceiros"
                    :key="categoria.id"
                    class="col-12 col-sm-6 col-md-4 col-lg-3"
                  >
                    <q-card
                      :class="{
                        'bg-primary text-white': preferenciasOfertas.includes(categoria.id),
                        'bg-white': !preferenciasOfertas.includes(categoria.id)
                      }"
                      flat
                      bordered
                      class="cursor-pointer partner-card"
                      @click="togglePreferenciaOferta(categoria.id)"
                      :style="{
                        transition: 'all 0.3s ease',
                        border: preferenciasOfertas.includes(categoria.id) 
                          ? '2px solid var(--q-primary)' 
                          : '1px solid rgba(0,0,0,0.12)'
                      }"
                    >
                      <q-card-section class="text-center q-pa-md">
                        <q-icon
                          :name="categoria.icon"
                          :color="preferenciasOfertas.includes(categoria.id) ? 'white' : categoria.color"
                          size="48px"
                          class="q-mb-sm"
                        />
                        <div 
                          class="text-weight-medium"
                          :class="preferenciasOfertas.includes(categoria.id) ? 'text-white' : 'text-grey-8'"
                        >
                          {{ categoria.nome }}
                        </div>
                        <q-icon
                          v-if="preferenciasOfertas.includes(categoria.id)"
                          name="check_circle"
                          color="white"
                          size="24px"
                          class="q-mt-sm"
                        />
                      </q-card-section>
                    </q-card>
                  </div>
                </div>
              </div>
            </q-step>

            <!-- Etapa 2: Selecionar Destinos -->
            <q-step
              :name="2"
              title="Selecionar Destinos"
              icon="place"
              :done="step > 2"
            >
              <div class="text-h6 q-mb-md">Selecione os destinos que você pretende visitar</div>
              
              <!-- Busca e Localização -->
              <div class="row q-gutter-md q-mb-md">
                <div class="col-12 col-sm-8">
                  <q-input
                    v-model="searchDestino"
                    placeholder="Buscar destinos..."
                    outlined
                    dense
                    clearable
                  >
                    <template v-slot:prepend>
                      <q-icon name="search" />
                    </template>
                  </q-input>
                </div>
                <div class="col-12 col-sm-4">
                  <q-btn
                    v-if="!userLocation"
                    color="primary"
                    icon="my_location"
                    label="Usar minha localização"
                    @click="requestLocation"
                    :loading="requestingLocation"
                    outline
                    class="full-width"
                  />
                  <q-btn
                    v-else
                    color="positive"
                    icon="location_on"
                    :label="distanceFromUserDestinos ? 'Ordenado por proximidade' : 'Localização ativa'"
                    @click="clearLocation"
                    outline
                    class="full-width"
                  />
                </div>
              </div>

              <!-- Loading -->
              <div v-if="loadingDestinos" class="text-center q-pa-xl">
                <q-spinner color="primary" size="3em" />
              </div>

              <!-- Lista de Destinos -->
              <div v-else class="q-gutter-md">
                <q-card
                  v-for="destino in destinosFiltrados"
                  :key="destino.id"
                  :class="{'bg-primary text-white': destinoSelecionado(destino.id)}"
                  flat
                  bordered
                  class="cursor-pointer"
                  @click="toggleDestino(destino)"
                >
                  <q-card-section class="row items-center">
                    <q-checkbox
                      :model-value="destinoSelecionado(destino.id)"
                      @update:model-value="toggleDestino(destino)"
                      :color="destinoSelecionado(destino.id) ? 'white' : 'primary'"
                      class="q-mr-md"
                    />
                    <div class="col">
                      <div class="row items-center q-gutter-xs">
                        <div class="text-weight-bold">{{ destino.destination_name || destino.nome }}</div>
                        <q-chip
                          v-if="destino.distance !== undefined && userLocation"
                          dense
                          size="sm"
                          :color="destinoSelecionado(destino.id) ? 'white' : 'primary'"
                          :text-color="destinoSelecionado(destino.id) ? 'primary' : 'white'"
                          icon="straighten"
                          class="q-ml-sm"
                        >
                          {{ formatDistance(destino.distance) }}
                        </q-chip>
                      </div>
                      <div class="text-caption q-mt-xs">{{ destino.timezone || '' }}</div>
                    </div>
                  </q-card-section>
                </q-card>
              </div>
            </q-step>

            <!-- Etapa 3: Selecionar Parques -->
            <q-step
              :name="3"
              title="Selecionar Parques"
              icon="attractions"
              :done="step > 3"
            >
              <div class="text-h6 q-mb-md">Selecione os parques que você pretende visitar</div>
              
              <!-- Busca e Localização -->
              <div class="row q-gutter-md q-mb-md">
                <div class="col-12 col-sm-8">
                  <q-input
                    v-model="searchParque"
                    placeholder="Buscar parques..."
                    outlined
                    dense
                    clearable
                  >
                    <template v-slot:prepend>
                      <q-icon name="search" />
                    </template>
                  </q-input>
                </div>
                <div class="col-12 col-sm-4">
                  <q-btn
                    v-if="!userLocation"
                    color="primary"
                    icon="my_location"
                    label="Usar minha localização"
                    @click="requestLocation"
                    :loading="requestingLocation"
                    outline
                    class="full-width"
                  />
                  <q-btn
                    v-else
                    color="positive"
                    icon="location_on"
                    :label="distanceFromUser ? 'Ordenado por proximidade' : 'Localização ativa'"
                    @click="clearLocation"
                    outline
                    class="full-width"
                  />
                </div>
              </div>

              <!-- Loading -->
              <div v-if="loadingParques" class="text-center q-pa-xl">
                <q-spinner color="primary" size="3em" />
              </div>

              <!-- Mensagem quando não há destinos selecionados -->
              <div v-else-if="destinosSelecionados.length === 0" class="text-center q-pa-xl">
                <q-icon name="info" size="4em" color="grey-5" />
                <div class="text-h6 text-grey-7 q-mt-md">Selecione um destino primeiro</div>
                <div class="text-caption text-grey-6 q-mt-sm">
                  Volte à etapa anterior e selecione pelo menos um destino para ver os parques disponíveis.
                </div>
              </div>

              <!-- Mensagem quando não há parques para os destinos selecionados -->
              <div v-else-if="parquesFiltrados.length === 0" class="text-center q-pa-xl">
                <q-icon name="park" size="4em" color="grey-5" />
                <div class="text-h6 text-grey-7 q-mt-md">Nenhum parque encontrado</div>
                <div class="text-caption text-grey-6 q-mt-sm">
                  Não há parques disponíveis para os destinos selecionados.
                </div>
              </div>

              <!-- Lista de Parques -->
              <div v-else class="q-gutter-md">
                <q-card
                  v-for="parque in parquesFiltrados"
                  :key="parque.id"
                  :class="{'bg-primary text-white': parqueSelecionado(parque.id)}"
                  flat
                  bordered
                >
                  <q-card-section class="row items-center">
                    <q-checkbox
                      :model-value="parqueSelecionado(parque.id)"
                      @update:model-value="toggleParque(parque)"
                      :color="parqueSelecionado(parque.id) ? 'white' : 'primary'"
                      class="q-mr-md"
                    />
                    <div class="col">
                      <div class="row items-center q-gutter-xs">
                        <div class="text-weight-bold">{{ parque.park_name }}</div>
                        <q-chip
                          v-if="parque.distance !== undefined && userLocation"
                          dense
                          size="sm"
                          :color="parqueSelecionado(parque.id) ? 'white' : 'primary'"
                          :text-color="parqueSelecionado(parque.id) ? 'primary' : 'white'"
                          icon="straighten"
                          class="q-ml-sm"
                        >
                          {{ formatDistance(parque.distance) }}
                        </q-chip>
                      </div>
                      <div class="text-caption q-mt-xs">{{ parque.destino?.nome || parque.destino?.destination_name || '' }}</div>
                    </div>
                  </q-card-section>
                  
                  <!-- Dias disponíveis quando o parque está selecionado -->
                  <q-card-section 
                    v-if="parqueSelecionado(parque.id) && periodo.data_inicio && periodo.data_fim && datasDisponiveis.length > 0"
                    :class="{'bg-white': parqueSelecionado(parque.id)}"
                    class="q-pt-none"
                  >
                    <div class="text-subtitle2 q-mb-md" :class="{'text-primary': parqueSelecionado(parque.id)}">
                      Selecione os dias que você pretende visitar este parque:
                    </div>
                    <div class="row q-gutter-sm">
                      <q-chip
                        v-for="data in datasDisponiveis"
                        :key="data"
                        @click="toggleDiaParque(parque.id, data)"
                        clickable
                        :color="diaParqueSelecionado(parque.id, data) ? 'positive' : 'grey-3'"
                        :text-color="diaParqueSelecionado(parque.id, data) ? 'white' : 'grey-8'"
                        icon="event"
                        size="md"
                      >
                        {{ formatarData(data) }}
                      </q-chip>
                    </div>
                  </q-card-section>
                </q-card>
              </div>
            </q-step>

            <!-- Etapa 4: Selecionar Atrações com Datas -->
            <q-step
              :name="4"
              title="Selecionar Atrações"
              icon="star"
              :done="step > 4"
            >
              <div class="text-h6 q-mb-md">Escolha as atrações e defina as datas e períodos de visita</div>
              
              <div class="q-gutter-md">
                <q-card
                  v-for="parque in parquesSelecionados"
                  :key="parque.id"
                  flat
                  bordered
                  class="q-mb-md"
                >
                  <q-card-section>
                    <div class="text-weight-bold text-h6 q-mb-md">{{ parque.nome }}</div>
                    
                    <!-- Loading atrações -->
                    <div v-if="carregandoAtracoes[parque.id]" class="text-center q-pa-md">
                      <q-spinner color="primary" size="2em" />
                      <div class="text-caption q-mt-sm">Carregando atrações...</div>
                    </div>

                    <!-- Lista de Atrações -->
                    <div v-else-if="atracoesPorParque[parque.id]?.length" class="q-gutter-md">
                      <q-expansion-item
                        v-for="atracao in atracoesPorParque[parque.id]"
                        :key="atracao.id"
                        :label="atracao.name"
                        :icon="atracaoSelecionada(parque.id, atracao.id) ? 'check_circle' : 'radio_button_unchecked'"
                        :header-class="atracaoSelecionada(parque.id, atracao.id) ? 'bg-primary text-white' : ''"
                        class="q-mb-sm"
                      >
                        <template v-slot:header>
                          <q-item-section avatar>
                            <q-checkbox
                              :model-value="atracaoSelecionada(parque.id, atracao.id)"
                              @update:model-value="toggleAtracao(parque.id, atracao)"
                              :color="atracaoSelecionada(parque.id, atracao.id) ? 'white' : 'primary'"
                              @click.stop
                            />
                          </q-item-section>
                          <q-item-section>
                            <q-item-label>{{ atracao.name }}</q-item-label>
                          </q-item-section>
                        </template>

                        <!-- Datas disponíveis no período -->
                        <q-card-section v-if="atracaoSelecionada(parque.id, atracao.id) && periodo.data_inicio && periodo.data_fim">
                          <div class="text-subtitle2 q-mb-md">Selecione as datas e períodos para esta atração:</div>
                          
                          <div class="q-gutter-md">
                            <q-card
                              v-for="dataDisponivel in datasDisponiveis"
                              :key="dataDisponivel"
                              flat
                              bordered
                              class="q-pa-md"
                            >
                              <div class="row items-center justify-between q-mb-sm">
                                <div class="text-weight-medium">{{ formatarData(dataDisponivel) }}</div>
                                <q-checkbox
                                  :model-value="dataAtracaoSelecionada(parque.id, atracao.id, dataDisponivel)"
                                  @update:model-value="toggleDataAtracao(parque.id, atracao.id, dataDisponivel)"
                                  label="Visitar neste dia"
                                  color="primary"
                                  dense
                                />
                              </div>
                              
                              <!-- Períodos do dia -->
                              <div v-if="dataAtracaoSelecionada(parque.id, atracao.id, dataDisponivel)" class="row q-gutter-md q-mt-md">
                                <q-checkbox
                                  :model-value="periodoSelecionado(parque.id, atracao.id, dataDisponivel, 'manha')"
                                  @update:model-value="togglePeriodo(parque.id, atracao.id, dataDisponivel, 'manha')"
                                  label="Manhã"
                                  color="primary"
                                  dense
                                />
                                <q-checkbox
                                  :model-value="periodoSelecionado(parque.id, atracao.id, dataDisponivel, 'tarde')"
                                  @update:model-value="togglePeriodo(parque.id, atracao.id, dataDisponivel, 'tarde')"
                                  label="Tarde"
                                  color="primary"
                                  dense
                                />
                                <q-checkbox
                                  :model-value="periodoSelecionado(parque.id, atracao.id, dataDisponivel, 'noite')"
                                  @update:model-value="togglePeriodo(parque.id, atracao.id, dataDisponivel, 'noite')"
                                  label="Noite"
                                  color="primary"
                                  dense
                                />
                              </div>
                            </q-card>
                          </div>
                        </q-card-section>
                      </q-expansion-item>
                    </div>
                    <div v-else class="text-caption text-grey-7">
                      Nenhuma atração disponível para este parque.
                    </div>
                  </q-card-section>
                </q-card>
              </div>
            </q-step>

            <!-- Etapa 5: Resumo do Planejamento -->
            <q-step
              :name="5"
              title="Resumo do Planejamento"
              icon="check_circle"
            >
              <div class="text-h6 q-mb-md">Revise seu planejamento antes de salvar</div>
              
              <!-- Período -->
              <q-card class="q-mb-md">
                <q-card-section>
                  <div class="text-weight-bold text-h6 q-mb-sm">Período</div>
                  <div>{{ formatarData(periodo.data_inicio) }} até {{ formatarData(periodo.data_fim) }}</div>
                </q-card-section>
              </q-card>

              <!-- Destinos -->
              <q-card class="q-mb-md">
                <q-card-section>
                  <div class="text-weight-bold text-h6 q-mb-sm">Destinos</div>
                  <div class="q-gutter-sm">
                    <q-chip
                      v-for="destino in destinosSelecionados"
                      :key="destino.id"
                      color="primary"
                      text-color="white"
                    >
                      {{ destino.nome || destino.destination_name }}
                    </q-chip>
                  </div>
                </q-card-section>
              </q-card>

              <!-- Parques -->
              <q-card class="q-mb-md">
                <q-card-section>
                  <div class="text-weight-bold text-h6 q-mb-sm">Parques</div>
                  <div class="q-gutter-sm">
                    <q-chip
                      v-for="parque in parquesSelecionados"
                      :key="parque.id"
                      color="primary"
                      text-color="white"
                    >
                      {{ parque.nome }}
                    </q-chip>
                  </div>
                </q-card-section>
              </q-card>

              <!-- Atrações e Datas -->
              <q-card>
                <q-card-section>
                  <div class="text-weight-bold text-h6 q-mb-md">Atrações e Datas</div>
                  <div class="q-gutter-md">
                    <q-card
                      v-for="parque in parquesSelecionados"
                      :key="parque.id"
                      flat
                      bordered
                      class="q-mb-md"
                    >
                      <q-card-section>
                        <div class="text-weight-bold q-mb-sm">{{ parque.nome }}</div>
                        <div
                          v-for="dataItem in getDatasAtracoes(parque.id)"
                          :key="`${dataItem.parque_id}-${dataItem.atracao_id}-${dataItem.data}`"
                          class="q-pa-sm q-mb-sm"
                          style="border: 1px solid #e0e0e0; border-radius: 4px;"
                        >
                          <div class="text-weight-medium q-mb-xs">
                            {{ getNomeAtracao(parque.id, dataItem.atracao_id) }}
                          </div>
                          <div class="text-caption q-mb-xs">
                            {{ formatarData(dataItem.data) }}
                          </div>
                          <div class="q-gutter-xs">
                            <q-chip
                              v-if="dataItem.periodos.includes('manha')"
                              dense
                              size="sm"
                              color="primary"
                              text-color="white"
                            >
                              Manhã
                            </q-chip>
                            <q-chip
                              v-if="dataItem.periodos.includes('tarde')"
                              dense
                              size="sm"
                              color="primary"
                              text-color="white"
                            >
                              Tarde
                            </q-chip>
                            <q-chip
                              v-if="dataItem.periodos.includes('noite')"
                              dense
                              size="sm"
                              color="primary"
                              text-color="white"
                            >
                              Noite
                            </q-chip>
                          </div>
                        </div>
                      </q-card-section>
                    </q-card>
                  </div>
                </q-card-section>
              </q-card>

              <!-- Sugestões de Parceiros -->
              <q-card class="q-mt-md">
                <q-card-section>
                  <div class="text-weight-bold text-h6 q-mb-md">Sugestões de Parceiros</div>
                  <div class="row q-gutter-md">
                    <q-card
                      v-for="categoria in categoriasParceiros"
                      :key="categoria.id"
                      flat
                      bordered
                      class="col-12 col-sm-6 col-md-3 cursor-pointer"
                      @click="abrirParceirosCategoria(categoria.id)"
                    >
                      <q-card-section class="text-center">
                        <q-icon :name="categoria.icon" :color="categoria.color" size="48px" class="q-mb-sm" />
                        <div class="text-weight-medium">{{ categoria.nome }}</div>
                      </q-card-section>
                    </q-card>
                  </div>
                </q-card-section>
              </q-card>

              <!-- Link para ser parceiro -->
              <div class="text-center q-mt-lg q-mb-md">
                <q-btn
                  flat
                  color="primary"
                  label="Seja um Parceiro do Parque Radar"
                  icon="business"
                  @click="showParceiroModal = true"
                  no-caps
                  size="md"
                />
              </div>
            </q-step>
          </q-stepper>
        </q-card>

        <!-- Dialog de Cadastro de Parceiro -->
        <q-dialog v-model="showParceiroModal" persistent>
          <q-card style="min-width: 600px; max-width: 90vw;">
            <q-card-section class="row items-center q-pb-none">
              <div class="text-h6">Cadastro de Parceiro</div>
              <q-space />
              <q-btn icon="close" flat round dense v-close-popup />
            </q-card-section>

            <q-card-section>
              <q-form @submit="salvarParceiro" class="q-gutter-md">
                <q-input
                  v-model="formParceiro.nome_completo"
                  label="Nome Completo *"
                  :rules="[(val) => !!val || 'Nome completo é obrigatório']"
                  outlined
                  dense
                >
                  <template v-slot:prepend>
                    <q-icon name="person" />
                  </template>
                </q-input>

                <q-select
                  v-model="formParceiro.sexo"
                  :options="sexoOptions"
                  label="Sexo *"
                  :rules="[(val) => !!val || 'Sexo é obrigatório']"
                  outlined
                  dense
                  emit-value
                  map-options
                >
                  <template v-slot:prepend>
                    <q-icon name="wc" />
                  </template>
                </q-select>

                <q-input
                  v-model="formParceiro.email"
                  label="E-mail *"
                  type="email"
                  :rules="[
                    (val) => !!val || 'E-mail é obrigatório',
                    (val) => /.+@.+\..+/.test(val) || 'E-mail inválido',
                  ]"
                  outlined
                  dense
                >
                  <template v-slot:prepend>
                    <q-icon name="email" />
                  </template>
                </q-input>

                <q-input
                  v-model="formParceiro.telefone"
                  label="Telefone *"
                  mask="(##) #####-####"
                  :rules="[(val) => !!val || 'Telefone é obrigatório']"
                  outlined
                  dense
                >
                  <template v-slot:prepend>
                    <q-icon name="phone" />
                  </template>
                </q-input>

                <q-input
                  v-model="formParceiro.cpf"
                  label="CPF *"
                  mask="###.###.###-##"
                  :rules="[(val) => !!val || 'CPF é obrigatório']"
                  outlined
                  dense
                >
                  <template v-slot:prepend>
                    <q-icon name="badge" />
                  </template>
                </q-input>

                <q-input
                  v-model="formParceiro.cnpj"
                  label="CNPJ"
                  mask="##.###.###/####-##"
                  outlined
                  dense
                >
                  <template v-slot:prepend>
                    <q-icon name="business" />
                  </template>
                </q-input>

                <q-input
                  v-model="formParceiro.endereco"
                  label="Endereço *"
                  :rules="[(val) => !!val || 'Endereço é obrigatório']"
                  outlined
                  dense
                  autogrow
                >
                  <template v-slot:prepend>
                    <q-icon name="place" />
                  </template>
                </q-input>

                <div>
                  <div class="text-subtitle2 q-mb-sm">Tipos de Serviços *</div>
                  <div class="row q-gutter-md">
                    <q-checkbox
                      v-for="categoria in categoriasParceiros"
                      :key="categoria.id"
                      v-model="formParceiro.tipos_servicos"
                      :val="categoria.id"
                      :label="categoria.nome"
                      color="primary"
                      dense
                    />
                  </div>
                  <div v-if="formParceiro.tipos_servicos.length === 0" class="text-negative text-caption q-mt-xs">
                    Selecione pelo menos um tipo de serviço
                  </div>
                </div>

                <q-input
                  v-model="formParceiro.detalhamento"
                  label="Detalhamento"
                  hint="Conte-nos mais sobre você e seus serviços"
                  outlined
                  dense
                  type="textarea"
                  rows="4"
                >
                  <template v-slot:prepend>
                    <q-icon name="description" />
                  </template>
                </q-input>

                <div class="row q-mt-lg justify-end q-gutter-md">
                  <q-btn
                    flat
                    label="Cancelar"
                    color="primary"
                    @click="cancelarParceiro"
                  />
                  <q-btn
                    label="Enviar"
                    color="primary"
                    type="submit"
                    :loading="salvandoParceiro"
                    :disable="formParceiro.tipos_servicos.length === 0"
                  />
                </div>
              </q-form>
            </q-card-section>
          </q-card>
        </q-dialog>

        <!-- Dialog de Nome do Planejamento -->
        <q-dialog v-model="dialogNomePlanejamento" persistent>
          <q-card style="min-width: 400px">
            <q-card-section>
              <div class="text-h6">Nome do Planejamento</div>
              <div class="text-caption text-grey-7 q-mt-sm">
                Dê um nome para identificar este planejamento (ex: Férias 2026, Natal, Carnaval)
              </div>
            </q-card-section>

            <q-card-section>
              <q-input
                v-model="nomePlanejamento"
                label="Nome do Planejamento *"
                :rules="[(val) => !!val || 'Nome é obrigatório']"
                outlined
                dense
                autofocus
                @keyup.enter="confirmarNomePlanejamento"
              >
                <template v-slot:prepend>
                  <q-icon name="edit" />
                </template>
              </q-input>
            </q-card-section>

            <q-card-actions align="right">
              <q-btn flat label="Cancelar" color="primary" @click="cancelarNomePlanejamento" />
              <q-btn
                label="Salvar"
                color="primary"
                @click="confirmarNomePlanejamento"
                :disable="!nomePlanejamento || nomePlanejamento.trim() === ''"
                :loading="loading"
              />
            </q-card-actions>
          </q-card>
        </q-dialog>

        <!-- Dialog de Login -->
        <q-dialog v-model="dialogLogin" persistent>
          <q-card style="min-width: 400px">
            <q-card-section>
              <div class="text-h6">Login Necessário</div>
              <div class="text-caption text-grey-7 q-mt-sm">
                Você precisa estar logado para salvar seu planejamento.
              </div>
            </q-card-section>

            <q-card-section>
              <q-input
                v-model="loginForm.email"
                label="E-mail"
                outlined
                dense
                class="q-mb-md"
              />
              <q-input
                v-model="loginForm.password"
                label="Senha"
                type="password"
                outlined
                dense
              />
            </q-card-section>

            <q-card-actions align="right">
              <q-btn flat label="Cancelar" color="primary" @click="cancelarLogin" />
              <q-btn
                flat
                label="Login"
                color="primary"
                @click="fazerLogin"
                :loading="authStore.loading"
              />
            </q-card-actions>

            <q-card-section class="text-center">
              <div class="text-caption">
                Não tem conta?
                <q-btn
                  flat
                  dense
                  label="Cadastre-se"
                  color="primary"
                  @click="irParaRegistro"
                />
              </div>
            </q-card-section>
          </q-card>
        </q-dialog>

        <!-- Botão Flutuante Voltar -->
        <q-page-sticky position="bottom-left" :offset="[18, 18]" v-if="step > 1 && step < 5">
          <q-btn
            fab
            icon="arrow_back"
            color="grey-8"
            label="Voltar"
            @click="voltarEtapa"
            class="q-px-md"
            style="min-width: 120px;"
          />
        </q-page-sticky>

        <!-- Botão Flutuante Avançar/Concluir -->
        <q-page-sticky position="bottom-right" :offset="[18, 18]" v-if="step < 5">
          <q-btn
            fab
            icon="arrow_forward"
            color="primary"
            :label="botaoAvançarLabel"
            :disable="botaoAvançarDesabilitado"
            :loading="loading"
            @click="avancarEtapaAtual"
            class="q-px-md"
            style="min-width: 120px;"
          >
            <q-tooltip v-if="botaoAvançarDesabilitado">
              {{ botaoAvançarTooltip }}
            </q-tooltip>
          </q-btn>
        </q-page-sticky>

        <!-- Botão Flutuante Salvar (Etapa 5) -->
        <q-page-sticky position="bottom-right" :offset="[18, 18]" v-if="step === 5">
          <q-btn
            fab
            icon="save"
            color="positive"
            label="Salvar Planejamento"
            :loading="loading"
            @click="salvarPlanejamento"
            class="q-px-md"
            style="min-width: 180px;"
          />
        </q-page-sticky>

        <!-- Rodapé -->
        <footer class="full-width q-pa-md q-mt-lg" style="background: rgba(255,255,255,0.1); backdrop-filter: blur(10px);">
          <div class="row items-center justify-center">
            <div class="text-center">
              <div class="text-body2 text-white q-mb-sm">
                Quer fazer parte da nossa rede de parceiros?
              </div>
              <q-btn
                flat
                color="white"
                label="Seja um Parceiro do Parque Radar"
                icon="business"
                @click="showParceiroModal = true"
                no-caps
                size="md"
                class="q-px-lg"
                style="text-shadow: 1px 1px 2px rgba(0,0,0,0.2);"
              />
            </div>
          </div>
        </footer>
      </q-page>
    </q-page-container>
  </q-layout>
</template>

<script setup>
import { ref, computed, onMounted, watch } from 'vue'
import { useRouter } from 'vue-router'
import { useQuasar } from 'quasar'
import { useAuthStore } from 'stores/auth-store'
import { usePlanejamentoStore } from 'stores/planejamento-store'
import { useParqueStore } from 'stores/parque-store'
import { useDestinoStore } from 'stores/destino-store'
import { useLocationStore } from 'stores/location-store'
import { api } from 'boot/axios'

const router = useRouter()
const $q = useQuasar()
const authStore = useAuthStore()
const planejamentoStore = usePlanejamentoStore()
const parqueStore = useParqueStore()
const destinoStore = useDestinoStore()
const locationStore = useLocationStore()

const step = ref(1)
const loading = ref(false)
const requestingLocation = ref(false)
const distanceFromUser = ref(false)
const distanceFromUserDestinos = ref(false)

// Etapa 1: Período
const periodo = ref({
  data_inicio: '',
  data_fim: ''
})

// Preferências de ofertas dos parceiros
const preferenciasOfertas = ref([])

// Toggle preferência de oferta
const togglePreferenciaOferta = (categoriaId) => {
  const index = preferenciasOfertas.value.indexOf(categoriaId)
  if (index === -1) {
    preferenciasOfertas.value.push(categoriaId)
  } else {
    preferenciasOfertas.value.splice(index, 1)
  }
}

// Computed para verificar se todas as categorias estão selecionadas
const todasCategoriasSelecionadas = computed(() => {
  return categoriasParceiros.value.length > 0 && 
         preferenciasOfertas.value.length === categoriasParceiros.value.length
})

// Toggle todas as categorias
const toggleTodasCategorias = () => {
  if (todasCategoriasSelecionadas.value) {
    // Desselecionar todas
    preferenciasOfertas.value = []
  } else {
    // Selecionar todas
    preferenciasOfertas.value = categoriasParceiros.value.map(c => c.id)
  }
}

// Computed properties para formatar datas nos inputs
const dataInicioFormatada = computed({
  get: () => {
    if (!periodo.value.data_inicio) return ''
    return formatarData(periodo.value.data_inicio)
  },
  set: (value) => {
    // Converter de dd/mm/aaaa para YYYY-MM-DD
    if (value) {
      const parts = value.split('/')
      if (parts.length === 3) {
        const day = parts[0]
        const month = parts[1]
        const year = parts[2]
        periodo.value.data_inicio = `${year}-${month}-${day}`
      }
    } else {
      periodo.value.data_inicio = ''
    }
  }
})

const dataFimFormatada = computed({
  get: () => {
    if (!periodo.value.data_fim) return ''
    return formatarData(periodo.value.data_fim)
  },
  set: (value) => {
    // Converter de dd/mm/aaaa para YYYY-MM-DD
    if (value) {
      const parts = value.split('/')
      if (parts.length === 3) {
        const day = parts[0]
        const month = parts[1]
        const year = parts[2]
        periodo.value.data_fim = `${year}-${month}-${day}`
      }
    } else {
      periodo.value.data_fim = ''
    }
  }
})

// Etapa 2: Destinos
const searchDestino = ref('')
const loadingDestinos = ref(false)
const destinos = ref([])

// Etapa 3: Parques
const searchParque = ref('')
const loadingParques = ref(false)
const parques = ref([])

// Etapa 4: Atrações
const atracoesPorParque = ref({})
const carregandoAtracoes = ref({})

// Dialog de nome do planejamento
const dialogNomePlanejamento = ref(false)
const nomePlanejamento = ref('')

// Dialog de login
const dialogLogin = ref(false)
const loginForm = ref({
  email: '',
  password: '',
})

// Dialog de parceiro
const showParceiroModal = ref(false)
const salvandoParceiro = ref(false)
const formParceiro = ref({
  nome_completo: '',
  sexo: null,
  email: '',
  telefone: '',
  cpf: '',
  cnpj: '',
  endereco: '',
  tipos_servicos: [],
  detalhamento: '',
})

// Categorias de parceiros
const categoriasParceiros = ref([
  { id: 'hoteis', nome: 'Hotéis', icon: 'hotel', color: 'primary' },
  { id: 'guias', nome: 'Guias Turísticos', icon: 'tour', color: 'info' },
  { id: 'locadoras', nome: 'Locadoras de Veículos', icon: 'directions_car', color: 'secondary' },
  { id: 'agencias', nome: 'Agência de Viagens', icon: 'flight', color: 'accent' },
  { id: 'restaurantes', nome: 'Restaurantes', icon: 'restaurant', color: 'orange' },
  { id: 'mercados', nome: 'Mercados', icon: 'store', color: 'green' },
  { id: 'shoppings', nome: 'Shoppings', color: 'purple', icon: 'shopping_cart' },
  { id: 'lojas', nome: 'Lojas', icon: 'storefront', color: 'teal' },
])

// Opções de sexo
const sexoOptions = [
  { label: 'Masculino', value: 'M' },
  { label: 'Feminino', value: 'F' },
  { label: 'Outro', value: 'O' },
  { label: 'Prefiro não informar', value: 'N' },
]

// Usar localização do store
const userLocation = computed(() => locationStore.userLocation)

// Computed
const destinosSelecionados = computed({
  get: () => planejamentoStore.tempPlanejamento.destinos,
  set: (value) => planejamentoStore.setDestinos(value)
})

const parquesSelecionados = computed({
  get: () => planejamentoStore.tempPlanejamento.parques,
  set: (value) => planejamentoStore.setParques(value)
})

const destinosFiltrados = computed(() => {
  let filtered = destinos.value
  
  if (searchDestino.value) {
    const search = searchDestino.value.toLowerCase()
    filtered = filtered.filter(
      (d) =>
        (d.destination_name || d.nome || '').toLowerCase().includes(search) ||
        (d.destination_slug || d.slug || '').toLowerCase().includes(search)
    )
  }
  
  return filtered
})

const parquesFiltrados = computed(() => {
  let filtered = parques.value
  
  // Filtrar apenas parques dos destinos selecionados
  if (destinosSelecionados.value.length > 0) {
    // Converter todos os IDs para número para comparação consistente
    const destinosIds = destinosSelecionados.value.map(d => {
      const id = d.id
      return typeof id === 'string' ? parseInt(id, 10) : id
    }).filter(id => !isNaN(id))
    
    filtered = filtered.filter(p => {
      // Tentar obter o destino_id de diferentes formas
      let destinoId = p.destino_id
      
      // Se não tem destino_id direto, tentar pegar do relacionamento
      if (!destinoId && p.destino) {
        destinoId = p.destino.id || p.destino_id
      }
      
      // Converter para número se for string
      if (typeof destinoId === 'string') {
        destinoId = parseInt(destinoId, 10)
      }
      
      // Verificar se o destino_id do parque está na lista de destinos selecionados
      const temDestino = !isNaN(destinoId) && destinosIds.includes(destinoId)
      
      return temDestino
    })
  } else {
    // Se não há destinos selecionados, não mostrar parques
    filtered = []
  }
  
  // Aplicar filtro de busca se houver
  if (searchParque.value) {
    const search = searchParque.value.toLowerCase()
    filtered = filtered.filter(
      (p) =>
        p.park_name.toLowerCase().includes(search) ||
        (p.destino?.nome || p.destino?.destination_name || '').toLowerCase().includes(search)
    )
  }
  
  return filtered
})

const datasDisponiveis = computed(() => {
  if (!periodo.value.data_inicio || !periodo.value.data_fim) return []
  
  const datas = []
  const inicio = new Date(periodo.value.data_inicio)
  const fim = new Date(periodo.value.data_fim)
  
  for (let d = new Date(inicio); d <= fim; d.setDate(d.getDate() + 1)) {
    datas.push(new Date(d).toISOString().split('T')[0])
  }
  
  return datas
})

// Computed para botão flutuante
const botaoAvançarLabel = computed(() => {
  if (step.value === 1) return 'Avançar'
  if (step.value === 2) return 'Avançar'
  if (step.value === 3) return 'Avançar'
  if (step.value === 4) return 'Concluir'
  return 'Avançar'
})

const botaoAvançarDesabilitado = computed(() => {
  if (step.value === 1) {
    return !periodo.value.data_inicio || !periodo.value.data_fim || 
           periodo.value.data_inicio > periodo.value.data_fim
  }
  if (step.value === 2) return destinosSelecionados.value.length === 0
  if (step.value === 3) return parquesSelecionados.value.length === 0
  if (step.value === 4) {
    // Verificar se há pelo menos uma atração com pelo menos uma data e período selecionados
    return planejamentoStore.tempPlanejamento.datas.length === 0 ||
           !planejamentoStore.tempPlanejamento.datas.some(d => d.periodos && d.periodos.length > 0)
  }
  return false
})

const botaoAvançarTooltip = computed(() => {
  if (step.value === 1) return 'Selecione o período da viagem'
  if (step.value === 2) return 'Selecione pelo menos um destino'
  if (step.value === 3) return 'Selecione pelo menos um parque'
  if (step.value === 4) return 'Selecione pelo menos uma atração com data e período'
  return ''
})

// Métodos
const destinoSelecionado = (destinoId) => {
  return destinosSelecionados.value.some((d) => d.id === destinoId)
}

const toggleDestino = (destino) => {
  const currentDestinos = [...destinosSelecionados.value]
  const index = currentDestinos.findIndex((d) => d.id === destino.id)
  if (index === -1) {
    currentDestinos.push({
      id: destino.id,
      nome: destino.destination_name || destino.nome,
    })
  } else {
    currentDestinos.splice(index, 1)
    // Remover parques deste destino
    const parquesParaRemover = parquesSelecionados.value.filter(
      p => {
        const parque = parques.value.find(par => par.id === p.id)
        return parque && (parque.destino_id === destino.id || parque.destino?.id === destino.id)
      }
    )
    parquesParaRemover.forEach(p => {
      const currentParques = parquesSelecionados.value.filter(par => par.id !== p.id)
      planejamentoStore.setParques(currentParques)
      // Remover dados relacionados
      planejamentoStore.tempPlanejamento.datas = planejamentoStore.tempPlanejamento.datas.filter(
        d => d.parque_id !== p.id
      )
      planejamentoStore.tempPlanejamento.atracoes = planejamentoStore.tempPlanejamento.atracoes.filter(
        a => a.parque_id !== p.id
      )
    })
  }
  planejamentoStore.setDestinos(currentDestinos)
}

const parqueSelecionado = (parqueId) => {
  return parquesSelecionados.value.some((p) => p.id === parqueId)
}

const toggleParque = (parque) => {
  const currentParques = [...parquesSelecionados.value]
  const index = currentParques.findIndex((p) => p.id === parque.id)
  if (index === -1) {
    currentParques.push({
      id: parque.id,
      nome: parque.park_name,
    })
  } else {
    currentParques.splice(index, 1)
    // Remover dados relacionados (dias, datas e atrações)
    planejamentoStore.tempPlanejamento.diasParques = planejamentoStore.tempPlanejamento.diasParques.filter(
      (d) => d.parque_id !== parque.id
    )
    planejamentoStore.tempPlanejamento.datas = planejamentoStore.tempPlanejamento.datas.filter(
      (d) => d.parque_id !== parque.id
    )
    planejamentoStore.tempPlanejamento.atracoes = planejamentoStore.tempPlanejamento.atracoes.filter(
      (a) => a.parque_id !== parque.id
    )
  }
  planejamentoStore.setParques(currentParques)
}

const diaParqueSelecionado = (parqueId, data) => {
  const parqueDias = planejamentoStore.tempPlanejamento.diasParques.find(
    (d) => d.parque_id === parqueId
  )
  return parqueDias?.datas?.includes(data) || false
}

const toggleDiaParque = (parqueId, data) => {
  let parqueDias = planejamentoStore.tempPlanejamento.diasParques.find(
    (d) => d.parque_id === parqueId
  )

  if (!parqueDias) {
    parqueDias = {
      parque_id: parqueId,
      datas: [],
    }
    planejamentoStore.tempPlanejamento.diasParques.push(parqueDias)
  }

  const index = parqueDias.datas.indexOf(data)
  if (index === -1) {
    parqueDias.datas.push(data)
  } else {
    parqueDias.datas.splice(index, 1)
    // Se não há mais datas, remover o objeto
    if (parqueDias.datas.length === 0) {
      const diasIndex = planejamentoStore.tempPlanejamento.diasParques.indexOf(parqueDias)
      if (diasIndex !== -1) {
        planejamentoStore.tempPlanejamento.diasParques.splice(diasIndex, 1)
      }
    }
  }
}

const atracaoSelecionada = (parqueId, atracaoId) => {
  const parqueAtracoes = planejamentoStore.tempPlanejamento.atracoes.find(
    (a) => a.parque_id === parqueId
  )
  return parqueAtracoes?.entity_ids?.includes(atracaoId) || false
}

const toggleAtracao = (parqueId, atracao) => {
  let parqueAtracoes = planejamentoStore.tempPlanejamento.atracoes.find(
    (a) => a.parque_id === parqueId
  )

  if (!parqueAtracoes) {
    parqueAtracoes = {
      parque_id: parqueId,
      entity_ids: [],
    }
    planejamentoStore.tempPlanejamento.atracoes.push(parqueAtracoes)
  }

  const index = parqueAtracoes.entity_ids.indexOf(atracao.id)
  if (index === -1) {
    parqueAtracoes.entity_ids.push(atracao.id)
  } else {
    parqueAtracoes.entity_ids.splice(index, 1)
    // Remover datas desta atração
    planejamentoStore.tempPlanejamento.datas = planejamentoStore.tempPlanejamento.datas.filter(
      d => !(d.parque_id === parqueId && d.atracao_id === atracao.id)
    )
  }
}

const dataAtracaoSelecionada = (parqueId, atracaoId, data) => {
  return planejamentoStore.tempPlanejamento.datas.some(
    d => d.parque_id === parqueId && d.atracao_id === atracaoId && d.data === data
  )
}

const toggleDataAtracao = (parqueId, atracaoId, data) => {
  const index = planejamentoStore.tempPlanejamento.datas.findIndex(
    d => d.parque_id === parqueId && d.atracao_id === atracaoId && d.data === data
  )
  
  if (index === -1) {
    planejamentoStore.tempPlanejamento.datas.push({
      parque_id: parqueId,
      atracao_id: atracaoId,
      data: data,
      periodos: []
    })
  } else {
    planejamentoStore.tempPlanejamento.datas.splice(index, 1)
  }
}

const periodoSelecionado = (parqueId, atracaoId, data, periodo) => {
  const dataItem = planejamentoStore.tempPlanejamento.datas.find(
    d => d.parque_id === parqueId && d.atracao_id === atracaoId && d.data === data
  )
  return dataItem?.periodos?.includes(periodo) || false
}

const togglePeriodo = (parqueId, atracaoId, data, periodo) => {
  const dataItem = planejamentoStore.tempPlanejamento.datas.find(
    d => d.parque_id === parqueId && d.atracao_id === atracaoId && d.data === data
  )
  
  if (dataItem) {
    if (!dataItem.periodos) {
      dataItem.periodos = []
    }
    const index = dataItem.periodos.indexOf(periodo)
    if (index === -1) {
      dataItem.periodos.push(periodo)
    } else {
      dataItem.periodos.splice(index, 1)
      // Se não há mais períodos, remover a data
      if (dataItem.periodos.length === 0) {
        const dataIndex = planejamentoStore.tempPlanejamento.datas.indexOf(dataItem)
        if (dataIndex !== -1) {
          planejamentoStore.tempPlanejamento.datas.splice(dataIndex, 1)
        }
      }
    }
  }
}

const getDatasAtracoes = (parqueId) => {
  return planejamentoStore.tempPlanejamento.datas.filter(d => d.parque_id === parqueId)
}

const getNomeAtracao = (parqueId, atracaoId) => {
  const atracoes = atracoesPorParque.value[parqueId] || []
  const atracao = atracoes.find(a => a.id === atracaoId)
  return atracao?.name || 'Atração desconhecida'
}

const formatarData = (data) => {
  if (!data) return ''
  const date = new Date(data + 'T00:00:00') // Adiciona hora para evitar problemas de timezone
  const day = String(date.getDate()).padStart(2, '0')
  const month = String(date.getMonth() + 1).padStart(2, '0')
  const year = date.getFullYear()
  return `${day}/${month}/${year}`
}

// Navegação entre etapas
const avancarEtapaAtual = async () => {
  if (step.value === 1) {
    avancarEtapa1()
  } else if (step.value === 2) {
    avancarEtapa2()
  } else if (step.value === 3) {
    avancarEtapa3()
  } else if (step.value === 4) {
    avancarEtapa4()
  }
}

const voltarEtapa = () => {
  if (step.value === 2) {
    step.value = 1
  } else if (step.value === 3) {
    step.value = 2
  } else if (step.value === 4) {
    step.value = 3
  } else if (step.value === 5) {
    step.value = 4
  }
}

const avancarEtapa1 = () => {
  planejamentoStore.setPeriodo({
    data_inicio: periodo.value.data_inicio,
    data_fim: periodo.value.data_fim
  })
  step.value = 2
}

const avancarEtapa2 = () => {
  planejamentoStore.setDestinos(destinosSelecionados.value)
  step.value = 3
}

const avancarEtapa3 = async () => {
  planejamentoStore.setParques(parquesSelecionados.value)
  
  // Carregar atrações para cada parque
  for (const parque of parquesSelecionados.value) {
    await carregarAtracoesParque(parque.id)
  }
  
  step.value = 4
}

const avancarEtapa4 = () => {
  planejamentoStore.setDatas(planejamentoStore.tempPlanejamento.datas)
  step.value = 5
}

const carregarAtracoesParque = async (parqueId) => {
  if (atracoesPorParque.value[parqueId]) return // Já carregado

  carregandoAtracoes.value[parqueId] = true
  try {
    const response = await api.get(`/parques/${parqueId}/details`)
    // Filtrar apenas atrações (entities com type ATTRACTION)
    const atracoes = (response.data.children || []).filter(
      (entity) => entity.entityType === 'ATTRACTION'
    )
    atracoesPorParque.value[parqueId] = atracoes

    // Inicializar atrações selecionadas se não existir
    if (!planejamentoStore.tempPlanejamento.atracoes.find((a) => a.parque_id === parqueId)) {
      planejamentoStore.tempPlanejamento.atracoes.push({
        parque_id: parqueId,
        entity_ids: [],
      })
    }
  } catch (error) {
    console.error('Erro ao carregar atrações:', error)
    atracoesPorParque.value[parqueId] = []
  } finally {
    carregandoAtracoes.value[parqueId] = false
  }
}

const salvarPlanejamento = async () => {
  // Verificar se está logado
  if (!authStore.isAuthenticated) {
    dialogLogin.value = true
    return
  }

  // Abrir dialog para solicitar nome do planejamento
  dialogNomePlanejamento.value = true
}

const confirmarNomePlanejamento = async () => {
  if (!nomePlanejamento.value || nomePlanejamento.value.trim() === '') {
    $q.notify({
      type: 'negative',
      message: 'Por favor, informe um nome para o planejamento',
      position: 'top',
    })
    return
  }

  dialogNomePlanejamento.value = false

  // Salvar planejamento
  loading.value = true
  planejamentoStore.setNome(nomePlanejamento.value.trim())
  planejamentoStore.setAtracoes(planejamentoStore.tempPlanejamento.atracoes)

  const result = await planejamentoStore.savePlanejamento()

  if (result.success) {
    $q.notify({
      type: 'positive',
      message: 'Planejamento salvo com sucesso!',
      position: 'top',
    })
    router.push('/meus-planejamentos')
  } else {
    $q.notify({
      type: 'negative',
      message: result.message || 'Erro ao salvar planejamento',
      position: 'top',
    })
  }
  loading.value = false
  nomePlanejamento.value = ''
}

const cancelarNomePlanejamento = () => {
  dialogNomePlanejamento.value = false
  nomePlanejamento.value = ''
}

const fazerLogin = async () => {
  const result = await authStore.login(loginForm.value)

  if (result.success) {
    dialogLogin.value = false
    // Após login, salvar o planejamento
    await salvarPlanejamento()
  } else {
    $q.notify({
      type: 'negative',
      message: result.message || 'Erro ao fazer login',
      position: 'top',
    })
  }
}

const cancelarLogin = () => {
  dialogLogin.value = false
  loginForm.value = { email: '', password: '' }
}

const irParaRegistro = () => {
  dialogLogin.value = false
  router.push('/register')
}

// Funções de parceiros
const abrirParceirosCategoria = (categoriaId) => {
  // Por enquanto apenas mostra uma notificação
  // Futuramente pode abrir uma página ou modal com parceiros da categoria
  $q.notify({
    type: 'info',
    message: `Em breve: parceiros de ${categoriasParceiros.value.find(c => c.id === categoriaId)?.nome}`,
    position: 'top',
  })
}

const salvarParceiro = async () => {
  if (formParceiro.value.tipos_servicos.length === 0) {
    $q.notify({
      type: 'negative',
      message: 'Selecione pelo menos um tipo de serviço',
      position: 'top',
    })
    return
  }

  salvandoParceiro.value = true
  try {
    await api.post('/parceiros', {
      nome_completo: formParceiro.value.nome_completo,
      sexo: formParceiro.value.sexo,
      email: formParceiro.value.email,
      telefone: formParceiro.value.telefone,
      cpf: formParceiro.value.cpf,
      cnpj: formParceiro.value.cnpj || null,
      endereco: formParceiro.value.endereco,
      tipos_servicos: formParceiro.value.tipos_servicos,
      detalhamento: formParceiro.value.detalhamento || null,
    })

    $q.notify({
      type: 'positive',
      message: 'Cadastro enviado com sucesso! Entraremos em contato em breve.',
      position: 'top',
    })
    
    cancelarParceiro()
  } catch (error) {
    console.error('Erro ao salvar parceiro:', error)
    $q.notify({
      type: 'negative',
      message: error.response?.data?.message || 'Erro ao enviar cadastro. Tente novamente.',
      position: 'top',
    })
  } finally {
    salvandoParceiro.value = false
  }
}

const cancelarParceiro = () => {
  showParceiroModal.value = false
  formParceiro.value = {
    nome_completo: '',
    sexo: null,
    email: '',
    telefone: '',
    cpf: '',
    cnpj: '',
    endereco: '',
    tipos_servicos: [],
    detalhamento: '',
  }
}

// Coordenadas conhecidas dos principais parques
const knownParkCoordinates = {
  'WaltDisneyWorldMagicKingdom': { lat: 28.4177, lng: -81.5812 },
  'WaltDisneyWorldEpcot': { lat: 28.3747, lng: -81.5494 },
  'WaltDisneyWorldHollywoodStudios': { lat: 28.3575, lng: -81.5582 },
  'WaltDisneyWorldAnimalKingdom': { lat: 28.3553, lng: -81.5901 },
  'DisneylandResortMagicKingdom': { lat: 33.8121, lng: -117.9190 },
  'DisneylandResortCaliforniaAdventure': { lat: 33.8083, lng: -117.9190 },
  'UniversalStudiosFlorida': { lat: 28.4744, lng: -81.4681 },
  'UniversalIslandsOfAdventure': { lat: 28.4714, lng: -81.4706 },
  'UniversalStudiosHollywood': { lat: 34.1381, lng: -118.3534 },
  'BuschGardensTampa': { lat: 28.0353, lng: -82.4194 },
  'BuschGardensWilliamsburg': { lat: 37.2342, lng: -76.6467 },
  'SeaWorldOrlando': { lat: 28.4111, lng: -81.4631 },
  'SeaWorldSanDiego': { lat: 32.7649, lng: -117.2269 },
  'LegolandCalifornia': { lat: 33.1274, lng: -117.3106 },
  'LegolandFlorida': { lat: 27.9881, lng: -81.6903 },
  'LegolandBillundResort': { lat: 55.7369, lng: 9.1289 },
  'LegolandJapanResort': { lat: 35.0330, lng: 136.9600 },
  'Phantasialand': { lat: 50.7983, lng: 6.8767 },
  'Efteling': { lat: 51.6500, lng: 5.0500 },
  'ParcAsterix': { lat: 49.1356, lng: 2.5703 },
  'DisneylandParis': { lat: 48.8566, lng: 2.3522 },
}

const calculateDistance = (lat1, lng1, lat2, lng2) => {
  const R = 6371 // Raio da Terra em km
  const dLat = (lat2 - lat1) * Math.PI / 180
  const dLng = (lng2 - lng1) * Math.PI / 180
  const a =
    Math.sin(dLat / 2) * Math.sin(dLat / 2) +
    Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) *
    Math.sin(dLng / 2) * Math.sin(dLng / 2)
  const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a))
  return R * c
}

const getParkCoordinates = (parque) => {
  if (parque.park_id && knownParkCoordinates[parque.park_id]) {
    return knownParkCoordinates[parque.park_id]
  }
  if (parque.park_slug && knownParkCoordinates[parque.park_slug]) {
    return knownParkCoordinates[parque.park_slug]
  }
  if (parque.destino) {
    const destinoCoords = getDestinationCoordinates(parque.destino)
    if (destinoCoords) {
      return destinoCoords
    }
  }
  return null
}

const getDestinationCoordinates = (destino) => {
  const knownCoordinates = {
    'waltdisneyworldresort': { lat: 28.3852, lng: -81.5639 },
    'disneylandresort': { lat: 33.8121, lng: -117.9190 },
    'disneylandparis': { lat: 48.8566, lng: 2.3522 },
    'universalorlando': { lat: 28.4744, lng: -81.4681 },
    'universalstudioshollywood': { lat: 34.1381, lng: -118.3534 },
    'legolandcalifornia': { lat: 33.1274, lng: -117.3106 },
    'legolandflorida': { lat: 27.9881, lng: -81.6903 },
    'legolandbillundresort': { lat: 55.7369, lng: 9.1289 },
    'legolandjapanresort': { lat: 35.0330, lng: 136.9600 },
    'phantasialand': { lat: 50.7983, lng: 6.8767 },
    'eftelingresort': { lat: 51.6500, lng: 5.0500 },
    'parcasterix': { lat: 49.1356, lng: 2.5703 },
  }
  
  const slug = destino?.slug || destino?.destination_slug
  if (slug && knownCoordinates[slug.toLowerCase()]) {
    return knownCoordinates[slug.toLowerCase()]
  }
  
  return null
}

const formatDistance = (distance) => {
  if (distance < 1) {
    return `${Math.round(distance * 1000)} m`
  } else if (distance < 100) {
    return `${distance.toFixed(1)} km`
  } else {
    return `${Math.round(distance)} km`
  }
}

const requestLocation = () => {
  if (!navigator.geolocation) {
    $q.notify({
      type: 'negative',
      message: 'Geolocalização não é suportada pelo seu navegador',
      position: 'top',
    })
    return
  }

  requestingLocation.value = true

  navigator.geolocation.getCurrentPosition(
    (position) => {
      const location = {
        lat: position.coords.latitude,
        lng: position.coords.longitude
      }
      
      locationStore.setLocation(location)
      
      requestingLocation.value = false
      calculateDistances()
      calculateDestinosDistances()
      $q.notify({
        type: 'positive',
        message: 'Localização obtida! Ordenando por proximidade...',
        position: 'top',
      })
    },
    (error) => {
      requestingLocation.value = false
      let errorMessage = 'Erro ao obter localização'
      
      switch (error.code) {
        case error.PERMISSION_DENIED:
          errorMessage = 'Permissão de localização negada. Por favor, permita o acesso à localização nas configurações do navegador.'
          break
        case error.POSITION_UNAVAILABLE:
          errorMessage = 'Localização não disponível'
          break
        case error.TIMEOUT:
          errorMessage = 'Tempo de espera para obter localização expirado'
          break
      }
      
      $q.notify({
        type: 'negative',
        message: errorMessage,
        position: 'top',
        timeout: 5000,
      })
    },
    {
      enableHighAccuracy: true,
      timeout: 10000,
      maximumAge: 0
    }
  )
}

const clearLocation = () => {
  locationStore.clearLocation()
  distanceFromUser.value = false
  distanceFromUserDestinos.value = false
  parques.value.forEach(parque => {
    delete parque.distance
  })
  parques.value.sort((a, b) => a.park_name.localeCompare(b.park_name))
  destinos.value.forEach(destino => {
    delete destino.distance
  })
  destinos.value.sort((a, b) => (a.destination_name || a.nome || '').localeCompare(b.destination_name || b.nome || ''))
  $q.notify({
    type: 'info',
    message: 'Localização removida',
    position: 'top',
  })
}

const calculateDistances = () => {
  if (!userLocation.value) return

  parques.value.forEach(parque => {
    const coords = getParkCoordinates(parque)
    if (coords) {
      parque.distance = calculateDistance(
        userLocation.value.lat,
        userLocation.value.lng,
        coords.lat,
        coords.lng
      )
    }
  })

  parques.value.sort((a, b) => {
    if (a.distance === undefined && b.distance === undefined) return 0
    if (a.distance === undefined) return 1
    if (b.distance === undefined) return -1
    return a.distance - b.distance
  })

  distanceFromUser.value = true
}

const calculateDestinosDistances = () => {
  if (!userLocation.value) return

  destinos.value.forEach(destino => {
    const coords = getDestinationCoordinates(destino)
    if (coords) {
      destino.distance = calculateDistance(
        userLocation.value.lat,
        userLocation.value.lng,
        coords.lat,
        coords.lng
      )
    }
  })

  destinos.value.sort((a, b) => {
    if (a.distance === undefined && b.distance === undefined) return 0
    if (a.distance === undefined) return 1
    if (b.distance === undefined) return -1
    return a.distance - b.distance
  })

  distanceFromUserDestinos.value = true
}

// Watchers para atualizar formato quando o q-date mudar
watch(() => periodo.value.data_inicio, (newVal) => {
  if (newVal && !newVal.includes('/')) {
    // Se está no formato YYYY-MM-DD, já está correto
    // O computed property vai formatar automaticamente
  }
})

watch(() => periodo.value.data_fim, (newVal) => {
  if (newVal && !newVal.includes('/')) {
    // Se está no formato YYYY-MM-DD, já está correto
    // O computed property vai formatar automaticamente
  }
})

// Watcher para debug - verificar quando destinos são selecionados
watch(() => destinosSelecionados.value, (newVal) => {
  if (newVal && newVal.length > 0) {
    console.log('Destinos selecionados:', newVal.map(d => ({ id: d.id, nome: d.nome })))
    console.log('Total de parques carregados:', parques.value.length)
    console.log('Parques filtrados:', parquesFiltrados.value.length)
    
    // Verificar alguns parques para debug
    if (parques.value.length > 0) {
      console.log('Exemplo de parque:', {
        id: parques.value[0].id,
        nome: parques.value[0].park_name,
        destino_id: parques.value[0].destino_id,
        destino: parques.value[0].destino
      })
    }
  }
}, { deep: true })

// Carregar dados ao montar
onMounted(async () => {
  locationStore.loadLocation()
  
  // Carregar destinos
  loadingDestinos.value = true
  const resultDestinos = await destinoStore.fetchDestinos({ ativo: true, per_page: 100 })
  if (resultDestinos.success) {
    destinos.value = resultDestinos.data.data || resultDestinos.data
    destinos.value.sort((a, b) => (a.destination_name || a.nome || '').localeCompare(b.destination_name || b.nome || ''))
    
    if (locationStore.hasLocation) {
      calculateDestinosDistances()
    }
  }
  loadingDestinos.value = false
  
  // Carregar parques
  loadingParques.value = true
  const resultParques = await parqueStore.fetchParques({ ativo: true, per_page: 100 })
  if (resultParques.success) {
    parques.value = resultParques.data.data || resultParques.data
    parques.value.sort((a, b) => a.park_name.localeCompare(b.park_name))
    
    if (locationStore.hasLocation) {
      calculateDistances()
    }
  }
  loadingParques.value = false
})
</script>

<style scoped>
.partner-card {
  transition: all 0.3s ease;
}

.partner-card:hover {
  transform: translateY(-4px);
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
}

.partner-card:active {
  transform: translateY(-2px);
}
</style>
