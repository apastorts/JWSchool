<script setup>
import { computed, nextTick, ref } from 'vue';
import ClothBand from './ClothBand.vue';

const props = defineProps({ people: Array, roles: Array, busy: Object, text: Object, ago: Function });
const emit = defineEmits(['pick']);

const dialog = ref(null);
const search = ref('');
const role = ref(null);
const sex = ref(null);
const target = ref(null);
const place = ref({});

const plain = (value) => value.normalize('NFD').replace(/\p{Diacritic}/gu, '').toLowerCase();

const found = computed(() => {
    const words = plain(search.value).split(/\s+/).filter(Boolean);
    const only = target.value?.only || {};
    return props.people
        // The rules of the part first, then what the user filters.
        .filter((person) => (!only.sex || person.sex === only.sex) && (!only.role || person.role_ids.includes(only.role)))
        .filter((person) => (!sex.value || person.sex === sex.value) && (!role.value || person.role_ids.includes(role.value)))
        .filter((person) => words.every((word) => plain(person.name).includes(word)))
        // Free this week first, and among them whoever has waited longest.
        .sort((a, b) => !!props.busy[a.id] - !!props.busy[b.id] || (a.last?.date || '').localeCompare(b.last?.date || ''));
});

function clear() {
    search.value = '';
    role.value = sex.value = null;
}

async function open(slot, button) {
    target.value = slot;
    clear();
    const box = button.getBoundingClientRect();
    const width = 420;
    const height = Math.min(560, window.innerHeight - 32);
    place.value = {
        '--left': `${Math.max(16, Math.min(box.right - width, window.innerWidth - width - 16))}px`,
        '--top': `${Math.max(16, Math.min(box.bottom + 8, window.innerHeight - height - 16))}px`,
        '--height': `${height}px`,
    };
    await nextTick();
    dialog.value.showModal();
    dialog.value.querySelector('.people').scrollTop = 0;
    // On a phone the keyboard would cover the list, so it waits for a tap.
    if (window.matchMedia('(hover: hover)').matches) dialog.value.querySelector('input').focus();
    else dialog.value.querySelector('header button').focus();
}

function choose(id) {
    dialog.value.close();
    emit('pick', target.value, id);
}

function move(event, step) {
    const items = [...dialog.value.querySelectorAll('.people button')];
    const next = items[items.indexOf(document.activeElement) + step];
    event.preventDefault();
    if (next) next.focus();
    else if (step < 0) dialog.value.querySelector('input').focus();
}

defineExpose({ open });
</script>

<template>
    <dialog
        ref="dialog"
        class="picker"
        :style="place"
        aria-labelledby="picker-title"
        @click.self="dialog.close()"
        @keydown.down="move($event, 1)"
        @keydown.up="move($event, -1)"
    >
        <div v-if="target" class="picker-inside">
            <header>
                <h2 id="picker-title">{{ target.label }}</h2>
                <button type="button" class="icon" :aria-label="text.close" @click="dialog.close()">
                    <svg viewBox="0 0 20 20"><path d="M4.5 4.5l11 11M15.5 4.5l-11 11" /></svg>
                </button>
            </header>
            <p class="for">{{ target.part }} <strong v-if="target.onlyText">{{ target.onlyText }}</strong></p>
            <input
                v-model="search"
                type="search"
                :placeholder="text.search"
                :aria-label="text.search"
                @keydown.enter.prevent="found.length && search && choose(found[0].id)"
            />
            <div v-if="!target.only.role || !target.only.sex" class="narrow-down">
                <select v-if="!target.only.role" v-model="role" :aria-label="text.role">
                    <option :value="null">{{ text.any_role }}</option>
                    <option v-for="option in roles" :key="option.id" :value="option.id">{{ option.name }}</option>
                </select>
                <select v-if="!target.only.sex" v-model="sex" :aria-label="text.sex">
                    <option :value="null">{{ text.any_sex }}</option>
                    <option value="male">{{ text.men }}</option>
                    <option value="female">{{ text.women }}</option>
                </select>
            </div>
            <ul class="people">
                <li v-for="person in found" :key="person.id">
                    <button type="button" :aria-pressed="person.id === target.current" @click="choose(person.id)">
                        <ClothBand class="swatch" :kind="target.kind" :people="[person.id]" />
                        <span class="who">
                            <span class="line"><strong>{{ person.name }}</strong><span class="role">{{ person.role }}</span></span>
                            <small v-if="busy[person.id]" class="busy">{{ text.this_week }}: {{ busy[person.id].join(', ') }}</small>
                            <small v-else-if="person.last" :title="person.last.title">{{ text.last }}: {{ ago(person.last.date) }}, {{ person.last.title }}</small>
                            <small v-else>{{ text.never }}</small>
                        </span>
                    </button>
                </li>
                <li v-if="!found.length" class="none">
                    {{ text.nobody_found }}
                    <button v-if="search || role || sex" type="button" class="second" @click="clear">{{ text.show_all }}</button>
                    <a v-else href="/user/create">{{ text.add_person }}</a>
                </li>
            </ul>
            <button v-if="target.current" type="button" class="quiet remove" @click="choose(null)">{{ text.take_out }}</button>
        </div>
    </dialog>
</template>
