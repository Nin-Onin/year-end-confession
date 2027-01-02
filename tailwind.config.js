import plugin from 'tailwindcss/plugin';

/*
 * The colors from SPEC.md, section 8, each as [lights on, lights off]. Every text color has to
 * be easy to read on what it lies on. The browser tests check that.
 */
const colors = {
    // The door, and the four reds of its moldings, from the deepest shade to the lightest edge.
    door: ['#CF1020', '#4A0A11'],
    'door-1': ['#970915', '#2C0509'],
    'door-2': ['#B30C1A', '#3A070D'],
    'door-3': ['#DF2C3B', '#5F111A'],
    'door-4': ['#EA4B59', '#78202A'],
    'on-door': ['#FFFFFF', '#FFF4EA'],
    logo: ['#CF1020', '#CF1020'],
    // Paper from the sender, and what's written on it.
    paper: ['#FFFFFF', '#EBDFD1'],
    line: ['#C7D9EE', '#C5BDBB'],
    ink: ['#1D0E10', '#1D0E10'],
    soft: ['#5F4C4E', '#564244'],
    hint: ['#786668', '#6B5759'],
    error: ['#B50D1B', '#A30A17'],
    tape: ['#F1DDB0', '#C4AE83'],
    // Onin: the light under the door, and the notes that come back.
    light: ['#FFE589', '#FFD968'],
    // The one thing to do next, on the door and in the room behind it.
    button: ['#1D0E10', '#FFF4EA'],
    'on-button': ['#FFFFFF', '#1D0E10'],
    floor: ['#2A1214', '#120405'],
    'on-floor': ['#FFFFFF', '#FFF4EA'],
    // The other side of the door, for Onin.
    room: ['#FFFFFF', '#1A1011'],
    'on-room': ['#1D0E10', '#FBF1E8'],
    'room-soft': ['#5F4C4E', '#C9B8B4'],
    'room-line': ['#D9CCCC', '#4B3A3B'],
    delete: ['#CF1020', '#CF1020'],
    'on-delete': ['#FFFFFF', '#FFFFFF'],
};

/** One theme, as CSS variables such as "--door". */
const variables = (name, place) => ({
    'color-scheme': name,
    ...Object.fromEntries(Object.entries(colors).map(([color, themes]) => [`--${color}`, themes[place]])),
});

const light = variables('light', 0);
const dark = variables('dark', 1);

/** @type {import('tailwindcss').Config} */
export default {
    content: ['./resources/**/*.blade.php', './resources/**/*.js'],
    theme: {
        colors: Object.fromEntries(Object.keys(colors).map((color) => [color, `var(--${color})`])),
        fontFamily: {
            // Everything Onin says. The letters of his logo.
            sans: ['"Archivo Variable"', 'system-ui', 'sans-serif'],
            // Everything that's written on a note. Everyone gets the same handwriting.
            hand: ['"Shantell Sans"', '"Comic Sans MS"', '"Chalkboard SE"', 'cursive'],
        },
        screens: {
            phone: { max: '699.98px' },
            tablet: '700px',
            // The door has two leaves.
            desktop: '900px',
        },
        extend: {},
    },
    plugins: [
        plugin(({ addBase }) =>
            addBase({
                ':root': light,
                // The phone's own setting counts until the visitor chooses.
                '@media (prefers-color-scheme: dark)': { ':root:not([data-theme="light"])': dark },
                ':root[data-theme="dark"]': dark,
            }),
        ),
    ],
};
