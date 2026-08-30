<template>
  <view class="status-container">
    <!-- 调试模式横幅（仅 ?debug=1 时显示） -->
    <view v-if="isDebug" class="debug-banner">
      🛠 DEBUG MODE（?debug=1）— 看广告复活可被强制触发
    </view>

    <view v-if="isLoading" class="loading-wrap">
      <view class="loading-bird">🕊️</view>
      <view class="loading-text">信使正在赶来<text class="dot">.</text><text class="dot">.</text><text class="dot">.</text></view>
    </view>

    <block v-else>
      <!-- 飞行中 -->
      <view v-if="status === 'FLYING'" class="status-box">
        <view class="flying-icon">{{ carrierIcon }}</view>
        <view class="status-title">{{ startName }} → {{ endName }}</view>

        <view class="countdown-clock">{{ formatCountdown }}</view>

        <view class="progress-wrap">
          <view class="progress-bar">
            <view class="progress-fill" :style="{ width: progressPercent + '%' }"></view>
          </view>
          <view class="progress-text">
            <text>已飞 {{ progressPercent }}%</text>
            <text>{{ flownText }} / {{ totalText }}</text>
          </view>
        </view>

        <view class="map-wrapper">
          <view class="map-title">实时航线追踪</view>
          <map
            v-if="isMapReady"
            class="flight-map"
            :latitude="mapCenterLat"
            :longitude="mapCenterLng"
            :markers="mapMarkers"
            :polyline="mapPolylines"
            :scale="mapScale"
          ></map>
          <view v-else class="map-loading">等待坐标信息...</view>
        </view>

        <view class="status-desc">{{ statusDesc }}</view>

        <!-- 调试：模拟失联以测试广告 -->
        <view v-if="isDebug" class="debug-action">
          <button class="debug-btn" @click="simulateDeath">⚡ 模拟信使失联（测试广告触发）</button>
        </view>
      </view>

      <!-- 已送达 -->
      <view v-else-if="status === 'DELIVERED'" class="status-box delivered-box">
        <view class="delivered-icon">📬</view>
        <view class="status-title">信件已平安送达！</view>
        <view class="route-summary">{{ startName }} → {{ endName }} · 共 {{ Math.round(distanceKm) }} km</view>

        <!-- 未拆封：信封开启动效 -->
        <view v-if="sealed" class="envelope-stage">
          <view class="envelope" :class="{ 'is-opening': opening }">
            <view class="envelope-body"></view>
            <view class="envelope-letter">
              <text class="env-line"></text>
              <text class="env-line short"></text>
            </view>
            <view class="envelope-front"></view>
            <view class="envelope-flap"></view>
            <view class="envelope-wax">💌</view>
          </view>
          <button class="open-btn" :disabled="opening" @click="openEnvelope">
            {{ opening ? '拆封中…' : '✉️ 拆开这封信' }}
          </button>
        </view>

        <!-- 已拆封：信纸 -->
        <view v-else class="letter-paper">
          <view class="postmark">已送达</view>
          <text class="letter-content">{{ letterContent }}</text>
        </view>

        <button v-if="senderMailbox" class="reply-btn" @click="replyToSender">↩️ 回一封信给寄信人</button>
        <button class="return-home-btn" @click="goHome">我也要寄一封慢写信 🕊️</button>

        <!-- 调试：模拟失联以测试广告 -->
        <view v-if="isDebug" class="debug-action">
          <button class="debug-btn" @click="simulateDeath">⚡ 模拟信使失联（测试广告触发）</button>
        </view>
      </view>

      <!-- 失联：仅信件所有者可看到复活入口 -->
      <view v-else-if="status === 'DEAD'" class="status-box dead-box">
        <view class="dead-icon">🪶</view>
        <view class="status-title">派送异常：信使失联</view>
        <view class="dead-reason">{{ deadReason || '信使在暴风雨中偏离航线，信件永久遗失' }}</view>

        <!-- 复活区：仅 sender 模式 + 未用过复活机会 -->
        <view v-if="canRevive" class="revive-section">
          <view class="revive-divider">—— 还有一次召回机会 ——</view>
          <view class="revive-tip">看一段小广告，把信使从风暴中唤回</view>
          <button
            class="revive-btn"
            hover-class="revive-btn-hover"
            hover-stay-time="120"
            @tap="watchAdToRevive"
            @click="watchAdToRevive"
          >🎬 看广告 · 召回信使</button>
          <view class="revive-sub">广告由微信提供，召回后信使将按原路程重新启程</view>
        </view>
        <view v-else-if="reviveUsed" class="revive-empty">这封信使已经召回过一次了</view>
        <view v-else-if="!isOwner" class="revive-empty">只有寄件人可以召回信使</view>

        <button class="return-home-btn" @click="goHome">再寄一封</button>
      </view>
    </block>
  </view>
