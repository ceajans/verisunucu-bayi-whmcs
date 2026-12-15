# Katkı rehberi

Hata bildirimi, öneri ve pull request'ler memnuniyetle karşılanır: [Issues](https://github.com/ceajans/verisunucu-bayi-whmcs/issues) · [Pull requests](https://github.com/ceajans/verisunucu-bayi-whmcs/pulls)

## Hata bildirirken
- Paket ve sürüm (ör. WHMCS Modülü 1.4.0), platform sürümü (WHMCS 8.10, WiseCP 5.0, Laravel 11 …) ve PHP sürümü.
- API yanıtındaki `hata` kodu ve `mesaj` alanı.
- **API anahtarı, webhook imza anahtarı, müşteri adı/e-postası ya da IP'si paylaşmayın.**

## Kod katkısı
1. Depoyu çatallayın (fork) ve konu dalı açın: `duzeltme/whmcs-askidan-cikar`, `ozellik/sdk-yeni-eylem`.
2. Kod PHP 7.2 ile uyumlu kalmalı (WHMCS modülü 7.4, WiseCP 5.0 sınıfı 8.0); Composer bağımlılığı eklemeyin.
3. Kod içi adlar ve açıklamalar Türkçedir; mevcut adlandırmaya uyun.
4. Her PHP dosyası lint'ten geçmeli: `php -l dosya.php`
5. API yanıt alanı değişikliği gerektiren katkılar için önce Issue açın; API tek uçtur ve tüm modüller ona bağlıdır.
6. Pull request açıklamasında neyi, neden değiştirdiğinizi ve nasıl denediğinizi yazın.

Katkılarınız [MIT lisansı](LICENSE) ile yayımlanır.
