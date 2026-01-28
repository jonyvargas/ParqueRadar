<template>
  <q-page class="q-pa-md">
    <div class="row q-mb-md items-center justify-between">
      <div class="col-auto row items-center">
        <q-btn flat dense round icon="arrow_back" @click="goBack" class="q-mr-sm" />
        <div>
          <div class="text-h5">
            {{ isEdit ? 'Editar Parceiro' : 'Novo Parceiro' }}
          </div>
          <div class="text-caption text-grey-7">
            {{ isEdit ? 'Edite as informações do parceiro' : 'Preencha os dados do novo parceiro' }}
          </div>
        </div>
      </div>
    </div>

    <q-card>
      <q-card-section>
        <q-form @submit="onSubmit" class="q-gutter-md">
          <!-- Logo -->
          <div class="row q-gutter-md items-center">
            <div class="col-12 col-sm-4">
              <q-file
                v-model="logoFile"
                label="Logo"
                accept="image/*"
                outlined
                clearable
                @update:model-value="onLogoChange"
              >
                <template v-slot:prepend>
                  <q-icon name="image" />
                </template>
              </q-file>
            </div>
            <div class="col-12 col-sm-4" v-if="form.logo || logoPreview">
              <q-avatar size="100px">
                <img :src="logoPreview || getLogoUrl(form.logo)" />
              </q-avatar>
            </div>
          </div>

          <q-input
            v-model="form.nome"
            label="Nome *"
            :rules="[(val) => !!val || 'Nome é obrigatório']"
            outlined
            :loading="parceiroStore.loading"
          >
            <template v-slot:prepend>
              <q-icon name="business" />
            </template>
          </q-input>

          <q-input
            v-model="form.descricao"
            label="Descrição"
            type="textarea"
            outlined
            :loading="parceiroStore.loading"
            rows="3"
          >
            <template v-slot:prepend>
              <q-icon name="description" />
            </template>
          </q-input>

          <div class="row q-gutter-md">
            <div class="col-12 col-sm-6">
              <q-input
                v-model="form.email"
                label="E-mail"
                type="email"
                outlined
                :loading="parceiroStore.loading"
              >
                <template v-slot:prepend>
                  <q-icon name="email" />
                </template>
              </q-input>
            </div>
            <div class="col-12 col-sm-6">
              <q-input
                v-model="form.telefone"
                label="Telefone"
                outlined
                :loading="parceiroStore.loading"
                mask="(##) #####-####"
              >
                <template v-slot:prepend>
                  <q-icon name="phone" />
                </template>
              </q-input>
            </div>
          </div>

          <q-input
            v-model="form.site"
            label="Site"
            type="url"
            outlined
            :loading="parceiroStore.loading"
            hint="URL do site do parceiro (ex: https://www.exemplo.com)"
          >
            <template v-slot:prepend>
              <q-icon name="link" />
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
              :disable="parceiroStore.loading"
            />
            <q-btn
              type="submit"
              :label="isEdit ? 'Atualizar' : 'Criar'"
              color="primary"
              :loading="parceiroStore.loading"
              unelevated
            />
          </div>
        </q-form>
      </q-card-section>
    </q-card>
  </q-page>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useQuasar } from 'quasar'
import { useParceiroStore } from 'src/stores/parceiro-store'

const route = useRoute()
const router = useRouter()
const $q = useQuasar()
const parceiroStore = useParceiroStore()

const isEdit = computed(() => !!route.params.id)
const parceiroId = computed(() => route.params.id)

const form = ref({
  nome: '',
  descricao: '',
  logo: null,
  site: '',
  email: '',
  telefone: '',
  ativo: true,
})

const logoFile = ref(null)
const logoPreview = ref(null)
const error = ref('')

const getLogoUrl = (logo) => {
  if (!logo) return ''
  if (logo.startsWith('http')) return logo
  return `${import.meta.env.VITE_API_URL}/storage/${logo}`
}

const onLogoChange = (file) => {
  if (file) {
    const reader = new FileReader()
    reader.onload = (e) => {
      logoPreview.value = e.target.result
    }
    reader.readAsDataURL(file)
  } else {
    logoPreview.value = null
  }
}

const loadParceiro = async () => {
  if (!isEdit.value) return

  const result = await parceiroStore.fetchParceiro(parceiroId.value)
  if (result.success) {
    form.value = {
      nome: result.parceiro.nome || '',
      descricao: result.parceiro.descricao || '',
      logo: result.parceiro.logo || null,
      site: result.parceiro.site || '',
      email: result.parceiro.email || '',
      telefone: result.parceiro.telefone || '',
      ativo: result.parceiro.ativo !== undefined ? result.parceiro.ativo : true,
    }
  } else {
    $q.notify({
      type: 'negative',
      message: result.message || 'Erro ao carregar parceiro',
    })
    goBack()
  }
}

const onSubmit = async () => {
  error.value = ''

  const formData = {
    nome: form.value.nome,
    descricao: form.value.descricao || null,
    site: form.value.site || null,
    email: form.value.email || null,
    telefone: form.value.telefone || null,
    ativo: form.value.ativo,
  }

  if (logoFile.value) {
    formData.logo = logoFile.value
  }

  let result
  if (isEdit.value) {
    result = await parceiroStore.updateParceiro(parceiroId.value, formData)
  } else {
    result = await parceiroStore.createParceiro(formData)
  }

  if (result.success) {
    $q.notify({
      type: 'positive',
      message: isEdit.value
        ? 'Parceiro atualizado com sucesso!'
        : 'Parceiro criado com sucesso!',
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
  router.push('/dashboard/parceiros')
}

onMounted(() => {
  if (isEdit.value) {
    loadParceiro()
  }
})
</script>