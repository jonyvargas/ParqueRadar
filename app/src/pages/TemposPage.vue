<template>
  <q-layout view="hHh lpR fFf">
    <q-page-container>
      <q-page class="q-pa-md">
        <!-- Cabeçalho -->
        <header class="full-width q-pa-md q-mb-lg" style="background: rgba(255,255,255,0.95); backdrop-filter: blur(10px); box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
          <div class="row items-center justify-between">
            <div class="col">
              <!-- Breadcrumb -->
              <div class="row items-center q-gutter-xs q-mb-sm">
                <q-btn
                  flat
                  dense
                  round
                  icon="arrow_back"
                  @click="voltar"
                  size="sm"
                  class="q-mr-xs"
                />
                <q-breadcrumbs
                  class="text-body2"
                  active-color="primary"
                >
                  <q-breadcrumbs-el
                    label="Destinos"
                    icon="place"
                    to="/destinos"
                  />
                  <q-breadcrumbs-el
                    v-if="breadcrumbData.destinoId && breadcrumbData.destinoNome"
                    :label="breadcrumbData.destinoNome"
                    icon="place"
                    :to="`/atracoes/${breadcrumbData.destinoId}`"
                  />
                  <q-breadcrumbs-el
                    v-if="breadcrumbData.parqueId && breadcrumbData.parqueNome"
                    :label="breadcrumbData.parqueNome"
                    icon="attractions"
                    :to="`/atracoes/${breadcrumbData.parqueId}`"
                  />
                  <q-breadcrumbs-el
                    v-if="atracaoNome"
                    :label="atracaoNome"
                    icon="stars"
                  />
                  <q-breadcrumbs-el
                    label="Tempos ao Vivo"
                    icon="schedule"
                  />
                </q-breadcrumbs>
              </div>
              <div class="row items-center q-gutter-md">
                <div>
                  <div class="text-h5 text-weight-bold text-primary">
                    {{ atracaoNome || 'Tempos ao Vivo' }}
                  </div>
                  <div class="text-caption text-grey-7">
                    Status e filas em tempo real
                  </div>
                </div>
              </div>
            </div>
            <div class="col-auto">
              <q-btn
                v-if="!authStore.isAuthenticated"
                to="/login"
                color="primary"
                label="Login"
                icon="login"
                unelevated
                size="md"
                rounded
              />
            </div>
          </div>
        </header>

        <!-- Loading -->
        <div v-if="loading" class="text-center q-pa-xl">
          <q-spinner color="primary" size="3em" />
          <div class="text-body2 text-grey-7 q-mt-md">
            <div>Carregando tempos ao vivo...</div>
            <div v-if="loadingStep" class="text-caption text-grey-6 q-mt-sm">
              {{ loadingStep }}
            </div>
            <div v-if="loadingProgress" class="q-mt-sm">
              <q-linear-progress :value="loadingProgress" color="primary" class="q-mt-sm" />
              <div class="text-caption text-grey-6 q-mt-xs">{{ Math.round(loadingProgress * 100) }}%</div>
            </div>
          </div>
          
          <!-- Debug Info (colapsável) -->
          <div v-if="debugInfo.length > 0" class="q-mt-lg">
            <q-expansion-item
              label="Informações de Debug"
              icon="bug_report"
              class="text-left"
              style="max-width: 600px; margin: 0 auto;"
            >
              <q-card>
                <q-card-section>
                  <div class="text-caption text-grey-7 q-mb-sm">
                    Últimas operações (verifique o console para mais detalhes):
                  </div>
                  <div 
                    v-for="(info, index) in debugInfo.slice(-10)" 
                    :key="index"
                    class="text-caption q-pa-xs"
                    :class="info.message.includes('ERRO') ? 'text-negative' : 'text-grey-8'"
                  >
                    <strong>[{{ info.time }}]</strong> {{ info.message }}
                  </div>
                </q-card-section>
              </q-card>
            </q-expansion-item>
          </div>
        </div>

        <!-- Error -->
        <div v-else-if="error" class="text-negative q-pa-md">
          <q-banner rounded class="bg-negative text-white">
            <template v-slot:avatar>
              <q-icon name="error" />
            </template>
            {{ error }}
            <template v-slot:action>
              <q-btn flat label="Tentar novamente" @click="loadTempos" />
              <q-btn flat label="Voltar" @click="voltar" />
            </template>
          </q-banner>
        </div>

        <!-- Informações da Atração -->
        <div v-else-if="atracaoInfo">
          <q-card class="floating-card sticky-card q-mb-md">
            <q-card-section>
              <div class="row items-center q-gutter-md">
                <div class="col-auto">
                  <q-avatar
                    size="64px"
                    :color="getTipoColor(atracaoInfo.entityType)"
                    text-color="white"
                  >
                    <q-icon :name="getTipoIcon(atracaoInfo.entityType)" size="32px" />
                  </q-avatar>
                </div>
                <div class="col">
                  <!-- Nome da Atração em destaque -->
                  <div class="text-h6 text-weight-bold">{{ atracaoInfo.name }}</div>
                  
                  <div v-if="atracaoInfo.entityType" class="q-mt-xs">
                    <q-badge
                      :color="getTipoColor(atracaoInfo.entityType)"
                      :label="formatTipo(atracaoInfo.entityType)"
                    />
                  </div>
                  <div v-if="atracaoInfo.timezone" class="text-caption text-grey-7 q-mt-xs">
                    <q-icon name="schedule" size="14px" class="q-mr-xs" />
                    {{ atracaoInfo.timezone }}
                  </div>
                </div>
                <div class="col-auto row items-center q-gutter-xs">
                  <q-btn
                    v-if="authStore.isAuthenticated"
                    flat
                    dense
                    round
                    :icon="isFavorite ? 'favorite' : 'favorite_border'"
                    :color="isFavorite ? 'red' : 'grey-6'"
                    size="sm"
                    @click="toggleFavorite"
                    :loading="loadingFavorite"
                  >
                    <q-tooltip>{{ isFavorite ? 'Remover dos favoritos' : 'Adicionar aos favoritos' }}</q-tooltip>
                  </q-btn>
                  <q-btn
                    v-if="authStore.isAuthenticated"
                    flat
                    dense
                    round
                    icon="event_note"
                    color="primary"
                    size="sm"
                    @click="abrirDialogPlanejamento"
                  >
                    <q-tooltip>Adicionar ao meu Planejamento</q-tooltip>
                  </q-btn>
                  <q-btn
                    flat
                    round
                    icon="refresh"
                    color="primary"
                    @click="loadTempos"
                    :loading="loading"
                  >
                    <q-tooltip>Atualizar tempos</q-tooltip>
                  </q-btn>
                  <q-btn
                    flat
                    round
                    icon="summarize"
                    color="primary"
                    @click="showResumoModal = true"
                  >
                    <q-tooltip>Ver resumo das atrações abertas</q-tooltip>
                  </q-btn>
                  <q-btn
                    v-if="authStore.isAuthenticated && authStore.user?.telefone"
                    flat
                    round
                    icon="notifications_active"
                    color="positive"
                    @click="abrirModalAlertas"
                  >
                    <q-tooltip>Enviar alertas via WhatsApp</q-tooltip>
                  </q-btn>
                </div>
              </div>
            </q-card-section>
          </q-card>

          <!-- Filtros -->
          <q-card class="q-mb-md" v-if="liveData && liveData.length > 0">
            <q-card-section>
              <div class="row q-gutter-md items-center q-mb-md">
                <div class="col-auto">
                  <div class="text-subtitle2 text-weight-medium">Filtros:</div>
                </div>
                <div class="col" v-if="filterStatuses.length > 0 || filterMinhaFila">
                  <div class="text-caption text-grey-7">
                    Exibindo: <strong>{{ liveDataFiltrados.length }}</strong> de <strong>{{ liveData.length }}</strong> atrações
                  </div>
                </div>
                <div class="col-auto" v-if="filterStatuses.length > 0 || filterMinhaFila">
                  <q-btn
                    flat
                    dense
                    label="Limpar filtros"
                    color="primary"
                    icon="clear_all"
                    @click="clearFilter"
                  />
                </div>
              </div>
              
              <!-- Filtro Minha Fila -->
              <div class="row q-gutter-sm q-mb-sm" v-if="authStore.isAuthenticated">
                <div class="col-auto">
                  <q-card
                    :class="[
                      'operacao-filter-card',
                      'cursor-pointer',
                      filterMinhaFila ? 'operacao-selected' : ''
                    ]"
                    @click="filterMinhaFila = !filterMinhaFila; filterLiveData()"
                    flat
                    bordered
                  >
                    <q-card-section class="q-pa-sm">
                      <div class="row items-center no-wrap">
                        <q-icon
                          name="queue"
                          :color="filterMinhaFila ? 'white' : 'primary'"
                          size="sm"
                          class="q-mr-xs"
                        />
                        <span
                          :class="[
                            'text-caption',
                            filterMinhaFila ? 'text-white' : 'text-grey-8'
                          ]"
                        >
                          Minha Fila
                        </span>
                      </div>
                    </q-card-section>
                  </q-card>
                </div>
              </div>
              
              <!-- Cards de Seleção de Operações -->
              <div class="row q-gutter-sm">
                <div class="col-auto">
                  <div class="text-caption text-grey-7 q-mb-xs">Filtrar por Operações:</div>
                </div>
              </div>
              <div class="row q-gutter-sm">
                <div
                  v-for="option in statusOptions"
                  :key="option.value === null ? 'all' : option.value"
                  class="col-auto"
                >
                  <q-card
                    :class="[
                      'operacao-filter-card',
                      'cursor-pointer',
                      filterStatuses.includes(option.value) ? 'operacao-selected' : ''
                    ]"
                    @click="toggleOperacaoFilter(option.value)"
                    flat
                    bordered
                  >
                    <q-card-section class="q-pa-sm">
                      <div class="row items-center no-wrap">
                        <q-icon
                          :name="getOperacaoIcon(option.value)"
                          :color="filterStatuses.includes(option.value) ? 'white' : option.color"
                          size="sm"
                          class="q-mr-xs"
                        />
                        <span
                          :class="[
                            'text-caption',
                            filterStatuses.includes(option.value) ? 'text-white' : 'text-grey-8'
                          ]"
                        >
                          {{ option.label }}
                        </span>
                      </div>
                    </q-card-section>
                  </q-card>
                </div>
              </div>
            </q-card-section>
          </q-card>

          <!-- Dados ao Vivo -->
          <div v-if="liveDataFiltrados && liveDataFiltrados.length > 0" class="row q-col-gutter-md">
            <div
              v-for="(item, index) in liveDataFiltrados"
              :key="item.id || index"
              class="col-12"
            >
              <q-card>
                <q-card-section>
                  <div class="text-h6 q-mb-md">{{ item.name || 'Informações ao Vivo' }}</div>

                  <!-- Status -->
                  <div class="row items-center q-gutter-md q-mb-md">
                    <div class="col-auto">
                      <q-badge
                        :color="getStatusColor(item.status)"
                        :label="formatStatus(item.status)"
                        class="q-pa-sm"
                        style="font-size: 1em;"
                      />
                    </div>
                    <div v-if="item.lastUpdated" class="col text-caption text-grey-7">
                      Última atualização: {{ formatDate(item.lastUpdated) }}
                    </div>
                  </div>

                  <!-- Fila -->
                  <div v-if="item.queue && Object.keys(item.queue).length > 0" class="q-mt-md">
                    <div class="text-subtitle2 q-mb-sm">Informações da Fila</div>
                    <div class="row q-col-gutter-md">
                      <div
                        v-if="item.queue.STANDBY"
                        class="col-12 col-sm-6"
                      >
                        <q-card flat bordered class="q-pa-md">
                          <div class="row items-center q-gutter-sm">
                            <q-icon name="people" color="primary" size="24px" />
                            <div>
                              <div class="text-caption text-grey-7">Tempo de Espera</div>
                              <div class="text-h6 text-weight-bold">
                                {{ item.queue.STANDBY.waitTime || '-' }}
                                <span class="text-body2">min</span>
                              </div>
                            </div>
                          </div>
                        </q-card>
                      </div>

                      <!-- Número de pessoas na fila (estimativa) -->
                      <div
                        v-if="item.queue.STANDBY"
                        class="col-12 col-sm-6"
                      >
                        <q-card flat bordered class="q-pa-md">
                          <div class="row items-center q-gutter-sm">
                            <q-icon name="groups" color="secondary" size="24px" />
                            <div>
                              <div class="text-caption text-grey-7">Estimativa de Pessoas</div>
                              <div class="text-h6 text-weight-bold">
                                {{ estimatePeopleInQueue(item.queue.STANDBY.waitTime) }}
                              </div>
                            </div>
                          </div>
                        </q-card>
                      </div>

                      <!-- Total de Usuários do Parque Radar na Fila -->
                      <div
                        v-if="item.queue.STANDBY && item.id"
                        class="col-12 col-sm-6"
                      >
                        <q-card flat bordered class="q-pa-md">
                          <div class="row items-center q-gutter-sm">
                            <q-icon name="people" color="primary" size="24px" />
                            <div>
                              <div class="text-caption text-grey-7">Usuários Parque Radar na Fila</div>
                              <div class="text-h6 text-weight-bold">
                                <q-spinner
                                  v-if="loadingQueueCount[item.id]"
                                  size="sm"
                                  color="primary"
                                  class="q-mr-xs"
                                />
                                {{ queueUserCounts[item.id] !== undefined ? queueUserCounts[item.id] : '-' }}
                              </div>
                            </div>
                          </div>
                        </q-card>
                      </div>

                      <div
                        v-if="item.queue.SINGLE_RIDER"
                        class="col-12 col-sm-6"
                      >
                        <q-card flat bordered class="q-pa-md">
                          <div class="row items-center q-gutter-sm">
                            <q-icon name="person" color="secondary" size="24px" />
                            <div>
                              <div class="text-caption text-grey-7">Single Rider</div>
                              <div class="text-h6 text-weight-bold">
                                {{ item.queue.SINGLE_RIDER.waitTime || '-' }}
                                <span class="text-body2">min</span>
                              </div>
                            </div>
                          </div>
                        </q-card>
                      </div>

                      <div
                        v-if="item.queue.RETURN_TIME"
                        class="col-12 col-sm-6"
                      >
                        <q-card flat bordered class="q-pa-md">
                          <div class="row items-center q-gutter-sm">
                            <q-icon name="schedule" color="warning" size="24px" />
                            <div>
                              <div class="text-caption text-grey-7">Horário de Retorno</div>
                              <div class="text-h6 text-weight-bold">
                                {{ formatReturnTime(item.queue.RETURN_TIME) }}
                              </div>
                            </div>
                          </div>
                        </q-card>
                      </div>
                    </div>
                  </div>

                  <!-- Sem informação de fila -->
                  <div v-else class="q-mt-md">
                    <q-banner rounded class="bg-grey-3">
                      <template v-slot:avatar>
                        <q-icon name="info" color="grey-7" />
                      </template>
                      Nenhuma informação de fila disponível no momento
                    </q-banner>
                    
                    <!-- Total de Usuários do Parque Radar na Fila (mesmo sem info de fila) -->
                    <div v-if="item.id" class="q-mt-md">
                      <div class="text-subtitle2 q-mb-sm">Informações da Fila</div>
                      <div class="row q-col-gutter-md">
                        <div class="col-12 col-sm-6">
                          <q-card flat bordered class="q-pa-md">
                            <div class="row items-center q-gutter-sm">
                              <q-icon name="people" color="primary" size="24px" />
                              <div>
                                <div class="text-caption text-grey-7">Usuários Parque Radar na Fila</div>
                                <div class="text-h6 text-weight-bold">
                                  <q-spinner
                                    v-if="loadingQueueCount[item.id]"
                                    size="sm"
                                    color="primary"
                                    class="q-mr-xs"
                                  />
                                  {{ queueUserCounts[item.id] !== undefined ? queueUserCounts[item.id] : '-' }}
                                </div>
                              </div>
                            </div>
                          </q-card>
                        </div>
                      </div>
                    </div>
                  </div>

                  <!-- Botões de Ação da Fila -->
                  <div v-if="item.id" class="q-mt-md q-pt-md" style="border-top: 1px solid rgba(0,0,0,0.1);">
                    <div class="text-subtitle2 q-mb-sm">Ações da Fila</div>
                    <div class="row q-gutter-sm">
                      <div class="col-12 col-sm-4">
                        <q-btn
                          v-if="!currentQueueForItem(item.id)"
                          color="primary"
                          icon="queue"
                          label="Entrar na Fila"
                          @click="handleEnterQueue(item)"
                          :loading="queueStore.loading"
                          class="full-width"
                          unelevated
                        />
                        <q-btn
                          v-else
                          color="negative"
                          icon="exit_to_app"
                          label="Abandonar Fila"
                          @click="handleAbandonQueue(item)"
                          :loading="queueStore.loading"
                          class="full-width"
                          unelevated
                        />
                      </div>
                      <div class="col-12 col-sm-4" v-if="currentQueueForItem(item.id)">
                        <q-btn
                          color="positive"
                          icon="check_circle"
                          label="Entrei na Atração"
                          @click="handleEnterAttraction(item)"
                          :loading="queueStore.loading"
                          class="full-width"
                          unelevated
                        />
                      </div>
                      <div class="col-12 col-sm-4">
                        <q-btn
                          color="info"
                          icon="comment"
                          :label="`Comentários e Avaliações${getCommentsCount(item.id) > 0 ? ' (' + getCommentsCount(item.id) + ')' : ''}`"
                          @click="openCommentsModal(item)"
                          class="full-width"
                          unelevated
                        />
                      </div>
                    </div>
                    <div v-if="currentQueueForItem(item.id)" class="q-mt-sm">
                      <q-banner rounded class="bg-info text-white">
                        <template v-slot:avatar>
                          <q-icon name="schedule" />
                        </template>
                        Você entrou na fila às {{ formatTime(currentQueueForItem(item.id).started_at) }}
                        <template v-if="currentQueueForItem(item.id).wait_time_at_start">
                          <br />Tempo de espera estimado: {{ currentQueueForItem(item.id).wait_time_at_start }} min
                        </template>
                      </q-banner>
                    </div>
                  </div>

                  <!-- Informações Adicionais -->
                  <div v-if="item.parkId || item.externalId" class="q-mt-md q-pt-md" style="border-top: 1px solid rgba(0,0,0,0.1);">
                    <div class="text-caption text-grey-7">
                      <div v-if="item.parkId"><strong>Park ID:</strong> {{ item.parkId }}</div>
                      <div v-if="item.externalId"><strong>External ID:</strong> {{ item.externalId }}</div>
                    </div>
                  </div>
                </q-card-section>
              </q-card>
            </div>
          </div>

          <!-- Sem dados ao vivo filtrados -->
          <div v-else-if="liveData && liveData.length > 0 && liveDataFiltrados.length === 0" class="text-center q-pa-xl">
            <q-icon name="filter_alt" size="64px" color="grey-5" />
            <div class="text-h6 text-grey-7 q-mt-md">Nenhuma atração encontrada com os filtros selecionados</div>
            <div class="text-body2 text-grey-6 q-mt-sm">
              Tente selecionar outros filtros ou limpar os filtros atuais
            </div>
            <div class="q-mt-md">
              <q-btn
                color="primary"
                label="Limpar filtros"
                icon="clear_all"
                @click="clearFilter"
              />
            </div>
          </div>

          <!-- Sem dados ao vivo -->
          <div v-else class="text-center q-pa-xl">
            <q-icon name="schedule" size="64px" color="grey-5" />
            <div class="text-h6 text-grey-7 q-mt-md">Nenhum dado ao vivo disponível</div>
            <div class="text-body2 text-grey-6 q-mt-sm">
              Esta atração não possui informações em tempo real no momento
            </div>
          </div>
        </div>
      </q-page>
    </q-page-container>

    <!-- Modal de Login -->
    <q-dialog v-model="showLoginModal" persistent>
      <q-card style="min-width: 400px">
        <q-card-section>
          <div class="text-h6">Login Necessário</div>
        </q-card-section>

        <q-card-section>
          <div class="text-body2">
            Você precisa estar logado para usar esta funcionalidade.
          </div>
        </q-card-section>

        <q-card-actions align="right">
          <q-btn flat label="Cancelar" color="grey" v-close-popup />
          <q-btn
            flat
            label="Fazer Login"
            color="primary"
            @click="goToLogin"
          />
        </q-card-actions>
      </q-card>
    </q-dialog>

    <!-- Modal de Comentários -->
    <q-dialog v-model="showCommentsModal" maximized>
      <q-card style="position: relative;">
        <q-card-section class="row items-center q-pb-none">
          <div class="text-h6">
            <q-icon name="comment" class="q-mr-sm" />
            Comentários e Avaliações - {{ currentEntityForComments?.name || 'Atração' }}
          </div>
          <q-space />
          <!-- Média de avaliações -->
          <div v-if="averageRating > 0" class="q-mr-md row items-center q-gutter-xs">
            <q-icon name="star" color="warning" size="sm" />
            <span class="text-weight-bold">{{ averageRating.toFixed(1) }}</span>
            <span class="text-caption text-grey-7">({{ totalRatings }})</span>
          </div>
          <q-btn icon="close" flat round dense v-close-popup />
        </q-card-section>

        <q-card-section style="max-height: calc(100vh - 200px); overflow-y: auto; padding-bottom: 100px;">
          <!-- Área para adicionar comentário e avaliação -->
          <div v-if="authStore.isAuthenticated" class="q-mb-md">
            <div class="row q-gutter-md">
              <div class="col-12">
                <div class="text-subtitle2 q-mb-xs">Sua Avaliação:</div>
                <q-rating
                  v-model="newRating"
                  max="5"
                  size="2em"
                  color="warning"
                  icon="star_border"
                  icon-selected="star"
                  icon-half="star_half"
                  :disable="postingComment"
                />
              </div>
              <div class="col-12">
                <q-input
                  v-model="newComment"
                  placeholder="Escreva um comentário..."
                  filled
                  autogrow
                  :maxlength="1000"
                  counter
                >
                  <template v-slot:append>
                    <q-btn
                      round
                      dense
                      flat
                      icon="send"
                      color="primary"
                      @click="postComment"
                      :loading="postingComment"
                      :disable="!newComment.trim() && !newRating"
                    />
                  </template>
                </q-input>
              </div>
            </div>
          </div>
          <div v-else class="q-mb-md">
            <q-banner rounded class="bg-grey-3">
              <template v-slot:avatar>
                <q-icon name="info" color="primary" />
              </template>
              Faça login para comentar
              <template v-slot:action>
                <q-btn flat label="Entrar" @click="goToLogin" />
              </template>
            </q-banner>
          </div>

          <!-- Lista de comentários -->
          <div v-if="loadingComments" class="text-center q-pa-md">
            <q-spinner color="primary" size="2em" />
          </div>
          <div v-else-if="comments.length === 0" class="text-center q-pa-md text-grey-6">
            Nenhum comentário ainda. Seja o primeiro a comentar!
          </div>
          <div v-else>
            <div
              v-for="comment in comments"
              :key="comment.id"
              class="q-mb-md"
            >
              <!-- Comentário principal -->
              <q-card flat bordered>
                <q-card-section>
                  <div class="row q-gutter-sm">
                    <!-- Avatar com iniciais -->
                    <div class="col-auto">
                      <q-avatar
                        :color="getInitialsColor(comment.user?.name || 'U')"
                        text-color="white"
                        size="40px"
                      >
                        {{ getInitials(comment.user?.name || 'Usuário') }}
                      </q-avatar>
                    </div>
                    <div class="col">
                      <div class="row items-center q-gutter-sm q-mb-xs">
                        <div class="text-weight-medium">
                          {{ comment.user?.name || 'Usuário' }}
                        </div>
                        <div v-if="comment.rating" class="row items-center q-gutter-xs">
                          <q-rating
                            :model-value="comment.rating"
                            max="5"
                            size="xs"
                            color="warning"
                            readonly
                            icon="star"
                          />
                        </div>
                        <div class="text-caption text-grey-6">
                          {{ formatCommentDate(comment.created_at) }}
                        </div>
                      </div>
                      <div v-if="comment.content" class="text-body2 q-mb-sm">
                        {{ comment.content }}
                      </div>
                      <div class="row items-center q-gutter-md">
                        <q-btn
                          flat
                          dense
                          size="sm"
                          :icon="comment.is_liked ? 'favorite' : 'favorite_border'"
                          :color="comment.is_liked ? 'red' : 'grey-6'"
                          :label="comment.likes_count || 0"
                          @click="toggleLike(comment)"
                          :loading="likingCommentId === comment.id"
                        />
                        <q-btn
                          flat
                          dense
                          size="sm"
                          icon="reply"
                          label="Responder"
                          @click="showReplyInput(comment.id)"
                        />
                        <q-btn
                          v-if="comment.user_id === authStore.user?.id || authStore.user?.is_admin"
                          flat
                          dense
                          size="sm"
                          icon="delete"
                          color="negative"
                          @click="deleteComment(comment.id)"
                          :loading="deletingCommentId === comment.id"
                        />
                      </div>
                    </div>
                  </div>
                </q-card-section>

                <!-- Input de resposta (aparece quando clicar em Responder) -->
                <q-card-section
                  v-if="replyingTo === comment.id"
                  class="bg-grey-1"
                >
                  <q-input
                    v-model="replyText"
                    placeholder="Escreva uma resposta..."
                    filled
                    autogrow
                    :maxlength="1000"
                    counter
                  >
                    <template v-slot:append>
                      <q-btn
                        round
                        dense
                        flat
                        icon="send"
                        color="primary"
                        @click="postReply(comment.id)"
                        :loading="postingComment"
                        :disable="!replyText.trim()"
                      />
                      <q-btn
                        round
                        dense
                        flat
                        icon="close"
                        @click="cancelReply"
                      />
                    </template>
                  </q-input>
                </q-card-section>

                <!-- Respostas -->
                <q-card-section
                  v-if="comment.replies && comment.replies.length > 0"
                  class="q-pt-none"
                >
                  <div
                    v-for="reply in comment.replies"
                    :key="reply.id"
                    class="q-mt-sm q-pl-md"
                    style="border-left: 3px solid #e0e0e0;"
                  >
                    <div class="row q-gutter-sm">
                      <div class="col-auto">
                        <q-avatar
                          :color="getInitialsColor(reply.user?.name || 'U')"
                          text-color="white"
                          size="32px"
                        >
                          {{ getInitials(reply.user?.name || 'Usuário') }}
                        </q-avatar>
                      </div>
                      <div class="col">
                        <div class="row items-center q-gutter-sm q-mb-xs">
                          <div class="text-weight-medium text-body2">
                            {{ reply.user?.name || 'Usuário' }}
                          </div>
                          <div class="text-caption text-grey-6">
                            {{ formatCommentDate(reply.created_at) }}
                          </div>
                        </div>
                        <div class="text-body2 q-mb-xs">
                          {{ reply.content }}
                        </div>
                        <div class="row items-center q-gutter-md">
                          <q-btn
                            flat
                            dense
                            size="xs"
                            :icon="reply.is_liked ? 'favorite' : 'favorite_border'"
                            :color="reply.is_liked ? 'red' : 'grey-6'"
                            :label="reply.likes_count || 0"
                            @click="toggleLike(reply)"
                            :loading="likingCommentId === reply.id"
                          />
                          <q-btn
                            v-if="reply.user_id === authStore.user?.id || authStore.user?.is_admin"
                            flat
                            dense
                            size="xs"
                            icon="delete"
                            color="negative"
                            @click="deleteComment(reply.id)"
                            :loading="deletingCommentId === reply.id"
                          />
                        </div>
                      </div>
                    </div>
                  </div>
                </q-card-section>
              </q-card>
            </div>
          </div>
        </q-card-section>

        <!-- Botão Flutuante Fechar -->
        <div style="position: absolute; bottom: 18px; left: 50%; transform: translateX(-50%); z-index: 2000; width: 100%; display: flex; justify-content: center;">
          <q-btn
            fab
            color="primary"
            label="Fechar"
            icon="close"
            @click="showCommentsModal = false"
            class="q-px-md"
            style="min-width: 120px;"
          />
        </div>
      </q-card>
    </q-dialog>

    <!-- Dialog de Seleção de Planejamento -->
    <q-dialog v-model="dialogPlanejamento" persistent>
      <q-card style="min-width: 500px; max-width: 90vw;">
        <q-card-section class="row items-center q-pb-none">
          <div class="text-h6">
            <q-icon name="event_note" class="q-mr-sm" />
            Adicionar ao Planejamento
          </div>
          <q-space />
          <q-btn icon="close" flat round dense v-close-popup />
        </q-card-section>

        <q-card-section>
          <div class="text-body2 q-mb-md">
            Selecione o planejamento onde deseja adicionar a atração <strong>{{ atracaoInfo?.name }}</strong>:
          </div>

          <!-- Loading -->
          <div v-if="loadingPlanejamentos" class="text-center q-pa-md">
            <q-spinner color="primary" size="2em" />
            <div class="text-caption text-grey-7 q-mt-sm">Carregando planejamentos...</div>
          </div>

          <!-- Lista Vazia -->
          <div v-else-if="planejamentosDisponiveis.length === 0" class="text-center q-pa-md">
            <q-icon name="event_note" size="3em" color="grey-5" />
            <div class="text-body2 text-grey-7 q-mt-md">Nenhum planejamento encontrado</div>
            <div class="text-caption text-grey-6 q-mt-sm">
              Crie um planejamento primeiro para adicionar atrações.
            </div>
            <q-btn
              flat
              color="primary"
              label="Criar Planejamento"
              icon="add"
              @click="irParaPlanejamento"
              class="q-mt-md"
            />
          </div>

          <!-- Lista de Planejamentos -->
          <div v-else class="q-gutter-sm">
            <q-card
              v-for="planejamento in planejamentosDisponiveis"
              :key="planejamento.id"
              flat
              bordered
              :class="{'bg-primary text-white': planejamentoSelecionado === planejamento.id}"
              class="cursor-pointer planejamento-option-card"
              @click="planejamentoSelecionado = planejamento.id"
            >
              <q-card-section class="q-pa-md">
                <div class="row items-center">
                  <q-radio
                    :model-value="planejamentoSelecionado"
                    :val="planejamento.id"
                    @update:model-value="planejamentoSelecionado = $event"
                    :color="planejamentoSelecionado === planejamento.id ? 'white' : 'primary'"
                    class="q-mr-md"
                  />
                  <div class="col">
                    <div class="text-weight-bold" :class="{'text-white': planejamentoSelecionado === planejamento.id}">
                      {{ planejamento.nome || `Planejamento #${planejamento.id}` }}
                    </div>
                    <div class="text-caption" :class="{'text-white': planejamentoSelecionado === planejamento.id, 'text-grey-7': planejamentoSelecionado !== planejamento.id}">
                      <q-icon name="attractions" size="12px" class="q-mr-xs" />
                      {{ getTotalAtracoesPlanejamento(planejamento) }} atração(ões)
                      <span v-if="planejamento.periodo">
                        • {{ formatarData(planejamento.periodo.data_inicio) }} até {{ formatarData(planejamento.periodo.data_fim) }}
                      </span>
                    </div>
                  </div>
                </div>
              </q-card-section>
            </q-card>
          </div>
        </q-card-section>

        <q-card-actions align="right" class="q-pa-md">
          <q-btn flat label="Cancelar" color="grey-8" v-close-popup />
          <q-btn
            flat
            label="Criar Novo Planejamento"
            color="primary"
            icon="add"
            @click="irParaPlanejamento"
          />
          <q-btn
            unelevated
            label="Adicionar"
            color="primary"
            icon="check"
            @click="adicionarAoPlanejamento"
            :disable="!planejamentoSelecionado"
            :loading="adicionandoAoPlanejamento"
          />
        </q-card-actions>
      </q-card>
    </q-dialog>

    <!-- Dialog de Resumo das Atrações Abertas -->
    <q-dialog v-model="showResumoModal" maximized>
      <q-card>
        <q-card-section class="row items-center q-pb-none">
          <div class="text-h6">
            <q-icon name="summarize" class="q-mr-sm" />
            Resumo - Atrações Abertas
          </div>
          <q-space />
          <q-btn icon="close" flat round dense v-close-popup />
        </q-card-section>

        <q-card-section style="max-height: calc(100vh - 100px); overflow-y: auto;">
          <div v-if="atracoesAbertasOrdenadas.length === 0" class="text-center q-pa-xl">
            <q-icon name="info" size="64px" color="grey-5" />
            <div class="text-h6 text-grey-7 q-mt-md">Nenhuma atração aberta no momento</div>
          </div>
          
          <div v-else>
            <div class="text-subtitle2 text-grey-7 q-mb-md">
              Total: <strong>{{ atracoesAbertasOrdenadas.length }}</strong> atração(ões) aberta(s)
            </div>
            
            <div class="row q-col-gutter-md">
              <div
                v-for="(item, index) in atracoesAbertasOrdenadas"
                :key="item.id || index"
                class="col-12 col-sm-6 col-md-4"
              >
                <q-card flat bordered class="resumo-card">
                  <q-card-section class="q-pa-md">
                    <div class="row items-start q-gutter-sm">
                      <div class="col">
                        <div class="text-subtitle2 text-weight-bold q-mb-xs">
                          {{ item.name || 'Atração' }}
                        </div>
                        <div class="row items-center q-gutter-sm">
                          <q-icon name="schedule" color="primary" size="18px" />
                          <div class="text-h6 text-weight-bold text-primary">
                            {{ item.queue?.STANDBY?.waitTime || '-' }}
                            <span class="text-body2">min</span>
                          </div>
                        </div>
                        <div v-if="item.status" class="q-mt-xs">
                          <q-badge
                            :color="getStatusColor(item.status)"
                            :label="formatStatus(item.status)"
                            class="q-pa-xs"
                          />
                        </div>
                        <div v-if="item.lastUpdated" class="text-caption text-grey-6 q-mt-xs">
                          Atualizado: {{ formatDate(item.lastUpdated) }}
                        </div>
                      </div>
                    </div>
                  </q-card-section>
                </q-card>
              </div>
            </div>
          </div>
        </q-card-section>

        <q-card-actions align="right" class="q-pa-md">
          <q-btn
            v-if="authStore.isAuthenticated && authStore.user?.telefone"
            unelevated
            color="positive"
            icon="whatsapp"
            label="Enviar para WhatsApp"
            @click="enviarResumoWhatsApp"
            class="q-mr-sm"
          />
          <q-btn
            flat
            label="Fechar"
            color="primary"
            v-close-popup
          />
        </q-card-actions>
      </q-card>
    </q-dialog>

    <!-- Dialog de Alertas WhatsApp -->
    <q-dialog v-model="showAlertasModal" persistent>
      <q-card style="min-width: 500px; max-width: 90vw;">
        <q-card-section class="row items-center q-pb-none">
          <div class="text-h6">
            <q-icon name="notifications_active" class="q-mr-sm" />
            Enviar Alertas via WhatsApp
          </div>
          <q-space />
          <q-btn icon="close" flat round dense v-close-popup />
        </q-card-section>

        <q-card-section>
          <div class="text-body2 q-mb-md">
            Configure o tempo máximo de espera para receber alertas das atrações abertas.
            Os alertas serão enviados automaticamente via WhatsApp quando houver atrações que atendam ao critério.
          </div>

          <div class="q-mb-md">
            <q-input
              v-model.number="tempoAlertaMinutos"
              type="number"
              label="Tempo máximo em minutos"
              hint="Atrações com tempo menor ou igual serão enviadas"
              min="1"
              max="300"
              filled
              class="q-mb-sm"
            >
              <template v-slot:prepend>
                <q-icon name="schedule" />
              </template>
              <template v-slot:append>
                <span class="text-caption text-grey-6">min</span>
              </template>
            </q-input>
          </div>

          <div class="q-mb-md">
            <q-toggle
              v-model="alertaAutomaticoAtivo"
              label="Ativar alertas automáticos"
              color="positive"
              :disable="!authStore.isAuthenticated || !authStore.user?.telefone"
            />
            <div class="text-caption text-grey-6 q-mt-xs">
              Quando ativado, você receberá alertas automaticamente a cada 5 minutos quando houver atrações que atendam ao critério.
            </div>
          </div>

          <div v-if="atracoesAbertasOrdenadas.length > 0" class="q-mb-md">
            <div class="text-subtitle2 q-mb-sm">Atrações que serão enviadas:</div>
            <q-list bordered separator>
              <q-item
                v-for="(item, index) in atracoesFiltradasPorTempo"
                :key="item.id || index"
                dense
              >
                <q-item-section avatar>
                  <q-icon name="attractions" color="primary" />
                </q-item-section>
                <q-item-section>
                  <q-item-label>{{ item.name || 'Atração' }}</q-item-label>
                  <q-item-label caption>
                    Tempo de espera: {{ item.queue?.STANDBY?.waitTime || '-' }} min
                  </q-item-label>
                </q-item-section>
              </q-item>
            </q-list>
            <div v-if="atracoesFiltradasPorTempo.length === 0" class="text-center q-pa-md text-grey-6">
              Nenhuma atração encontrada com tempo menor ou igual a {{ tempoAlertaMinutos }} minutos
            </div>
          </div>
          <div v-else class="text-center q-pa-md text-grey-6">
            Nenhuma atração aberta no momento
          </div>
        </q-card-section>

        <q-card-actions align="right" class="q-pa-md">
          <q-btn flat label="Cancelar" color="grey-8" v-close-popup />
          <q-btn
            flat
            label="Enviar Agora"
            color="primary"
            icon="send"
            @click="enviarAlertasWhatsApp"
            :loading="enviandoAlerta"
            :disable="atracoesFiltradasPorTempo.length === 0"
            class="q-mr-sm"
          />
          <q-btn
            unelevated
            label="Salvar Configuração"
            color="positive"
            icon="save"
            @click="salvarConfiguracaoAlerta"
            :loading="salvandoAlerta"
          />
        </q-card-actions>
      </q-card>
    </q-dialog>
  </q-layout>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useQuasar } from 'quasar'
