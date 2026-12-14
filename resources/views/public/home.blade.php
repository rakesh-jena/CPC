@extends('public.layout')
@section('title', 'CPC Leadership | Chinese Political Leadership Research Database')
@section('meta_description', 'Explore a structured research database of Chinese Communist Party leaders, career histories, education and professional backgrounds.')

@section('content')
<section class="home-hero">
    <div class="hero-grid"></div>
    <div class="container hero-inner">
        <div class="hero-copy">
            <h1>Decoding China's <em>National and Provincial Leaderships.</em></h1>
            <p class="hero-lede">Explore the biographies, career trajectories, education and professional networks of China's political leadership through a structured, searchable database.</p>
        </div>

        <aside class="hero-impact" aria-label="Database impact">
            <div class="eyebrow light"><span class="eyebrow-line"></span> A RESEARCH DATABASE</div>
            <div class="impact-grid">
                <div class="impact-item">
                    <strong>{{ number_format($stats['leaders']) }}</strong>
                    <span>Leadership profiles</span>
                </div>
                <div class="impact-item">
                    <strong>{{ number_format($stats['career_records']) }}</strong>
                    <span>Career records</span>
                </div>
                <div class="impact-item">
                    <strong>{{ number_format($stats['education_records']) }}</strong>
                    <span>Education records</span>
                </div>
                <div class="impact-item">
                    <strong>{{ number_format($stats['provinces']) }}</strong>
                    <span>Provinces represented</span>
                </div>
            </div>
        </aside>
    </div>
    <div class="hero-bottom container">
        <span>Product of Organisation for Research on China and Asia (ORCA) and ORCA Consultancy</span>
        <span>PUBLIC RESEARCH DATABASE</span>
    </div>
</section>

@endsection
