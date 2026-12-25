<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue';
import { drawTassels } from './weave';
import ClothBand from './ClothBand.vue';
import PersonPicker from './PersonPicker.vue';
import { autofill, hasGaps } from './autofill';

const props = defineProps({ data: Object, text: Object });
const text = props.text.planner;
const locale = document.documentElement.lang;
const TYPES = ['treasures', 'ministry', 'christianLiving'];

let uid = 0;
const make = (part) => ({ uid: ++uid, title: '', user: null, partner: null, only_role: null, only_sex: null, ...part });

const week = reactive({
    ...props.data.week,
    talks: Object.fromEntries(TYPES.map((type) => [type, props.data.week.talks[type].map(make)])),
});

const names = Object.fromEntries(props.data.people.map((person) => [person.id, person]));
const parts = computed(() => TYPES.flatMap((type) => week.talks[type].map((part) => ({ part, type }))));
const missing = computed(() => [week.open, week.close, ...parts.value.map(({ part }) => part.user)].filter((id) => !id).length);

/* What was saved, to know what is not yet. */
const snapshot = () => JSON.stringify([week.open, week.close, TYPES.map((type) => week.talks[type].map(({ title, user, partner, only_role, only_sex }) => [title, user, partner, only_role, only_sex]))]);
const saved = ref(snapshot());
const dirty = computed(() => snapshot() !== saved.value);
const touched = reactive(new Set());

const headline = computed(() => {
    if (!parts.value.length) return text.no_programme;
    if (!missing.value) return text.complete;
    return missing.value === 1 ? text.missing_one : text.missing.replace(':count', missing.value);
});

/* Dates are plain days, so they are read and written in UTC. */
const day = (date) => new Date(`${date}T00:00:00Z`);
const range = (() => {
    const start = day(props.data.date);
    const end = new Date(+start + 6 * 864e5);
    return new Intl.DateTimeFormat(locale, { dateStyle: 'long', timeZone: 'UTC' }).formatRange(start, end);
})();
const ago = (date) => {
    const weeks = Math.round((day(props.data.date) - day(date)) / (7 * 864e5));
    return new Intl.RelativeTimeFormat(locale).format(-Math.max(1, weeks), 'week');
};

/* "3. Bible Reading (4 min.) Eze 8:7-18" is shown as a title and its details. */
function split(title) {
    const match = title.match(/^(.*?)\s*\((\d+)\s*min[a-z]*\.?\)\s*(.*)$/s);
    return match ? { name: match[1], minutes: Number(match[2]), rest: match[3] } : { name: title, minutes: 0, rest: '' };
}
// Room for two people from the start, so choosing one does not move the page.
const tall = (part) => `${Math.max(84, 72 + Math.min(split(part.title).minutes, 30) * 3.6)}px`;
const opening = (index) => (document.referrer.includes('/login') || week.state === 'saved' ? index * 28 : null);

/* Who can do each part. The server checks the same rules when it saves. */
const roleNames = Object.fromEntries(props.data.roles.map((role) => [role.id, role.name]));
const menOnly = (type) => props.data.men_only.includes(type);
const PRAYER = { sex: 'male', role: null };
const rule = (part, type) => (part === week ? PRAYER : { sex: menOnly(type) ? 'male' : part.only_sex, role: part.only_role });
const describe = ({ sex, role }) => [sex && text[`only_${sex}`], role && text.only_role.replace(':role', roleNames[role])].filter(Boolean).join(', ');
function problem(part, type, id, title = split(part.title || '').name || text.untitled) {
    const person = names[id];
    if (!person) return '';
    const { sex, role } = rule(part, type);
    const broken = describe({ sex: person.sex !== sex && sex, role: !person.role_ids.includes(role) && role });
    return broken && text.not_allowed.replace(':name', person.name).replace(':part', title).replace(':rule', broken);
}
const prayerProblem = (field) => problem(week, 'prayer', week[field], props.text.roles[field]);
const problems = computed(() => [prayerProblem('open'), ...parts.value.flatMap(({ part, type }) => [part.user, part.partner].map((id) => problem(part, type, id))), prayerProblem('close')].filter(Boolean));

