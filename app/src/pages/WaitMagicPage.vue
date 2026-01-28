<template>
  <q-page class="q-pa-md">
    <div class="row q-mb-md items-center justify-between">
      <div class="col-auto">
        <div class="text-h5">WaitMagic Engine</div>
        <div class="text-caption text-grey-7">Busque e melhore horários de Lightning Lane automaticamente</div>
      </div>
      <div class="col-auto row q-gutter-sm">
        <q-btn
          color="primary"
          icon="add"
          label="Nova Sessão"
          @click="router.push('/dashboard/waitmagic/sessions/create')"
          unelevated
        />
      </div>
    </div>

    <!-- Loading -->
    <div v-if="loading" class="text-center q-pa-xl">
      <q-spinner color="primary" size="3em" />
      <div class="text-body2 text-grey-7 q-mt-md">Carregando sessões...</div>
    </div>

    <!-- Error -->
    <div v-else-if="error" class="text-negative q-pa-md">
      <q-banner rounded class="bg-negative text-white">
        <template v-slot:avatar>
          <q-icon name="error" />
        </template>
        {{ error }}
        <template v-slot:action>
          <q-btn flat label="Tentar novamente" @click="loadSessions" />
        </template>
      </q-banner>
    </div>

    <!-- Lista de Sessões -->
    <div v-else-if="sessions.length > 0" class="row q-col-gutter-md">
      <div
        v-for="session in sessions"
        :key="session.id"
        class="col-12 col-md-6 col-lg-4"
      >
        <q-card class="cursor-pointer" @click="viewSession(session.id)">
          <q-card-section>
            <div class="row items-center justify-between q-mb-sm">
              <div class="text-h6 text-primary">{{ session.park_name }}</div>
              <q-badge
                :color="getStatusColor(session.status)"
                :label="session.status"
              />
            </div>
            <div class="text-caption text-grey-7 q-mb-xs">
              <q-icon name="event" size="14px" class="q-mr-xs" />
              {{ formatDate(session.visit_date) }}
            </div>
            <div class="text-caption text-grey-7 q-mb-xs">
              <q-icon name="settings" size="14px" class="q-mr-xs" />
              Modo: {{ session.mode === 'BOOK_ONCE' ? 'Reservar Uma Vez' : 'Modificar até Parar' }}
            </div>
            <div class="text-caption text-grey-7">
              <q-icon name="rule" size="14px" class="q-mr-xs" />
              {{ session.rules?.length || 0 }} {{ session.rules?.length === 1 ? 'regra' : 'regras' }}
            </div>
          </q-card-section>
          <q-card-actions align="right">
            <q-btn flat dense icon="visibility" label="Ver Detalhes" />
          </q-card-actions>
        </q-card>
      </div>
    </div>

    <!-- Empty State -->
    <div v-else class="text-center q-pa-xl">
      <q-icon name="bolt" size="64px" color="grey-5" />
      <div class="text-h6 text-grey-7 q-mt-md">Nenhuma sessão encontrada</div>
      <div class="text-body2 text-grey-6 q-mt-sm">
        Crie uma nova sessão para começar a buscar horários de Lightning Lane
      </div>
      <q-btn
        color="primary"
        icon="add"
        label="Nova Sessão"
        @click="router.push('/dashboard/waitmagic/sessions/create')"
        class="q-mt-md"
        unelevated
      />
    </div>
  </q-page>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useQuasar } from 'quasar'
import { api } from 'boot/axios'

const router = useRouter()
const $q = useQuasar()

const sessions = ref([])
const loading = ref(true)
const error = ref(null)

const loadSessions = async () => {
  loading.value = true
  error.value = null

  try {
    const response = await api.get('/waitmagic/sessions')
    if (response.data.success) {
      sessions.value = response.data.data || []
    } else {
      error.value = response.data.message || 'Erro ao carregar sessões'
    }
  } catch (err) {
    console.error('Erro ao carregar sessões:', err)
    error.value = err.response?.data?.message || 'Erro ao carregar sessões. Tente novamente.'
    $q.notify({
      type: 'negative',
      message: error.value,
      timeout: 5000,
    })
  } finally {
    loading.value = false
  }
}

const viewSession = (id) => {
  router.push(`/dashboard/waitmagic/sessions/${id}`)
}

const getStatusColor = (status) => {
  const colorMap = {
    RUNNING: 'positive',
    PAUSED: 'warning',
    STOPPED: 'grey',
    FINISHED: 'info',
    ERROR: 'negative',
  }
  return colorMap[status] || 'grey'
}

const formatDate = (date) => {
  return new Date(date).toLocaleDateString('pt-BR')
}

onMounted(() => {
  loadSessions()
})
</script>
