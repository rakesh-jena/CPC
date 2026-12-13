<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Services\AuditService;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use App\Http\Controllers\Controller;
use Throwable;

class ImportController extends Controller
{
    private $datasets = [
        'biodata' => ['table' => 'biodata_import', 'target' => 'leaders', 'label' => 'Leader Biodata'],
        'career' => ['table' => 'career_import', 'target' => 'career_history', 'label' => 'Career History'],
        'education' => ['table' => 'education_import', 'target' => 'education_training', 'label' => 'Education & Training'],
        'inferred_data' => ['table' => 'inferred_data_import', 'target' => 'inferred_data', 'label' => 'Inferred Data'],
        'political_networks' => ['table' => 'political_networks_import', 'target' => 'political_networks', 'label' => 'Political Networks'],
    ];

    private $fields = [
        'biodata' => [
            'leader_id','english_name','chinese_name','status','gender','dob','age','birth_location','birth_province','ancestral_home','ethnicity','cpc_membership_year','current_position','concurrent_position_1','concurrent_position_2','concurrent_position_3','rank','province_of_employment','father_name','father_position','father_rank','mother_name','mother_position','revolutionary_family','princeling','spouse_name','spouse_position','number_of_children','children_details','children_occupation','personal_business_holdings','family_business_holdings','offshore_assets','property_holdings','sent_down_youth','sent_down_location','sent_down_time_period','overseas_education','overseas_location','overseas_time_period','diplomatic_posting','foreign_languages','foreign_trips_post_2022'
        ],
        'career' => ['leader_id','seq','position','department','province','start_year','end_year'],
        'education' => ['leader_id','type','institution','degree','major','location','start_year','end_year'],
        'inferred_data' => [
            'leader_id','stem_background','central_party_school','provincial_party_school','national_academy_of_governance','military_academy','worked_abroad','location','time_period','diplomatic_posting','foreign_languages','foreign_trips_post_2022','first_province','total_appointments','total_working_years_party_member','total_provinces_served','local_government_experience','provincial_government_experience','provincial_party_experience','central_government_experience','central_party_experience','soe_experience','pla_experience','economic_policy_experience','financial_policy_experience','technology_policy_experience','foreign_affairs_experience','propaganda_experience','party_organization_experience','ccdi_experience','internal_security_experience','agriculture_rural_affairs','industrial_policy_experience','pla_service_experience','central_military_commission_experience','defence_industry_experience','coastal_experience','inland_experience','border_province_experience','minority_region_experience','municipality_experience','years_to_county','years_to_prefecture','years_to_province','years_to_center','years_to_politburo','years_to_psc','year_entered_politburo','year_entered_psc','served_in_secretariat','served_in_ccdi_leadership','served_in_npc_leadership','served_in_cppcc_leadership','member_of_cmc','xi_proximity_score','factional_affiliation_score','promotion_probability','retirement_probability','successor_potential'
        ],
        'political_networks' => [
            'leader_id','sent_down_youth','location','time_period','overseas_education','overseas_location','overseas_time_period','primary_patron','secondary_patron','major_political_network','zhejiang_network','fujian_network','shanghai_network','communist_youth_league','tsinghua_network','personal_business_holdings','family_business_holdings','offshore_assets','property_holdings','confidence_level','investigated','party_disciplinary_action','associates_purged','patron_purged','books_published','academic_paper_published','us_sanctions','eu_sanctions','expected_retirement_congress'
        ],
    ];

    public function index()
    {
        $counts = [];
        foreach ($this->datasets as $key => $dataset) {
            $counts[$dataset['table']] = DB::table($dataset['table'])->count();
        }
        return view('admin.imports.index', compact('counts'));
    }

    public function show($table)
    {
        abort_unless(in_array($table, array_column($this->datasets, 'table')), 404);
        $rows = DB::table($table)->paginate(50);
        return view('admin.imports.show', compact('table', 'rows'));
    }

    public function clear($table)
    {
        abort_unless(in_array($table, array_column($this->datasets, 'table')), 404);
        DB::table($table)->delete();
        AuditService::log('cleared_staging',$table,null,null,null,'Cleared staging table '.$table);
        return back()->with('success', "Cleared {$table}.");
    }

    public function create()
    {
        return view('admin.imports.create', ['datasets' => $this->datasets]);
    }

