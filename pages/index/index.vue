<template>
  <view class="app-container">
    <!-- 顶部魔法夜空背景与漂浮云层动画 -->
    <view class="sky-header">
      <view class="cloud cloud-1"></view>
      <view class="cloud cloud-2"></view>

      <view class="codex-entrance" @click="goToCodex">
        <text class="entrance-icon">📖</text>
        <text class="entrance-text">图鉴</text>
      </view>

      <view class="mailbox-entrance" @click="goToMailbox">
        <text class="entrance-icon">📬</text>
        <text class="entrance-text">信箱</text>
      </view>

      <view class="title">已读在飞</view>
      <view class="subtitle">给时间一点距离，给思念一点回音</view>
    </view>

    <!-- 动物信使卡片横向轮播 -->
    <view class="section-title">选择你的护送信使</view>
    <swiper class="carrier-swiper" :current="currentCarrierIdx" @change="onSwiperChange" previous-margin="60rpx" next-margin="60rpx" circular>
      <swiper-item v-for="(item, idx) in carriers" :key="item.id">
        <view class="carrier-card" :class="{ 'active-card': currentCarrierIdx === idx }">
          <view class="carrier-avatar-box">
            <view class="carrier-emoji flying-anim">{{ item.icon }}</view>
          </view>
          <view class="carrier-name">{{ item.name }}</view>
          <view class="carrier-speed">基准时速：<text class="speed-val">{{ item.speed }} km/h</text></view>
          <view class="carrier-desc">{{ item.desc }}</view>
        </view>
      </swiper-item>
    </swiper>

    <!-- 出发地 / 目的地 -->
    <view class="section-title">规划飞行路线</view>
    <view class="route-card">
      <view class="route-row" @click="chooseStart">
        <view class="route-dot start-dot"></view>
        <view class="route-main">
          <text class="route-label">从</text>
          <text class="route-value" :class="{ 'route-empty': !startPoint.name }">
            {{ startPoint.name || '定位我的位置' }}
          </text>
        </view>
        <text class="route-arrow">›</text>
      </view>

      <view class="route-line"></view>

      <view class="route-row" @click="chooseEnd">
        <view class="route-dot end-dot"></view>
        <view class="route-main">
          <text class="route-label">寄往</text>
          <text class="route-value" :class="{ 'route-empty': !endPoint.name }">
            {{ endPoint.name || '选择投递目的地' }}
          </text>
        </view>
        <text class="route-arrow">›</text>
      </view>

      <view v-if="endPoint.address" class="route-address">{{ endPoint.address }}</view>
    </view>

    <!-- 信件输入与拟真信纸 -->
    <view class="letter-wrapper">
      <view class="letter-paper">
        <textarea
          class="letter-input"
          v-model="letterContent"
          placeholder="写下你想说的话...（此信件将通过物理时间慢慢送达）"
          maxlength="200"
        />
        <view class="word-count">{{ letterContent.length }}/200</view>
      </view>

      <view v-if="fromShare" class="share-hint">📨 正在给 #{{ targetMailboxId }} 寄信</view>
      <view class="target-mailbox-input">
        <text class="target-label">寄给谁：</text>
        <input
          type="text"
          v-model="targetMailboxId"
          @input="fromShare = false"
          placeholder="对方6位信箱号(在邮箱页查看)"
          placeholder-class="target-placeholder"
          maxlength="6"
        />
      </view>
    </view>

    <!-- 距离与时间动态面板 -->
    <view class="dispatch-dashboard">
      <view class="data-row">
        <view class="data-item">
          <text class="label">测算直线距离</text>
          <text class="val">{{ distance > 0 ? distance + ' km' : '--' }}</text>
        </view>
        <view class="data-divider"></view>
        <view class="data-item">
          <text class="label">预计耗时</text>
          <text class="val highlight">{{ distance > 0 ? durationText : '--' }}</text>
        </view>
      </view>

      <view v-if="distance > 0" class="arrival-tip">
        预计在 <text class="arrival-time">{{ arrivalText }}</text> 抵达
      </view>

      <button class="fly-btn" :class="{ 'fly-btn-disabled': !canFly }" :loading="isSending" @click="handleFly">
        {{ isSending ? '信使启程中...' : flyBtnText }}
      </button>
    </view>

    <!-- 地点选择弹层 -->
    <view v-if="showPicker" class="picker-mask" @click="closePicker">
      <view class="picker-panel" @click.stop>
        <view class="picker-header">
          <text class="picker-title">{{ pickerMode === 'start' ? '选择出发地' : '选择投递目的地' }}</text>
          <text class="picker-close" @click="closePicker">✕</text>
        </view>

        <input
          class="picker-search"
          v-model="cityKeyword"
          placeholder="搜索城市，如 杭州 / hangzhou"
          placeholder-class="picker-search-ph"
        />

        <scroll-view scroll-y class="picker-body">
          <view v-if="filteredCities.length > 0" class="city-grid">
            <view
              class="city-chip"
              :class="{ 'city-chip-on': isActiveCity(c) }"
              v-for="c in filteredCities"
              :key="c.name"
              @click="pickCity(c)"
            >{{ c.name }}</view>
          </view>
          <view v-else class="picker-empty">没有找到这座城市，试试地图选点</view>
        </scroll-view>

        <button class="picker-map-btn" @click="pickOnMap">在地图上精确选点</button>
      </view>
    </view>
  </view>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue';
