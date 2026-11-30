@props([
    'headers'   => [],
    'loading'   => false,
    'empty'     => 'Aucun résultat.',
    'emptyIcon' => 'fas fa-inbox',
    'id'        => null,
    'striped'   => false,
    'compact'   => false,
])

<div {{ $attributes->merge(['class' => 'table-wrapper']) }} @if($id) id="{{ $id }}" @endif>
    @if($loading)
        <x-ui.loader />
    @else
        <table class="table @if($striped) table--striped @endif @if($compact) table--sm @endif">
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