    public function upload(Request $request)
    {
        $request->validate([
            'dataset' => 'required|in:biodata,career,education,inferred_data,political_networks',
            'file' => 'required|file|mimes:csv,txt|max:10240',
        ]);

        $dataset = $request->dataset;
        $uploaded=$request->file('file');
        $path = $uploaded->store('admin-imports');
        $absolute = Storage::path($path);
        $historyId=(string)Str::uuid();
        DB::table('import_history')->insert(['id'=>$historyId,'user_id'=>auth()->id(),'dataset'=>$dataset,'filename'=>$uploaded->getClientOriginalName(),'storage_path'=>$path,'file_hash'=>hash_file('sha256',$absolute),'status'=>'uploaded','created_at'=>now(),'updated_at'=>now()]);
        [$headers, $rows, $errors] = $this->readCsv($absolute, 20001);

        if (!$headers) {
            Storage::delete($path);
            return back()->withErrors(['file' => 'The CSV file is empty or has no header row.']);
        }

        $mapping = $this->autoMap($dataset, $headers);
        $token = (string) Str::uuid();
        session()->put('cpc_import.' . $token, [
            'dataset' => $dataset,
            'path' => $path,
            'headers' => $headers,
            'mapping' => $mapping,
            'rows' => $rows,
            'read_errors' => $errors,
            'created_at' => now()->toIso8601String(),
            'history_id' => $historyId,
        ]);

        return redirect()->route('admin.imports.map', $token);
    }

    public function map($token)
    {
        $job = session('cpc_import.' . $token);
        abort_unless($job, 404);
        return view('admin.imports.map', [
            'token' => $token,
            'job' => $job,
            'fields' => $this->fields[$job['dataset']],
            'label' => $this->datasets[$job['dataset']]['label'],
        ]);
    }

    public function preview(Request $request, $token)
    {
        $job = session('cpc_import.' . $token);
        abort_unless($job, 404);
        // The mapping form submits by POST. The preview page itself must also
        // be reachable by GET so failed approvals can safely return to it.
        if ($request->isMethod('post')) {
            $fields = $this->fields[$job['dataset']];
            $rules = [];
            foreach ($fields as $field) {
                $rules['mapping.' . $field] = 'nullable|integer|min:0|max:' . max(0, count($job['headers']) - 1);
            }
            $request->validate($rules);
            $job['mapping'] = $request->input('mapping', []);
            DB::table('import_history')->where('id',$job['history_id'])->update(['status'=>'previewed','row_count'=>count($job['rows']),'updated_at'=>now()]);
            session()->put('cpc_import.' . $token, $job);
        }

        [$mappedRows, $validationErrors, $duplicates, $diffs] = $this->prepare($job);
        $schemaWarnings = $this->schemaWarnings($job);
        $unmappedHeaders = $this->unmappedHeaders($job);
        return view('admin.imports.preview', compact('token','job','mappedRows','validationErrors','duplicates','diffs','schemaWarnings','unmappedHeaders'));
    }

