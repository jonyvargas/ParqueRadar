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
              <div>
                <div class="text-h5 text-weight-bold text-primary">
                  Meus Favoritos
                </div>
                <div class="text-caption text-grey-7">
                  Seus destinos e atrações favoritos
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

        <!-- Mensagem de não autenticado -->
        <div v-if="!authStore.isAuthenticated" class="text-center q-pa-xl">
          <q-icon name="favorite_border" size="64px" color="grey-5" />
          <div class="text-h6 text-grey-7 q-mt-md">Faça login para ver seus favoritos</div>
          <div class="text-body2 text-grey-6 q-mt-sm q-mb-md">
            Você precisa estar logado para adicionar e visualizar favoritos
          </div>
          <q-btn
            to="/login"
            color="primary"
            label="Fazer Login"
            icon="login"
            unelevated
            size="md"
            rounded
          />
        </div>

        <!-- Filtros -->
        <div v-else>
          <q-card class="q-mb-md">
            <q-card-section>
              <div class="row q-gutter-md items-end">
                <div class="col-12 col-sm-6">
                  <q-input
                    v-model="search"
                    placeholder="Buscar favoritos..."
                    outlined
                    dense
                    clearable
                    @keyup.enter="loadFavorites"
                    @update:model-value="loadFavorites"
                    @clear="loadFavorites"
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
              
              <div v-if="!loading && !error && favorites.length > 0" class="row q-mt-sm">
                <div class="col-12">
                  <div class="text-caption text-grey-7">
                    Total: <strong>{{ favorites.length }}</strong> favoritos
                    <template v-if="favoritesFiltradas.length !== favorites.length">
                      | Exibindo: <strong>{{ favoritesFiltradas.length }}</strong>
                    </template>
                  </div>
                </div>
              </div>
            </q-card-section>
          </q-card>

          <!-- Loading -->
          <div v-if="loading" class="text-center q-pa-xl">
            <q-spinner color="primary" size="3em" />
            <div class="text-body2 text-grey-7 q-mt-md">Carregando favoritos...</div>
          </div>

          <!-- Error -->
          <div v-else-if="error" class="text-negative q-pa-md">
            <q-banner rounded class="bg-negative text-white">
              <template v-slot:avatar>
                <q-icon name="error" />
              </template>
              {{ error }}
              <template v-slot:action>
                <q-btn flat label="Tentar novamente" @click="loadFavorites" />
              </template>
            </q-banner>
          </div>

          <!-- Grid de Favoritos -->
          <div v-else-if="favorites.length > 0" class="row q-col-gutter-md">
            <div
              v-for="favorite in favoritesFiltradas"
              :key="favorite.id"
              class="col-12 col-sm-6 col-md-4 col-lg-3"
            >
              <q-card
                class="favorite-card"
                bordered
              >
                <q-card-section>
                  <div class="row items-center justify-between q-mb-sm">
                    <div
                      class="text-h6 text-primary cursor-pointer"
                      @click="navigateToFavorite(favorite)"
                    >
                      <q-icon
                        :name="getTipoIcon(favorite.entity_type)"
                        :color="getTipoColor(favorite.entity_type)"
                        size="md"
                        class="q-mr-sm"
                      />
                      {{ favorite.entity_name }}
                    </div>
                    <q-btn
                      flat
                      dense
                      round
                      icon="favorite"
                      color="red"
                      size="sm"
                      @click="removeFavorite(favorite)"
                    >
                      <q-tooltip>Remover dos favoritos</q-tooltip>
                    </q-btn>
                  </div>
                  <div v-if="favorite.entity_type" class="q-mb-sm">
                    <q-badge
                      :color="getTipoColor(favorite.entity_type)"
                      :label="formatTipo(favorite.entity_type)"
                    />
                  </div>
                  <div v-if="favorite.entity_slug" class="text-caption text-grey-6 q-mb-sm">
                    {{ favorite.entity_slug }}
                  </div>
                  <div class="text-caption text-grey-7">
                    Adicionado em {{ formatDate(favorite.created_at) }}
                  </div>
                </q-card-section>
              </q-card>
            </div>
          </div>

          <!-- Empty State -->
          <div v-else-if="!loading && !error" class="text-center q-pa-xl">
            <q-icon name="favorite_border" size="64px" color="grey-5" />
            <div class="text-h6 text-grey-7 q-mt-md">Nenhum favorito encontrado</div>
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
                Você ainda não adicionou nenhum favorito. Explore os destinos e marque seus favoritos!
              </template>
            </div>
          </div>
        </div>
      </q-page>
    </q-page-container>
  </q-layout>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useQuasar } from 'quasar'
