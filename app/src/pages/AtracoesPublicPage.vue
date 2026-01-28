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
                @click="router.push('/destinos')"
                class="q-mr-sm"
              />
              <div>
                <div class="text-h5 text-weight-bold text-primary">
                  {{ destinoNome || 'Atrações' }}
                </div>
                <div class="text-caption text-grey-7">
                  Parques e atrações disponíveis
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

        <!-- Filtros -->
        <q-card class="q-mb-md">
          <q-card-section>
            <div class="row q-gutter-md items-end">
              <div class="col-12 col-sm-6">
                <q-input
                  v-model="search"
                  placeholder="Buscar atrações..."
                  outlined
                  dense
                  clearable
                  @keyup.enter="filterAtracoes"
                  @update:model-value="filterAtracoes"
                  @clear="filterAtracoes"
                >
                  <template v-slot:prepend>
                    <q-icon name="search" />
                  </template>
                </q-input>
              </div>
              <div class="col-12 col-sm-6" v-if="search || filterTipos.length > 0">
                <q-btn
                  flat
                  dense
                  label="Limpar Filtros"
                  color="primary"
                  icon="clear_all"
                  @click="limparFiltros"
                  class="full-width"
                />
              </div>
            </div>
            
            <!-- Cards de Seleção de Tipo -->
            <div class="q-mt-md">
              <div class="text-subtitle2 q-mb-sm text-grey-7">
                <q-icon name="filter_alt" size="sm" class="q-mr-xs" />
                Filtrar por Tipo:
              </div>
              <div class="row q-gutter-sm">
                <div
                  v-for="tipo in tipoOptions"
                  :key="tipo.value"
                  class="col-auto"
                >
                  <q-card
                    :class="[
                      'tipo-filter-card',
                      'cursor-pointer',
                      filterTipos.includes(tipo.value) ? 'tipo-selected' : ''
                    ]"
                    @click="toggleTipoFilter(tipo.value)"
                    flat
                    bordered
                  >
                    <q-card-section class="q-pa-sm">
                      <div class="row items-center no-wrap">
                        <q-icon
                          :name="getTipoIcon(tipo.value)"
                          :color="filterTipos.includes(tipo.value) ? 'white' : getTipoColor(tipo.value)"
                          size="sm"
                          class="q-mr-xs"
                        />
                        <span
                          :class="[
                            'text-caption',
                            filterTipos.includes(tipo.value) ? 'text-white' : 'text-grey-8'
                          ]"
                        >
                          {{ tipo.label }}
                        </span>
                      </div>
                    </q-card-section>
                  </q-card>
                </div>
              </div>
            </div>
            
            <div v-if="!loading && !error && atracoes.length > 0" class="row q-mt-sm">
              <div class="col-12">
                <div class="text-caption text-grey-7">
                  Total: <strong>{{ atracoes.length }}</strong> atrações
                  <template v-if="atracoesFiltradas.length !== atracoes.length">
                    | Exibindo: <strong>{{ atracoesFiltradas.length }}</strong>
                  </template>
                </div>
              </div>
            </div>
          </q-card-section>
        </q-card>

        <!-- Loading -->
        <div v-if="loading" class="text-center q-pa-xl">
          <q-spinner color="primary" size="3em" />
          <div class="text-body2 text-grey-7 q-mt-md">Carregando atrações...</div>
        </div>

        <!-- Error -->
        <div v-else-if="error" class="text-negative q-pa-md">
          <q-banner rounded class="bg-negative text-white">
            <template v-slot:avatar>
              <q-icon name="error" />
            </template>
            {{ error }}
            <template v-slot:action>
              <q-btn flat label="Tentar novamente" @click="loadAtracoes" />
              <q-btn flat label="Voltar" @click="router.push('/destinos')" />
            </template>
          </q-banner>
        </div>

        <!-- Grid de Atrações -->
        <div v-else class="row q-col-gutter-md">
          <div
            v-for="atracao in atracoesFiltradas"
            :key="atracao.id"
            class="col-12 col-sm-6 col-md-4 col-lg-3"
          >
            <q-card
              class="atracao-card"
              bordered
            >
              <q-card-section>
                <div class="row items-center justify-between q-mb-sm">
                  <div
                    class="text-h6 text-primary cursor-pointer"
                    @click="viewAtracao(atracao)"
                  >
                    <q-icon
                      :name="getTipoIcon(atracao.entityType)"
                      :color="getTipoColor(atracao.entityType)"
                      size="md"
                      class="q-mr-sm"
                    />
                    {{ atracao.name }}
                  </div>
                  <q-btn
                    v-if="authStore.isAuthenticated"
                    flat
                    dense
                    round
                    :icon="isFavorite(atracao.id) ? 'favorite' : 'favorite_border'"
                    :color="isFavorite(atracao.id) ? 'red' : 'grey-6'"
                    size="sm"
                    @click.stop="toggleFavorite(atracao)"
                  >
                    <q-tooltip>{{ isFavorite(atracao.id) ? 'Remover dos favoritos' : 'Adicionar aos favoritos' }}</q-tooltip>
                  </q-btn>
                </div>
                <div v-if="atracao.entityType" class="q-mb-sm">
                  <q-badge
                    :color="getTipoColor(atracao.entityType)"
                    :label="formatTipo(atracao.entityType)"
                  />
                </div>
                <div v-if="atracao.shortName && atracao.shortName !== atracao.name" class="text-caption text-grey-6 q-mb-sm">
                  {{ atracao.shortName }}
                </div>
                <div v-if="atracao.timezone" class="text-body2 text-grey-7 q-mt-sm">
                  <div class="q-mb-xs">
                    <q-icon name="schedule" size="14px" class="q-mr-xs" />
                    <strong>Horário do Parque:</strong> {{ getParqueTime(atracao.timezone) }}
                  </div>
                  <div>
                    <q-icon name="access_time" size="14px" class="q-mr-xs" />
                    <strong>Meu Horário:</strong> {{ getUserTime() }}
                  </div>
                  <div class="text-caption text-grey-6 q-mt-xs">
                    {{ atracao.timezone }}
                  </div>
                </div>
              </q-card-section>
            </q-card>
          </div>
        </div>

        <!-- Empty State -->
        <div v-if="!loading && !error && atracoesFiltradas.length === 0" class="text-center q-pa-xl">
          <q-icon name="attractions" size="64px" color="grey-5" />
          <div class="text-h6 text-grey-7 q-mt-md">Nenhuma atração encontrada</div>
          <div class="text-body2 text-grey-6 q-mt-sm">
            <template v-if="search || filterTipos.length > 0">
              Tente buscar com outros termos ou limpar os filtros.
              <div class="q-mt-sm">
                <q-btn
                  flat
                  dense
                  label="Limpar filtros"
                  color="primary"
                  @click="limparFiltros"
                />
              </div>
            </template>
            <template v-else>
              Nenhuma atração disponível para este destino.
              <div class="q-mt-sm text-caption">
                Total de atrações carregadas: {{ atracoes.length }}
              </div>
            </template>
          </div>
        </div>
      </q-page>
    </q-page-container>
  </q-layout>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted, onActivated, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useQuasar } from 'quasar'
