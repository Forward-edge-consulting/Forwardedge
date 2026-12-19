@extends('user.master_page')
@section('title', 'Gallery | Forward Edge Consulting')
@section('body_attributes', 'data-native-scroll')
@push('styles')
<style>
    .fe-gallery-frame { height: 420px; overflow: hidden; }
    .fe-gallery-frame img { width: 100%; height: 100%; object-fit: cover; object-position: center; display: block; }
    @media (max-width: 767px) { .fe-gallery-frame { height: auto; aspect-ratio: 4 / 5; } }
</style>
@endpush
@section('main')
    @include('user.partials.breadcrumb')
    <!-- start: Team Section -->
    <section class="tj-team-section">
        <div class="container">
            <div class="row">
                <div class="col-12">
                    <div class="sec-heading text-center">
                        <span class="sub-title wow fadeInUp" data-wow-delay=".1s"><i class="tji-box"></i>Our Gallery</span>
                        <h2 class="sec-title title-anim">Gallery <span>Forward Edge.</span></h2>
                    </div>
                </div>
            </div>
            {{-- Category filter tabs --}}
            @if($categories->isNotEmpty())
            <div class="row">
                <div class="col-12">
                    <div class="d-flex flex-wrap justify-content-center gap-2 mb-5">
                        <a href="{{ route('gallery') }}"
                           class="btn rounded-pill px-4 py-2 {{ !request('category') ? 'btn-primary' : 'btn-outline-secondary' }}">
                            All
                        </a>
                        @foreach($categories as $cat)
                        <a href="{{ route('gallery', ['category' => $cat]) }}"
                           class="btn rounded-pill px-4 py-2 {{ request('category') === $cat ? 'btn-primary' : 'btn-outline-secondary' }}">
                            {{ $cat }}
                        </a>
                        @endforeach
                    </div>
                </div>
            </div>
            @endif

            <div class="row">
                @forelse($photos as $index => $photo)
                    <div class="col-lg-3 col-sm-6">
                        <div class="team-item">
                            <div class="team-img">
                                <div class="team-img-inner fe-gallery-frame">
                                    <img src="{{ asset('storage/' . $photo->image) }}" alt="{{ $photo->title }}" loading="lazy" decoding="async">
                                </div>
                            </div>
                            {{-- <div class="team-content text-center mt-3">
                                <h6 class="title">{{ $photo->title ?? 'Untitled' }}</h6>
                            </div> --}}
                        </div>
                    </div>
                @empty
                    <div class="col-12 text-center py-5">
                        <p class="text-muted fs-5">No gallery photos available yet.</p>
                    </div>
                @endforelse
            </div>
    {{-- ✅ Dynamic Pagination --}}
        <div class="tj-pagination d-flex justify-content-center mt-4">
            {{ $photos->links('vendor.pagination.custom') }}
        </div>
        </div>
    </section>
    <!-- end: Team Section -->
@endsection
