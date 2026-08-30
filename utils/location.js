export function calculateDistance(lat1, lng1, lat2, lng2) {
  const R = 6371;
  const dLat = (lat2 - lat1) * Math.PI / 180;
  const dLng = (lng2 - lng1) * Math.PI / 180;
  const a =
    Math.sin(dLat/2) * Math.sin(dLat/2) +
    Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) *
    Math.sin(dLng/2) * Math.sin(dLng/2);
  const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
  return Number((R * c).toFixed(2));
}

export function calculateDuration(distanceKm, speedKmh) {
  return Number((distanceKm / speedKmh).toFixed(2));
}

// 把小时数格式化成人能读懂的等待时长
export function formatDuration(hours) {
  if (!hours || hours <= 0) return '--';
  const totalMinutes = Math.round(hours * 60);
  if (totalMinutes < 60) return `${totalMinutes} 分钟`;
  const h = Math.floor(totalMinutes / 60);
  const m = totalMinutes % 60;
  if (h < 24) return m > 0 ? `${h} 小时 ${m} 分` : `${h} 小时`;
  const d = Math.floor(h / 24);
  const rh = h % 24;
  return rh > 0 ? `${d} 天 ${rh} 小时` : `${d} 天`;
}

// 预计到达时刻，制造"它会在那时落地"的仪式感
export function formatArrivalTime(startTimestampMs, hoursLater) {
  const t = new Date(startTimestampMs + hoursLater * 3600 * 1000);
  const pad = (n) => String(n).padStart(2, '0');
  return `${t.getMonth() + 1}月${t.getDate()}日 ${pad(t.getHours())}:${pad(t.getMinutes())}`;
}

// 按飞行进度插值出信使当前所在的经纬度
export function interpolatePosition(start, end, progress) {
  const p = Math.min(Math.max(progress, 0), 1);
  return {
    lat: start.lat + (end.lat - start.lat) * p,
    lng: start.lng + (end.lng - start.lng) * p
  };
}
