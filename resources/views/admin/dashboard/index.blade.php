@extends('admin.layout')
@section('title','Dashboard | CPC Leadership Admin')
@section('topbar-title','Overview')
@section('content')
<div class="dashboard-heading">
    <div><div class="eyebrow-label">YOUR WORKSPACE</div><h1>Good to see you, {{ auth()->user()->name ?? 'Administrator' }}</h1><p>Here’s what’s happening across the CPC Leadership Directory.</p></div>
    <div class="dashboard-date"><i class="bi bi-calendar3"></i> {{ now()->format('l, d F Y') }}</div>
</div>

<div class="dashboard-stats">
    <a class="dashboard-stat stat-leaders" href="{{ route('admin.leaders.index') }}"><span class="stat-icon"><i class="bi bi-people"></i></span><span class="stat-label">Total leaders</span><strong>{{ number_format($stats['leaders']) }}</strong><small>Leadership profiles <i class="bi bi-arrow-up-right"></i></small></a>
    <div class="dashboard-stat"><span class="stat-icon icon-blue"><i class="bi bi-briefcase"></i></span><span class="stat-label">Career records</span><strong>{{ number_format($stats['career']) }}</strong><small>Appointments and positions</small></div>
    <div class="dashboard-stat"><span class="stat-icon icon-violet"><i class="bi bi-mortarboard"></i></span><span class="stat-label">Education records</span><strong>{{ number_format($stats['education']) }}</strong><small>Education and training</small></div>
    <div class="dashboard-stat"><span class="stat-icon icon-amber"><i class="bi bi-diagram-3"></i></span><span class="stat-label">Network records</span><strong>{{ number_format($stats['network']) }}</strong><small>Political network data</small></div>
    <div class="dashboard-stat"><span class="stat-icon icon-green"><i class="bi bi-lightbulb"></i></span><span class="stat-label">Inferred records</span><strong>{{ number_format($stats['inferred']) }}</strong><small>Analytical data points</small></div>
</div>

<div class="dashboard-section-heading"><div><h2>Data overview</h2><p>Completeness indicators across the directory.</p></div><a href="{{ route('admin.data-quality') }}" class="text-action">View full report <i class="bi bi-arrow-right"></i></a></div>
<div class="dashboard-grid">
    <section class="dashboard-panel quality-panel">
        <div class="panel-heading"><div><span class="panel-icon"><i class="bi bi-clipboard2-check"></i></span><div><h3>Data quality checks</h3><p>Records that may need attention</p></div></div><span class="panel-kicker">OVERVIEW</span></div>
        @foreach($quality as $key=>$value)
            <div class="quality-item"><span class="quality-indicator {{ $value > 0 ? 'needs-review' : 'all-clear' }}"><i class="bi {{ $value > 0 ? 'bi-exclamation' : 'bi-check2' }}"></i></span><span class="quality-name">{{ ucwords(str_replace('_',' ',$key)) }}</span><strong class="{{ $value > 0 ? 'quality-count' : 'quality-zero' }}">{{ number_format($value) }}</strong></div>
        @endforeach
        <a href="{{ route('admin.data-quality') }}" class="panel-footer-link">Review data quality <i class="bi bi-arrow-right"></i></a>
    </section>
    <section class="dashboard-panel">
        <div class="panel-heading"><div><span class="panel-icon panel-icon-blue"><i class="bi bi-cloud-arrow-up"></i></span><div><h3>Recent imports</h3><p>Latest dataset activity</p></div></div><a href="{{ route('admin.imports.history') }}" class="small-action">View all</a></div>
        @forelse($recentImports as $i)
            <a class="activity-item" href="{{ route('admin.imports.history.show',$i->id) }}"><span class="activity-symbol"><i class="bi bi-file-earmark-spreadsheet"></i></span><span class="activity-copy"><strong>{{ ucwords(str_replace(['_','-'],' ',$i->dataset)) }}</strong><small>{{ \Illuminate\Support\Carbon::parse($i->created_at)->format('d M Y · H:i') }}</small></span><span class="activity-status {{ strtolower($i->status) === 'completed' || strtolower($i->status) === 'success' ? 'status-success' : 'status-neutral' }}">{{ ucfirst($i->status) }}</span></a>
        @empty
            <div class="dashboard-empty"><i class="bi bi-inbox"></i><strong>No imports yet</strong><span>Imported datasets will appear here.</span></div>
        @endforelse
    </section>
</div>

<section class="dashboard-panel audit-panel">
    <div class="panel-heading"><div><span class="panel-icon panel-icon-dark"><i class="bi bi-activity"></i></span><div><h3>Recent admin activity</h3><p>A short history of changes made in the workspace</p></div></div>@if(auth()->user()->role === 'super_admin')<a href="{{ route('admin.audit.index') }}" class="small-action">Open audit log</a>@endif</div>
    @forelse($recentAudit as $a)
        <div class="audit-item"><span class="audit-dot"></span><div class="audit-copy"><strong>{{ $a->description ?: ucwords(str_replace('_',' ',$a->action)) }}</strong><small>{{ $a->user_name ?? 'System' }} · {{ $a->created_at }}</small></div><span class="audit-action">{{ ucwords(str_replace('_',' ',$a->action)) }}</span></div>
    @empty
        <div class="dashboard-empty"><i class="bi bi-journal-text"></i><strong>No activity recorded</strong><span>Administrative actions will appear here.</span></div>
    @endforelse
</section>
@endsection
