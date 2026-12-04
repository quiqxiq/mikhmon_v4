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
if (session_status() === PHP_SESSION_NONE) session_start();
// hide all error
error_reporting(0);
if (!isset($_SESSION["mikhmon"])) {
	header("Location:../admin.php?id=login");
} else {

	$idhr = isset($_GET['idhr']) ? (string)$_GET['idhr'] : '';
	$idbl = isset($_GET['idbl']) ? (string)$_GET['idbl'] : '';
	$remdata = isset($_POST['remdata']) ? $_POST['remdata'] : null;

	$data = \App\Services\Legacy\UserLogBuilder::fetch(
		$API,
		(string)$iphost,
		(string)$userhost,
		(string)$passwdhost,
		$idhr,
		$idbl
	);
	$ARRAY = $data['rows'];
	$filedownload = $data['filedownload'];
	$shf = $data['shf'];
	$shd = $data['shd'];

	echo \App\Services\Legacy\UserLogBuilder::render(
		$idhr,
		$idbl,
		$filedownload,
		$ARRAY,
		isset($session) ? (string)$session : ''
	);
}
