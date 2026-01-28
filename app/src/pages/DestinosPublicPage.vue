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
              <div class="text-h5 text-weight-bold text-primary">Destinos</div>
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
                  placeholder="Buscar destinos..."
                  outlined
                  dense
                  clearable
                  @keyup.enter="loadDestinos"
                  @update:model-value="filterDestinos"
                >
                  <template v-slot:prepend>
                    <q-icon name="search" />
                  </template>
                </q-input>
              </div>
              <div class="col-12 col-sm-6">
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
                  :label="`${distanceFromUser ? 'Ordenado por proximidade' : 'Localização ativa'}`"
                  @click="clearLocation"
                  outline
                  class="full-width"
                />
              </div>
            </div>
          </q-card-section>
        </q-card>

        <!-- Loading -->
        <div v-if="loading" class="text-center q-pa-xl">
          <q-spinner color="primary" size="3em" />
          <div class="text-body2 text-grey-7 q-mt-md">Carregando destinos...</div>
        </div>

        <!-- Error -->
        <div v-else-if="error" class="text-negative q-pa-md">
          <q-banner rounded class="bg-negative text-white">
            <template v-slot:avatar>
              <q-icon name="error" />
            </template>
            {{ error }}
            <template v-slot:action>
              <q-btn flat label="Tentar novamente" @click="loadDestinos" />
            </template>
          </q-banner>
        </div>

        <!-- Grid de Destinos -->
        <div v-else class="row q-col-gutter-md">
          <div
            v-for="destino in destinosFiltrados"
            :key="destino.id"
            class="col-12 col-sm-6 col-md-4 col-lg-3"
          >
            <q-card
              class="cursor-pointer destinos-card"
              bordered
            >
              <q-card-section>
                <div class="row items-center justify-between q-mb-sm">
                  <div class="text-h6 text-primary" @click="viewDestino(destino)">
                    <q-icon name="place" color="primary" size="md" class="q-mr-sm" />
                    {{ destino.name }}
                  </div>
                  <q-btn
                    v-if="authStore.isAuthenticated"
                    flat
                    dense
                    round
                    :icon="isFavorite(destino.id) ? 'favorite' : 'favorite_border'"
                    :color="isFavorite(destino.id) ? 'red' : 'grey-6'"
                    size="sm"
                    @click.stop="toggleFavorite(destino)"
                  >
                    <q-tooltip>{{ isFavorite(destino.id) ? 'Remover dos favoritos' : 'Adicionar aos favoritos' }}</q-tooltip>
                  </q-btn>
                </div>
                <div v-if="destino.slug" class="text-caption text-grey-6 q-mb-sm">
                  {{ destino.slug }}
                </div>
                <div v-if="destino.timezone" class="text-body2 text-grey-7">
                  <q-icon name="schedule" size="14px" class="q-mr-xs" />
                  {{ destino.timezone }}
                </div>
                <div v-if="destino.parks && destino.parks.length > 0" class="text-body2 text-grey-7 q-mt-sm">
                  <q-icon name="attractions" size="14px" class="q-mr-xs" />
                  {{ destino.parks.length }} {{ destino.parks.length === 1 ? 'parque' : 'parques' }}
                </div>
                <div v-if="destino.distance !== undefined && userLocation" class="text-body2 text-primary q-mt-sm">
                  <q-icon name="straighten" size="14px" class="q-mr-xs" />
                  <strong>{{ formatDistance(destino.distance) }}</strong>
                </div>
              </q-card-section>
            </q-card>
          </div>
        </div>

        <!-- Empty State -->
        <div v-if="!loading && !error && destinosFiltrados.length === 0" class="text-center q-pa-xl">
          <q-icon name="place" size="64px" color="grey-5" />
          <div class="text-h6 text-grey-7 q-mt-md">Nenhum destino encontrado</div>
          <div class="text-body2 text-grey-6 q-mt-sm">
            {{ search ? 'Tente buscar com outros termos' : 'Nenhum destino disponível no momento' }}
          </div>
        </div>
      </q-page>
    </q-page-container>
  </q-layout>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useQuasar } from 'quasar'
import { useAuthStore } from 'stores/auth-store'
import { useLocationStore } from 'stores/location-store'
import { api } from 'boot/axios'

const router = useRouter()
const $q = useQuasar()
const authStore = useAuthStore()
const locationStore = useLocationStore()

const destinos = ref([])
const destinosFiltrados = ref([])
const loading = ref(true)
const error = ref(null)
const errorDetails = ref(null)
const search = ref('')
const favorites = ref([])
const loadingFavorites = ref(false)
const requestingLocation = ref(false)
const distanceFromUser = ref(false)

