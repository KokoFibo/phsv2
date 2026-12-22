const meta = (n = 2) => ({ total: n, per_page: 10, current_page: 1, last_page: 1, from: 1, to: n });
const tree = [
    { id: 1, name: 'Jakarta', groups: [{ id: 1, name: 'Group A', viharas: [{ id: 1, name: 'Vihara Satu' }, { id: 2, name: 'Vihara Dua' }] }] },
    { id: 2, name: 'Bandung', groups: [{ id: 2, name: 'Group B', viharas: [{ id: 3, name: 'Vihara Tiga' }] }] },
];
const panditas = [{ id: 1, name: 'Pandita Wong' }];
const row = { id: 1, nama_umat: 'Budi Santoso', nama_alias: 'Ah Budi', mandarin: '王小明', hp: '0812-3456-789', gender: 'male', chienkhun: '乾', umur: 41, tgl_lahir: '1985-03-02', tgl_mohonTao: '2010-05-01', status: 'active', kota: 'Jakarta', group: 'Group A', vihara: 'Vihara Satu', pandita: 'Pandita Wong', vegetarian: true, sd3h: false };
const user = { id: 1, name: 'Anton Phan', email: 'kokonacci@gmail.com', initials: 'AP', role: 3, role_label: 'Developer', locale: 'id', theme: 'light', vihara_id: 1, pandita_id: 1 };

export default {
    __shared: { auth: { user }, flash: {}, abilities: { data: true, master: true, users: true, import: true, archive: true }, appName: 'PHS', errors: {} },
    'Auth/Login': {},
    'Auth/ForgotPassword': {},
    'Auth/ResetPassword': { token: 'abc', email: 'a@b.c', invited: true },
    Dashboard: {
        stats: { total: 120, this_month: 4, this_year: 33, last_year: 28, growth: 18, vegetarian_pct: 42, sd3h_pending: 9 },
        monthly: { current: [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12], previous: [2, 2, 2, 2, 2, 2, 2, 2, 2, 2, 2, 2] },
        byCity: [{ name: 'Jakarta', total: 80 }, { name: 'Bandung', total: 40 }], gender: { male: 60, female: 60 },
        recent: [{ id: 1, nama_umat: 'Budi', mandarin: '王', vihara: 'Vihara Satu', created_at: '2026-11-01' }],
        birthdays: [{ id: 1, nama_umat: 'Budi', mandarin: '王', hp: '0812-3456-789', next_birthday: '2026-12-02', turns: 42, in_days: 4 }], years: { current: 2026, previous: 2025 },
    },
    'Members/Index': { members: { data: [row, { ...row, id: 2, status: 'moved', vegetarian: false }], meta: meta() }, filters: { search: '', sort: 'id', dir: 'desc', per_page: 10, age_min: null, age_max: null }, tree, panditas, years: [2026, 2025], statuses: ['active', 'inactive', 'moved', 'deceased'], canEdit: true, view: null, serverPdf: false },
    'Members/Form': { member: { id: 1, vihara_id: 1, vihara_asal: 1, pandita_id: 1, nama_umat: 'Budi', nama_alias: '', mandarin: '', gender: 'male', tgl_lahir: '1985-03-02', alamat: 'Jl. Melati', latitude: -6.2088, longitude: 106.8456, telp: '', hp: '', email: '', pengajak: 'A', penjamin: 'B', tgl_mohonTao: null, tgl_sd3h: null, tgl_vtotal: null, status: 'active', keterangan: '' }, defaults: { vihara_id: 1, pandita_id: 1 }, tree, panditas, statuses: ['active', 'inactive'] },
    'Master/Kotas': { items: { data: [{ id: 1, name: 'Jakarta', groups_count: 2, members_count: 90 }], meta: meta(1) }, filters: { search: '' } },
    'Master/Groups': { items: { data: [{ id: 1, name: 'Group A', kota_id: 1, kota: 'Jakarta', viharas_count: 2, members_count: 90 }], meta: meta(1) }, filters: { search: '', kota: null }, kotas: [{ id: 1, name: 'Jakarta' }] },
    'Master/Viharas': { items: { data: [{ id: 1, name: 'Vihara Satu', group_id: 1, group: 'Group A', kota_id: 1, kota: 'Jakarta', members_count: 9 }], meta: meta(1) }, filters: { search: '', kota: null, group: null }, kotas: [{ id: 1, name: 'Jakarta' }], groups: [{ id: 1, name: 'Group A', kota_id: 1 }] },
    'Master/Panditas': { items: { data: [{ id: 1, name: 'Pandita Wong', members_count: 9 }], meta: meta(1) }, filters: { search: '' } },
    'Users/Index': { users: { data: [{ id: 1, name: 'Anton Phan', initials: 'AP', email: 'kokonacci@gmail.com', role: 3, role_label: 'Developer', vihara_id: 1, vihara: 'Vihara Satu', pandita_id: 1, pandita: 'Pandita Wong', last_login_at: '2026-11-27', is_self: true }], meta: meta(1) }, filters: { search: '', role: null }, roles: [{ value: 0, label: 'Inactive' }, { value: 1, label: 'Data entry' }], tree, panditas },
    'Settings/Index': { tree, panditas },
    'Import/Index': { limit: 2097152 },
    'Members/Archive': { items: { data: [{ id: 9, nama_umat: 'Siti', mandarin: '李美華', chienkhun: '坤', vihara: 'Vihara Tiga', kota: 'Bandung', pandita: 'Pandita Wong', deleted_at: '2026-11-30', deleted_by: 'Anton Phan' }], meta: meta(1) }, filters: { search: '' }, canPurge: true },
    'Guide/Index': { isDeveloper: true, roles: [{ value: 0, label: 'Nonaktif' }, { value: 1, label: 'Petugas' }, { value: 2, label: 'Administrator' }, { value: 3, label: 'Developer' }], creates: [{ role: 1, creates: [] }, { role: 2, creates: [0, 1, 2] }, { role: 3, creates: [0, 1, 2, 3] }] },
    Error: { status: 403 },
};