import { useAuthStore } from 'stores/auth-store'
import { api } from 'boot/axios'

const route = useRoute()
const router = useRouter()
const $q = useQuasar()
const authStore = useAuthStore()

const entityId = computed(() => route.params.id)

const atracoes = ref([])
const atracoesFiltradas = ref([])
const loading = ref(true)
const error = ref(null)
const search = ref('')
const filterTipos = ref(['PARK']) // Array para seleção múltipla, iniciando com PARK
const destinoNome = ref('')
const favorites = ref([])
const loadingFavorites = ref(false)
const userTimezone = ref(null)
const currentTime = ref(new Date())

const tipoOptions = [
  { label: 'Parque', value: 'PARK' },
  { label: 'Atração', value: 'ATTRACTION' },
  { label: 'Restaurante', value: 'RESTAURANT' },
  { label: 'Hotel', value: 'HOTEL' },
  { label: 'Show', value: 'SHOW' },
  { label: 'Área', value: 'AREA' },
]

const loadAtracoes = async () => {
  if (!entityId.value) {
    error.value = 'ID do destino não fornecido'
    loading.value = false
    return
  }

  loading.value = true
  error.value = null

  try {
    // Buscar informações do destino primeiro para obter o nome
    const destinoResponse = await fetch(
      `https://api.themeparks.wiki/v1/entity/${entityId.value}`,
      {
        headers: {
          'Accept': 'application/json',
        },
      }
    )

    if (destinoResponse.ok) {
      const destinoData = await destinoResponse.json()
      destinoNome.value = destinoData.name || 'Atrações'
    }

    // Buscar as atrações (children)
    const response = await fetch(
      `https://api.themeparks.wiki/v1/entity/${entityId.value}/children`,
      {
        headers: {
          'Accept': 'application/json',
        },
      }
    )

    if (!response.ok) {
      throw new Error(`Erro ao buscar atrações: ${response.statusText}`)
    }

    const data = await response.json()
    console.log('=== RESPOSTA DA API ===')
    console.log('Tipo de dados:', typeof data)
    console.log('É array?', Array.isArray(data))
    console.log('Dados recebidos:', data)
    
    // Verificar se os dados estão em uma propriedade específica
    if (Array.isArray(data)) {
      atracoes.value = data
    } else if (data && Array.isArray(data.children)) {
      // Se vier em um objeto com propriedade children
      atracoes.value = data.children
    } else if (data && Array.isArray(data.data)) {
      // Se vier em um objeto com propriedade data
      atracoes.value = data.data
    } else if (data && typeof data === 'object') {
      // Se for um objeto, tentar converter para array
      atracoes.value = Object.values(data)
    } else {
      atracoes.value = []
    }
    
    console.log('Atrações processadas:', atracoes.value.length)
    console.log('Primeiras atrações:', atracoes.value.slice(0, 3))
    
    // Aplicar filtros após carregar
    filterAtracoes()
  } catch (err) {
    console.error('Erro ao carregar atrações:', err)
    error.value = err.message || 'Erro ao carregar atrações. Tente novamente.'
    
    $q.notify({
      type: 'negative',
      message: error.value,
      timeout: 5000,
    })
  } finally {
    loading.value = false
  }
}