/* Choosing people */
const picker = ref(null);
const busy = computed(() => {
    const list = {};
    const add = (id, title) => id && (list[id] = list[id] || []).push(title);
    add(week.open, props.text.roles.open);
    parts.value.forEach(({ part }) => [part.user, part.partner].forEach((id) => add(id, split(part.title).name)));
    add(week.close, props.text.roles.close);
    return list;
});
const helper = (type) => (type === 'ministry' ? text.partner : text.reader);

function choose(event, owner, field, kind, title, label = text.choose) {
    const only = rule(owner, kind);
    picker.value.open({ owner, field, kind, label, part: title, current: owner[field], only, onlyText: owner === week ? '' : describe(only) }, event.currentTarget);
}
function pick({ owner, field }, id) {
    if (owner[field] === id) return;
    owner[field] = id;
    if (field === 'user' && !id) owner.partner = null;
    touched.add(owner === week ? field : owner.uid);
}

/* Choosing everyone who is missing at once. It can be undone until it is closed. */
const gaps = computed(() => parts.value.length > 0 && hasGaps(week));
function fill() {
    const { filled, empty } = autofill(week, props.data.people, rule);
    filled.forEach(({ owner, field, id }) => pick({ owner, field }, id));
    if (!filled.length) return say(text.filled_some, true);
    say(empty ? text.filled_some : text.filled, false, () => {
        // Whoever was changed by hand afterwards stays.
        filled.filter(({ owner, field, id }) => owner[field] === id).forEach(({ owner, field }) => (owner[field] = null));
        if (!dirty.value) touched.clear();
    });
}

/* Changing the programme */
const editing = ref(null);
async function edit(part) {
    editing.value = part.uid;
    await nextTick();
    document.getElementById(`title-${part.uid}`)?.focus();
}
function add(type) {
    week.talks[type].push(make());
    edit(week.talks[type].at(-1));
}
function remove(type, part) {
    week.talks[type].splice(week.talks[type].indexOf(part), 1);
}

/* Saving */
const clean = computed(() => !dirty.value && week.state === 'saved');
const saving = ref(false);
const notice = ref(null);
let timer;
function say(message, wrong = false, undo = null) {
    clearTimeout(timer);
    notice.value = { message, wrong, undo };
    if (!wrong && !undo) timer = setTimeout(() => (notice.value = null), 5000);
}

async function request(url, body) {
    const response = await fetch(url, {
        method: 'POST',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
        },
        body: JSON.stringify(body || {}),
    });
    if ([401, 419].includes(response.status)) throw Object.assign(new Error(text.expired), { shown: true });
    if (response.status === 422) {
        const { errors } = await response.json();
        throw Object.assign(new Error(Object.values(errors).flat().join(' ')), { shown: true });
    }
    if (!response.ok) throw new Error();
    return response.status === 204 ? null : response.json();
}

async function save() {
    if (saving.value) return false;
    if (problems.value.length) {
        say(problems.value.join(' '), true);
        return false;
    }
    saving.value = true;
    const now = snapshot();
    const id = (value) => (value ? { id: value } : null);
    try {
        const { data } = await request('/meeting/save', {
            meetingDate: props.data.date,
            meeting_id: week.id,
            open: id(week.open),
            close: id(week.close),
            talks: Object.fromEntries(TYPES.map((type) => [type, week.talks[type].map((part) => ({ title: part.title, user: id(part.user), partner: id(part.partner), only_role: part.only_role, only_sex: part.only_sex }))])),
        });
        week.id = data.id;
        week.state = 'saved';
        saved.value = now;
        touched.clear();
        editing.value = null;
        say(text.saved);
        return true;
    } catch (error) {
        say(error.shown ? error.message : text.not_saved, true);
        return false;
    } finally {
        saving.value = false;
    }
}