import { onLoad } from '@dcloudio/uni-app';
import {
  calculateDistance,
  calculateDuration,
  formatDuration,
  formatArrivalTime
} from '@/utils/location.js';
import { searchCities } from '@/utils/cities.js';
import { unlockCarrier } from '@/utils/codex.js';

const STORAGE_END = 'last_end_point';

// 微信订阅消息模板（须与后端 server/config.php 中的 TPL_SEND / TPL_DELIVER 保持一致）
const TPL_SEND    = 'mBbIGRyJVIQm0swauw5ZiL6LBM0VDGumBren6pL0Q88'; // 回信信件已寄出提醒（寄出确认）
const TPL_DELIVER = 'MPdAqjWLjmiISdsdVw508K2e_83I3TIGmSfiqc8QcGA'; // 信件已读提醒（送达通知）

const carriers = [
  { id: 'pigeon', name: '信鸽', speed: 80, icon: '🕊️', desc: '稳健的信使，风雨无阻' },
  { id: 'falcon', name: '游隼', speed: 300, icon: '🦅', desc: '俯冲破风，最快速度送达' },
  { id: 'turtle', name: '乌龟', speed: 5, icon: '🐢', desc: '慢条斯理，适合极致的等待' },
  { id: 'owl', name: '猫头鹰', speed: 65, icon: '🦉', desc: '夜行使者，在寂静中穿梭' }
];

const currentCarrierIdx = ref(0);
const letterContent = ref('');
const targetMailboxId = ref('');
const fromShare = ref(false);   // 由好友分享链接带 to= 进入时为真
const isSending = ref(false);
const distance = ref(0);
const duration = ref(0);

const startPoint = reactive({ name: '', lat: 0, lng: 0 });
const endPoint = reactive({ name: '', lat: 0, lng: 0, address: '' });

const showPicker = ref(false);
const pickerMode = ref('end');
const cityKeyword = ref('');

const goToMailbox = () => {
  uni.navigateTo({ url: '/pages/mailbox/mailbox' });
};

const goToCodex = () => {
  uni.navigateTo({ url: '/pages/codex/codex' });
};

const filteredCities = computed(() => searchCities(cityKeyword.value));
const durationText = computed(() => formatDuration(duration.value));
const arrivalText = computed(() => formatArrivalTime(Date.now(), duration.value));

const hasStart = computed(() => startPoint.lat !== 0 && startPoint.lng !== 0);
const hasEnd = computed(() => endPoint.lat !== 0 && endPoint.lng !== 0);

const canFly = computed(() => hasStart.value && hasEnd.value && distance.value > 0);

const flyBtnText = computed(() => {
  if (!hasStart.value) return '📍 定位我的位置';
  if (!hasEnd.value) return '🧭 选择寄往何处';
  return '✨ 放飞信使启程';
});

const isActiveCity = (c) => {
  const p = pickerMode.value === 'start' ? startPoint : endPoint;
  return p.name === c.name;
};

// 起点与终点都齐全时重新测算
const recalc = () => {
  if (!hasStart.value || !hasEnd.value) {
    distance.value = 0;
    duration.value = 0;
    return;
  }
  distance.value = calculateDistance(startPoint.lat, startPoint.lng, endPoint.lat, endPoint.lng);
  duration.value = calculateDuration(distance.value, carriers[currentCarrierIdx.value].speed);
};