const filterAtracoes = () => {
  let filtered = [...atracoes.value]

  console.log('=== FILTRANDO ATRAÇÕES ===')
  console.log('Total de atrações antes do filtro:', filtered.length)
  console.log('Busca:', search.value)
  console.log('Filtro tipos:', filterTipos.value)

  // Filtro por busca
  if (search.value && search.value.trim()) {
    const searchLower = search.value.toLowerCase().trim()
    filtered = filtered.filter((atracao) =>
      atracao.name?.toLowerCase().includes(searchLower) ||
      atracao.shortName?.toLowerCase().includes(searchLower) ||
      atracao.entityType?.toLowerCase().includes(searchLower)
    )
    console.log('Após filtro de busca:', filtered.length)
  }

  // Filtro por tipo (múltipla seleção)
  if (filterTipos.value && filterTipos.value.length > 0) {
    filtered = filtered.filter((atracao) => filterTipos.value.includes(atracao.entityType))
    console.log('Após filtro de tipo:', filtered.length)
  }

  console.log('Total de atrações após filtros:', filtered.length)
  console.log('Atrações filtradas:', filtered.slice(0, 3))

  atracoesFiltradas.value = filtered
}

const toggleTipoFilter = (tipoValue) => {
  const index = filterTipos.value.indexOf(tipoValue)
  if (index > -1) {
    // Se já está selecionado, remove
    filterTipos.value.splice(index, 1)
  } else {
    // Se não está selecionado, adiciona
    filterTipos.value.push(tipoValue)
  }
  filterAtracoes()
}

