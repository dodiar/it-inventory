@php
    $map = [
        'AVAILABLE' => 'bg-green-lt',
        'IN_USE' => 'bg-blue-lt',
        'MAINTENANCE' => 'bg-yellow-lt',
        'LOST' => 'bg-red-lt',
        'RETIRED' => 'bg-secondary-lt',
        'GOOD' => 'bg-green-lt',
        'FAIR' => 'bg-yellow-lt',
        'DAMAGED' => 'bg-red-lt',
        'SERIALIZED' => 'bg-purple-lt',
        'QUANTITY' => 'bg-azure-lt',
        'OPEN' => 'bg-yellow-lt',
        'IN_PROGRESS' => 'bg-blue-lt',
        'RESOLVED' => 'bg-green-lt',
        'CANCELLED' => 'bg-secondary-lt',
        'RECEIVE' => 'bg-green-lt',
        'ISSUE' => 'bg-orange-lt',
        'TRANSFER' => 'bg-blue-lt',
        'ADJUST_IN' => 'bg-teal-lt',
        'ADJUST_OUT' => 'bg-red-lt',
        'RETURN' => 'bg-cyan-lt',
    ];
    $class = $map[$value ?? ''] ?? 'bg-secondary-lt';
@endphp
<span class="badge {{ $class }}">{{ $value }}</span>
