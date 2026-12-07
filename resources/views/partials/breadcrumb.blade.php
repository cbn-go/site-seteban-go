@if(!empty($items))
<nav aria-label="Trilha" class="trail flex flex-wrap items-center gap-x-2 gap-y-1 text-small text-primary-200">
    @foreach($items as $index => $crumb)
        @if($index > 0)
            <span aria-hidden="true" class="text-primary-400">/</span>
        @endif
        @if(!empty($crumb['href']))
            <a href="{{ $crumb['href'] }}" class="text-primary-200 no-underline hover:text-white hover:underline">{{ $crumb['label'] }}</a>
        @else
            <span aria-current="page" class="font-semibold text-white">{{ $crumb['label'] }}</span>
        @endif
    @endforeach
</nav>
@endif
