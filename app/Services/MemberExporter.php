<?php

namespace App\Services;

use App\Models\Dataumat;
use App\Models\Group;
use App\Models\Kota;
use App\Models\Pandita;
use App\Models\Vihara;
use Illuminate\Database\Eloquent\Collection;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Shared\Date as XlDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Spatie\Browsershot\Browsershot;

/** Builds Excel / PDF exports for the current member filters. */
class MemberExporter
{
    public const MAX_EXCEL = 50000;
    public const MAX_PDF = 3000;

    private ?Collection $cache = null;

    /**
     * Server-side PDF (Browsershot) needs the `puppeteer` npm package. It is used automatically when
     * node_modules/puppeteer exists in the project; force with PDF_SERVER=true|false.
     */
    public static function serverPdfAvailable(): bool
    {
        $forced = config('services.browsershot.enabled');
        if ($forced !== null && $forced !== '') {
            return filter_var($forced, FILTER_VALIDATE_BOOL);
        }

        return is_dir(base_path('node_modules/puppeteer'));
    }


    public function __construct(private array $filters, private ?string $exportedBy = null)
    {
    }

    public function members(): Collection
    {
        return $this->cache ??= Dataumat::query()
            ->with(['vihara.group.kota', 'pandita'])
            ->filter($this->filters)
            ->orderBy($this->filters['sort'] ?? 'id', $this->filters['dir'] ?? 'desc')
            ->orderBy('id')
            ->limit(self::MAX_EXCEL + 1)
            ->get();
    }

    public function count(): int
    {
        return $this->members()->count();
    }

    public function filename(string $ext): string
    {
        return 'phs-members-'.now()->format('Ymd-His').'.'.$ext;
    }

    /** Human readable list of the active filters, e.g. ["Kota: Jakarta", "Tahun: 2024"] (optionally in a given locale). */
    public function summary(?string $locale = null): array
    {
        $t = fn (string $key, array $r = []) => __($key, $r, $locale);
        $f = $this->filters;
        $out = [];
        $f['search'] && $out[] = $t('Search').': '.$f['search'];
        $f['kota'] && $out[] = $t('City').': '.Kota::find($f['kota'])?->nama_kota;
        $f['group'] && $out[] = $t('Group').': '.Group::find($f['group'])?->nama_group;
        $f['vihara'] && $out[] = $t('Vihara').': '.Vihara::find($f['vihara'])?->nama_vihara;
        $f['pandita'] && $out[] = $t('Pandita').': '.Pandita::find($f['pandita'])?->nama_pandita;
        $f['year'] && $out[] = $t('Year of Tao request').': '.$f['year'];
        $f['gender'] && $out[] = $t('Gender').': '.$t(ucfirst($f['gender']));
        $f['status'] && $out[] = $t('Status').': '.$t('status.'.$f['status']);
        $f['vegetarian'] && $out[] = $t('Full vegetarian').': '.($f['vegetarian'] === '1' ? $t('Yes') : $t('No'));
        $f['sd3h'] && $out[] = $t('3-day Dharma session').': '.($f['sd3h'] === '1' ? $t('Yes') : $t('No'));
        ($f['age_min'] !== null || $f['age_max'] !== null) && $out[] = $t('Age').': '.($f['age_min'] ?? 0).' – '.($f['age_max'] ?? '∞');

        return array_values(array_filter($out));
    }

    // ------------------------------------------------------------------ Excel

    /** @return list<array{0:string,1:string,2:int}> [header, field, width] */
    private function columns(): array
    {
        return [
            [__('No'), '_no', 5],
            [__('Full name'), 'nama_umat', 26],
            [__('Alias'), 'nama_alias', 16],
            [__('Chinese name'), 'mandarin', 16],
            [__('Qian-kun title'), 'chienkhun', 8],
            [__('Gender'), 'gender', 10],
            [__('Date of birth'), 'tgl_lahir', 14],
            [__('Age'), 'umur', 6],
            [__('Address'), 'alamat', 34],
            [__('Latitude'), 'latitude', 12],
            [__('Longitude'), 'longitude', 12],
            [__('Mobile'), 'hp', 16],
            [__('Phone'), 'telp', 16],
            [__('Email'), 'email', 24],
            [__('City'), '_kota', 16],
            [__('Group'), '_group', 16],
            [__('Vihara'), '_vihara', 22],
            [__('Pandita'), '_pandita', 20],
            [__('Introducer'), 'pengajak', 18],
            [__('Guarantor'), 'penjamin', 18],
            [__('Date of Tao request'), 'tgl_mohonTao', 16],
            [__('Lunar date of Tao request'), 'lunar_tao', 30],
            [__('3-day Dharma session'), 'tgl_sd3h', 16],
            [__('Full vegetarian since'), 'tgl_vtotal', 16],
            [__('Status'), '_status', 12],
            [__('Notes'), 'keterangan', 30],
        ];
    }

