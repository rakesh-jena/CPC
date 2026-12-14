@extends('public.layout')
@section('title', 'Browse by Province | CPC Leadership')
@section('meta_description', 'Browse CPC leadership profiles by their current province of employment.')

@section('content')
@php
    $fullyUpdatedProvinces = ['Henan', 'Hunan', 'Hainan', 'Guizhou', 'Jiangsu', 'Zhejiang', 'Tibet'];
@endphp
<section class="page-hero compact-hero directory-hero">
    <div class="container">
        <div class="eyebrow light"><span class="eyebrow-line"></span> RESEARCH DATABASE / PROVINCIAL DIRECTORY</div>
        <h1>Explore by <em>province.</em></h1>
        <p>Select a province to view leaders currently employed in that province.</p>
    </div>
</section>

<section class="directory-section province-directory-section">
    <div class="container">
        <style>
            .province-grid .province-card.province-card-complete,
            .province-grid .province-card.province-card-complete.selected {
                background: #e8f5ec;
                border-color: #2f9957;
                color: #176b36;
            }
            .province-grid .province-card.province-card-complete:hover {
                background: #d8efdf;
                border-color: #237b43;
                color: #125b2d;
            }
        </style>
        <div class="province-grid" aria-label="Select a current province of employment">
            <a class="province-card {{ request()->filled('province') ? '' : 'selected' }}" href="{{ route('public.leaders.provinces', request()->except(['province','page'])) }}">
                <span class="province-card-name">All provinces</span>
            </a>
            @foreach($provinceCounts as $item)
                <a class="province-card {{ request('province') === $item->province_of_employment ? 'selected' : '' }} {{ in_array($item->province_of_employment, $fullyUpdatedProvinces, true) ? 'province-card-complete' : '' }}" href="{{ route('public.leaders.provinces', array_merge(request()->except('page'), ['province' => $item->province_of_employment])) }}" @if(in_array($item->province_of_employment, $fullyUpdatedProvinces, true)) title="Full updates available" aria-label="{{ $item->province_of_employment }} — full updates available" @endif>
                    <span class="province-card-name">{{ $item->province_of_employment }}</span>
                </a>
            @endforeach
        </div>

        <div class="directory-toolbar all-leaders-toolbar">
            <div class="toolbar-top">
                <form class="directory-search" method="GET" action="{{ route('public.leaders.provinces') }}">
                    @if(request('province'))<input type="hidden" name="province" value="{{ request('province') }}">@endif
                    @foreach(request()->except(['q','page','province']) as $key => $value)
                        @if(is_scalar($value))<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endif
                    @endforeach
                    <input type="search" name="q" value="{{ request('q') }}" placeholder="Search leader name or current province…" aria-label="Search leader name or current province">
                    <button type="submit">Search</button>
                </form>
            </div>
        </div>

        <div class="directory-layout all-leaders-layout">
            <aside class="filter-panel directory-sidebar">
                <div class="filter-heading"><h2>Refine results</h2><a href="{{ route('public.leaders.provinces', request()->only('province','q')) }}">Reset</a></div>
                <form method="GET" action="{{ route('public.leaders.provinces') }}" id="provinceFilterForm">
                    @if(request('province'))<input type="hidden" name="province" value="{{ request('province') }}">@endif
                    <input type="hidden" name="q" value="{{ request('q') }}">
                    <label class="filter-field">Rank
                        <select name="rank"><option value="">All ranks</option>@foreach($filters['ranks'] as $v)<option value="{{ $v }}" @selected(request('rank')===$v)>{{ $v }}</option>@endforeach</select>
                    </label>
                    <label class="filter-field">Current position
                        <select name="position"><option value="">All positions</option>@foreach($filters['positions'] as $v)<option value="{{ $v }}" @selected(request('position')===$v)>{{ $v }}</option>@endforeach</select>
                    </label>
                    <label class="filter-field">Gender
                        <select name="gender"><option value="">All genders</option>@foreach($filters['genders'] as $v)<option value="{{ $v }}" @selected(request('gender')===$v)>{{ $v }}</option>@endforeach</select>
                    </label>
                    @if(request('province') === '-')
                    <label class="filter-field">Central Committee Member
                        <select name="central_committee_member">
                            <option value="">All leaders</option>
                            <option value="yes" @selected(request('central_committee_member') === 'yes')>Yes</option>
                            <option value="no" @selected(request('central_committee_member') === 'no')>No</option>
                        </select>
                    </label>
                    @endif
                    <div class="filter-field"><span>Age range</span><div class="age-fields"><input type="number" min="0" max="120" name="age_min" value="{{ request('age_min') }}" placeholder="Min"><input type="number" min="0" max="120" name="age_max" value="{{ request('age_max') }}" placeholder="Max"></div></div>
                    <button class="btn btn-dark filter-submit" type="submit">Apply filters <span>→</span></button>
                </form>
            </aside>

            <div class="results-area">
                <div class="province-results-heading">
                    <div>
                        <h2>{{ request('province') ?: 'Leadership across all provinces' }}</h2>
                        <p>{{ request('province') ? 'Current employment postings in this province.' : 'Choose a province above or refine the list using filters.' }}</p>
                        <p class="result-range">Showing {{ $leaders->firstItem() ?? 0 }}–{{ $leaders->lastItem() ?? 0 }}</p>
                    </div>
                </div>

        @if($leaders->count())
            <div class="leader-results province-leader-results">
                @foreach($leaders as $person)
                    <a class="leader-row" href="{{ route('public.leaders.show', $person->leader_id) }}">
                        <div class="leader-avatar">{{ mb_substr($person->english_name ?: $person->chinese_name ?: 'C', 0, 1) }}</div>
                        <div class="leader-main">
                            <div class="leader-name-line">
                                <h3>{{ $person->english_name ?: $person->chinese_name ?: 'Name unavailable' }}</h3>
                                @if($person->english_name && $person->chinese_name)<span class="leader-chinese">{{ $person->chinese_name }}</span>@endif
                            </div>
                            <p>{{ $person->current_position ?: 'Current position not listed' }}</p>
                            <div class="leader-tags">
                                <span class="rank-tag">{{ $person->rank ?: 'Rank not listed' }}</span>
                                @if(request('province') === '-')
                                    <span class="rank-tag">Central Committee: {{ $person->central_committee_member === true || $person->central_committee_member === 1 || $person->central_committee_member === '1' ? 'Yes' : ($person->central_committee_member === false || $person->central_committee_member === 0 || $person->central_committee_member === '0' ? 'No' : 'Not listed') }}</span>
                                @endif
                            </div>
                        </div>
                        <div class="leader-province">{{ $person->province_of_employment ?: 'Province not listed' }}</div>
                        <span class="row-arrow" aria-hidden="true">↗</span>
                    </a>
                @endforeach
            </div>
            <div class="pagination-wrap">
                <div class="pagination-summary">Page {{ $leaders->currentPage() }} of {{ $leaders->lastPage() }}</div>
                {{ $leaders->onEachSide(1)->links() }}
                <form class="page-jump" method="GET" action="{{ route('public.leaders.provinces') }}">
                    @foreach(request()->except('page') as $key => $value)
                        @if(is_scalar($value))<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endif
                    @endforeach
                    <label for="province-page-number">Go to page</label>
                    <input id="province-page-number" type="number" name="page" min="1" max="{{ $leaders->lastPage() }}" value="{{ $leaders->currentPage() }}">
                    <span>of {{ $leaders->lastPage() }}</span><button type="submit">Go</button>
                </form>
            </div>
        @else
            <div class="empty-state"><h2>No leaders found.</h2><p>Try another province or search term.</p><a class="btn btn-dark" href="{{ route('public.leaders.provinces') }}">Show all provinces</a></div>
        @endif
            </div>
        </div>
    </div>
</section>
@endsection
