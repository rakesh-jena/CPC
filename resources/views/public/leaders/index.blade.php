@extends('public.layout')
@section('title', 'All Leadership | CPC Leadership')
@section('meta_description', 'Explore the complete CPC leadership database. Search leaders by English or Chinese name and current province of employment.')

@section('content')
<section class="page-hero compact-hero directory-hero">
    <div class="container">
        <div class="eyebrow light"><span class="eyebrow-line"></span> RESEARCH DATABASE / ALL LEADERSHIP</div>
        <h1>All <em>leadership.</em></h1>
        <p>Explore the complete leadership database, with detailed filters and searchable profiles.</p>
    </div>
</section>

<section class="directory-section">
    <div class="container">
        <div class="directory-switcher">
            <a class="directory-switch active" href="{{ route('public.leaders.index') }}">All leadership</a>
            <a class="directory-switch" href="{{ route('public.leaders.provinces') }}">Browse by province <span>→</span></a>
        </div>

        <div class="directory-toolbar all-leaders-toolbar">
            <div class="toolbar-top">
                <div class="result-count"><strong>{{ number_format($leaders->total()) }}</strong> matching profiles <span class="result-range">· Showing {{ $leaders->firstItem() ?? 0 }}–{{ $leaders->lastItem() ?? 0 }}</span></div>
                <form class="directory-search" method="GET" action="{{ route('public.leaders.index') }}">
                    <input type="search" name="q" value="{{ request('q') }}" placeholder="Search leader name or current province…" aria-label="Search leader name or current province">
                    @foreach(request()->except(['q','page']) as $key => $value)
                        @if(is_scalar($value))<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endif
                    @endforeach
                    <button type="submit">Search</button>
                </form>
            </div>
        </div>

        <div class="directory-layout all-leaders-layout">
            <aside class="filter-panel directory-sidebar">
                <div class="filter-heading"><h2>Refine results</h2><a href="{{ route('public.leaders.index', request()->only('q')) }}">Reset</a></div>
                <form method="GET" action="{{ route('public.leaders.index') }}" id="filterForm">
                    <input type="hidden" name="q" value="{{ request('q') }}">
                    <label class="filter-field">Rank
                        <select name="rank"><option value="">All ranks</option>@foreach($filters['ranks'] as $v)<option value="{{ $v }}" @selected(request('rank')===$v)>{{ $v }}</option>@endforeach</select>
                    </label>
                    <label class="filter-field">Current position
                        <select name="position"><option value="">All positions</option>@foreach($filters['positions'] as $v)<option value="{{ $v }}" @selected(request('position')===$v)>{{ $v }}</option>@endforeach</select>
                    </label>
                    <label class="filter-field">Current province of employment
                        <select name="posting"><option value="">All provinces</option>@foreach($filters['postingProvinces'] as $v)<option value="{{ $v }}" @selected(request('posting')===$v)>{{ $v }}</option>@endforeach</select>
                    </label>
                    <label class="filter-field">Gender
                        <select name="gender"><option value="">All genders</option>@foreach($filters['genders'] as $v)<option value="{{ $v }}" @selected(request('gender')===$v)>{{ $v }}</option>@endforeach</select>
                    </label>
                    <div class="filter-field"><span>Age range</span><div class="age-fields"><input type="number" min="0" max="120" name="age_min" value="{{ request('age_min') }}" placeholder="Min"><input type="number" min="0" max="120" name="age_max" value="{{ request('age_max') }}" placeholder="Max"></div></div>
                    <button class="btn btn-dark filter-submit" type="submit">Apply filters <span>→</span></button>
                </form>
            </aside>

            <div class="results-area">
                @if($leaders->count())
                    <div class="leader-results">
                        @foreach($leaders as $person)
                        <a class="leader-row" href="{{ route('public.leaders.show', $person->leader_id) }}">
                            <div class="leader-avatar">{{ mb_substr($person->english_name ?: $person->chinese_name ?: 'C', 0, 1) }}</div>
                            <div class="leader-main">
                                <div class="leader-name-line">
                                    <h3>{{ $person->english_name ?: $person->chinese_name ?: 'Name unavailable' }}</h3>
                                    @if($person->english_name && $person->chinese_name)<span class="leader-chinese">{{ $person->chinese_name }}</span>@endif
                                </div>
                                <p>{{ $person->current_position ?: 'Current position not listed' }}</p>
                                <div class="leader-tags"><span class="rank-tag">{{ $person->rank ?: 'Rank not listed' }}</span></div>
                            </div>
                            <div class="leader-province">{{ $person->province_of_employment ?: 'Province not listed' }}</div>
                            <span class="row-arrow" aria-hidden="true">↗</span>
                        </a>
                        @endforeach
                    </div>
                    <div class="pagination-wrap">
                        <div class="pagination-summary">Page {{ $leaders->currentPage() }} of {{ $leaders->lastPage() }}</div>
                        {{ $leaders->onEachSide(1)->links() }}
                        <form class="page-jump" method="GET" action="{{ route('public.leaders.index') }}">
                            @foreach(request()->except('page') as $key => $value)
                                @if(is_scalar($value))<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endif
                            @endforeach
                            <label for="page-number">Go to page</label>
                            <input id="page-number" type="number" name="page" min="1" max="{{ $leaders->lastPage() }}" value="{{ $leaders->currentPage() }}">
                            <span>of {{ $leaders->lastPage() }}</span><button type="submit">Go</button>
                        </form>
                    </div>
                @else
                    <div class="empty-state"><h2>No leaders found.</h2><p>Try changing your search or filters.</p><a class="btn btn-dark" href="{{ route('public.leaders.index') }}">Clear filters</a></div>
                @endif
            </div>
        </div>
    </div>
</section>
@endsection