</template>

<script setup>
import { ref, computed, onUnmounted } from 'vue';
import { onLoad, onShow, onShareAppMessage } from '@dcloudio/uni-app';
import { interpolatePosition } from '@/utils/location.js';

const isLoading = ref(true);
const status = ref('FLYING');
const remainingSeconds = ref(0);
const totalSeconds = ref(0);
const carrierIcon = ref('🕊️');
const deadReason = ref('');
const letterContent = ref('');
const senderMailbox = ref('');   // 寄信人的信箱号，供收件人"回一封信"
const sealed = ref(false);   // DELIVERED 且尚未拆封时为 true
const opening = ref(false);  // 拆封动画进行中

const startName = ref('起点');
const endName = ref('目的地');
const startLat = ref(0);
const startLng = ref(0);
const endLat = ref(0);
const endLng = ref(0);
const distanceKm = ref(0);

const isMapReady = ref(false);
const mapMarkers = ref([]);
const mapPolylines = ref([]);

// 复活相关
const isOwner = ref(false);
const reviveUsed = ref(false);
const reviving = ref(false);
const viewerMode = ref('receiver'); // sender | receiver，由 URL ?mode= 决定
let rewardedAd = null;

// 微信公众平台 → 流量主 → 广告位管理 → 「动物复活」激励视频广告位 ID（已开启）
const AD_UNIT_ID = 'adunit-fabe79a524528e60';

// 调试入口：URL 加 ?debug=1 进入调试模式（强制 sender + 假装寄件人 + 显示「模拟失联」按钮）
// 仅用于本地/真机调试广告链路，生产无副作用（URL 是显式传参，不会被普通用户触发）
const isDebug = ref(false);

let timer = null;
let currentMsgId = '';

const canRevive = computed(() =>
  isOwner.value && !reviveUsed.value && viewerMode.value === 'sender'
);

const progress = computed(() => {
  if (totalSeconds.value <= 0) return 1;
  const elapsed = totalSeconds.value - remainingSeconds.value;
  return Math.min(1, Math.max(0, elapsed / totalSeconds.value));
});

const progressPercent = computed(() => Math.round(progress.value * 100));

const mapCenterLat = computed(() => (startLat.value + endLat.value) / 2);
const mapCenterLng = computed(() => (startLng.value + endLng.value) / 2);

const mapScale = computed(() => {
  if (distanceKm.value > 2000) return 3;
  if (distanceKm.value > 500) return 4;
  if (distanceKm.value > 100) return 6;
  return 8;
});

const formatCountdown = computed(() => {
  const sec = Math.max(0, Number(remainingSeconds.value) || 0);
  if (sec >= 86400) {
    const d = Math.floor(sec / 86400);
    const h = Math.floor((sec % 86400) / 3600);
    return `${d}天${h}小时`;
  }
  const h = String(Math.floor(sec / 3600)).padStart(2, '0');
  const m = String(Math.floor((sec % 3600) / 60)).padStart(2, '0');
  const s = String(sec % 60).padStart(2, '0');
  return `${h}:${m}:${s}`;
});

