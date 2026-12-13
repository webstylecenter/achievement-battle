<script setup>
import { computed } from 'vue'
const props = defineProps(['platform'])
const name = computed(() => (props.platform === 'playstation' ? 'PlayStation' : 'Steam'))
</script>
<template>
    <span class="source-badge" :title="name" :aria-label="name"
        ><img :src="'/assets/platforms/' + name.toLowerCase() + '.svg'" alt="" aria-hidden="true"
    /></span>
</template>
