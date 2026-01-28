<template>
  <q-page class="q-pa-md">
    <div class="row q-mb-md items-center justify-between">
      <div class="col-auto row items-center">
        <q-btn flat dense round icon="arrow_back" @click="goBack" class="q-mr-sm" />
        <div>
          <div class="text-h5">
            {{ isEdit ? 'Editar Destino' : 'Novo Destino' }}
          </div>
          <div class="text-caption text-grey-7">
            {{ isEdit ? 'Edite as informações do destino' : 'Preencha os dados do novo destino' }}
          </div>
        </div>
      </div>
      <div v-if="isEdit" class="col-auto">
        <q-btn
          color="info"
          icon="sync"
          label="Atualizar da API"
          @click="refreshFromApi"
          outline
          :loading="destinoStore.loading"
        />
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
        <q-tab name="informacoes" label="Informações" icon="info" />
        <q-tab
          v-if="isEdit"
          name="parques"
          label="Parques / Atrações"
          icon="attractions"
        />
      </q-tabs>

      <q-separator />

      <q-tab-panels v-model="tab" animated>
        <!-- Aba de Informações -->
        <q-tab-panel name="informacoes">
          <q-form @submit="onSubmit" class="q-gutter-md">
          <!-- Foto -->
          <div class="row q-gutter-md items-center">
            <div class="col-12 col-sm-4">
              <q-file
                v-model="photoFile"
                label="Foto"
                accept="image/*"
                outlined
                clearable
                @update:model-value="onPhotoChange"
              >
                <template v-slot:prepend>
                  <q-icon name="image" />
                </template>
              </q-file>
            </div>
            <div class="col-12 col-sm-4" v-if="form.photo || photoPreview">
              <q-avatar size="100px">
                <img :src="photoPreview || getPhotoUrl(form.photo)" />
              </q-avatar>
            </div>
          </div>

          <q-input
            v-model="form.destination_name"
            label="Nome do Destino *"
            :rules="[(val) => !!val || 'Nome é obrigatório']"
            outlined
            :loading="destinoStore.loading"
          >
            <template v-slot:prepend>
              <q-icon name="place" />
            </template>
          </q-input>

          <q-input
            v-model="form.destination_slug"
            label="Slug"
            hint="Versão amigável para URLs (opcional)"
            outlined
            :loading="destinoStore.loading"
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
            :loading="destinoStore.loading"
          >
            <template v-slot:prepend>
              <q-icon name="schedule" />
            </template>
          </q-input>

          <q-input
            v-model="form.destination_id"
            label="ID da API"
            hint="ID do destino na API ThemeParks (opcional)"
            outlined
            :loading="destinoStore.loading"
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
              :disable="destinoStore.loading"
            />
            <q-btn
              type="submit"
              :label="isEdit ? 'Atualizar' : 'Criar'"
              color="primary"
              :loading="destinoStore.loading"
              unelevated
            />
          </div>
          </q-form>
        </q-tab-panel>

        <!-- Aba de Parques -->
        <q-tab-panel v-if="isEdit" name="parques">
          <div class="row q-mb-md items-center justify-between">
            <div class="col-auto">
              <div class="text-h6">Parques / Atrações do Destino</div>
              <div class="text-caption text-grey-7">
                Lista de parques e atrações relacionados a este destino
              </div>
            </div>
            <div class="col-auto">
              <q-btn
                color="info"
                icon="sync"
                label="Sincronizar da API"
                @click="syncParquesFromApi"
                outline
                :loading="parqueStore.loading"
              />
            </div>
          </div>

          <q-table
            v-if="parques.length > 0"
            :rows="parques"
            :columns="parquesColumns"
            :loading="parqueStore.loading"
            row-key="id"
            flat
            no-data-label="Nenhum parque / atração encontrado"
            loading-label="Carregando parques / atrações..."
          >
            <template v-slot:body-cell-ativo="props">
              <q-td :props="props">
                <q-badge :color="props.value ? 'positive' : 'negative'">
                  {{ props.value ? 'Ativo' : 'Inativo' }}
                </q-badge>
              </q-td>
            </template>
          </q-table>

          <q-card v-else class="q-pa-md text-center">
            <div class="text-h6 text-grey-7 q-mb-sm">Nenhum parque / atração encontrado</div>
            <div class="text-body2 text-grey-6 q-mb-md">
              Este destino ainda não possui parques / atrações cadastrados.
            </div>
            <q-btn
              color="primary"
              icon="sync"
              label="Sincronizar da API"
              @click="syncParquesFromApi"
              outline
              :loading="parqueStore.loading"
            />
          </q-card>
        </q-tab-panel>
      </q-tab-panels>
    </q-card>
  </q-page>
</template>

<script setup>
import { ref, computed, onMounted, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useQuasar } from 'quasar'
import { useDestinoStore } from 'src/stores/destino-store'
import { useParqueStore } from 'src/stores/parque-store'