import { useAuthStore } from 'stores/auth-store'
import { useQueueStore } from 'stores/queue-store'
import { usePlanejamentoStore } from 'stores/planejamento-store'
import { api } from 'boot/axios'

const route = useRoute()
const router = useRouter()
const $q = useQuasar()
const authStore = useAuthStore()
const queueStore = useQueueStore()
const planejamentoStore = usePlanejamentoStore()

const entityId = computed(() => route.params.id)

const atracaoInfo = ref(null)
const liveData = ref([])
const liveDataFiltrados = ref([])
const loading = ref(true)
const error = ref(null)
const atracaoNome = ref('')
const breadcrumbData = ref({
  destinoId: null,
  destinoNome: null,
  parqueId: null,
  parqueNome: null,
})
const isFavorite = ref(false)
const loadingFavorite = ref(false)
const filterStatuses = ref([]) // Array para seleção múltipla
const filterMinhaFila = ref(false) // Filtro para mostrar apenas atrações na fila
const showLoginModal = ref(false)
const pendingAction = ref(null) // Armazenar ação pendente após login
const queuesByEntity = ref({}) // Armazenar filas por entity_id
const loadingStep = ref('')
const loadingProgress = ref(0)
const debugInfo = ref([])

// Comentários e Avaliações
const comments = ref([])
const newComment = ref('')
const newRating = ref(0)
const replyText = ref('')
const replyingTo = ref(null)
const postingComment = ref(false)
const loadingComments = ref(false)
const likingCommentId = ref(null)
const deletingCommentId = ref(null)
const showCommentsModal = ref(false)
const currentEntityForComments = ref(null)
const showResumoModal = ref(false)
const showAlertasModal = ref(false)
const tempoAlertaMinutos = ref(15)
const enviandoAlerta = ref(false)
const salvandoAlerta = ref(false)
const alertaAutomaticoAtivo = ref(false)
const alertaAtual = ref(null)

