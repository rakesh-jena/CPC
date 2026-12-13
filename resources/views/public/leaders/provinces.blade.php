@extends('public.layout')
@section('title', 'Browse by Province | CPC Leadership')
@section('meta_description', 'Browse CPC leadership profiles by their current province of employment.')

@section('content')
<section class="page-hero compact-hero directory-hero">
    <div class="container">
        <div class="eyebrow light"><span class="eyebrow-line"></span> RESEARCH DATABASE / PROVINCIAL DIRECTORY</div>
        <h1>Explore by <em>province.</em></h1>
        <p>Select a province to view leaders currently employed in that province.</p>
    </div>
</section>

<section class="directory-section province-directory-section">
    <div class="container">
        <div class="directory-switcher">
            <a class="directory-switch" href="{{ route('public.leaders.index') }}">All leadership</a>
            <a class="directory-switch active" href="{{ route('public.leaders.provinces') }}">Browse by province</a>
        </div>

        <div class="province-grid" aria-label="Select a current province of employment">
            <a class="province-card {{ request()->filled('province') ? '' : 'selected' }}" href="{{ route('public.leaders.provinces', request()->except(['province','page'])) }}">
                <span class="province-card-name">All provinces</span>
                <strong>{{ number_format($provinceCounts->sum('total')) }}</strong>
                <small>All current postings</small>
            </a>
            @foreach($provinceCounts as $item)
                <a class="province-card {{ request('province') === $item->province_of_employment ? 'selected' : '' }}" href="{{ route('public.leaders.provinces', array_merge(request()->except('page'), ['province' => $item->province_of_employment])) }}">
                    <span class="province-card-name">{{ $item->province_of_employment }}</span>
                    <strong>{{ number_format($item->total) }}</strong>
                    <small>{{ $item->total === 1 ? 'Leader' : 'Leaders' }}</small>
                </a>
            @endforeach
        </div>

        <div class="province-results-heading">
            <div>
                <h2>{{ request('province') ?: 'Leadership across all provinces' }}</h2>
                <p>{{ request('province') ? 'Current employment postings in this province.' : 'Choose a province above or search the directory.' }}</p>
            </div>
            <div class="result-count"><strong>{{ number_format($leaders->total()) }}</strong> matching profiles</div>
        </div>

        <div class="directory-toolbar province-toolbar">
            <form class="directory-search" method="GET" action="{{ route('public.leaders.provinces') }}">
                @if(request('province'))<input type="hidden" name="province" value="{{ request('province') }}">@endif
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Search leader name or current province…" aria-label="Search leader name or current province">
                <button type="submit">Search</button>
            </form>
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
</section>
@endsection
