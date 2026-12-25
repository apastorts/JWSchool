/**
 * Draws a band of cloth on a canvas, one thread at a time.
 *
 * A person always gets the same motif (eight motifs in two colourings), so they
 * are easy to spot in the cloth. The section decides the colours.
 */
const WARP = { ground: '#dbe2ee', thread: '#8e9cba' };
const SHUTTLE = '#f2a900';

const COLORS = {
    prayer: { '.': '#23306f', '#': '#f2a900', o: '#ffffff' },
    treasures: { '.': '#b3124f', '#': '#f2a900', o: '#ffffff' },
    ministry: { '.': '#f2a900', '#': '#23306f', o: '#b3124f' },
    christianLiving: { '.': '#12805f', '#': '#f7d774', o: '#23306f' },
};

// The top left quarter of each motif. The rest is its reflection. Their centres
// are diamonds, rings and squares: no motif may contain a cross.
const QUARTERS = [
    ['.....#', '....##', '...##o', '..##oo', '.##oo#'],
    ['#.....', '##...#', '.##.##', '..##oo', '...#oo'],
    ['.#...#', '#.#.#.', '.#.#.o', '..#.oo', '.#.oo#'],
    ['#....#', '.#..#.', '..##..', '..##oo', '.#..o#'],
    ['...#..', '..#..#', '.#..#.', '#..#oo', '..#.o.'],
    ['...###', '..#...', '.#..##', '#..#oo', '#..#o#'],
    ['#...##', '.#.#..', '..#..o', '.#..oo', '#..ooo'],
    ['..#..#', '.#.#..', '..#..#', '#...oo', '##.#oo'],
];

const MOTIFS = QUARTERS.map((quarter) => {
    const top = quarter.map((row) => row + [...row.slice(0, 5)].reverse().join(''));
    return [...top, ...top.slice(0, 4).reverse()];
});

const WIDTH = 13;
const HEIGHT = 11;

const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');

function stitch(row, column, rows, people, most = 9) {
    // Two threads of trim close the band at both ends.
    if (row === 1 || row === rows - 2) return '#';
    if (row === 0 || row === rows - 1) return '.';

    const repeats = Math.min(most, Math.max(1, Math.floor((rows - 4) / HEIGHT)));
    const start = Math.floor((rows - repeats * HEIGHT) / 2);
    const inside = row - start;

    if (inside < 0 || inside >= repeats * HEIGHT) return '.';

    const y = (inside % HEIGHT) - 1;
    const x = ((column % WIDTH) + WIDTH) % WIDTH - 1;
    const index = Math.floor(column / WIDTH) + Math.floor(inside / HEIGHT);

    if (y < 0 || y > 8 || x < 0 || x > 10) return '.';

    const person = people[Math.abs(index) % people.length];
    const mark = MOTIFS[person % MOTIFS.length][y][x];
    const swapped = Math.floor(person / MOTIFS.length) % 2;

    return swapped ? { '#': 'o', o: '#', '.': '.' }[mark] : mark;
}

export class Band {
    constructor(canvas) {
        this.canvas = canvas;
        this.people = [];
        this.kind = 'prayer';
        this.solid = false;
        // Most rows of motifs in the band: longer parts have more.
        this.most = 9;
        this.progress = 0;
    }

    /** Shows the band as it is now, without moving. */
    set(kind, people, solid = false) {
        Object.assign(this, { kind, people, solid });
        this.progress = people.length || solid ? 1 : 0;
        cancelAnimationFrame(this.frame);
        this.resize();
    }

    /** Weaves a new person in, or takes the threads out. */
    change(people, duration = 720, delay = 0) {
        if (reduced.matches) {
            this.set(this.kind, people, this.solid);
            this.canvas.animate([{ opacity: 0.35 }, { opacity: 1 }], 160);
            return;
        }

        cancelAnimationFrame(this.frame);

        if (people.length) {
            this.before = this.progress > 0 ? this.copy() : null;
            this.people = people;
            this.cloth = this.draw();
            this.run(0, 1, duration, delay);
        } else {
            this.before = null;
            this.run(this.progress, 0, duration * 0.4, 0, () => (this.people = []));
        }
    }

