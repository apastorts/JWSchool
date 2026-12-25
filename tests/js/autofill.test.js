import assert from 'node:assert/strict';
import { test } from 'node:test';
import { autofill, hasGaps } from '../../resources/js/autofill.js';

const part = (title, more) => ({ title, user: null, partner: null, only_role: null, only_sex: null, ...more });
const rule = (item, type) => ({ sex: type === 'ministry' ? item.only_sex : 'male', role: item.only_role });
const ROLES = { 1: 'Anciano', 2: 'Siervo Ministerial', 3: 'Publicador', 4: 'Publicador no bautizado', 5: 'Precursor' };
let next = 0;
const person = (sex, roles, date) => ({ id: ++next, sex, role_ids: roles, role: roles.map((id) => ROLES[id]).join(', '), last: date ? { date } : null });
const group = (count, ...args) => Array.from({ length: count }, () => person(...args));

const week = () => ({
    open: null,
    close: null,
    talks: {
        treasures: [part('1. El día de Jehová (10 mins.)'), part('2. Busquemos perlas escondidas (10 mins.)'), part('3. Lectura de la Biblia (4 mins.) Eze 8')],
        ministry: [part('4. Empecemos conversaciones (3 mins.) DE CASA EN CASA.'), part('5. Hagamos revisitas (4 mins.) Vuelves'), part('6. Explique sus creencias (5 mins.) Discurso. ijwbq 102')],
        christianLiving: [part('7. Imagina (15 mins.)'), part('8. Estudio bíblico de la congregación (30 mins.) wcg')],
    },
});
const run = (plan, people, random) => {
    const result = autofill(plan, people, rule, random);
    result.filled.forEach(({ owner, field, id }) => (owner[field] = id));
    return result;
};
const places = (plan) => [plan.open, plan.close, ...Object.values(plan.talks).flat().flatMap((item) => [item.user, item.partner])].filter(Boolean);
const by = (people) => (id) => people.find((one) => one.id === id);

test('a full week follows every rule, whatever the luck', () => {
    for (let i = 0; i < 200; i++) {
        const people = [...group(3, 'male', [1, 5]), ...group(2, 'male', [2]), ...group(10, 'male', [3]), ...group(3, 'male', [4]), ...group(12, 'female', [3])];
        const who = by(people);
        const plan = week();
        const { empty } = run(plan, people);
        const { treasures, ministry, christianLiving } = plan.talks;

        assert.equal(empty, 0);
        assert.equal(hasGaps(plan), false);
        assert.equal(new Set(places(plan)).size, 13, 'nobody has two assignments');
        for (const item of [...treasures, ...christianLiving]) assert.equal(who(item.user).sex, 'male');
        for (const id of [plan.open, plan.close, christianLiving[1].partner]) {
            assert.equal(who(id).sex, 'male');
            assert.ok(!who(id).role_ids.includes(4));
        }
        for (const item of ministry.slice(0, 2)) assert.equal(who(item.user).sex, who(item.partner).sex);
        assert.equal(who(ministry[2].user).sex, 'male');
        assert.equal(ministry[2].partner, null);
        assert.ok(who(christianLiving[1].user).role_ids.includes(1), 'an elder conducts the study');
        for (const item of [treasures[0], treasures[1], christianLiving[0]]) assert.ok(who(item.user).role_ids.some((id) => id < 3));
    }
});

test('whoever is already chosen stays, and is not chosen again', () => {
    const people = [...group(12, 'male', [3]), ...group(6, 'female', [3])];
    const plan = week();
    plan.open = people[0].id;
    plan.talks.ministry[0].user = people[12].id;
    run(plan, people);
    assert.equal(plan.open, people[0].id);
    assert.equal(plan.talks.ministry[0].user, people[12].id);
    assert.equal(by(people)(plan.talks.ministry[0].partner).sex, 'female');
    assert.equal(new Set(places(plan)).size, places(plan).length);
});

test('a part kept for a role or a sex goes to someone who has it among their roles', () => {
    const only = person('female', [3, 5]);
    const people = [...group(14, 'male', [3]), ...group(5, 'female', [3]), only];
    const plan = week();
    plan.talks.ministry = [part('4. A'), part('5. B', { only_role: 5, only_sex: 'female' })];
    const { empty } = run(plan, people);
    assert.equal(plan.talks.ministry[1].user, only.id);
    assert.equal(plan.talks.ministry[1].partner, null, 'nobody else has that role');
    assert.equal(empty, 1);
});

test('whoever has waited longest goes first', () => {
    const people = [person('male', [3], '2026-12-14'), person('male', [3], '2026-10-05'), person('male', [3], '2026-11-02')];
    const plan = { open: null, close: null, talks: { treasures: [part('1. A')] } };
    run(plan, people);
    assert.deepEqual([plan.talks.treasures[0].user, plan.open, plan.close], [people[1].id, people[2].id, people[0].id]);
});

test('a small group repeats, but never a woman in the parts for men', () => {
    const people = [...group(2, 'male', [3]), ...group(1, 'female', [3])];
    const plan = week();
    run(plan, people);
    assert.ok(Object.values(plan.talks).flat().every((item) => item.user && item.user !== item.partner));
    assert.equal(by(people)(plan.open).sex, 'male');

    const women = week();
    assert.ok(run(women, group(4, 'female', [3])).empty > 0);
    assert.deepEqual([women.open, women.close, women.talks.treasures[0].user], [null, null, null]);
});

test('the English programme is recognised too', () => {
    const people = [...group(8, 'male', [3]), ...group(4, 'female', [3])];
    const plan = { open: null, close: null, talks: { ministry: [part('5. Explaining Your Beliefs (5 min.) Talk. ijwbq 102')], christianLiving: [part('8. Congregation Bible Study (30 min.) wcg')] } };
    people[0].role = 'Regular Pioneer, Elder';
    run(plan, people);
    assert.equal(plan.talks.christianLiving[0].user, people[0].id);
    assert.ok(plan.talks.christianLiving[0].partner);
    assert.equal(plan.talks.ministry[0].partner, null);
});
