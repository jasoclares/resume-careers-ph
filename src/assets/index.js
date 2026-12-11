import { createVuetify } from 'vuetify'
import { vitePlugins } from './vite-plugins'

export default createVuetify({
  theme: {
    default: 'light',
    themes: {
      light: {
        colors: {
          primary: '#1976d2',
          secondary: '#009688',
          accent: '#ff4081',
          error: '#f44336',
          info: '#2196f3',
          success: '#4caf50',
          warning: '#ff9800',
        },
      },
    },
  },
})