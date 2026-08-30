<template>
  <view class="codex-container">
    <view class="codex-header">
      <view class="codex-title">信使图鉴</view>
      <view class="codex-progress">已解锁 {{ unlocked.length }} / {{ CODEX.length }}</view>
    </view>

    <view v-if="unlocked.length === CODEX.length" class="codex-egg">
      🏆 你已集齐全部信使！每一封慢信，都是一次认真的奔赴。
    </view>

    <view
      v-for="item in CODEX"
      :key="item.id"
      class="codex-card"
      :class="{ locked: !isUnlocked(item.id) }"
    >
      <view class="codex-emoji">{{ isUnlocked(item.id) ? item.icon : '❓' }}</view>
      <view class="codex-body">
        <view class="codex-name-row">
          <text class="codex-name">{{ isUnlocked(item.id) ? item.name : '未知信使' }}</text>
          <text class="codex-tag">{{ isUnlocked(item.id) ? item.tag : '尚未解锁' }}</text>
        </view>

        <template v-if="isUnlocked(item.id)">
          <view class="codex-stats">
            <view class="stat">
              <text class="stat-val">{{ item.speed }}</text>
              <text class="stat-key">km/h</text>
            </view>
            <view class="stat">
              <text class="stat-val" :class="riskClass(item.risk)">{{ item.risk }}</text>
              <text class="stat-key">失联率</text>
            </view>
            <view class="stat">
              <text class="stat-val risk-label">{{ item.riskLabel }}</text>
              <text class="stat-key">特性</text>
            </view>
          </view>
          <view class="codex-story">{{ item.story }}</view>
          <view v-if="item.lostText" class="codex-lost">💔 {{ item.lostText }}</view>
        </template>

        <view v-else class="codex-lock-tip">
          寄出一封「{{ item.name }}」信即可解锁它的故事
        </view>
      </view>
    </view>

    <view class="codex-foot">慢信不语，信使有灵</view>
  </view>
</template>

<script setup>
import { ref, onShow } from 'vue';
import { onShow as uniOnShow } from '@dcloudio/uni-app';
import { CODEX, getUnlocked } from '@/utils/codex.js';

const unlocked = ref([]);

const refresh = () => { unlocked.value = getUnlocked(); };
uniOnShow(refresh);
refresh();

const isUnlocked = (id) => unlocked.value.includes(id);

const riskClass = (risk) => {
  if (risk === '0%') return 'safe';
  if (risk === '2%') return 'high';
  return 'mid';
};
</script>

<style scoped>
.codex-container { min-height: 100vh; background: #f0f4f8; padding: 30rpx; }
.codex-header {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  padding: 20rpx 10rpx 30rpx;
}
.codex-title { font-size: 40rpx; font-weight: bold; color: #2a5298; }
.codex-progress { font-size: 24rpx; color: #888; }

.codex-egg {
  background: linear-gradient(135deg, #3a7bd5 0%, #2a5298 100%);
  color: #fff;
  font-size: 26rpx;
  padding: 24rpx 30rpx;
  border-radius: 16rpx;
  margin-bottom: 24rpx;
  box-shadow: 0 6rpx 18rpx rgba(42, 82, 152, 0.25);
}

.codex-card {
  background: #fff;
  border-radius: 20rpx;
  padding: 30rpx;
  margin-bottom: 24rpx;
  display: flex;
  align-items: flex-start;
  box-shadow: 0 4rpx 12rpx rgba(0, 0, 0, 0.05);
  transition: all 0.2s;
}
.codex-card.locked { opacity: 0.7; filter: grayscale(0.6); }
.codex-emoji { font-size: 80rpx; margin-right: 24rpx; line-height: 1; }
.codex-body { flex: 1; min-width: 0; }
.codex-name-row { display: flex; align-items: center; gap: 14rpx; margin-bottom: 18rpx; flex-wrap: wrap; }
.codex-name { font-size: 32rpx; font-weight: bold; color: #333; }
.codex-tag {
  font-size: 20rpx;
  color: #3a7bd5;
  background: #eef5fd;
  padding: 4rpx 14rpx;
  border-radius: 20rpx;
}
.codex-stats { display: flex; gap: 14rpx; margin-bottom: 18rpx; }
.stat {
  flex: 1;
  background: #f7f9fc;
  border-radius: 12rpx;
  padding: 14rpx 8rpx;
  text-align: center;
}
.stat-val { display: block; font-size: 30rpx; font-weight: bold; color: #2a5298; }
.stat-val.safe { color: #43a047; }
.stat-val.mid { color: #f0a850; }
.stat-val.high { color: #ff6b6b; }
.stat-val.risk-label { font-size: 22rpx; }
.stat-key { display: block; font-size: 20rpx; color: #999; margin-top: 4rpx; }
.codex-story { font-size: 26rpx; color: #555; line-height: 1.6; }
.codex-lost {
  font-size: 24rpx;
  color: #c0392b;
  background: #fdeeed;
  padding: 16rpx 20rpx;
  border-radius: 12rpx;
  margin-top: 16rpx;
  line-height: 1.5;
}
.codex-lock-tip { font-size: 24rpx; color: #aaa; }
.codex-foot { text-align: center; font-size: 22rpx; color: #bbb; margin-top: 30rpx; }
</style>
