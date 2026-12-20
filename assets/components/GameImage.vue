<script setup>
defineProps(['src', 'icon'])
const fallback = '/assets/game-fallback.svg'
function replace(img, icon) {
    if (img.getAttribute('src') === fallback) return
    img.src = icon && img.src !== icon ? icon : fallback
}
</script>
<template>
    <img :key="src" :src="src || fallback" alt="" loading="lazy" @error="replace($event.target, icon)" />
</template>
