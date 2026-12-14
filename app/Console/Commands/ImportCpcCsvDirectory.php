<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\File;
use RuntimeException;
use Throwable;

class ImportCpcCsvDirectory extends Command
{
    protected $signature = 'cpc:import-csv
        {dataset? : biodata, education, work-history, inferred-data, network, or all (default)}
        {--commit : Apply the import. Without this option, only validate (dry run)}
        {--replace-related : Replace existing related rows for leaders present in each file}';

    protected $description = 'Validate or import CPC CSV files from storage/app/cpc-imports';

    private $root;

    /**
     * The field order matches the five supplied CPC formatted CSV templates.
     * Header fingerprints prevent a reordered or unrelated CSV from being
     * silently imported into the wrong database columns.
     */
    private $datasets = [
        'biodata' => [
            'folder' => 'biodata',
            'table' => 'leaders',
            'fields' => [
                'leader_id','english_name','chinese_name','status','gender','dob','age',
                'birth_location','birth_province','ancestral_home','ethnicity',
                'cpc_membership_year','current_position','concurrent_position_1',
                'concurrent_position_2','concurrent_position_3','rank',
                'province_of_employment','father_name','father_position','father_rank',
                'mother_name','mother_position','revolutionary_family','princeling',
                'spouse_name','spouse_position','number_of_children','children_details',
                'children_occupation','personal_business_holdings','family_business_holdings',
                'offshore_assets','property_holdings','sent_down_youth','sent_down_location',
                'sent_down_time_period','overseas_education','overseas_location',
                'overseas_time_period','diplomatic_posting','foreign_languages',
                'foreign_trips_post_2022','central_committee_member'
            ],
            'header_hash' => '1001036befa4b71886072d74e2e5b7724d2f25ecbeb8ee67c03cab10d73ec36c',
            'legacy_header_hash' => '4a5b3aca938d8eac0054ff80ff4a4774a9c7953b3d1dfd9191d95727e238668e',
            'key' => ['leader_id'],
            'numeric' => ['age','cpc_membership_year'],
        ],
        'education' => [
            'folder' => 'education',
            'table' => 'education_training',
            'fields' => ['leader_id','type','institution','degree','major','location','start_year','end_year'],
            'header_hash' => 'af58c528d04f8cb879026b006bac6ba8821a4b5b96ecdfc3db601d9854324db7',
            'key' => ['leader_id','type','institution','start_year'],
            'numeric' => ['start_year','end_year'],
        ],
        'work-history' => [
            'folder' => 'work-history',
            'table' => 'career_history',
            'fields' => ['leader_id','seq','position','department','province','start_year','end_year'],
            'header_hash' => '91ede9c31cddc6979b19daa2980c33f1cea68eebcdaeb5b4b49a7eaf690e2351',
            'key' => ['leader_id','seq','position','department','start_year','end_year'],
            'numeric' => ['seq','start_year','end_year'],
        ],
        'inferred-data' => [
            'folder' => 'inferred-data',
            'table' => 'inferred_data',
            'fields' => [
                'leader_id','stem_background','central_party_school','provincial_party_school',
                'national_academy_of_governance','military_academy','worked_abroad','location',
                'time_period','diplomatic_posting','foreign_languages','foreign_trips_post_2022',
                'first_province','total_appointments','total_working_years_party_member',
                'total_provinces_served','local_government_experience',
                'provincial_government_experience','provincial_party_experience',
                'central_government_experience','central_party_experience','soe_experience',
                'pla_experience','economic_policy_experience','financial_policy_experience',
                'technology_policy_experience','foreign_affairs_experience',
                'propaganda_experience','party_organization_experience','ccdi_experience',
                'internal_security_experience','agriculture_rural_affairs',
                'industrial_policy_experience','pla_service_experience',
                'central_military_commission_experience','defence_industry_experience',
                'coastal_experience','inland_experience','border_province_experience',
                'minority_region_experience','municipality_experience','years_to_county',
                'years_to_prefecture','years_to_province','years_to_center',
                'years_to_politburo','years_to_psc','year_entered_politburo',
                'year_entered_psc','served_in_secretariat','served_in_ccdi_leadership',
                'served_in_npc_leadership','served_in_cppcc_leadership','member_of_cmc',
                'xi_proximity_score','factional_affiliation_score','promotion_probability',
                'retirement_probability','successor_potential'
            ],
            'header_hash' => 'a3553e715ab76f7f3e3c6d7245b220492bbf49e5a8e33d96bde87c7d78134e05',
            'key' => ['leader_id'],
            'numeric' => [],
        ],
        'network' => [
            'folder' => 'network',
            'table' => 'political_networks',
            'fields' => [
                'leader_id','sent_down_youth','sent_down_location','sent_down_time_period',
                'overseas_education','overseas_location','overseas_time_period','primary_patron',
                'secondary_patron','major_political_network','zhejiang_network','fujian_network',
                'shanghai_network','communist_youth_league','tsinghua_network',
                'personal_business_holdings','family_business_holdings','offshore_assets',
                'property_holdings','confidence_level','investigated','party_disciplinary_action',
                'associates_purged','patron_purged','books_published','academic_paper_published',
                'us_sanctions','eu_sanctions','expected_retirement_congress'
            ],
            'header_hash' => '8819194d81c2e42c148844ce1127a158b01b34895474c32956b921888f7c89b3',
            'key' => ['leader_id'],
            'numeric' => [],
        ],
    ];