async function openPdf() {
    const tab = window.open('', '_blank');
    if ((week.id && !dirty.value) || (await save())) {
        const url = `/meeting/pdf/${week.id}`;
        if (tab) tab.location = url;
        else window.location.href = url;
    } else {
        tab?.close();
    }
}

/* Sending: always shows who will get an email first. */
const sender = ref(null);
const sending = ref(false);
const recipients = computed(() => {
    const list = new Map();
    parts.value.forEach(({ part, type }) => {
        const title = split(part.title).name;
        [[part.user, title], [part.partner, `${title} (${helper(type).toLowerCase()})`]].forEach(([id, label]) => {
            if (!id || !names[id]) return;
            if (!list.has(id)) list.set(id, { ...names[id], titles: [] });
            list.get(id).titles.push(label);
        });
    });
    return [...list.values()];
});
const emails = computed(() => recipients.value.reduce((sum, person) => sum + person.titles.length, 0));

function review() {
    if (problems.value.length) say(problems.value.join(' '), true);
    else sender.value.showModal();
}

async function send() {
    sending.value = true;
    try {
        if ((dirty.value || !week.id) && !(await save())) return sender.value.close();
        await request(`/meeting/send/${week.id}`);
        say(text.sent.replace(':count', emails.value));
    } catch (error) {
        say(error.shown ? error.message : text.not_sent, true);
    } finally {
        sending.value = false;
        sender.value.close();
    }
}

const eraser = ref(null);
const token = document.querySelector('meta[name=csrf-token]').content;

/* The last missing band finishes the cloth. */
const finished = ref(false);
watch(missing, (now, before) => {
    finished.value = now === 0 && before > 0;
});

let tassels;
function tie(canvas) {
    tassels?.disconnect();
    if (!canvas) return;
    tassels = new ResizeObserver(() => drawTassels(canvas));
    tassels.observe(canvas);
}

let leaving = false;
const guard = (event) => {
    if (dirty.value && !leaving) event.preventDefault();
};
onMounted(() => window.addEventListener('beforeunload', guard));
onBeforeUnmount(() => window.removeEventListener('beforeunload', guard));
</script>