// Variáveis para adicionar ao planejamento
const dialogPlanejamento = ref(false)
const planejamentosDisponiveis = ref([])
const planejamentoSelecionado = ref(null)
const loadingPlanejamentos = ref(false)
const adicionandoAoPlanejamento = ref(false)
const queueUserCounts = ref({}) // Contador de usuários na fila por entity_id
const loadingQueueCount = ref({}) // Loading state por entity_id
let queueCountInterval = null // Interval para atualização em tempo real

// Computed para média de avaliações
const averageRating = computed(() => {
  const commentsWithRating = comments.value.filter(c => c.rating && !c.parent_id)
  if (commentsWithRating.length === 0) return 0
  const sum = commentsWithRating.reduce((acc, c) => acc + (c.rating || 0), 0)
  return sum / commentsWithRating.length
})

const totalRatings = computed(() => {
  return comments.value.filter(c => c.rating && !c.parent_id).length
})

// Computed para atrações abertas ordenadas por menor tempo de espera
const atracoesAbertasOrdenadas = computed(() => {
  if (!liveData.value || liveData.value.length === 0) return []
  
  const abertas = liveData.value.filter((item) => {
    const status = item.status?.toUpperCase()
    return status === 'OPEN' || status === 'OPERATING'
  })
  
  return sortAttractions(abertas)
})