const onSwiperChange = (e) => {
  currentCarrierIdx.value = e.detail.current;
  recalc();
};

// ---------- 定位 ----------
const locateMe = () => {
  uni.showLoading({ title: '定位中...', mask: true });
  uni.getFuzzyLocation({
    type: 'gcj02',
    success: (res) => {
      uni.hideLoading();
      startPoint.lat = res.latitude;
      startPoint.lng = res.longitude;
      startPoint.name = '我的位置';
      recalc();
      uni.showToast({ title: '已定位到你的大致位置', icon: 'none' });
    },
    fail: (err) => {
      uni.hideLoading();
      console.error('获取定位失败:', err);
      uni.showModal({
        title: '无法获取位置',
        content: '测算飞行距离需要位置权限，也可以直接手动选择出发城市',
        confirmText: '手动选择',
        cancelText: '再试一次',
        success: (r) => {
          if (r.confirm) openPicker('start');
          else if (r.cancel) locateMe();
        }
      });
    }
  });
};

const chooseStart = () => {
  uni.showActionSheet({
    itemList: ['重新定位我的位置', '手动选择出发城市'],
    success: (res) => {
      if (res.tapIndex === 0) locateMe();
      else openPicker('start');
    },
    fail: () => {}
  });
};

const chooseEnd = () => openPicker('end');

// ---------- 地点选择弹层 ----------
const openPicker = (mode) => {
  pickerMode.value = mode;
  cityKeyword.value = '';
  showPicker.value = true;
};

const closePicker = () => {
  showPicker.value = false;
};

const pickCity = (city) => {
  if (pickerMode.value === 'start') {
    startPoint.name = city.name;
    startPoint.lat = city.lat;
    startPoint.lng = city.lng;
  } else {
    endPoint.name = city.name;
    endPoint.lat = city.lat;
    endPoint.lng = city.lng;
    endPoint.address = '';
    uni.setStorageSync(STORAGE_END, { name: city.name, lat: city.lat, lng: city.lng, address: '' });
  }
  closePicker();
  recalc();
};

const pickOnMap = () => {
  uni.chooseLocation({
    success: (res) => {
      if (!res.latitude || !res.longitude) return;
      const name = res.name || res.address || '地图选点';
      if (pickerMode.value === 'start') {
        startPoint.name = name;
        startPoint.lat = res.latitude;
        startPoint.lng = res.longitude;
      } else {
        endPoint.name = name;
        endPoint.lat = res.latitude;
        endPoint.lng = res.longitude;
        endPoint.address = res.address || '';
        uni.setStorageSync(STORAGE_END, {
          name,
          lat: res.latitude,
          lng: res.longitude,
          address: res.address || ''
        });
      }
      closePicker();
      recalc();
    },
    fail: (err) => {
      console.error('地图选点失败:', err);
    }
  });
};