const flownText = computed(() => formatDurationHours(totalSeconds.value - remainingSeconds.value));
const totalText = computed(() => formatDurationHours(totalSeconds.value));

const statusDesc = computed(() => {
  if (remainingSeconds.value === 0) return '信使即将落地...';
  if (progressPercent.value < 30) return '信使刚刚启程，振翅向远方';
  if (progressPercent.value < 80) return '信使正穿越云层，请耐心等待';
  return '信使已临近目的地，准备好接收吧';
});

function formatDurationHours(hours) {
  const totalMin = Math.round(hours * 60);
  if (totalMin < 60) return `${totalMin} 分`;
  const h = Math.floor(totalMin / 60);
  const m = totalMin % 60;
  if (h < 24) return m > 0 ? `${h} 时 ${m} 分` : `${h} 时`;
  const d = Math.floor(h / 24);
  const rh = h % 24;
  return rh > 0 ? `${d} 天 ${rh} 时` : `${d} 天`;
}

const goHome = () => {
  uni.reLaunch({ url: '/pages/index/index' });
};

// 回信：携寄信人信箱号跳转到发信页，自动预填收件人
const replyToSender = () => {
  if (!senderMailbox.value) return;
  uni.navigateTo({
    url: '/pages/index/index?to=' + encodeURIComponent(senderMailbox.value)
  });
};

// 拆信：翻转封口 + 信纸滑出，动画结束后切到信纸视图（已读状态本地留存，避免重复拆封）
const openEnvelope = () => {
  if (opening.value || !currentMsgId) return;
  opening.value = true;
  uni.setStorageSync('read_' + currentMsgId, true);
  setTimeout(() => {
    sealed.value = false;
    opening.value = false;
  }, 950);
};

// 调试专用：把当前信件在前端强制渲染为 DEAD 状态，让"看广告·召回信使"按钮立刻出现。
// 后端并不修改 messages.json，因此点完广告调后端时会被 api_revive.php 拒绝（因为本就不是 DEAD），
// 这正是我们想要的结果：能在真机里验证广告能否真实播放与触发。
const simulateDeath = () => {
  if (!isDebug.value) return;
  status.value = 'DEAD';
  deadReason.value = '[DEBUG] 模拟失联，仅用于真机测试广告触发';
  stopTimer();
  uni.showToast({ title: '已进入模拟失联', icon: 'none', duration: 1200 });
};

onLoad((options) => {
  if (!options) return;
  // 安全解码：uni-app 通常会解码一次，但部分场景（分享链接、缓存页面）会出现已编码/未编码混用
  const safeDecode = (v) => {
    if (v === undefined || v === null || v === '') return '';
    try { return decodeURIComponent(v); } catch (e) { return v; }
  };

  // 先解析 isDebug，否则下面的 debug 兜底判断永远是初始值 false
  isDebug.value      = options.debug === '1';
  currentMsgId = options.id || '';
  if (isDebug.value && !currentMsgId) {
    // 调试模式且无真实信件 id 时，用伪 id 占位，纯粹为了把"看广告"流程跑通
    currentMsgId = 'debug_' + Date.now();
  }
  startName.value = safeDecode(options.sname) || '起点';
  endName.value   = safeDecode(options.ename) || '目的地';
  startLat.value  = Number(options.slat) || 0;
  startLng.value  = Number(options.slng) || 0;
  endLat.value    = Number(options.elat) || 0;
  endLng.value    = Number(options.elng) || 0;
  totalSeconds.value = Number(options.seconds) || 0;
  distanceKm.value   = Number(options.dist) || 0;
  carrierIcon.value  = safeDecode(options.icon) || '🕊️';
  viewerMode.value   = options.mode === 'sender' ? 'sender' : 'receiver';
  if (isDebug.value) {
    // 调试模式：无视原 mode，强制 sender，便于在任何入口点开都能测广告按钮
    viewerMode.value = 'sender';
    // 调试模式下把 isOwner 直接拉到 true，避免假 id 走 404 分支后跑到「只有寄件人…」分支
    isOwner.value    = true;
    console.log('[ReadFlying] ⚠️ 调试模式已开启（?debug=1）');
  }

  if (currentMsgId) {
    fetchMessageData(true);
  } else {
    isLoading.value = false;
    if (hasCoords()) updateMap();
  }
});