// Computed para atrações filtradas por tempo máximo
const atracoesFiltradasPorTempo = computed(() => {
  if (!atracoesAbertasOrdenadas.value || atracoesAbertasOrdenadas.value.length === 0) return []
  if (!tempoAlertaMinutos.value || tempoAlertaMinutos.value <= 0) return []
  
  return atracoesAbertasOrdenadas.value.filter((item) => {
    const waitTime = item.queue?.STANDBY?.waitTime
    if (!waitTime || waitTime === '-' || isNaN(waitTime)) return false
    return Number(waitTime) <= tempoAlertaMinutos.value
  })
})

const getCommentsCount = (entityId) => {
  // Esta função será usada para mostrar contador de comentários no botão
  // Por enquanto, retorna o tamanho do array de comentários para a entidade atual
  if (currentEntityForComments.value?.id === entityId) {
    return comments.value.filter(c => !c.parent_id).length
  }
  return 0
}

const statusOptions = [
  { label: 'Aberto', value: 'OPERATING', color: 'positive' },
  { label: 'Fechado', value: 'CLOSED', color: 'negative' },
]

// Verificar se está em fila para um item específico
const currentQueueForItem = (entityId) => {
  return queuesByEntity.value[entityId] || null
}

// Obter tempo de espera atual
const getCurrentWaitTime = (item) => {
  if (item.queue?.STANDBY?.waitTime) {
    return item.queue.STANDBY.waitTime
  }
  return null
}

// Atualizar contador de usuários na fila para uma entidade específica
const updateQueueUserCount = async (entityId) => {
  if (!entityId) return
  
  try {
    const response = await api.get('/queues/count', {
      params: { entity_id: entityId }
    })
    
    if (response.data.success) {
      queueUserCounts.value[entityId] = response.data.count || 0
    }
  } catch (error) {
    console.error(`Erro ao atualizar contador de fila para ${entityId}:`, error)
  }
}

// Carregar contadores de usuários na fila do Parque Radar (otimizado - uma única requisição)
const loadQueueUserCounts = async () => {
  if (!liveData.value || liveData.value.length === 0) return
  
  // Buscar contadores para todas as atrações que têm ID (não apenas as que têm fila)
  const itemsWithId = liveData.value.filter(item => item.id)
  
  if (itemsWithId.length === 0) return
  
  const entityIds = itemsWithId.map(item => item.id).filter(Boolean)
  
  if (entityIds.length === 0) return
  
  // Marcar todos como carregando
  entityIds.forEach(id => {
    loadingQueueCount.value[id] = true
  })
  
  try {
    // Fazer uma única requisição para buscar todos os contadores
    const response = await api.post('/queues/counts', {
      entity_ids: entityIds
    })
    
    if (response.data.success && response.data.counts) {
      // Atualizar todos os contadores de uma vez
      Object.keys(response.data.counts).forEach(entityId => {
        queueUserCounts.value[entityId] = response.data.counts[entityId] || 0
      })
    }
  } catch (error) {
    console.error('Erro ao buscar contadores de fila:', error)
    // Em caso de erro, definir todos como 0
    entityIds.forEach(id => {
      queueUserCounts.value[id] = 0
    })
  } finally {
    // Remover loading de todos
    entityIds.forEach(id => {
      loadingQueueCount.value[id] = false
    })
  }
}

// Estimar número de pessoas na fila baseado no tempo de espera
// Assumindo uma média de 2-3 pessoas por minuto de espera (varia por atração)
const estimatePeopleInQueue = (waitTime) => {
  if (!waitTime || waitTime === '-' || isNaN(waitTime)) {
    return '-'
  }
  
  // Estimativa: aproximadamente 2.5 pessoas por minuto de espera
  // Isso pode variar muito dependendo da atração, mas é uma estimativa razoável
  const estimatedPeople = Math.round(waitTime * 2.5)
  
  // Se for muito baixo, mostrar pelo menos uma estimativa mínima
  if (estimatedPeople < 10 && waitTime > 0) {
    return '~10-20'
  }
  
  // Arredondar para dezenas mais próximas para dar uma ideia geral
  if (estimatedPeople < 100) {
    return `~${Math.round(estimatedPeople / 10) * 10}`
  }
  
  // Para filas maiores, arredondar para centenas
  return `~${Math.round(estimatedPeople / 100) * 100}+`
}

// Formatar hora
const formatTime = (dateString) => {
  if (!dateString) return '-'
  try {
    const date = new Date(dateString)
    return date.toLocaleTimeString('pt-BR', {
      hour: '2-digit',
      minute: '2-digit',
    })
  } catch {
    return dateString
  }
}

const addDebugInfo = (message, data = null) => {
  const timestamp = new Date().toLocaleTimeString('pt-BR')
  const info = { time: timestamp, message, data }
  debugInfo.value.push(info)
  console.log(`[${timestamp}] ${message}`, data || '')
  // Manter apenas os últimos 20 logs
  if (debugInfo.value.length > 20) {
    debugInfo.value.shift()
  }
}

