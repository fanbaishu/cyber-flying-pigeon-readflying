<template>
  <view class="mailbox-container">
    <!-- 顶部个人信箱卡片 -->
    <view class="profile-card">
      <view class="avatar">💌</view>
      <view class="user-info">
        <view class="nickname">我的信箱</view>
        <view class="mailbox-id-row">
          <text class="mailbox-id-label">信箱号</text>
          <text class="mailbox-id" @click="copyMailboxCode">{{ myMailboxCode || '未分配' }}</text>
          <text class="copy-btn" @click="copyMailboxCode">复制</text>
        </view>
        <view class="share-tip">把这个号告诉朋友，他们就能给你寄信啦</view>
        <view class="poster-entry" @click="openPoster">🎨 生成专属分享海报</view>
      </view>
    </view>

    <!-- 收发切换 Tab -->
    <view class="tabs">
      <view class="tab" :class="{ active: currentTab === 'inbox' }" @click="currentTab = 'inbox'">
        收件箱
        <text v-if="inboxList.length" class="tab-badge">{{ inboxList.length }}</text>
      </view>
      <view class="tab" :class="{ active: currentTab === 'outbox' }" @click="currentTab = 'outbox'">
        发件箱
      </view>
    </view>

    <!-- 列表区域 -->
    <scroll-view scroll-y class="list-container" v-if="!isLoading">

      <!-- ================= 收件箱 ================= -->
      <view v-if="currentTab === 'inbox'">
        <view v-if="inboxList.length === 0" class="empty-state">
          <image class="empty-illu" src="data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjAgMCAyNDAgMjAwIj4KPGNpcmNsZSBjeD0iMTIwIiBjeT0iMTA0IiByPSI4MiIgZmlsbD0iI2VlZjVmZCIvPgo8cmVjdCB4PSI5MiIgeT0iOTYiIHdpZHRoPSI1NiIgaGVpZ2h0PSI2OCIgcng9IjEwIiBmaWxsPSIjZmZmZmZmIiBzdHJva2U9IiMzYTdiZDUiIHN0cm9rZS13aWR0aD0iMyIvPgo8cmVjdCB4PSI4NCIgeT0iODIiIHdpZHRoPSI3MiIgaGVpZ2h0PSIxOCIgcng9IjkiIGZpbGw9IiMzYTdiZDUiLz4KPHJlY3QgeD0iMTEwIiB5PSI5OCIgd2lkdGg9IjIwIiBoZWlnaHQ9IjYiIHJ4PSIzIiBmaWxsPSIjMmE1Mjk4Ii8+CjxwYXRoIGQ9Ik0xNTAgNzggcTE0IC04IDMwIC0xNiIgZmlsbD0ibm9uZSIgc3Ryb2tlPSIjOWNjMmVlIiBzdHJva2Utd2lkdGg9IjMiIHN0cm9rZS1kYXNoYXJyYXk9IjIgNyIgc3Ryb2tlLWxpbmVjYXA9InJvdW5kIi8+CjxnIGZpbGw9IiMzYTdiZDUiPgo8ZWxsaXBzZSBjeD0iMTcwIiBjeT0iNTYiIHJ4PSIxNSIgcnk9IjEwIi8+CjxjaXJjbGUgY3g9IjE4NCIgY3k9IjQ4IiByPSI3Ii8+CjxwYXRoIGQ9Ik0xOTAgNDcgbDkgMiAtOSAzIHoiLz4KPHBhdGggZD0iTTE2MiA1NCBxLTE1IC0yIC0yMyA5IHExNSAtMiAyMyAtMiB6Ii8+CjxwYXRoIGQ9Ik0xNTYgNjAgcS0xMSA1IC0xNyAxMyBxMTEgLTIgMTkgLTkgeiIvPgo8L2c+CjxjaXJjbGUgY3g9IjE4NiIgY3k9IjQ3IiByPSIxLjgiIGZpbGw9IiNmZmZmZmYiLz4KPC9zdmc+" mode="aspectFit"></image>
          <view class="empty-text">还没有人给你写过信呢</view>
          <view class="empty-tip">把顶部信箱号告诉朋友，等一封慢慢飞来的信</view>
        </view>

        <view class="mail-item" v-for="item in inboxList" :key="item.msg_id" @click="goToStatus(item, 'receiver')">
          <view class="mail-icon">{{ carrierIcon(item.carrier_type) }}</view>
          <view class="mail-info">
            <view class="mail-sender">来自 {{ item.sender || '匿名旅人' }} 的信</view>
            <view class="mail-meta">{{ item.dispatch_time_format }} · {{ Math.round(item.distance_km || 0) }} km</view>
          </view>
          <view class="mail-status" :class="statusClass(item.status)">{{ statusLabel(item.status) }}</view>
        </view>
      </view>

      <!-- ================= 发件箱 ================= -->
      <view v-if="currentTab === 'outbox'">
        <view v-if="outboxList.length === 0" class="empty-state">
          <image class="empty-illu" src="data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjAgMCAyNDAgMjAwIj4KPGNpcmNsZSBjeD0iMTIwIiBjeT0iMTA0IiByPSI4MiIgZmlsbD0iI2ZmZjZlYyIvPgo8cmVjdCB4PSI5MiIgeT0iOTIiIHdpZHRoPSI1NiIgaGVpZ2h0PSI2NiIgcng9IjYiIGZpbGw9IiNmZmZmZmYiIHN0cm9rZT0iI2YwYTg1MCIgc3Ryb2tlLXdpZHRoPSIzIi8+CjxsaW5lIHgxPSIxMDQiIHkxPSIxMTAiIHgyPSIxMzYiIHkyPSIxMTAiIHN0cm9rZT0iI2YzYzk4ZSIgc3Ryb2tlLXdpZHRoPSIzIiBzdHJva2UtbGluZWNhcD0icm91bmQiLz4KPGxpbmUgeDE9IjEwNCIgeTE9IjEyNCIgeDI9IjEzMiIgeTI9IjEyNCIgc3Ryb2tlPSIjZjNjOThlIiBzdHJva2Utd2lkdGg9IjMiIHN0cm9rZS1saW5lY2FwPSJyb3VuZCIvPgo8bGluZSB4MT0iMTA0IiB5MT0iMTM4IiB4Mj0iMTIwIiB5Mj0iMTM4IiBzdHJva2U9IiNmM2M5OGUiIHN0cm9rZS13aWR0aD0iMyIgc3Ryb2tlLWxpbmVjYXA9InJvdW5kIi8+CjxwYXRoIGQ9Ik0xNTAgNzggcTE0IC04IDMwIC0xNiIgZmlsbD0ibm9uZSIgc3Ryb2tlPSIjZjVjODlhIiBzdHJva2Utd2lkdGg9IjMiIHN0cm9rZS1kYXNoYXJyYXk9IjIgNyIgc3Ryb2tlLWxpbmVjYXA9InJvdW5kIi8+CjxnIGZpbGw9IiNmMGE4NTAiPgo8ZWxsaXBzZSBjeD0iMTcwIiBjeT0iNTYiIHJ4PSIxNSIgcnk9IjEwIi8+CjxjaXJjbGUgY3g9IjE4NCIgY3k9IjQ4IiByPSI3Ii8+CjxwYXRoIGQ9Ik0xOTAgNDcgbDkgMiAtOSAzIHoiLz4KPHBhdGggZD0iTTE2MiA1NCBxLTE1IC0yIC0yMyA5IHExNSAtMiAyMyAtMiB6Ii8+CjxwYXRoIGQ9Ik0xNTYgNjAgcS0xMSA1IC0xNyAxMyBxMTEgLTIgMTkgLTkgeiIvPgo8L2c+CjxjaXJjbGUgY3g9IjE4NiIgY3k9IjQ3IiByPSIxLjgiIGZpbGw9IiNmZmZmZmYiLz4KPC9zdmc+" mode="aspectFit"></image>
          <view class="empty-text">你还没有寄出过信件哦~</view>
          <view class="empty-tip">挑一只信使，写下第一封慢写信吧</view>
        </view>

        <view class="mail-item" v-for="item in outboxList" :key="item.msg_id" @click="goToStatus(item, 'sender')">
          <view class="mail-icon">{{ carrierIcon(item.carrier_type) }}</view>
          <view class="mail-info">
            <view class="mail-time">寄出时间：{{ item.dispatch_time_format }}</view>
            <view class="mail-meta">
              {{ item.receiver_mailbox ? '收件人 # ' + item.receiver_mailbox : '未指定收件人（分享卡片）' }}
              · {{ Math.round(item.distance_km || 0) }} km
            </view>
          </view>
          <view class="mail-status" :class="statusClass(item.status)">{{ statusLabel(item.status) }}</view>
        </view>
      </view>

    </scroll-view>

    <!-- 加载骨架 -->
    <view v-else class="list-skeleton">
      <view class="skel-card" v-for="i in 3" :key="i">
        <view class="skel-avatar"></view>
        <view class="skel-lines">
          <view class="skel-line w70"></view>
          <view class="skel-line w40"></view>
        </view>
      </view>
    </view>

    <!-- 复制成功轻提示 -->
    <view v-if="copyToastVisible" class="copy-toast">信箱号已复制</view>

    <!-- 分享海报弹层 -->
    <view v-if="showPoster" class="poster-mask" @click.self="closePoster">
      <view class="poster-modal">
        <view class="poster-modal-title">分享你的信箱号</view>
        <view class="poster-canvas-wrap">
          <canvas type="2d" id="posterCanvas" class="poster-canvas"></canvas>
          <view v-if="posterLoading" class="poster-loading">海报生成中…</view>
        </view>
        <view class="poster-actions">
          <button class="poster-btn cancel" @click="closePoster">关闭</button>
          <button class="poster-btn save" :disabled="posterLoading" @click="savePoster">保存到相册</button>
        </view>
        <view class="poster-tip">保存后发到朋友圈 / 微信群，朋友扫码即可给你写信</view>
      </view>
    </view>
  </view>
