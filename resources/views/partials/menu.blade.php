<span style="display:none;" id="idto">{{ $idleto }}</span>

@if ($is_admin)
@include('partials.menu.navbar')
@include('partials.menu.sidenav-admin')
@else
@include('partials.menu.navbar')
@include('partials.menu.sidenav-public')
@endif
@include('partials.menu.scripts')
<div id="notify"><div class="message"></div></div>
<div id="temp"></div>
{!! $info_html !!}

<div id="main">
<div id="loading" class="lds-dual-ring"></div>
@if ($main_container_style === '')
<div class="main-container">
@else
<div class="main-container" style="{{ $main_container_style }}">
@endif
