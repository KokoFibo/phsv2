<?php

namespace Database\Seeders;

use App\Models\Dataumat;
use App\Models\Group;
use App\Models\Kota;
use App\Models\Pandita;
use App\Models\Vihara;
use Faker\Factory;
use Illuminate\Database\Seeder;

/** Optional demo data: php artisan db:seed --class=DemoSeeder */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $faker = Factory::create('id_ID');

        $pandita = collect(['Pandita Wong', 'Pandita Lim', 'Pandita Tan'])->map(fn ($n) => Pandita::firstOrCreate(['nama_pandita' => $n]));

        $tree = [
            'Jakarta' => ['Group Utara' => ['Vihara Kemayoran', 'Vihara Pluit'], 'Group Selatan' => ['Vihara Kebayoran']],
            'Bandung' => ['Group Bandung' => ['Vihara Cihampelas', 'Vihara Braga']],
            'Surabaya' => ['Group Surabaya' => ['Vihara Darmo']],
        ];
        $viharas = collect();
        foreach ($tree as $kota => $groups) {
            $k = Kota::firstOrCreate(['nama_kota' => $kota]);
            foreach ($groups as $group => $list) {
                $g = Group::firstOrCreate(['kota_id' => $k->id, 'nama_group' => $group]);
                foreach ($list as $v) {
                    $viharas->push(Vihara::firstOrCreate(['group_id' => $g->id, 'nama_vihara' => $v]));
                }
            }
        }

        $zh = ['王', '李', '張', '劉', '陳', '楊', '黃', '趙', '吳', '周'];
        $zhGiven = ['小明', '美華', '志強', '雅婷', '建國', '淑芬', '家豪', '怡君'];

        for ($i = 0; $i < 60; $i++) {
            $male = $faker->boolean();
            $dob = $faker->dateTimeBetween('-80 years', '-6 years');
            $tao = $faker->boolean(85) ? $faker->dateTimeBetween($dob->format('Y-m-d').' +6 years', 'now') : null;
            $v = $viharas->random();

            Dataumat::create([
                'vihara_id' => $v->id,
                'vihara_asal' => $v->id,
                'pandita_id' => $pandita->random()->id,
                'nama_umat' => $faker->name($male ? 'male' : 'female'),
                'nama_alias' => $faker->boolean(30) ? $faker->firstName : null,
                'mandarin' => $faker->boolean(70) ? $faker->randomElement($zh).$faker->randomElement($zhGiven) : null,
                'gender' => $male ? 'male' : 'female',
                'tgl_lahir' => $dob->format('Y-m-d'),
                'alamat' => $faker->address,
                'hp' => $faker->phoneNumber,
                'email' => $faker->boolean(40) ? $faker->safeEmail : null,
                'pengajak' => $faker->name,
                'penjamin' => $faker->name,
                'tgl_mohonTao' => $tao?->format('Y-m-d'),
                'tgl_sd3h' => $tao && $faker->boolean(60) ? $faker->dateTimeBetween($tao, 'now')->format('Y-m-d') : null,
                'tgl_vtotal' => $tao && $faker->boolean(40) ? $faker->dateTimeBetween($tao, 'now')->format('Y-m-d') : null,
                'status' => $faker->randomElement(['active', 'active', 'active', 'active', 'inactive', 'moved']),
            ]);
        }
    }
}
