@props(['qty', 'qtyMin'])

@php
if ($qty <= 0)           { $type = 'stock-rupture'; $label = 'Rupture'; }
elseif ($qty <= $qtyMin) { $type = 'stock-alerte';  $label = 'Alerte';  }
else                     { $type = 'stock-ok';       $label = 'OK';      }
@endphp

<x-ui.badge :type="$type">{{ $label }} ({{ $qty }})</x-ui.badge>