    public function commit(Request $request, $token)
    {
        $job = session('cpc_import.' . $token);
        abort_unless($job, 404);
        $request->validate(['replace_related' => 'nullable|boolean']);
        [$mappedRows, $validationErrors, $duplicates] = $this->prepare($job, true);
        $schemaWarnings = $this->schemaWarnings($job);

        if ($validationErrors || $duplicates || $schemaWarnings) {
            DB::table('import_history')->where('id',$job['history_id'])->update(['status'=>'blocked','error_count'=>count($validationErrors),'duplicate_count'=>count($duplicates),'error_summary'=>substr(implode(' | ',array_merge($validationErrors,$duplicates,$schemaWarnings)),0,5000),'updated_at'=>now()]);
            return redirect()->route('admin.imports.preview', $token)
                ->withErrors(['import' => 'Import blocked. Resolve the database schema warnings, validation errors, and duplicate rows shown in the preview.']);
        }

        $dataset = $job['dataset'];
        $replace = $request->boolean('replace_related');
        $counts = ['created' => 0, 'updated' => 0, 'skipped' => 0];
        DB::table('import_history')->where('id',$job['history_id'])->update(['status'=>'approved','approved_at'=>now(),'approved_by'=>auth()->id(),'updated_at'=>now()]);

        try {
            DB::transaction(function () use ($dataset, $mappedRows, $replace, &$counts) {
                $target = $this->datasets[$dataset]['target'];
                if ($dataset === 'biodata') {
                    foreach ($mappedRows as $row) {
                        $id = $row['leader_id'];
                        $exists = DB::table('leaders')->where('leader_id', $id)->exists();
                        DB::table('leaders')->updateOrInsert(['leader_id' => $id], $this->cleanRow($row, ['leader_id']));
                        $exists ? $counts['updated']++ : $counts['created']++;
                    }
                    return;
                }

                $leaderIds = array_values(array_unique(array_column($mappedRows, 'leader_id')));
                if ($replace && $leaderIds) {
                    DB::table($target)->whereIn('leader_id', $leaderIds)->delete();
                }

                foreach ($mappedRows as $row) {
                    if ($dataset === 'career') {
                        // Sequence numbers may be shared by concurrent appointments.
                        // Match a career record by its complete identity, not leader + seq alone.
                        $identity = ['leader_id', 'seq', 'position', 'department', 'start_year', 'end_year'];
                        $query = DB::table($target);
                        foreach ($identity as $field) {
                            $row[$field] === null
                                ? $query->whereNull($field)
                                : $query->where($field, $row[$field]);
                        }
                        $existing = $query->first();
                        if ($existing) {
                            $update = $this->cleanRow($row, $identity);
                            if ($update) {
                                $updateQuery = DB::table($target);
                                foreach ($identity as $field) {
                                    $row[$field] === null
                                        ? $updateQuery->whereNull($field)
                                        : $updateQuery->where($field, $row[$field]);
                                }
                                $updateQuery->update($update);
                            }
                            $exists = true;
                        } else {
                            DB::table($target)->insert($row);
                            $exists = false;
                        }
                    } elseif ($dataset === 'education') {
                        $query = DB::table($target)->where('leader_id', $row['leader_id'])->where('type', $row['type'])->where('institution', $row['institution']);
                        if ($row['start_year'] !== null) $query->where('start_year', $row['start_year']);
                        $existing = $query->first();
                        if ($existing) {
                            DB::table($target)->where('education_id', $existing->education_id)->update($this->cleanRow($row, ['leader_id']));
                            $exists = true;
                        } else {
                            DB::table($target)->insert($this->cleanRow($row));
                            $exists = false;
                        }
                    } else {
                        $key = ['leader_id' => $row['leader_id']];
                        $exists = DB::table($target)->where($key)->exists();
                        DB::table($target)->updateOrInsert($key, $this->cleanRow($row, ['leader_id']));
                    }
                    $exists ? $counts['updated']++ : $counts['created']++;
                }
            });
        } catch (Throwable $e) {
            DB::table('import_history')->where('id',$job['history_id'])->update(['status'=>'failed','error_count'=>1,'error_summary'=>substr($e->getMessage(),0,5000),'updated_at'=>now()]);
            report($e);
            return back()->withErrors(['import' => 'Import failed and was rolled back. Check the Laravel log for details.']);
        }

        DB::table('import_history')->where('id',$job['history_id'])->update(['status'=>'completed','created_count'=>$counts['created'],'updated_count'=>$counts['updated'],'skipped_count'=>$counts['skipped'],'completed_at'=>now(),'updated_at'=>now()]);
        AuditService::log('import_completed','import_history',$job['history_id'],null,$counts,'CSV import completed');
        if (!empty($job['path'])) Storage::delete($job['path']);
        session()->forget('cpc_import.' . $token);

        return redirect()->route('admin.imports.create')->with('success', "Import completed: {$counts['created']} created, {$counts['updated']} updated.");
    }

    public function cancel($token)
    {
        $job = session()->pull('cpc_import.' . $token);
        if ($job) { DB::table('import_history')->where('id',$job['history_id'])->update(['status'=>'cancelled','updated_at'=>now()]); if (!empty($job['path'])) Storage::delete($job['path']); }
        return redirect()->route('admin.imports.create')->with('success', 'Import cancelled; production data was not changed.');
    }

    /**
     * Check the actual destination table before approval. Only mapped CSV fields
     * are checked, because unmapped source columns are intentionally ignored.
     */
    private function schemaWarnings($job)
    {
        $target = $this->datasets[$job['dataset']]['target'];

        if (!Schema::hasTable($target)) {
            return ["Target table '{$target}' does not exist in the database."];
        }

        $databaseColumns = Schema::getColumnListing($target);
        $missingColumns = [];

        foreach ($this->fields[$job['dataset']] as $field) {
            $mappedIndex = $job['mapping'][$field] ?? null;
            if ($mappedIndex !== null && $mappedIndex !== '' && !in_array($field, $databaseColumns, true)) {
                $missingColumns[] = $field;
            }
        }

        if (!$missingColumns) {
            return [];
        }

        return ["Target table '{$target}' is missing these mapped database columns: " . implode(', ', $missingColumns)];
    }