</template>

<script setup>
import { ref } from 'vue';
import { onLoad, onShow, onShareAppMessage, onPullDownRefresh } from '@dcloudio/uni-app';

const currentTab = ref('inbox');
const outboxList = ref([]);
const inboxList = ref([]);
const myMailboxCode = ref('');
const copyToastVisible = ref(false);
const isLoading = ref(false);

const myOpenid = uni.getStorageSync('user_openid') || '';
myMailboxCode.value = uni.getStorageSync('user_mailbox_code') || '';

const fetchMailbox = () => {
  if (!myOpenid) {
    uni.showToast({ title: '尚未登录', icon: 'none' });
    return;
  }
  isLoading.value = true;
  uni.request({
    url: `https://ydzf.fbswlkj.com/api_mailbox.php?openid=${encodeURIComponent(myOpenid)}`,
    method: 'GET',
    success: (res) => {
      if (res.data && res.data.code === 200) {
        const d = res.data.data || {};
        outboxList.value = d.outbox || [];
        inboxList.value = d.inbox || [];
        if (d.my_mailbox_code) {
          myMailboxCode.value = d.my_mailbox_code;
          uni.setStorageSync('user_mailbox_code', d.my_mailbox_code);
        }
      } else {
        uni.showToast({ title: '加载信箱失败', icon: 'none' });
      }
    },
    fail: () => {
      uni.showToast({ title: '网络异常', icon: 'none' });
    },
    complete: () => {
      isLoading.value = false;
      uni.stopPullDownRefresh();
    }
  });
};

