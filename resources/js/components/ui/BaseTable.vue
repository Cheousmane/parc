<template>
  <div class="table-wrap" :style="{ borderRadius: rounded ? 'var(--radius-card)' : undefined }">
    <table class="table-modern">
      <thead>
        <tr>
          <th
            v-for="col in columns"
            :key="col.key"
            :style="{ width: col.width, textAlign: col.align || 'left' }"
            :scope="col.scope || 'col'"
          >
            {{ col.label }}
          </th>
        </tr>
      </thead>
      <tbody>
        <template v-if="loading">
          <tr v-for="n in (skeletonRows || 5)" :key="`sk-${n}`">
            <td v-for="col in columns" :key="col.key">
              <div class="skeleton" :style="{ height: '12px', width: col.skeletonWidth || '70%' }"></div>
            </td>
          </tr>
        </template>
        <tr v-else-if="!rows.length">
          <td :colspan="columns.length" class="text-center py-8" style="color: var(--ink-3)">
            {{ emptyText }}
          </td>
        </tr>
        <template v-else>
          <tr
            v-for="(row, rowIndex) in rows"
            :key="rowKey ? row[rowKey] : rowIndex"
            :class="{ 'cursor-pointer': clickable }"
            @click="clickable && $emit('row-click', row)"
          >
            <td
              v-for="col in columns"
              :key="col.key"
              :style="{ textAlign: col.align || 'left' }"
            >
              <slot :name="`cell-${col.key}`" :row="row" :value="row[col.key]" :index="rowIndex">
                {{ formatValue(row[col.key]) }}
              </slot>
            </td>
          </tr>
        </template>
      </tbody>
    </table>
  </div>
</template>

<script setup>
defineProps({
  columns: { type: Array, default: () => [] },
  rows: { type: Array, default: () => [] },
  loading: { type: Boolean, default: false },
  emptyText: { type: String, default: 'Aucune donnée.' },
  rowKey: { type: String, default: 'id' },
  clickable: { type: Boolean, default: false },
  skeletonRows: { type: Number, default: 5 },
  rounded: { type: Boolean, default: true },
});

defineEmits(['row-click']);

function formatValue(value) {
  if (value === null || value === undefined || value === '') return '—';
  return value;
}
</script>
