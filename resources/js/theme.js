import { definePreset } from '@primeuix/themes';
import Aura from '@primeuix/themes/aura';

// Saffron primary, warm-neutral surfaces (light) and ink-blue surfaces (dark)
const saffron = {
    50: '#fff8eb', 100: '#fdecc8', 200: '#fbd68c', 300: '#f8bb4f', 400: '#f5a124',
    500: '#e0850b', 600: '#c26606', 700: '#a14b09', 800: '#843c0f', 900: '#6d3210', 950: '#3f1805',
};

export default definePreset(Aura, {
    semantic: {
        primary: saffron,
        colorScheme: {
            light: {
                primary: { color: '{primary.600}', contrastColor: '#ffffff', hoverColor: '{primary.700}', activeColor: '{primary.800}' },
                highlight: { background: '{primary.50}', focusBackground: '{primary.100}', color: '{primary.800}', focusColor: '{primary.900}' },
                surface: { 0: '#ffffff', 50: '#faf9f7', 100: '#f3f1ec', 200: '#e7e4dd', 300: '#d4d0c6', 400: '#a8a496', 500: '#7c7a70', 600: '#5b5a52', 700: '#43423c', 800: '#2c2c28', 900: '#1d1d1a', 950: '#10100e' },
            },
            dark: {
                primary: { color: '{primary.400}', contrastColor: '#1d1d1a', hoverColor: '{primary.300}', activeColor: '{primary.200}' },
                highlight: { background: 'color-mix(in srgb, {primary.400}, transparent 84%)', focusBackground: 'color-mix(in srgb, {primary.400}, transparent 76%)', color: 'rgba(255,255,255,.88)', focusColor: 'rgba(255,255,255,.96)' },
                surface: { 0: '#ffffff', 50: '#eceef4', 100: '#c9cdda', 200: '#9aa0b4', 300: '#6f768c', 400: '#4a5068', 500: '#343a4e', 600: '#2a3042', 700: '#212637', 800: '#181c27', 900: '#11141d', 950: '#0b0e15' },
            },
        },
    },
});