    /** Fits the canvas again. A band that is being woven carries on. */
    resize() {
        const box = this.canvas.getBoundingClientRect();
        if (!box.width || !box.height) return;

        this.ratio = Math.min(window.devicePixelRatio || 1, 2);
        this.width = box.width;
        this.height = box.height;
        this.canvas.width = Math.round(box.width * this.ratio);
        this.canvas.height = Math.round(box.height * this.ratio);
        // Swatches and the narrow cloth of a phone use finer thread.
        this.cell = box.height < 50 || box.width < 80 ? 4 : 5;
        this.rows = Math.max(5, Math.round(box.height / this.cell));
        this.before = null;
        this.warp = this.sheet((context) => this.drawWarp(context));
        this.cloth = this.draw();
        this.paint();
    }

    run(from, to, duration, delay, done) {
        const start = performance.now() + delay;
        const step = (now) => {
            const time = Math.min(1, Math.max(0, (now - start) / duration));
            this.progress = from + (to - from) * (1 - (1 - time) ** 2);
            this.paint(time > 0 && time < 1);
            if (time < 1) {
                this.frame = requestAnimationFrame(step);
            } else {
                this.before = null;
                if (done) done();
            }
        };
        this.progress = from;
        this.paint();
        this.frame = requestAnimationFrame(step);
    }

    sheet(callback) {
        const canvas = document.createElement('canvas');
        canvas.width = this.canvas.width;
        canvas.height = this.canvas.height;
        const context = canvas.getContext('2d');
        callback(context);
        return canvas;
    }

    copy() {
        return this.sheet((context) => context.drawImage(this.canvas, 0, 0));
    }

    drawWarp(context) {
        context.scale(this.ratio, this.ratio);
        context.fillStyle = WARP.ground;
        context.fillRect(0, 0, this.width, this.height);
        context.fillStyle = WARP.thread;
        for (let x = 1; x < this.width; x += this.cell * 2) context.fillRect(x, 0, 1, this.height);
    }

    draw() {
        if (!this.people.length && !this.solid) return null;

        return this.sheet((context) => {
            const colors = COLORS[this.kind];
            const row = this.height / this.rows;
            const middle = Math.floor(this.width / this.cell / 2) - Math.floor(WIDTH / 2);
            context.scale(this.ratio, this.ratio);

            for (let r = 0; r < this.rows; r++) {
                for (let c = 0; c * this.cell < this.width; c++) {
                    const mark = this.solid ? '.' : stitch(r, c - middle, this.rows, this.people, this.most);
                    context.fillStyle = colors[mark];
                    context.fillRect(c * this.cell, r * row, this.cell + 0.5, row + 0.5);
                    // The shade between threads: over one, under the next.
                    context.fillStyle = (r + c) % 2 ? 'rgba(12,16,48,.17)' : 'rgba(255,255,255,.09)';
                    context.fillRect(c * this.cell, r * row, this.cell, row);
                }
                context.fillStyle = 'rgba(12,16,48,.13)';
                context.fillRect(0, (r + 1) * row - 0.75, this.width, 0.75);
            }
        });
    }

    paint(moving = false) {
        if (!this.warp) return;

        const context = this.canvas.getContext('2d');
        const { width, height } = this.canvas;
        context.drawImage(this.before || this.warp, 0, 0);
        if (!this.cloth || this.progress <= 0) return;

        // The shuttle lays a few threads on each pass, so the eye can follow it.
        const threads = Math.max(1, Math.round(this.rows / 7));
        const passes = Math.ceil(this.rows / threads);
        const pass = this.progress * passes;
        const done = Math.floor(pass);
        const row = (height / this.rows) * threads;
        const y = Math.min(height, Math.round(done * row));
        if (y > 0) context.drawImage(this.cloth, 0, 0, width, y, 0, 0, width, y);
        if (done >= passes) return;

        const part = Math.round((pass - done) * width);
        const right = done % 2;
        const x = right ? width - part : 0;
        const tall = Math.min(height - y, Math.max(1, Math.round(row)));
        if (part > 0) context.drawImage(this.cloth, x, y, part, tall, x, y, part, tall);

        if (moving) {
            const tip = right ? width - part : part;
            context.fillStyle = SHUTTLE;
            context.beginPath();
            context.ellipse(tip, y + tall / 2, 18 * this.ratio, 5 * this.ratio, 0, 0, Math.PI * 2);
            context.fill();
        }
    }
}

