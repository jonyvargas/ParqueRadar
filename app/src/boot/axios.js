import { defineBoot } from '#q-app/wrappers'
import axios from 'axios'

// Be careful when using SSR for cross-request state pollution
// due to creating a Singleton instance here;
// If any client changes this (global) instance, it might be a
// good idea to move this instance creation inside of the
// "export default () => {}" function below (which runs individually
// for each client)
// URL base da API - detecta automaticamente o host atual
const getApiBaseURL = () => {
  if (import.meta.env.VITE_API_URL) {
    console.log('Usando VITE_API_URL:', import.meta.env.VITE_API_URL)
    return import.meta.env.VITE_API_URL
  }
  
  // Detecta o host atual (localhost ou IP da rede)
  const protocol = window.location.protocol
  const hostname = window.location.hostname
  const port = '8000' // Porta padrão da API Laravel
  
  const url = `${protocol}//${hostname}:${port}/api`
  console.log('API Base URL detectada:', url, {
    protocol,
    hostname,
    port,
    currentLocation: window.location.href,
  })
  
  return url
}

const apiBaseURL = getApiBaseURL()
const webBaseURL = apiBaseURL.replace('/api', '')

console.log('Axios configurado:', {
  apiBaseURL,
  webBaseURL,
  currentLocation: window.location.href,
})

// Instância para rotas da API
const api = axios.create({
  baseURL: apiBaseURL,
  withCredentials: true, // Importante para enviar cookies
  headers: {
    'Content-Type': 'application/json',
    'Accept': 'application/json',
    'X-Requested-With': 'XMLHttpRequest',
  },
})

// Instância para rotas web (como /sanctum/csrf-cookie)
const webApi = axios.create({
  baseURL: webBaseURL,
  withCredentials: true,
  headers: {
    'Content-Type': 'application/json',
    'Accept': 'application/json',
    'X-Requested-With': 'XMLHttpRequest',
  },
})

// Interceptor para adicionar CSRF token e Bearer token quando disponível
api.interceptors.request.use(
  (config) => {
    // Adicionar Bearer token se disponível (do localStorage ou store)
    const token = localStorage.getItem('auth_token')
    if (token) {
      config.headers['Authorization'] = `Bearer ${token}`
    }
    
    // Ler o cookie XSRF-TOKEN e adicionar no header X-XSRF-TOKEN
    const xsrfToken = document.cookie
      .split('; ')
      .find((row) => row.startsWith('XSRF-TOKEN='))
      ?.split('=')[1]

    if (xsrfToken) {
      config.headers['X-XSRF-TOKEN'] = decodeURIComponent(xsrfToken)
    }

    // O cookie CSRF será enviado automaticamente com withCredentials: true
    return config
  },
  (error) => {
    console.error('Erro no interceptor de requisição:', error)
    return Promise.reject(error)
  }
)

// Interceptor para tratar erros de autenticação
api.interceptors.response.use(
  (response) => {
    console.log('Resposta recebida:', {
      status: response.status,
      url: response.config.url,
      data: response.data,
    })
    return response
  },
  (error) => {
    console.error('Erro na resposta da API:', {
      message: error.message,
      status: error.response?.status,
      statusText: error.response?.statusText,
      url: error.config?.url,
      baseURL: error.config?.baseURL,
      fullURL: error.config?.baseURL + error.config?.url,
      data: error.response?.data,
      headers: error.response?.headers,
      code: error.code,
    })
    
    if (error.response?.status === 401) {
      // Limpar autenticação local
      localStorage.removeItem('auth_token')
      // Redirecionamento será feito pelo router guard
    }
    return Promise.reject(error)
  }
)

export default defineBoot(({ app }) => {
  // for use inside Vue files (Options API) through this.$axios and this.$api

  app.config.globalProperties.$axios = axios
  // ^ ^ ^ this will allow you to use this.$axios (for Vue Options API form)
  //       so you won't necessarily have to import axios in each vue file

  app.config.globalProperties.$api = api
  // ^ ^ ^ this will allow you to use this.$api (for Vue Options API form)
  //       so you can easily perform requests against your app's API
})

export { api, webApi }