import { useAuthStore } from 'stores/auth-store'
import { api } from 'boot/axios'

const router = useRouter()
const $q = useQuasar()
const authStore = useAuthStore()

const favorites = ref([])
const favoritesFiltradas = ref([])
const loading = ref(false)
const error = ref(null)
const search = ref('')
const filterTipos = ref([]) // Array para seleção múltipla

const tipoOptions = [
  { label: 'Destino', value: 'DESTINATION' },
  { label: 'Parque', value: 'PARK' },
  { label: 'Atração', value: 'ATTRACTION' },
  { label: 'Restaurante', value: 'RESTAURANT' },
  { label: 'Hotel', value: 'HOTEL' },
  { label: 'Show', value: 'SHOW' },
  { label: 'Área', value: 'AREA' },
]

const loadFavorites = async () => {
  if (!authStore.isAuthenticated) return

  loading.value = true
  error.value = null

  try {
    const params = {}
    if (search.value) {
      params.search = search.value
    }

    const response = await api.get('/favorites', { params })

    if (response.data.success) {
      favorites.value = response.data.data.data || []
      filterFavorites()
    } else {
      error.value = response.data.message || 'Erro ao carregar favoritos'
    }
  } catch (err) {
    console.error('Erro ao carregar favoritos:', err)
    error.value = err.response?.data?.message || 'Erro ao carregar favoritos. Tente novamente.'
  } finally {
    loading.value = false
  }
}

const filterFavorites = () => {
  let filtered = [...favorites.value]

  // Filtro por busca
  if (search.value && search.value.trim()) {
    const searchLower = search.value.toLowerCase().trim()
    filtered = filtered.filter((favorite) =>
      favorite.entity_name?.toLowerCase().includes(searchLower) ||
      favorite.entity_slug?.toLowerCase().includes(searchLower) ||
      favorite.entity_type?.toLowerCase().includes(searchLower)
    )
  }

  // Filtro por tipo (múltipla seleção)
  if (filterTipos.value && filterTipos.value.length > 0) {
    filtered = filtered.filter((favorite) => filterTipos.value.includes(favorite.entity_type))
  }

  favoritesFiltradas.value = filtered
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
  filterFavorites()
}

const limparFiltros = () => {
  search.value = ''
  filterTipos.value = []
  filterFavorites()
}

const removeFavorite = async (favorite) => {
  $q.dialog({
    title: 'Confirmar',
    message: `Deseja remover "${favorite.entity_name}" dos favoritos?`,
    cancel: true,
    persistent: true,
  }).onOk(async () => {
    try {
      await api.delete(`/favorites/${favorite.id}`)
      favorites.value = favorites.value.filter((fav) => fav.id !== favorite.id)
      filterFavorites()
      $q.notify({
        type: 'positive',
        message: 'Favorito removido com sucesso',
        position: 'top',
      })
    } catch (err) {
      console.error('Erro ao remover favorito:', err)
      $q.notify({
        type: 'negative',
        message: err.response?.data?.message || 'Erro ao remover favorito',
        position: 'top',
      })
    }
  })
}

const navigateToFavorite = (favorite) => {
  if (favorite.entity_type === 'DESTINATION') {
    router.push(`/atracoes/${favorite.entity_id}`)
  } else if (favorite.entity_type === 'ATTRACTION') {
    router.push(`/tempos/${favorite.entity_id}`)
  } else if (favorite.entity_type === 'PARK') {
    router.push(`/atracoes/${favorite.entity_id}`)
  } else {
    // Para outros tipos, pode redirecionar para destinos ou página específica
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

const formatDate = (dateString) => {
  if (!dateString) return '-'
  try {
    const date = new Date(dateString)
    return date.toLocaleDateString('pt-BR')
  } catch {
    return dateString
  }
}

onMounted(() => {
  if (authStore.isAuthenticated) {
    loadFavorites()
  } else {
    favoritesFiltradas.value = []
  }
})
</script>

<style scoped>
.favorite-card {
  transition: transform 0.2s, box-shadow 0.2s;
}

.favorite-card:hover {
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
