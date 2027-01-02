import plugin from 'tailwindcss/plugin';

/*
 * The colors from SPEC.md, section 8, each as [light, dark]. Every text color has to be
 * easy to read on "page", "fill" and "copy". The browser tests check that.
 */
const colors = {
    page: ['#FFFFFF', '#131313'],
    fill: ['#EEF0EF', '#1F1F1E'],
    copy: ['#FDE4E7', '#3A1C21'],
    ink: ['#141414', '#F4F4F2'],
    soft: ['#4D4D4D', '#BDBDBA'],
    rule: ['#141414', '#8C8C89'],
    thin: ['#B4B8B6', '#4B4B49'],
    red: ['#CF1020', '#CF1020'],
    // A red word on the page. On a dark one, the red above is too dark to read.
    'red-ink': ['#CF1020', '#FF4450'],
    // While a mouse is over something red, or a finger on it.
    'red-touched': ['#B00C1A', '#B00C1A'],
    'on-red': ['#FFFFFF', '#FFFFFF'],
    error: ['#B50D1B', '#FF8F8F'],
    // Right after sending (section 9): the line behind the paper plane, and the red half of a
    // typewriter's ribbon.
    trail: ['#CF1020', '#FF8F8F'],
    ribbon: ['#CF1020', '#FF8F8F'],
};

/** One theme, as CSS variables such as "--page". */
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
            // Everything the site says.
            sans: ['"Archivo Variable"', 'system-ui', 'sans-serif'],
            // Everything people type or receive. Until the font is there, a letter of the
            // others is just as wide, so no line breaks in another place.
            typed: ['"Courier Prime"', '"Courier New"', 'Courier', 'monospace'],
        },
        screens: {
            phone: { max: '699.98px' },
            tablet: '700px',
            // The question and the slip have room beside each other.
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
                // The plane is white paper with black ink, also over a dark page.
                '.plane': light,
            }),
        ),
    ],
};
