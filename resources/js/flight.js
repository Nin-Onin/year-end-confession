/*
 * The way of the paper plane, and the dashed line behind it (SPEC.md, section 9).
 */

import { between, part } from './motion';
import { BALANCE, LENGTH, WIDTH } from './paper-plane';

const DASH = 7;
const GAP = 8;
// Each curve is cut into this many pieces.
const STEPS = 60;
// Its nose follows the line between two points this far before and behind it, so it turns softly.
const TURNS_WITHIN = 10;

/** Plans it for a screen of this size, from the slip that was written on to the one to land on. */
export function planFlight(screen, written, slip, [leavingTrail, landingTrail]) {
    const { clientWidth: width, clientHeight: height } = screen;
    const sky = slip.offsetTop;
    const middle = { x: width / 2, y: height / 2 };
    const paper = Math.min((0.74 * width) / WIDTH, (0.64 * height) / LENGTH, 1.35);
    // It lifts off from where it was written. Most of it has to be on the screen.
    const place = written.getBoundingClientRect();
    const lying = Math.min(place.width / WIDTH, 1.3 * paper);
    const from = {
        x: place.left + place.width / 2,
        y: Math.min(Math.max(place.top + (LENGTH / 2) * lying, 0.3 * height), 0.7 * height),
    };
    const plane = Math.min(0.31 * slip.offsetWidth, 1.1 * sky, 156) / LENGTH;
    // Before it leaves, it sinks a little, like someone who bends their knees.
    const sinks = 0.035 * height;
    // On the slip, its nose ends up near the right corner.
    const stopsAt = slip.offsetLeft + slip.offsetWidth - 16 - 0.9 * BALANCE * plane;
    const slides = 0.24 * LENGTH * plane;

    // It gets faster and faster.
    const leaves = along(wayOut(width, height, middle.x, middle.y + sinks), (way) => 0.14 + 2.2 * way);
    // It's slower at the top of its loop, and in the end it slides until it stands still.
    const lands = along(
        wayBack(width, sky, slip, stopsAt - slides, slides, -0.4 * LENGTH * plane),
        (way, y) => (0.62 + (0.38 * y) / sky) * Math.sqrt(1 - part([0.8, 1], way)),
    );

    leavingTrail.setAttribute('d', leaves.path);
    landingTrail.setAttribute('d', lands.path);

    return {
        sizes: { paper, plane },
        slipComesFrom: height - sky + 40,
        touchesAfter: lands.partAt(lands.length - slides),
        start: (lifted, opens) => ({
            x: between(from.x, middle.x, lifted),
            y: between(from.y, middle.y, lifted) + sinks * opens,
            size: between(lying, paper, lifted),
        }),
        leaves: leaves.at,
        lands: lands.at,

        /** The first line fades once the plane is back. The other one stays. */
        drawTrails(leaving, landing) {
            drawTrail(leavingTrail, leaves.at(leaving).way - 0.18 * LENGTH * paper, 1 - part([0.02, 0.2], landing));
            drawTrail(landingTrail, lands.at(landing).way - 0.42 * LENGTH * plane, 1);
        },
    };
}

/*
 * Both ways, as curves: where it starts, and then the two handles and the end of each curve. One
 * without its first handle goes on as smoothly as the last one came.
 */

/** Up and away, over the top right corner. */
const wayOut = (width, height, x, y) => [
    [x, y],
    [[x, 0.2 * height], [0.62 * width, 0.1 * height], [width + 120, -0.06 * height]],
];