<template>
    <div class="planner" :class="{ finished }">
        <div class="title">
            <div class="beam" aria-hidden="true"></div>
            <div class="title-text">
                <h1>
                    <Transition name="count" mode="out-in"><span :key="headline">{{ headline }}</span></Transition>
                </h1>
                <p>{{ range }}</p>
                <button v-if="gaps" type="button" class="second fill" :disabled="saving" @click="fill">{{ text.fill }}</button>
            </div>
            <div class="actions">
                <button type="button" class="quiet" :disabled="!parts.length || saving" @click="openPdf">PDF</button>
                <button type="button" class="send" :class="clean ? 'main' : 'second'" :disabled="!emails || saving" @click="review">{{ text.send }}</button>
                <button type="button" class="save" :class="clean ? 'quiet' : 'main'" :disabled="saving || clean || !parts.length" @click="save">
                    {{ saving ? text.saving : clean ? text.saved_short : text.save }}
                </button>
            </div>
        </div>

        <div v-if="!parts.length" class="empty">
            <p>{{ text.empty }}</p>
            <code>php artisan get:midweek {{ data.date }} {{ locale }}</code>
            <p>{{ text.empty_by_hand }}</p>
        </div>

        <div class="row" style="--tall: 60px">
            <div class="cloth">
                <ClothBand kind="prayer" :people="week.open ? [week.open] : []" :delay="opening(0)" />
                <Transition name="shuttle"><i v-if="touched.has('open')" class="shuttle" :title="text.unsaved"></i></Transition>
            </div>
            <p class="part">{{ props.text.roles.open }}</p>
            <div class="slots">
                <button type="button" :class="week.open ? 'person' : 'choose'" :aria-label="`${props.text.roles.open}: ${names[week.open]?.name || text.choose}`" @click="choose($event, week, 'open', 'prayer', props.text.roles.open)">
                    {{ names[week.open]?.name || text.choose }}
                </button>
                <small v-if="prayerProblem('open')" class="problem">{{ prayerProblem('open') }}</small>
            </div>
        </div>

        <section v-for="(type, s) in TYPES" :key="type" :class="`section ${type}`">
            <div class="row heading">
                <div class="cloth"><ClothBand :kind="type" solid /></div>
                <h2>{{ props.text.sections[type] }} <small v-if="menOnly(type)">{{ text.only_male }}</small></h2>
                <button type="button" class="quiet add" @click="add(type)">
                    <svg viewBox="0 0 20 20" aria-hidden="true"><path d="M10 4v12M4 10h12" /></svg>{{ text.add_part }}
                </button>
            </div>
            <TransitionGroup name="part">
                <div v-for="(part, i) in week.talks[type]" :key="part.uid" class="row" :style="{ '--tall': tall(part) }">
                    <div class="cloth">
                        <ClothBand :kind="type" :people="[part.user, part.partner].filter(Boolean)" :minutes="split(part.title).minutes" :delay="opening(1 + s * 3 + i)" />
                        <Transition name="shuttle"><i v-if="touched.has(part.uid)" class="shuttle" :title="text.unsaved"></i></Transition>
                    </div>
                    <div v-if="editing === part.uid" class="part editing">
                        <label :for="`title-${part.uid}`">{{ text.part_title }}</label>
                        <textarea :id="`title-${part.uid}`" v-model="part.title" rows="3" maxlength="255" @keydown.enter.prevent="editing = null" @keydown.esc="editing = null"></textarea>
                        <fieldset>
                            <legend>{{ text.who }}</legend>
                            <select v-model="part.only_role" :aria-label="text.role">
                                <option :value="null">{{ text.any_role }}</option>
                                <option v-for="role in data.roles" :key="role.id" :value="role.id">{{ text.only_role.replace(':role', role.name) }}</option>
                            </select>
                            <p v-if="menOnly(type)">{{ text.only_male }}</p>
                            <select v-else v-model="part.only_sex" :aria-label="text.sex">
                                <option :value="null">{{ text.any_sex }}</option>
                                <option value="male">{{ text.only_male }}</option>
                                <option value="female">{{ text.only_female }}</option>
                            </select>
                        </fieldset>
                        <div>
                            <button type="button" class="second" @click="editing = null">{{ text.done }}</button>
                            <button type="button" class="quiet remove" @click="remove(type, part)">{{ text.remove_part }}</button>
                        </div>
                    </div>
                    <div v-else class="part">
                        <strong>{{ split(part.title).name || text.untitled }}</strong>
                        <button type="button" class="icon" :aria-label="`${text.edit}: ${split(part.title).name}`" @click="edit(part)">
                            <svg viewBox="0 0 20 20"><path d="M4 16l.8-3.6L13 4.2l2.8 2.8-8.2 8.2L4 16zM11.4 5.8l2.8 2.8" /></svg>
                        </button>
                        <small v-if="split(part.title).minutes">{{ split(part.title).minutes }} min<template v-if="split(part.title).rest">. {{ split(part.title).rest }}</template></small>
                        <small v-if="part.only_role || (part.only_sex && !menOnly(type))" class="only">{{ describe({ sex: !menOnly(type) && part.only_sex, role: part.only_role }) }}</small>
                    </div>
                    <div class="slots">
                        <button type="button" :class="part.user ? 'person' : 'choose'" :aria-label="`${split(part.title).name}: ${names[part.user]?.name || text.choose}`" @click="choose($event, part, 'user', type, split(part.title).name)">
                            {{ names[part.user]?.name || text.choose }}
                        </button>
                        <button v-if="part.user || part.partner" type="button" :class="part.partner ? 'person helper' : 'quiet helper'" :aria-label="`${split(part.title).name}, ${helper(type)}: ${names[part.partner]?.name || text.choose}`" @click="choose($event, part, 'partner', type, split(part.title).name, helper(type))">
                            <template v-if="part.partner"><small>{{ helper(type) }}</small> {{ names[part.partner]?.name }}</template>
                            <template v-else>+ {{ helper(type) }}</template>
                        </button>
                        <template v-for="id in [part.user, part.partner]" :key="id">
                            <small v-if="problem(part, type, id)" class="problem">{{ problem(part, type, id) }}</small>
                        </template>
                    </div>
                </div>
            </TransitionGroup>
        </section>

        <div class="row last" style="--tall: 60px">
            <div class="cloth">
                <ClothBand kind="prayer" :people="week.close ? [week.close] : []" :delay="opening(11)" />
                <Transition name="shuttle"><i v-if="touched.has('close')" class="shuttle" :title="text.unsaved"></i></Transition>
            </div>
            <p class="part">{{ props.text.roles.close }}</p>
            <div class="slots">
                <button type="button" :class="week.close ? 'person' : 'choose'" :aria-label="`${props.text.roles.close}: ${names[week.close]?.name || text.choose}`" @click="choose($event, week, 'close', 'prayer', props.text.roles.close)">
                    {{ names[week.close]?.name || text.choose }}
                </button>
                <small v-if="prayerProblem('close')" class="problem">{{ prayerProblem('close') }}</small>
            </div>
        </div>
        <div class="foot">
            <div class="fringe" aria-hidden="true"><canvas v-if="!missing && parts.length" :ref="tie"></canvas></div>
            <button v-if="week.id" type="button" class="quiet remove" @click="eraser.showModal()">{{ text.delete }}</button>
        </div>

        <PersonPicker ref="picker" :people="data.people" :roles="data.roles" :busy="busy" :text="text" :ago="ago" @pick="pick" />

        <dialog ref="sender" class="sheet" aria-labelledby="send-title" @click.self="sending || sender.close()">
            <div>
                <h2 id="send-title">{{ text.send_title }}</h2>
                <p>{{ missing ? `${text.send_text} ${headline}.` : text.send_text }}</p>
                <ul class="recipients">
                    <li v-for="person in recipients" :key="person.id">
                        <strong>{{ person.name }}</strong><span>{{ person.email }}</span>
                        <small v-for="title in person.titles" :key="title">{{ title }}</small>
                    </li>
                </ul>
                <footer>
                    <button type="button" class="quiet" :disabled="sending" @click="sender.close()">{{ text.cancel }}</button>
                    <button type="button" class="main" :disabled="sending" @click="send">{{ sending ? text.sending : (emails === 1 ? text.send_one : text.send_many.replace(':count', emails)) }}</button>
                </footer>
            </div>
        </dialog>

        <dialog ref="eraser" class="sheet" aria-labelledby="delete-title" @click.self="eraser.close()">
            <form method="POST" :action="`/meeting/delete/${week.id}`" @submit="leaving = true">
                <input type="hidden" name="_token" :value="token" /><input type="hidden" name="_method" value="DELETE" />
                <h2 id="delete-title">{{ text.delete_title }}</h2>
                <p>{{ text.delete_text }}</p>
                <footer>
                    <button type="button" class="quiet" @click="eraser.close()">{{ text.cancel }}</button>
                    <button type="submit" class="main">{{ text.delete }}</button>
                </footer>
            </form>
        </dialog>

        <div class="notice" role="status" aria-live="polite">
            <Transition name="notice">
                <p v-if="notice" :class="{ wrong: notice.wrong }">
                    {{ notice.message }}
                    <button v-if="notice.undo" type="button" class="undo" @click="notice.undo(), (notice = null)">{{ text.undo }}</button>
                    <button type="button" class="icon" :aria-label="text.close" @click="notice = null"><svg viewBox="0 0 20 20"><path d="M4.5 4.5l11 11M15.5 4.5l-11 11" /></svg></button>
                </p>
            </Transition>
        </div>
    </div>
</template>
