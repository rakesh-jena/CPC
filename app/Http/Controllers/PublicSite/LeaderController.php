<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LeaderController extends Controller
{
    public function index(Request $request)
    {
        $query = DB::table('leaders')
            ->select(
                'leader_id', 'english_name', 'chinese_name', 'gender', 'dob', 'age',
                'birth_province', 'current_position', 'rank', 'province_of_employment',
                'status', 'ethnicity'
            );

        if ($request->filled('q')) {
            $term = trim($request->input('q'));
            $like = '%' . str_replace(['%', '_'], ['\\\\%', '\\\\_'], $term) . '%';

            $query->where(function ($q) use ($like) {
                $q->where('english_name', 'ILIKE', $like)
                    ->orWhere('chinese_name', 'ILIKE', $like)
                    ->orWhere('province_of_employment', 'ILIKE', $like);
            });
        }

        foreach ([
            'rank' => 'rank',
            'position' => 'current_position',
            'posting' => 'province_of_employment',
            'gender' => 'gender',
        ] as $input => $column) {
            if ($request->filled($input)) {
                $query->where($column, $request->input($input));
            }
        }

        if ($request->filled('age_min')) $query->where('age', '>=', (int) $request->input('age_min'));
        if ($request->filled('age_max')) $query->where('age', '<=', (int) $request->input('age_max'));

        $sort = $request->input('sort', 'name');
        if ($sort === 'age_asc') $query->orderByRaw('age ASC NULLS LAST');
        elseif ($sort === 'age_desc') $query->orderByRaw('age DESC NULLS LAST');
        elseif ($sort === 'rank') $query->orderBy('rank')->orderBy('english_name');
        else $query->orderByRaw('english_name ASC NULLS LAST');

        $leaders = $query->paginate(20)->withQueryString();

        $filters = [
            'ranks' => DB::table('leaders')->whereNotNull('rank')->where('rank', '<>', '')->distinct()->orderBy('rank')->pluck('rank'),
            'positions' => DB::table('leaders')->whereNotNull('current_position')->where('current_position', '<>', '')->distinct()->orderBy('current_position')->pluck('current_position'),
            'postingProvinces' => DB::table('leaders')->whereNotNull('province_of_employment')->where('province_of_employment', '<>', '')->distinct()->orderBy('province_of_employment')->pluck('province_of_employment'),
            'genders' => DB::table('leaders')->whereNotNull('gender')->where('gender', '<>', '')->distinct()->orderBy('gender')->pluck('gender'),
        ];

        return view('public.leaders.index', compact('leaders', 'filters'));
    }


    public function provinces(Request $request)
    {
        $provinceCounts = DB::table('leaders')
            ->whereNotNull('province_of_employment')
            ->where('province_of_employment', '<>', '')
            ->select('province_of_employment', DB::raw('COUNT(*) as total'))
            ->groupBy('province_of_employment')
            ->orderBy('province_of_employment')
            ->get();

        $provinces = $provinceCounts->pluck('province_of_employment');

        $query = DB::table('leaders')->select(
            'leader_id', 'english_name', 'chinese_name', 'current_position',
            'rank', 'province_of_employment', 'status', 'central_committee_member'
        );

        if ($request->filled('province')) {
            if ($request->input('province') === '-') {
                // The special "Central Committee Member" province tile is a
                // shortcut to every leader marked Yes/true, regardless of
                // their actual province of employment.
                $query->where('central_committee_member', true);
            } else {
                $query->where('province_of_employment', $request->input('province'));
            }
        }

        foreach ([
            'rank' => 'rank',
            'position' => 'current_position',
            'gender' => 'gender',
        ] as $input => $column) {
            if ($request->filled($input)) {
                $query->where($column, $request->input($input));
            }
        }

        if ($request->filled('age_min')) $query->where('age', '>=', (int) $request->input('age_min'));
        if ($request->filled('age_max')) $query->where('age', '<=', (int) $request->input('age_max'));

        if ($request->filled('q')) {
            $term = trim($request->input('q'));
            $like = '%' . str_replace(['%', '_'], ['\\\\%', '\\\\_'], $term) . '%';
            $query->where(function ($q) use ($like) {
                $q->where('english_name', 'ILIKE', $like)
                    ->orWhere('chinese_name', 'ILIKE', $like)
                    ->orWhere('province_of_employment', 'ILIKE', $like);
            });
        }

        $leaders = $query->orderByRaw('english_name ASC NULLS LAST')
            ->paginate(20)->withQueryString();

        $filters = [
            'ranks' => DB::table('leaders')->whereNotNull('rank')->where('rank', '<>', '')->distinct()->orderBy('rank')->pluck('rank'),
            'positions' => DB::table('leaders')->whereNotNull('current_position')->where('current_position', '<>', '')->distinct()->orderBy('current_position')->pluck('current_position'),
            'genders' => DB::table('leaders')->whereNotNull('gender')->where('gender', '<>', '')->distinct()->orderBy('gender')->pluck('gender'),
        ];

        return view('public.leaders.provinces', compact('leaders', 'provinces', 'provinceCounts', 'filters'));
    }

    public function show(Request $request, $leader)
    {
        $profile = DB::table('leaders')->where('leader_id', $leader)->first();
        abort_unless($profile, 404);

        $career = DB::table('career_history')
            ->where('leader_id', $leader)
            ->orderByRaw('start_year ASC NULLS LAST')
            ->orderBy('seq')
            ->get();

        // Group concurrent appointments into a single chronological period.
        $careerPeriods = $career->groupBy(function ($item) {
            return ($item->start_year === null ? 'unknown' : $item->start_year) . '|' .
                ($item->end_year === null ? 'unknown' : $item->end_year);
        })->sortBy(function ($appointments) {
            $first = $appointments->first();
            return $first->start_year === null ? PHP_INT_MAX : (int) $first->start_year;
        });

        $education = DB::table('education_training')
            ->where('leader_id', $leader)
            ->orderByRaw('start_year ASC NULLS LAST')
            ->orderBy('education_id')
            ->get();

        $network = DB::table('political_networks')->where('leader_id', $leader)->first();
        $inferred = DB::table('inferred_data')->where('leader_id', $leader)->first();

        $networkAvailable = DB::table('leader_relationships')
            ->where(function ($query) use ($leader) {
                $query->where('leader_id_1', $leader)
                    ->orWhere('leader_id_2', $leader);
            })->exists();

        $minScore = max(0, (int) $request->query('min_score', 4));

        $relationships = DB::table('leader_relationships')
            ->where(function ($query) use ($leader) {
                $query->where('leader_id_1', $leader)
                    ->orWhere('leader_id_2', $leader);
            })
            ->where('relationship_score', '>=', $minScore)
            ->orderByDesc('relationship_score')
            ->get();

        $neighborIds = [];

        foreach ($relationships as $relationship) {
            $neighborIds[] = $relationship->leader_id_1 === $leader
                ? $relationship->leader_id_2
                : $relationship->leader_id_1;
        }

        $neighborIds = array_values(array_unique($neighborIds));

        $neighborLeaders = empty($neighborIds)
            ? collect()
            : DB::table('leaders')
                ->whereIn('leader_id', $neighborIds)
                ->get()
                ->keyBy('leader_id');

        $scoreScaleMaximum = 21;

        $networkElements = [
            'nodes' => [],
            'edges' => [],
        ];

        $networkElements['nodes'][] = [
            'data' => [
                'id' => $profile->leader_id,
                'name' => $profile->english_name ?: $profile->leader_id,
                'chineseName' => $profile->chinese_name,
                'position' => $profile->current_position,
                'rank' => $profile->rank,
                'isCentral' => true,
                'size' => 62,
            ],
        ];

        foreach ($relationships as $relationship) {

            $neighborId = $relationship->leader_id_1 === $leader
                ? $relationship->leader_id_2
                : $relationship->leader_id_1;

            $neighbor = $neighborLeaders->get($neighborId);

            $name = $neighbor
                ? ($neighbor->english_name ?: $neighborId)
                : ($relationship->leader_id_1 === $neighborId
                    ? ($relationship->leader_1_name ?: $neighborId)
                    : ($relationship->leader_2_name ?: $neighborId));

            $chineseName = $neighbor ? $neighbor->chinese_name : null;
            $position = $neighbor ? $neighbor->current_position : null;
            $rank = $neighbor ? $neighbor->rank : null;

            $score = (int) $relationship->relationship_score;

            $networkElements['nodes'][] = [
                'data' => [
                    'id' => $neighborId,
                    'name' => $name,
                    'chineseName' => $chineseName,
                    'position' => $position,
                    'rank' => $rank,
                    'isCentral' => false,
                    'size' => 22 + (($score / $scoreScaleMaximum) * 30),
                ],
            ];

            $networkElements['edges'][] = [
                'data' => [
                    'id' => 'edge-' . $relationship->id,
                    'source' => $leader,
                    'target' => $neighborId,
                    'score' => $score,
                    'width' => 1.5 + (($score / $scoreScaleMaximum) * 7),
                    'relationshipTypes' => $relationship->relationship_types,
                    'totalEvidence' => (int) $relationship->total_evidence_records,
                    'careerEvidence' => (int) $relationship->career_evidence_records,
                    'educationEvidence' => (int) $relationship->education_evidence_records,
                    'evidenceDetails' => $relationship->evidence_details,
                ],
            ];
        }

        $uniqueNodes = [];

        foreach ($networkElements['nodes'] as $node) {
            $uniqueNodes[$node['data']['id']] = $node;
        }

        $networkElements['nodes'] = array_values($uniqueNodes);

        $networkConnectionCount = count($networkElements['edges']);

        $careerStats = [
            'appointments' => $career->count(),
            'provinces' => $career->pluck('province')->filter()->unique()->count(),
            'departments' => $career->pluck('department')->filter()->unique()->count(),
        ];

        return view('public.leaders.show', compact(
            'profile',
            'career',
            'careerPeriods',
            'education',
            'network',
            'inferred',
            'careerStats',
            'networkElements',
            'minScore',
            'networkConnectionCount',
            'networkAvailable'
        ));
    }
}