/** From the left, once around, over a last small hill and down on the edge of the slip. */
function wayBack(width, sky, slip, touchesAt, slides, start) {
    const radius = Math.min(0.34 * sky, 0.13 * width, 84);
    const bend = 0.55 * radius;
    const x = slip.offsetLeft + 0.2 * slip.offsetWidth;
    const y = 0.8 * sky;
    const out = x + 0.75 * radius;
    const glide = touchesAt - out;
    const hill = 0.7 * sky;

    return [
        [start, 0.45 * sky],
        [[0.3 * x, 0.5 * sky], [x - bend, y], [x, y]],
        [[x + 1.2 * bend, y], [x + 1.2 * radius, y - radius + bend], [x + 1.2 * radius, y - radius]],
        [[x + 0.85 * radius, y - 2 * radius], [x + 0.35 * radius, y - 2 * radius]],
        [[x - 0.6 * radius, y - radius - bend], [x - 0.6 * radius, y - radius]],
        [[out - 0.7 * radius, y + 3], [out, y + 3]],
        [[out + 0.25 * glide, y + 3], [out + 0.25 * glide, hill], [out + 0.5 * glide, hill]],
        [[touchesAt - 0.25 * glide, sky], [touchesAt, sky]],
        [[touchesAt + slides / 3, sky], [touchesAt + (2 * slides) / 3, sky], [touchesAt + slides, sky]],
    ];
}

/**
 * Something that flies along these curves. "speed" says how fast it is on each part of the way.
 * All of it is worked out here and in advance. A browser could say where the points of a path
 * are, but on a slow phone that takes a second.
 */
function along([start, ...curves], speed) {
    const stops = [{ way: 0, time: 0, x: start[0], y: start[1] }];
    let path = `M${start}`;
    let from = start;
    let handle = start;

    for (const curve of curves) {
        const mirrored = from.map((number, axis) => 2 * number - handle[axis]);
        const [first, second, to] = curve.length === 3 ? curve : [mirrored, ...curve];

        for (let step = 1; step <= STEPS; step++) {
            const last = stops[stops.length - 1];
            const [x, y] = [0, 1].map((axis) => curved(step / STEPS, from[axis], first[axis], second[axis], to[axis]));

            stops.push({ way: last.way + Math.hypot(x - last.x, y - last.y), x, y });
        }

        path += `C${first} ${second} ${to}`;
        from = to;
        handle = second;
    }

    const end = stops[stops.length - 1];

    for (let i = 1; i < stops.length; i++) {
        const [last, stop] = [stops[i - 1], stops[i]];

        stop.time = last.time + (stop.way - last.way) / speed((last.way + stop.way) / 2 / end.way, stop.y);
    }

    return {
        path,
        length: end.way,

        /** Where it is after this part of the time, and where its nose points, in degrees. */
        at(now) {
            const here = find('time', now * end.time);
            const behind = find('way', here.way - TURNS_WITHIN);
            const ahead = find('way', here.way + TURNS_WITHIN);

            return { ...here, heading: (Math.atan2(ahead.y - behind.y, ahead.x - behind.x) * 180) / Math.PI + 90 };
        },

        /** After which part of the time it has come this far. */
        partAt: (way) => find('way', way).time / end.time,
    };

    /** The stop with this time or way. It can also be between two of them. */
    function find(name, value) {
        const next = Math.max(stops.findIndex((stop) => stop[name] >= Math.min(value, end[name])), 1);
        const [one, other] = [stops[next - 1], stops[next]];
        const share = part([one[name], other[name]], value);

        return Object.fromEntries(Object.keys(one).map((key) => [key, between(one[key], other[key], share)]));
    }
}

/** Where a curve is after this part of it, which goes from 0 to 1. It's a cubic Bézier curve. */
const curved = (share, from, first, second, to) =>
    (1 - share) ** 3 * from +
    3 * (1 - share) ** 2 * share * first +
    3 * (1 - share) * share ** 2 * second +
    share ** 3 * to;

/** Draws whole dashes up to here, and nothing after them. */
function drawTrail(path, way, opacity) {
    const dashes = Math.floor(way / (DASH + GAP));

    path.style.strokeDasharray = `${`${DASH} ${GAP} `.repeat(Math.max(dashes - 1, 0))}${DASH} 99999`;
    path.style.opacity = dashes > 0 ? opacity : 0;
}
