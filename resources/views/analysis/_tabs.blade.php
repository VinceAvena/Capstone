<nav class="tabs mb" aria-label="Price tools">
    <a href="{{ route('prices.index') }}" class="{{ request()->routeIs('prices.*') ? 'active' : '' }}">Price Board</a>
    <a href="{{ route('analysis.trends', request()->only('commodity')) }}" class="{{ request()->routeIs('analysis.trends') ? 'active' : '' }}">Price Trends</a>
    <a href="{{ route('analysis.compare', request()->only('commodity')) }}" class="{{ request()->routeIs('analysis.compare') ? 'active' : '' }}">Compare Prices</a>
</nav>