    public function handle()
    {
        $this->root = storage_path('app/cpc-imports');
        $requested = $this->argument('dataset') ?: 'all';

        if ($requested !== 'all' && !isset($this->datasets[$requested])) {
            $this->error('Unknown dataset. Use: biodata, education, work-history, inferred-data, network, or all.');
            return 1;
        }

        $selected = $requested === 'all' ? array_keys($this->datasets) : [$requested];
        $files = [];
        $problems = [];

        foreach ($selected as $name) {
            $config = $this->datasets[$name];
            $folder = $this->root . DIRECTORY_SEPARATOR . $config['folder'];
            File::ensureDirectoryExists($folder);

            $matches = glob($folder . DIRECTORY_SEPARATOR . '*.csv') ?: [];
            sort($matches);

            foreach ($matches as $path) {
                try {
                    $rows = $this->readAndValidate($name, $path);
                    $files[] = ['dataset' => $name, 'path' => $path, 'rows' => $rows];
                    $this->line(sprintf('<info>VALID</info> %-15s %6d rows  %s', $name, count($rows), basename($path)));
                } catch (Throwable $e) {
                    $problems[] = basename($path) . ': ' . $e->getMessage();
                    $this->error(basename($path) . ': ' . $e->getMessage());
                }
            }
        }

        if (!$files && !$problems) {
            $this->warn('No CSV files found. Place files in the matching dataset folders under: ' . $this->root);
            return 0;
        }

        // Validate related records after reading every selected file. This allows
        // a new leader in the Biodata folder to be referenced by the other CSVs
        // during the same --commit run.
        $incomingLeaderIds = [];
        foreach ($files as $file) {
            if ($file['dataset'] === 'biodata') {
                foreach ($file['rows'] as $row) {
                    $incomingLeaderIds[(string) $row['leader_id']] = true;
                }
            }
        }

        foreach ($files as $file) {
            if ($file['dataset'] === 'biodata') {
                continue;
            }
            foreach ($file['rows'] as $index => $row) {
                $leaderId = (string) $row['leader_id'];
                if (!isset($incomingLeaderIds[$leaderId]) &&
                    !DB::table('leaders')->where('leader_id', $leaderId)->exists()) {
                    $problems[] = basename($file['path']) . ': data row ' . ($index + 2) .
                        ' references unknown leader_id ' . $leaderId . '.';
                }
            }
        }

        if ($problems) {
            foreach ($problems as $problem) {
                $this->error($problem);
            }
            $this->error('Validation failed. No database changes were made.');
            return 1;
        }

        $totalRows = array_sum(array_map(function ($file) { return count($file['rows']); }, $files));
        $this->newLine();
        $this->info(count($files) . ' file(s), ' . number_format($totalRows) . ' data row(s) passed validation.');

        if (!$this->option('commit')) {
            $this->comment('DRY RUN ONLY: database unchanged. Run again with --commit to import.');
            return 0;
        }

        if (!Schema::hasTable('leaders')) {
            $this->error('The leaders table does not exist.');
            return 1;
        }

        foreach ($files as $file) {
            if (!Schema::hasTable($this->datasets[$file['dataset']]['table'])) {
                $this->error('Required table missing: ' . $this->datasets[$file['dataset']]['table']);
                return 1;
            }
        }

        $results = [];
        try {
            DB::transaction(function () use ($files, &$results) {
                foreach ($files as $file) {
                    $results[] = $this->importFile($file);
                }
            }, 1);
        } catch (Throwable $e) {
            $this->error('Import rolled back: ' . $e->getMessage());
            report($e);
            return 1;
        }

        $archive = $this->root . DIRECTORY_SEPARATOR . 'archive';
        File::ensureDirectoryExists($archive);

        foreach ($files as $index => $file) {
            $destination = $archive . DIRECTORY_SEPARATOR
                . $file['dataset'] . '_' . date('Ymd_His') . '_' . basename($file['path']);
            if (!@rename($file['path'], $destination)) {
                $this->warn('Database import succeeded, but could not archive: ' . $file['path']);
            }
        }

        $this->newLine();
        foreach ($results as $result) {
            $this->info(sprintf(
                '%s: %d inserted, %d updated, %d unchanged',
                $result['dataset'], $result['inserted'], $result['updated'], $result['unchanged']
            ));
        }
        $this->info('Import completed successfully. Source CSV files were moved to storage/app/cpc-imports/archive where possible.');
        return 0;
    }