const loadTempos = async () => {
  const startTime = performance.now()
  addDebugInfo('=== INÍCIO DO CARREGAMENTO ===', { entityId: entityId.value })
  
  if (!entityId.value) {
    error.value = 'ID da atração não fornecido'
    loading.value = false
    return
  }

  loading.value = true
  error.value = null
  loadingStep.value = 'Inicializando...'
  loadingProgress.value = 0
  debugInfo.value = []

  try {
    loadingStep.value = 'Buscando informações da entidade...'
    loadingProgress.value = 0.1
    addDebugInfo('Buscando informações da entidade', { url: `https://api.themeparks.wiki/v1/entity/${entityId.value}` })
    
    const entityStartTime = performance.now()
    const entityResponse = await fetch(`https://api.themeparks.wiki/v1/entity/${entityId.value}`, {
      headers: { 'Accept': 'application/json' },
    })
    const entityTime = performance.now() - entityStartTime
    addDebugInfo(`Resposta da entidade recebida (${entityTime.toFixed(2)}ms)`, { status: entityResponse.status, ok: entityResponse.ok })
    
    loadingStep.value = 'Buscando dados ao vivo...'
    loadingProgress.value = 0.3
    addDebugInfo('Buscando dados ao vivo', { url: `https://api.themeparks.wiki/v1/entity/${entityId.value}/live` })
    
    const liveStartTime = performance.now()
    const liveResponse = await fetch(`https://api.themeparks.wiki/v1/entity/${entityId.value}/live`, {
      headers: { 'Accept': 'application/json' },
    })
    const liveTime = performance.now() - liveStartTime
    addDebugInfo(`Resposta dos dados ao vivo recebida (${liveTime.toFixed(2)}ms)`, { status: liveResponse.status, ok: liveResponse.ok })

    // Processar resposta da entidade
    loadingStep.value = 'Processando informações da entidade...'
    loadingProgress.value = 0.5
    let parkId = null
    if (entityResponse.ok) {
      const parseStart = performance.now()
      const entityData = await entityResponse.json()
      const parseTime = performance.now() - parseStart
      addDebugInfo(`Dados da entidade processados (${parseTime.toFixed(2)}ms)`, { name: entityData.name, hasParentId: !!entityData.parentId })
      
      atracaoNome.value = entityData.name || 'Tempos ao Vivo'
      
      // Tentar obter parkId do parentId se disponível
      if (entityData.parentId) {
        parkId = entityData.parentId
        addDebugInfo('ParkId obtido do parentId', { parkId })
      }
    } else {
      addDebugInfo('Erro ao buscar entidade', { status: entityResponse.status, statusText: entityResponse.statusText })
    }

    // Processar resposta dos dados ao vivo (prioridade)
    loadingStep.value = 'Processando dados ao vivo...'
    loadingProgress.value = 0.6
    if (!liveResponse.ok) {
      addDebugInfo('Erro na resposta dos dados ao vivo', { status: liveResponse.status, statusText: liveResponse.statusText })
      throw new Error(`Erro ao buscar tempos ao vivo: ${liveResponse.statusText}`)
    }

    const parseLiveStart = performance.now()
    const data = await liveResponse.json()
    const parseLiveTime = performance.now() - parseLiveStart
    addDebugInfo(`Dados ao vivo processados (${parseLiveTime.toFixed(2)}ms)`, { 
      hasLiveData: !!(data.liveData && Array.isArray(data.liveData)),
      liveDataLength: data.liveData?.length || 0 
    })

    // Atualizar informações da atração
    atracaoInfo.value = {
      id: data.id,
      name: data.name,
      entityType: data.entityType,
      timezone: data.timezone,
    }
    if (!atracaoNome.value) {
      atracaoNome.value = data.name || 'Tempos ao Vivo'
    }

    // Obter parkId do primeiro item do liveData se disponível (prioridade)
    if (data.liveData && data.liveData.length > 0 && data.liveData[0].parkId) {
      parkId = data.liveData[0].parkId
    }

    // Processar dados ao vivo primeiro (não bloquear na busca do breadcrumb)
    loadingStep.value = 'Organizando dados...'
    loadingProgress.value = 0.8
    if (data.liveData && Array.isArray(data.liveData)) {
      liveData.value = data.liveData
      // Aplicar filtros e ordenação inicial
      filterLiveData()
      addDebugInfo(`Dados organizados: ${liveData.value.length} itens`)
      
      // Carregar contadores de usuários na fila do Parque Radar
      await loadQueueUserCounts()
      
      // Verificar todas as filas ativas de uma vez (otimizado)
      addDebugInfo('Verificando autenticação para carregar filas', { 
        isAuthenticated: authStore.isAuthenticated,
        hasUser: !!authStore.user,
        hasToken: !!localStorage.getItem('auth_token')
      })
      
      if (authStore.isAuthenticated && liveData.value.length > 0) {
        loadingStep.value = 'Verificando filas...'
        loadingProgress.value = 0.85
        const queueCheckStart = performance.now()
        addDebugInfo('Buscando todas as filas ativas do usuário')
        
        try {
          const result = await queueStore.getAllActiveQueues()
          addDebugInfo('Resposta de getAllActiveQueues recebida', { 
            success: result.success,
            hasData: !!result.data,
            dataType: typeof result.data,
            dataKeys: result.data ? Object.keys(result.data) : []
          })
          
          if (result.success && result.data) {
            // Mapear todas as filas encontradas
            queuesByEntity.value = result.data
            const queueCount = Object.keys(result.data).length
            const queueCheckTime = performance.now() - queueCheckStart
            addDebugInfo(`Filas carregadas (${queueCheckTime.toFixed(2)}ms)`, { 
              total: queueCount,
              entityIds: Object.keys(result.data)
            })
            // Reaplicar filtros se o filtro "Minha Fila" estiver ativo
            if (filterMinhaFila.value) {
              filterLiveData()
            }
          } else {
            queuesByEntity.value = {}
            const queueCheckTime = performance.now() - queueCheckStart
            addDebugInfo(`Nenhuma fila ativa encontrada (${queueCheckTime.toFixed(2)}ms)`)
          }
        } catch (err) {
          const queueCheckTime = performance.now() - queueCheckStart
          addDebugInfo(`Erro ao buscar filas (${queueCheckTime.toFixed(2)}ms)`, { 
            error: err.message,
            response: err.response?.data,
            status: err.response?.status
          })
          queuesByEntity.value = {}
        }
      } else {
        addDebugInfo('Pulando verificação de filas', {
          reason: !authStore.isAuthenticated ? 'Não autenticado' : 'Sem dados ao vivo',
          isAuthenticated: authStore.isAuthenticated,
          liveDataLength: liveData.value.length
        })
      }
    } else {
      liveData.value = []
      liveDataFiltrados.value = []
      addDebugInfo('Nenhum dado ao vivo encontrado na resposta')
    }
    
    loadingStep.value = 'Finalizando...'
    loadingProgress.value = 0.95

    // Carregar breadcrumb em background (não bloqueia a exibição dos dados)
    if (parkId) {
      loadBreadcrumbData(parkId).catch(err => {
        console.error('Erro ao carregar breadcrumb (não crítico):', err)
      })
    }

    // Verificar favorito em background
    if (authStore.isAuthenticated) {
      checkFavorite().catch(err => {
        console.error('Erro ao verificar favorito (não crítico):', err)
      })
    }
  } catch (err) {
    const totalTime = performance.now() - startTime
    addDebugInfo(`ERRO após ${totalTime.toFixed(2)}ms`, { 
      message: err.message, 
      stack: err.stack,
      name: err.name 
    })
    console.error('Erro ao carregar tempos:', err)
    error.value = err.message || 'Erro ao carregar tempos ao vivo. Tente novamente.'

    $q.notify({
      type: 'negative',
      message: error.value,
      timeout: 5000,
    })
  } finally {
    const totalTime = performance.now() - startTime
    addDebugInfo(`=== CARREGAMENTO CONCLUÍDO (${totalTime.toFixed(2)}ms) ===`)
    loadingStep.value = ''
    loadingProgress.value = 1
    loading.value = false
    
    // Mostrar informações de debug no console
    console.table(debugInfo.value.map(d => ({ 
      Tempo: d.time, 
      Mensagem: d.message,
      Dados: d.data ? JSON.stringify(d.data).substring(0, 50) : ''
    })))
  }
}

const loadBreadcrumbData = async (parkId) => {
  try {
    // Buscar informações do parque
    const parkResponse = await fetch(
      `https://api.themeparks.wiki/v1/entity/${parkId}`,
      {
        headers: {
          'Accept': 'application/json',
        },
      }
    )

    if (parkResponse.ok) {
      const parkData = await parkResponse.json()
      
      breadcrumbData.value.parqueId = parkId
      breadcrumbData.value.parqueNome = parkData.name || 'Parque'
      
      // Tentar usar parentId se disponível (muito mais rápido que buscar todos os destinos)
      if (parkData.parentId) {
        try {
          const destinoResponse = await fetch(
            `https://api.themeparks.wiki/v1/entity/${parkData.parentId}`,
            {
              headers: {
                'Accept': 'application/json',
              },
            }
          )
          
          if (destinoResponse.ok) {
            const destinoData = await destinoResponse.json()
            breadcrumbData.value.destinoId = parkData.parentId
            breadcrumbData.value.destinoNome = destinoData.name || 'Destino'
            return // Sucesso, não precisa buscar todos os destinos
          }
        } catch (err) {
          console.warn('Erro ao buscar destino via parentId:', err)
          // Continuar para buscar via destinations como fallback
        }
      }
      
      // Fallback: buscar todos os destinos apenas se parentId não funcionou
      // (isso é mais lento, mas necessário em alguns casos)
      try {
        const destinationsResponse = await fetch(
          'https://api.themeparks.wiki/v1/destinations',
          {
            headers: {
              'Accept': 'application/json',
            },
          }
        )

        if (destinationsResponse.ok) {
          const destinationsData = await destinationsResponse.json()
          const destinations = Array.isArray(destinationsData) 
            ? destinationsData 
            : destinationsData.destinations || []

          // Procurar o destino que contém este parque
          for (const destino of destinations) {
            if (destino.parks && Array.isArray(destino.parks)) {
              const parqueEncontrado = destino.parks.find(p => p.id === parkId)
              if (parqueEncontrado) {
                breadcrumbData.value.destinoId = destino.id
                breadcrumbData.value.destinoNome = destino.name || 'Destino'
                break
              }
            }
          }
        }
      } catch (err) {
        console.warn('Erro ao buscar destinos (não crítico):', err)
      }
    }
  } catch (err) {
    console.error('Erro ao carregar dados do breadcrumb:', err)
    // Não mostrar erro ao usuário, apenas logar
  }
}

const voltar = () => {
  // Tentar voltar para a página anterior ou para destinos
  if (window.history.length > 1) {
    router.back()
  } else {
    router.push('/destinos')
  }
}

const formatTipo = (tipo) => {
  const tipoMap = {
    DESTINATION: 'Destino',
    PARK: 'Parque',
    ATTRACTION: 'Atração',
    RESTAURANT: 'Restaurante',
    HOTEL: 'Hotel',
    SHOW: 'Show',
    AREA: 'Área',
  }
  return tipoMap[tipo] || tipo
}

const getTipoIcon = (tipo) => {
  const iconMap = {
    DESTINATION: 'place',
    PARK: 'attractions',
    ATTRACTION: 'stars',
    RESTAURANT: 'restaurant',
    HOTEL: 'hotel',
    SHOW: 'theater_comedy',
    AREA: 'map',
  }
  return iconMap[tipo] || 'help'
}

const getTipoColor = (tipo) => {
  const colorMap = {
    DESTINATION: 'primary',
    PARK: 'positive',
    ATTRACTION: 'warning',
    RESTAURANT: 'orange',
    HOTEL: 'purple',
    SHOW: 'pink',
    AREA: 'info',
  }
  return colorMap[tipo] || 'grey'
}

const formatStatus = (status) => {
  const statusMap = {
    OPEN: 'ABERTO',
    CLOSED: 'FECHADO',
    REFURBISHMENT: 'EM MANUTENÇÃO',
    OPERATING: 'OPERANDO',
    DOWN: 'INDISPONÍVEL',
    CLOSING: 'FECHANDO',
  }
  return statusMap[status] || status || 'DESCONHECIDO'
}

const getStatusColor = (status) => {
  const colorMap = {
    OPEN: 'positive',
    CLOSED: 'negative',
    REFURBISHMENT: 'warning',
    OPERATING: 'positive',
    DOWN: 'negative',
    CLOSING: 'orange',
  }
  return colorMap[status] || 'grey'
}

