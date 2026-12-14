@props(['type' => 'info'])
<div {{ $attributes->class(["alert", "alert-{$type}"]) }}>@isset($title)<h2 {{ $title->attributes }}>{{ $title }}</h2>@endisset{{ $slot }}<x-alert-icon /></div>