    private function readAndValidate($dataset, $path)
    {
        $config = $this->datasets[$dataset];
        $handle = fopen($path, 'r');
        if (!$handle) {
            throw new RuntimeException('Unable to open file.');
        }

        try {
            $headers = fgetcsv($handle, null, ',', '"', '');
            if (!$headers) {
                throw new RuntimeException('CSV is empty or has no header row.');
            }

            $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', $headers[0]);
            $normalised = implode('|', array_map(function ($value) {
                return strtolower(trim((string) $value));
            }, $headers));
            $fingerprint = hash('sha256', $normalised);

            $fields = $config['fields'];
            $isLegacyBiodataHeader = $dataset === 'biodata'
                && isset($config['legacy_header_hash'])
                && $fingerprint === $config['legacy_header_hash'];

            if ($isLegacyBiodataHeader) {
                $fields = array_slice($fields, 0, -1);
            } elseif ($fingerprint !== $config['header_hash']) {
                throw new RuntimeException(
                    'Header layout does not match an approved template for ' . $dataset .
                    '. Do not reorder or rename columns; verify the CSV template before importing.'
                );
            }

            if (count($headers) !== count($fields)) {
                throw new RuntimeException('Unexpected number of columns.');
            }

            $rows = [];
            $lineNumbers = [];
            $line = 1;

            while (($values = fgetcsv($handle, null, ',', '"', '')) !== false) {
                $line++;
                if ($values === [null] || $values === []) {
                    continue;
                }
                if (count($values) !== count($fields)) {
                    throw new RuntimeException("Line {$line}: expected " . count($fields) . ' columns, found ' . count($values) . '.');
                }

                $row = [];
                foreach ($fields as $index => $field) {
                    $value = isset($values[$index]) ? trim((string) $values[$index]) : null;
                    $row[$field] = $value === '' ? null : $value;
                }

                if (!$row['leader_id']) {
                    throw new RuntimeException("Line {$line}: Leader ID is blank.");
                }

                foreach ($config['numeric'] as $field) {
                    if ($row[$field] !== null && !preg_match('/^-?\d+$/', $row[$field])) {
                        throw new RuntimeException("Line {$line}: {$field} must be a whole number; found '{$row[$field]}'.");
                    }
                    if ($row[$field] !== null) {
                        $row[$field] = (int) $row[$field];
                    }
                }

                if ($dataset === 'biodata' && array_key_exists('central_committee_member', $row)) {
                    $membership = strtolower((string) $row['central_committee_member']);
                    if ($row['central_committee_member'] !== null && !in_array($membership, ['yes', 'no'], true)) {
                        throw new RuntimeException(
                            "Line {$line}: central_committee_member must be Yes or No; found '" . $row['central_committee_member'] . "'."
                        );
                    }
                    $row['central_committee_member'] = $row['central_committee_member'] === null
                        ? null
                        : $membership === 'yes';
                }

                $rows[] = $row;
                $lineNumbers[] = $line;
            }

            if ($dataset === 'work-history') {
                $this->resolveCareerSequenceConflicts($rows, $lineNumbers);
            } else {
                $this->validateUniqueKeys($dataset, $rows, $lineNumbers);
            }

            return $rows;
        } finally {
            fclose($handle);
        }
    }