const limparFiltros = () => {
  search.value = ''
  filterTipos.value = ['PARK'] // Voltar para o padrão (Parque)
  filterAtracoes()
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

// Função para obter o horário do parque no timezone do parque
const getParqueTime = (timezone) => {
  if (!timezone) return 'N/A'
  
  try {
    // Usar currentTime.value para garantir reatividade
    const now = currentTime.value || new Date()
    const formatter = new Intl.DateTimeFormat('pt-BR', {
      timeZone: timezone,
      hour: '2-digit',
      minute: '2-digit',
      second: '2-digit',
      day: '2-digit',
      month: '2-digit',
      year: 'numeric',
    })
    return formatter.format(now)
  } catch (error) {
    console.error('Erro ao formatar horário do parque:', error)
    return 'N/A'
  }
}

// Função para obter o horário do usuário
const getUserTime = () => {
  try {
    // Usar currentTime.value para garantir reatividade
    const now = currentTime.value || new Date()
    const formatter = new Intl.DateTimeFormat('pt-BR', {
      timeZone: userTimezone.value || undefined,
      hour: '2-digit',
      minute: '2-digit',
      second: '2-digit',
      day: '2-digit',
      month: '2-digit',
      year: 'numeric',
    })
    return formatter.format(now)
  } catch (error) {
    console.error('Erro ao formatar horário do usuário:', error)
    return 'N/A'
  }
}

// Detectar timezone do usuário
const detectUserTimezone = () => {
  try {
    userTimezone.value = Intl.DateTimeFormat().resolvedOptions().timeZone
  } catch (error) {
    console.error('Erro ao detectar timezone do usuário:', error)
    userTimezone.value = null
  }
}

// Atualizar horários a cada segundo
let timeInterval = null
const startTimeUpdates = () => {
  if (timeInterval) clearInterval(timeInterval)
  timeInterval = setInterval(() => {
    currentTime.value = new Date()
  }, 1000)
}

const stopTimeUpdates = () => {
  if (timeInterval) {
    clearInterval(timeInterval)
    timeInterval = null
  }
}

const viewAtracao = (atracao) => {
  // Navegar para a página de tempos ao vivo da atração
  if (atracao.id) {
    router.push(`/tempos/${atracao.id}`)
  } else {
    $q.notify({
      type: 'negative',
      message: 'ID da atração não disponível',
      position: 'top',
    })
  }
}

const loadFavorites = async () => {
  if (!authStore.isAuthenticated) return

  loadingFavorites.value = true
  try {
    const response = await api.get('/favorites')
    if (response.data.success) {
      favorites.value = response.data.data.data || []
    }
  } catch (err) {
    console.error('Erro ao carregar favoritos:', err)
  } finally {
    loadingFavorites.value = false
  }
}

const isFavorite = (entityId) => {
  return favorites.value.some((fav) => fav.entity_id === entityId)
}

const toggleFavorite = async (atracao) => {
  if (!authStore.isAuthenticated) {
    $q.notify({
      type: 'warning',
      message: 'Faça login para adicionar favoritos',
      position: 'top',
    })
    router.push('/login')
    return
  }

  try {
    const isFav = isFavorite(atracao.id)

    if (isFav) {
      // Remover favorito
      const favorite = favorites.value.find((fav) => fav.entity_id === atracao.id)
      if (favorite) {
        await api.delete(`/favorites/${favorite.id}`)
      } else {
        await api.delete('/favorites/by-entity', {
          params: { entity_id: atracao.id },
        })
      }
      favorites.value = favorites.value.filter((fav) => fav.entity_id !== atracao.id)
      $q.notify({
        type: 'positive',
        message: 'Removido dos favoritos',
        position: 'top',
      })
    } else {
      // Adicionar favorito
      const response = await api.post('/favorites', {
        entity_id: atracao.id,
        entity_type: atracao.entityType || 'ATTRACTION',
        entity_name: atracao.name,
        entity_slug: atracao.shortName || atracao.slug,
        metadata: atracao,
      })
      if (response.data.success) {
        favorites.value.push(response.data.data)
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
  }
}

// Watcher para recarregar quando o entityId mudar (navegação)
watch(entityId, (newId, oldId) => {
  if (newId && newId !== oldId) {
    // Resetar filtros para padrão quando mudar de destino
    filterTipos.value = ['PARK']
    search.value = ''
    atracoes.value = []
    atracoesFiltradas.value = []
    loadAtracoes()
  }
}, { immediate: false })

// Watcher para garantir que o filtro seja aplicado quando os dados ou filtros mudarem
watch([() => atracoes.value.length, filterTipos, search], () => {
  if (atracoes.value.length > 0) {
    filterAtracoes()
  }
}, { deep: true })

const initializePage = () => {
  detectUserTimezone()
  startTimeUpdates()
  // Garantir que o filtro padrão está aplicado
  if (filterTipos.value.length === 0) {
    filterTipos.value = ['PARK']
  }
  loadAtracoes()
  if (authStore.isAuthenticated) {
    loadFavorites()
  }
}

onMounted(() => {
  initializePage()
})

// Quando a página for reativada (voltar do navegador)
onActivated(() => {
  // Garantir que o filtro padrão está aplicado
  if (filterTipos.value.length === 0) {
    filterTipos.value = ['PARK']
  }
  
  // Se não há dados, recarregar
  if (atracoes.value.length === 0) {
    loadAtracoes()
  } else {
    // Se já tem dados, garantir que o filtro está aplicado
    filterAtracoes()
  }
})

// Limpar intervalo quando o componente for desmontado
onUnmounted(() => {
  stopTimeUpdates()
})
</script>

<style scoped>
.atracao-card {
  transition: transform 0.2s, box-shadow 0.2s;
}

.atracao-card:hover {
  transform: translateY(-5px);
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
}

.tipo-filter-card {
  transition: all 0.2s;
  min-width: 100px;
}

.tipo-filter-card:hover {
  transform: translateY(-2px);
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
}

.tipo-selected {
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  border-color: #667eea;
}
</style>
