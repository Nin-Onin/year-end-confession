import plugin from 'tailwindcss/plugin';

/*
 * The colors from SPEC.md, section 8, each as [light, dark]. Every text color has to be
 * easy to read on both the wall and the sheet. The browser tests check that.
 */
const colors = {
    wall: ['#DDE8E4', '#111926'],
    sheet: ['#FFFFFF', '#1C2737'],
    ink: ['#17202E', '#F1F4F7'],
    soft: ['#475467', '#B3BECC'],
    red: ['#C0141C', '#FF7D76'],
    'on-red': ['#FFFFFF', '#1B0B0B'],
    blue: ['#1B4B9B', '#93B8FF'],
    line: ['#6F7F7B', '#6B7C94'],
    // Google's own, only for "Continue with Google".
    google: ['#FFFFFF', '#131314'],
    'google-ink': ['#1F1F1F', '#E3E3E3'],
    'google-line': ['#747775', '#8E918F'],
};

/** One theme, as CSS variables such as "--wall". */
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
        fontFamily: { sans: ['"Archivo Variable"', 'system-ui', 'sans-serif'] },
        screens: {
            phone: { max: '699.98px' },
            tablet: '700px',
            // Welcome has room for two columns.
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
