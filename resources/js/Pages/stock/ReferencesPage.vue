<template>
  <Head><title>Références — Stock</title></Head>
  <app-layout>
    <template #header>
      <button @click="$inertia.visit('/stock')" class="grid place-items-center w-9 h-9 rounded-xl text-slate-500 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-white/5 hover:text-slate-800 dark:hover:text-slate-100 transition" title="Retour" aria-label="Retour">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 12H5m7-7l-7 7 7 7"/></svg>
      </button>
    </template>

    <div class="lp-head">
      <div>
        <p class="lp-overline">Administration</p>
        <div class="lp-title-row"><h1 class="lp-title">Référentiels</h1></div>
        <p class="lp-desc">Gérez les catégories, fournisseurs et emplacements utilisés dans le stock.</p>
      </div>
    </div>

    <div v-if="loading" class="grid grid-cols-1 lg:grid-cols-3 gap-6">
      <div v-for="n in 3" :key="n" class="bg-white dark:bg-slate-900/90 rounded-2xl shadow-sm border border-gray-100 dark:border-white/10 animate-pulse overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 dark:border-white/10">
          <div class="h-5 bg-gray-200 dark:bg-slate-800 rounded-lg w-1/3"></div>
        </div>
        <div class="p-5 space-y-3">
          <div v-for="m in 4" :key="m" class="h-4 bg-gray-200 dark:bg-slate-800 rounded-lg" :style="{ width: (50 + Math.random() * 40) + '%' }"></div>
        </div>
      </div>
    </div>

    <div v-else class="grid grid-cols-1 lg:grid-cols-3 gap-6">
      <div class="bg-white dark:bg-slate-900/90 rounded-2xl shadow-sm border border-gray-100 dark:border-white/10 transition-all hover:shadow-md hover:-translate-y-0.5 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 dark:border-white/10 flex items-center justify-between bg-gray-50/50 dark:bg-slate-900/50">
          <h3 class="font-semibold text-gray-800 dark:text-gray-100">Catégories</h3>
          <button @click="openCategoryModal(null)" class="inline-flex items-center gap-1 text-sm font-medium text-blue-600 hover:text-blue-700 dark:text-blue-400 dark:hover:text-blue-300 bg-blue-50 dark:bg-blue-900/20 hover:bg-blue-100 dark:hover:bg-blue-900/30 px-3 py-1.5 rounded-lg transition">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Ajouter
          </button>
        </div>
        <div class="p-2">
          <div v-if="categories.length" class="space-y-0.5">
            <div v-for="cat in categories" :key="cat.id" class="flex items-center justify-between py-2.5 px-4 rounded-xl hover:bg-gray-50 dark:hover:bg-slate-800/40 transition-colors group">
              <div>
                <span class="text-sm font-medium text-gray-800 dark:text-gray-200">{{ cat.name }}</span>
                <span v-if="!cat.is_active" class="ml-2 inline-flex items-center px-2 py-0.5 text-xs font-medium text-red-600 dark:text-red-400 bg-red-50 dark:bg-red-900/30 rounded-full">inactif</span>
              </div>
              <div class="flex gap-1 opacity-0 group-hover:opacity-100 transition-opacity">
                <button @click="openCategoryModal(cat)" class="p-1.5 text-gray-400 hover:text-blue-600 dark:hover:text-blue-400 hover:bg-blue-50 dark:hover:bg-blue-900/30 rounded-lg transition" title="Modifier">
                  <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                </button>
                <button @click="deleteCategory(cat)" class="p-1.5 text-gray-400 hover:text-red-600 dark:hover:text-red-400 hover:bg-red-50 dark:hover:bg-red-900/30 rounded-lg transition" title="Supprimer">
                  <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                </button>
              </div>
            </div>
          </div>
          <div v-else class="flex flex-col items-center justify-center py-8 text-center">
            <svg class="w-10 h-10 text-gray-300 dark:text-gray-600 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
            <p class="text-sm text-gray-400 dark:text-gray-500">Aucune catégorie</p>
            <button @click="openCategoryModal(null)" class="mt-2 text-xs text-blue-600 dark:text-blue-400 hover:underline">+ Ajouter</button>
          </div>
        </div>
      </div>

      <div class="bg-white dark:bg-slate-900/90 rounded-2xl shadow-sm border border-gray-100 dark:border-white/10 transition-all hover:shadow-md hover:-translate-y-0.5 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 dark:border-white/10 flex items-center justify-between bg-gray-50/50 dark:bg-slate-900/50">
          <h3 class="font-semibold text-gray-800 dark:text-gray-100">Fournisseurs</h3>
          <button @click="openSupplierModal(null)" class="inline-flex items-center gap-1 text-sm font-medium text-blue-600 hover:text-blue-700 dark:text-blue-400 dark:hover:text-blue-300 bg-blue-50 dark:bg-blue-900/20 hover:bg-blue-100 dark:hover:bg-blue-900/30 px-3 py-1.5 rounded-lg transition">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Ajouter
          </button>
        </div>
        <div class="p-2 max-h-[400px] overflow-y-auto">
          <div v-if="suppliers.length" class="space-y-0.5">
            <div v-for="s in suppliers" :key="s.id" class="flex items-center justify-between py-2.5 px-4 rounded-xl hover:bg-gray-50 dark:hover:bg-slate-800/40 transition-colors group">
              <div class="min-w-0">
                <span class="text-sm font-medium text-gray-800 dark:text-gray-200">{{ s.name }}</span>
                <p v-if="s.contact_person" class="text-xs text-gray-400 dark:text-gray-500 truncate">{{ s.contact_person }}</p>
              </div>
              <div class="flex gap-1 opacity-0 group-hover:opacity-100 transition-opacity shrink-0">
                <button @click="openSupplierModal(s)" class="p-1.5 text-gray-400 hover:text-blue-600 dark:hover:text-blue-400 hover:bg-blue-50 dark:hover:bg-blue-900/30 rounded-lg transition" title="Modifier">
                  <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                </button>
                <button @click="deleteSupplier(s)" class="p-1.5 text-gray-400 hover:text-red-600 dark:hover:text-red-400 hover:bg-red-50 dark:hover:bg-red-900/30 rounded-lg transition" title="Supprimer">
                  <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                </button>
              </div>
            </div>
          </div>
          <div v-else class="flex flex-col items-center justify-center py-8 text-center">
            <svg class="w-10 h-10 text-gray-300 dark:text-gray-600 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
            <p class="text-sm text-gray-400 dark:text-gray-500">Aucun fournisseur</p>
            <button @click="openSupplierModal(null)" class="mt-2 text-xs text-blue-600 dark:text-blue-400 hover:underline">+ Ajouter</button>
          </div>
        </div>
      </div>

      <div class="bg-white dark:bg-slate-900/90 rounded-2xl shadow-sm border border-gray-100 dark:border-white/10 transition-all hover:shadow-md hover:-translate-y-0.5 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 dark:border-white/10 flex items-center justify-between bg-gray-50/50 dark:bg-slate-900/50">
          <h3 class="font-semibold text-gray-800 dark:text-gray-100">Lieux</h3>
          <button @click="openLocationModal(null)" class="inline-flex items-center gap-1 text-sm font-medium text-blue-600 hover:text-blue-700 dark:text-blue-400 dark:hover:text-blue-300 bg-blue-50 dark:bg-blue-900/20 hover:bg-blue-100 dark:hover:bg-blue-900/30 px-3 py-1.5 rounded-lg transition">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Ajouter
          </button>
        </div>
        <div class="p-2 max-h-[400px] overflow-y-auto">
          <div v-if="locations.length" class="space-y-0.5">
            <div v-for="loc in locations" :key="loc.id" class="flex items-center justify-between py-2.5 px-4 rounded-xl hover:bg-gray-50 dark:hover:bg-slate-800/40 transition-colors group">
              <div>
                <span class="text-sm font-medium text-gray-800 dark:text-gray-200">{{ loc.name }}</span>
                <span class="ml-1.5 inline-flex items-center px-2 py-0.5 text-xs font-medium text-gray-500 dark:text-gray-400 bg-gray-100 dark:bg-white/5 rounded-full">{{ loc.type }}</span>
              </div>
              <div class="flex gap-1 opacity-0 group-hover:opacity-100 transition-opacity">
                <button @click="openLocationModal(loc)" class="p-1.5 text-gray-400 hover:text-blue-600 dark:hover:text-blue-400 hover:bg-blue-50 dark:hover:bg-blue-900/30 rounded-lg transition" title="Modifier">
                  <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                </button>
                <button @click="deleteLocation(loc)" class="p-1.5 text-gray-400 hover:text-red-600 dark:hover:text-red-400 hover:bg-red-50 dark:hover:bg-red-900/30 rounded-lg transition" title="Supprimer">
                  <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                </button>
              </div>
            </div>
          </div>
          <div v-else class="flex flex-col items-center justify-center py-8 text-center">
            <svg class="w-10 h-10 text-gray-300 dark:text-gray-600 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
            <p class="text-sm text-gray-400 dark:text-gray-500">Aucun lieu</p>
            <button @click="openLocationModal(null)" class="mt-2 text-xs text-blue-600 dark:text-blue-400 hover:underline">+ Ajouter</button>
          </div>
        </div>
      </div>
    </div>

    <!-- Modal Catégorie -->
    <transition name="modal">
      <div v-if="categoryModal" @click.self="categoryModal = false" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm p-4">
        <div @click.stop class="bg-white dark:bg-slate-900 rounded-2xl shadow-2xl border border-gray-100/80 dark:border-white/10 max-w-sm w-full p-6 transition-all">
          <div class="flex items-center justify-between mb-5">
            <div class="flex items-center gap-3">
              <div class="flex items-center justify-center w-10 h-10 rounded-xl bg-blue-50 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
              </div>
              <h3 class="text-lg font-bold text-gray-800 dark:text-gray-100">{{ editingCategory ? 'Modifier' : 'Ajouter' }} une catégorie</h3>
            </div>
            <button @click="categoryModal = false" class="p-1.5 text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 hover:bg-gray-100 dark:hover:bg-slate-800 rounded-xl transition">
              <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
          </div>
          <form @submit.prevent="saveCategory" class="space-y-4">
            <div>
              <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1.5 uppercase tracking-wide">Nom *</label>
              <input v-model="categoryForm.name" required class="w-full rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3.5 py-2.5 text-sm text-gray-800 dark:text-gray-200 placeholder-gray-400 dark:placeholder-gray-500 shadow-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 transition" placeholder="Nom de la catégorie" />
            </div>
            <div>
              <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1.5 uppercase tracking-wide">Description</label>
              <textarea v-model="categoryForm.description" rows="2" class="w-full rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3.5 py-2.5 text-sm text-gray-800 dark:text-gray-200 placeholder-gray-400 dark:placeholder-gray-500 shadow-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 transition resize-none" placeholder="Description optionnelle"></textarea>
            </div>
            <label class="inline-flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl bg-gray-50 dark:bg-white/5 cursor-pointer select-none">
              <input type="checkbox" v-model="categoryForm.is_active" class="rounded border-gray-300 dark:border-slate-700 text-blue-600 focus:ring-blue-500/20" />
              <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Active</span>
            </label>
            <div class="flex justify-end gap-3 pt-3 border-t border-gray-100/80 dark:border-white/10">
              <button type="button" @click="categoryModal = false" class="px-4 py-2 text-sm font-medium text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-slate-800 rounded-xl transition">Annuler</button>
              <button type="submit" class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium bg-blue-600 text-white rounded-xl hover:bg-blue-700 shadow-sm transition">Enregistrer</button>
            </div>
          </form>
        </div>
      </div>
    </transition>

    <!-- Modal Fournisseur -->
    <transition name="modal">
      <div v-if="supplierModal" @click.self="supplierModal = false" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm p-4">
        <div @click.stop class="bg-white dark:bg-slate-900 rounded-2xl shadow-2xl border border-gray-100/80 dark:border-white/10 max-w-sm w-full p-6 transition-all">
          <div class="flex items-center justify-between mb-5">
            <div class="flex items-center gap-3">
              <div class="flex items-center justify-center w-10 h-10 rounded-xl bg-purple-50 dark:bg-purple-900/30 text-purple-600 dark:text-purple-400">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
              </div>
              <h3 class="text-lg font-bold text-gray-800 dark:text-gray-100">{{ editingSupplier ? 'Modifier' : 'Ajouter' }} un fournisseur</h3>
            </div>
            <button @click="supplierModal = false" class="p-1.5 text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 hover:bg-gray-100 dark:hover:bg-slate-800 rounded-xl transition">
              <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
          </div>
          <form @submit.prevent="saveSupplier" class="space-y-4">
            <div>
              <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1.5 uppercase tracking-wide">Nom *</label>
              <input v-model="supplierForm.name" required class="w-full rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3.5 py-2.5 text-sm text-gray-800 dark:text-gray-200 placeholder-gray-400 dark:placeholder-gray-500 shadow-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 transition" placeholder="Nom du fournisseur" />
            </div>
            <div>
              <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1.5 uppercase tracking-wide">Contact</label>
              <input v-model="supplierForm.contact_person" class="w-full rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3.5 py-2.5 text-sm text-gray-800 dark:text-gray-200 placeholder-gray-400 dark:placeholder-gray-500 shadow-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 transition" placeholder="Personne de contact" />
            </div>
            <div class="grid grid-cols-2 gap-3">
              <div>
                <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1.5 uppercase tracking-wide">Email</label>
                <input type="email" v-model="supplierForm.email" class="w-full rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3.5 py-2.5 text-sm text-gray-800 dark:text-gray-200 placeholder-gray-400 dark:placeholder-gray-500 shadow-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 transition" placeholder="email@exemple.fr" />
              </div>
              <div>
                <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1.5 uppercase tracking-wide">Téléphone</label>
                <input v-model="supplierForm.phone" class="w-full rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3.5 py-2.5 text-sm text-gray-800 dark:text-gray-200 placeholder-gray-400 dark:placeholder-gray-500 shadow-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 transition" placeholder="+33 1 23 45 67 89" />
              </div>
            </div>
            <label class="inline-flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl bg-gray-50 dark:bg-white/5 cursor-pointer select-none">
              <input type="checkbox" v-model="supplierForm.is_active" class="rounded border-gray-300 dark:border-slate-700 text-blue-600 focus:ring-blue-500/20" />
              <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Actif</span>
            </label>
            <div class="flex justify-end gap-3 pt-3 border-t border-gray-100/80 dark:border-white/10">
              <button type="button" @click="supplierModal = false" class="px-4 py-2 text-sm font-medium text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-slate-800 rounded-xl transition">Annuler</button>
              <button type="submit" class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium bg-blue-600 text-white rounded-xl hover:bg-blue-700 shadow-sm transition">Enregistrer</button>
            </div>
          </form>
        </div>
      </div>
    </transition>

    <!-- Modal Lieu -->
    <transition name="modal">
      <div v-if="locationModal" @click.self="locationModal = false" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm p-4">
        <div @click.stop class="bg-white dark:bg-slate-900 rounded-2xl shadow-2xl border border-gray-100/80 dark:border-white/10 max-w-sm w-full p-6 transition-all">
          <div class="flex items-center justify-between mb-5">
            <div class="flex items-center gap-3">
              <div class="flex items-center justify-center w-10 h-10 rounded-xl bg-emerald-50 dark:bg-emerald-900/30 text-emerald-600 dark:text-emerald-400">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
              </div>
              <h3 class="text-lg font-bold text-gray-800 dark:text-gray-100">{{ editingLocation ? 'Modifier' : 'Ajouter' }} un lieu</h3>
            </div>
            <button @click="locationModal = false" class="p-1.5 text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 hover:bg-gray-100 dark:hover:bg-slate-800 rounded-xl transition">
              <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
          </div>
          <form @submit.prevent="saveLocation" class="space-y-4">
            <div>
              <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1.5 uppercase tracking-wide">Nom *</label>
              <input v-model="locationForm.name" required class="w-full rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3.5 py-2.5 text-sm text-gray-800 dark:text-gray-200 placeholder-gray-400 dark:placeholder-gray-500 shadow-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 transition" placeholder="Nom du lieu" />
            </div>
            <div>
              <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1.5 uppercase tracking-wide">Type *</label>
              <select v-model="locationForm.type" required class="w-full rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3.5 py-2.5 text-sm text-gray-800 dark:text-gray-200 shadow-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 transition">
                <option value="service">Service</option>
                <option value="bureau">Bureau</option>
                <option value="entrepot">Entrepôt</option>
                <option value="salle">Salle</option>
              </select>
            </div>
            <div class="grid grid-cols-2 gap-3">
              <div>
                <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1.5 uppercase tracking-wide">Bâtiment</label>
                <input v-model="locationForm.building" class="w-full rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3.5 py-2.5 text-sm text-gray-800 dark:text-gray-200 placeholder-gray-400 dark:placeholder-gray-500 shadow-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 transition" placeholder="Bâtiment A, B..." />
              </div>
              <div>
                <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1.5 uppercase tracking-wide">Étage</label>
                <input v-model="locationForm.floor" class="w-full rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3.5 py-2.5 text-sm text-gray-800 dark:text-gray-200 placeholder-gray-400 dark:placeholder-gray-500 shadow-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 transition" placeholder="RDC, 1er..." />
              </div>
            </div>
            <label class="inline-flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl bg-gray-50 dark:bg-white/5 cursor-pointer select-none">
              <input type="checkbox" v-model="locationForm.is_active" class="rounded border-gray-300 dark:border-slate-700 text-blue-600 focus:ring-blue-500/20" />
              <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Actif</span>
            </label>
            <div class="flex justify-end gap-3 pt-3 border-t border-gray-100/80 dark:border-white/10">
              <button type="button" @click="locationModal = false" class="px-4 py-2 text-sm font-medium text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-slate-800 rounded-xl transition">Annuler</button>
              <button type="submit" class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium bg-blue-600 text-white rounded-xl hover:bg-blue-700 shadow-sm transition">Enregistrer</button>
            </div>
          </form>
        </div>
      </div>
    </transition>

    <ToastNotification />
  </app-layout>
