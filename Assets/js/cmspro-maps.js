/**
 * 地图应用 · 统一前端组件
 *
 * 屏蔽腾讯 GL JS / 高德 JS API 2.0 / 百度 JS API GL 三家 SDK 差异，
 * 对外只暴露 CmsproMaps.init / CmsproMaps.pick 两个入口。
 *
 * 合规说明：
 * 1. 仅加载三家合规官方 SDK，地址由后端按使用者自申请的密钥生成；
 * 2. 组件自身不内置任何密钥；未配置时给出友好提示而非空白地图；
 * 3. 信息窗内容一律转义后输出，禁止注入 HTML；
 * 4. 坐标由后端统一转换后传入（百度底图为 BD-09，其余为 GCJ-02）。
 */
(function (global) {
    'use strict';

    var VERSION = '1.0.15';
    var SDK_CACHE = {};
    var DEFAULT_MARKER_COLOR = '#1e9fff';
    var BAIDU_CALLBACK = '__cmsproMapsBaiduReady';
    var BAIDU_SDK_TIMEOUT = 15000;

    /** 预设标记形状；COLOR 占位符由白名单校验后的点位颜色替换。 */
    var ICON_SHAPES = {
        default: '<path d="M13 0C6 0 0 5.7 0 12.8 0 22.3 13 34 13 34s13-11.7 13-21.2C26 5.7 20 0 13 0z" fill="COLOR"/>' +
            '<circle cx="13" cy="12.8" r="4.8" fill="#fff"/>',
        circle: '<circle cx="13" cy="13" r="12" fill="COLOR"/><circle cx="13" cy="13" r="4.8" fill="#fff"/>',
        square: '<rect x="1" y="1" width="24" height="24" rx="4" fill="COLOR"/><circle cx="13" cy="13" r="4.8" fill="#fff"/>',
        diamond: '<path d="M13 1L25 13 13 25 1 13z" fill="COLOR"/><circle cx="13" cy="13" r="4" fill="#fff"/>',
        star: '<path d="M13 1l3.6 7.3 8.1 1.2-5.9 5.7 1.4 8-7.2-3.8-7.2 3.8 1.4-8L1.3 9.5l8.1-1.2z" fill="COLOR"/>' +
            '<circle cx="13" cy="12" r="3" fill="#fff"/>'
    };

    /** 按点位 icon / color 生成标记 SVG；颜色只允许 6 位十六进制，避免任意文本注入。 */
    function markerSvg(marker) {
        var rawColor = String((marker && marker.color) || '');
        var color = /^#[0-9a-fA-F]{6}$/.test(rawColor) ? rawColor : DEFAULT_MARKER_COLOR;
        var icon = String((marker && marker.icon) || 'default');
        var shape = ICON_SHAPES[icon] || ICON_SHAPES.default;
        var body = shape.replace(/COLOR/g, color);
        return 'data:image/svg+xml,' + encodeURIComponent(
            '<svg xmlns="http://www.w3.org/2000/svg" width="26" height="34" viewBox="0 0 26 34">' +
            body + '</svg>'
        );
    }
    var lastToast = { text: '', time: 0 };

    /** HTML 转义：所有来自业务数据的文本都经过此函数再进入信息窗。 */
    function esc(value) {
        return String(value === null || value === undefined ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    /** 仅允许 http/https 链接，避免 javascript: 伪协议。 */
    function safeUrl(url) {
        return /^https?:\/\//i.test(String(url || '')) ? String(url) : '';
    }

    /**
     * 图片地址白名单：允许 http/https，也允许本站根路径（附件管理上传/选择返回 /uploads/... 相对地址），
     * 拒绝 // 开头的协议相对地址与 javascript: 等伪协议。
     */
    function safeImageUrl(url) {
        var value = String(url || '').replace(/^\s+|\s+$/g, '');
        if (/^https?:\/\//i.test(value)) return value;
        if (/^\/(?!\/)/.test(value) && !/[\s"'<>\\]/.test(value)) return value;
        return '';
    }

    /** 构造信息窗 HTML（标题、图片、地址、联系人、电话、简介、跳转链接）。 */
    function infoHtml(info) {
        var html = ['<div class="cmspro-maps-info">',
            '<div class="cmspro-maps-info-title">' + esc(info.title) + '</div>'];
        var image = safeImageUrl(info.image);
        if (image) {
            // 内联样式兜底：防止厂商地图 SDK 的默认样式覆盖图片高度导致长图撑满信息窗
            html.push('<div class="cmspro-maps-info-media">' +
                '<img class="cmspro-maps-info-image" src="' + esc(image) + '" alt="' + esc(info.title || '') +
                '" style="display:block;width:100%;max-width:100%;height:140px;max-height:140px;object-fit:cover;border-radius:4px;">' +
                '</div>');
        }
        var rowsHtml = [];
        [
            ['地址', info.address],
            ['联系人', info.contact],
            ['电话', info.phone],
            ['简介', info.summary],
            ['', info.extra]
        ].forEach(function (row) {
            var label = row[0];
            var value = String(row[1] || '');
            if (value !== '') {
                rowsHtml.push('<div class="cmspro-maps-info-row">' +
                    (label ? '<span class="cmspro-maps-info-label">' + esc(label) + '：</span>' : '') +
                    '<span class="cmspro-maps-info-value">' + esc(value) + '</span></div>');
            }
        });
        if (rowsHtml.length) {
            html.push('<div class="cmspro-maps-info-body">' + rowsHtml.join('') + '</div>');
        }
        var link = safeUrl(info.link_url);
        if (link) {
            html.push('<a class="cmspro-maps-info-link" href="' + esc(link) +
                '" target="_blank" rel="noopener noreferrer">查看详情</a>');
        }
        html.push('</div>');

        return html.join('');
    }

    /** 在容器内展示提示（未配置密钥 / SDK 加载失败）。 */
    function showNotice(container, message) {
        hideSkeleton(container);
        container.innerHTML = '';
        var box = document.createElement('div');
        box.className = 'cmspro-maps-notice';
        box.textContent = message;
        container.appendChild(box);
    }

    /** 首屏骨架屏：SDK 加载期间占位，动画由 CSS transform 承担。 */
    function showSkeleton(container) {
        if (container.querySelector('.cmspro-maps-skeleton')) { return; }
        var box = document.createElement('div');
        box.className = 'cmspro-maps-skeleton';
        box.setAttribute('aria-hidden', 'true');
        container.appendChild(box);
    }

    function hideSkeleton(container) {
        var box = container.querySelector('.cmspro-maps-skeleton');
        if (box && box.parentNode) { box.parentNode.removeChild(box); }
    }

    /** 统一 Toast：成功 / 错误两类、自动消失、同文案 800ms 内防抖。 */
    function toast(message, type) {
        var host = document.getElementById('cmspro-maps-toast');
        if (!host) { return; }

        var now = Date.now();
        if (message === lastToast.text && now - lastToast.time < 800) { return; }
        lastToast = { text: message, time: now };

        host.textContent = message;
        host.className = 'cmspro-maps-toast cmspro-maps-toast--' +
            (type === 'success' ? 'success' : 'error');
        host.classList.add('is-visible');
        global.setTimeout(function () { host.classList.remove('is-visible'); }, 3000);
    }

    /** 补全配置默认值。 */
    function normalizeConfig(options) {
        var config = options || {};
        return {
            provider: config.provider || 'tencent',
            configured: config.configured === true,
            sdkUrl: config.sdkUrl || '',
            securityConfig: config.securityConfig || {},
            serviceSk: config.serviceSk || '',
            center: config.center || { lng: 116.397428, lat: 39.90923 },
            zoom: Number(config.zoom) || 12,
            markers: Array.isArray(config.markers) ? config.markers : [],
            assetsUrl: config.assetsUrl || '',
            markersUrl: config.markersUrl || '',
            autoOpenInfo: config.autoOpenInfo === true
        };
    }

    /** 按厂商取全局 SDK 对象。 */
    function getApi(provider) {
        if (provider === 'tencent') return global.TMap;
        if (provider === 'amap') return global.AMap;
        if (provider === 'baidu') return global.BMapGL;
        return null;
    }

    /**
     * 判定 SDK 是否真正可用。
     * 百度带回调的引导脚本会先写入空的 window.BMapGL 占位对象并挂载 apiLoad，
     * 只有 getscript 执行完毕才会填充 Map 等构造器，因此百度必须按构造器判定。
     */
    function isSdkReady(provider, api) {
        if (!api) return false;
        if (provider === 'baidu') return typeof api.Map === 'function';
        return true;
    }

    /**
     * 兜底：扩展方自行传入旧版百度地址时自动补齐官方异步回调参数。
     * 缺回调时百度返回的是写文档流的引导脚本，动态插入后不会加载真正 SDK。
     */
    function ensureBaiduCallback(url) {
        if (/[?&]callback=/.test(url)) return url;
        return url + (url.indexOf('?') === -1 ? '?' : '&') + 'callback=' + BAIDU_CALLBACK;
    }

    /**
     * 动态加载官方 SDK（同一厂商只加载一次）。
     * 高德安全密钥必须在 script 标签插入之前注入 window._AMapSecurityConfig。
     *
     * 百度 GL v1.0 特殊处理：SDK 地址带 callback 时，官方引导脚本改用 appendChild
     * 追加真正的 SDK；引导脚本自身的 onload 只代表引导完成，全局 BMapGL 要等百度
     * 回调触发后才存在。因此百度分支忽略 onload，统一由回调 / 超时 / onerror 结算。
     */
    function loadSdk(config) {
        var provider = config.provider;
        if (SDK_CACHE[provider]) return SDK_CACHE[provider];

        var isBaidu = provider === 'baidu';

        // 同页其他位置已加载过百度 SDK 时直接复用，避免重复插入引导脚本
        if (isBaidu && isSdkReady(provider, getApi(provider))) {
            SDK_CACHE[provider] = Promise.resolve(getApi(provider));
            return SDK_CACHE[provider];
        }

        var security = config.securityConfig || {};
        Object.keys(security).forEach(function (key) {
            global[key] = security[key];
        });

        SDK_CACHE[provider] = new Promise(function (resolve, reject) {
            var timer = null;
            var settled = false;

            /** 统一结算：清理计时器与全局回调；失败时清空缓存以便下次重试。 */
            function finish(error, api) {
                if (settled) return;
                settled = true;
                if (timer !== null) global.clearTimeout(timer);
                if (isBaidu) delete global[BAIDU_CALLBACK];
                if (error) {
                    SDK_CACHE[provider] = null;
                    reject(error);
                    return;
                }
                resolve(api);
            }

            if (isBaidu) {
                global[BAIDU_CALLBACK] = function () {
                    var api = getApi(provider);
                    if (isSdkReady(provider, api)) { finish(null, api); return; }
                    // 少数版本回调早于全局构造器挂载，短暂重试后仍不存在才判定失败
                    var retries = 0;
                    var poll = function () {
                        if (settled) return;
                        var ready = getApi(provider);
                        if (isSdkReady(provider, ready)) { finish(null, ready); return; }
                        if (++retries >= 20) { finish(new Error('SDK 未就绪')); return; }
                        global.setTimeout(poll, 50);
                    };
                    global.setTimeout(poll, 50);
                };
                timer = global.setTimeout(function () {
                    finish(new Error('SDK 加载超时'));
                }, BAIDU_SDK_TIMEOUT);
            }

            var script = document.createElement('script');
            script.type = 'text/javascript';
            script.async = true;
            script.src = isBaidu ? ensureBaiduCallback(config.sdkUrl) : config.sdkUrl;
            script.onload = function () {
                if (provider === 'baidu') { return; }
                var api = getApi(provider);
                finish(isSdkReady(provider, api) ? null : new Error('SDK 未就绪'), api);
            };
            script.onerror = function () {
                finish(new Error('SDK 加载失败'));
            };
            document.head.appendChild(script);
        });

        return SDK_CACHE[provider];
    }

    /** 创建地图实例，屏蔽三家构造差异。 */
    function createMap(container, config, api) {
        var center = config.center;
        var provider = config.provider;

        if (provider === 'tencent') {
            return {
                api: api,
                map: new api.Map(container, {
                    center: new api.LatLng(center.lat, center.lng),
                    zoom: config.zoom
                })
            };
        }

        if (provider === 'amap') {
            return {
                api: api,
                map: new api.Map(container, {
                    viewMode: '2D',
                    center: [center.lng, center.lat],
                    zoom: config.zoom
                })
            };
        }

        var map = new api.Map(container);
        map.centerAndZoom(new api.Point(center.lng, center.lat), config.zoom);
        map.enableScrollWheelZoom(true);
        return { api: api, map: map };
    }

    /** 渲染标注与信息窗。 */
    function renderMarkers(ctx, config) {
        var provider = config.provider;
        var api = ctx.api;
        var map = ctx.map;
        var list = config.markers;

        function findMarker(id) {
            for (var i = 0; i < list.length; i++) {
                if (String(list[i].id) === String(id)) return list[i];
            }
            return {};
        }

        if (provider === 'tencent') {
            // 每个点位按自身 icon / color 生成独立 MarkerStyle，避免全图共用一个图标
            var tencentStyles = {};
            var geometries = list.map(function (m, i) {
                var styleId = 'marker_' + i;
                tencentStyles[styleId] = new api.MarkerStyle({
                    width: 26, height: 34, anchor: { x: 13, y: 34 }, src: markerSvg(m)
                });
                return {
                    id: String(m.id === undefined ? i : m.id),
                    styleId: styleId,
                    position: new api.LatLng(m.lat, m.lng)
                };
            });
            var layer = new api.MultiMarker({
                map: map,
                styles: tencentStyles,
                geometries: geometries
            });
            var info = new api.InfoWindow({
                map: map,
                position: new api.LatLng(config.center.lat, config.center.lng),
                offset: { x: 0, y: -34 }
            });
            info.close();
            layer.on('click', function (evt) {
                info.setContent(infoHtml(findMarker(evt.geometry.id)));
                info.setPosition(evt.geometry.position);
                info.open();
            });
            if (config.autoOpenInfo && list.length > 0) {
                info.setContent(infoHtml(list[0]));
                info.setPosition(geometries[0].position);
                info.open();
            }
            return;
        }

        if (provider === 'amap') {
            var amapInfo = new api.InfoWindow({ offset: new api.Pixel(0, -34) });
            var amapFirst = null;
            list.forEach(function (m) {
                var marker = new api.Marker({
                    position: [m.lng, m.lat],
                    title: String(m.title || ''),
                    icon: new api.Icon({ size: new api.Size(26, 34), image: markerSvg(m), imageSize: new api.Size(26, 34) })
                });
                map.add(marker);
                if (amapFirst === null) { amapFirst = { marker: marker, info: m }; }
                marker.on('click', function () {
                    amapInfo.setContent(infoHtml(m));
                    amapInfo.open(map, marker.getPosition());
                });
            });
            if (config.autoOpenInfo && amapFirst !== null) {
                amapInfo.setContent(infoHtml(amapFirst.info));
                amapInfo.open(map, amapFirst.marker.getPosition());
            }
            return;
        }

        list.forEach(function (m) {
            var point = new api.Point(m.lng, m.lat);
            var marker = new api.Marker(point);
            try {
                if (api.Icon && api.Size) {
                    marker.setIcon(new api.Icon(markerSvg(m), new api.Size(26, 34)));
                }
            } catch (e) {
                // 百度 GL 部分版本不支持自定义 Icon 时保持默认标记，不影响点位与信息窗
            }
            map.addOverlay(marker);
            marker.addEventListener('click', function () {
                map.openInfoWindow(new api.InfoWindow(infoHtml(m), { width: 260 }), point);
            });
        });
        if (config.autoOpenInfo && list.length > 0) {
            var first = list[0];
            map.openInfoWindow(
                new api.InfoWindow(infoHtml(first), { width: 260 }),
                new api.Point(first.lng, first.lat)
            );
        }
    }

    /** BD-09 → GCJ-02（地图选点后回填内部统一坐标系）。 */
    function toInternal(lng, lat, provider) {
        if (provider !== 'baidu') return { lng: lng, lat: lat };
        var x = lng - 0.0065;
        var y = lat - 0.006;
        var z = Math.sqrt(x * x + y * y) - 0.00002 * Math.sin(y * Math.PI * 3000 / 180);
        var theta = Math.atan2(y, x) - 0.000003 * Math.cos(x * Math.PI * 3000 / 180);
        return { lng: z * Math.cos(theta), lat: z * Math.sin(theta) };
    }

    /** BD-09 墨卡托米制坐标（BD09MC）分带阈值与反算系数（百度官方 MC2LL 表）。 */
    var BD09MC_BANDS = [12890594.86, 8362377.87, 5591021, 3481989.83, 1678043.12, 0];
    var BD09MC_TO_BD09 = [
        [1.410526172116255e-8, 0.00000898305509648872, -1.9939833816331, 200.9824383106796, -187.2403703815547,
            91.6087516669843, -23.38765649603339, 2.57121317296198, -0.03801003308653, 17337981.2],
        [-7.435856389565537e-9, 0.000008983055097726239, -0.78625201886289, 96.32687599759846, -1.85204757529826,
            -59.36935905485877, 47.40033549296737, -16.50741931063887, 2.28786674699375, 10260144.86],
        [-3.030883460898826e-8, 0.00000898305509983578, 0.30071316287616, 59.74293618442277, 7.357984074871,
            -25.38371002664745, 13.45380521110908, -3.29883767235584, 0.32710905363475, 6856817.37],
        [-1.981981304930552e-8, 0.000008983055099779535, 0.03278182852591, 40.31678527705744, 0.65659298677277,
            -4.44255534477492, 0.85341911805263, 0.12923347998204, -0.04625736007561, 4482777.06],
        [3.09191371068437e-9, 0.000008983055096812155, 0.00006995724062, 23.10934304144901, -0.00023663490511,
            -0.6321817810242, -0.00663494467273, 0.03430082397953, -0.00466043876332, 2555164.4],
        [2.890871144776878e-9, 0.000008983055095805407, -3.068298e-8, 7.47137025468032, -0.00000353937994,
            -0.02145144861037, -0.00001234426596, 0.00010322952773, -0.00000323890364, 826088.5]
    ];

    /**
     * 百度墨卡托米制坐标（BD09MC）→ BD-09 经纬度。
     * 百度 GL 部分版本 LocalSearch 返回的 poi.point 为 BD09MC（数值量级千万/百万），
     * 直接当经纬度回填会超出 ±180 / ±90 导致保存校验失败，这里按官方 MC2LL 公式还原。
     */
    function bd09McToBd09(lng, lat) {
        var x = Number(lng);
        var y = Number(lat);
        if (!isFinite(x) || !isFinite(y)) return { lng: x, lat: y };
        var absY = Math.abs(y);
        var ax = BD09MC_TO_BD09[BD09MC_TO_BD09.length - 1];
        for (var i = 0; i < BD09MC_BANDS.length; i++) {
            if (absY >= BD09MC_BANDS[i]) { ax = BD09MC_TO_BD09[i]; break; }
        }
        var outLng = ax[0] + ax[1] * x;
        var t = absY / ax[9];
        var outLat = ax[2] + ax[3] * t + ax[4] * Math.pow(t, 2) + ax[5] * Math.pow(t, 3) +
            ax[6] * Math.pow(t, 4) + ax[7] * Math.pow(t, 5) + ax[8] * Math.pow(t, 6);
        return { lng: outLng, lat: y < 0 ? -outLat : outLat };
    }

    /** 是否为合法经纬度度数范围；超出说明拿到的是投影/米制坐标，需要先还原。 */
    function isDegreeLatLng(lng, lat) {
        var x = Number(lng);
        var y = Number(lat);
        return isFinite(x) && isFinite(y) && Math.abs(x) <= 180 && Math.abs(y) <= 90;
    }

    /** GCJ-02 → 目标厂商地图坐标（百度底图为 BD-09；与后端 CoordinateConverter::forProvider 一致）。 */
    function fromInternal(lng, lat, provider) {
        if (provider !== 'baidu') return { lng: lng, lat: lat };
        var z = Math.sqrt(lng * lng + lat * lat) + 0.00002 * Math.sin(lat * Math.PI * 3000 / 180);
        var theta = Math.atan2(lat, lng) + 0.000003 * Math.cos(lng * Math.PI * 3000 / 180);
        return { lng: z * Math.cos(theta) + 0.0065, lat: z * Math.sin(theta) + 0.006 };
    }

    /**
     * 统一提取经纬度：三家 SDK 的坐标对象可能是方法（getLng/getLat）也可能是属性（lng/lat）。
     * 返回内部统一格式 { name, address, lng, lat }；坐标无效的条目直接丢弃。
     */
    function readPoint(loc, name, address) {
        if (!loc) return null;
        var lng = typeof loc.getLng === 'function' ? loc.getLng() : Number(loc.lng);
        var lat = typeof loc.getLat === 'function' ? loc.getLat() : Number(loc.lat);
        if (!isFinite(lng) || !isFinite(lat)) return null;
        return { name: String(name || ''), address: String(address || ''), lng: lng, lat: lat };
    }

    /** 腾讯检索失败提示：把常见 status 映射为可操作的中文指引。 */
    function tencentSearchError(res, fallback) {
        var status = res && res.status !== undefined ? Number(res.status) : NaN;
        var message = String((res && res.message) || '');
        if (status === 111) {
            return '腾讯地图检索失败：当前 Key 开启了 WebServiceAPI 签名校验，请在应用设置填写「腾讯 JS SK」，或到腾讯位置服务控制台把 WebServiceAPI 校验方式改为「域名白名单」';
        }
        if (status === 110) {
            return '腾讯地图检索失败：当前域名未被授权，请在腾讯位置服务控制台为该 Key 配置授权域名（白名单）';
        }
        if (status === 199) {
            return '腾讯地图检索失败：该 Key 未开启 WebServiceAPI，请在腾讯位置服务控制台勾选 WebServiceAPI';
        }
        if (status === 190 || status === 311) {
            return '腾讯地图检索失败：腾讯 JS Key 无效，请检查应用设置中的「腾讯 JS Key」';
        }
        if (status === 120 || status === 121) {
            return '腾讯地图检索失败：请求超出配额或频率限制，请稍后重试';
        }
        return message ? ('腾讯地图检索失败：' + message) : (fallback || '腾讯地图地点检索失败');
    }

    /** 高德检索失败提示：解析 PlaceSearch 回调/异常中的 info 与 infocode，映射为可操作的中文指引。 */
    function amapSearchError(result) {
        var info = '';
        var infocode = '';
        if (typeof result === 'string') {
            info = result;
        } else if (result && typeof result === 'object') {
            var origin = result.origin && typeof result.origin === 'object' ? result.origin : result;
            info = String(origin.info || origin.msg || origin.message || '');
            infocode = String(origin.infocode || result.infocode || '');
        }
        if (info === 'USERKEY_PLAT_NOMATCH' || infocode === '10009') {
            return '高德地图 Key 与平台不匹配（10009）：请在应用设置填写「Web端(JS API)」类型的 Key，并同时填写对应的安全密钥 securityJsCode';
        }
        if (info === 'INVALID_USER_SCODE' || infocode === '10008') {
            return '高德地图安全密钥（securityJsCode）未配置或不匹配：请在应用设置填写当前 JS Key 对应的安全密钥';
        }
        if (info === 'INVALID_USER_KEY' || infocode === '10001') {
            return '高德地图 JS Key 无效或已过期，请检查应用设置中的「高德 JS Key」';
        }
        if (info === 'INVALID_USER_DOMAIN' || infocode === '10006') {
            return '当前域名不在高德地图 Key 的域名白名单内，请到高德控制台配置白名单';
        }
        if (info === 'SERVICE_NOT_AVAILABLE' || infocode === '10002') {
            return '当前高德地图 Key 没有地点检索服务权限，请到高德控制台为该 JS Key 开通服务';
        }
        if (info === 'INSUFFICIENT_PRIVILEGES' || infocode === '10012') {
            return '高德地图 Key 权限不足，无法执行地点检索，请检查高德控制台 Key 配置';
        }
        if (info === 'DAILY_QUERY_OVER_LIMIT' || infocode === '10003' || info === 'ACCESS_TOO_FREQUENT' || infocode === '10004') {
            return '高德地图地点检索请求超出配额或频率限制，请稍后重试';
        }
        var detail = info || infocode;
        return detail ? ('高德地图地点检索失败：' + detail) : '高德地图地点检索失败';
    }

    /** 腾讯 GL：TMap.service.Suggestion（SDK 地址须带 libraries=service），全国范围关键词联想检索。 */
    function searchTencent(api, keyword, serviceSk) {
        return new Promise(function (resolve, reject) {
            if (!api.service || typeof api.service.Suggestion !== 'function') {
                reject(new Error('腾讯地图 SDK 未加载检索服务，请确认 SDK 地址带 libraries=service'));
                return;
            }
            var suggestion = new api.service.Suggestion({ pageSize: 10 });
            var params = { keyword: keyword };
            // 腾讯 Key 开启 WebServiceAPI 签名校验时须携带 servicesk（直接传 SK 字符串，无需 MD5）
            if (serviceSk) { params.servicesk = serviceSk; }
            suggestion.getSuggestions(params).then(function (res) {
                if (!res || Number(res.status) !== 0) {
                    reject(new Error(tencentSearchError(res)));
                    return;
                }
                var list = [];
                (res.data || []).forEach(function (item) {
                    var point = readPoint(item && item.location, item && item.title, item && item.address);
                    if (point) list.push(point);
                });
                resolve(list);
            }).catch(function (error) {
                reject(new Error(tencentSearchError(error, (error && error.message) || '腾讯地图地点检索失败')));
            });
        });
    }

    /** 高德 JS API 2.0：按需加载 AMap.PlaceSearch 插件后做关键词检索，默认全国范围。 */
    function searchAmap(api, keyword) {
        return new Promise(function (resolve, reject) {
            if (typeof api.plugin !== 'function') {
                reject(new Error('高德地图 SDK 尚未就绪'));
                return;
            }
            api.plugin('AMap.PlaceSearch', function () {
                if (typeof api.PlaceSearch !== 'function') {
                    reject(new Error('高德地图 SDK 未加载 POI 检索插件'));
                    return;
                }
                try {
                    var placeSearch = new api.PlaceSearch({ extensions: 'base', pageSize: 10 });
                    placeSearch.search(keyword, function (status, result) {
                        if (status === 'complete') {
                            var pois = (result && result.poiList && result.poiList.pois) || [];
                            var list = [];
                            pois.forEach(function (poi) {
                                var point = readPoint(poi && poi.location, poi && poi.name, poi && poi.address);
                                if (point) list.push(point);
                            });
                            resolve(list);
                            return;
                        }
                        if (status === 'no_data') {
                            resolve([]);
                            return;
                        }
                        reject(new Error(amapSearchError(result)));
                    });
                } catch (e) {
                    reject(new Error(amapSearchError(e)));
                }
            });
        });
    }

    /**
     * 百度 GL：内置 LocalSearch 本地检索。
     * 检索区域传「全国」尝试全国范围，若当前 SDK 版本不接受该字符串则回退为地图实例（当前地图所在城市）。
     * 检索结果为 BD-09 坐标，调用方负责转换为内部 GCJ-02。
     */
    function searchBaidu(api, map, keyword) {
        return new Promise(function (resolve, reject) {
            if (typeof api.LocalSearch !== 'function') {
                reject(new Error('百度地图 SDK 未加载本地检索服务'));
                return;
            }
            var searcher = null;
            var options = {
                pageCapacity: 10,
                onSearchComplete: function (results) {
                    var status = searcher && typeof searcher.getStatus === 'function' ? Number(searcher.getStatus()) : 0;
                    // 0 成功；2 位置结果未知（无匹配）按空结果处理，其余状态码视为检索失败
                    if (status !== 0 && status !== 2) {
                        reject(new Error('百度地图地点检索失败（状态码 ' + status + '）'));
                        return;
                    }
                    if (status === 2) {
                        resolve([]);
                        return;
                    }
                    var list = [];
                    if (results && typeof results.getCurrentNumPois === 'function') {
                        var count = Number(results.getCurrentNumPois()) || 0;
                        for (var i = 0; i < count; i++) {
                            var poi = results.getPoi(i) || {};
                            var rawPoint = poi.point || {};
                            var rawLng = typeof rawPoint.getLng === 'function' ? rawPoint.getLng() : Number(rawPoint.lng);
                            var rawLat = typeof rawPoint.getLat === 'function' ? rawPoint.getLat() : Number(rawPoint.lat);
                            // 百度 GL 部分版本 LocalSearch 返回 BD09MC 米制坐标，先还原为 BD-09 经纬度
                            if (!isDegreeLatLng(rawLng, rawLat)) {
                                var ll = bd09McToBd09(rawLng, rawLat);
                                rawLng = ll.lng;
                                rawLat = ll.lat;
                            }
                            var point = readPoint({ lng: rawLng, lat: rawLat }, poi.title, poi.address);
                            if (point) list.push(point);
                        }
                    }
                    resolve(list);
                }
            };
            try {
                searcher = new api.LocalSearch('全国', options);
            } catch (e) {
                searcher = new api.LocalSearch(map, options);
            }
            try {
                searcher.search(keyword);
            } catch (e2) {
                reject(new Error('百度地图地点检索失败'));
            }
        });
    }

    /**
     * 初始化地图。
     * @param {HTMLElement} container 地图容器（必须有固定高度）
     * @param {Object} options 由 MapService::renderConfig() 生成的配置
     * @returns {Promise<Object|null>} 地图上下文
     */
    function init(container, options) {
        var config = normalizeConfig(options);
        if (!container) return Promise.resolve(null);

        if (!config.configured || !config.sdkUrl) {
            showNotice(container, '未配置地图密钥，请在「地图 → 应用设置」中填写所选厂商的密钥。');
            return Promise.resolve(null);
        }

        showSkeleton(container);
        return loadSdk(config).then(function (api) {
            var ctx = createMap(container, config, api);
            renderMarkers(ctx, config);
            hideSkeleton(container);
            return ctx;
        }).catch(function (error) {
            showNotice(container, '地图加载失败：' + error.message + '。请检查密钥、域名白名单与网络。');
            toast('地图加载失败', 'error');
            return null;
        });
    }

    /**
     * 地图选点（后台表单用）：点击地图后回调内部 GCJ-02 坐标。
     * 返回的地图上下文附带 locate(lng, lat)：按 GCJ-02 坐标平移地图并放置定位标记，
     * 供关键词搜索等场景「先定位再微调」，不触发选点回调。
     * @param {Function} callback function (lng, lat)
     */
    function pick(container, options, callback) {
        var config = normalizeConfig(options);
        if (!container) return Promise.resolve(null);

        if (!config.configured || !config.sdkUrl) {
            showNotice(container, '未配置地图密钥，暂时无法在地图上选点。');
            return Promise.resolve(null);
        }

        showSkeleton(container);
        return loadSdk(config).then(function (api) {
            var ctx = createMap(container, config, api);
            var provider = config.provider;
            var pin = null;

            /** 清除上一次的定位标记（搜索定位会反复调用）。 */
            function clearPin() {
                if (!pin) return;
                try {
                    if (provider === 'tencent' && typeof pin.setMap === 'function') {
                        pin.setMap(null);
                    } else if (provider === 'amap' && typeof pin.setMap === 'function') {
                        pin.setMap(null);
                    } else if (provider === 'baidu' && typeof ctx.map.removeOverlay === 'function') {
                        ctx.map.removeOverlay(pin);
                    }
                } catch (e) { /* 标记已随地图销毁时忽略 */ }
                pin = null;
            }

            ctx.provider = provider;
            ctx.locate = function (lng, lat) {
                lng = Number(lng);
                lat = Number(lat);
                if (!isFinite(lng) || !isFinite(lat)) return;
                var p = fromInternal(lng, lat, provider);
                clearPin();

                if (provider === 'tencent') {
                    ctx.map.setCenter(new api.LatLng(p.lat, p.lng));
                    pin = new api.MultiMarker({
                        map: ctx.map,
                        styles: {
                            search_pin: new api.MarkerStyle({
                                width: 26, height: 34, anchor: { x: 13, y: 34 },
                                src: markerSvg({ icon: 'default', color: '#ff5722' })
                            })
                        },
                        geometries: [{ id: 'search_pin', styleId: 'search_pin', position: new api.LatLng(p.lat, p.lng) }]
                    });
                } else if (provider === 'amap') {
                    ctx.map.setCenter([p.lng, p.lat]);
                    pin = new api.Marker({
                        map: ctx.map,
                        position: [p.lng, p.lat],
                        icon: new api.Icon({
                            size: new api.Size(26, 34),
                            image: markerSvg({ icon: 'default', color: '#ff5722' }),
                            imageSize: new api.Size(26, 34)
                        })
                    });
                } else {
                    ctx.map.panTo(new api.Point(p.lng, p.lat));
                    pin = new api.Marker(new api.Point(p.lng, p.lat));
                    try {
                        if (api.Icon && api.Size) {
                            pin.setIcon(new api.Icon(markerSvg({ icon: 'default', color: '#ff5722' }), new api.Size(26, 34)));
                        }
                    } catch (e) { /* 百度 GL 部分版本不支持自定义 Icon 时保持默认标记 */ }
                    ctx.map.addOverlay(pin);
                }
            };

            /**
             * 关键词地点检索：直接调用所选厂商前端 JS SDK 的检索能力（不经过服务端代理与密钥）。
             * @param {string} keyword 关键词
             * @returns {Promise<Array<{name:string,address:string,lng:number,lat:number}>>}
             *          统一返回 GCJ-02 内部坐标（百度 BD-09 结果已转换）。
             */
            ctx.search = function (keyword) {
                var text = String(keyword === null || keyword === undefined ? '' : keyword).replace(/^\s+|\s+$/g, '');
                if (text === '') return Promise.reject(new Error('请输入地点关键词'));
                if (provider === 'tencent') return searchTencent(api, text, config.serviceSk);
                if (provider === 'amap') return searchAmap(api, text);
                return searchBaidu(api, ctx.map, text).then(function (list) {
                    return list.map(function (item) {
                        var p = toInternal(item.lng, item.lat, provider);
                        return { name: item.name, address: item.address, lng: p.lng, lat: p.lat };
                    });
                });
            };

            if (provider === 'tencent') {
                ctx.map.on('click', function (evt) {
                    var p = toInternal(evt.latLng.getLng(), evt.latLng.getLat(), provider);
                    callback(p.lng, p.lat);
                });
            } else if (provider === 'amap') {
                ctx.map.on('click', function (evt) {
                    var p = toInternal(evt.lnglat.getLng(), evt.lnglat.getLat(), provider);
                    callback(p.lng, p.lat);
                });
            } else {
                ctx.map.addEventListener('click', function (evt) {
                    var clickLng = Number(evt.point.lng);
                    var clickLat = Number(evt.point.lat);
                    // 兜底：点击事件若返回 BD09MC 米制坐标，先还原为 BD-09 经纬度
                    if (!isDegreeLatLng(clickLng, clickLat)) {
                        var clickLl = bd09McToBd09(clickLng, clickLat);
                        clickLng = clickLl.lng;
                        clickLat = clickLl.lat;
                    }
                    var p = toInternal(clickLng, clickLat, provider);
                    callback(p.lng, p.lat);
                });
            }
            hideSkeleton(container);
            return ctx;
        }).catch(function (error) {
            showNotice(container, '地图加载失败：' + error.message);
            toast('地图加载失败', 'error');
            return null;
        });
    }

    /**
     * 自动初始化：任意页面给容器加 data-cmspro-maps 属性，
     * 并通过 window.CMSPRO_MAPS_CONFIG 或 data-config 传入后端生成的配置即可。
     */
    function autoInit() {
        var nodes = document.querySelectorAll('[data-cmspro-maps]');
        Array.prototype.forEach.call(nodes, function (node) {
            var config = {};
            var raw = node.getAttribute('data-config');
            if (raw) {
                try { config = JSON.parse(raw); } catch (e) { config = {}; }
            }
            if (!config.sdkUrl && global.CMSPRO_MAPS_CONFIG) {
                config = Object.assign({}, global.CMSPRO_MAPS_CONFIG, config);
            }
            if (config.sdkUrl) init(node, config);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', autoInit);
    } else {
        autoInit();
    }

    global.CmsproMaps = {
        version: VERSION,
        init: init,
        pick: pick,
        toInternal: toInternal,
        toast: toast
    };
})(window);