// ---------- 放飞 ----------
const handleFly = () => {
  if (!hasStart.value) {
    locateMe();
    return;
  }
  if (!hasEnd.value) {
    openPicker('end');
    return;
  }
  if (!letterContent.value.trim()) {
    uni.showToast({ title: '请写下信件内容', icon: 'none' });
    return;
  }

  isSending.value = true;
  const userOpenid = uni.getStorageSync('user_openid') || 'anonymous';
  const carrier = carriers[currentCarrierIdx.value];

  // 真正的发信请求（包一层，便于在用户点击手势内先拉订阅授权）
  const proceedSend = () => {
    uni.request({
      url: 'https://ydzf.fbswlkj.com/api_send.php',
      method: 'POST',
      data: {
        sender_openid: userOpenid,
        receiver_mailbox: (targetMailboxId.value || '').trim().toUpperCase(),
        sender: '旅行者',
        content: letterContent.value,
        carrier_type: carrier.id,
        speed_kmh: carrier.speed,
        distance_km: distance.value,
        start_point: { name: startPoint.name, lat: startPoint.lat, lng: startPoint.lng },
        end_point:   { name: endPoint.name,   lat: endPoint.lat,   lng: endPoint.lng }
      },
      success: (res) => {
        if (res.data && (res.data.code === 200 || res.data.code === '200')) {
          uni.showToast({ title: '信使已乘风启程！', icon: 'success', mask: true });
          unlockCarrier(carrier.id); // 解锁对应信使图鉴

          const msgId = res.data.data ? res.data.data.msg_id : '';
          const totalSeconds = Math.floor(duration.value * 3600);

          setTimeout(() => {
            uni.navigateTo({
              url: '/pages/status/status'
                + '?id=' + msgId
                + '&seconds=' + totalSeconds
                + '&icon=' + encodeURIComponent(carrier.icon)
                + '&sname=' + encodeURIComponent(startPoint.name || '起点')
                + '&slat=' + startPoint.lat + '&slng=' + startPoint.lng
                + '&ename=' + encodeURIComponent(endPoint.name || '目的地')
                + '&elat=' + endPoint.lat + '&elng=' + endPoint.lng
                + '&mode=sender'   // 标记为寄件人，可复活
            });
          }, 1000);
        } else {
          uni.showToast({ title: '发信失败，请稍后重试', icon: 'none' });
        }
      },
      fail: (err) => {
        console.error('请求接口失败:', err);
        uni.showToast({ title: '网络连接异常，无法放飞', icon: 'none' });
      },
      complete: () => {
        isSending.value = false;
      }
    });
  };

  // 拉订阅授权（必须发生在用户点击手势内）；无论用户允许与否都继续发信
  if (typeof wx !== 'undefined' && typeof wx.requestSubscribeMessage === 'function') {
    wx.requestSubscribeMessage({
      tmplIds: [TPL_SEND, TPL_DELIVER],
      complete: () => proceedSend()
    });
  } else {
    proceedSend();
  }
};

// ---------- 初始化 ----------
onLoad((options) => {
  if (!options) return;
  // 分享链接带 to= ；小程序码扫码进入时参数在 scene（已 encodeURIComponent）
  const to = options.to || (options.scene ? decodeURIComponent(options.scene) : '');
  if (to) {
    targetMailboxId.value = String(to).toUpperCase().slice(0, 6);
    fromShare.value = true;
    uni.showToast({ title: `正在给 #${targetMailboxId.value} 寄信`, icon: 'none', duration: 1500 });
  }
});

onMounted(() => {
  const saved = uni.getStorageSync(STORAGE_END);
  if (saved && saved.lat) {
    endPoint.name = saved.name;
    endPoint.lat = saved.lat;
    endPoint.lng = saved.lng;
    endPoint.address = saved.address || '';
  }
  // 已授权则静默定位，未授权就等用户点击，避免首次启动立刻弹权限框
  uni.getSetting({
    success: (res) => {
      if (res.authSetting['scope.userFuzzyLocation']) locateMe();
    }
  });
});
</script>

<style scoped>
.app-container {
  min-height: 100vh;
  background: #f0f4f8;
  padding-bottom: 50rpx;
}