// Usar localização do store
const userLocation = computed(() => locationStore.userLocation)

// Coordenadas conhecidas dos principais destinos (pode ser expandido)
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
  'hansa-park-resort': { lat: 54.4667, lng: 10.1833 },
  'walibibelgium': { lat: 50.6964, lng: 4.6903 },
  'walibiholland': { lat: 52.4400, lng: 5.7700 },
  'walibirhonealpes': { lat: 45.8333, lng: 4.9000 },
  'silverdollarcity': { lat: 36.6681, lng: -93.3386 },
  'dollywood': { lat: 35.7950, lng: -83.5300 },
  'futuroscope': { lat: 46.6667, lng: 0.3667 },
  'everlandresort': { lat: 37.2933, lng: 127.2028 },
  'chimelongguangzhou': { lat: 23.0000, lng: 113.0000 },
  'chimelongzhuhai': { lat: 22.0000, lng: 113.0000 },
  'warnerbrosmovieworld': { lat: -27.9083, lng: 153.3083 },
  'plopsaland-de-panne': { lat: 51.1000, lng: 2.5833 },
}

const loadDestinos = async () => {
  loading.value = true
  error.value = null
  errorDetails.value = null

  try {
    console.log('=== INÍCIO DO CARREGAMENTO DE DESTINOS ===')
    console.log('Localização atual:', window.location.href)
    console.log('Hostname:', window.location.hostname)
    console.log('API Base URL:', api.defaults.baseURL)
    console.log('Full URL:', api.defaults.baseURL + '/destinos-publicos')
    console.log('Cookies disponíveis:', document.cookie)
    
    const response = await api.get('/destinos-publicos')
    
    console.log('=== RESPOSTA RECEBIDA ===')
    console.log('Status:', response.status)
    console.log('Success:', response.data.success)
    console.log('Data length:', response.data.data?.length || 0)
    console.log('Message:', response.data.message)
    console.log('Headers:', response.headers)
    
    if (response.data.success) {
      destinos.value = response.data.data || []
      destinosFiltrados.value = destinos.value
      console.log('✅ Destinos carregados com sucesso:', destinos.value.length)
      
      // Se já temos localização do usuário, calcular distâncias
      if (userLocation.value) {
        calculateDistances()
      }
      
      if (search.value) {
        filterDestinos()
      }
    } else {
      error.value = response.data.message || 'Erro ao carregar destinos'
      console.error('❌ Erro na resposta:', response.data)
      if (response.data.debug) {
        console.error('Debug info:', response.data.debug)
        errorDetails.value = JSON.stringify(response.data.debug, null, 2)
      }
    }
  } catch (err) {
    console.error('=== ERRO DETALHADO ===')
    console.error('Mensagem:', err.message)
    console.error('Code:', err.code)
    console.error('Status:', err.response?.status)
    console.error('Status Text:', err.response?.statusText)
    console.error('Response Data:', err.response?.data)
    console.error('Config URL:', err.config?.url)
    console.error('Config BaseURL:', err.config?.baseURL)
    console.error('Full URL tentada:', err.config?.baseURL + err.config?.url)
    console.error('Headers da resposta:', err.response?.headers)
    
    let errorMessage = 'Erro ao carregar destinos. Tente novamente.'
    let details = null
    
    if (err.code === 'ERR_NETWORK') {
      errorMessage = 'Erro de rede. Verifique se a API está acessível em ' + (err.config?.baseURL + err.config?.url)
      details = `Não foi possível conectar ao servidor. Certifique-se de que o servidor Laravel está rodando na porta 8000 e acessível pelo IP ${window.location.hostname}:8000`
    } else if (err.response?.status === 0) {
      errorMessage = 'Erro de conexão. Verifique se o servidor está rodando.'
      details = `Tentando acessar: ${err.config?.baseURL + err.config?.url}`
    } else if (err.response?.data?.message) {
      errorMessage = err.response.data.message
      if (err.response.data.debug) {
        details = JSON.stringify(err.response.data.debug, null, 2)
      }
    } else if (err.message) {
      errorMessage = err.message
    }
    
    error.value = errorMessage
    errorDetails.value = details
    
    $q.notify({
      type: 'negative',
      message: error.value,
      timeout: 10000,
      multiLine: true,
      actions: [
        { label: 'Ver detalhes', handler: () => {
          console.log('Detalhes completos do erro:', err)
          alert('Verifique o console do navegador para mais detalhes')
        }},
      ],
    })
  } finally {
    loading.value = false
    console.log('=== FIM DO CARREGAMENTO ===')
  }
}

// Função para calcular distância usando fórmula de Haversine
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

