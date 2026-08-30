<script>
export default {
  onLaunch: function () {
    console.log('App Launch');
    uni.login({
      provider: 'weixin',
      success: (loginRes) => {
        if (!loginRes.code) return;
        // 把 code 发送给宝塔后台换取 openid + 信箱号
        uni.request({
          url: 'https://ydzf.fbswlkj.com/api_login.php',
          method: 'POST',
          data: { code: loginRes.code },
          success: (res) => {
            if (res.data && res.data.code === 200) {
              const { openid, mailbox_code } = res.data.data;
              console.log('🎉 登录成功:', openid, '信箱号:', mailbox_code);
              uni.setStorageSync('user_openid', openid);
              if (mailbox_code) {
                uni.setStorageSync('user_mailbox_code', mailbox_code);
              }
            } else {
              console.error('获取 OpenID 失败:', res.data);
            }
          },
          fail: (err) => {
            console.error('登录请求失败:', err);
          }
        });
      },
      fail: (err) => {
        console.error('wx.login 失败:', err);
      }
    });
  },
  onShow: function () {
    console.log('App Show')
  },
  onHide: function () {
    console.log('App Hide')
  }
}
</script>

<style>
page {
  background: #f0f4f8;
  font-family: -apple-system, BlinkMacSystemFont, "Helvetica Neue", "PingFang SC", "Microsoft YaHei", sans-serif;
  color: #2c3e50;
}
view, text, input, textarea, button, scroll-view, swiper, swiper-item, map, image {
  box-sizing: border-box;
}
</style>
