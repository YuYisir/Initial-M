/**
 * Initial-M 后台设置页导航
 * 通过字段 name 归类，不依赖选项下标，增删选项时不会错位
 */
(function () {
  'use strict';

  var GROUPS = [
    { id: 'basic', title: '基础信息', fields: ['logoUrl', 'logoSize', 'customTitle', 'titleForm', 'subTitle', 'favicon'] },
    { id: 'appearance', title: '外观与布局', fields: ['ThemeMode', 'OneCOL', 'HeadFixed', 'SidebarFixed', 'CustomCSS'] },
    { id: 'nav', title: '导航与页脚', fields: ['Navset', 'CategoryText', 'PageText', 'NavCustom', 'NavCustomPosition', 'Breadcrumbs', 'InsideLinksIcon', 'IndexLinksSort', 'InsideLinksSort', 'ShowLinks', 'ShowWhisper', 'ICPbeian', 'Gonganbeian', 'CustomContent'] },
    { id: 'reading', title: '文章与阅读', fields: ['catalog', 'RelatedPosts', 'RelatedPostsNumber', 'LicenseInfo', 'ExpireNotice', 'ExpireNoticeDays', 'RecentlyUpdatedBadge', 'RecentlyUpdatedDays', 'defaultCover', 'homeCover', 'autoFetchCover'] },
    { id: 'sidebar', title: '侧边栏', fields: ['sidebarBlock', 'SidebarCustomCode', 'SidebarCustomCodePosition', 'SidebarCustomCodeContent', 'SiteStatsDateType', 'SiteStatsCustomDate'] },
    { id: 'interaction', title: '交互与增强', fields: ['PjaxOption', 'AjaxLoad', 'scrollTop', 'MusicSet', 'MusicUrl', 'MusicVol', 'Announcement', 'AnnouncementContent'] },
    { id: 'reward', title: '打赏', fields: ['WeChat', 'Alipay'] },
    { id: 'assets', title: '代码与资源', fields: ['Highlight', 'CodeBlockStyle', 'LazyLoad', 'cjCDN', 'cjcdnAddress', 'AttUrlReplace', 'GravatarUrl', 'compressHtml'] },
    { id: 'ads', title: '广告设置', fields: ['GoogleAdClient', 'GoogleAdSlotPost', 'GoogleAdPostStyle', 'GoogleAdSlotSidebar', 'GoogleAdSidebarStyle', 'GoogleRecaptchaReplace'] },
    { id: 'backup', title: '备份与恢复', fields: [] }
  ];

  var DEPS = [
    { trigger: 'ExpireNotice', targets: ['ExpireNoticeDays'] },
    { trigger: 'RecentlyUpdatedBadge', targets: ['RecentlyUpdatedDays'] },
    { trigger: 'RelatedPosts', targets: ['RelatedPostsNumber'] },
    { trigger: 'SidebarCustomCode', targets: ['SidebarCustomCodePosition', 'SidebarCustomCodeContent'] },
    { trigger: 'MusicSet', targets: ['MusicUrl', 'MusicVol'] },
    { trigger: 'Announcement', targets: ['AnnouncementContent'] }
  ];

  function fieldName(li) {
    var el = li.querySelector('[name]');
    if (!el) return '';
    return String(el.getAttribute('name') || '').replace(/\[\]$/, '');
  }

  function boot() {
    if (window.__initialSettingsNavReady) return;
    window.__initialSettingsNavReady = true;

    var main = document.querySelector('.typecho-page-main') || document.body;
    var form = null;
    var items = [];

    Array.prototype.forEach.call(main.querySelectorAll('form'), function (f) {
      // 只统计带 name 的真实选项，忽略提交按钮等无名字段
      var named = Array.prototype.filter.call(f.querySelectorAll('.typecho-option'), function (li) {
        return fieldName(li) !== '';
      });
      if (named.length > items.length) {
        form = f;
        items = named;
      }
    });

    if (!form || items.length < 5) return;

    var fieldGroup = {};
    GROUPS.forEach(function (g, i) {
      g.fields.forEach(function (n) { fieldGroup[n] = i; });
    });

    var buckets = GROUPS.map(function () { return []; });
    var others = [];

    items.forEach(function (li) {
      var name = fieldName(li);
      var gi = Object.prototype.hasOwnProperty.call(fieldGroup, name) ? fieldGroup[name] : -1;
      if (gi >= 0) {
        buckets[gi].push(li);
      } else {
        others.push(li);
      }
    });

    var parent = items[0].parentNode;
    var sameParent = items.every(function (li) { return li.parentNode === parent; });
    var headerTag = (parent.tagName === 'UL' || parent.tagName === 'OL') ? 'li' : 'div';

    function makeHeader(id, title) {
      var h = document.createElement(headerTag);
      h.className = 'initial-settings-group';
      h.id = 'initial-group-' + id;
      h.textContent = title;
      return h;
    }

    var sections = [];

    if (sameParent) {
      var marker = document.createComment(' initial-settings-groups ');
      parent.insertBefore(marker, items[0]);

      var frag = document.createDocumentFragment();
      GROUPS.forEach(function (g, i) {
        if (!buckets[i].length) return;
        var h = makeHeader(g.id, g.title);
        frag.appendChild(h);
        buckets[i].forEach(function (li) { frag.appendChild(li); });
        sections.push({ id: g.id, title: g.title, el: h });
      });

      if (others.length) {
        var hOther = makeHeader('other', '其他设置');
        frag.appendChild(hOther);
        others.forEach(function (li) { frag.appendChild(li); });
        sections.push({ id: 'other', title: '其他设置', el: hOther });
      }

      parent.replaceChild(frag, marker);
    } else {
      // 结构异常时的降级方案：只插入分组标题，不移动选项
      GROUPS.forEach(function (g, i) {
        if (!buckets[i].length) return;
        var h = makeHeader(g.id, g.title);
        parent.insertBefore(h, buckets[i][0]);
        sections.push({ id: g.id, title: g.title, el: h });
      });
      if (others.length) {
        var hOther = makeHeader('other', '其他设置');
        parent.insertBefore(hOther, others[0]);
        sections.push({ id: 'other', title: '其他设置', el: hOther });
      }
    }

    // 设置备份区域
    var backupForm = main.querySelector('form.protected') || main.querySelector('form[action*="bf"]');
    if (backupForm) {
      var backupTitle = backupForm.querySelector('h3');
      if (backupTitle) {
        backupTitle.id = 'initial-group-backup';
        backupTitle.classList.add('initial-settings-group');
        sections.push({ id: 'backup', title: '备份与恢复', el: backupTitle });
      }
    }

    if (!sections.length) return;

    // 目录顺序始终跟随页面实际位置，避免结构异常时目录与内容错位
    sections.sort(function (a, b) {
      return (a.el.compareDocumentPosition(b.el) & Node.DOCUMENT_POSITION_FOLLOWING) ? -1 : 1;
    });

    // 开关关闭时，把依赖它的选项置灰（只做视觉提示，不改变提交值）
    DEPS.forEach(function (dep) {
      var triggers = form.querySelectorAll('[name="' + dep.trigger + '"]');
      if (!triggers.length) return;

      function sync() {
        var checked = form.querySelector('[name="' + dep.trigger + '"]:checked');
        var off = !checked || checked.value === '0' || checked.value === '';
        dep.targets.forEach(function (name) {
          var input = form.querySelector('[name="' + name + '"]');
          var box = input ? input.closest('.typecho-option') : null;
          if (box) box.classList.toggle('isn-option-muted', off);
        });
      }

      Array.prototype.forEach.call(triggers, function (el) {
        el.addEventListener('change', sync);
      });
      sync();
    });

    // 构建左侧导航
    var nav = document.createElement('nav');
    nav.id = 'initialSettingsNav';
    nav.className = 'initial-settings-nav';
    nav.setAttribute('aria-label', '主题设置导航');

    var titleEl = document.createElement('div');
    titleEl.className = 'isn-title';
    titleEl.textContent = '设置导航';
    nav.appendChild(titleEl);

    var list = document.createElement('ul');
    list.className = 'isn-list';

    sections.forEach(function (s) {
      var li = document.createElement('li');
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'isn-link';
      btn.textContent = s.title;
      btn.setAttribute('data-target', s.id);
      li.appendChild(btn);
      list.appendChild(li);
    });

    nav.appendChild(list);

    var saveBtn = document.createElement('button');
    saveBtn.type = 'button';
    saveBtn.className = 'isn-save';
    saveBtn.textContent = '保存设置';
    saveBtn.addEventListener('click', function () { form.submit(); });
    nav.appendChild(saveBtn);

    var toggle = document.createElement('button');
    toggle.type = 'button';
    toggle.className = 'isn-toggle';
    toggle.setAttribute('aria-label', '展开设置导航');
    toggle.textContent = '目录';

    var mask = document.createElement('div');
    mask.className = 'isn-mask';

    document.body.appendChild(nav);
    document.body.appendChild(toggle);
    document.body.appendChild(mask);

    // 只把"顶部横条"计入偏移；左侧菜单、整屏固定栏不计，避免目标位置被算成负值而跳回顶部
    function offsetTop() {
      var offset = 16;
      var heads = document.querySelectorAll('.typecho-head-nav, .typecho-header, #typecho-head');
      for (var i = 0; i < heads.length; i++) {
        var el = heads[i];
        var rect = el.getBoundingClientRect();
        var pos = window.getComputedStyle(el).position;
        if ((pos === 'fixed' || pos === 'sticky') && rect.top <= 4 &&
            rect.width > window.innerWidth * 0.6 && rect.height < window.innerHeight * 0.3) {
          offset += rect.height;
          break;
        }
      }
      return offset;
    }

    function closeDrawer() {
      document.body.classList.remove('isn-open');
    }

    function scrollToSection(el) {
      var top = el.getBoundingClientRect().top + window.pageYOffset - offsetTop();
      if (top < 0) top = 0;
      window.scrollTo({ top: top, behavior: 'smooth' });
    }

    list.addEventListener('click', function (ev) {
      var btn = ev.target.closest('.isn-link');
      if (!btn) return;
      ev.preventDefault();
      var target = document.getElementById('initial-group-' + btn.getAttribute('data-target'));
      if (target) scrollToSection(target);
      if (document.body.classList.contains('isn-compact')) closeDrawer();
    });

    toggle.addEventListener('click', function () {
      document.body.classList.toggle('isn-open');
    });

    mask.addEventListener('click', closeDrawer);

    document.addEventListener('keydown', function (ev) {
      if (ev.key === 'Escape') closeDrawer();
    });

    // 滚动定位当前分组
    var links = Array.prototype.slice.call(list.querySelectorAll('.isn-link'));
    var ticking = false;
    var baseDocTop = 0;

    // 目录从选项卡下方开始，避免遮挡"外观/设置外观"标签与保存提示
    function measureBase() {
      var tabs = main.querySelector('.typecho-option-tabs');
      if (tabs) {
        baseDocTop = tabs.getBoundingClientRect().bottom + window.pageYOffset + 16;
        return;
      }
      var row = document.querySelector('.typecho-page-main') || form;
      baseDocTop = row.getBoundingClientRect().top + window.pageYOffset + 16;
    }

    function updateNavTop() {
      if (document.body.classList.contains('isn-compact')) return;
      var minTop = offsetTop() - 4;
      nav.style.top = Math.max(minTop, baseDocTop - window.pageYOffset) + 'px';
    }

    function syncActive() {
      ticking = false;
      var line = offsetTop() + 40;
      var current = sections[0];
      sections.forEach(function (s) {
        if (s.el.getBoundingClientRect().top <= line) current = s;
      });
      links.forEach(function (btn) {
        btn.classList.toggle('is-active', btn.getAttribute('data-target') === current.id);
      });
      updateNavTop();
    }

    window.addEventListener('scroll', function () {
      if (!ticking) {
        ticking = true;
        window.requestAnimationFrame(syncActive);
      }
    }, { passive: true });

    // 位置计算：空间不足时切换为抽屉模式，避免挤压或覆盖正文
    function relayout() {
      measureBase();
      var rect = form.getBoundingClientRect();
      var width = 172;
      var left = rect.left - width - 16;
      var compact = window.innerWidth < 1200 || left < 12;
      document.body.classList.toggle('isn-compact', compact);
      if (compact) {
        nav.style.left = '';
        nav.style.top = '';
        closeDrawer();
      } else {
        nav.style.left = Math.round(left) + 'px';
        updateNavTop();
      }
    }

    relayout();
    syncActive();

    window.addEventListener('resize', relayout);
    if (window.ResizeObserver) {
      new ResizeObserver(relayout).observe(form);
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }
})();
