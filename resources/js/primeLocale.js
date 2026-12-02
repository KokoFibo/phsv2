// Locale strings for PrimeVue widgets (date picker, paginator, etc.)
const id = {
    dayNames: ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'],
    dayNamesShort: ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'],
    dayNamesMin: ['Mg', 'Sn', 'Sl', 'Rb', 'Km', 'Jm', 'Sb'],
    monthNames: ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'],
    monthNamesShort: ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'],
    today: 'Hari ini', clear: 'Hapus', weekHeader: 'Mg', firstDayOfWeek: 1, dateFormat: 'dd/mm/yy',
    accept: 'Ya', reject: 'Tidak', choose: 'Pilih', upload: 'Unggah', cancel: 'Batal',
    emptyMessage: 'Tidak ada hasil', emptyFilterMessage: 'Hasil tidak ditemukan', searchMessage: '{0} hasil tersedia', noSelectionMessage: 'Belum ada pilihan',
    passwordPrompt: 'Masukkan password', weak: 'Lemah', medium: 'Sedang', strong: 'Kuat',
};
const zh_TW = {
    dayNames: ['星期日', '星期一', '星期二', '星期三', '星期四', '星期五', '星期六'],
    dayNamesShort: ['週日', '週一', '週二', '週三', '週四', '週五', '週六'],
    dayNamesMin: ['日', '一', '二', '三', '四', '五', '六'],
    monthNames: ['1月', '2月', '3月', '4月', '5月', '6月', '7月', '8月', '9月', '10月', '11月', '12月'],
    monthNamesShort: ['1月', '2月', '3月', '4月', '5月', '6月', '7月', '8月', '9月', '10月', '11月', '12月'],
    today: '今天', clear: '清除', weekHeader: '週', firstDayOfWeek: 0, dateFormat: 'yy/mm/dd',
    accept: '是', reject: '否', choose: '選擇', upload: '上傳', cancel: '取消',
    emptyMessage: '沒有結果', emptyFilterMessage: '找不到結果', searchMessage: '有 {0} 筆結果', noSelectionMessage: '尚未選擇',
    passwordPrompt: '請輸入密碼', weak: '弱', medium: '中', strong: '強',
};

export const primeLocales = { id, zh_TW };
export function applyPrimeLocale(pv, code) {
    Object.assign(pv.config.locale, primeLocales[code] ?? id);
}