    /**
     * Return source CSV headers that have not been assigned to a destination
     * field. These are informational and do not block import.
     */
    private function unmappedHeaders($job)
    {
        $usedIndexes = [];
        foreach ($job['mapping'] as $index) {
            if ($index !== null && $index !== '') {
                $usedIndexes[] = (int) $index;
            }
        }

        $unmapped = [];
        foreach ($job['headers'] as $index => $header) {
            // Empty header cells (often caused by trailing delimiters) are
            // not meaningful source columns and should not render as blank bullets.
            if (trim((string) $header) !== '' && !in_array($index, $usedIndexes, true)) {
                $unmapped[] = $header;
            }
        }

        return $unmapped;
    }

    private function readCsv($path, $limit)
    {
        $fh = fopen($path, 'r');
        $headers = fgetcsv($fh);
        $headers = array_map(function ($v) { return trim((string) $v, " \t\n\r\0\x0B\"\xEF\xBB\xBF"); }, $headers ?: []);
        $rows = [];
        $errors = [];
        $line = 1;
        while (($row = fgetcsv($fh)) !== false && count($rows) < $limit) {
            $line++;
            if (count($row) > count($headers)) {
                $errors[] = "Line {$line}: more values than headers.";
                continue;
            }
            $row = array_pad($row, count($headers), null);
            $rows[] = array_map(function ($v) { return is_string($v) ? trim($v) : $v; }, $row);
        }
        fclose($fh);
        return [$headers, $rows, $errors];
    }

