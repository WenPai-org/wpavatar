/**
 * WPAvatar Tier-A Admin Script (zero jQuery, zero window.confirm, zero inline style writes).
 */
(function () {
  "use strict";

  var cfg = window.wpavatarAdmin || {};
  var l10n = cfg.l10n || {};

  function toast(msg, tone) {
    if (typeof window.wenpaiToast === "function") {
      window.wenpaiToast(msg, tone || "ok");
    }
  }

  function sha256Hex(ascii) {
    function rightRotate(v, amount) {
      return (v >>> amount) | (v << (32 - amount));
    }
    var mathPow = Math.pow;
    var maxWord = mathPow(2, 32);
    var result = "";
    var words = [];
    var asciiBitLength = ascii.length * 8;
    var hash = [];
    var k = [];
    var primeCounter = 0;
    var isComposite = {};
    for (var candidate = 2; primeCounter < 64; candidate++) {
      if (!isComposite[candidate]) {
        for (var i = 0; i < 313; i += candidate) {
          isComposite[i] = candidate;
        }
        hash[primeCounter] = (mathPow(candidate, 0.5) * maxWord) | 0;
        k[primeCounter++] = (mathPow(candidate, 1 / 3) * maxWord) | 0;
      }
    }
    ascii += "\x80";
    while ((ascii.length % 64) - 56) {
      ascii += "\x00";
    }
    for (var j = 0; j < ascii.length; j++) {
      var code = ascii.charCodeAt(j);
      words[j >> 2] |= code << (((3 - j) % 4) * 8);
    }
    words[words.length] = (asciiBitLength / maxWord) | 0;
    words[words.length] = asciiBitLength;
    for (var w = 0; w < words.length; ) {
      var chunk = words.slice(w, (w += 16));
      var oldHash = hash.slice(0);
      for (var n = 0; n < 64; n++) {
        var w15 = chunk[n - 15];
        var w2 = chunk[n - 2];
        var a = hash[0];
        var e = hash[4];
        var t1 =
          hash[7] +
          (rightRotate(e, 6) ^ rightRotate(e, 11) ^ rightRotate(e, 25)) +
          ((e & hash[5]) ^ (~e & hash[6])) +
          k[n] +
          (chunk[n] =
            n < 16
              ? chunk[n]
              : (chunk[n - 16] +
                  (rightRotate(w15, 7) ^ rightRotate(w15, 18) ^ (w15 >>> 3)) +
                  chunk[n - 7] +
                  (rightRotate(w2, 17) ^ rightRotate(w2, 19) ^ (w2 >>> 10))) |
                0);
        var t2 =
          (rightRotate(a, 2) ^ rightRotate(a, 13) ^ rightRotate(a, 22)) +
          ((a & hash[1]) ^ (a & hash[2]) ^ (hash[1] & hash[2]));
        hash = [(t1 + t2) | 0].concat(hash);
        hash[4] = (hash[4] + t1) | 0;
        hash.pop();
      }
      for (var m = 0; m < 8; m++) {
        hash[m] = (hash[m] + oldHash[m]) | 0;
      }
    }
    for (var p = 0; p < 8; p++) {
      for (var q = 3; q >= 0; q--) {
        var b = (hash[p] >> (q * 8)) & 255;
        result += (b < 16 ? "0" : "") + b.toString(16);
      }
    }
    return result;
  }

  function sizeClass(px, low, high) {
    if (px <= low) {
      return "is-size-sm";
    }
    if (px >= high) {
      return "is-size-lg";
    }
    return "is-size-md";
  }

  function postAjax(action) {
    if (!cfg.ajaxUrl || !cfg.nonce) {
      return Promise.reject(new Error("missing ajax config"));
    }
    var body = new FormData();
    body.append("action", action);
    body.append("nonce", cfg.nonce);
    return fetch(cfg.ajaxUrl, {
      method: "POST",
      credentials: "same-origin",
      body: body
    }).then(function (res) {
      if (!res.ok) {
        throw new Error("http " + res.status);
      }
      return res.json();
    });
  }

  function updateSingleCacheDom(stats) {
    if (!stats) {
      return;
    }
    var count = typeof stats.file_count === "number" ? stats.file_count : 0;
    var tileCount = document.getElementById("wpavatar-tile-count");
    var tileSize = document.getElementById("wpavatar-tile-size");
    var statCache = document.getElementById("wpavatar-stat-cache");
    var deliveryMeta = document.getElementById("wpavatar-delivery-cache-meta");
    var purgeTrigger = document.getElementById("wpavatar-cache-purge-trigger");

    if (tileCount) {
      tileCount.textContent = String(count);
      var unitCount = document.createElement("small");
      unitCount.textContent = "张";
      tileCount.appendChild(unitCount);
    }
    if (tileSize) {
      tileSize.textContent = String(stats.size_value || "0");
      var unitSize = document.createElement("small");
      unitSize.textContent = String(stats.size_unit || "B");
      tileSize.appendChild(unitSize);
    }
    if (statCache) {
      statCache.textContent = stats.writable ? String(count) : "已回退直连";
    }
    if (deliveryMeta) {
      var writableLabel = stats.writable ? (l10n.writableText || "目录可读写") : (l10n.unwritableText || "目录不可写");
      deliveryMeta.textContent =
        "当前已缓存 " + count + " 张（" + (stats.size_formatted || "0 B") + "）· " + writableLabel;
    }
    if (purgeTrigger && !cfg.isNetworkAdmin) {
      purgeTrigger.disabled = count <= 0;
    }
  }

  function updateNetworkCacheDom(stats) {
    if (!stats) {
      return;
    }
    var netMeta = document.getElementById("wpavatar-net-cache-meta");
    if (netMeta) {
      netMeta.textContent =
        "共 " +
        (stats.site_count || 0) +
        " 个子站目录 · 合计 " +
        (stats.total_files || 0) +
        " 张（" +
        (stats.total_size_formatted || "0 B") +
        "）";
    }
    var tableWrap = document.getElementById("wpavatar-net-cache-table");
    if (!tableWrap || !Array.isArray(stats.sites)) {
      return;
    }
    if (stats.sites.length === 0) {
      tableWrap.textContent = "";
      var empty = document.createElement("p");
      empty.className = "wenpai-empty-note";
      empty.textContent = "暂无已生成的子站缓存目录，访客访问子站头像后会自动按站点编号建立。";
      tableWrap.appendChild(empty);
      return;
    }
    var tbody = tableWrap.querySelector("tbody");
    if (!tbody) {
      return;
    }
    tbody.textContent = "";
    stats.sites.forEach(function (s) {
      var tr = document.createElement("tr");
      var tdSite = document.createElement("td");
      tdSite.textContent = (s.id > 0 ? "#" + s.id + " " : "") + String(s.name || "");

      var tdDir = document.createElement("td");
      var code = document.createElement("code");
      code.textContent = String(s.relative_dir || "").replace(/^wp-content\//, "");
      tdDir.appendChild(code);

      var tdFiles = document.createElement("td");
      tdFiles.className = "num";
      tdFiles.textContent = String(s.files || 0) + " 张";

      var tdSize = document.createElement("td");
      tdSize.className = "num";
      tdSize.textContent = String(s.size || "0 B");

      var tdState = document.createElement("td");
      var pill = document.createElement("span");
      if (!s.writable) {
        pill.className = "pill bad";
        pill.textContent = l10n.statusBad || "不可写";
      } else if (s.files > 0) {
        pill.className = "pill ok";
        pill.textContent = l10n.statusOk || "可读写";
      } else {
        pill.className = "pill mute";
        pill.textContent = l10n.statusPending || "待预热";
      }
      tdState.appendChild(pill);

      tr.appendChild(tdSite);
      tr.appendChild(tdDir);
      tr.appendChild(tdFiles);
      tr.appendChild(tdSize);
      tr.appendChild(tdState);
      tbody.appendChild(tr);
    });
  }

  function runCacheAction(btn, action, onDone) {
    if (!btn || !action) {
      return;
    }
    var origText = btn.textContent;
    btn.disabled = true;
    btn.textContent = action.indexOf("purge") !== -1 ? (l10n.purging || "清空中…") : (l10n.checking || "检测中…");

    postAjax(action)
      .then(function (payload) {
        if (!payload || !payload.success) {
          var errMsg = payload && payload.data ? String(payload.data) : (l10n.requestFailed || "操作失败，请重试");
          toast(errMsg, "bad");
          return;
        }
        var data = payload.data || {};
        var msg = typeof data === "string" ? data : String(data.message || "操作已完成");
        if (action === "wpavatar_check_cache" || action === "wpavatar_purge_cache") {
          updateSingleCacheDom(data.stats);
        } else if (action === "wpavatar_check_all_cache" || action === "wpavatar_purge_all_cache") {
          updateNetworkCacheDom(data.stats);
        }
        toast(msg, "ok");
        if (typeof onDone === "function") {
          onDone(data);
        }
      })
      .catch(function () {
        toast(l10n.requestFailed || "请求失败，请检查网络连接后重试", "bad");
      })
      .finally(function () {
        btn.disabled = false;
        btn.textContent = origText;
      });
  }

  /* 0. Inline confirmation bars (ZERO window.confirm modals) */
  document.addEventListener("click", function (ev) {
    var trigger = ev.target && ev.target.closest ? ev.target.closest("[data-wpavatar-confirm-trigger]") : null;
    if (trigger) {
      if (trigger.disabled) {
        return;
      }
      var barId = trigger.getAttribute("data-wpavatar-confirm-trigger");
      var bar = barId ? document.getElementById(barId) : null;
      if (bar) {
        bar.hidden = !bar.hidden;
      }
      return;
    }

    var cancelBtn = ev.target && ev.target.closest ? ev.target.closest("[data-wpavatar-confirm-cancel]") : null;
    if (cancelBtn) {
      var parentBar = cancelBtn.closest("[data-wpavatar-confirm-bar]");
      if (parentBar) {
        parentBar.hidden = true;
      }
      return;
    }

    var okBtn = ev.target && ev.target.closest ? ev.target.closest("[data-wpavatar-confirm-ok]") : null;
    if (okBtn) {
      var confirmBar = okBtn.closest("[data-wpavatar-confirm-bar]");
      var submitId = okBtn.getAttribute("data-wpavatar-confirm-submit");
      var act = okBtn.getAttribute("data-wpavatar-act");
      if (submitId) {
        var form = document.getElementById(submitId);
        if (form) {
          form.submit();
        }
        return;
      }
      if (act) {
        runCacheAction(okBtn, act, function () {
          if (confirmBar) {
            confirmBar.hidden = true;
          }
        });
      }
      return;
    }

    var directActBtn = ev.target && ev.target.closest ? ev.target.closest("button[data-wpavatar-act]") : null;
    if (directActBtn && !directActBtn.hasAttribute("data-wpavatar-confirm-ok")) {
      runCacheAction(directActBtn, directActBtn.getAttribute("data-wpavatar-act"));
    }
  });

  /* 1. Overview: live SHA-256 resolver stage */
  var emailInput = document.getElementById("wpavatar-test-email");
  if (emailInput) {
    var stageRoot = document.querySelector("[data-wpavatar-stage-mode]");
    var stageMode = stageRoot ? stageRoot.getAttribute("data-wpavatar-stage-mode") : "ok";
    var activeHost = (stageRoot && stageRoot.getAttribute("data-wpavatar-host")) || cfg.cdnDomain || "cravatar.com";
    var fallbackUrl = (stageRoot && stageRoot.getAttribute("data-wpavatar-fallback-url")) || (cfg.assetsUrl || "") + "default-avatar.png";
    var fallbackLabel = (stageRoot && stageRoot.getAttribute("data-wpavatar-fallback-label")) || cfg.fallbackLabel || "默认头像";
    var timeoutSec = (stageRoot && stageRoot.getAttribute("data-wpavatar-timeout")) || String(cfg.timeout || 5);
    var seoTpl = (stageRoot && stageRoot.getAttribute("data-wpavatar-seo-alt")) || "%s的头像";

    var demoBtn = document.getElementById("wpavatar-demo-email");
    var timeoutBtn = document.getElementById("wpavatar-sim-timeout");
    var copyUrlBtn = document.getElementById("wpavatar-copy-url");
    var urlOut = document.getElementById("wpavatar-fact-url");
    var policyOut = document.getElementById("wpavatar-fact-policy");
    var altOut = document.getElementById("wpavatar-fact-alt");
    var previewImgs = document.querySelectorAll("[data-wpavatar-stage-img]");
    var imgBase = cfg.assetsUrl || "";

    var samples = [
      { email: "support@wpcy.com", name: "文派支持", asset: imgBase + "cravatar-logo.png" },
      { email: "editor@wptea.com", name: "茶馆编辑", asset: imgBase + "wapuu.png" },
      { email: "reader@wenpai.org", name: "社区读者", asset: imgBase + "cravatar-default.png" }
    ];
    var sampleIdx = 0;
    var simTimeout = false;
    var currentUrl = "";

    function syncStage() {
      var raw = (emailInput.value || "").trim().toLowerCase();
      var clean = raw || "support@wpcy.com";
      var hash = sha256Hex(clean);
      var matched = null;
      for (var i = 0; i < samples.length; i++) {
        if (samples[i].email === clean) {
          matched = samples[i];
          break;
        }
      }
      var displayName = matched ? matched.name : clean.split("@")[0];
      var liveSrc = matched ? matched.asset : imgBase + "cravatar-default.png";

      var displayUrl = "";
      if (simTimeout) {
        currentUrl = fallbackUrl;
        displayUrl = fallbackUrl.replace(/^https?:\/\/[^/]+/, "");
        liveSrc = fallbackUrl;
      } else {
        currentUrl = "https://" + activeHost + "/avatar/" + hash + "?s=64&d=mm&r=g";
        displayUrl = activeHost + "/avatar/" + hash.slice(0, 12) + "…" + hash.slice(-6) + "?s=64";
      }

      if (urlOut) {
        urlOut.textContent = displayUrl;
        urlOut.setAttribute("title", currentUrl);
      }
      if (policyOut) {
        if (simTimeout) {
          policyOut.textContent = "超过 " + timeoutSec + " 秒未响应 · 已切换本地" + fallbackLabel;
        } else if (stageMode === "error") {
          policyOut.textContent = "缓存目录不可写 · 已自动回退源站直连（SHA-256）";
        } else if (stageMode === "empty") {
          policyOut.textContent = "源站直连解析 · SHA-256 摘要";
        } else {
          policyOut.textContent = "优先读取本地磁盘缓存 · SHA-256 摘要";
        }
      }
      if (altOut) {
        var renderedAlt = (seoTpl || "%s的头像").replace(/%s/g, displayName);
        altOut.textContent = 'alt="' + renderedAlt + '"';
      }
      for (var k = 0; k < previewImgs.length; k++) {
        if (liveSrc) {
          previewImgs[k].setAttribute("src", liveSrc);
        }
      }
    }

    emailInput.addEventListener("input", syncStage);
    if (demoBtn) {
      demoBtn.addEventListener("click", function () {
        sampleIdx = (sampleIdx + 1) % samples.length;
        emailInput.value = samples[sampleIdx].email;
        syncStage();
      });
    }
    if (timeoutBtn) {
      timeoutBtn.addEventListener("click", function () {
        simTimeout = !simTimeout;
        timeoutBtn.setAttribute("aria-pressed", simTimeout ? "true" : "false");
        timeoutBtn.classList.toggle("is-active", simTimeout);
        timeoutBtn.textContent = simTimeout ? (l10n.restoreResolve || "恢复正常解析") : (l10n.simTimeout || "模拟超时兜底");
        syncStage();
      });
    }
    if (copyUrlBtn) {
      copyUrlBtn.addEventListener("click", function () {
        if (navigator.clipboard && navigator.clipboard.writeText) {
          navigator.clipboard.writeText(currentUrl).catch(function () {});
        }
        toast(l10n.copiedUrl || "已复制当前解析地址", "ok");
      });
    }
    syncStage();
  }

  /* 2. Settings: 5-up fallback picker & live SEO alt preview */
  var picker = document.getElementById("wpavatar-fallback-picker");
  if (picker) {
    var pickerItems = picker.querySelectorAll(".wpavatar-picker__item");
    picker.addEventListener("change", function (ev) {
      var target = ev.target;
      if (!target || target.type !== "radio") {
        return;
      }
      for (var i = 0; i < pickerItems.length; i++) {
        var radio = pickerItems[i].querySelector('input[type="radio"]');
        pickerItems[i].classList.toggle("is-selected", !!(radio && radio.checked));
      }
    });
  }

  var seoInput = document.getElementById("wpavatar_seo_alt");
  var seoHint = document.getElementById("wpavatar-seo-preview");
  if (seoInput && seoHint) {
    var updateSeoHint = function () {
      var tpl = (seoInput.value || "%s的头像").trim();
      seoHint.textContent = '当前输出示例：alt="' + tpl.replace(/%s/g, "文派支持") + '"';
    };
    seoInput.addEventListener("input", updateSeoHint);
    updateSeoHint();
  }

  /* 3. Embeds: live shortcode builder & community avatar wall previews */
  var scOut = document.getElementById("wpavatar-sc-output");
  if (scOut) {
    var scSize = document.getElementById("wpavatar_shortcode_size");
    var scClass = document.getElementById("wpavatar_shortcode_class");
    var scShapes = document.querySelectorAll('input[name="wpavatar_shortcode_shape"]');
    var scCopy = document.getElementById("wpavatar-sc-copy");
    var scBox = document.getElementById("wpavatar-sc-avatar");

    function syncShortcode() {
      var sz = scSize ? Math.max(16, Math.min(512, parseInt(scSize.value || "96", 10) || 96)) : 96;
      var cls = scClass ? (scClass.value || "wpavatar").trim() : "wpavatar";
      var shape = "square";
      for (var i = 0; i < scShapes.length; i++) {
        if (scShapes[i].checked) {
          shape = scShapes[i].value;
        }
      }
      var snippet = '[wpavatar size="' + sz + '" shape="' + shape + '" class="' + cls + '"]';
      scOut.textContent = snippet;
      if (scCopy) {
        scCopy.setAttribute("data-wenpai-copy-text", snippet);
      }
      if (scBox) {
        scBox.className = "wpavatar-embed__avatar is-" + shape + " " + sizeClass(sz, 48, 120);
      }
    }

    if (scSize) {
      scSize.addEventListener("input", syncShortcode);
    }
    if (scClass) {
      scClass.addEventListener("input", syncShortcode);
    }
    for (var s = 0; s < scShapes.length; s++) {
      scShapes[s].addEventListener("change", syncShortcode);
    }
    syncShortcode();
  }

  var cCount = document.getElementById("wpavatar_commenters_count");
  var cSize = document.getElementById("wpavatar_commenters_size");
  var uCount = document.getElementById("wpavatar_users_count");
  var uSize = document.getElementById("wpavatar_users_size");
  if (cCount && cSize && uCount && uSize) {
    var overlapWrap = document.getElementById("wpavatar-wall-overlap");
    var overlapMore = document.getElementById("wpavatar-wall-overlap-more");
    var membersWrap = document.getElementById("wpavatar-wall-members");
    var membersMore = document.getElementById("wpavatar-wall-members-more");

    function syncWalls() {
      var cc = Math.max(1, Math.min(50, parseInt(cCount.value || "15", 10) || 15));
      var cs = Math.max(20, Math.min(150, parseInt(cSize.value || "45", 10) || 45));
      var uc = Math.max(1, Math.min(50, parseInt(uCount.value || "15", 10) || 15));
      var us = Math.max(20, Math.min(150, parseInt(uSize.value || "40", 10) || 40));

      if (overlapWrap) {
        overlapWrap.className = "wpavatar-embed__overlap " + sizeClass(cs, 34, 56);
        var chips = overlapWrap.querySelectorAll(".wpavatar-embed__chip");
        var cShown = Math.min(chips.length, cc);
        for (var i = 0; i < chips.length; i++) {
          chips[i].hidden = i >= cShown;
        }
        if (overlapMore) {
          overlapMore.hidden = cc <= cShown;
          overlapMore.textContent = "+" + (cc - cShown);
        }
      }
      if (membersWrap) {
        membersWrap.className = "wpavatar-embed__members " + sizeClass(us, 34, 56);
        var cards = membersWrap.querySelectorAll(".wpavatar-embed__member");
        var uShown = Math.min(cards.length, uc);
        for (var j = 0; j < cards.length; j++) {
          cards[j].hidden = j >= uShown;
        }
        if (membersMore) {
          membersMore.hidden = uc <= uShown;
          membersMore.textContent = "+" + (uc - uShown);
        }
      }
    }

    cCount.addEventListener("input", syncWalls);
    cSize.addEventListener("input", syncWalls);
    uCount.addEventListener("input", syncWalls);
    uSize.addEventListener("input", syncWalls);
    syncWalls();
  }

  /* 4. Network: lock checklist search filter + presets */
  var lockCatalog = document.getElementById("wpavatar-lock-catalog");
  if (lockCatalog) {
    var filterInput = document.getElementById("wpavatar-lock-filter");
    var countBadge = document.getElementById("wpavatar-lock-count");
    var presetRoutes = document.getElementById("wpavatar-preset-routes");
    var presetAll = document.getElementById("wpavatar-preset-all");
    var presetNone = document.getElementById("wpavatar-preset-none");
    var boxes = lockCatalog.querySelectorAll('.wenpai-checkgroup input[type="checkbox"]');
    var items = lockCatalog.querySelectorAll(".wenpai-checkgroup__item");
    var routeKeys = [
      "wpavatar_enable_cravatar",
      "wpavatar_cdn_type",
      "wpavatar_cravatar_route",
      "wpavatar_custom_cdn"
    ];

    function updateLockCount() {
      if (!countBadge) {
        return;
      }
      var checked = 0;
      for (var i = 0; i < boxes.length; i++) {
        if (boxes[i].checked) {
          checked++;
        }
      }
      countBadge.textContent = checked + " / " + boxes.length;
    }

    lockCatalog.addEventListener("change", updateLockCount);

    if (filterInput) {
      filterInput.addEventListener("input", function () {
        var q = (filterInput.value || "").trim().toLowerCase();
        for (var i = 0; i < items.length; i++) {
          var hay = items[i].getAttribute("data-wpavatar-lock-search") || "";
          items[i].hidden = q !== "" && hay.indexOf(q) === -1;
        }
      });
    }

    if (presetRoutes) {
      presetRoutes.addEventListener("click", function () {
        for (var i = 0; i < boxes.length; i++) {
          boxes[i].checked = routeKeys.indexOf(boxes[i].value) !== -1;
        }
        updateLockCount();
        toast(l10n.presetRoutesToast || "已切换为仅锁定 4 项头像源配置", "ok");
      });
    }

    if (presetAll) {
      presetAll.addEventListener("click", function () {
        for (var i = 0; i < boxes.length; i++) {
          boxes[i].checked = true;
        }
        updateLockCount();
        toast(l10n.presetAllToast || "已全选全部可锁定配置项", "ok");
      });
    }

    if (presetNone) {
      presetNone.addEventListener("click", function () {
        for (var i = 0; i < boxes.length; i++) {
          boxes[i].checked = false;
        }
        updateLockCount();
        toast(l10n.presetNoneToast || "已清空锁定列表", "ok");
      });
    }
  }
})();
