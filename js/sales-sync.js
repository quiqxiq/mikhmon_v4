/*
 * Sales sync UI: 1-pass NDJSON streaming sync, status view, cancel, probe,
 * and optional cleanup of invalid router scripts.
 * Config is provided by the report page as window.MM_SYNC.
 */
(function () {
  "use strict";

  var cfg = window.MM_SYNC || {};
  var session = cfg.session || "";
  var endpoint = cfg.endpoint || "./process/sales_sync.php";
  var streamEndpoint = cfg.streamEndpoint || "./process/sales_sync_stream.php";
  var csrf = cfg.csrf || "";
  var polling = false;
  var running = false;
  var liveCompare = null;
  var lastRun = null;
  var streamAbort = null;
  var currentRunId = 0;

  function $(id) { return document.getElementById(id); }
  function esc(value) {
    return String(value == null ? "" : value).replace(/[&<>"']/g, function (ch) {
      return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[ch];
    });
  }
  function fmt(n) {
    n = Number(n || 0);
    return n.toLocaleString("id-ID");
  }
  function pct(v) {
    return (v === null || typeof v === "undefined") ? "-" : (Number(v).toLocaleString("id-ID", { maximumFractionDigits: 1 }) + "%");
  }

  function post(action, extra) {
    var params = new URLSearchParams();
    params.set("action", action);
    params.set("session", session);
    params.set("csrf", csrf);
    if (extra) {
      Object.keys(extra).forEach(function (k) { params.set(k, extra[k]); });
    }
    return fetch(endpoint, {
      method: "POST",
      credentials: "same-origin",
      headers: { "Content-Type": "application/x-www-form-urlencoded;charset=UTF-8" },
      body: params.toString()
    }).then(function (r) {
      return r.text().then(function (text) {
        var data;
        try { data = JSON.parse(text); } catch (e) {
          throw new Error("Respons tidak valid: " + text.slice(0, 120));
        }
        if (!r.ok || !data || data.ok === false) {
          throw new Error((data && data.error) ? data.error : ("HTTP " + r.status));
        }
        if (data.csrf) { csrf = data.csrf; }
        return data;
      });
    });
  }

  function setProgress(percent, indeterminate, phaseLabel) {
    var bar = $("mmSyncBar");
    var pctEl = $("mmSyncPercent");
    var phaseEl = $("mmSyncPhase");
    var clamped = Math.max(0, Math.min(100, Number(percent || 0)));
    if (bar) {
      var wrap = bar.parentNode;
      if (indeterminate) {
        if (wrap) { wrap.classList.add("is-indeterminate"); }
        bar.style.width = "35%";
      } else {
        if (wrap) { wrap.classList.remove("is-indeterminate"); }
        bar.style.width = clamped + "%";
      }
    }
    if (pctEl) {
      pctEl.textContent = indeterminate && clamped <= 0
        ? "..."
        : (clamped.toLocaleString("id-ID", { maximumFractionDigits: 1 }) + "%");
    }
    if (phaseEl && phaseLabel) {
      phaseEl.textContent = phaseLabel;
    }
  }

  function updateStartButton(missing, inSync) {
    var startBtn = $("mmSyncStart");
    if (!startBtn || running) { return; }
    if (Number(missing || 0) > 0) {
      startBtn.innerHTML = '<i class="fa fa-play"></i> Sinkronkan (' + fmt(missing) + ')';
    } else if (inSync) {
      startBtn.innerHTML = '<i class="fa fa-refresh"></i> Sinkronkan Ulang';
    } else {
      startBtn.innerHTML = '<i class="fa fa-play"></i> Mulai Sinkronisasi';
    }
  }

  function updateInvalidButton(invalidCount) {
    var btn = $("mmSyncDeleteInvalid");
    if (!btn) { return; }
    var n = Number(invalidCount || 0);
    if (!running && n > 0) {
      btn.style.display = "";
      btn.innerHTML = '<i class="fa fa-trash"></i> Hapus Script Invalid (' + fmt(n) + ')';
    } else {
      btn.style.display = "none";
    }
  }

  function reloadClean() {
    if (window.location.hash === "#mmSyncModal") {
      window.location.hash = "_";
      if (window.history && window.history.replaceState) {
        window.history.replaceState(null, document.title, window.location.pathname + window.location.search);
      }
    }
    location.reload();
  }

  function renderLiveCompare(c) {
    if (!c || running || polling) { return; }
    var info = $("mmSyncInfo");
    var badge = $("mmSyncBadge");
    var missing = Number(c.missing || 0);
    var invalid = Number(c.invalid || 0);
    if (info) {
      info.innerHTML = "MikroTik live: <b>" + fmt(c.router_total) + "</b> record valid"
        + (invalid > 0 ? " <span class='text-orange'>(" + fmt(invalid) + " invalid)</span>" : "")
        + " &nbsp;|&nbsp; Database: <b>" + fmt(c.db_total) + "</b>"
        + " &nbsp;|&nbsp; Cocok: <b>" + fmt(c.matched) + "</b>"
        + " &nbsp;|&nbsp; Belum: <b class='" + (missing > 0 ? "text-orange" : "text-green") + "'>" + fmt(missing) + "</b>"
        + (c.unsynced_percent !== null && typeof c.unsynced_percent !== "undefined" ? " (" + pct(c.unsynced_percent) + ")" : "")
        + (c.archive_extra ? "<br><span class='mm-muted'>Arsip DB: " + fmt(c.archive_extra) + " · bukan kegagalan sync</span>" : "")
        + (c.checked_at ? "<br><span class='mm-muted'>Perbandingan live: " + esc(c.checked_at) + "</span>" : "");
    }
    if (badge) {
      badge.className = "mm-badge " + (missing === 0 ? "bg-green text-white" : "bg-orange text-white");
      badge.innerHTML = '<i class="fa fa-' + (missing === 0 ? "check" : "refresh") + '"></i> '
        + (missing === 0 ? "100% Sinkron" : "Belum tersinkron " + fmt(missing) + " (" + pct(c.unsynced_percent) + ")")
        + (invalid > 0 ? " · " + fmt(invalid) + " invalid" : "");
    }
    var pageWrap = $("mmPageSourceWrap");
    if (pageWrap) {
      var cls = missing === 0 ? "bg-green text-white" : "bg-orange text-white";
      var label = missing === 0
        ? '<i class="fa fa-check"></i> 100% Sinkron'
          + (invalid > 0 ? ' · ' + fmt(invalid) + ' invalid' : '')
          + (c.archive_extra ? ' · ' + fmt(c.archive_extra) + ' arsip DB' : '')
        : '<i class="fa fa-refresh"></i> Belum tersinkron ' + fmt(missing) + (c.unsynced_percent !== null ? ' (' + pct(c.unsynced_percent) + ')' : '');
      pageWrap.innerHTML = '<span class="mm-badge ' + cls + '">' + label + '</span>';
    }
    if (c.synced_percent !== null && typeof c.synced_percent !== "undefined") {
      setProgress(Number(c.synced_percent), false, missing === 0 ? "Data live sudah sinkron" : "Ditemukan data belum tersinkron");
    }
    updateStartButton(missing, missing === 0);
    updateInvalidButton(invalid);
  }

  function render(data) {
    if (!data) { return; }
    var info = $("mmSyncInfo");
    var badge = $("mmSyncBadge");
    var router = data.router || {};
    var db = data.db || {};
    var run = data.run || null;
    var prog = data.progress || null;
    lastRun = run;

    var active = run && ["queued", "starting", "scanning", "importing", "verifying"].indexOf(String(run.status)) !== -1;

    if (!active && liveCompare && (!run || (run.status === "done" && (!run.finished_at || (liveCompare.checked_at && liveCompare.checked_at >= run.finished_at))))) {
      renderLiveCompare(liveCompare);
      return;
    }

    var liveCount = Number(window.MM_LIVE_COUNT || 0);
    if (info) {
      if (liveCount > 0 && !Number(db.total || 0) && !run) {
        info.innerHTML = "MikroTik live: <b>" + fmt(liveCount) + "</b> record &nbsp;|&nbsp; Database: <b>0</b> &nbsp;|&nbsp; <b class='text-orange'>Belum diimpor</b>";
        setProgress(0, false, "Siap impor dari MikroTik");
        updateStartButton(liveCount, false);
        updateInvalidButton(0);
        return;
      }
      var validRouter = Math.max(0, Number(router.records || 0) - Number(db.invalid || 0));
      var parts = [];
      parts.push("MikroTik: <b>" + (router.records != null ? fmt(validRouter) : "?") + "</b> record valid");
      if (Number(router.scanned_scripts || 0) > 0) {
        parts.push("Scan: <b>" + fmt(router.scanned_scripts) + "</b>" + (Number(router.expected_scripts || 0) > 0 ? " / " + fmt(router.expected_scripts) : "") + " script");
      }
      parts.push("Database: <b>" + fmt(db.total) + "</b>");
      parts.push("Cocok: <b>" + fmt(db.matched) + "</b>");
      if (db.missing) { parts.push("<b class='text-orange'>" + fmt(db.missing) + "</b> belum diimpor"); }
      if (db.invalid) { parts.push("<b class='text-orange'>" + fmt(db.invalid) + "</b> gagal format (invalid)"); }
      if (data.unsynced_percent !== null && typeof data.unsynced_percent !== "undefined") {
        parts.push("<b class='" + (Number(data.unsynced || 0) > 0 ? "text-orange" : "text-green") + "'>" + pct(data.unsynced_percent) + "</b> belum tersinkron");
      } else if (!active) {
        parts.push("<b>Belum diverifikasi</b>");
      }
      if (data.archive_extra !== null && typeof data.archive_extra !== "undefined" && data.archive_extra > 0) {
        parts.push("<span class='mm-muted'>" + fmt(data.archive_extra) + " arsip DB</span>");
      }
      info.innerHTML = parts.join(" &nbsp;|&nbsp; ");
      var samplesInvalid = (data.samples && Array.isArray(data.samples.invalid) && data.samples.invalid.length)
        ? data.samples.invalid
        : (Array.isArray(data.invalid_samples) ? data.invalid_samples : []);
      if (samplesInvalid.length > 0) {
        var preview = samplesInvalid.slice(0, 3).map(function (item) {
          return esc(typeof item === "string" ? item : (item && item.name ? item.name : ""));
        }).filter(Boolean).join(", ");
        if (preview) {
          info.innerHTML += "<br><span class='mm-muted'>Contoh script invalid di MikroTik (diabaikan dari impor): " + preview + "</span>";
        }
      }
    }

    if (badge) {
      if (data.empty) {
        badge.className = "mm-badge bg-grey text-white";
        badge.innerHTML = "Belum ada data";
      } else if (data.in_sync || (data.verified && Number(data.unsynced || 0) === 0)) {
        badge.className = "mm-badge bg-green text-white";
        badge.innerHTML = '<i class="fa fa-check"></i> 100% Sinkron'
          + (db.invalid ? ' · ' + fmt(db.invalid) + ' invalid' : '')
          + (data.archive_extra ? ' · ' + fmt(data.archive_extra) + ' arsip DB' : '');
      } else if (data.unsynced_percent !== null && typeof data.unsynced_percent !== "undefined") {
        badge.className = "mm-badge " + (Number(data.unsynced || 0) === 0 ? "bg-blue text-white" : "bg-orange text-white");
        badge.innerHTML = '<i class="fa fa-refresh"></i> Belum tersinkron ' + pct(data.unsynced_percent) + ' (' + fmt(data.unsynced || 0) + ')';
      } else {
        badge.className = "mm-badge bg-yellow text-dark";
        badge.innerHTML = '<i class="fa fa-refresh"></i> Belum diverifikasi';
      }
    }

    if (prog) {
      setProgress(prog.percent, !!prog.indeterminate, prog.label || "");
    } else if (active) {
      setProgress(10, true, "Memproses sinkronisasi…");
    } else if (run && run.status === "done") {
      setProgress(100, false, "Sinkronisasi selesai");
    }

    if (run && (run.status === "failed" || run.status === "stalled") && info) {
      info.innerHTML += "<br><b class='text-red'>" + esc(run.error || "sync gagal") + "</b>";
    }
    if (run && Number(run.deleted_router || 0) > 0 && info) {
      info.innerHTML += "<br><span class='text-green'>Script penjualan dihapus dari MikroTik: <b>" + fmt(run.deleted_router) + "</b></span>";
    }
    if (run && run.delete_error && info) {
      info.innerHTML += "<br><span class='text-red'>Sebagian penghapusan gagal: " + esc(run.delete_error) + "</span>";
    }
    if (!active) {
      updateStartButton(Number(data.unsynced || db.missing || 0), !!data.in_sync || (!!data.verified && Number(data.unsynced || 0) === 0));
      updateInvalidButton(Number(db.invalid || 0));
    }
  }

  function loadStatus() {
    return post("status", {}).then(function (data) {
      render(data);
      return data;
    });
  }

  function pollUntilDone() {
    if (polling) { return; }
    polling = true;
    var attempts = 0;
    var inFlight = false;
    var timer = setInterval(function () {
      if (document.hidden || inFlight) { return; }
      inFlight = true;
      attempts++;
      loadStatus().then(function (data) {
        var run = data.run || null;
        var status = run ? run.status : "done";
        if (!run || ["done", "failed", "canceled", "stalled"].indexOf(status) !== -1) {
          clearInterval(timer);
          polling = false;
          setRunning(false);
          if (data.in_sync || (run && status === "done")) {
            setProgress(100, false, "Sinkronisasi selesai · memuat ulang…");
            setTimeout(reloadClean, 700);
          }
        }
      }).catch(function (err) {
        clearInterval(timer);
        polling = false;
        setRunning(false);
        showError(err.message);
      }).finally(function () {
        inFlight = false;
      });
      if (attempts > 450) {
        clearInterval(timer);
        polling = false;
        setRunning(false);
      }
    }, 2000);
    loadStatus().catch(function () { /* first immediate refresh */ });
  }

  function setRunning(value) {
    running = value;
    window.MM_SYNC_BUSY = !!value;
    var startBtn = $("mmSyncStart");
    var cancelBtn = $("mmSyncCancel");
    var probeBtn = $("mmSyncProbe");
    var delInvalidBtn = $("mmSyncDeleteInvalid");
    if (startBtn) { startBtn.style.display = value ? "none" : ""; }
    if (cancelBtn) { cancelBtn.style.display = value ? "" : "none"; }
    if (probeBtn) { probeBtn.disabled = value; }
    if (delInvalidBtn && value) { delInvalidBtn.style.display = "none"; }
  }

  function showError(message) {
    var info = $("mmSyncInfo");
    if (info && message) { info.innerHTML = "<b class='text-red'>" + esc(message) + "</b>"; }
    if (message) { setProgress(0, false, "Terjadi kesalahan"); }
  }

  function start() {
    if (running) { return; }
    setRunning(true);
    liveCompare = null;
    currentRunId = 0;
    var deleteAfter = $("mmDeleteAfterImport");
    if (deleteAfter && deleteAfter.checked && !window.confirm("Hapus script record penjualan yang valid dari MikroTik setelah import berhasil? Script lain dan script gagal format tidak akan dihapus.")) {
      setRunning(false);
      return;
    }
    setProgress(5, true, "Menghubungi MikroTik (1-pass stream)…");

    if (streamAbort) { try { streamAbort.abort(); } catch (e) {} }
    streamAbort = new AbortController();

    var params = new URLSearchParams();
    params.set("session", session);
    params.set("csrf", csrf);
    params.set("delete_after_import", (deleteAfter && deleteAfter.checked) ? "1" : "0");

    fetch(streamEndpoint, {
      method: "POST",
      credentials: "same-origin",
      signal: streamAbort.signal,
      headers: {
        "Content-Type": "application/x-www-form-urlencoded;charset=UTF-8",
        "Accept": "application/x-ndjson"
      },
      body: params.toString()
    }).then(function (response) {
      if (!response.body) { throw new Error("HTTP " + response.status); }
      var reader = response.body.getReader();
      var decoder = new TextDecoder();
      var buffer = "";
      var gotTerminal = false;

      function handleEvent(ev) {
        if (!ev || !ev.type) { return; }
        if (ev.type === "meta") {
          currentRunId = Number(ev.run_id || 0);
        } else if (ev.type === "progress") {
          var scanned = Number(ev.scanned || 0);
          var valid = Number(ev.valid || 0);
          var inserted = Number(ev.inserted || 0);
          var invalid = Number(ev.invalid || 0);
          var info = $("mmSyncInfo");
          if (info) {
            info.innerHTML = "Memindai & impor langsung: <b>" + fmt(scanned) + "</b> script terbaca"
              + " &nbsp;|&nbsp; Valid: <b>" + fmt(valid) + "</b>"
              + " &nbsp;|&nbsp; Baru masuk DB: <b class='text-green'>" + fmt(inserted) + "</b>"
              + (invalid > 0 ? " &nbsp;|&nbsp; <span class='text-orange'>Invalid: " + fmt(invalid) + "</span>" : "");
          }
          setProgress(50, true, "Mengimpor record penjualan (" + fmt(scanned) + " terbaca)…");
        } else if (ev.type === "phase") {
          setProgress(95, false, ev.label || "Memproses…");
        } else if (ev.type === "done") {
          gotTerminal = true;
          streamAbort = null;
          setRunning(false);
          if (ev.status) { render(ev.status); }
          setProgress(100, false, "Sinkronisasi selesai · memuat ulang…");
          setTimeout(reloadClean, Number(ev.invalid || 0) > 0 ? 1200 : 700);
        } else if (ev.type === "canceled") {
          gotTerminal = true;
          streamAbort = null;
          setRunning(false);
          if (ev.status) { render(ev.status); }
          setProgress(0, false, "Sinkronisasi dibatalkan");
        } else if (ev.type === "error") {
          gotTerminal = true;
          throw new Error(ev.error || "Sinkronisasi gagal");
        }
      }

      function pump() {
        return reader.read().then(function (part) {
          if (part.done) {
            if (buffer.trim()) {
              try { handleEvent(JSON.parse(buffer)); } catch (e) { if (e instanceof SyntaxError) {} else { throw e; } }
            }
            if (!gotTerminal) {
              throw new Error("Koneksi streaming terputus sebelum selesai");
            }
            return;
          }
          buffer += decoder.decode(part.value, { stream: true });
          var lines = buffer.split("\n");
          buffer = lines.pop();
          for (var i = 0; i < lines.length; i++) {
            var line = lines[i].trim();
            if (!line) { continue; }
            var ev;
            try { ev = JSON.parse(line); } catch (x) { continue; }
            handleEvent(ev);
          }
          return pump();
        });
      }
      return pump();
    }).catch(function (err) {
      streamAbort = null;
      setRunning(false);
      if (err && err.name === "AbortError") {
        setProgress(0, false, "Sinkronisasi dibatalkan");
        loadStatus().catch(function () {});
        return;
      }
      showError(err && err.message ? err.message : "Sinkronisasi gagal");
      loadStatus().catch(function () {});
    });
  }

  function cancel() {
    if (streamAbort) {
      try { streamAbort.abort(); } catch (e) {}
    }
    var runId = currentRunId || (lastRun && lastRun.id ? Number(lastRun.id) : 0);
    if (runId > 0) {
      post("cancel", { run_id: runId }).then(function (data) {
        render(data);
        setRunning(false);
      }).catch(function (err) {
        setRunning(false);
        showError(err.message);
      });
    } else {
      setRunning(false);
    }
  }

  function deleteInvalid() {
    if (running) { return; }
    if (!window.confirm("Hapus script gagal format (invalid) bertanda mikhmon dari MikroTik?")) {
      return;
    }
    var btn = $("mmSyncDeleteInvalid");
    if (btn) { btn.disabled = true; }
    setProgress(50, true, "Menghapus script invalid dari MikroTik…");
    post("delete_invalid", {}).then(function (data) {
      liveCompare = null;
      render(data);
      setProgress(100, false, "Dihapus: " + fmt(data.deleted_invalid || 0) + " script invalid");
      setTimeout(reloadClean, 800);
    }).catch(function (err) {
      showError(err.message);
    }).finally(function () {
      if (btn) { btn.disabled = false; }
    });
  }

  function probe() {
    var info = $("mmSyncInfo");
    if (info) { info.innerHTML = "<span class='mm-muted'>Menguji koneksi ke MikroTik…</span>"; }
    post("probe", {}).then(function (data) {
      if (info) {
        info.innerHTML = data.ok
          ? "Koneksi MikroTik OK. Total script di router: <b>" + fmt(data.scripts) + "</b>"
          : "<b class='text-red'>Koneksi gagal: " + esc(data.error || "") + "</b>";
      }
    }).catch(function (err) { showError(err.message); });
  }

  document.addEventListener("mm-live-sales-loaded", function (event) {
    if (running || polling) { return; }
    window.MM_LIVE_COUNT = Number(event.detail && event.detail.count ? event.detail.count : window.MM_LIVE_COUNT || 0);
    if (!liveCompare) { loadCachedLiveCompare(); }
  });

  document.addEventListener("mm-live-compare", function (event) {
    if (running || polling) { return; }
    liveCompare = event.detail || null;
    if (liveCompare) { renderLiveCompare(liveCompare); }
  });

  document.addEventListener("mm-open-sync-modal", function () {
    window.location.hash = "#mmSyncModal";
  });

  document.addEventListener("mm-start-sync", function () {
    window.location.hash = "#mmSyncModal";
    if (!running && !polling) {
      start();
    }
  });

  function loadCachedLiveCompare() {
    if (!session) { return; }
    fetch("./process/live_compare.php?session=" + encodeURIComponent(session), {credentials: "same-origin"})
      .then(function (r) { return r.json(); })
      .then(function (data) {
        if (data && data.ok && data.router_total >= 0) {
          liveCompare = data;
          renderLiveCompare(liveCompare);
        }
      })
      .catch(function () { /* live comparison is optional */ });
  }

  document.addEventListener("DOMContentLoaded", function () {
    var startBtn = $("mmSyncStart");
    var cancelBtn = $("mmSyncCancel");
    var probeBtn = $("mmSyncProbe");
    var delInvalidBtn = $("mmSyncDeleteInvalid");
    if (startBtn) { startBtn.addEventListener("click", start); }
    if (cancelBtn) { cancelBtn.addEventListener("click", cancel); }
    if (probeBtn) { probeBtn.addEventListener("click", probe); }
    if (delInvalidBtn) { delInvalidBtn.addEventListener("click", deleteInvalid); }
    if (session) {
      loadStatus().then(function (data) {
        var run = data && data.run;
        if (run && ["queued", "starting", "scanning", "importing", "verifying"].indexOf(String(run.status)) !== -1) {
          if (run.worker === "cli") {
            setRunning(true);
            pollUntilDone();
          }
        }
      }).catch(function () { /* ignore initial failure */ });
      loadCachedLiveCompare();
    }
  });
})();