/** The tassels of a finished cloth: knotted bundles of thread with uneven ends. */
export function drawTassels(canvas) {
    const { width, height } = canvas.getBoundingClientRect();
    const ratio = Math.min(window.devicePixelRatio || 1, 2);
    const context = canvas.getContext('2d');
    canvas.width = Math.round(width * ratio);
    canvas.height = Math.round(height * ratio);
    context.scale(ratio, ratio);

    const threads = ['#d99200', '#f2a900', '#ffc02e', '#f2a900', '#c98500'];
    const step = 20;
    for (let x = step / 2, i = 0; x < width + step; x += step, i++) {
        threads.forEach((color, t) => {
            const side = t - 2;
            const end = height - 2 - ((i * 7 + t * 5) % 9);
            context.strokeStyle = color;
            context.lineWidth = 2.4;
            // From the hem into the knot, then loose down to the end.
            context.beginPath();
            context.moveTo(x + side * 4, 0);
            context.quadraticCurveTo(x + side * 3, 6, x + side * 1.3, 12);
            context.quadraticCurveTo(x + side * 3, 22, x + side * 2.6 + ((i + t) % 3) - 1, end);
            context.stroke();
        });
        context.fillStyle = '#b3124f';
        context.fillRect(x - 5, 10, 10, 5);
        context.fillStyle = 'rgba(12,16,48,.28)';
        context.fillRect(x - 5, 13.5, 10, 1.5);
    }
}

/** A saved week in small: one column of cloth for each part, bare where nobody is assigned. */
function drawWeek(canvas, parts) {
    const { width, height } = canvas.getBoundingClientRect();
    const ratio = Math.min(window.devicePixelRatio || 1, 2);
    const context = canvas.getContext('2d');
    canvas.width = Math.round(width * ratio);
    canvas.height = Math.round(height * ratio);
    context.scale(ratio, ratio);

    const cell = 2;
    const rows = Math.floor(height / cell);
    const wide = width / parts.length;

    parts.forEach(([kind, people], i) => {
        const left = Math.round(i * wide);
        const right = Math.round((i + 1) * wide) - 2;
        const columns = Math.ceil((right - left) / cell);
        context.save();
        context.beginPath();
        context.rect(left, 0, right - left, height);
        context.clip();
        context.fillStyle = WARP.ground;
        context.fillRect(left, 0, right - left, height);

        for (let c = 0; c < columns; c++) {
            if (!people.length) {
                context.fillStyle = WARP.thread;
                if (c % 2 === 0) context.fillRect(left + c * cell + 1, 0, 1, height);
                continue;
            }
            for (let r = 0; r < rows; r++) {
                context.fillStyle = COLORS[kind][stitch(r, c - Math.floor(columns / 2) + 6, rows, people)];
                context.fillRect(left + c * cell, r * cell, cell, cell);
                context.fillStyle = (r + c) % 2 ? 'rgba(12,16,48,.17)' : 'rgba(255,255,255,.09)';
                context.fillRect(left + c * cell, r * cell, cell, cell);
            }
        }
        context.restore();
    });
}

/** Cloth outside the planner: `<canvas data-cloth="ministry" data-people="3,8">`. */
export function hangCloths(root = document) {
    root.querySelectorAll('canvas[data-week]').forEach((canvas) => {
        new ResizeObserver(() => drawWeek(canvas, JSON.parse(canvas.dataset.week))).observe(canvas);
    });
    root.querySelectorAll('canvas[data-cloth]').forEach((canvas, index) => {
        const band = new Band(canvas);
        const people = (canvas.dataset.people || '').split(',').filter(Boolean).map(Number);

        if ('weave' in canvas.dataset && !reduced.matches) {
            band.set(canvas.dataset.cloth, []);
            band.change(people, 900, index * 110);
        } else {
            band.set(canvas.dataset.cloth, people);
        }

        let width = canvas.clientWidth;
        new ResizeObserver(() => {
            if (canvas.clientWidth === width) return;
            width = canvas.clientWidth;
            band.resize();
        }).observe(canvas);
    });
}
