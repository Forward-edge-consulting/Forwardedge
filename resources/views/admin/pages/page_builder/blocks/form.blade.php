@extends('admin.master_page')
@section('title', 'Page Builder • ' . $page->title)

@push('styles')
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">
  <style>
    .select2-container .select2-selection--single {
        height: 38px;
        border-radius: 12px;
        border: 1px solid #ced4da;
        display: flex;
        align-items: center;
    }
    .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 36px;
        padding-left: 12px;
    }
    .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 36px;
        right: 6px;
    }
  </style>
@endpush

@section('main')
@php
$blockMeta = [
    'page_header'      => ['icon' => 'bi-layout-text-sidebar', 'color' => '#5f7174', 'label' => 'Page header'],
    'rich_text'        => ['icon' => 'bi-text-paragraph',      'color' => '#5f7174', 'label' => 'Text'],
    'stats'            => ['icon' => 'bi-123',                 'color' => '#5f7174', 'label' => 'Numbers'],
    'form'             => ['icon' => 'bi-ui-checks-grid',      'color' => '#5f7174', 'label' => 'Form'],
    'events_grid'      => ['icon' => 'bi-calendar-event',      'color' => '#5f7174', 'label' => 'Events list'],
    'event_facts'      => ['icon' => 'bi-geo-alt',             'color' => '#5f7174', 'label' => 'Event details'],
    'event_registration' => ['icon' => 'bi-bank',             'color' => '#5f7174', 'label' => 'Event registration (pay)'],
    'price_card'       => ['icon' => 'bi-cash-coin',           'color' => '#5f7174', 'label' => 'Price and venue card'],
    'resource_cards'   => ['icon' => 'bi-file-earmark-text',   'color' => '#5f7174', 'label' => 'Takeaway documents'],
    'cta_band'         => ['icon' => 'bi-megaphone',           'color' => '#5f7174', 'label' => 'Call to action band'],
    'faq_list'         => ['icon' => 'bi-patch-question',      'color' => '#5f7174', 'label' => 'Questions (FAQ)'],
    'feature_grid'     => ['icon' => 'bi-grid-3x2-gap',        'color' => '#5f7174', 'label' => 'Feature cards'],
    'steps'            => ['icon' => 'bi-list-ol',             'color' => '#5f7174', 'label' => 'Steps'],
    'quote_list'       => ['icon' => 'bi-chat-quote',          'color' => '#5f7174', 'label' => 'Testimonials'],
    'contact_info'     => ['icon' => 'bi-telephone',           'color' => '#5f7174', 'label' => 'Contact details'],
    'hero'             => ['icon' => 'bi-star-fill',                    'color' => '#5f7174'],
    'hero2'            => ['icon' => 'bi-layout-text-window-reverse',   'color' => '#5f7174'],
    'hero3'            => ['icon' => 'bi-badge-hd',                     'color' => '#5f7174'],
    'hero4'            => ['icon' => 'bi-rocket-takeoff',               'color' => '#5f7174'],
    'program_overview' => ['icon' => 'bi-journal-bookmark',             'color' => '#5f7174'],
    'overview'         => ['icon' => 'bi-grid-3x3-gap',                 'color' => '#5f7174'],
    'overview2'        => ['icon' => 'bi-collection',                   'color' => '#5f7174'],
    'about'            => ['icon' => 'bi-people',                       'color' => '#5f7174'],
    'about2'           => ['icon' => 'bi-person-lines-fill',            'color' => '#5f7174'],
    'sections'         => ['icon' => 'bi-layout-three-columns',         'color' => '#5f7174'],
    'sections2'        => ['icon' => 'bi-layout-wtf',                   'color' => '#5f7174'],
    'marquees'         => ['icon' => 'bi-arrows-move',                  'color' => '#5f7174'],
    'logo_slider'      => ['icon' => 'bi-images',                       'color' => '#5f7174'],
    'gallary'          => ['icon' => 'bi-camera',                       'color' => '#5f7174'],
    'testimonial'      => ['icon' => 'bi-chat-quote',                   'color' => '#5f7174'],
    'faq'              => ['icon' => 'bi-question-circle',              'color' => '#5f7174'],
    'closing_cta'      => ['icon' => 'bi-megaphone',                    'color' => '#5f7174'],
    'form_dark'        => ['icon' => 'bi-ui-checks',                    'color' => '#5f7174'],
    'form_light'       => ['icon' => 'bi-ui-checks-grid',              'color' => '#5f7174'],
];
@endphp
    <div class="container py-5 pb-wide">

        {{-- Header --}}
        <div class="pagetitle">
            <div>
                <h1>{{ $page->title }}</h1>
                <p class="fe-title-sub">Drag or use the arrows to reorder. Edits save as you go.</p>
            </div>
            <div class="d-flex gap-2">
                <a class="btn btn-outline-secondary" href="{{ route('pb.pages.edit', $page) }}">Page settings</a>
                <a class="btn btn-outline-secondary" href="{{ $page->status === 'published' ? route('page.show', $page->slug) : route('pb.blocks.preview', $page) }}" target="_blank" rel="noopener">
                    {{ $page->status === 'published' ? 'View live' : 'Preview draft' }} <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
                </a>
            </div>
        </div>

        {{-- Alerts (non-AJAX fallback) --}}
        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger">
                <div class="fw-semibold mb-1">Please fix the following:</div>
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="pb-split">
        <div class="pb-left">
        {{-- Add Block toolbar --}}
        <div class="card rounded-12 shadow-soft mb-4 p-3">
            <div class="d-flex align-items-center justify-content-between">
                <div class="text-muted small">
                    Sections on this page: <strong>{{ $blocks->count() }}</strong>
                </div>
                <button class="btn btn-primary" id="openBlockPickerBtn">
                    <i class="bi bi-plus-circle me-1"></i> Add Block
                </button>
            </div>
        </div>

        {{-- Blocks List --}}
        <div class="card rounded-12 shadow-soft">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div class="fw-semibold">Blocks</div>
                <small class="text-muted">Order saves automatically</small>
            </div>
            <div class="card-body p-0">
                <div id="blockLive" class="visually-hidden" role="status" aria-live="polite"></div>
                <ul class="list-group list-group-flush" id="blockList">
                    @forelse($blocks as $b)
                        @php
                            $meta = $blockMeta[$b->type] ?? ['icon' => 'bi-puzzle', 'color' => '#5f7174'];
                            $preview = \Illuminate\Support\Str::limit(
                                $b->data['title'] ?? $b->data['subtitle'] ?? $b->data['text']
                                    ?? ($b->data['items'][0]['title'] ?? null)
                                    ?? ($b->data['plans'][0]['title'] ?? null)
                                    ?? ($b->data['kicker'] ?? null)
                                    ?? '', 60
                            );
                        @endphp
                        <li class="list-group-item px-3 py-3 block-row" draggable="true" data-id="{{ $b->id }}">
                            <div class="d-flex align-items-center gap-3">
                                <span class="drag-handle text-muted" style="cursor:grab;user-select:none" title="Drag to reorder" aria-hidden="true"><i class="bi bi-grip-vertical"></i></span>

                                {{-- Coloured type icon --}}
                                <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                                     style="width:40px;height:40px;background:{{ $meta['color'] }}22;color:{{ $meta['color'] }}">
                                    <i class="bi {{ $meta['icon'] }} fs-5"></i>
                                </div>

                                {{-- Info --}}
                                <div class="flex-grow-1" style="min-width:0">
                                    <div class="d-flex align-items-center gap-2 flex-wrap">
                                        <span class="fw-semibold">{{ $meta['label'] ?? ucfirst(str_replace('_', ' ', $b->type)) }}</span>
                                        @if($b->variant && $b->variant !== 'default')
                                            <span class="badge bg-secondary-subtle text-secondary fw-normal">{{ $b->variant }}</span>
                                        @endif
                                        <span class="badge {{ $b->is_published ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}"
                                              data-pub-badge>{{ $b->is_published ? 'Live' : 'Draft' }}</span>
                                    </div>
                                    @if($preview)
                                        <div class="small text-muted text-truncate" data-block-preview>{{ $preview }}</div>
                                    @endif
                                </div>

                                {{-- Actions --}}
                                <div class="d-flex gap-1 flex-shrink-0">
                                    <button type="button" class="btn btn-outline-secondary btn-sm" data-action="move-up"
                                            aria-label="Move block up" title="Move up"><i class="bi bi-arrow-up" aria-hidden="true"></i></button>
                                    <button type="button" class="btn btn-outline-secondary btn-sm" data-action="move-down"
                                            aria-label="Move block down" title="Move down"><i class="bi bi-arrow-down" aria-hidden="true"></i></button>
                                    <button class="btn btn-outline-secondary btn-sm"
                                            data-action="toggle-publish"
                                            data-id="{{ $b->id }}"
                                            data-published="{{ $b->is_published ? '1' : '0' }}"
                                            title="{{ $b->is_published ? 'Unpublish' : 'Publish' }}">
                                        <i class="bi {{ $b->is_published ? 'bi-eye-slash' : 'bi-eye' }}"></i>
                                    </button>
                                    <button class="btn btn-outline-secondary btn-sm" data-action="edit"
                                            data-payload="{{ base64_encode(json_encode($b)) }}" title="Edit block">
                                        <i class="bi bi-pencil" aria-hidden="true"></i> Edit
                                    </button>
                                    <button class="btn btn-outline-secondary btn-sm" data-action="clone"
                                            data-id="{{ $b->id }}" title="Duplicate block">
                                        <i class="bi bi-files"></i>
                                    </button>
                                    <form method="POST" action="{{ route('pb.blocks.destroy', $b, false) }}" data-action="delete">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-outline-danger btn-sm" type="submit" title="Delete block">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </li>
                    @empty
                        <li class="list-group-item text-center text-muted py-5">
                            No blocks yet. Click <strong>Add Block</strong> above to get started.
                        </li>
                    @endforelse
                </ul>
            </div>
        </div>

        </div>{{-- /pb-left --}}

        {{-- Live preview: click a section to edit it --}}
        <div class="pb-right">
            <div class="pb-preview" id="pbPreview">
                <div class="pb-preview-bar">
                    <span class="fe-label-sm mb-0">Live preview</span>
                    <div class="pb-devices" role="group" aria-label="Preview size">
                        <button type="button" class="btn btn-sm btn-outline-secondary is-active" data-device="100%" aria-pressed="true">Desktop</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-device="820px" aria-pressed="false">Tablet</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-device="390px" aria-pressed="false">Phone</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary" id="pbReload" aria-label="Refresh preview" title="Refresh"><i class="bi bi-arrow-clockwise" aria-hidden="true"></i></button>
                    </div>
                </div>
                <div class="pb-preview-stage">
                    <iframe id="previewFrame" title="Page preview"
                            src="{{ route('pb.blocks.preview', $page, false) }}?pb_edit=1"
                            sandbox="allow-same-origin allow-scripts allow-forms"></iframe>
                </div>
                <p class="be-hint">Click any section in the preview to edit it. Drafts are included.</p>
            </div>
        </div>
        </div>{{-- /pb-split --}}
    </div>

    {{-- ============== Block Picker Modal ============== --}}
    <div class="modal fade" id="blockPickerModal" tabindex="-1">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-grid me-2"></i>Choose a Block Type</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="search" class="form-control mb-3" id="pickerSearch" placeholder="Search block types…">
                    <div class="row g-3" id="pickerGrid"></div>
                </div>
            </div>
        </div>
    </div>

    {{-- ============== Offcanvas Panel (Add/Edit) ============== --}}
    <div class="offcanvas offcanvas-end" id="blockPanel" tabindex="-1" aria-labelledby="blockPanelLabel"
         style="width:min(600px,100vw)">
        <div class="offcanvas-header border-bottom">
            <h5 class="offcanvas-title" id="blockPanelLabel">Configure Block</h5>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
        </div>
        <div class="offcanvas-body p-0 d-flex flex-column" style="height:calc(100% - 57px)">
            <form id="modalForm" method="POST" enctype="multipart/form-data" novalidate
                  class="d-flex flex-column h-100">
                @csrf
                {{-- Type / Variant / Published row --}}
                <div class="p-3 border-bottom flex-shrink-0">
                    <div class="row g-3">
                        <div class="col-md-5">
                            <label class="form-label small-label">Block Type</label>
                            <select class="form-select" id="modal_type" name="type" required>
                                @foreach ($blockTypes as $t)
                                    <option value="{{ $t }}">{{ ucfirst(str_replace('_', ' ', $t)) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small-label">Variant</label>
                            <select class="form-select" id="modal_variant" name="variant">
                                <option value="">Default</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small-label">Published</label>
                            <select class="form-select" name="is_published" id="modal_published">
                                <option value="1" selected>Yes</option>
                                <option value="0">No</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div id="blockSaveError" class="alert alert-danger d-none mx-3 mt-3 mb-0 flex-shrink-0" role="alert"></div>
                {{-- Scrollable dynamic fields --}}
                <div id="fieldMount" class="flex-grow-1 p-3" style="overflow-y:auto"></div>

                {{-- Sticky footer --}}
                <div class="border-top p-3 d-flex gap-2 justify-content-end bg-white flex-shrink-0">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="offcanvas">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="modalSubmit">Save</button>
                </div>
            </form>
        </div>
    </div>


@endsection

@push('scripts')
    @include('admin.pages.page_builder.blocks.partials.editor-script')
@endpush