onShow(() => {
  if (currentMsgId && status.value === 'FLYING') {
    fetchMessageData(false);
  }
});

const hasCoords = () =>
  startLat.value && startLng.value && endLat.value && endLng.value;

const fetchMessageData = (isFirst) => {
  const openid = uni.getStorageSync('user_openid') || '';
  uni.request({
    url: `https://ydzf.fbswlkj.com/api_get.php?id=${currentMsgId}&openid=${encodeURIComponent(openid)}`,
    method: 'GET',
    success: (res) => {
      if (res.data && res.data.code === 200) {
        const data = res.data.data;
        status.value = data.status;
        carrierIcon.value = data.carrier_icon || carrierIcon.value;
        isOwner.value = !!data.is_owner || isDebug.value;
        reviveUsed.value = !!data.revive_used;
        senderMailbox.value = data.sender_mailbox || '';

        if (data.start_point && data.start_point.lat) {
          startLat.value = data.start_point.lat;
          startLng.value = data.start_point.lng;
        }
        if (data.end_point && data.end_point.lat) {
          endLat.value = data.end_point.lat;
          endLng.value = data.end_point.lng;
        }
        if (data.distance_km) distanceKm.value = data.distance_km;
        if (data.dispatch_time && data.expected_arrival) {
          totalSeconds.value = data.expected_arrival - data.dispatch_time;
        }

        if (status.value === 'FLYING') {
          remainingSeconds.value = Number(data.remaining_seconds) || 0;
          if (totalSeconds.value <= 0) totalSeconds.value = remainingSeconds.value;
          if (isFirst) startTimer();
          if (hasCoords()) updateMap();
        } else if (status.value === 'DELIVERED') {
          letterContent.value = data.content || '';
          remainingSeconds.value = 0;
          // 已读过则直接展示信纸，未读则展示待拆信封
          sealed.value = !uni.getStorageSync('read_' + currentMsgId);
          stopTimer();
        } else if (status.value === 'DEAD') {
          deadReason.value = data.dead_reason || '';
          stopTimer();
        }
      } else if (res.data && res.data.code === 404) {
        status.value = 'DEAD';
        deadReason.value = res.data.msg || '';
        stopTimer();
      }
    },
    fail: () => {
      uni.showToast({ title: '网络开小差了', icon: 'none' });
    },
    complete: () => {
      isLoading.value = false;
    }
  });
};

const startTimer = () => {
  stopTimer();
  timer = setInterval(() => {
    if (remainingSeconds.value > 0) {
      remainingSeconds.value--;
      if (hasCoords()) updateMap();
    } else {
      stopTimer();
      fetchMessageData(false);
    }
  }, 1000);
};

const stopTimer = () => {
  if (timer) {
    clearInterval(timer);
    timer = null;
  }
};

onUnmounted(stopTimer);

