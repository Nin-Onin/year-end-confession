/*
 * The sender's slip as a sheet of paper that folds itself into a plane (SPEC.md, section 9).
 *
 * It's folded like a real one, and every crease goes through the nose, the middle of the top
 * edge. So each part of the sheet only turns around a line through that one point. Seen from
 * straight ahead, a turned part is the same flat shape, only squeezed, and an SVG can draw that
 * with one "matrix". The print on it is squeezed along.
 */

const SVG = 'http://www.w3.org/2000/svg';
const DEGREE = Math.PI / 180;

// answer.blade.php prints the slip at this size.
export const WIDTH = 240;
export const LENGTH = 326;
const HALF = WIDTH / 2;

// The angles between the middle line and the creases.
const CORNER = 45 * DEGREE;
const SIDE = 22.5 * DEGREE;
const KEEL = 9.5 * DEGREE;

// The finished plane: how steep its keel is, and how much its wings point up.
const KEEL_TURNS = 78 * DEGREE;
const WINGS_LIFT = 10 * DEGREE;

// It balances here, this far from the nose. In flight, it turns around this point.
export const BALANCE = 0.62 * LENGTH;

// From the top left, and from the front.
const LIGHT = [-0.4, -0.62, 0.675];

/* Where the creases and the edges meet. */
const NOSE = [0, 0];
const SHOULDER = [HALF, HALF];
const TIP = [HALF, HALF / Math.tan(SIDE)];
const TAIL = [HALF, LENGTH];
const TUCKED = [HALF * Math.tan(SIDE), HALF];
const KEEL_END = [LENGTH * Math.tan(KEEL), LENGTH];
const FLAP_END = [0, HALF * Math.SQRT2];
const FLAP_ON_KEEL = [FLAP_END[1] / (1 / Math.tan(KEEL) - 1), FLAP_END[1] / (1 - Math.tan(KEEL))];

