// 国内主要城市坐标（GCJ-02 / 高德坐标系，与微信 chooseLocation 返回一致）
// 用于目的地快速选择，避免用户每次都打开地图选点
export const CITY_LIST = [
  { name: '北京', pinyin: 'beijing', lat: 39.9042, lng: 116.4074, hot: true },
  { name: '上海', pinyin: 'shanghai', lat: 31.2304, lng: 121.4737, hot: true },
  { name: '广州', pinyin: 'guangzhou', lat: 23.1291, lng: 113.2644, hot: true },
  { name: '深圳', pinyin: 'shenzhen', lat: 22.5431, lng: 114.0579, hot: true },
  { name: '杭州', pinyin: 'hangzhou', lat: 30.2741, lng: 120.1551, hot: true },
  { name: '成都', pinyin: 'chengdu', lat: 30.5728, lng: 104.0668, hot: true },
  { name: '武汉', pinyin: 'wuhan', lat: 30.5928, lng: 114.3055, hot: true },
  { name: '西安', pinyin: 'xian', lat: 34.3416, lng: 108.9398, hot: true },
  { name: '南京', pinyin: 'nanjing', lat: 32.0603, lng: 118.7969, hot: true },
  { name: '重庆', pinyin: 'chongqing', lat: 29.5630, lng: 106.5516, hot: true },
  { name: '苏州', pinyin: 'suzhou', lat: 31.2989, lng: 120.5853, hot: true },
  { name: '长沙', pinyin: 'changsha', lat: 28.2282, lng: 112.9388, hot: true },
  { name: '青岛', pinyin: 'qingdao', lat: 36.0671, lng: 120.3826 },
  { name: '厦门', pinyin: 'xiamen', lat: 24.4798, lng: 118.0894 },
  { name: '天津', pinyin: 'tianjin', lat: 39.3434, lng: 117.3616 },
  { name: '郑州', pinyin: 'zhengzhou', lat: 34.7466, lng: 113.6254 },
  { name: '昆明', pinyin: 'kunming', lat: 25.0389, lng: 102.7183 },
  { name: '大连', pinyin: 'dalian', lat: 38.9140, lng: 121.6147 },
  { name: '哈尔滨', pinyin: 'haerbin', lat: 45.8038, lng: 126.5349 },
  { name: '三亚', pinyin: 'sanya', lat: 18.2528, lng: 109.5119 },
  { name: '沈阳', pinyin: 'shenyang', lat: 41.8057, lng: 123.4315 },
  { name: '济南', pinyin: 'jinan', lat: 36.6512, lng: 117.1201 },
  { name: '福州', pinyin: 'fuzhou', lat: 26.0745, lng: 119.2965 },
  { name: '合肥', pinyin: 'hefei', lat: 31.8206, lng: 117.2272 },
  { name: '南昌', pinyin: 'nanchang', lat: 28.6820, lng: 115.8579 },
  { name: '贵阳', pinyin: 'guiyang', lat: 26.6470, lng: 106.6302 },
  { name: '兰州', pinyin: 'lanzhou', lat: 36.0611, lng: 103.8343 },
  { name: '太原', pinyin: 'taiyuan', lat: 37.8706, lng: 112.5489 },
  { name: '石家庄', pinyin: 'shijiazhuang', lat: 38.0428, lng: 114.5149 },
  { name: '南宁', pinyin: 'nanning', lat: 22.8170, lng: 108.3665 },
  { name: '乌鲁木齐', pinyin: 'wulumuqi', lat: 43.8256, lng: 87.6168 },
  { name: '呼和浩特', pinyin: 'huhehaote', lat: 40.8414, lng: 111.7519 },
  { name: '拉萨', pinyin: 'lasa', lat: 29.6520, lng: 91.1721 },
  { name: '海口', pinyin: 'haikou', lat: 20.0444, lng: 110.1999 },
  { name: '银川', pinyin: 'yinchuan', lat: 38.4872, lng: 106.2309 },
  { name: '西宁', pinyin: 'xining', lat: 36.6171, lng: 101.7782 },
  { name: '中国香港', pinyin: 'xianggang', lat: 22.3193, lng: 114.1694 },
  { name: '中国澳门', pinyin: 'aomen', lat: 22.1987, lng: 113.5439 },
  { name: '中国台北', pinyin: 'taibei', lat: 25.0330, lng: 121.5654 }
];

// 默认展示的热门城市（其余通过搜索或展开获取）
export function getHotCities() {
  return CITY_LIST.filter((c) => c.hot);
}

// 按关键词过滤，支持中文名与拼音前缀
export function searchCities(keyword) {
  const kw = String(keyword || '').trim().toLowerCase();
  if (!kw) return CITY_LIST;
  return CITY_LIST.filter(
    (c) => c.name.indexOf(kw) !== -1 || c.pinyin.indexOf(kw) === 0
  );
}