/* 顶部星空与云朵动效 */
.sky-header {
  position: relative;
  background: linear-gradient(180deg, #1e3c72 0%, #2a5298 100%);
  padding: 80rpx 40rpx 60rpx;
  color: #fff;
  text-align: center;
  overflow: hidden;
}

.mailbox-entrance {
  position: absolute;
  top: 40rpx;
  right: 40rpx;
  background: rgba(255, 255, 255, 0.2);
  padding: 12rpx 24rpx;
  border-radius: 40rpx;
  display: flex;
  align-items: center;
  backdrop-filter: blur(8px);
  border: 1px solid rgba(255, 255, 255, 0.3);
  z-index: 10;
  transition: all 0.2s;
}
.mailbox-entrance:active { background: rgba(255, 255, 255, 0.3); transform: scale(0.95); }
.codex-entrance {
  position: absolute;
  top: 40rpx;
  left: 40rpx;
  background: rgba(255, 255, 255, 0.2);
  padding: 12rpx 24rpx;
  border-radius: 40rpx;
  display: flex;
  align-items: center;
  backdrop-filter: blur(8px);
  border: 1px solid rgba(255, 255, 255, 0.3);
  z-index: 10;
  transition: all 0.2s;
}
.codex-entrance:active { background: rgba(255, 255, 255, 0.3); transform: scale(0.95); }
.entrance-icon { font-size: 28rpx; margin-right: 8rpx; }
.entrance-text { font-size: 26rpx; font-weight: bold; color: #fff; letter-spacing: 2rpx; }

.title { font-size: 44rpx; font-weight: bold; letter-spacing: 4rpx; margin-bottom: 10rpx; }
.subtitle { font-size: 24rpx; opacity: 0.8; }

.cloud {
  position: absolute;
  background: rgba(255, 255, 255, 0.15);
  border-radius: 50%;
  filter: blur(8px);
}
.cloud-1 { width: 200rpx; height: 100rpx; top: 20rpx; left: -50rpx; animation: floatCloud 12s infinite linear; }
.cloud-2 { width: 300rpx; height: 120rpx; bottom: -20rpx; right: -80rpx; animation: floatCloud 18s infinite linear reverse; }

@keyframes floatCloud {
  0% { transform: translateX(0); }
  50% { transform: translateX(50rpx); }
  100% { transform: translateX(0); }
}

/* 轮播选择 */
.section-title { font-size: 28rpx; color: #2c3e50; margin: 40rpx 40rpx 20rpx; font-weight: 600; display: flex; align-items: center; }
.section-title::before { content: ''; width: 8rpx; height: 30rpx; background: linear-gradient(180deg, #3a7bd5, #2a5298); border-radius: 4rpx; margin-right: 16rpx; }
.carrier-swiper { height: 360rpx; }
.carrier-card {
  background: #fff;
  border-radius: 24rpx;
  margin: 10rpx 20rpx;
  padding: 30rpx;
  text-align: center;
  box-shadow: 0 8rpx 24rpx rgba(0, 0, 0, 0.05);
  transform: scale(0.92);
  transition: all 0.3s ease;
  opacity: 0.7;
}
.active-card {
  transform: scale(1);
  opacity: 1;
  border: 2rpx solid #3a7bd5;
  box-shadow: 0 12rpx 32rpx rgba(58, 123, 213, 0.15);
}
.carrier-emoji { font-size: 80rpx; display: inline-block; }
.flying-anim { animation: flying 2s ease-in-out infinite alternate; }

@keyframes flying {
  0% { transform: translateY(0); }
  100% { transform: translateY(-16rpx); }
}

.carrier-name { font-size: 32rpx; font-weight: bold; color: #2c3e50; margin-top: 10rpx; }
.carrier-speed { font-size: 24rpx; color: #888; margin: 6rpx 0; }
.speed-val { color: #3a7bd5; font-weight: bold; }
.carrier-desc { font-size: 22rpx; color: #aaa; }

/* 路线卡片 */
.route-card {
  margin: 0 40rpx;
  background: #fff;
  border-radius: 24rpx;
  padding: 10rpx 30rpx;
  box-shadow: 0 8rpx 24rpx rgba(0, 0, 0, 0.05);
}
.route-row {
  display: flex;
  align-items: center;
  padding: 28rpx 0;
}
.route-row:active { opacity: 0.6; }
.route-dot { width: 16rpx; height: 16rpx; border-radius: 50%; margin-right: 20rpx; flex-shrink: 0; }
.start-dot { background: #3a7bd5; }
.end-dot { background: #ff6b6b; }
.route-main { flex: 1; display: flex; align-items: center; }
.route-label { font-size: 24rpx; color: #999; margin-right: 16rpx; width: 60rpx; }
.route-value { font-size: 30rpx; color: #2c3e50; font-weight: 500; }
.route-empty { color: #bbb; font-weight: 400; }
.route-arrow { font-size: 36rpx; color: #ccc; margin-left: 10rpx; }
.route-line {
  margin-left: 8rpx;
  width: 2rpx;
  height: 28rpx;
  background: repeating-linear-gradient(180deg, #dfe6ec 0, #dfe6ec 6rpx, transparent 6rpx, transparent 12rpx);
}
.route-address {
  font-size: 22rpx;
  color: #aaa;
  padding: 0 0 24rpx 36rpx;
  line-height: 1.5;
}

/* 信纸区域 */
.letter-wrapper { padding: 0 40rpx; margin-top: 30rpx; }
.letter-paper {
  background: #fff;
  border-radius: 24rpx;
  padding: 30rpx;
  box-shadow: 0 8rpx 24rpx rgba(0, 0, 0, 0.05);
  border-left: 8rpx solid #3a7bd5;
}
.letter-input { width: 100%; height: 160rpx; font-size: 28rpx; color: #333; line-height: 1.6; }
.word-count { text-align: right; font-size: 22rpx; color: #bbb; }

.target-mailbox-input {
  margin-top: 20rpx;
  background: #fff;
  border-radius: 16rpx;
  padding: 20rpx 30rpx;
  display: flex;
  align-items: center;
  box-shadow: 0 4rpx 12rpx rgba(0, 0, 0, 0.02);
}
.target-label { font-size: 28rpx; color: #333; font-weight: bold; margin-right: 20rpx; white-space: nowrap; }
.target-mailbox-input input { flex: 1; font-size: 28rpx; color: #333; }
.target-placeholder { color: #ccc; font-size: 26rpx; }

.share-hint {
  margin-top: 20rpx;
  background: #fff7e6;
  color: #b9770e;
  border: 2rpx solid #ffe0a3;
  border-radius: 16rpx;
  padding: 16rpx 24rpx;
  font-size: 26rpx;
  font-weight: 500;
  text-align: center;
}

/* 底部面板与按钮 */
.dispatch-dashboard { padding: 40rpx; }
.data-row {
  display: flex;
  background: #fff;
  border-radius: 20rpx;
  padding: 24rpx 0;
  margin-bottom: 20rpx;
}
.data-item { flex: 1; text-align: center; }
.data-divider { width: 2rpx; background: #eee; }
.label { display: block; font-size: 22rpx; color: #999; margin-bottom: 8rpx; }
.val { font-size: 32rpx; font-weight: bold; color: #333; }
.highlight { color: #ff6b6b; }

.arrival-tip {
  text-align: center;
  font-size: 24rpx;
  color: #888;
  margin-bottom: 30rpx;
}
.arrival-time { color: #3a7bd5; font-weight: bold; }

.fly-btn {
  background: linear-gradient(135deg, #3a7bd5 0%, #2a5298 100%);
  color: #fff;
  border-radius: 50rpx;
  font-size: 32rpx;
  font-weight: bold;
  height: 96rpx;
  line-height: 96rpx;
  box-shadow: 0 10rpx 25rpx rgba(58, 123, 213, 0.3);
}
.fly-btn-disabled {
  background: linear-gradient(135deg, #9db8d8 0%, #8a9aa8 100%);
  box-shadow: 0 10rpx 25rpx rgba(140, 160, 180, 0.2);
}

/* 地点选择弹层 */
.picker-mask {
  position: fixed;
  left: 0;
  top: 0;
  right: 0;
  bottom: 0;
  background: rgba(0, 0, 0, 0.45);
  z-index: 100;
  display: flex;
  align-items: flex-end;
}
.picker-panel {
  width: 100%;
  background: #fff;
  border-radius: 32rpx 32rpx 0 0;
  padding: 30rpx 30rpx 40rpx;
  box-sizing: border-box;
  animation: slideUp 0.25s ease;
}
@keyframes slideUp {
  from { transform: translateY(100%); }
  to { transform: translateY(0); }
}
.picker-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 24rpx;
}
.picker-title { font-size: 32rpx; font-weight: bold; color: #2c3e50; }
.picker-close { font-size: 32rpx; color: #bbb; padding: 0 10rpx; }

.picker-search {
  background: #f4f6f9;
  border-radius: 16rpx;
  padding: 20rpx 24rpx;
  font-size: 28rpx;
  margin-bottom: 20rpx;
}
.picker-search-ph { color: #bbb; font-size: 26rpx; }

.picker-body { max-height: 560rpx; }
.city-grid { display: flex; flex-wrap: wrap; }
.city-chip {
  padding: 16rpx 32rpx;
  background: #f4f6f9;
  border-radius: 40rpx;
  font-size: 28rpx;
  color: #444;
  margin: 0 16rpx 16rpx 0;
}
.city-chip:active { background: #e6eef7; }
.city-chip-on { background: #e6f1fb; color: #185fa5; font-weight: bold; }
.picker-empty { text-align: center; color: #bbb; font-size: 26rpx; padding: 60rpx 0; }

.picker-map-btn {
  margin-top: 20rpx;
  background: #fff;
  color: #3a7bd5;
  border: 2rpx solid #d6e4f7;
  border-radius: 50rpx;
  font-size: 30rpx;
  height: 88rpx;
  line-height: 84rpx;
}
</style>
