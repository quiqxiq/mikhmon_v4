<div id="sidenav" class="sidenav">
@if ($sidenav_mode === 'session')
  <div class="menu text-center align-middle card-header" style="border-radius:0;"><h3 id="AppSession">{{ $session }}</h3></div>
  <a class="connect menu {{ $active['shome'] }}" id="{{ $session }}&c=settings"><i class='fa fa-tachometer'></i> {{ $t['dashboard'] }}</a>
  <a  href="./admin.php?id=settings&session={{ $session }}" class="menu {{ $active['ssettings'] }}" title="App Settings"><i class='fa fa-gear'></i> {{ $t['session_settings'] }}</a>
  <a href="./admin.php?id=uplogo&session={{ $session }}" class="menu {{ $active['suplogo'] }}"><i class="fa fa-upload "></i> {{ $t['upload_logo'] }}</a>
  <a href="./admin.php?id=editor&template=default&session={{ $session }}" class="menu {{ $active['seditor'] }}"><i class="fa fa-edit"></i> {{ $t['template_editor'] }}</a>
  <div class="menu spa"></div>
@endif
  <a href="./admin.php?id=sessions" class="menu {{ $active['ssesslist'] }}"><i class="fa fa-gear"></i> {{ $t['admin_settings'] }}</a>
  <a href="./admin.php?id=settings&router=new" class="menu {{ $active['snsettings'] }}"><i class="fa fa-plus"></i> {{ $t['add_router'] }}</a>
  <a href="./admin.php?id=about" class="menu {{ $active['sabout'] }}"><i class="fa fa-info-circle"></i> {{ $t['about'] }}</a>

</div>
