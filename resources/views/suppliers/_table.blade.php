{{-- resources/views/suppliers/_table.blade.php --}}
{{-- Table (cards) + pagination. Ito ang napapalitan ng live search. --}}

<div class="sp-table-wrap">
    <table class="sp-table">

        <thead>
            <tr>
                <th>#</th>
                <th>Supplier</th>
                <th>TIN</th>
                <th>Address</th>
                <th>Contact</th>
                <th>Actions</th>
            </tr>
        </thead>

        <tbody>
            @forelse($suppliers as $supplier)
                <tr>
                    <td class="sp-num">
                        {{ $suppliers->firstItem() + $loop->index }}
                    </td>

                    <td class="sp-name-cell">
                        <div class="sp-name">
                            <div class="sp-avatar">
                                {{ mb_strtoupper(mb_substr($supplier->supplier_name, 0, 1)) }}
                            </div>

                            <div class="sp-name-text">
                                <strong>{{ $supplier->supplier_name }}</strong>

                                @if($supplier->contact_person)
                                    <span>{{ $supplier->contact_person }}</span>
                                @endif
                            </div>
                        </div>
                    </td>

                    <td data-label="TIN">
                        <span class="sp-tin">{{ $supplier->tin }}</span>
                    </td>

                    <td data-label="Address">
                        @if($supplier->address)
                            <div class="sp-address" title="{{ $supplier->address }}">
                                {{ $supplier->address }}
                            </div>
                        @else
                            <span class="sp-muted">—</span>
                        @endif
                    </td>

                    <td data-label="Contact">
                        @if($supplier->contact_number || $supplier->email)
                            <div class="sp-contact">
                                @if($supplier->contact_number)
                                    <div>{{ $supplier->contact_number }}</div>
                                @endif

                                @if($supplier->email)
                                    <div class="email">{{ $supplier->email }}</div>
                                @endif
                            </div>
                        @else
                            <span class="sp-muted">—</span>
                        @endif
                    </td>

                    <td>
                        <div class="sp-actions">

                            {{-- Edit --}}
                            <a href="{{ route('suppliers.edit', $supplier) }}" class="sp-action edit">
                                <svg class="sp-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M12 20h9"/>
                                    <path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/>
                                </svg>
                                Edit
                            </a>

                            {{-- Delete with SweetAlert2 --}}
                            <form
                                method="POST"
                                action="{{ route('suppliers.destroy', $supplier) }}"
                                class="supplier-delete-form"
                                data-supplier="{{ $supplier->supplier_name }}">

                                @csrf
                                @method('DELETE')

                                <button type="submit" class="sp-action delete">
                                    <svg class="sp-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6M10 11v6M14 11v6"/>
                                    </svg>
                                    Delete
                                </button>
                            </form>

                        </div>
                    </td>
                </tr>

            @empty
                <tr>
                    <td colspan="6">
                        <div class="sp-empty">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M3 21h18M5 21V7l7-4 7 4v14M9 9h1M14 9h1M9 13h1M14 13h1M10 21v-4h4v4"/>
                            </svg>

                            @if($search)
                                <h3>No results for "{{ $search }}"</h3>
                                <p>Check the spelling or try a different name, TIN, or address.</p>
                                <a href="{{ route('suppliers.index') }}" class="sp-btn-primary js-clear-search">
                                    Clear search
                                </a>
                            @else
                                <h3>No suppliers yet</h3>
                                <p>Add your first supplier to start using it in deliveries.</p>
                                <a href="{{ route('suppliers.create') }}" class="sp-btn-primary">
                                    Add supplier
                                </a>
                            @endif
                        </div>
                    </td>
                </tr>
            @endforelse
        </tbody>

    </table>
</div>

{{-- Pagination (hindi kailangan ng Tailwind) --}}
@if($suppliers->hasPages())
    @php
        $pages = $suppliers->withQueryString();
        $start = max(1, $pages->currentPage() - 2);
        $end = min($pages->lastPage(), $pages->currentPage() + 2);
    @endphp

    <nav class="sp-pagination sp-pager" aria-label="Pagination">
        <div class="sp-pager-info">
            Showing {{ $pages->firstItem() }} to {{ $pages->lastItem() }} of {{ $pages->total() }} results
        </div>

        <div class="sp-pager-links">
            @if($pages->onFirstPage())
                <span class="disabled">&lsaquo;</span>
            @else
                <a href="{{ $pages->previousPageUrl() }}" aria-label="Previous page">&lsaquo;</a>
            @endif

            @foreach($pages->getUrlRange($start, $end) as $page => $url)
                @if($page == $pages->currentPage())
                    <span class="current" aria-current="page">{{ $page }}</span>
                @else
                    <a href="{{ $url }}">{{ $page }}</a>
                @endif
            @endforeach

            @if($pages->hasMorePages())
                <a href="{{ $pages->nextPageUrl() }}" aria-label="Next page">&rsaquo;</a>
            @else
                <span class="disabled">&rsaquo;</span>
            @endif
        </div>
    </nav>
@endif