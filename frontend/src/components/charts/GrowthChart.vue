<template>
  <Line :data="chartData" :options="options" />
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { Line } from 'vue-chartjs'
import {
  Chart as ChartJS, CategoryScale, LinearScale,
  PointElement, LineElement, Title, Tooltip, Legend, Filler,
} from 'chart.js'
import { format, parseISO } from 'date-fns'
import { ptBR } from 'date-fns/locale'

ChartJS.register(CategoryScale, LinearScale, PointElement, LineElement, Title, Tooltip, Legend, Filler)

const props = defineProps<{
  data: Array<{ month: string; hired: number; terminated: number }>
}>()

const chartData = computed(() => ({
  labels: props.data.map(d => format(parseISO(d.month), 'MMM/yy', { locale: ptBR })),
  datasets: [
    {
      label: 'Admissões',
      data: props.data.map(d => d.hired),
      borderColor: '#2563eb',
      backgroundColor: 'rgba(37,99,235,0.08)',
      tension: 0.4,
      fill: true,
      pointRadius: 4,
    },
    {
      label: 'Desligamentos',
      data: props.data.map(d => d.terminated),
      borderColor: '#ef4444',
      backgroundColor: 'rgba(239,68,68,0.05)',
      tension: 0.4,
      fill: true,
      pointRadius: 4,
    },
  ],
}))

const options = {
  responsive: true,
  maintainAspectRatio: false,
  plugins: {
    legend: { position: 'top' as const, labels: { usePointStyle: true, padding: 16 } },
    tooltip: { mode: 'index' as const, intersect: false },
  },
  scales: {
    y: { beginAtZero: true, grid: { color: 'rgba(0,0,0,0.04)' } },
    x: { grid: { display: false } },
  },
}
</script>
