<template>
  <div class="weekly-chart">
    <canvas ref="chartCanvas"></canvas>
  </div>
</template>

<script>
import { ref, onMounted, watch } from 'vue'
import {
  Chart as ChartJS,
  CategoryScale,
  LinearScale,
  PointElement,
  LineElement,
  Title,
  Tooltip,
  Legend,
  Filler
} from 'chart.js'
import { Line } from 'vue-chartjs'

ChartJS.register(
  CategoryScale,
  LinearScale,
  PointElement,
  LineElement,
  Title,
  Tooltip,
  Legend,
  Filler
)

export default {
  name: 'WeeklyChart',
  components: {
    Line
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
          label: 'Daily CO₂ Footprint (kg)',
          data: [],
          borderColor: '#10b981',
          backgroundColor: 'rgba(16, 185, 129, 0.1)',
          fill: true,
          tension: 0.4,
          pointBackgroundColor: '#10b981',
          pointBorderColor: '#fff',
          pointBorderWidth: 2,
          pointRadius: 4,
          pointHoverRadius: 6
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
      },
      elements: {
        point: {
          hoverRadius: 6
        }
      }
    })

    const updateChartData = () => {
      if (!props.data || props.data.length === 0) {
        // Generate empty week data
        const days = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun']
        chartData.value.labels = days
        chartData.value.datasets[0].data = [0, 0, 0, 0, 0, 0, 0]
        return
      }

      // Process the actual data
      const processedData = props.data.reduce((acc, item) => {
        const date = new Date(item.date)
        const dayName = date.toLocaleDateString('en-US', { weekday: 'short' })
        const existingIndex = acc.labels.indexOf(dayName)
        
        if (existingIndex !== -1) {
          acc.datasets[0].data[existingIndex] = item.footprint
        } else {
          acc.labels.push(dayName)
          acc.datasets[0].data.push(item.footprint)
        }
        
        return acc
      }, {
        labels: [],
        datasets: [{
          ...chartData.value.datasets[0],
          data: []
        }]
      })

      chartData.value = processedData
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
.weekly-chart {
  height: 250px;
  position: relative;
}

canvas {
  max-height: 100%;
}
</style>