const updateMap = () => {
  if (!hasCoords()) return;

  const pos = interpolatePosition(
    { lat: startLat.value, lng: startLng.value },
    { lat: endLat.value, lng: endLng.value },
    progress.value
  );

  mapMarkers.value = [
    {
      id: 1,
      latitude: startLat.value,
      longitude: startLng.value,
      width: 30, height: 30,
      iconPath: '/static/marker_start.png',
      callout: { content: `从 ${startName.value}`, color: '#fff', bgColor: '#3a7bd5', padding: 6, borderRadius: 6, fontSize: 12, display: 'ALWAYS' }
    },
    {
      id: 2,
      latitude: endLat.value,
      longitude: endLng.value,
      width: 30, height: 30,
      iconPath: '/static/marker_end.png',
      callout: { content: `寄往 ${endName.value}`, color: '#fff', bgColor: '#ff6b6b', padding: 6, borderRadius: 6, fontSize: 12, display: 'ALWAYS' }
    },
    {
      id: 3,
      latitude: pos.lat,
      longitude: pos.lng,
      width: 36, height: 36,
      iconPath: '/static/marker_carrier.png',
      callout: { content: `信使已飞 ${progressPercent.value}%`, color: '#2c3e50', bgColor: '#fff', padding: 6, borderRadius: 6, fontSize: 12, display: 'ALWAYS' }
    }
  ];

  mapPolylines.value = [
    { points: [{ latitude: startLat.value, longitude: startLng.value }, { latitude: pos.lat, longitude: pos.lng }], color: '#3a7bd5', width: 5, dottedLine: false },
    { points: [{ latitude: pos.lat, longitude: pos.lng }, { latitude: endLat.value, longitude: endLng.value }], color: '#b0bec5', width: 3, dottedLine: true }
  ];

  isMapReady.value = true;
};

// ============== 看广告复活流程 ==============
const watchAdToRevive = () => {
  console.log('[ReadFlying] watchAdToRevive 被点击, currentMsgId=' + JSON.stringify(currentMsgId) + ', reviving=' + reviving.value + ', isDebug=' + isDebug.value);
  if (reviving.value) {
    console.warn('[ReadFlying] early return: reviving 已为 true (上次点击未结束)');
    return;
  }
  if (!currentMsgId) {
    console.warn('[ReadFlying] early return: currentMsgId 为空');
    return;
  }
  if (typeof uni.createRewardedVideoAd !== 'function') {
    reviving.value = false;
    uni.showModal({
      title: '激励视频暂不可用',
      content: '请在微信小程序内打开此页面试用（仅小程序支持激励视频）。',
      showCancel: false,
      confirmText: '我知道了'
    });
    return;
  }

  reviving.value = true;

  if (!rewardedAd) {
    rewardedAd = uni.createRewardedVideoAd({ adUnitId: AD_UNIT_ID });
    rewardedAd.onLoad(() => {
      console.log('[ReadFlying] 激励视频加载就绪:', AD_UNIT_ID);
    });
    rewardedAd.onError((err) => {
      console.error('[ReadFlying] 激励视频错误:', err);
      reviving.value = false;
      uni.showModal({
        title: '广告暂时加载不上',
        content: '可能网络抖动或广告资源未刷新，等几秒后重试一下。',
        confirmText: '重试',
        cancelText: '取消',
        success: (r) => {
          if (r.confirm) {
            reviving.value = false;
            watchAdToRevive();
          } else {
            reviving.value = false;
          }
        }
      });
    });
    rewardedAd.onClose((res) => {
      if (res && res.isEnded) {
        callReviveAPI();
      } else {
        reviving.value = false;
        uni.showToast({ title: '需要看完广告才能复活信使', icon: 'none' });
      }
    });
  }

  rewardedAd.show().catch(() => {
    // 触发显示失败时重试一次
    rewardedAd.load().then(() => rewardedAd.show()).catch(() => {
      reviving.value = false;
      uni.showToast({ title: '广告无法展示', icon: 'none' });
    });
  });
};

const callReviveAPI = () => {
  const userOpenid = uni.getStorageSync('user_openid') || '';
  if (!userOpenid) {
    reviving.value = false;
    uni.showToast({ title: '尚未登录，无法复活', icon: 'none' });
    return;
  }
  uni.request({
    url: 'https://ydzf.fbswlkj.com/api_revive.php',
    method: 'POST',
    data: { msg_id: currentMsgId, openid: userOpenid },
    success: (res) => {
      if (res.data && res.data.code === 200) {
        uni.showToast({ title: '信使已被召回！', icon: 'success', duration: 1500 });
        reviveUsed.value = true;
        setTimeout(() => fetchMessageData(true), 800);
      } else {
        uni.showToast({ title: res.data?.msg || '复活失败', icon: 'none' });
      }
    },
    fail: () => {
      uni.showToast({ title: '网络异常，复活失败', icon: 'none' });
    },
    complete: () => {
      reviving.value = false;
    }
  });
};

