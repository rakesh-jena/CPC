<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\AuditService;

class CareerController extends Controller
{
    private function leader($id)
    {
        return DB::table('leaders')->where('leader_id', $id)->firstOrFail();
    }

    private function validated(Request $request)
    {
        return $request->validate([
            'seq' => 'required|integer|min:1',
            'position' => 'nullable|string',
            'department' => 'nullable|string',
            'province' => 'nullable|string',
            'start_year' => 'nullable|integer|min:1800|max:2100',
            'end_year' => 'nullable|integer|min:1800|max:2100',
        ]);
    }

    private function sameAppointment($query, $record)
    {
        foreach (['leader_id', 'seq', 'position', 'department', 'start_year', 'end_year'] as $field) {
            $value = $record[$field] ?? null;
            $value === null ? $query->whereNull($field) : $query->where($field, $value);
        }

        return $query;
    }

    public function create($leaderId)
    {
        $leader = $this->leader($leaderId);
        $next = (int) DB::table('career_history')->where('leader_id', $leaderId)->max('seq') + 1;

        return view('admin.career.form', compact('leader', 'next') + ['career' => null, 'mode' => 'create']);
    }

    public function store(Request $request, $leaderId)
    {
        $this->leader($leaderId);
        $data = $this->validated($request);
        $record = array_merge(['leader_id' => $leaderId], $data);

        if ($this->sameAppointment(DB::table('career_history'), $record)->exists()) {
            return back()->withInput()->withErrors(['position' => 'This exact career appointment already exists.']);
        }

        $id = DB::table('career_history')->insertGetId($record);
        AuditService::log('created', 'career_history', (string) $id, null, $record, 'Career record added');

        return redirect()->route('admin.leaders.show', $leaderId)->with('success', 'Career record added.');
    }

    public function edit($leaderId, $id)
    {
        $leader = $this->leader($leaderId);
        $career = DB::table('career_history')->where('leader_id', $leaderId)->where('id', $id)->firstOrFail();

        return view('admin.career.form', compact('leader', 'career') + ['next' => $career->seq, 'mode' => 'edit']);
    }

    public function update(Request $request, $leaderId, $id)
    {
        $this->leader($leaderId);
        $data = $this->validated($request);
        $query = DB::table('career_history')->where('leader_id', $leaderId)->where('id', $id);
        $old = (array) $query->firstOrFail();
        $record = array_merge(['leader_id' => $leaderId], $data);

        if ($this->sameAppointment(DB::table('career_history')->where('id', '<>', $id), $record)->exists()) {
            return back()->withInput()->withErrors(['position' => 'This exact career appointment already exists.']);
        }

        DB::table('career_history')->where('id', $id)->update($data);
        AuditService::log('updated', 'career_history', (string) $id, $old, $data, 'Career record updated');

        return redirect()->route('admin.leaders.show', $leaderId)->with('success', 'Career record updated.');
    }

    public function destroy($leaderId, $id)
    {
        $this->leader($leaderId);
        $query = DB::table('career_history')->where('leader_id', $leaderId)->where('id', $id);
        $old = (array) $query->firstOrFail();
        $query->delete();

        AuditService::log('deleted', 'career_history', (string) $id, $old, null, 'Career record deleted');

        return back()->with('success', 'Career record deleted.');
    }

    public function bulkDestroy(Request $request, $leaderId)
    {
        $this->leader($leaderId);
        $ids = (array) $request->input('ids');
        $request->validate(['ids' => 'required|array|min:1', 'ids.*' => 'integer']);

        $deleted = DB::table('career_history')
            ->where('leader_id', $leaderId)
            ->whereIn('id', $ids)
            ->delete();

        return back()->with('success', $deleted . ' career records deleted.');
    }
}
