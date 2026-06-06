<template>
  <div class="category-chart">
    <canvas ref="chartCanvas"></canvas>
  </div>
</template>

<script>
import { ref, onMounted, watch } from 'vue'
import {
  Chart as ChartJS,
  CategoryScale,
  LinearScale,
  BarElement,
  Title,
  Tooltip,
  Legend
} from 'chart.js'
import { Bar } from 'vue-chartjs'

ChartJS.register(
  CategoryScale,
  LinearScale,
  BarElement,
  Title,
  Tooltip,
  Legend
)

export default {
  name: 'CategoryChart',
  components: {
    Bar
  },
  props: {
    data: {
      type: Array,
      default: () => []
    }
  },
  setup(props) {
    const chartCanvas = ref(null)
    const chartData = ref({
      labels: [],
      datasets: [
        {
          label: 'CO₂ Emissions (kg)',
          data: [],
          backgroundColor: [
            '#10b981',
            '#3b82f6',
            '#f59e0b',
            '#ef4444',
            '#8b5cf6'
          ],
          borderColor: [
            '#059669',
            '#2563eb',
            '#d97706',
            '#dc2626',
            '#7c3aed'
          ],
          borderWidth: 2,
          borderRadius: 6
        }
      ]
    })

    const chartOptions = ref({
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: {
          display: false
        },
        tooltip: {
          backgroundColor: 'rgba(0, 0, 0, 0.8)',
          titleColor: '#fff',
          bodyColor: '#fff',
          padding: 12,
          displayColors: false,
          callbacks: {
            label: function(context) {
              return `CO₂: ${context.parsed.y} kg`
            }
          }
        }
      },
      scales: {
        x: {
          grid: {
            display: false
          },
          ticks: {
            color: '#6b7280',
            font: {
              size: 12
            }
          }
        },
        y: {
          beginAtZero: true,
          grid: {
            color: 'rgba(0, 0, 0, 0.05)'
          },
          ticks: {
            color: '#6b7280',
            font: {
              size: 12
            },
            callback: function(value) {
              return value + ' kg'
            }
          }
        }
      },
      interaction: {
        intersect: false,
        mode: 'index'
      }
    })

    const updateChartData = () => {
      if (!props.data || props.data.length === 0) {
        // Generate empty category data
        chartData.value.labels = ['Transport', 'Diet', 'Energy', 'Recycling']
        chartData.value.datasets[0].data = [0, 0, 0, 0]
        return
      }

      // Process the actual data
      const labels = props.data.map(item => 
        item.category.charAt(0).toUpperCase() + item.category.slice(1)
      )
      const values = props.data.map(item => item.co2)

      chartData.value.labels = labels
      chartData.value.datasets[0].data = values
    }

    watch(() => props.data, updateChartData, { immediate: true })

    onMounted(() => {
      updateChartData()
    })

    return {
      chartCanvas,
      chartData,
      chartOptions
    }
  }
}
</script>

<style scoped>
.category-chart {
  height: 250px;
  position: relative;
}

canvas {
  max-height: 100%;
}
</style>
