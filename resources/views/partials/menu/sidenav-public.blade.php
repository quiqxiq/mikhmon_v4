<div id="sidenav" class="sidenav">
  <div class="menu text-center align-middle card-header" style="border-radius:0;"><h3>{{ $identity }}</h3></div>
  <a href="./?session={{ $session }}" class="menu {{ $active['shome'] }}"><i class="fa fa-dashboard"></i> {{ $t['dashboard'] }}</a>
  <!--hotspot-->
  <div class="dropdown-btn {{ $active['susers'] . $active['suserprof'] . $active['sactive'] . $active['shosts'] . $active['sipbind'] . $active['scookies'] }}"><i class="fa fa-wifi"></i> Hotspot
    <i class="fa fa-caret-down"></i>
  </div>
  <div class="dropdown-container {{ $open['umenu'] . $open['upmenu'] . $open['hamenu'] . $open['hmenu'] . $open['ibmenu'] . $open['cmenu'] }}">
   <!--users-->
  <div class="dropdown-btn {{ $active['susers'] }}"><i class="fa fa-users"></i> {{ $t['users'] }}
    <i class="fa fa-caret-down"></i>
  </div>
  <div class="dropdown-container {{ $open['umenu'] }}">
    <a href="./?hotspot=users&profile=all&session={{ $session }}" class="{{ $active['susersl'] }}"> &nbsp;&nbsp;&nbsp;<i class="fa fa-list "></i> {{ $t['user_list'] }} </a>
    <a href="./?hotspot-user=add&session={{ $session }}" class="{{ $active['sadduser'] }}"> &nbsp;&nbsp;&nbsp;<i class="fa fa-user-plus "></i> {{ $t['add_user'] }} </a>
    <a href="./?hotspot-user=generate&session={{ $session }}" class="{{ $active['sgenuser'] }}"> &nbsp;&nbsp;&nbsp;<i class="fa fa-user-plus"></i> {{ $t['generate'] }} </a>
  </div>
  <!--profile-->
  <div class="dropdown-btn {{ $active['suserprof'] }}"><i class=" fa fa-pie-chart"></i>  {{ $t['user_profile'] }}
    <i class="fa fa-caret-down"></i>
  </div>
  <div class="dropdown-container {{ $open['upmenu'] }}">
    <a href="./?hotspot=user-profiles&session={{ $session }}" class=" {{ $active['suserprofiles'] }}"> &nbsp;&nbsp;&nbsp;<i class="fa fa-list "></i> {{ $t['user_profile_list'] }} </a>
    <a href="./?user-profile=add&session={{ $session }}" class=" {{ $active['sadduserprof'] }}"> &nbsp;&nbsp;&nbsp;<i class="fa fa-plus-square "></i> {{ $t['add_user_profile'] }} </a>

  </div>
  <!--active-->
  <a href="./?hotspot=active&session={{ $session }}" class="menu {{ $active['sactive'] }}"><i class=" fa fa-wifi"></i> {{ $t['hotspot_active'] }}</a>
  <!--hosts-->
  <a href="./?hotspot=hosts&session={{ $session }}" class="menu {{ $active['shosts'] }}"><i class=" fa fa-laptop"></i> {{ $t['hosts'] }}</a>
  <!--ip bindings-->
  <a href="./?hotspot=ipbinding&session={{ $session }}" class="menu {{ $active['sipbind'] }}"><i class=" fa fa-address-book"></i> {{ $t['ip_bindings'] }}</a>
  <!--cookies-->
   <a href="./?hotspot=cookies&session={{ $session }}" class="menu {{ $active['scookies'] }}"><i class=" fa fa-hourglass"></i> {{ $t['hotspot_cookies'] }}</a>
  </div>
  <!--secrets-->
  <div class="dropdown-btn {{ $active['mppp'] }}"><i class="fa fa-users"></i> PPPOE Server
    <i class="fa fa-caret-down"></i>
  </div>
  <div class="dropdown-container {{ $open['pppmenu'] }}">
    <a href="./?ppp=secrets&profile=all&session={{ $session }}" class="{{ $active['ssecrets'] }}"> &nbsp;&nbsp;&nbsp;<i class="fa fa-list "></i> {{ $t['ppp_secrets'] }} </a>
    <a href="./?ppp=addsecret&session={{ $session }}" class="{{ $active['ssecrets'] }}"> &nbsp;&nbsp;&nbsp;<i class="fa fa-user-plus "></i> Add Secrets</a>
    <a href="./?ppp=active&session={{ $session }}" class="{{ $active['spactive'] }}"> &nbsp;&nbsp;&nbsp;<i class="fa fa-wifi"></i> {{ $t['ppp_active'] }}</a>
    <a href="./?ppp=nonactive&session={{ $session }}" class="{{ $active['spnonactive'] }}"> &nbsp;&nbsp;&nbsp;<i class="fa fa-user-times"></i> {{ $t['ppp_nonactive'] }}</a>
    <a href="./?ppp=profiles&session={{ $session }}" class="{{ $active['spprofile'] }}"> &nbsp;&nbsp;&nbsp;<i class="fa fa-list "></i> {{ $t['ppp_profiles'] }} </a>
    <a href="./?ppp=add-profile&session={{ $session }}"> &nbsp;&nbsp;&nbsp;<i class="fa fa-user-plus "></i> Add PPP Profile</a>
  </div>
  <!--quick print-->
  <a href="./?hotspot=quick-print&session={{ $session }}" class="menu {{ $active['squick'] }}"> <i class="fa fa-print"></i> {{ $t['quick_print'] }} </a>
  <!--vouchers-->
  <a href="./?hotspot=users-by-profile&session={{ $session }}" class="menu {{ $active['susersbp'] }}"> <i class="fa fa-ticket"></i> {{ $t['vouchers'] }} </a>
   <!--log-->
  <div class="dropdown-btn {{ $active['log'] }}"><i class=" fa fa-align-justify"></i> {{ $t['log'] }}
    <i class="fa fa-caret-down"></i>
  </div>
  <div class="dropdown-container {{ $open['lmenu'] }}">
    <a href="./?hotspot=log&session={{ $session }}" class="{{ $active['slog'] }}"> <i class="fa fa-wifi "></i> {{ $t['hotspot_log'] }} </a>
    <a href="./?report=userlog&idbl={{ $idbl }}&session={{ $session }}" class=" {{ $active['sulog'] }}"> <i class="fa fa-users "></i> {{ $t['user_log'] }} </a>
  </div>
  <!--system-->
  <div class="dropdown-btn {{ $active['sysmenu'] }}"><i class=" fa fa-gear"></i> {{ $t['system'] }}
    <i class="fa fa-caret-down"></i> &nbsp;
  </div>
  <div class="dropdown-container {{ $open['schmenu'] }}">
    <a href="./?system=scheduler&session={{ $session }}" class="{{ $active['ssch'] }}"> <i class="fa fa-clock-o "></i> {{ $t['system_scheduler'] }} </a>
    <a href="./admin.php?id=reboot&session={{ $session }}" class=""> <i class="fa fa-power-off "></i> {{ $t['system_reboot'] }} </a>
    <a href="./admin.php?id=shutdown&session={{ $session }}" class=""> <i class="fa fa-power-off "></i> {{ $t['system_off'] }} </a>
  </div>
  <!--dhcp leases-->
  <a href="./?hotspot=dhcp-leases&session={{ $session }}" class="menu {{ $active['slease'] }}"><i class=" fa fa-sitemap"></i> {{ $t['dhcp_leases'] }}</a>
  <!--traffic monitor-->
  <a href="./?interface=traffic-monitor&session={{ $session }}" class="menu {{ $active['strafficmonitor'] }}"><i class=" fa fa-area-chart"></i> {{ $t['traffic_monitor'] }}</a>
  <!--report-->
  <a href="./?report=selling&idbl={{ $idbl }}&session={{ $session }}" class="menu {{ $active['sselling'] }}"><i class="nav-icon fa fa-money"></i> {{ $t['report'] }}</a>
  <!--settings-->
  <div class="dropdown-btn {{ $active['ssett'] }}"><i class=" fa fa-gear"></i> {{ $t['settings'] }}
    <i class="fa fa-caret-down"></i> &nbsp;
  </div>
  <div class="dropdown-container {{ $open['settmenu'] }}">
  <a href="./admin.php?id=settings&session={{ $session }}" class="menu "> <i class="fa fa-gear "></i> {{ $t['session_settings'] }} </a>
  <a href="./admin.php?id=sessions" class="menu "> <i class="fa fa-gear "></i> {{ $t['admin_settings'] }} </a>
  <a href="./?hotspot=uplogo&session={{ $session }}" class="menu {{ $active['uplogo'] }}"> <i class="fa fa-upload "></i> {{ $t['upload_logo'] }} </a>
  <a href="./?hotspot=template-editor&template=default&session={{ $session }}" class="menu {{ $active['teditor'] }}"> <i class="fa fa-edit "></i> {{ $t['template_editor'] }} </a>
  </div>
  <!--about-->
  <a href="./?hotspot=about&session={{ $session }}" class="menu {{ $active['sabout'] }}"><i class="fa fa-info-circle"></i> {{ $t['about'] }}</a>

</div>
