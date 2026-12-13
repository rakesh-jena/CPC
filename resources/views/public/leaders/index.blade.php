@extends('public.layout')
@section('title', 'Leader Directory | CPC Leadership')
@section('meta_description', 'Search and filter CPC Leadership profiles by name, rank, current position, province, gender and age.')

@section('content')
<section class="page-hero compact-hero directory-hero">
    <div class="container">
        <div class="eyebrow light"><span class="eyebrow-line"></span> RESEARCH DATABASE / DIRECTORY</div>
        <h1>Leader <em>directory.</em></h1>
        <p>Search across biographies, career appointments and education records.</p>
    </div>
</section>

<section class="directory-section">
    <div class="container">

        <div class="province-navigation" aria-label="Filter leaders by current province of employment">
            <a class="province-tab {{ request()->filled('posting') ? '' : 'active' }}" href="{{ route('public.leaders.index', request()->except(['posting', 'page'])) }}">All provinces</a>
            @foreach($filters['postingProvinces'] as $province)
                <a class="province-tab {{ request('posting') === $province ? 'active' : '' }}" href="{{ route('public.leaders.index', array_merge(request()->except('page'), ['posting' => $province])) }}">{{ $province }}</a>
            @endforeach
        </div>

        <div class="directory-toolbar">
            <div class="toolbar-top">
                <div class="result-count"><strong>{{ number_format($leaders->total()) }}</strong> matching profiles <span class="result-range">· Showing {{ $leaders->firstItem() ?? 0 }}–{{ $leaders->lastItem() ?? 0 }}</span></div>
                <form class="directory-search" method="GET" action="{{ route('public.leaders.index') }}">
                    <input type="search" name="q" value="{{ request('q') }}" placeholder="Search leaders, positions, institutions…" aria-label="Search leaders">
                    @foreach(request()->except(['q','page']) as $key => $value)
                        @if(is_scalar($value))<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endif
                    @endforeach
                    <button type="submit" aria-label="Search">Search</button>
                </form>
            </div>
            <div class="toolbar-bottom">
                <span class="active-filter-label">{{ request('posting') ? 'Current province: '.request('posting') : 'Browse the leadership database' }}</span>
                <label class="sort-control">Sort by
                    <select onchange="const u=new URL(window.location);u.searchParams.set('sort',this.value);u.searchParams.delete('page');window.location=u">
                        <option value="name" @selected(request('sort','name')==='name')>Name</option>
                        <option value="rank" @selected(request('sort')==='rank')>Rank</option>
                        <option value="age_asc" @selected(request('sort')==='age_asc')>Age: youngest</option>
                        <option value="age_desc" @selected(request('sort')==='age_desc')>Age: oldest</option>
                    </select>
                </label>
            </div>
        </div>

        <form class="filter-panel filter-panel-top" method="GET" action="{{ route('public.leaders.index') }}">
            <input type="hidden" name="q" value="{{ request('q') }}">
            <input type="hidden" name="sort" value="{{ request('sort','name') }}">
            @if(request('posting'))<input type="hidden" name="posting" value="{{ request('posting') }}">@endif
            <div class="filter-heading"><h2>Refine results</h2><a href="{{ route('public.leaders.index', request()->only('q','sort')) }}">Reset filters</a></div>
            <div class="filter-fields">
                <label class="filter-field">Rank
                    <select name="rank"><option value="">All ranks</option>@foreach($filters['ranks'] as $v)<option value="{{ $v }}" @selected(request('rank')===$v)>{{ $v }}</option>@endforeach</select>
                </label>
                <label class="filter-field">Current position
                    <select name="position"><option value="">All positions</option>@foreach($filters['positions'] as $v)<option value="{{ $v }}" @selected(request('position')===$v)>{{ $v }}</option>@endforeach</select>
                </label>
                <label class="filter-field">Birth province
                    <select name="birth"><option value="">All provinces</option>@foreach($filters['birthProvinces'] as $v)<option value="{{ $v }}" @selected(request('birth')===$v)>{{ $v }}</option>@endforeach</select>
                </label>
                <label class="filter-field">Gender
                    <select name="gender"><option value="">All genders</option>@foreach($filters['genders'] as $v)<option value="{{ $v }}" @selected(request('gender')===$v)>{{ $v }}</option>@endforeach</select>
                </label>
                <div class="filter-field"><span>Age range</span><div class="age-fields"><input type="number" min="0" max="120" name="age_min" value="{{ request('age_min') }}" placeholder="Min"><input type="number" min="0" max="120" name="age_max" value="{{ request('age_max') }}" placeholder="Max"></div></div>
                <button class="btn btn-dark filter-submit" type="submit">Apply filters <span>→</span></button>
            </div>
        </form>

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
                        <span>of {{ $leaders->lastPage() }}</span>
                        <button type="submit">Go</button>
                    </form>
                </div>
            @else
                <div class="empty-state"><span>NO MATCHES</span><h2>No leaders found.</h2><p>Try a broader search or remove one or more filters.</p><a class="btn btn-dark" href="{{ route('public.leaders.index') }}">Clear all filters</a></div>
            @endif
        </div>
    </div>
</section>
@endsection
