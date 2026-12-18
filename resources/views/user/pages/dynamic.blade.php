@extends('user.master_page')

@section('body_attributes', 'data-native-scroll data-page-builder')
@section('page_builder', true)
@section('title', ($page->title ?? 'Page') . ' | Forward Edge Consulting')

@include('user.pages.block.partials.assets')

@php $trainingSalesPage = $page->slug === 'cybersecurity-for-business'; @endphp
@if ($trainingSalesPage)
    @push('styles')
        <link rel="stylesheet" href="{{ asset('frontend/assets/css/cybersecurity-training.css') }}?v=1">
    @endpush
    @push('scripts')
        <script src="{{ asset('frontend/assets/js/cybersecurity-training.js') }}?v=1" defer></script>
    @endpush
@endif

@section('main')
    @if (session('success') || $errors->any())
        <div class="container pt-4">@include('user.partials.form-alerts')</div>
    @endif

    {{-- Optional global header/footer from config --}}
    @php $headerType = config('pagebuilder.globals.header_block_type'); @endphp
    @if($headerType) @includeIf('user.pages.block.' . $headerType, ['block' => (object)['data'=>[]]]) @endif

    <div @class(['fe-page-builder', 'fe-training-sales' => $trainingSalesPage])>
        @foreach($page->blocks as $block)
            @if (!empty($pbEdit))<div data-pb-block="{{ $block->id }}" data-pb-type="{{ str_replace('_', ' ', $block->type) }}">@endif
            @includeIf('user.pages.block.' . $block->type, ['block' => $block])
            @if (!empty($pbEdit))</div>@endif
        @endforeach
    </div>

    @if (!empty($pbEdit))
        @include('user.pages.partials.pb-edit-overlay')
    @endif

    @php $footerType = config('pagebuilder.globals.footer_block_type'); @endphp
    @if($footerType) @includeIf('user.pages.block.' . $footerType, ['block' => (object)['data'=>[]]]) @endif

@endsection