onLoad(fetchMailbox);
onShow(fetchMailbox);

onPullDownRefresh(() => {
  fetchMailbox();
});

const carrierIcon = (t) => ({
  pigeon: '🕊️',
  falcon: '🦅',
  turtle: '🐢',
  owl:    '🦉'
})[t] || '📮';

const statusClass = (s) => {
  if (s === 'DELIVERED') return 'delivered';
  if (s === 'DEAD') return 'dead';
  return 'flying';
};

const statusLabel = (s) => ({
  DELIVERED: '已送达',
  FLYING:    '飞行中',
  DEAD:      '失联'
})[s] || s;

const copyMailboxCode = () => {
  if (!myMailboxCode.value) {
    uni.showToast({ title: '暂未分配信箱号', icon: 'none' });
    return;
  }
  uni.setClipboardData({
    data: myMailboxCode.value,
    success: () => {
      copyToastVisible.value = true;
      setTimeout(() => { copyToastVisible.value = false; }, 1500);
      uni.showToast({ title: '信箱号已复制', icon: 'none', duration: 1200 });
    }
  });
};

// mode: 'sender' 来自发件箱（可复活自己寄出的信）；'receiver' 来自收件箱（仅查看）
const goToStatus = (item, mode) => {
  const sp = item.start_point || {};
  const ep = item.end_point || {};
  const totalSec = item.distance_km && item.speed_kmh ? item.distance_km / item.speed_kmh * 3600 : 0;
  uni.navigateTo({
    url: '/pages/status/status'
      + '?id=' + item.msg_id
      + '&seconds=' + Math.round(totalSec)
      + '&icon=' + encodeURIComponent(carrierIcon(item.carrier_type))
      + '&sname=' + encodeURIComponent(sp.name || '起点')
      + '&slat=' + (sp.lat || 0) + '&slng=' + (sp.lng || 0)
      + '&ename=' + encodeURIComponent(ep.name || '目的地')
      + '&elat=' + (ep.lat || 0) + '&elng=' + (ep.lng || 0)
      + '&dist=' + (item.distance_km || 0)
      + '&mode=' + mode
  });
};

