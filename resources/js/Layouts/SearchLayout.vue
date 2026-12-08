<script setup>
import { ref } from 'vue'
import AutoComplete from 'primevue/autocomplete'

const selectedValue = defineModel()

const props = defineProps({
    options: {
        type: Array,
        default: () => [],
    },
    labelField: {
        type: String,
        default: 'label',
    },
    placeholder: {
        type: String,
        default: 'Type to search...',
    },
})

const suggestions = ref([])

const search = (event) => {
    const query = (event.query || '').toLowerCase()

    suggestions.value = props.options.filter((item) => {
        const text = String(item[props.labelField] || '').toLowerCase()
        return text.includes(query)
    })
}
</script>

<template>
    <AutoComplete
        v-model="selectedValue"
        :suggestions="suggestions"
        :optionLabel="labelField"
        :placeholder="placeholder"
        dropdown
        fluid
        @complete="search"
    />
</template>
