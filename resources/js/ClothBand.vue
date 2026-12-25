<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Band } from './weave';

const props = defineProps({
    kind: String,
    people: { type: Array, default: () => [] },
    solid: Boolean,
    minutes: { type: Number, default: 0 },
    // Milliseconds to wait before weaving when the page opens. Nothing: already woven.
    delay: { type: Number, default: null },
});

const canvas = ref(null);
let band;
let observer;
let size = '';

const measure = () => `${canvas.value.clientWidth}x${canvas.value.clientHeight}`;

onMounted(() => {
    band = new Band(canvas.value);
    const length = () => (band.most = Math.max(1, Math.ceil(props.minutes / 10)));
    length();
    watch(() => props.minutes, () => (length(), band.resize()));
    if (props.delay !== null && props.people.length) {
        band.set(props.kind, []);
        band.change(props.people, 480, props.delay);
    } else {
        band.set(props.kind, props.people, props.solid);
    }
    size = measure();
    observer = new ResizeObserver(() => {
        if (measure() === size) return;
        size = measure();
        // Only refit: choosing someone can change the row's height while it weaves.
        band.resize();
    });
    observer.observe(canvas.value);
});

onBeforeUnmount(() => observer?.disconnect());

watch(() => props.people.join(), () => band.change([...props.people], 720, 120));
</script>

<template>
    <canvas ref="canvas" class="band" aria-hidden="true"></canvas>
</template>