// 顶部转发：把"我的信箱号"分享出去
onShareAppMessage(() => ({
  title: `我的信箱号 #${myMailboxCode.value || 'XXXXXX'}，给我寄封慢写信吧 🕊️`,
  path: `/pages/index/index?to=${myMailboxCode.value || ''}`
}));

/* ===================== 分享海报 ===================== */
const showPoster = ref(false);
const posterLoading = ref(false);
const posterPath = ref('');

const roundRect = (ctx, x, y, w, h, r) => {
  ctx.beginPath();
  ctx.moveTo(x + r, y);
  ctx.arcTo(x + w, y, x + w, y + h, r);
  ctx.arcTo(x + w, y + h, x, y + h, r);
  ctx.arcTo(x, y + h, x, y, r);
  ctx.arcTo(x, y, x + w, y, r);
  ctx.closePath();
};

const fetchQrcode = () => new Promise((resolve) => {
  if (!myMailboxCode.value) return resolve(null);
  uni.request({
    url: 'https://ydzf.fbswlkj.com/api_wxacode.php',
    method: 'POST',
    data: { scene: myMailboxCode.value },
    success: (res) => {
      const d = res.data;
      if (d && d.code === 200 && d.data && d.data.qrcode_base64) resolve(d.data.qrcode_base64);
      else resolve(null);
    },
    fail: () => resolve(null)
  });
});