// Obter coordenadas de um destino
const getDestinationCoordinates = (destino) => {
  // Primeiro, tentar coordenadas conhecidas
  if (destino.slug && knownCoordinates[destino.slug.toLowerCase()]) {
    return knownCoordinates[destino.slug.toLowerCase()]
  }
  
  // Se o destino tiver coordenadas na resposta da API
  if (destino.location?.latitude && destino.location?.longitude) {
    return {
      lat: destino.location.latitude,
      lng: destino.location.longitude
    }
  }
  
  // Tentar buscar coordenadas do primeiro parque se disponível
  if (destino.parks && destino.parks.length > 0) {
    const firstPark = destino.parks[0]
    if (firstPark.location?.latitude && firstPark.location?.longitude) {
      return {
        lat: firstPark.location.latitude,
        lng: firstPark.location.longitude
      }
    }
  }
  
  return null
}

// Formatar distância para exibição
const formatDistance = (distance) => {
  if (distance < 1) {
    return `${Math.round(distance * 1000)} m`
  } else if (distance < 100) {
    return `${distance.toFixed(1)} km`
  } else {
    return `${Math.round(distance)} km`
  }
}

// Solicitar localização do usuário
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
      
      // Salvar localização no store (que salva em sessão)
      locationStore.setLocation(location)
      
      requestingLocation.value = false
      calculateDistances()
      $q.notify({
        type: 'positive',
        message: 'Localização obtida e salva! Ordenando destinos por proximidade...',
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

// Limpar localização
const clearLocation = () => {
  // Limpar do store (que remove da sessão)
  locationStore.clearLocation()
  distanceFromUser.value = false
  // Remover distâncias dos destinos
  destinos.value.forEach(destino => {
    delete destino.distance
  })
  destinosFiltrados.value = [...destinos.value]
  filterDestinos()
  $q.notify({
    type: 'info',
    message: 'Localização removida',
    position: 'top',
  })
}

// Calcular distâncias e ordenar
const calculateDistances = () => {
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

  // Ordenar por distância (mais próximos primeiro)
  destinos.value.sort((a, b) => {
    if (a.distance === undefined && b.distance === undefined) return 0
    if (a.distance === undefined) return 1
    if (b.distance === undefined) return -1
    return a.distance - b.distance
  })

  distanceFromUser.value = true
  destinosFiltrados.value = [...destinos.value]
  if (search.value) {
    filterDestinos()
  }
}

const filterDestinos = () => {
  if (!search.value) {
    destinosFiltrados.value = [...destinos.value]
    return
  }

  const searchLower = search.value.toLowerCase()
  destinosFiltrados.value = destinos.value.filter((destino) =>
    destino.name?.toLowerCase().includes(searchLower) ||
    destino.slug?.toLowerCase().includes(searchLower) ||
    destino.timezone?.toLowerCase().includes(searchLower)
  )
}

const viewDestino = (destino) => {
  // Navegar para a página de atrações do destino
  if (destino.id) {
    router.push(`/atracoes/${destino.id}`)
  } else {
    $q.notify({
      type: 'negative',
      message: 'ID do destino não disponível',
      position: 'top',
    })
  }
}

const loadFavorites = async () => {
  if (!authStore.isAuthenticated) return

  loadingFavorites.value = true
  try {
    const response = await api.get('/favorites', {
      params: { entity_type: 'DESTINATION' },
    })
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

const toggleFavorite = async (destino) => {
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
    const isFav = isFavorite(destino.id)

    if (isFav) {
      // Remover favorito
      const favorite = favorites.value.find((fav) => fav.entity_id === destino.id)
      if (favorite) {
        await api.delete(`/favorites/${favorite.id}`)
      } else {
        await api.delete('/favorites/by-entity', {
          params: { entity_id: destino.id },
        })
      }
      favorites.value = favorites.value.filter((fav) => fav.entity_id !== destino.id)
      $q.notify({
        type: 'positive',
        message: 'Removido dos favoritos',
        position: 'top',
      })
    } else {
      // Adicionar favorito
      const response = await api.post('/favorites', {
        entity_id: destino.id,
        entity_type: 'DESTINATION',
        entity_name: destino.name,
        entity_slug: destino.slug,
        metadata: destino,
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

onMounted(() => {
  // Carregar localização salva da sessão
  locationStore.loadLocation()
  
  loadDestinos()
  if (authStore.isAuthenticated) {
    loadFavorites()
  }
  
  // Se já temos localização salva, calcular distâncias
  if (locationStore.hasLocation) {
    calculateDistances()
  }
})
</script>

<style scoped>
.destinos-card {
  transition: transform 0.2s, box-shadow 0.2s;
}

.destinos-card:hover {
  transform: translateY(-5px);
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
}
</style>