    public function excel(): string
    {
        $sheet = ($book = new Spreadsheet())->getActiveSheet();
        $sheet->setTitle(mb_substr(__('Members'), 0, 30));
        $cols = $this->columns();
        $last = Coordinate::stringFromColumnIndex(count($cols));

        // Title block
        $sheet->setCellValue('A1', config('app.name').' — '.__('Member list'));
        $sheet->mergeCells("A1:{$last}1");
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(15);
        $meta = __('Exported on :date', ['date' => now()->translatedFormat('d M Y H:i')]).' · '.__(':n members', ['n' => min($this->count(), self::MAX_EXCEL)]);
        $sheet->setCellValue('A2', $meta.($this->summary() ? ' · '.implode(' · ', $this->summary()) : ''));
        $sheet->mergeCells("A2:{$last}2");
        $sheet->getStyle('A2')->getFont()->getColor()->setRGB('6B7080');
        if ($this->exportedBy) {
            $sheet->setCellValue('A3', __('Exported by :name', ['name' => $this->exportedBy]));
            $sheet->mergeCells("A3:{$last}3");
            $sheet->getStyle('A3')->getFont()->setBold(true)->getColor()->setRGB('43423C');
        }

        // Header
        $hr = 4;
        foreach ($cols as $i => [$label, , $w]) {
            $letter = Coordinate::stringFromColumnIndex($i + 1);
            $sheet->setCellValue("{$letter}{$hr}", $label);
            $sheet->getColumnDimension($letter)->setWidth($w);
        }
        $sheet->getStyle("A{$hr}:{$last}{$hr}")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1D2230']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
        ]);
        $sheet->getRowDimension($hr)->setRowHeight(24);

        // Rows
        $r = $hr;
        foreach ($this->members()->take(self::MAX_EXCEL) as $n => $m) {
            $r++;
            foreach ($cols as $i => [, $field]) {
                $cell = Coordinate::stringFromColumnIndex($i + 1).$r;
                $value = match ($field) {
                    '_no' => $n + 1,
                    '_kota' => $m->vihara?->group?->kota?->nama_kota,
                    '_group' => $m->vihara?->group?->nama_group,
                    '_vihara' => $m->vihara?->nama_vihara,
                    '_pandita' => $m->pandita?->nama_pandita,
                    '_status' => __('status.'.$m->status),
                    'gender' => $m->gender ? __(ucfirst($m->gender)) : null,
                    default => $m->{$field},
                };
                if ($value instanceof \DateTimeInterface) {
                    $sheet->setCellValue($cell, XlDate::PHPToExcel($value));
                    $sheet->getStyle($cell)->getNumberFormat()->setFormatCode('dd mmm yyyy');
                } else {
                    $sheet->setCellValueExplicit($cell, (string) ($value ?? ''), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                }
            }
            if ($r % 2 === 0) {
                $sheet->getStyle("A{$r}:{$last}{$r}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F7F5F0');
            }
        }

        $sheet->freezePane('C'.($hr + 1));
        $sheet->setAutoFilter("A{$hr}:{$last}".max($r, $hr + 1));
        $sheet->getStyle("A{$hr}:{$last}".max($r, $hr))->getAlignment()->setVertical(Alignment::VERTICAL_TOP);
        $sheet->getPageSetup()->setOrientation('landscape')->setFitToWidth(1)->setFitToHeight(0);
        $sheet->getParent()->getActiveSheet()->getSheetView()->setZoomScale(100);

        return $this->toBinary($book);
    }

    /** Import template: header row, two examples and a guide sheet. */
    public static function template(): string
    {
        $book = new Spreadsheet();
        $s = $book->getActiveSheet()->setTitle('members');
        $headers = ['nama_umat', 'nama_alias', 'mandarin', 'gender', 'tgl_lahir', 'alamat', 'hp', 'telp', 'email', 'pengajak', 'penjamin',
            'tgl_mohon_tao', 'tgl_sd3h', 'tgl_vegetarian_total', 'status', 'keterangan', 'kota', 'group', 'vihara', 'pandita'];
        $examples = [
            ['Budi Santoso', 'Ah Budi', '王小明', 'male', '1985-03-02', 'Jl. Melati 10, Jakarta', '0812345678', '', 'budi@example.com', 'Andi', 'Wati', '2010-05-01', '2012-01-15', '', 'active', '', 'Jakarta', 'Group A', 'Vihara Satu', 'Pandita Wong'],
            ['Siti Lestari', '', '李美華', 'female', '15/08/1992', 'Jl. Kenanga 5, Bandung', '0811111111', '', '', 'Budi', 'Andi', '2018-09-09', '', '2019-01-01', 'active', 'Catatan contoh', 'Bandung', 'Group B', 'Vihara Tiga', 'Pandita Wong'],
        ];
        foreach ($headers as $i => $h) {
            $col = Coordinate::stringFromColumnIndex($i + 1);
            $s->setCellValue($col.'1', $h);
            $s->getColumnDimension($col)->setWidth(max(14, mb_strlen($h) + 4));
        }
        $s->getStyle('A1:'.Coordinate::stringFromColumnIndex(count($headers)).'1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'C26606']],
        ]);
        foreach ($examples as $r => $row) {
            foreach ($row as $i => $v) {
                $s->setCellValueExplicit(Coordinate::stringFromColumnIndex($i + 1).($r + 2), (string) $v, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            }
        }
        $s->freezePane('A2');

        $g = $book->createSheet()->setTitle('guide');
        $lines = [
            __('PHS — member import guide'),
            '',
            __('Required: nama_umat, vihara and pandita (name of an existing record, or it is created when the option is enabled).'),
            __('gender: male | female (also accepts Laki-laki / Perempuan / L / P / M / F).'),
            __('Dates: YYYY-MM-DD (also DD/MM/YYYY or real Excel dates).'),
            __('status: active | inactive | moved | deceased (default active).'),
            __('kota + group are needed to create a new vihara; an existing vihara name is found automatically.'),
            __('Remove the two example rows before importing.'),
        ];
        foreach ($lines as $i => $l) {
            $g->setCellValue('A'.($i + 1), $l);
        }
        $g->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $g->getColumnDimension('A')->setWidth(110);

        return (new self([]))->toBinary($book);
    }

    private function toBinary(Spreadsheet $book): string
    {
        $tmp = tempnam(sys_get_temp_dir(), 'phs');
        (new Xlsx($book))->save($tmp);
        $bin = (string) file_get_contents($tmp);
        @unlink($tmp);

        return $bin;
    }

    // -------------------------------------------------------------------- PDF

    /** Data for the printable / PDF view. */
    public function viewData(): array
    {
        return [
            'members' => $this->members()->take(self::MAX_PDF),
            'total' => $this->count(),
            'summary' => $this->summary(),
            'exportedBy' => $this->exportedBy,
            'logo' => 'data:image/png;base64,'.base64_encode((string) @file_get_contents(public_path('images/Logo_PHS_200x200.png'))),
        ];
    }

    public function pdf(): string
    {
        $html = view('exports.members-pdf', $this->viewData())->render();

        $b = Browsershot::html($html)
            ->format('A4')->landscape()->margins(14, 10, 16, 10)->showBackground()
            ->showBrowserHeaderAndFooter()->hideHeader()
            ->footerHtml('<div style="font-size:8px;color:#888;width:100%;text-align:center;font-family:sans-serif"><span class="pageNumber"></span> / <span class="totalPages"></span></div>');

        $cfg = config('services.browsershot');
        $cfg['node'] && $b->setNodeBinary($cfg['node']);
        $cfg['npm'] && $b->setNpmBinary($cfg['npm']);
        $cfg['chrome'] && $b->setChromePath($cfg['chrome']);
        filter_var($cfg['no_sandbox'], FILTER_VALIDATE_BOOL) && $b->noSandbox();

        return $b->pdf();
    }
}
