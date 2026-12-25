/*
 * Chooses someone for every empty place of a week. It only proposes: the
 * planner shows the result and the server checks the rules when it is saved.
 */
const plain = (value) => (value || '').normalize('NFD').replace(/\p{Diacritic}/gu, '').toLowerCase();

/* Roles are written by the congregation, so they are recognised by name. */
const ELDER = /\b(elder|anciano)\b/;
const SERVANT = /\b(ministerial servant|siervo ministerial)\b/;
const UNBAPTIZED = /\b(unbaptized|unbaptised|(no|sin) bautiza(r|do|da))\b/;

const STUDY = /congregation bible study|estudio biblico de la congregacion/;
const READING = /^[\d.\s]*(bible reading|lectura de la biblia)/;
const TALK = /\)\s*(talk|discurso)\b\s*\./;

/* Lower goes first. It is a preference: the rules of the part are apart. */
const suits = {
    study: (role) => (ELDER.test(role) ? 0 : SERVANT.test(role) ? 1 : UNBAPTIZED.test(role) ? 3 : 2),
    lead: (role) => (ELDER.test(role) || SERVANT.test(role) ? 0 : UNBAPTIZED.test(role) ? 2 : 1),
    baptized: (role) => (UNBAPTIZED.test(role) ? 1 : 0),
    anyone: () => 0,
};

function job(type, title) {
    const text = plain(title);
    if (type === 'ministry') return TALK.test(text) ? { suit: 'anyone', sex: 'male' } : { suit: 'anyone', helper: 'anyone', sameSex: true };
    if (STUDY.test(text)) return { suit: 'study', helper: 'baptized' };
    return { suit: type === 'treasures' && READING.test(text) ? 'anyone' : 'lead' };
}

/**
 * week:   { open, close, talks: { type: [part] } }
 * people: [{ id, sex, role, role_ids, last }]
 * rule:   (part, type) => ({ sex, role }), who can do a part
 * Returns { filled: [{ owner, field, id }], empty: places with nobody to do them }
 */
export function autofill(week, people, rule, random = Math.random) {
    const parts = Object.entries(week.talks).flatMap(([type, list]) => list.map((part) => ({ part, type })));
    const used = {};
    const use = (id) => id && (used[id] = (used[id] || 0) + 1);
    [week.open, week.close, ...parts.flatMap(({ part }) => [part.user, part.partner])].forEach(use);

    const luck = Object.fromEntries(people.map((person) => [person.id, random()]));
    const able = ({ sex, role }) => people.filter((person) => (!sex || person.sex === sex) && (!role || person.role_ids.includes(role)));
    const rank = (person, suit) => suits[suit](plain(person.role));

    const filled = [];
    let empty = 0;
    function fill(owner, field, only, suit, not = null) {
        const [best] = able(only)
            .filter((person) => person.id !== not)
            .sort(
                (a, b) =>
                    (used[a.id] || 0) - (used[b.id] || 0) ||
                    rank(a, suit) - rank(b, suit) ||
                    (a.last?.date || '').localeCompare(b.last?.date || '') ||
                    luck[a.id] - luck[b.id],
            );
        if (!best) return void empty++;
        use(best.id);
        filled.push({ owner, field, id: best.id });
        return best.id;
    }

    const tasks = parts.map(({ part, type }) => {
        const { suit, sex, helper, sameSex } = job(type, part.title);
        const only = rule(part, type);
        // A talk is for a man, unless the part was kept for women by hand.
        const who = { ...only, sex: only.sex || sex };
        return {
            only: who,
            suit,
            run() {
                const user = part.user || fill(part, 'user', who, suit, part.partner);
                if (!helper || part.partner || !user) return;
                const alike = sameSex && people.find((person) => person.id === user)?.sex;
                fill(part, 'partner', { ...only, sex: only.sex || alike }, helper, user);
            },
        };
    });
    for (const field of ['open', 'close']) {
        const only = { sex: 'male' };
        tasks.push({ only, suit: 'baptized', run: () => week[field] || fill(week, field, only, 'baptized') });
    }

    // Parts that few people can do choose first, and then those that ask for a role.
    const order = ['study', 'lead', 'baptized', 'anyone'];
    tasks
        .map((task) => ({ ...task, few: able(task.only).length }))
        .sort((a, b) => a.few - b.few || order.indexOf(a.suit) - order.indexOf(b.suit))
        .forEach((task) => task.run());

    return { filled, empty };
}

/** Whether a week has a place that the button would fill. */
export function hasGaps(week) {
    return !week.open || !week.close || Object.entries(week.talks).some(([type, list]) => list.some((part) => !part.user || (!part.partner && job(type, part.title).helper)));
}