const drawPoster = () => {
  posterLoading.value = true;
  const query = uni.createSelectorQuery();
  query.select('#posterCanvas').fields({ node: true, size: true }).exec((resArr) => {
    if (!resArr || !resArr[0] || !resArr[0].node) {
      posterLoading.value = false;
      uni.showToast({ title: '画布初始化失败', icon: 'none' });
      return;
    }
    const canvas = resArr[0].node;
    const ctx = canvas.getContext('2d');
    const dpr = (uni.getSystemInfoSync().pixelRatio) || 2;
    const W = 300, H = 440;
    canvas.width = W * dpr;
    canvas.height = H * dpr;
    ctx.scale(dpr, dpr);

    const loadImg = (src) => new Promise((resolve, reject) => {
      const img = canvas.createImage();
      img.onload = () => resolve(img);
      img.onerror = () => reject(new Error('img load fail'));
      img.src = src;
    });

    (async () => {
      let pigeonImg = null;
      try { pigeonImg = await loadImg('/static/pigeon_white.png'); } catch (e) { pigeonImg = null; }

      let qrImg = null;
      const qrBase64 = await fetchQrcode();
      if (qrBase64) {
        try { qrImg = await loadImg(qrBase64); } catch (e) { qrImg = null; }
      }

      // 背景渐变
      const grad = ctx.createLinearGradient(0, 0, 0, H);
      grad.addColorStop(0, '#2a5298');
      grad.addColorStop(1, '#3a7bd5');
      ctx.fillStyle = grad;
      ctx.fillRect(0, 0, W, H);

      // 装饰光斑
      ctx.fillStyle = 'rgba(255,255,255,0.06)';
      ctx.beginPath(); ctx.arc(255, 55, 90, 0, Math.PI * 2); ctx.fill();
      ctx.beginPath(); ctx.arc(35, 405, 65, 0, Math.PI * 2); ctx.fill();

      // 鸽子
      if (pigeonImg) ctx.drawImage(pigeonImg, (W - 100) / 2, 46, 100, 100);

      // 标题
      ctx.textAlign = 'center';
      ctx.fillStyle = '#ffffff';
      ctx.font = 'bold 30px sans-serif';
      ctx.fillText('已读在飞', W / 2, 196);

      // slogan
      ctx.font = '13px sans-serif';
      ctx.fillStyle = 'rgba(255,255,255,0.85)';
      ctx.fillText('对抗已读不回，给重要的人', W / 2, 220);
      ctx.fillText('写一封慢慢飞来的信', W / 2, 238);

      // 信箱号卡片
      roundRect(ctx, 35, 256, W - 70, 80, 14);
      ctx.fillStyle = '#ffffff';
      ctx.fill();
      ctx.fillStyle = '#8a93a6';
      ctx.font = '11px sans-serif';
      ctx.fillText('我的信箱号 · 扫码或输入即可寄信', W / 2, 282);
      ctx.fillStyle = '#2a5298';
      ctx.font = 'bold 30px monospace';
      ctx.fillText('#' + (myMailboxCode.value || 'XXXXXX'), W / 2, 320);

      // 小程序码 或 降级引导
      if (qrImg) {
        roundRect(ctx, (W - 84) / 2, 352, 84, 84, 8);
        ctx.fillStyle = '#fff';
        ctx.fill();
        ctx.drawImage(qrImg, (W - 76) / 2, 356, 76, 76);
        ctx.fillStyle = 'rgba(255,255,255,0.85)';
        ctx.font = '11px sans-serif';
        ctx.fillText('长按识别 · 进入小程序给我写信', W / 2, 456);
      } else {
        ctx.fillStyle = 'rgba(255,255,255,0.92)';
        ctx.font = '13px sans-serif';
        ctx.fillText('微信搜索【已读在飞】小程序', W / 2, 384);
        ctx.fillStyle = 'rgba(255,255,255,0.7)';
        ctx.font = '11px sans-serif';
        ctx.fillText('输入上方信箱号，即刻寄出一封信', W / 2, 406);
      }

      uni.canvasToTempFilePath({
        canvas,
        success: (r) => { posterPath.value = r.tempFilePath; },
        fail: () => { uni.showToast({ title: '导出失败', icon: 'none' }); },
        complete: () => { posterLoading.value = false; }
      });
    })();
  });
};

const openPoster = () => {
  if (!myMailboxCode.value) {
    uni.showToast({ title: '暂未分配信箱号', icon: 'none' });
    return;
  }
  showPoster.value = true;
  posterPath.value = '';
  setTimeout(drawPoster, 120);
};

const closePoster = () => {
  showPoster.value = false;
};

