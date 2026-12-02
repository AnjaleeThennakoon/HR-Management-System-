<!-- resources/js/pages/Departments/DepartmentsView.vue -->
<script setup>
import PageContainer from '@/Layouts/PageContainerLayout.vue'
import { Plus } from 'lucide-vue-next'
</script>

<template>
    <PageContainer
        title="Departments"
        subtitle="Organize company departments and teams."
    >
        <template #actions>
            <button class="inline-flex items-center gap-2 bg-primary text-white px-4 py-2 rounded-lg text-sm font-medium cursor-pointer hover:opacity-90 transition-opacity">
                <Plus class="w-4 h-4"></Plus>
                <span>Add Department</span>
            </button>
        </template>

        <div class="text-sm text-gray-600">
            Departments table will go here...
        </div>
    </PageContainer>
</template>
