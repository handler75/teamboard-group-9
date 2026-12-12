@props(['user', 'size' => 'regular'])

@php
    $viewer = auth()->user();
    $canViewPhoto = $user->photo_path
        && ($user->is($viewer) || ($user->isEmployee() && ($user->is_active || $viewer?->can('manage-employees'))));
@endphp

<span class="user-avatar user-avatar-{{ $size }} avatar-tone-{{ $user->id % 6 }}" aria-hidden="true">
    @if ($canViewPhoto)
        <img src="{{ route('employees.photo', $user) }}" alt="" loading="lazy">
    @else
        <span>{{ $user->initials() }}</span>
    @endif
</span>
