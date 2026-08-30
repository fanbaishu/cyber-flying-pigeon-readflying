// 信使图鉴数据（与 index.vue 的 carriers 定义保持一致）
// risk 对应 server/cron.php 的 RATE_TABLE：falcon 2% / pigeon 0.5% / owl 0.8% / turtle 0%
export const CODEX = [
  {
    id: 'pigeon',
    name: '信鸽',
    icon: '🕊️',
    speed: 80,
    risk: '0.5%',
    riskLabel: '稳健可靠',
    tag: '风雨无阻的承诺',
    story: '人类最古老的信使。无论飞多远，它都记得回家的路，也记得把你的思念完好带去。',
    lostText: '它曾在暴风雨里短暂迷失方向，但信鸽从不食言，终究会带着你的字句回来。'
  },
  {
    id: 'falcon',
    name: '游隼',
    icon: '🦅',
    speed: 300,
    risk: '2%',
    riskLabel: '高风险 · 高速度',
    tag: '极速与风险并存',
    story: '天空的猎手，俯冲时速可达三百公里，是四使中最快的一位。快者易折，它也是最可能失联的。',
    lostText: '它俯冲得太猛，一阵乱流把它卷向了未知的天空，从此杳无音讯。'
  },
  {
    id: 'turtle',
    name: '乌龟',
    icon: '🐢',
    speed: 5,
    risk: '0%',
    riskLabel: '必定到达',
    tag: '慢，但一定到达',
    story: '它从不会迷失，只是需要你付出更多的耐心。一封龟递的信，往往要等上数日。',
    lostText: ''
  },
  {
    id: 'owl',
    name: '猫头鹰',
    icon: '🦉',
    speed: 65,
    risk: '0.8%',
    riskLabel: '中等风险',
    tag: '夜色里的低语',
    story: '夜行的诗人，在万籁俱寂时替你传递那些不敢在白天说出口的话。',
    lostText: '它在某个无月的夜里睡着了，错过了迁徙的风向，醒来时已不知身在何方。'
  }
];

// 读取本地已解锁列表
export const getUnlocked = () => {
  try {
    const arr = uni.getStorageSync('unlocked_carriers');
    return Array.isArray(arr) ? arr : [];
  } catch (e) {
    return [];
  }
};

// 解锁某位信使（发信成功后调用）
export const unlockCarrier = (id) => {
  const list = getUnlocked();
  if (!list.includes(id)) {
    list.push(id);
    uni.setStorageSync('unlocked_carriers', list);
  }
  return list;
};
