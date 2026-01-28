import { defineStore, acceptHMRUpdate } from 'pinia'

export const useLocationStore = defineStore('location', {
  state: () => ({
    userLocation: null,
    locationObtained: false,
  }),

  getters: {
    hasLocation: (state) => state.userLocation !== null,
    location: (state) => state.userLocation,
  },

  actions: {
    // Salvar localização na sessão
    setLocation(location) {
      this.userLocation = location
      this.locationObtained = true
      
      // Salvar em sessionStorage para persistir durante a sessão
      if (location) {
        sessionStorage.setItem('userLocation', JSON.stringify(location))
        sessionStorage.setItem('locationObtained', 'true')
      } else {
        sessionStorage.removeItem('userLocation')
        sessionStorage.removeItem('locationObtained')
      }
    },

    // Carregar localização da sessão
    loadLocation() {
      try {
        const savedLocation = sessionStorage.getItem('userLocation')
        const obtained = sessionStorage.getItem('locationObtained')
        
        if (savedLocation && obtained === 'true') {
          this.userLocation = JSON.parse(savedLocation)
          this.locationObtained = true
          return true
        }
      } catch (error) {
        console.error('Erro ao carregar localização da sessão:', error)
        // Limpar dados corrompidos
        sessionStorage.removeItem('userLocation')
        sessionStorage.removeItem('locationObtained')
      }
      
      this.userLocation = null
      this.locationObtained = false
      return false
    },

    // Limpar localização
    clearLocation() {
      this.userLocation = null
      this.locationObtained = false
      sessionStorage.removeItem('userLocation')
      sessionStorage.removeItem('locationObtained')
    },
  },
})

if (import.meta.hot) {
  import.meta.hot.accept(acceptHMRUpdate(useLocationStore, import.meta.hot))
}