const route = useRoute()
const router = useRouter()
const $q = useQuasar()
const destinoStore = useDestinoStore()
const parqueStore = useParqueStore()

const isEdit = computed(() => !!route.params.id)
const destinoId = computed(() => route.params.id)
const tab = ref('informacoes')
const parques = ref([])

const form = ref({
  destination_name: '',
  destination_slug: '',
  timezone: '',
  destination_id: '',
  ativo: true,
  photo: null,
})

const photoFile = ref(null)
const photoPreview = ref(null)
const error = ref('')

const getPhotoUrl = (photo) => {
  if (!photo) return ''
  if (photo.startsWith('http')) return photo
  return `${import.meta.env.VITE_API_URL}/storage/${photo}`
}

const onPhotoChange = (file) => {
  if (file) {
    const reader = new FileReader()
    reader.onload = (e) => {
      photoPreview.value = e.target.result
    }
    reader.readAsDataURL(file)
  } else {
    photoPreview.value = null
  }
}

const loadDestino = async () => {
  if (!isEdit.value) return

  const result = await destinoStore.fetchDestino(destinoId.value)
  if (result.success) {
    form.value = {
      destination_name: result.destino.destination_name || '',
      destination_slug: result.destino.destination_slug || '',
      timezone: result.destino.timezone || '',
      destination_id: result.destino.destination_id || '',
      ativo: result.destino.ativo !== undefined ? result.destino.ativo : true,
      photo: result.destino.photo || null,
    }
  } else {
    $q.notify({
      type: 'negative',
      message: result.message || 'Erro ao carregar destino',
    })
    goBack()
  }
}

const onSubmit = async () => {
  error.value = ''

  const formData = {
    destination_name: form.value.destination_name,
    destination_slug: form.value.destination_slug || null,
    timezone: form.value.timezone || null,
    ativo: form.value.ativo,
  }

  if (!isEdit.value && form.value.destination_id) {
    formData.destination_id = form.value.destination_id
  }

  if (photoFile.value) {
    formData.photo = photoFile.value
  }

  let result
  if (isEdit.value) {
    result = await destinoStore.updateDestino(destinoId.value, formData)
  } else {
    result = await destinoStore.createDestino(formData)
  }

  if (result.success) {
    $q.notify({
      type: 'positive',
      message: isEdit.value
        ? 'Destino atualizado com sucesso!'
        : 'Destino criado com sucesso!',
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

const refreshFromApi = async () => {
  if (!isEdit.value) return

  $q.dialog({
    title: 'Atualizar da API',
    message: 'Deseja atualizar os dados deste destino a partir da API?',
    cancel: true,
    persistent: true,
  }).onOk(async () => {
    const result = await destinoStore.refreshFromApi(destinoId.value)
    if (result.success) {
      $q.notify({
        type: 'positive',
        message: 'Destino atualizado com sucesso!',
      })
      await loadDestino()
    } else {
      $q.notify({
        type: 'negative',
        message: result.message || 'Erro ao atualizar destino',
      })
    }
  })
}

const goBack = () => {
  router.push('/dashboard/destinos')
}

const parquesColumns = [
  {
    name: 'park_name',
    label: 'Nome',
    field: 'park_name',
    align: 'left',
    sortable: true,
  },
  {
    name: 'park_slug',
    label: 'Slug',
    field: 'park_slug',
    align: 'left',
    sortable: true,
  },
  {
    name: 'timezone',
    label: 'Fuso Horário',
    field: 'timezone',
    align: 'left',
    sortable: true,
  },
  {
    name: 'ativo',
    label: 'Situação',
    field: 'ativo',
    align: 'center',
    sortable: true,
  },
]

const loadParques = async () => {
  if (!isEdit.value || !destinoId.value) return

  const result = await parqueStore.fetchParquesByDestino(destinoId.value)
  if (result.success) {
    parques.value = result.data.parques || []
  }
}

const syncParquesFromApi = async () => {
  if (!isEdit.value || !destinoId.value) return

  $q.dialog({
    title: 'Sincronizar Parques / Atrações da API',
    message: 'Deseja sincronizar os parques / atrações deste destino a partir da API?',
    cancel: true,
    persistent: true,
  }).onOk(async () => {
    const result = await parqueStore.syncFromDestino(destinoId.value)
    if (result.success) {
      $q.notify({
        type: 'positive',
        message: `Sincronização concluída! ${result.data.created} criados, ${result.data.updated} atualizados.`,
        timeout: 5000,
      })
      await loadParques()
    } else {
      $q.notify({
        type: 'negative',
        message: result.message || 'Erro ao sincronizar parques / atrações',
      })
    }
  })
}

// Carregar parques quando mudar para a aba de parques
watch(tab, (newTab) => {
  if (newTab === 'parques' && isEdit.value) {
    loadParques()
  }
})

onMounted(() => {
  if (isEdit.value) {
    loadDestino()
  }
})
</script>
