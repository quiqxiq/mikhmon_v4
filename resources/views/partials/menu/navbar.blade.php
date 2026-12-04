<div id="navbar" class="navbar">
  <div class="navbar-left">
    <a id="brand" class="text-center" href="{{ $brand_href }}">MIKHMON</a>

<a id="openNav" class="navbar-hover" href="javascript:void(0)"><i class="fa fa-bars"></i></a>
<a id="closeNav" class="navbar-hover" href="javascript:void(0)"><i class="fa fa-bars"></i></a>
<a id="cpage" class="navbar-left" href="javascript:void(0)">{{ $mpage }}</a>
</div>
 <div class="navbar-right">
  <a id="logout" href="{{ $logout_url }}" ><i class="fa fa-sign-out mr-1"></i> {{ $t['logout'] }}</a>
  <select class="stheme ses text-right mr-t-10 pd-5">
    <option> {{ $t['theme'] }}</option>
    @foreach ($themes as $themeOption)
    <option value="{{ $url }}&amp;set-theme={{ $themeOption['value'] }}">{{ $themeOption['label'] }}</option>
    @endforeach
  </select>
  @if ($is_admin)
  <select class="slang ses text-right mr-t-10 pd-5">
    <option> {{ $t['language'] }}</option>
    @foreach ($languages as $languageOption)
    <option value="{{ $url }}&amp;setlang={{ $languageOption['code'] }}">{{ $languageOption['label'] }}</option>
    @endforeach
  </select>
  @else
  <select class="connect optfa ses text-right mr-t-10 pd-5">
    <option id="AppSession" value="{{ $session }}">{{ $hotspotname }}</option>
    @foreach ($sessions as $sessionOption)
    <option value="{{ $sessionOption['name'] }}">{{ $sessionOption['name'] }}@if ($sessionOption['current']) &#x2666;@endif</option>
    @endforeach
  </select>
  @endif
  <a title="Idle Timeout" style="{{ $idle_style }}"><span style="width:70px;" class="pd-5 radius-3"><i class="fa fa-clock-o mr-1"></i>  <span class="mr-1" id="timer"></span></span></a>
</div>
</div>