    private function autoMap($dataset, $headers)
    {
        $mapping = [];
        $usedIndexes = [];

        // Human-readable headings used by the formatted CPC biodata CSV.
        // Repeated Location/Time Period headers are assigned in field order:
        // first to sent-down youth, then to overseas education.
        $aliases = [
            'english_name' => ['English Name'],
            'chinese_name' => ['Chinese Name (Simplified)', 'Chinese Name'],
            'status' => ['Active/Missing/Expelled/ Under Investigation', 'Active/Missing/Expelled/Under Investigation'],
            'gender' => ['Gender'],
            'dob' => ['Date of Birth', 'DOB'],
            'age' => ['Age'],
            'birth_location' => ['Place of Birth (County/City/Village)', 'Place of Birth'],
            'birth_province' => ['Place of Birth (Province)'],
            'ancestral_home' => ['Ancestral Home'],
            'ethnicity' => ['Ethnicity'],
            'cpc_membership_year' => ['CPC Membership Year'],
            'current_position' => ['Current Position'],
            'concurrent_position_1' => ['Concurrent Position 1'],
            'concurrent_position_2' => ['Concurrent Position 2'],
            'concurrent_position_3' => ['Concurrent Position 3'],
            'rank' => ['Rank'],
            'province_of_employment' => ['Province of Employment'],
            'father_name' => ['Father Name'],
            'father_position' => ['Father Position (Highest)', 'Father Position'],
            'father_rank' => ['Father Rank (Highest)', 'Father Rank'],
            'mother_name' => ['Mother Name'],
            'mother_position' => ['Mother Position'],
            'revolutionary_family' => ['Revolutionary Family (Yes/No)', 'Revolutionary Family'],
            'princeling' => ['Princeling (Yes/No)', 'Princeling'],
            'spouse_name' => ['Spouse Name'],
            'spouse_position' => ['Spouse Position'],
            'number_of_children' => ['Number of Children'],
            'children_details' => ['Children Details'],
            'children_occupation' => ['Children Occupation'],
            'personal_business_holdings' => ['Personal Business Holdings'],
            'family_business_holdings' => ['Family Business Holdings'],
            'offshore_assets' => ['Offshore Assets'],
            'property_holdings' => ['Property Holdings'],
            'sent_down_youth' => ['Sent Down Youth'],
            'sent_down_location' => ['Location'],
            'sent_down_time_period' => ['Time Period'],
            'overseas_education' => ['Overseas Education (Yes/No)', 'Overseas Education'],
            'overseas_location' => ['Location'],
            'overseas_time_period' => ['Time Period'],
            'diplomatic_posting' => ['Diplomatic Posting (Yes/No)', 'Diplomatic Posting'],
            'foreign_languages' => ['Foreign Languages'],
            'foreign_trips_post_2022' => ['Foreign Trips Post 2022'],
        ];

        // Human-readable headings used by the formatted political-network CSV.
        // Repeated Location/Time Period headings are consumed in field order:
        // sent-down youth first, overseas education second.
        $networkAliases = [
            'overseas_education' => ['Overseas Education (Yes/No)', 'Overseas Education'],
            'zhejiang_network' => ['Zhejiang Network (Yes/No)', 'Zhejiang Network'],
            'fujian_network' => ['Fujian Network (Yes/No)', 'Fujian Network'],
            'shanghai_network' => ['Shanghai Network (Yes/No)', 'Shanghai Network'],
            'communist_youth_league' => ['Communist Youth League (Yes/No)', 'Communist Youth League'],
            'tsinghua_network' => ['Tsinghua Network (Yes/No)', 'Tsinghua Network'],
            'investigated' => ['Investigated (Yes/No)', 'Investigated'],
            'party_disciplinary_action' => ['Party Disciplinary Action (Yes/No)', 'Party Disciplinary Action'],
            'associates_purged' => ['Associates Purged (Yes/No)', 'Associates Purged'],
            'patron_purged' => ['Patron Purged (Yes/No)', 'Patron Purged'],
        ];

        // Human-readable headings used by the formatted inferred-data CSV.
        $inferredAliases = [
            'stem_background' => ['STEM Background (Yes/No)'],
            'central_party_school' => ['Central Party School (Yes/No)'],
            'provincial_party_school' => ['Provincial Party School (Yes/No)'],
            'national_academy_of_governance' => ['National Academy of Governance (Yes/No)'],
            'military_academy' => ['Military Academy (Yes/No)'],
            'worked_abroad' => ['Worked Abroad (Yes/No)'],
            'diplomatic_posting' => ['Diplomatic Posting (Yes/No)'],
            'total_working_years_party_member' => ['Total Working Years (as Party Member)'],
            'local_government_experience' => ['Local Government Experience (Yes/No)'],
            'provincial_government_experience' => ['Provincial Government Experience (Yes/No)'],
            'provincial_party_experience' => ['Provincial Party Experience (Yes/No)'],
            'central_government_experience' => ['Central Government Experience (Yes/No)'],
            'central_party_experience' => ['Central Party Experience (Yes/No)'],
            'soe_experience' => ['SOE Experience (Yes/No)'],
            'pla_experience' => ['PLA Experience (Yes/No)'],
            'economic_policy_experience' => ['Economic Policy Experience (Yes/No)'],
            'financial_policy_experience' => ['Financial Policy Experience (Yes/No)'],
            'technology_policy_experience' => ['Technology Policy Experience (Yes/No)'],
            'foreign_affairs_experience' => ['Foreign Affairs Experience (Yes/No)'],
            'propaganda_experience' => ['Propaganda Experience (Yes/No)'],
            'party_organization_experience' => ['Party Organization Experience (Yes/No)'],
            'ccdi_experience' => ['CCDI Experience (Yes/No)'],
            'internal_security_experience' => ['Internal Security Experience (Yes/No)'],
            'agriculture_rural_affairs' => ['Agriculture and Rural Affairs (Yes/No)'],
            'industrial_policy_experience' => ['Industrial Policy Experience (Yes/No)'],
            'pla_service_experience' => ['PLA Service Experience (Yes/No)'],
            'central_military_commission_experience' => ['Central Military Commission Experience (Yes/No)'],
            'defence_industry_experience' => ['Defence Industry Experience (Yes/No)'],
            'coastal_experience' => ['Coastal Experience (Yes/No)'],
            'inland_experience' => ['Inland Experience (Yes/No)'],
            'border_province_experience' => ['Border Province Experience (Yes/No)'],
            'minority_region_experience' => ['Minority Region Experience(Yes/No)', 'Minority Region Experience (Yes/No)'],
            'municipality_experience' => ['Municipality Experience (Yes/No)'],
            'years_to_county' => ['Total Years to County Level'],
            'years_to_prefecture' => ['Total Years to Prefecture'],
            'years_to_province' => ['Total Years to Province'],
            'years_to_center' => ['Total Years to Center'],
            'years_to_politburo' => ['Total Years to Politburo'],
            'years_to_psc' => ['Total Years to PSC'],
            'served_in_secretariat' => ['Served in Secretariat (Yes/No)'],
            'served_in_ccdi_leadership' => ['Served in CCDI Leadership (Yes/No)'],
            'served_in_npc_leadership' => ['Served in NPC Leadership (Yes/No)'],
            'served_in_cppcc_leadership' => ['Served in CPPCC Leadership (Yes/No)'],
            'member_of_cmc' => ['Member of Central Military Commission (Yes/No)'],
        ];

        foreach ($this->fields[$dataset] as $field) {
            $fieldAliases = array_merge(
                [$field, str_replace('_', ' ', $field)],
                $dataset === 'biodata' ? ($aliases[$field] ?? []) : [],
                $dataset === 'inferred_data' ? ($inferredAliases[$field] ?? []) : [],
                $dataset === 'political_networks' ? ($networkAliases[$field] ?? []) : []
            );

            $normalisedAliases = [];
            foreach ($fieldAliases as $alias) {
                $normalisedAliases[] = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '_', $alias), '_'));
            }

            $found = null;
            foreach ($headers as $index => $header) {
                if (in_array($index, $usedIndexes, true)) {
                    continue;
                }

                $normalisedHeader = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '_', $header), '_'));
                if (in_array($normalisedHeader, $normalisedAliases, true)) {
                    $found = $index;
                    $usedIndexes[] = $index;
                    break;
                }
            }

            $mapping[$field] = $found;
        }

        return $mapping;
    }

    private function prepare($job, $forCommit = false)
    {
        $mappedRows = [];
        $validationErrors = $job['read_errors'];
        $duplicates = [];
        $diffs = [];
        $seen = [];
        $fields = $this->fields[$job['dataset']];

        foreach ($job['rows'] as $index => $raw) {
            $row = [];
            foreach ($fields as $field) {
                $idx = array_key_exists($field, $job['mapping']) ? $job['mapping'][$field] : null;
                $value = ($idx !== null && $idx !== '' && isset($raw[$idx])) ? trim((string) $raw[$idx]) : null;
                $row[$field] = $this->normaliseValue($field, $value);
            }
            $line = $index + 2;
            if (!$row['leader_id']) $validationErrors[] = "Line {$line}: leader_id is required.";
            if ($job['dataset'] === 'career' && (!is_numeric($row['seq']) || (int)$row['seq'] < 1)) $validationErrors[] = "Line {$line}: seq must be a positive integer.";
            if (in_array($job['dataset'], ['biodata','career','education','inferred_data','political_networks'], true) && $row['leader_id'] && !DB::table('leaders')->where('leader_id',$row['leader_id'])->exists() && $job['dataset'] !== 'biodata') {
                $validationErrors[] = "Line {$line}: leader_id {$row['leader_id']} does not exist in leaders.";
            }

            $key = $this->duplicateKey($job['dataset'], $row);
            if ($key && isset($seen[$key])) $duplicates[] = "Line {$line}: duplicate of line {$seen[$key]} ({$key}).";
            if ($key) $seen[$key] = $line;

            if ($job['dataset'] === 'biodata' && $row['leader_id']) {
                $existing = DB::table('leaders')->where('leader_id',$row['leader_id'])->first();
                if ($existing) {
                    $changes = [];
                    foreach ($fields as $field) {
                        $new = $row[$field]; $old = $existing->{$field};
                        if ((string)$new !== (string)$old) $changes[$field] = ['old'=>$old, 'new'=>$new];
                    }
                    $diffs[$line] = $changes;
                }
            }
            $mappedRows[] = $row;
        }
        if (count($job['rows']) > 20000) $validationErrors[] = 'Preview is limited to 20,000 rows. Split larger files before importing.';
        return [$mappedRows, $validationErrors, $duplicates, $diffs];
    }

    private function duplicateKey($dataset, $row)
    {
        if (!$row['leader_id']) return null;
        if ($dataset === 'career') {
            // Concurrent appointments can share a sequence and date range.
            // Only a fully identical career row is a duplicate.
            return hash('sha256', serialize($row));
        }

        // Education/training can legitimately contain multiple records for
        // the same leader, institution and year (different degrees, majors,
        // or training courses). Only flag a fully identical mapped row.
        if ($dataset === 'education') {
            return hash('sha256', json_encode($row));
        }

        return $row['leader_id'];
    }

    private function cleanRow($row, $exclude = [])
    {
        foreach ($exclude as $key) unset($row[$key]);
        return $row;
    }

    private function normaliseValue($field, $value)
    {
        if ($value === null || $value === '') return null;
        if (in_array($field, ['age','cpc_membership_year','seq','start_year','end_year','years_to_county','years_to_prefecture','years_to_province','years_to_center','years_to_politburo','years_to_psc','year_entered_politburo','year_entered_psc'], true)) {
            return is_numeric($value) ? (int)$value : $value;
        }
        return $value;
    }
}
