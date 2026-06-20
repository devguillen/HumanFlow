<script setup lang="ts">
import { ref, onMounted } from 'vue'
import http from '@/api/http'

interface OrgNode {
  id: number
  uuid: string
  full_name: string
  position: string | null
  photo_url: string | null
  children?: OrgNode[]
}

const tree = ref<OrgNode[]>([])
const loading = ref(true)

async function fetchOrgChart() {
  loading.value = true
  try {
    const { data } = await http.get('/employees/org-chart')
    tree.value = data.data ?? data
  } finally {
    loading.value = false
  }
}

function initials(name: string) {
  return name.split(' ').map(n => n[0]).slice(0, 2).join('').toUpperCase()
}

onMounted(fetchOrgChart)
</script>

<template>
  <div class="p-6 space-y-6">
    <div class="flex items-center justify-between">
      <h1 class="text-2xl font-bold text-gray-900">Organograma</h1>
    </div>

    <div v-if="loading" class="text-center py-12 text-gray-400">Carregando...</div>
    <div v-else-if="!tree.length" class="text-center py-12 text-gray-400">Nenhum dado disponível.</div>

    <div v-else class="overflow-x-auto">
      <div class="flex justify-center">
        <OrgNode v-for="node in tree" :key="node.id" :node="node" />
      </div>
    </div>
  </div>
</template>

<script lang="ts">
import { defineComponent, h, resolveComponent } from 'vue'

const OrgNodeComp = defineComponent({
  name: 'OrgNode',
  props: { node: { type: Object, required: true } },
  setup(props: any) {
    function initials(name: string) {
      return name.split(' ').map((n: string) => n[0]).slice(0, 2).join('').toUpperCase()
    }
    return () => {
      const node = props.node
      return h('div', { class: 'flex flex-col items-center' }, [
        h(resolveComponent('RouterLink'), { to: `/employees/${node.uuid}`, class: 'flex flex-col items-center group' }, () => [
          h('div', { class: 'w-16 h-16 rounded-full bg-indigo-600 flex items-center justify-center text-white font-bold text-lg shadow-md group-hover:ring-2 group-hover:ring-indigo-400 transition-all' },
            initials(node.full_name)
          ),
          h('p', { class: 'mt-2 text-sm font-semibold text-gray-800 text-center max-w-24' }, node.full_name),
          h('p', { class: 'text-xs text-gray-400 text-center' }, node.position ?? ''),
        ]),
        node.children?.length
          ? h('div', { class: 'flex gap-8 mt-8 relative before:absolute before:top-0 before:left-1/2 before:w-px before:h-8 before:bg-gray-200' },
              node.children.map((child: any) =>
                h('div', { class: 'flex flex-col items-center relative before:absolute before:top-0 before:left-1/2 before:-translate-x-1/2 before:w-px before:h-8 before:bg-gray-200', key: child.id },
                  h(OrgNodeComp, { node: child })
                )
              )
            )
          : null,
      ])
    }
  },
})
export default { components: { OrgNode: OrgNodeComp } }
</script>
