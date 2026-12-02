<?php

namespace App\Support;

use App\Models\Dataumat;
use Illuminate\Http\Request;

class MemberFilters
{
    public const KEYS = ['search', 'kota', 'group', 'vihara', 'pandita', 'year', 'gender', 'status', 'vegetarian', 'sd3h', 'age_min', 'age_max'];

    /** Normalised filter + sort values taken from the query string (also used by exports). */
    public static function fromRequest(Request $request): array
    {
        $f = [];
        foreach (self::KEYS as $key) {
            $v = $request->input($key);
            $f[$key] = is_string($v) ? trim($v) : $v;
            if ($f[$key] === '') {
                $f[$key] = null;
            }
        }

        $f['gender'] = in_array($f['gender'], ['male', 'female'], true) ? $f['gender'] : null;
        $f['status'] = in_array($f['status'], Dataumat::STATUSES, true) ? $f['status'] : null;
        $f['vegetarian'] = in_array((string) $f['vegetarian'], ['1', '2'], true) ? (string) $f['vegetarian'] : null;
        $f['sd3h'] = in_array((string) $f['sd3h'], ['1', '2'], true) ? (string) $f['sd3h'] : null;
        foreach (['kota', 'group', 'vihara', 'pandita', 'year', 'age_min', 'age_max'] as $n) {
            $f[$n] = is_numeric($f[$n]) ? (int) $f[$n] : null;
        }

        $sort = $request->input('sort');
        $f['sort'] = in_array($sort, Dataumat::SORTABLE, true) ? $sort : 'id';
        $f['dir'] = $request->input('dir') === 'asc' ? 'asc' : 'desc';
        $f['per_page'] = Paginated::perPage($request->integer('per_page') ?: null);

        return $f;
    }

    /** Active-filter subset (what the exports and the job need). */
    public static function only(array $f): array
    {
        return array_intersect_key($f, array_flip([...self::KEYS, 'sort', 'dir']));
    }
}