/** Draws in this SVG. "print" is what's on the paper, and the other side of it is red. */
export function createPaper(svg, print) {
    const defs = svg.querySelector('defs');
    const faces = [];
    let lastSeen = [];

    const sheet = addFace([[-HALF, 0], [HALF, 0], TAIL, mirrored(TAIL)], true);
    const house = addFace([NOSE, SHOULDER, TAIL, mirrored(TAIL), mirrored(SHOULDER)], true);
    const arrow = addFace([NOSE, TIP, TAIL, mirrored(TAIL), mirrored(TIP)], true);
    const halves = [1, -1].map((side) => {
        const half = (points) => (side === 1 ? points : points.map(mirrored));
        const twoSided = (points) => [addFace(half(points), true), addFace(half(points), false)];
        const red = (points) => addFace(half(points), false);

        return {
            side,
            corner: twoSided([NOSE, [HALF, 0], SHOULDER]),
            cornerOnMiddle: red([NOSE, [0, HALF], TUCKED]),
            flap: twoSided([NOSE, SHOULDER, TIP]),
            cornerOnFlap: red([NOSE, TUCKED, SHOULDER]),
            keel: twoSided([NOSE, KEEL_END, [0, LENGTH]]),
            flapOnKeel: red([NOSE, FLAP_ON_KEEL, FLAP_END]),
            wing: twoSided([NOSE, TIP, TAIL, KEEL_END]),
            flapOnWing: red([NOSE, TIP, FLAP_ON_KEEL]),
        };
    });

    /**
     * "corners", "sides" and "wings" say how far each step of the folding is, from 0 to 1, the
     * first two for the right and the left half. The angles are in degrees: "heading" turns the
     * nose to the right, "roll" turns the plane around its middle line, and "pitch" turns the nose
     * to the viewer or away. "center" is the point of the middle line that is at x and y.
     */
    return function draw({
        x,
        y,
        size,
        heading = 0,
        roll = 0,
        pitch = 0,
        center = BALANCE,
        corners = [1, 1],
        sides = [1, 1],
        wings = 1,
    }) {
        const pose = times(turned(heading * DEGREE), times(nodded(pitch * DEGREE), around(0, roll * DEGREE)));
        const stack = [];

        if (corners.every(isStill)) {
            put([sheet]);
        } else if (sides.every(isStill)) {
            put([house]);
            halves.forEach(({ side, corner }, i) => {
                put(corner, around(side * CORNER, -side * Math.PI * corners[i]));
            });
        } else if (isStill(wings)) {
            put([arrow]);
            halves.forEach(({ cornerOnMiddle }) => put([cornerOnMiddle]));
            halves.forEach(({ side, flap, cornerOnFlap }, i) => {
                put(flap, around(side * SIDE, -side * Math.PI * sides[i]), cornerOnFlap);
            });
        } else {
            for (const { side, keel, flapOnKeel, wing, flapOnWing } of halves) {
                const keelTurn = around(0, -side * KEEL_TURNS * wings);

                put(keel, keelTurn, flapOnKeel);
                put(wing, times(keelTurn, around(side * KEEL, side * (KEEL_TURNS - WINGS_LIFT) * wings)), flapOnWing);
            }

            // What's further away is drawn first.
            stack.sort((one, other) => one.depth - other.depth);
        }

        const seen = stack.flatMap(({ faces }) => faces);

        if (seen.length !== lastSeen.length || seen.some((face, i) => face !== lastSeen[i])) {
            faces.forEach((face) => face.group.toggleAttribute('hidden', !seen.includes(face)));
            svg.append(...seen.map(({ group }) => group));
            lastSeen = seen;
        }

        /** One part of the sheet: its print, or its red side with what lies on top of it. */
        function put([front, back], turn = around(0, 0), onTop) {
            const matrix = times(pose, turn);
            const facesUs = matrix[2][2] >= 0;
            const visible = facesUs ? [front, onTop].filter(Boolean) : [back];
            const brightness = (facesUs ? 1 : -1) * LIGHT.reduce((sum, light, row) => sum + light * matrix[row][2], 0);
            // Flat on the screen, the paper is as white as the page.
            const shadow = Math.max(LIGHT[2] - brightness, 0);
            const [[a, c], [b, d]] = matrix;
            const place = [a, b, c, d].map((part) => part * size);

            place.push(x - pose[0][1] * center * size, y - pose[1][1] * center * size);

            for (const face of visible) {
                face.group.setAttribute('transform', `matrix(${place.map((number) => number.toFixed(3)).join(' ')})`);
                face.shade.style.opacity = (shadow * (face.isPrinted ? 0.28 : 0.5)).toFixed(3);
            }

            stack.push({ faces: visible, depth: matrix[2][0] * visible[0].middle[0] + matrix[2][1] * visible[0].middle[1] });
        }
    };

    function addFace(points, isPrinted) {
        const group = add('g', {}, svg);
        const d = `M${points.join('L')}Z`;

        add('path', { d, class: isPrinted ? 'paper' : 'paper-back' }, group);

        if (isPrinted) {
            const id = `${print.id}-${faces.length}`;

            add('path', { d }, add('clipPath', { id }, defs));
            add('use', { href: `#${print.id}` }, add('g', { 'clip-path': `url(#${id})` }, group));
        }

        const face = {
            group,
            isPrinted,
            shade: add('path', { d, class: 'paper-shade' }, group),
            middle: [0, 1].map((axis) => points.reduce((sum, point) => sum + point[axis], 0) / points.length),
        };

        add('path', { d, class: 'paper-edge' }, group);
        faces.push(face);

        return face;
    }
}

function add(name, attributes, parent) {
    const element = document.createElementNS(SVG, name);

    Object.entries(attributes).forEach(([attribute, value]) => element.setAttribute(attribute, value));
    parent.append(element);

    return element;
}

const mirrored = ([x, y]) => [-x, y];
const isStill = (part) => part === 0;

/* Turns in space, as three rows of three numbers. x goes right, y down, and z to the viewer. */

const times = (one, other) =>
    one.map((row) => [0, 1, 2].map((column) => row.reduce((sum, number, i) => sum + number * other[i][column], 0)));

/** Around a crease: a line through the nose, at this angle from the middle line. */
function around(crease, angle) {
    const [x, y] = [Math.sin(crease), Math.cos(crease)];
    const [sin, cos] = [Math.sin(angle), Math.cos(angle)];
    const rest = 1 - cos;

    return [
        [cos + x * x * rest, x * y * rest, y * sin],
        [x * y * rest, cos + y * y * rest, -x * sin],
        [-y * sin, x * sin, cos],
    ];
}

/** The nose to the right or to the left. */
const turned = (angle) => [
    [Math.cos(angle), -Math.sin(angle), 0],
    [Math.sin(angle), Math.cos(angle), 0],
    [0, 0, 1],
];

/** The nose to the viewer or away. */
const nodded = (angle) => [
    [1, 0, 0],
    [0, Math.cos(angle), -Math.sin(angle)],
    [0, Math.sin(angle), Math.cos(angle)],
];