</template>

<script>
import axios from 'axios';
import { Head } from '@inertiajs/vue3';
import AppLayout from '../AppLayout.vue';
import ToastNotification from '../../components/ToastNotification.vue';
import { showToast } from '../../stores/toast';

export default {
  components: { AppLayout, ToastNotification },
  data() {
    return {
      loading: true,
      categories: [], suppliers: [], locations: [],
      categoryModal: false, editingCategory: null, categoryForm: { name: '', description: '', is_active: true },
      supplierModal: false, editingSupplier: null, supplierForm: { name: '', contact_person: '', email: '', phone: '', is_active: true },
      locationModal: false, editingLocation: null, locationForm: { name: '', type: 'service', building: '', floor: '', is_active: true },
    };
  },
  methods: {
    async fetchAll() {
      this.loading = true;
      try {
        const [c, s, l] = await Promise.all([
          axios.get('/api/categories'), axios.get('/api/suppliers'), axios.get('/api/locations'),
        ]);
        this.categories = c.data.data;
        this.suppliers = s.data.data;
        this.locations = l.data.data;
      } catch { showToast({ type: 'error', message: 'Erreur de chargement des références.' }); }
      this.loading = false;
    },
    openCategoryModal(cat) {
      this.editingCategory = cat;
      this.categoryForm = cat ? { name: cat.name, description: cat.description || '', is_active: cat.is_active } : { name: '', description: '', is_active: true };
      this.categoryModal = true;
    },
    async saveCategory() {
      try {
        if (this.editingCategory) {
          await axios.put(`/api/categories/${this.editingCategory.id}`, this.categoryForm);
          showToast({ type: 'success', message: 'Catégorie mise à jour.' });
        } else {
          await axios.post('/api/categories', this.categoryForm);
          showToast({ type: 'success', message: 'Catégorie créée.' });
        }
        this.categoryModal = false;
        this.fetchAll();
      } catch (e) { showToast({ type: 'error', message: 'Erreur.' }); }
    },
    async deleteCategory(cat) {
      if (!confirm(`Supprimer la catégorie "${cat.name}" ?`)) return;
      try { await axios.delete(`/api/categories/${cat.id}`); showToast({ type: 'success', message: 'Supprimée.' }); this.fetchAll(); }
      catch (e) { showToast({ type: 'error', message: e.response?.data?.message || 'Erreur.' }); }
    },
    openSupplierModal(s) {
      this.editingSupplier = s;
      this.supplierForm = s ? { name: s.name, contact_person: s.contact_person || '', email: s.email || '', phone: s.phone || '', is_active: s.is_active } : { name: '', contact_person: '', email: '', phone: '', is_active: true };
      this.supplierModal = true;
    },
    async saveSupplier() {
      try {
        if (this.editingSupplier) {
          await axios.put(`/api/suppliers/${this.editingSupplier.id}`, this.supplierForm);
          showToast({ type: 'success', message: 'Fournisseur mis à jour.' });
        } else {
          await axios.post('/api/suppliers', this.supplierForm);
          showToast({ type: 'success', message: 'Fournisseur créé.' });
        }
        this.supplierModal = false;
        this.fetchAll();
      } catch (e) { showToast({ type: 'error', message: 'Erreur.' }); }
    },
    async deleteSupplier(s) {
      if (!confirm(`Supprimer le fournisseur "${s.name}" ?`)) return;
      try { await axios.delete(`/api/suppliers/${s.id}`); showToast({ type: 'success', message: 'Supprimé.' }); this.fetchAll(); }
      catch (e) { showToast({ type: 'error', message: e.response?.data?.message || 'Erreur.' }); }
    },
    openLocationModal(loc) {
      this.editingLocation = loc;
      this.locationForm = loc ? { name: loc.name, type: loc.type, building: loc.building || '', floor: loc.floor || '', is_active: loc.is_active } : { name: '', type: 'service', building: '', floor: '', is_active: true };
      this.locationModal = true;
    },
    async saveLocation() {
      try {
        if (this.editingLocation) {
          await axios.put(`/api/locations/${this.editingLocation.id}`, this.locationForm);
          showToast({ type: 'success', message: 'Lieu mis à jour.' });
        } else {
          await axios.post('/api/locations', this.locationForm);
          showToast({ type: 'success', message: 'Lieu créé.' });
        }
        this.locationModal = false;
        this.fetchAll();
      } catch (e) { showToast({ type: 'error', message: 'Erreur.' }); }
    },
    async deleteLocation(loc) {
      if (!confirm(`Supprimer le lieu "${loc.name}" ?`)) return;
      try { await axios.delete(`/api/locations/${loc.id}`); showToast({ type: 'success', message: 'Supprimé.' }); this.fetchAll(); }
      catch (e) { showToast({ type: 'error', message: e.response?.data?.message || 'Erreur.' }); }
    },
  },
  mounted() { this.fetchAll(); },
};
</script>
