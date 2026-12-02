// Renders every Inertia page on the server with sample props to catch template/runtime errors.
// Run: node tests/frontend/smoke.mjs
import vue from '@vitejs/plugin-vue';
import { createServer } from 'vite';
import { createSSRApp, h } from 'vue';
import { renderToString } from 'vue/server-renderer';

const server = await createServer({
    configFile: false,
    root: process.cwd(),
    plugins: [vue()],
    resolve: { alias: { '@': '/resources/js' } },
    server: { middlewareMode: true, hmr: false },
    appType: 'custom',
    logLevel: 'error',
    ssr: { noExternal: [/primevue/, /@primeuix/, /@inertiajs/] },
});

const { createInertiaApp } = await server.ssrLoadModule('@inertiajs/vue3');
const { createI18n } = await server.ssrLoadModule('vue-i18n');
const PrimeVue = (await server.ssrLoadModule('primevue/config')).default;
const ToastService = (await server.ssrLoadModule('primevue/toastservice')).default;
const ConfirmationService = (await server.ssrLoadModule('primevue/confirmationservice')).default;
const Tooltip = (await server.ssrLoadModule('primevue/tooltip')).default;
const preset = (await server.ssrLoadModule('/resources/js/theme.js')).default;
const id = (await server.ssrLoadModule('/resources/js/locales/id.js')).default;
const zh = (await server.ssrLoadModule('/resources/js/locales/zh_TW.js')).default;
const AppLayout = (await server.ssrLoadModule('/resources/js/layouts/AppLayout.vue')).default;
const AuthLayout = (await server.ssrLoadModule('/resources/js/layouts/AuthLayout.vue')).default;
const fx = (await server.ssrLoadModule('/tests/frontend/fixtures.mjs')).default;


