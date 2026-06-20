<template>
  <div class="relative" ref="menuRef">
    <button
      @click="open = !open"
      class="flex items-center gap-2 p-1.5 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors"
    >
      <div class="w-8 h-8 rounded-full bg-primary-600 flex items-center justify-center">
        <span class="text-white text-sm font-medium">
          {{ auth.user?.name?.charAt(0)?.toUpperCase() }}
        </span>
      </div>
      <ChevronDownIcon class="w-4 h-4 text-gray-500" />
    </button>

    <Transition
      enter-active-class="transition ease-out duration-100"
      enter-from-class="opacity-0 scale-95"
      enter-to-class="opacity-100 scale-100"
      leave-active-class="transition ease-in duration-75"
      leave-from-class="opacity-100 scale-100"
      leave-to-class="opacity-0 scale-95"
    >
      <div
        v-if="open"
        class="absolute right-0 mt-2 w-56 bg-white dark:bg-gray-900 rounded-xl shadow-lg border border-gray-200 dark:border-gray-800 z-50 py-1"
      >
        <div class="px-4 py-3 border-b border-gray-100 dark:border-gray-800">
          <p class="text-sm font-semibold text-gray-900 dark:text-gray-100">{{ auth.user?.name }}</p>
          <p class="text-xs text-gray-500">{{ auth.user?.email }}</p>
          <div class="mt-1 flex flex-wrap gap-1">
            <span
              v-for="role in auth.user?.roles"
              :key="role"
              class="badge badge-info"
            >{{ role }}</span>
          </div>
        </div>

        <router-link
          to="/profile"
          class="flex items-center gap-3 px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800"
          @click="open = false"
        >
          <UserIcon class="w-4 h-4" />
          Meu Perfil
        </router-link>

        <router-link
          to="/settings"
          class="flex items-center gap-3 px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800"
          @click="open = false"
        >
          <Cog6ToothIcon class="w-4 h-4" />
          Configurações
        </router-link>

        <div class="border-t border-gray-100 dark:border-gray-800 mt-1 pt-1">
          <button
            @click="handleLogout"
            class="w-full flex items-center gap-3 px-4 py-2 text-sm text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-900/20"
          >
            <ArrowRightOnRectangleIcon class="w-4 h-4" />
            Sair
          </button>
        </div>
      </div>
    </Transition>
  </div>
</template>

<script setup lang="ts">
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { onClickOutside } from '@vueuse/core'
import {
  ChevronDownIcon, UserIcon, Cog6ToothIcon, ArrowRightOnRectangleIcon,
} from '@heroicons/vue/24/outline'
import { useAuthStore } from '@/stores/auth'
import { useToast } from 'vue-toastification'

const auth    = useAuthStore()
const router  = useRouter()
const toast   = useToast()
const open    = ref(false)
const menuRef = ref<HTMLElement | null>(null)

onClickOutside(menuRef, () => { open.value = false })

async function handleLogout() {
  open.value = false
  await auth.logout()
  toast.info('Até logo!')
  router.push({ name: 'login' })
}
</script>