const savePoster = () => {
  if (!posterPath.value) {
    uni.showToast({ title: '海报尚未生成', icon: 'none' });
    return;
  }
  uni.saveImageToPhotosAlbum({
    filePath: posterPath.value,
    success: () => uni.showToast({ title: '已保存到相册', icon: 'success' }),
    fail: (err) => {
      const msg = (err && err.errMsg) || '';
      if (msg.indexOf('auth deny') >= 0 || msg.indexOf('authorize') >= 0) {
        uni.showModal({
          title: '需要相册权限',
          content: '请在设置中允许保存到相册',
          confirmText: '去设置',
          success: (m) => { if (m.confirm) uni.openSetting(); }
        });
      } else {
        uni.showToast({ title: '保存失败', icon: 'none' });
      }
    }
  });
};
</script>

<style scoped>
.mailbox-container { min-height: 100vh; background: #f0f4f8; }
.profile-card {
  background: linear-gradient(135deg, #3a7bd5 0%, #2a5298 100%);
  padding: 60rpx 40rpx;
  display: flex;
  align-items: center;
  color: #fff;
}
.avatar {
  font-size: 80rpx;
  background: rgba(255, 255, 255, 0.2);
  width: 120rpx;
  height: 120rpx;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 50%;
  margin-right: 30rpx;
}
.nickname { font-size: 36rpx; font-weight: bold; margin-bottom: 12rpx; }
.mailbox-id-row { display: flex; align-items: center; gap: 12rpx; margin-bottom: 10rpx; flex-wrap: wrap; }
.mailbox-id-label { font-size: 22rpx; opacity: 0.7; }
.mailbox-id {
  font-size: 36rpx;
  font-weight: bold;
  letter-spacing: 4rpx;
  background: rgba(0, 0, 0, 0.25);
  padding: 6rpx 24rpx;
  border-radius: 12rpx;
  font-family: monospace;
}
.copy-btn {
  font-size: 22rpx;
  background: rgba(255, 255, 255, 0.2);
  padding: 6rpx 18rpx;
  border-radius: 20rpx;
  border: 1rpx solid rgba(255, 255, 255, 0.4);
}
.share-tip { font-size: 22rpx; opacity: 0.75; margin-top: 4rpx; }
.poster-entry {
  display: inline-block;
  margin-top: 18rpx;
  font-size: 22rpx;
  background: rgba(255, 255, 255, 0.2);
  padding: 10rpx 24rpx;
  border-radius: 30rpx;
  border: 1rpx solid rgba(255, 255, 255, 0.4);
}

.tabs { display: flex; background: #fff; padding: 0 40rpx; border-bottom: 1px solid #eee; }
.tab { flex: 1; text-align: center; padding: 30rpx 0; font-size: 30rpx; color: #666; position: relative; }
.tab.active { color: #3a7bd5; font-weight: bold; }
.tab.active::after {
  content: '';
  position: absolute;
  bottom: 0;
  left: 50%;
  transform: translateX(-50%);
  width: 40rpx;
  height: 6rpx;
  background: #3a7bd5;
  border-radius: 6rpx;
}
.tab-badge {
  background: #ff6b6b;
  color: #fff;
  font-size: 20rpx;
  padding: 2rpx 12rpx;
  border-radius: 20rpx;
  margin-left: 8rpx;
  font-weight: normal;
}

.list-container { padding: 30rpx; height: calc(100vh - 320rpx); }
.empty-state { text-align: center; color: #999; font-size: 28rpx; margin-top: 90rpx; display: flex; flex-direction: column; align-items: center; }
.empty-illu { width: 240rpx; height: 200rpx; margin-bottom: 24rpx; }
.empty-text { font-size: 28rpx; color: #555; font-weight: 500; }
.empty-tip { font-size: 24rpx; color: #aaa; margin-top: 12rpx; }

.mail-item {
  background: #fff;
  border-radius: 16rpx;
  padding: 30rpx;
  margin-bottom: 20rpx;
  display: flex;
  align-items: center;
  box-shadow: 0 4rpx 12rpx rgba(0, 0, 0, 0.05);
  transition: all 0.2s;
}
.mail-item:active { transform: scale(0.98); }
.mail-icon { font-size: 60rpx; margin-right: 20rpx; }
.mail-info { flex: 1; min-width: 0; }
.mail-sender { font-size: 28rpx; font-weight: bold; color: #333; margin-bottom: 8rpx; }
.mail-time { font-size: 28rpx; font-weight: bold; color: #333; margin-bottom: 8rpx; }
.mail-meta { font-size: 22rpx; color: #999; }
.mail-status {
  font-size: 22rpx;
  font-weight: bold;
  padding: 6rpx 16rpx;
  border-radius: 30rpx;
  white-space: nowrap;
  margin-left: 10rpx;
}
.mail-status.flying { background: #e3f2fd; color: #1e88e5; }
.mail-status.delivered { background: #e8f5e9; color: #43a047; }
.mail-status.dead { background: #fdecea; color: #e74c3c; }

.list-skeleton { padding: 30rpx; }
.skel-card { background: #fff; border-radius: 16rpx; padding: 30rpx; margin-bottom: 20rpx; display: flex; align-items: center; box-shadow: 0 4rpx 12rpx rgba(0, 0, 0, 0.05); }
.skel-avatar { width: 60rpx; height: 60rpx; border-radius: 50%; background: #eee; margin-right: 20rpx; flex-shrink: 0; }
.skel-lines { flex: 1; }
.skel-line { height: 22rpx; border-radius: 8rpx; background: linear-gradient(90deg, #eee 25%, #f5f5f5 50%, #eee 75%); background-size: 400% 100%; animation: skel 1.4s ease infinite; margin-bottom: 14rpx; }
.skel-line.w70 { width: 70%; }
.skel-line.w40 { width: 40%; }
@keyframes skel { 0% { background-position: 100% 0; } 100% { background-position: -100% 0; } }

.copy-toast {
  position: fixed;
  bottom: 200rpx;
  left: 50%;
  transform: translateX(-50%);
  background: rgba(0, 0, 0, 0.8);
  color: #fff;
  padding: 20rpx 40rpx;
  border-radius: 50rpx;
  font-size: 26rpx;
  z-index: 1000;
}

.poster-mask {
  position: fixed;
  inset: 0;
  background: rgba(0, 0, 0, 0.6);
  z-index: 2000;
  display: flex;
  align-items: center;
  justify-content: center;
}
.poster-modal {
  width: 600rpx;
  background: #fff;
  border-radius: 24rpx;
  padding: 40rpx 30rpx 30rpx;
  display: flex;
  flex-direction: column;
  align-items: center;
}
.poster-modal-title { font-size: 32rpx; font-weight: bold; color: #2a5298; margin-bottom: 24rpx; }
.poster-canvas-wrap {
  position: relative;
  width: 300px;
  height: 440px;
  border-radius: 16rpx;
  overflow: hidden;
  box-shadow: 0 8rpx 24rpx rgba(0, 0, 0, 0.15);
}
.poster-canvas { width: 300px; height: 440px; display: block; }
.poster-loading {
  position: absolute;
  inset: 0;
  display: flex;
  align-items: center;
  justify-content: center;
  background: rgba(42, 82, 152, 0.9);
  color: #fff;
  font-size: 26rpx;
}
.poster-actions { display: flex; gap: 24rpx; margin-top: 30rpx; width: 100%; }
.poster-btn {
  flex: 1;
  font-size: 28rpx;
  border-radius: 40rpx;
  padding: 18rpx 0;
  border: none;
  line-height: 1.4;
}
.poster-btn.cancel { background: #f0f2f5; color: #666; }
.poster-btn.save { background: linear-gradient(135deg, #3a7bd5 0%, #2a5298 100%); color: #fff; }
.poster-btn[disabled] { opacity: 0.5; }
.poster-tip { font-size: 22rpx; color: #999; margin-top: 20rpx; text-align: center; }
</style>