onShareAppMessage(() => ({
  title: '有一封正在向你飞来的信件，请查收 🕊️',
  path: currentMsgId
    ? `/pages/status/status?id=${currentMsgId}&icon=${encodeURIComponent(carrierIcon.value)}`
    : '/pages/index/index'
}));
</script>

<style scoped>
.status-container { min-height: 100vh; background: #f0f4f8; padding: 40rpx; }

/* 调试模式横幅 */
.debug-banner {
  background: linear-gradient(135deg, #ff5252 0%, #d32f2f 100%);
  color: #fff;
  text-align: center;
  font-size: 24rpx;
  padding: 16rpx 20rpx;
  border-radius: 16rpx;
  margin-bottom: 24rpx;
  letter-spacing: 2rpx;
  box-shadow: 0 4rpx 14rpx rgba(211, 47, 47, 0.25);
}
.debug-action {
  margin-top: 30rpx;
  padding: 20rpx;
  border: 2rpx dashed #ff5252;
  border-radius: 16rpx;
  background: #fff5f5;
}
.debug-btn {
  background: #fff;
  color: #d32f2f;
  border: 2rpx solid #d32f2f;
  border-radius: 30rpx;
  font-size: 26rpx;
  font-weight: bold;
  height: 76rpx;
  line-height: 72rpx;
  width: 100%;
}
.debug-btn:active { background: #ffebee; }
.loading-wrap { display: flex; flex-direction: column; align-items: center; padding-top: 220rpx; }
.loading-bird { font-size: 90rpx; animation: birdSpin 1.6s ease-in-out infinite; margin-bottom: 30rpx; }
@keyframes birdSpin {
  0% { transform: rotate(0deg) translateY(0); }
  50% { transform: rotate(10deg) translateY(-16rpx); }
  100% { transform: rotate(0deg) translateY(0); }
}
.loading-text { color: #888; font-size: 28rpx; letter-spacing: 2rpx; }
.loading-text .dot { animation: dotBlink 1.4s infinite; }
.loading-text .dot:nth-child(2) { animation-delay: 0.2s; }
.loading-text .dot:nth-child(3) { animation-delay: 0.4s; }
@keyframes dotBlink { 0%, 100% { opacity: 0.2; } 50% { opacity: 1; } }

.status-box {
  background: #fff;
  border-radius: 30rpx;
  padding: 50rpx 40rpx;
  text-align: center;
  box-shadow: 0 10rpx 30rpx rgba(0, 0, 0, 0.05);
}

.flying-icon { font-size: 90rpx; animation: bounce 2s infinite alternate; margin-bottom: 16rpx; }
.delivered-icon, .dead-icon { font-size: 100rpx; margin-bottom: 20rpx; }
.status-title { font-size: 34rpx; font-weight: bold; color: #2c3e50; margin-bottom: 24rpx; }
.route-summary { font-size: 24rpx; color: #888; margin-bottom: 30rpx; }
.countdown-clock {
  font-size: 56rpx;
  font-weight: bold;
  color: #3a7bd5;
  letter-spacing: 4rpx;
  margin-bottom: 24rpx;
  font-family: monospace;
}

.progress-wrap { margin: 0 0 30rpx 0; }
.progress-bar { height: 14rpx; background: #eef2f7; border-radius: 8rpx; overflow: hidden; }
.progress-fill {
  height: 100%;
  background: linear-gradient(90deg, #3a7bd5 0%, #5cc6ff 100%);
  border-radius: 8rpx;
  transition: width 0.6s ease;
}
.progress-text { display: flex; justify-content: space-between; margin-top: 12rpx; font-size: 24rpx; color: #888; }

.map-wrapper {
  margin: 10rpx 0 20rpx 0;
  width: 100%;
  background: #f8f9fa;
  border-radius: 24rpx;
  padding: 20rpx;
  border: 1px solid #e9ecef;
  box-sizing: border-box;
}
.map-title { font-size: 24rpx; color: #7f8c8d; margin-bottom: 16rpx; text-align: left; font-weight: bold; letter-spacing: 2rpx; }
.flight-map { width: 100%; height: 420rpx; border-radius: 16rpx; overflow: hidden; }
.map-loading { height: 420rpx; display: flex; align-items: center; justify-content: center; color: #999; font-size: 24rpx; }

.status-desc { font-size: 24rpx; color: #999; line-height: 1.6; margin-top: 8rpx; }

.dead-box .status-title { color: #ff6b6b; }
.dead-reason {
  font-size: 24rpx;
  color: #ff6b6b;
  background: #fff0f0;
  padding: 20rpx;
  border-radius: 12rpx;
  margin-bottom: 30rpx;
  line-height: 1.6;
}

/* 复活区域 */
.revive-section {
  margin: 30rpx 0 10rpx;
  padding: 30rpx 20rpx;
  background: linear-gradient(135deg, #fff8e1 0%, #ffe0b2 100%);
  border-radius: 20rpx;
  border: 2rpx dashed #ffb74d;
}
.revive-divider { font-size: 24rpx; color: #e67e22; margin-bottom: 16rpx; letter-spacing: 2rpx; }
.revive-tip { font-size: 26rpx; color: #5d4037; margin-bottom: 24rpx; line-height: 1.5; }
.revive-btn {
  background: linear-gradient(135deg, #ff9800 0%, #f57c00 100%);
  color: #fff;
  border-radius: 50rpx;
  font-size: 30rpx;
  font-weight: bold;
  height: 88rpx;
  line-height: 88rpx;
  box-shadow: 0 6rpx 18rpx rgba(245, 124, 0, 0.3);
}
.revive-btn-hover {
  background: linear-gradient(135deg, #fb8c00 0%, #ef6c00 100%) !important;
  box-shadow: 0 3rpx 10rpx rgba(245, 124, 0, 0.4) !important;
  transform: translateY(2rpx);
}
.revive-sub { font-size: 22rpx; color: #8d6e63; margin-top: 14rpx; }
.revive-empty {
  font-size: 24rpx;
  color: #999;
  background: #f5f5f5;
  padding: 16rpx;
  border-radius: 12rpx;
  margin-bottom: 20rpx;
}

.delivered-box { padding: 40rpx 30rpx; }

/* ===== 信封开启动效 ===== */
.envelope-stage {
  margin: 30rpx 0 10rpx;
  display: flex;
  flex-direction: column;
  align-items: center;
}
.envelope {
  position: relative;
  width: 320rpx;
  height: 210rpx;
  margin-bottom: 34rpx;
  perspective: 900rpx;
}
.envelope-body {
  position: absolute;
  inset: 0;
  background: linear-gradient(160deg, #e07a6b 0%, #cf4d40 100%);
  border-radius: 16rpx;
  box-shadow: 0 12rpx 28rpx rgba(207, 77, 64, 0.28);
}
.envelope-letter {
  position: absolute;
  left: 22rpx; right: 22rpx; top: 18rpx;
  height: 150rpx;
  background: #fdfbf4;
  border-radius: 10rpx;
  z-index: 2;
  box-shadow: 0 -2rpx 8rpx rgba(0, 0, 0, 0.08);
  display: flex;
  flex-direction: column;
  justify-content: center;
  gap: 14rpx;
  padding: 0 24rpx;
  transition: transform 0.7s cubic-bezier(0.5, 0, 0.2, 1) 0.15s;
}
.env-line { height: 8rpx; border-radius: 4rpx; background: #e7e0cf; }
.env-line.short { width: 55%; }
.is-opening .envelope-letter { transform: translateY(-96rpx); }

/* 信封正面（朝上的三角口袋） */
.envelope-front {
  position: absolute;
  left: 0; bottom: 0;
  width: 0; height: 0;
  border-left: 160rpx solid transparent;
  border-right: 160rpx solid transparent;
  border-bottom: 105rpx solid #d9534f;
  z-index: 3;
  filter: drop-shadow(0 -2rpx 4rpx rgba(0, 0, 0, 0.06));
}
/* 封口（朝下的三角，开启动效时向上翻） */
.envelope-flap {
  position: absolute;
  left: 0; top: 0;
  width: 0; height: 0;
  border-left: 160rpx solid transparent;
  border-right: 160rpx solid transparent;
  border-top: 105rpx solid #c2433a;
  transform-origin: top center;
  transition: transform 0.6s ease;
  z-index: 5;
}
.is-opening .envelope-flap { transform: rotateX(180deg); }

/* 火漆封印 */
.envelope-wax {
  position: absolute;
  top: 78rpx; left: 50%;
  transform: translateX(-50%);
  width: 64rpx; height: 64rpx;
  background: radial-gradient(circle at 35% 30%, #ffd98a, #d99a3c);
  border-radius: 50%;
  display: flex; align-items: center; justify-content: center;
  font-size: 30rpx;
  z-index: 6;
  box-shadow: 0 4rpx 10rpx rgba(0, 0, 0, 0.18);
  transition: opacity 0.3s ease 0.1s;
}
.is-opening .envelope-wax { opacity: 0; }

.open-btn {
  background: linear-gradient(135deg, #3a7bd5 0%, #2a5298 100%);
  color: #fff;
  border-radius: 50rpx;
  font-size: 30rpx;
  font-weight: bold;
  height: 88rpx;
  line-height: 88rpx;
  width: 70%;
  box-shadow: 0 8rpx 20rpx rgba(58, 123, 213, 0.25);
}
.open-btn[disabled] { opacity: 0.7; }
.letter-paper {
  margin-top: 30rpx;
  background: #faf9f5;
  padding: 40rpx;
  border-radius: 8rpx;
  text-align: left;
  box-shadow: inset 0 0 20rpx rgba(0, 0, 0, 0.03);
  position: relative;
  border: 1px solid #ebe5d9;
}
.letter-paper::before {
  content: '';
  position: absolute;
  top: 10rpx; left: 10rpx; right: 10rpx; bottom: 10rpx;
  border: 1px dashed #e0d8c8;
  pointer-events: none;
}
.letter-content {
  font-size: 30rpx;
  color: #4a4a4a;
  line-height: 1.8;
  white-space: pre-wrap;
  font-family: "KaiTi", serif;
}

.postmark {
  position: absolute;
  top: 20rpx;
  right: 20rpx;
  width: 100rpx;
  height: 100rpx;
  border: 4rpx solid rgba(220, 53, 69, 0.4);
  border-radius: 50%;
  color: rgba(220, 53, 69, 0.6);
  font-size: 24rpx;
  font-weight: bold;
  display: flex;
  align-items: center;
  justify-content: center;
  transform: rotate(15deg);
  pointer-events: none;
}

.return-home-btn {
  margin-top: 40rpx;
  background: #f8f9fa;
  color: #3a7bd5;
  border: 2rpx solid #3a7bd5;
  border-radius: 50rpx;
  font-size: 28rpx;
  font-weight: bold;
  height: 80rpx;
  line-height: 76rpx;
  box-shadow: 0 4rpx 15rpx rgba(58, 123, 213, 0.1);
  transition: all 0.3s;
}
.return-home-btn:active { background: #e9ecef; }

.reply-btn {
  margin-top: 24rpx;
  background: linear-gradient(135deg, #3a7bd5 0%, #2a5298 100%);
  color: #fff;
  border-radius: 50rpx;
  font-size: 28rpx;
  font-weight: bold;
  height: 84rpx;
  line-height: 84rpx;
  box-shadow: 0 6rpx 18rpx rgba(58, 123, 213, 0.25);
  transition: all 0.3s;
}
.reply-btn:active { transform: scale(0.97); }

@keyframes bounce {
  0% { transform: translateY(0); }
  100% { transform: translateY(-20rpx); }
}
</style>