const formatDate = (dateString) => {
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

const formatReturnTime = (returnTime) => {
  if (!returnTime) return '-'
  
  // Se for uma string, tentar converter para data
  if (typeof returnTime === 'string') {
    try {
      const date = new Date(returnTime)
      if (!isNaN(date.getTime())) {
        return date.toLocaleTimeString('pt-BR', { 
          hour: '2-digit', 
          minute: '2-digit',
          day: '2-digit',
          month: '2-digit'
        })
      }
      return returnTime
    } catch {
      return returnTime
    }
  }
  
  // Se for um objeto com returnStart e returnEnd (formato da API ThemeParks)
  if (returnTime.returnStart || returnTime.returnEnd) {
    // Se o estado for FINISHED, não há horário de retorno válido
    if (returnTime.state === 'FINISHED' || returnTime.state === 'EXPIRED') {
      return 'Expirado'
    }
    
    // Se ambos estão disponíveis, mostrar intervalo
    if (returnTime.returnStart && returnTime.returnEnd) {
      try {
        const start = new Date(returnTime.returnStart)
        const end = new Date(returnTime.returnEnd)
        if (!isNaN(start.getTime()) && !isNaN(end.getTime())) {
          return `${start.toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit' })} - ${end.toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit' })}`
        }
      } catch {
        // Ignorar erro
      }
    }
    
    // Se apenas returnStart está disponível
    if (returnTime.returnStart) {
      try {
        const start = new Date(returnTime.returnStart)
        if (!isNaN(start.getTime())) {
          return start.toLocaleTimeString('pt-BR', { 
            hour: '2-digit', 
            minute: '2-digit'
          })
        }
      } catch {
        // Ignorar erro
      }
    }
    
    // Se apenas returnEnd está disponível
    if (returnTime.returnEnd) {
      try {
        const end = new Date(returnTime.returnEnd)
        if (!isNaN(end.getTime())) {
          return `Até ${end.toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit' })}`
        }
      } catch {
        // Ignorar erro
      }
    }
    
    // Se não conseguiu formatar, verificar o estado
    if (returnTime.state) {
      const stateMap = {
        'FINISHED': 'Expirado',
        'EXPIRED': 'Expirado',
        'ACTIVE': 'Ativo',
        'AVAILABLE': 'Disponível'
      }
      return stateMap[returnTime.state] || returnTime.state
    }
    
    return '-'
  }
  
  // Se for um objeto com startTime e endTime
  if (returnTime.startTime && returnTime.endTime) {
    try {
      const start = new Date(returnTime.startTime)
      const end = new Date(returnTime.endTime)
      if (!isNaN(start.getTime()) && !isNaN(end.getTime())) {
        return `${start.toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit' })} - ${end.toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit' })}`
      }
      return `${returnTime.startTime} - ${returnTime.endTime}`
    } catch {
      return `${returnTime.startTime} - ${returnTime.endTime}`
    }
  }
  
  // Se for um objeto com propriedade time
  if (returnTime.time) {
    try {
      const date = new Date(returnTime.time)
      if (!isNaN(date.getTime())) {
        return date.toLocaleTimeString('pt-BR', { 
          hour: '2-digit', 
          minute: '2-digit'
        })
      }
    } catch {
      // Ignorar erro
    }
  }
  
  // Se for um objeto com propriedade start
  if (returnTime.start) {
    try {
      const date = new Date(returnTime.start)
      if (!isNaN(date.getTime())) {
        return date.toLocaleTimeString('pt-BR', { 
          hour: '2-digit', 
          minute: '2-digit'
        })
      }
    } catch {
      // Ignorar erro
    }
  }
  
  // Se for um número (timestamp)
  if (typeof returnTime === 'number') {
    try {
      const date = new Date(returnTime)
      if (!isNaN(date.getTime())) {
        return date.toLocaleTimeString('pt-BR', { 
          hour: '2-digit', 
          minute: '2-digit'
        })
      }
    } catch {
      // Ignorar erro
    }
  }
  
  // Se for um objeto, tentar encontrar qualquer propriedade que seja uma data válida
  if (typeof returnTime === 'object') {
    for (const key in returnTime) {
      if (Object.prototype.hasOwnProperty.call(returnTime, key)) {
        try {
          const value = returnTime[key]
          if (typeof value === 'string' && value !== null) {
            const date = new Date(value)
            if (!isNaN(date.getTime())) {
              return date.toLocaleTimeString('pt-BR', { 
                hour: '2-digit', 
                minute: '2-digit'
              })
            }
          }
        } catch {
          // Continuar procurando
        }
      }
    }
    
    // Se não encontrou nenhuma data válida, retornar mensagem apropriada
    if (returnTime.state === 'FINISHED' || returnTime.state === 'EXPIRED') {
      return 'Expirado'
    }
    
    return '-'
  }
  
  // Último recurso: converter para string
  return String(returnTime)
}

// Função para ordenar atrações: abertas por menor tempo primeiro, depois fechadas
const sortAttractions = (attractions) => {
  return [...attractions].sort((a, b) => {
    const statusA = a.status?.toUpperCase()
    const statusB = b.status?.toUpperCase()
    
    const isOpenA = statusA === 'OPEN' || statusA === 'OPERATING'
    const isOpenB = statusB === 'OPEN' || statusB === 'OPERATING'
    
    // Se ambas estão abertas, ordenar por tempo de espera
    if (isOpenA && isOpenB) {
      const waitTimeA = a.queue?.STANDBY?.waitTime
      const waitTimeB = b.queue?.STANDBY?.waitTime
      
      // Converter para número, tratando valores inválidos como Infinity
      const numA = (waitTimeA && !isNaN(waitTimeA) && waitTimeA !== '-') ? Number(waitTimeA) : Infinity
      const numB = (waitTimeB && !isNaN(waitTimeB) && waitTimeB !== '-') ? Number(waitTimeB) : Infinity
      
      return numA - numB // Menor tempo primeiro
    }
    
    // Se apenas uma está aberta, a aberta vem primeiro
    if (isOpenA && !isOpenB) return -1
    if (!isOpenA && isOpenB) return 1
    
    // Se ambas estão fechadas, manter ordem original
    return 0
  })
}

const toggleOperacaoFilter = (operacaoValue) => {
  const index = filterStatuses.value.indexOf(operacaoValue)
  if (index > -1) {
    // Se já está selecionado, remove
    filterStatuses.value.splice(index, 1)
  } else {
    // Se não está selecionado, adiciona
    filterStatuses.value.push(operacaoValue)
  }
  filterLiveData()
}

const filterLiveData = () => {
  let filtered = [...liveData.value]
  
  // Filtro Minha Fila (se estiver ativo)
  if (filterMinhaFila.value && authStore.isAuthenticated) {
    filtered = filtered.filter((item) => {
      return queuesByEntity.value[item.id] && queuesByEntity.value[item.id].status === 'em_fila'
    })
  }
  
  // Filtro por Operações (se houver seleção)
  if (filterStatuses.value && filterStatuses.value.length > 0) {
    filtered = filtered.filter((item) => {
      const status = item.status?.toUpperCase()
      
      // Verificar se o status corresponde a alguma das operações selecionadas
      for (const filterStatus of filterStatuses.value) {
        if (filterStatus === 'OPERATING') {
          // OPERATING inclui OPEN e OPERATING
          if (status === 'OPEN' || status === 'OPERATING') {
            return true
          }
        } else if (filterStatus === 'CLOSED') {
          // CLOSED inclui CLOSED, DOWN, REFURBISHMENT, CLOSING
          if (status === 'CLOSED' || status === 'DOWN' || status === 'REFURBISHMENT' || status === 'CLOSING') {
            return true
          }
        }
      }
      return false
    })
  }
  
  // Ordenar: atrações abertas por menor tempo de espera primeiro, depois fechadas
  filtered = sortAttractions(filtered)
  
  liveDataFiltrados.value = filtered
}

const clearFilter = () => {
  filterStatuses.value = []
  filterMinhaFila.value = false
  filterLiveData()
}

const getOperacaoIcon = (value) => {
  if (value === 'OPERATING') return 'check_circle'
  if (value === 'CLOSED') return 'cancel'
  return 'help'
}

const checkFavorite = async () => {
  if (!authStore.isAuthenticated || !entityId.value) return

  try {
    const response = await api.get('/favorites/check', {
      params: { entity_id: entityId.value },
    })
    if (response.data.success) {
      isFavorite.value = response.data.is_favorite
    }
  } catch (err) {
    console.error('Erro ao verificar favorito:', err)
  }
}

const toggleFavorite = async () => {
  if (!authStore.isAuthenticated) {
    $q.notify({
      type: 'warning',
      message: 'Faça login para adicionar favoritos',
      position: 'top',
    })
    router.push('/login')
    return
  }

  if (!atracaoInfo.value || !entityId.value) return

  loadingFavorite.value = true
  try {
    if (isFavorite.value) {
      // Remover favorito
      await api.delete('/favorites/by-entity', {
        params: { entity_id: entityId.value },
      })
      isFavorite.value = false
      $q.notify({
        type: 'positive',
        message: 'Removido dos favoritos',
        position: 'top',
      })
    } else {
      // Adicionar favorito
      const response = await api.post('/favorites', {
        entity_id: entityId.value,
        entity_type: atracaoInfo.value.entityType || 'ATTRACTION',
        entity_name: atracaoInfo.value.name,
        entity_slug: null,
        metadata: atracaoInfo.value,
      })
      if (response.data.success) {
        isFavorite.value = true
        $q.notify({
          type: 'positive',
          message: 'Adicionado aos favoritos',
          position: 'top',
        })
      }
    }
  } catch (err) {
    console.error('Erro ao atualizar favorito:', err)
    $q.notify({
      type: 'negative',
      message: err.response?.data?.message || 'Erro ao atualizar favorito',
      position: 'top',
    })
  } finally {
    loadingFavorite.value = false
  }
}

// Entrar na fila
const handleEnterQueue = async (item) => {
  if (!authStore.isAuthenticated) {
    showLoginModal.value = true
    pendingAction.value = () => handleEnterQueue(item)
    return
  }

  const waitTime = getCurrentWaitTime(item)
  const result = await queueStore.enterQueue(
    item.id || entityId.value,
    item.name || atracaoNome.value,
    waitTime
  )

  if (result.success) {
    queuesByEntity.value[item.id || entityId.value] = result.data
    // Atualizar contador de usuários na fila imediatamente
    await updateQueueUserCount(item.id || entityId.value)
    // Reaplicar filtros se o filtro "Minha Fila" estiver ativo
    if (filterMinhaFila.value) {
      filterLiveData()
    }
    $q.notify({
      type: 'positive',
      message: result.message || 'Você entrou na fila!',
      position: 'top',
    })
  } else {
    $q.notify({
      type: 'negative',
      message: result.message || 'Erro ao entrar na fila',
      position: 'top',
    })
  }
}

// Abandonar fila
const handleAbandonQueue = async (item) => {
  if (!authStore.isAuthenticated) {
    showLoginModal.value = true
    pendingAction.value = () => handleAbandonQueue(item)
    return
  }

  const queue = currentQueueForItem(item.id || entityId.value)
  if (!queue) return

  const result = await queueStore.abandonQueue(queue.id)

  if (result.success) {
    delete queuesByEntity.value[item.id || entityId.value]
    // Atualizar contador de usuários na fila
    await updateQueueUserCount(item.id || entityId.value)
    // Reaplicar filtros se o filtro "Minha Fila" estiver ativo
    if (filterMinhaFila.value) {
      filterLiveData()
    }
    $q.notify({
      type: 'info',
      message: result.message || 'Você abandonou a fila',
      position: 'top',
    })
  } else {
    $q.notify({
      type: 'negative',
      message: result.message || 'Erro ao abandonar fila',
      position: 'top',
    })
  }
}

// Entrar na atração
const handleEnterAttraction = async (item) => {
  if (!authStore.isAuthenticated) {
    showLoginModal.value = true
    pendingAction.value = () => handleEnterAttraction(item)
    return
  }

  const queue = currentQueueForItem(item.id || entityId.value)
  if (!queue) return

  const result = await queueStore.enterAttraction(queue.id)

  if (result.success) {
    delete queuesByEntity.value[item.id || entityId.value]
    // Atualizar contador de usuários na fila
    await updateQueueUserCount(item.id || entityId.value)
    // Reaplicar filtros se o filtro "Minha Fila" estiver ativo
    if (filterMinhaFila.value) {
      filterLiveData()
    }
    $q.notify({
      type: 'positive',
      message: result.message || 'Entrada na atração registrada!',
      position: 'top',
    })
  } else {
    $q.notify({
      type: 'negative',
      message: result.message || 'Erro ao registrar entrada',
      position: 'top',
    })
  }
}

// Ir para login
const goToLogin = () => {
  showLoginModal.value = false
  // Salvar a rota atual para voltar após login
  const currentPath = route.fullPath
  router.push({
    path: '/login',
    query: { redirect: currentPath },
  })
}

// Funções de comentários
const openCommentsModal = async (item) => {
  currentEntityForComments.value = {
    id: item.id,
    name: item.name || 'Atração'
  }
  newComment.value = ''
  newRating.value = 0
  showCommentsModal.value = true
  await loadComments(item.id)
}

const loadComments = async (entityIdToLoad = null) => {
  const targetEntityId = entityIdToLoad || currentEntityForComments.value?.id || entityId.value
  if (!targetEntityId) return
  
  loadingComments.value = true
  try {
    const response = await api.get('/comments', {
      params: { entity_id: targetEntityId }
    })
    
    if (response.data.success) {
      comments.value = response.data.data || []
    }
  } catch (error) {
    console.error('Erro ao carregar comentários:', error)
  } finally {
    loadingComments.value = false
  }
}

const postComment = async () => {
  const targetEntityId = currentEntityForComments.value?.id || entityId.value
  const targetEntityName = currentEntityForComments.value?.name || atracaoNome.value
  
  if ((!newComment.value.trim() && !newRating.value) || !targetEntityId) return
  
  postingComment.value = true
  try {
    const response = await api.post('/comments', {
      entity_id: targetEntityId,
      entity_name: targetEntityName,
      content: newComment.value.trim() || null,
      rating: newRating.value || null
    })
    
    if (response.data.success) {
      const hadRating = !!newRating.value
      newComment.value = ''
      newRating.value = 0
      await loadComments(targetEntityId)
      $q.notify({
        type: 'positive',
        message: hadRating ? 'Avaliação e comentário publicados!' : 'Comentário publicado!',
        position: 'top'
      })
    }
  } catch (error) {
    $q.notify({
      type: 'negative',
      message: error.response?.data?.message || 'Erro ao publicar comentário',
      position: 'top'
    })
  } finally {
    postingComment.value = false
  }
}

const postReply = async (parentId) => {
  const targetEntityId = currentEntityForComments.value?.id || entityId.value
  const targetEntityName = currentEntityForComments.value?.name || atracaoNome.value
  
  if (!replyText.value.trim() || !targetEntityId) return
  
  postingComment.value = true
  try {
    const response = await api.post('/comments', {
      entity_id: targetEntityId,
      entity_name: targetEntityName,
      content: replyText.value.trim(),
      parent_id: parentId
    })
    
    if (response.data.success) {
      replyText.value = ''
      replyingTo.value = null
      await loadComments(targetEntityId)
      $q.notify({
        type: 'positive',
        message: 'Resposta publicada!',
        position: 'top'
      })
    }
  } catch (error) {
    $q.notify({
      type: 'negative',
      message: error.response?.data?.message || 'Erro ao publicar resposta',
      position: 'top'
    })
  } finally {
    postingComment.value = false
  }
}

const toggleLike = async (comment) => {
  if (!authStore.isAuthenticated) {
    showLoginModal.value = true
    return
  }
  
  likingCommentId.value = comment.id
  try {
    const response = await api.post(`/comments/${comment.id}/like`)
    
    if (response.data.success) {
      comment.is_liked = response.data.liked
      comment.likes_count = response.data.likes_count
    }
  } catch (err) {
    console.error('Erro ao curtir comentário:', err)
    $q.notify({
      type: 'negative',
      message: 'Erro ao curtir comentário',
      position: 'top'
    })
  } finally {
    likingCommentId.value = null
  }
}

const deleteComment = async (commentId) => {
  if (!confirm('Tem certeza que deseja deletar este comentário?')) return
  
  const targetEntityId = currentEntityForComments.value?.id || entityId.value
  
  deletingCommentId.value = commentId
  try {
    const response = await api.delete(`/comments/${commentId}`)
    
    if (response.data.success) {
      await loadComments(targetEntityId)
      $q.notify({
        type: 'positive',
        message: 'Comentário deletado',
        position: 'top'
      })
    }
  } catch (err) {
    console.error('Erro ao deletar comentário:', err)
    $q.notify({
      type: 'negative',
      message: err.response?.data?.message || 'Erro ao deletar comentário',
      position: 'top'
    })
  } finally {
    deletingCommentId.value = null
  }
}

// Funções para adicionar ao planejamento
const formatarData = (data) => {
  if (!data) return ''
  const date = new Date(data + 'T00:00:00')
  const day = String(date.getDate()).padStart(2, '0')
  const month = String(date.getMonth() + 1).padStart(2, '0')
  const year = date.getFullYear()
  return `${day}/${month}/${year}`
}

const getTotalAtracoesPlanejamento = (planejamento) => {
  if (!planejamento.atracoes || planejamento.atracoes.length === 0) return 0
  return planejamento.atracoes.reduce((total, item) => {
    return total + (item.entity_ids?.length || 0)
  }, 0)
}

const abrirDialogPlanejamento = async () => {
  if (!authStore.isAuthenticated) {
    showLoginModal.value = true
    return
  }
  
  dialogPlanejamento.value = true
  planejamentoSelecionado.value = null
  await carregarPlanejamentos()
}

const carregarPlanejamentos = async () => {
  loadingPlanejamentos.value = true
  try {
    const result = await planejamentoStore.fetchPlanejamentos()
    if (result.success) {
      planejamentosDisponiveis.value = result.data || []
    } else {
      $q.notify({
        type: 'negative',
        message: result.message || 'Erro ao carregar planejamentos',
        position: 'top',
      })
    }
  } catch (error) {
    console.error('Erro ao carregar planejamentos:', error)
    $q.notify({
      type: 'negative',
      message: 'Erro ao carregar planejamentos',
      position: 'top',
    })
  } finally {
    loadingPlanejamentos.value = false
  }
}

const obterParqueIdDoBanco = async (parkId) => {
  try {
    // Buscar parque pelo park_id (ID da API)
    const response = await api.get('/parques', {
      params: {
        search: parkId,
        per_page: 100
      }
    })
    
    const parques = response.data.data || response.data
    // Procurar parque que tenha o park_id correspondente
    const parque = parques.find(p => p.park_id === parkId)
    
    if (parque) {
      return parque.id
    }
    
    // Se não encontrar, tentar buscar pelo breadcrumbData.parqueId se for um ID do banco
    if (breadcrumbData.value.parqueId) {
      // Verificar se é um ID numérico (do banco) ou UUID (da API)
      const parqueIdStr = String(breadcrumbData.value.parqueId)
      if (!isNaN(parseInt(parqueIdStr))) {
        return parseInt(parqueIdStr)
      }
    }
    
    return null
  } catch (error) {
    console.error('Erro ao buscar parque:', error)
    return null
  }
}

const adicionarAoPlanejamento = async () => {
  if (!planejamentoSelecionado.value || !atracaoInfo.value || !entityId.value) {
    $q.notify({
      type: 'negative',
      message: 'Selecione um planejamento',
      position: 'top',
    })
    return
  }
  
  adicionandoAoPlanejamento.value = true
  
  try {
    // Buscar o planejamento completo
    const result = await planejamentoStore.fetchPlanejamento(planejamentoSelecionado.value)
    if (!result.success) {
      throw new Error(result.message || 'Erro ao buscar planejamento')
    }
    
    const planejamento = result.data
    
    // Obter o parque_id do banco de dados
    // Primeiro, tentar obter do breadcrumbData se disponível
    let parqueIdBanco = null
    
    if (breadcrumbData.value.parqueId) {
      // Verificar se é um ID numérico (do banco) ou UUID (da API)
      const parqueIdStr = String(breadcrumbData.value.parqueId)
      if (!isNaN(parseInt(parqueIdStr))) {
        parqueIdBanco = parseInt(parqueIdStr)
      } else {
        // É um UUID da API, buscar no banco
        parqueIdBanco = await obterParqueIdDoBanco(breadcrumbData.value.parqueId)
      }
    }
    
    if (!parqueIdBanco) {
      // Tentar buscar pelo parkId do liveData se disponível
      if (liveData.value.length > 0 && liveData.value[0].parkId) {
        parqueIdBanco = await obterParqueIdDoBanco(liveData.value[0].parkId)
      }
    }
    
    if (!parqueIdBanco) {
      throw new Error('Não foi possível identificar o parque. Certifique-se de que o parque está cadastrado no sistema.')
    }
    
    // Verificar se o parque já está no planejamento
    const parqueJaExiste = planejamento.parques?.some(p => p.id === parqueIdBanco)
    
    // Adicionar parque se não existir
    if (!parqueJaExiste) {
      // Buscar nome do parque
      const parqueResponse = await api.get(`/parques/${parqueIdBanco}`)
      const parqueNome = parqueResponse.data.parque?.park_name || breadcrumbData.value.parqueNome || 'Parque'
      
      if (!planejamento.parques) {
        planejamento.parques = []
      }
      planejamento.parques.push({
        id: parqueIdBanco,
        nome: parqueNome
      })
    }
    
    // Adicionar atração ao array de atrações
    if (!planejamento.atracoes) {
      planejamento.atracoes = []
    }
    
    // Verificar se já existe uma entrada para este parque
    let atracaoItem = planejamento.atracoes.find(a => a.parque_id === parqueIdBanco)
    
    if (!atracaoItem) {
      atracaoItem = {
        parque_id: parqueIdBanco,
        entity_ids: []
      }
      planejamento.atracoes.push(atracaoItem)
    }
    
    // Adicionar a atração se ainda não estiver na lista
    if (!atracaoItem.entity_ids.includes(entityId.value)) {
      atracaoItem.entity_ids.push(entityId.value)
    }
    
    // Atualizar o planejamento
    const updateResult = await planejamentoStore.updatePlanejamento(
      planejamentoSelecionado.value,
      planejamento
    )
    
    if (updateResult.success) {
      $q.notify({
        type: 'positive',
        message: `Atração adicionada ao planejamento "${planejamento.nome}" com sucesso!`,
        position: 'top',
      })
      dialogPlanejamento.value = false
      planejamentoSelecionado.value = null
    } else {
      throw new Error(updateResult.message || 'Erro ao atualizar planejamento')
    }
  } catch (error) {
    console.error('Erro ao adicionar ao planejamento:', error)
    $q.notify({
      type: 'negative',
      message: error.message || 'Erro ao adicionar atração ao planejamento',
      position: 'top',
    })
  } finally {
    adicionandoAoPlanejamento.value = false
  }
}

const irParaPlanejamento = () => {
  dialogPlanejamento.value = false
  router.push('/planejamento')
}

const showReplyInput = (commentId) => {
  if (!authStore.isAuthenticated) {
    showLoginModal.value = true
    return
  }
  replyingTo.value = commentId
  replyText.value = ''
}

const cancelReply = () => {
  replyingTo.value = null
  replyText.value = ''
}

const getInitials = (name) => {
  if (!name) return 'U'
  const parts = name.trim().split(' ')
  if (parts.length >= 2) {
    return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase()
  }
  return name.substring(0, 2).toUpperCase()
}

const getInitialsColor = (name) => {
  const colors = ['primary', 'secondary', 'accent', 'positive', 'negative', 'info', 'warning']
  let hash = 0
  for (let i = 0; i < name.length; i++) {
    hash = name.charCodeAt(i) + ((hash << 5) - hash)
  }
  return colors[Math.abs(hash) % colors.length]
}

const formatCommentDate = (dateString) => {
  if (!dateString) return ''
  try {
    const date = new Date(dateString)
    const now = new Date()
    const diffMs = now - date
    const diffMins = Math.floor(diffMs / 60000)
    const diffHours = Math.floor(diffMs / 3600000)
    const diffDays = Math.floor(diffMs / 86400000)
    
    if (diffMins < 1) return 'Agora'
    if (diffMins < 60) return `${diffMins} min atrás`
    if (diffHours < 24) return `${diffHours}h atrás`
    if (diffDays < 7) return `${diffDays}d atrás`
    
    return date.toLocaleDateString('pt-BR', {
      day: '2-digit',
      month: '2-digit',
      year: 'numeric',
      hour: '2-digit',
      minute: '2-digit'
    })
  } catch {
    return dateString
  }
}

// Função para formatar número de telefone para WhatsApp
const formatarTelefoneWhatsApp = (telefone) => {
  if (!telefone) return null
  
  // Remove todos os caracteres não numéricos
  let numero = telefone.replace(/\D/g, '')
  
  // Se começar com 0, remove
  if (numero.startsWith('0')) {
    numero = numero.substring(1)
  }
  
  // Se não começar com código do país, adiciona 55 (Brasil)
  if (!numero.startsWith('55')) {
    numero = '55' + numero
  }
  
  return numero
}

// Função para enviar resumo para WhatsApp
const enviarResumoWhatsApp = () => {
  if (!authStore.isAuthenticated || !authStore.user?.telefone) {
    $q.notify({
      type: 'warning',
      message: 'Telefone não cadastrado. Por favor, atualize seu perfil.',
      position: 'top',
    })
    return
  }
  
  if (atracoesAbertasOrdenadas.value.length === 0) {
    $q.notify({
      type: 'info',
      message: 'Não há atrações abertas para enviar.',
      position: 'top',
    })
    return
  }
  
  const telefone = formatarTelefoneWhatsApp(authStore.user.telefone)
  if (!telefone) {
    $q.notify({
      type: 'negative',
      message: 'Número de telefone inválido.',
      position: 'top',
    })
    return
  }
  
  // Formatar mensagem
  const parqueNome = breadcrumbData.value.parqueNome || atracaoNome.value || 'Parque'
  const dataAtual = new Date().toLocaleDateString('pt-BR', {
    day: '2-digit',
    month: '2-digit',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit'
  })
  
  let mensagem = `🎢 *Resumo de Atrações Abertas - ${parqueNome}*\n`
  mensagem += `📅 ${dataAtual}\n\n`
  mensagem += `Total: ${atracoesAbertasOrdenadas.value.length} atração(ões) aberta(s)\n\n`
  mensagem += `*Atrações ordenadas por menor tempo de espera:*\n\n`
  
  atracoesAbertasOrdenadas.value.forEach((item, index) => {
    const waitTime = item.queue?.STANDBY?.waitTime || '-'
    const nome = item.name || 'Atração'
    mensagem += `${index + 1}. ${nome}\n`
    mensagem += `   ⏱️ Tempo de espera: ${waitTime} min\n`
    if (item.status) {
      mensagem += `   📊 Status: ${formatStatus(item.status)}\n`
    }
    mensagem += `\n`
  })
  
  mensagem += `\n_Enviado pelo Parque Radar_`
  
  // Codificar mensagem para URL
  const mensagemEncoded = encodeURIComponent(mensagem)
  
  // Gerar link do WhatsApp
  const whatsappUrl = `https://wa.me/${telefone}?text=${mensagemEncoded}`
  
  // Abrir WhatsApp
  window.open(whatsappUrl, '_blank')
  
  $q.notify({
    type: 'positive',
    message: 'Abrindo WhatsApp...',
    position: 'top',
  })
}

// Função para enviar alertas via WhatsApp usando a API
const enviarAlertasWhatsApp = async () => {
  if (!authStore.isAuthenticated || !authStore.user?.telefone) {
    $q.notify({
      type: 'warning',
      message: 'Telefone não cadastrado. Por favor, atualize seu perfil.',
      position: 'top',
    })
    return
  }
  
  if (atracoesFiltradasPorTempo.value.length === 0) {
    $q.notify({
      type: 'info',
      message: 'Não há atrações que atendem ao critério de tempo selecionado.',
      position: 'top',
    })
    return
  }
  
  if (!tempoAlertaMinutos.value || tempoAlertaMinutos.value <= 0) {
    $q.notify({
      type: 'warning',
      message: 'Por favor, informe um tempo válido em minutos.',
      position: 'top',
    })
    return
  }
  
  const telefone = formatarTelefoneWhatsApp(authStore.user.telefone)
  if (!telefone) {
    $q.notify({
      type: 'negative',
      message: 'Número de telefone inválido.',
      position: 'top',
    })
    return
  }
  
  enviandoAlerta.value = true
  
  try {
    // Formatar mensagem
    const parqueNome = breadcrumbData.value.parqueNome || atracaoNome.value || 'Parque'
    const dataAtual = new Date().toLocaleDateString('pt-BR', {
      day: '2-digit',
      month: '2-digit',
      year: 'numeric',
      hour: '2-digit',
      minute: '2-digit'
    })
    
    let mensagem = `🔔 *Alertas de Atrações - ${parqueNome}*\n`
    mensagem += `📅 ${dataAtual}\n\n`
    mensagem += `⏱️ Tempo máximo: ${tempoAlertaMinutos.value} minutos\n\n`
    mensagem += `*Atrações com tempo menor ou igual a ${tempoAlertaMinutos.value} minutos:*\n\n`
    
    atracoesFiltradasPorTempo.value.forEach((item, index) => {
      const waitTime = item.queue?.STANDBY?.waitTime || '-'
      const nome = item.name || 'Atração'
      mensagem += `${index + 1}. ${nome}\n`
      mensagem += `   ⏱️ Tempo de espera: ${waitTime} min\n`
      if (item.status) {
        mensagem += `   📊 Status: ${formatStatus(item.status)}\n`
      }
      mensagem += `\n`
    })
    
    mensagem += `\n_Enviado pelo Parque Radar_`
    
    // Chamar API do WhatsApp
    const response = await api.post('/whatsapp-api/test', {
      celular_destino: telefone,
      mensagem: mensagem
    })
    
    if (response.data.success) {
      $q.notify({
        type: 'positive',
        message: 'Alertas enviados com sucesso via WhatsApp!',
        position: 'top',
      })
      showAlertasModal.value = false
    } else {
      throw new Error(response.data.message || 'Erro ao enviar alertas')
    }
  } catch (error) {
    console.error('Erro ao enviar alertas:', error)
    $q.notify({
      type: 'negative',
      message: error.response?.data?.message || error.message || 'Erro ao enviar alertas via WhatsApp',
      position: 'top',
    })
  } finally {
    enviandoAlerta.value = false
  }
}

// Função para carregar alerta existente
const carregarAlertaExistente = async () => {
  if (!authStore.isAuthenticated || !entityId.value) return
  
  try {
    const response = await api.get('/alertas')
    if (response.data.success) {
      const alertas = response.data.data || []
      // Buscar alerta para esta entidade
      const alerta = alertas.find(a => a.entity_id === entityId.value)
      if (alerta) {
        alertaAtual.value = alerta
        tempoAlertaMinutos.value = alerta.tempo_maximo_minutos
        alertaAutomaticoAtivo.value = alerta.ativo
      } else {
        alertaAtual.value = null
      }
    }
  } catch (error) {
    console.error('Erro ao carregar alerta:', error)
  }
}

// Função para abrir modal de alertas
const abrirModalAlertas = async () => {
  showAlertasModal.value = true
  await carregarAlertaExistente()
}

// Função para salvar configuração de alerta
const salvarConfiguracaoAlerta = async () => {
  if (!authStore.isAuthenticated || !authStore.user?.telefone) {
    $q.notify({
      type: 'warning',
      message: 'Telefone não cadastrado. Por favor, atualize seu perfil.',
      position: 'top',
    })
    return
  }
  
  if (!entityId.value) {
    $q.notify({
      type: 'warning',
      message: 'ID da entidade não encontrado.',
      position: 'top',
    })
    return
  }
  
  if (!tempoAlertaMinutos.value || tempoAlertaMinutos.value <= 0) {
    $q.notify({
      type: 'warning',
      message: 'Por favor, informe um tempo válido em minutos.',
      position: 'top',
    })
    return
  }
  
  salvandoAlerta.value = true
  
  try {
    const parqueNome = breadcrumbData.value.parqueNome || atracaoNome.value || 'Parque'
    
    const payload = {
      entity_id: entityId.value,
      entity_name: parqueNome,
      tempo_maximo_minutos: tempoAlertaMinutos.value,
      ativo: alertaAutomaticoAtivo.value,
    }
    
    let response
    if (alertaAtual.value) {
      // Atualizar alerta existente
      response = await api.put(`/alertas/${alertaAtual.value.id}`, payload)
    } else {
      // Criar novo alerta
      response = await api.post('/alertas', payload)
    }
    
    if (response.data.success) {
      alertaAtual.value = response.data.data
      $q.notify({
        type: 'positive',
        message: alertaAutomaticoAtivo.value 
          ? 'Configuração de alertas automáticos salva com sucesso!' 
          : 'Configuração salva. Ative os alertas automáticos para receber notificações.',
        position: 'top',
      })
      showAlertasModal.value = false
    } else {
      throw new Error(response.data.message || 'Erro ao salvar configuração')
    }
  } catch (error) {
    console.error('Erro ao salvar alerta:', error)
    $q.notify({
      type: 'negative',
      message: error.response?.data?.message || error.message || 'Erro ao salvar configuração de alerta',
      position: 'top',
    })
  } finally {
    salvandoAlerta.value = false
  }
}

// Iniciar atualização em tempo real dos contadores
const startQueueCountPolling = () => {
  // Limpar intervalo anterior se existir
  if (queueCountInterval) {
    clearInterval(queueCountInterval)
  }
  
  // Atualizar contadores a cada 5 segundos
  queueCountInterval = setInterval(() => {
    if (liveData.value && liveData.value.length > 0) {
      loadQueueUserCounts().catch(err => {
        console.error('Erro ao atualizar contadores em tempo real:', err)
      })
    }
  }, 5000) // 5 segundos
}

// Parar atualização em tempo real
const stopQueueCountPolling = () => {
  if (queueCountInterval) {
    clearInterval(queueCountInterval)
    queueCountInterval = null
  }
}

onMounted(async () => {
  // Aguardar um pouco para garantir que a autenticação foi restaurada (se houver token)
  const savedToken = localStorage.getItem('auth_token')
  if (savedToken && !authStore.isAuthenticated) {
    // Se há token mas não está autenticado, tentar restaurar
    await authStore.fetchUser()
  }
  
  await loadTempos()
  
  // Iniciar atualização em tempo real dos contadores
  startQueueCountPolling()
  
  // Verificar se voltou do login
  if (route.query.redirect && authStore.isAuthenticated && pendingAction.value) {
    pendingAction.value()
    pendingAction.value = null
  }
})

onUnmounted(() => {
  // Limpar intervalo quando o componente for desmontado
  stopQueueCountPolling()
})
</script>

<style scoped>
.q-card {
  transition: transform 0.2s, box-shadow 0.2s;
}

.q-card:hover {
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
}

.floating-card {
  box-shadow: 0 4px 20px rgba(0, 0, 0, 0.12), 0 2px 8px rgba(0, 0, 0, 0.08);
  border-radius: 12px;
  background: white;
  position: relative;
  z-index: 10;
}

.floating-card:hover {
  box-shadow: 0 8px 30px rgba(0, 0, 0, 0.15), 0 4px 12px rgba(0, 0, 0, 0.1);
  transform: translateY(-4px);
}

.sticky-card {
  position: sticky;
  top: 0;
  z-index: 100;
  transition: box-shadow 0.3s ease;
}

.sticky-card:hover {
  transform: none;
}

.operacao-filter-card {
  transition: all 0.2s;
  min-width: 100px;
}

.operacao-filter-card:hover {
  transform: translateY(-2px);
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
}

.operacao-selected {
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  border-color: #667eea;
}

.planejamento-option-card {
  transition: all 0.3s ease;
}

.planejamento-option-card:hover {
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
}

.resumo-card {
  transition: all 0.2s ease;
  height: 100%;
}

.resumo-card:hover {
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
}
</style>
