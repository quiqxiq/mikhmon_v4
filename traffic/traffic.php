<?php
/*
 *  Copyright (C) 2018 Laksamadi Guko.
 *
 *  This program is free software; you can redistribute it and/or modify
 *  it under the terms of the GNU General Public License as published by
 *  the Free Software Foundation; either version 2 of the License, or
 *  (at your option) any later version.
 *
 *  This program is distributed in the hope that it will be useful,
 *  but WITHOUT ANY WARRANTY; without even the implied warranty of
 *  MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 *  GNU General Public License for more details.
 *
 *  You should have received a copy of the GNU General Public License
 *  along with this program.  If not, see <http://www.gnu.org/licenses/>.
 */
session_start();
// hide all error
error_reporting(0);
if(!isset($_SESSION["mikhmon"])){
  header("Location:../admin.php?id=login");
}else{
// load session MikroTik
$session = $_GET['session'];
$interface = $_GET['iface'];
//echo $interface
// load config
include('../include/config.php');
include('../include/readcfg.php');

// Do not serialise parallel AJAX requests on the session lock.
session_write_close();

// routeros api
require_once(__DIR__ . '/../include/bootstrap.php');
include_once('../lib/routeros_api.class.php');
include_once('../lib/router.php');
include_once('../lib/formatbytesbites.php');

$rows = array();
$rows2 = array();
$result = array();
$API = mikhmon_router_connect($session, array(
  'attempts' => 1,
  'delay' => 0,
  'timeout' => 2,
  'read_timeout' => 8,
));

if ($API instanceof RouterosAPI && $interface !== '') {
  try {
    $getinterfacetraffic = $API->comm("/interface/monitor-traffic", array(
      "interface" => "$interface",
      "once" => "",
    ));
    if (isset($getinterfacetraffic[0]) && is_array($getinterfacetraffic[0])) {
      $ftx = isset($getinterfacetraffic[0]['tx-bits-per-second']) ? $getinterfacetraffic[0]['tx-bits-per-second'] : 0;
      $frx = isset($getinterfacetraffic[0]['rx-bits-per-second']) ? $getinterfacetraffic[0]['rx-bits-per-second'] : 0;

      $rows['name'] = 'Tx';
      $rows['data'][] = $ftx;
      $rows2['name'] = 'Rx';
      $rows2['data'][] = $frx;
      array_push($result, $rows);
      array_push($result, $rows2);
    }
  } finally {
    $API->disconnect();
  }
}

header('Content-Type: application/json; charset=utf-8');
print json_encode($result);
}
?>