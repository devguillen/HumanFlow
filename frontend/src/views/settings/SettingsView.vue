<script setup lang="ts">
import { useAuthStore } from '@/stores/auth'
const auth = useAuthStore()
</script>

<template>
  <div class="p-6 max-w-3xl mx-auto space-y-6">
    <h1 class="text-2xl font-bold text-gray-900">Configurações</h1>

    <div class="card">
      <div class="card-header"><h2 class="font-semibold">Sistema</h2></div>
      <div class="card-body space-y-4">
        <div class="flex items-center justify-between py-2">
          <div>
            <p class="font-medium text-gray-900">Notificações por e-mail</p>
            <p class="text-sm text-gray-500">Receber atualizações de aprovações e eventos</p>
          </div>
          <input type="checkbox" class="h-4 w-4 rounded border-gray-300 text-indigo-600" checked />
        </div>
        <div class="flex items-center justify-between py-2 border-t border-gray-100">
          <div>
            <p class="font-medium text-gray-900">Notificações in-app</p>
            <p class="text-sm text-gray-500">Mostrar alertas dentro do sistema</p>
          </div>
          <input type="checkbox" class="h-4 w-4 rounded border-gray-300 text-indigo-600" checked />
        </div>
      </div>
    </div>

    <div class="card" v-if="auth.hasRole('admin')">
      <div class="card-header"><h2 class="font-semibold">Empresa</h2></div>
      <div class="card-body">
        <p class="text-sm text-gray-500">Configurações avançadas disponíveis para administradores.</p>
        <div class="mt-4 grid grid-cols-2 gap-4">
          <div>
            <label class="form-label">Fuso Horário</label>
            <select class="form-select">
              <option>America/Sao_Paulo</option>
              <option>America/Fortaleza</option>
              <option>America/Manaus</option>
            </select>
          </div>
          <div>
            <label class="form-label">Idioma</label>
            <select class="form-select">
              <option>Português (Brasil)</option>
              <option>English</option>
            </select>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
