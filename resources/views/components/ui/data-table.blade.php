@props([
    'headers'   => [],
    'loading'   => false,
    'empty'     => 'Aucun résultat.',
    'emptyIcon' => 'fas fa-inbox',
    'id'        => null,
])

<div class="table-wrapper" {{ $id ? "id=$id" : '' }}>
    {{-- Loader overlay --}}
    @if($loading)
    <div style="display:flex;align-items:center;justify-content:center;padding:3rem;gap:.75rem;color:#888">
        <i class="fas fa-spinner fa-spin" style="font-size:1.25rem;color:#7B3FA0"></i>
        <span>Chargement...</span>
    </div>
    @else
    <table class="table">
        @if(!empty($headers))
        <thead>
            <tr>
                @foreach($headers as $header)
                <th>{{ $header }}</th>
                @endforeach
            </tr>
        </thead>
        @endif
        <tbody>
            {{ $slot }}
        </tbody>
    </table>
    @endif
</div>