let failed = 0;
for (const locale of ['id', 'zh_TW']) {
    for (const [component, props] of Object.entries(fx).filter(([k]) => !k.startsWith('__'))) {
        const page = { component, props: { ...fx.__shared, locale, ...props }, url: '/' + component.toLowerCase(), version: '1' };
        try {
            const out = await createInertiaApp({
                page,
                render: renderToString,
                resolve: async (name) => {
                    const mod = await server.ssrLoadModule(`/resources/js/pages/${name}.vue`);
                    mod.default.layout ??= name.startsWith('Auth/') ? AuthLayout : AppLayout;
                    return mod;
                },
                setup({ App, props, plugin }) {
                    const i18n = createI18n({ legacy: false, locale, fallbackLocale: 'id', messages: { id, zh_TW: zh } });
                    return createSSRApp({ render: () => h(App, props) })
                        .use(plugin).use(i18n)
                        .use(PrimeVue, { theme: { preset, options: { darkModeSelector: '.app-dark', cssLayer: false } } })
                        .use(ToastService).use(ConfirmationService).directive('tooltip', Tooltip);
                },
            });
            const html = out.body ?? '';
            const bad = /\[object Object\]|undefined|NaN|\bnull\b(?![-\w])/.exec(html.replace(/<script[\s\S]*?<\/script>/g, '').replace(/<style[\s\S]*?<\/style>/g, '').replace(/data-pc-[^=]*="[^"]*"/g, ''));
            console.log(`${bad ? '??' : 'ok'}  ${locale.padEnd(5)} ${component} (${html.length} chars)${bad ? '  suspicious: ' + bad[0] + ' …' + html.slice(Math.max(0, bad.index - 60), bad.index + 40).replace(/\s+/g, ' ') : ''}`);
        } catch (e) {
            failed++;
            console.log(`FAIL ${locale} ${component}: ${(e.stack ?? String(e)).split('\n').slice(0, 3).join(' | ').slice(0, 400)}`);
        }
    }
}
// Guide as an Administrator: nothing about the Developer role may be rendered
for (const locale of ['id', 'zh_TW']) {
    const props = { ...fx.__shared, locale, isDeveloper: false, roles: [{ value: 0, label: 'Nonaktif' }, { value: 1, label: 'Petugas' }, { value: 2, label: 'Administrator' }], creates: [{ role: 1, creates: [] }, { role: 2, creates: [0, 1, 2] }],
        auth: { user: { ...fx.__shared.auth.user, role: 2, role_label: 'Administrator' } }, abilities: { data: true, master: true, users: true, import: false, archive: true } };
    const out = await createInertiaApp({
        page: { component: 'Guide/Index', props, url: '/guide', version: '1' }, render: renderToString,
        resolve: async (name) => { const mod = await server.ssrLoadModule(`/resources/js/pages/${name}.vue`); mod.default.layout ??= AppLayout; return mod; },
        setup({ App, props: p, plugin }) {
            const i18n = createI18n({ legacy: false, locale, fallbackLocale: 'id', messages: { id, zh_TW: zh } });
            return createSSRApp({ render: () => h(App, p) }).use(plugin).use(i18n).use(PrimeVue, { theme: { preset, options: { darkModeSelector: '.app-dark', cssLayer: false } } }).use(ToastService).use(ConfirmationService).directive('tooltip', Tooltip);
        },
    });
    const html = (out.body ?? '').replace(/<script[\s\S]*?<\/script>/g, '');
    const leak = /Developer|開發人員/.exec(html);
    if (leak) console.log('   context:', html.slice(Math.max(0, leak.index - 120), leak.index + 60).replace(/<[^>]+>/g, '|').replace(/\s+/g, ' '));
    if (leak) failed++;
    console.log(`${leak ? 'FAIL' : 'ok  '}  ${locale.padEnd(5)} Guide (non-developer shows no developer info)${leak ? ' leaked: ' + leak[0] : ''}`);
}

// MemberProfile (desktop detail) rendered directly — Dialog content is not rendered on the server
const Profile = (await server.ssrLoadModule('/resources/js/components/MemberProfile.vue')).default;
const member = {
    id: 7, nama_umat: 'Budi Santoso', nama_alias: 'Ah Budi', mandarin: '王小明', gender: 'male', chienkhun: '乾', umur: 41, tgl_lahir: '1985-03-02', status: 'active',
    kota: 'Jakarta', group: 'Group A', vihara: 'Vihara Satu', vihara_asal: 'Vihara Dua', pandita: 'Pandita Wong', alamat: 'Jl. Melati 10\nJakarta', telp: '021-555', hp: '0812-3456-789',
    email: 'budi@example.com', pengajak: 'Andi', penjamin: 'Wati', tgl_mohonTao: '2010-05-01', lunar_tao: '西元二〇一〇年歲次庚寅三月十八日', tgl_sd3h: '2012-01-15', tgl_vtotal: null,
    latitude: -6.2088, longitude: 106.8456, keterangan: 'Catatan contoh', created_by: 'Anton Phan', updated_by: null, created_at: '2026-11-01', updated_at: null,
};
for (const locale of ['id', 'zh_TW']) {
    for (const [label, m] of [['full', member], ['sparse', { ...member, mandarin: null, nama_alias: null, hp: null, email: null, keterangan: null, tgl_mohonTao: null, tgl_sd3h: null, chienkhun: null, gender: null, tgl_lahir: null, umur: null }]]) {
        try {
            const i18n = createI18n({ legacy: false, locale, fallbackLocale: 'id', messages: { id, zh_TW: zh } });
            const html = await renderToString(createSSRApp({ render: () => h(Profile, { m, canEdit: true }) }).use(i18n).use(PrimeVue, { theme: { preset, options: { darkModeSelector: '.app-dark', cssLayer: false } } }));
            const bad = /\[object Object\]|undefined|NaN/.exec(html);
            console.log(`${bad ? '??' : 'ok'}  ${locale.padEnd(5)} MemberProfile(${label}) (${html.length} chars)`);
        } catch (e) {
            failed++;
            console.log(`FAIL ${locale} MemberProfile(${label}): ${(e.stack ?? e).toString().split('\n').slice(0, 3).join(' | ').slice(0, 300)}`);
        }
    }
}
await server.close();
process.exit(failed ? 1 : 0);
