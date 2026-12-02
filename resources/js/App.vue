<script setup>
import { RouterLink, RouterView } from 'vue-router'
import HelloWorld from '@/components/HelloWorld.vue'
</script>

<template>
    <header>
        <div class="wrapper">
            <HelloWorld msg="You did it!"></HelloWorld>

            <nav>
                <RouterLink to="/">Home</RouterLink>
            </nav>
        </div>
    </header>

    <RouterView></RouterView>
</template>

