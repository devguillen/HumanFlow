<template>
  <div class="min-h-screen bg-gray-50 flex flex-col items-center justify-center px-4">
    <div class="text-center">
      <p class="text-6xl font-bold text-indigo-600">404</p>
      <h1 class="mt-4 text-3xl font-bold text-gray-900">Página não encontrada</h1>
      <p class="mt-2 text-gray-500">A página que você procura não existe ou foi movida.</p>
      <div class="mt-8">
        <RouterLink to="/dashboard" class="btn btn-primary">
          Voltar ao Dashboard
        </RouterLink>
      </div>
    </div>
  </div>
</template>