    /**
     * A repeated sequence with the same dates represents concurrent appointments.
     * Keep those sequence numbers together. If the same sequence is reused for a
     * different period, shift the later appointment and subsequent entries.
     */
    private function resolveCareerSequenceConflicts(array &$rows, array $lineNumbers)
    {
        $seen = [];

        foreach ($rows as $index => $row) {
            $leaderId = (string) $row['leader_id'];
            $sequence = (int) $row['seq'];
            $key = $leaderId . '|' . $sequence;

            if (!isset($seen[$key])) {
                $seen[$key] = [$index];
                continue;
            }

            $samePeriodIndex = null;
            foreach ($seen[$key] as $previousIndex) {
                $previous = $rows[$previousIndex];
                if ($previous['start_year'] == $row['start_year'] &&
                    $previous['end_year'] == $row['end_year']) {
                    $samePeriodIndex = $previousIndex;
                    break;
                }
            }

            if ($samePeriodIndex !== null) {
                if (serialize($rows[$samePeriodIndex]) === serialize($row)) {
                    throw new RuntimeException(
                        'Line ' . $lineNumbers[$index] .
                        ': identical duplicate career record also found on line ' .
                        $lineNumbers[$samePeriodIndex] . ' (' . $key . ').'
                    );
                }

                // Distinct appointments in the same period: preserve the shared sequence.
                $seen[$key][] = $index;
                continue;
            }

            // Same sequence, different period: move this appointment and later
            // sequence values for this leader forward, preserving their order.
            for ($later = $index; $later < count($rows); $later++) {
                if ((string) $rows[$later]['leader_id'] === $leaderId &&
                    $rows[$later]['seq'] !== null &&
                    (int) $rows[$later]['seq'] >= $sequence) {
                    $rows[$later]['seq'] = (int) $rows[$later]['seq'] + 1;
                }
            }

            $this->warn(
                'AUTO-RENUMBER ' . $leaderId . ': CSV line ' . $lineNumbers[$index] .
                ' reused sequence ' . $sequence . ' for a different period; changed to ' .
                ($sequence + 1) . ' and shifted subsequent career entries.'
            );

            // Rebuild sequence groups through the current row after the shift.
            $seen = [];
            for ($prior = 0; $prior <= $index; $prior++) {
                $priorKey = (string) $rows[$prior]['leader_id'] . '|' . (string) $rows[$prior]['seq'];
                $seen[$priorKey][] = $prior;
            }
        }
    }

    /**
     * Retain strict duplicate checks for datasets whose keys are true record keys.
     */
    private function validateUniqueKeys($dataset, array $rows, array $lineNumbers)
    {
        $seen = [];
        foreach ($rows as $index => $row) {
            $config = $this->datasets[$dataset];
            $parts = [];
            foreach ($config['key'] as $field) {
                $parts[] = $row[$field] === null ? '' : (string) $row[$field];
            }
            $key = implode('|', $parts);

            if (isset($seen[$key])) {
                throw new RuntimeException(
                    'Line ' . $lineNumbers[$index] .
                    ': duplicate record key also found on line ' .
                    $lineNumbers[$seen[$key]] . ' (' . $key . ').'
                );
            }
            $seen[$key] = $index;
        }
    }

    private function importFile(array $file)
    {
        $dataset = $file['dataset'];
        $config = $this->datasets[$dataset];
        $table = $config['table'];
        $rows = $file['rows'];
        $replace = $this->option('replace-related') && $dataset !== 'biodata';

        if ($replace && $rows) {
            $leaderIds = array_values(array_unique(array_column($rows, 'leader_id')));
            foreach (array_chunk($leaderIds, 500) as $chunk) {
                DB::table($table)->whereIn('leader_id', $chunk)->delete();
            }
        }

        $result = ['dataset' => $dataset, 'inserted' => 0, 'updated' => 0, 'unchanged' => 0];

        foreach ($rows as $row) {
            $query = DB::table($table);
            foreach ($config['key'] as $field) {
                if ($row[$field] === null) {
                    $query->whereNull($field);
                } else {
                    $query->where($field, $row[$field]);
                }
            }

            $existing = $query->first();
            $data = $row;

            if ($dataset === 'education' && $existing) {
                $data = array_diff_key($data, ['leader_id' => true]);
                DB::table($table)->where('education_id', $existing->education_id)->update($data);
                $result['updated']++;
            } elseif ($existing) {
                $data = array_diff_key($data, array_flip($config['key']));
                if ($data) {
                    DB::table($table)->where(function ($q) use ($config, $row) {
                        foreach ($config['key'] as $field) {
                            $row[$field] === null ? $q->whereNull($field) : $q->where($field, $row[$field]);
                        }
                    })->update($data);
                }
                $result['updated']++;
            } else {
                DB::table($table)->insert($row);
                $result['inserted']++;
            }
        }

        return $result;
    }
}
