# Verisunucu Bayi — WHMCS Modülü

[![Lisans: MIT](https://img.shields.io/badge/lisans-MIT-1d4ed8)](LICENSE)
![Sürüm 1.4.0](https://img.shields.io/badge/s%C3%BCr%C3%BCm-1.4.0-334155)
![Durum: Beta](https://img.shields.io/badge/durum-beta-f59e0b)
![WHMCS 8](https://img.shields.io/badge/WHMCS-8.x-334155)
![PHP 7.4+](https://img.shields.io/badge/PHP-7.4%2B-334155)

**[Verisunucu.net](https://verisunucu.net) ürünlerini kendi WHMCS'inizden, kendi markanızla satın.** Müşteriniz WHMCS'inizde öder;
[oyun sunucusu](https://verisunucu.net/oyun-sunucusu), [lifetime](https://verisunucu.net/lifetime-oyunserver),
[VDS](https://verisunucu.net/vds-satin-al), [fiziksel sunucu](https://verisunucu.net/fiziksel-sunucu-kiralama) ya da
[web hosting](https://verisunucu.net/hosting) hizmeti Verisunucu'da bayi bakiyenizden otomatik açılır. Askıya alma, iptal, cPanel/Plesk girişi,
DiyoVM güç komutları ve canlı sunucu durumu (uptime, CPU, RAM, disk) WHMCS'ten yönetilir.

Geliştirici: **[CEAjans](https://cea.net.tr)** — Çetin Kurt · [Verisunucu Bayi Programı](https://verisunucu.net/bayi-programi) üyeleri için

> **Beta:** Canlı satışa açmadan önce kendi hesabınızda test siparişi verin.

<details>
<summary><b>English</b></summary>

WHMCS server module for [Verisunucu.net](https://verisunucu.net) resellers. Provisions game servers, lifetime servers, VDS, dedicated servers
and cPanel/Plesk hosting from your reseller balance; supports suspend/unsuspend, cancellation, single sign-on, DiyoVM power actions, live
server status in the client area and configurable options. Developed by [CEAjans](https://cea.net.tr). MIT licensed.
</details>

**Hızlı kurulum:** `modules/servers/verisunucubayi/verisunucubayi.php` dosyasını WHMCS kökünüzde aynı yola kopyalayın, ardından aşağıdaki adımları izleyin.

## Gereksinimler
- WHMCS 8.x, PHP 7.4+ ve `curl` eklentisi
- Aktif bayilik, bakiye ve API anahtarı (Bayi Paneli > API & Erişim)

## Kurulum
1. [Son sürümün](https://github.com/ceajans/verisunucu-bayi-whmcs/releases) zip dosyasını WHMCS kökünüze açın; `modules/servers/verisunucubayi/` içine
   `verisunucubayi.php` ve `hooks.php` gelir.
2. Bayi Paneli > API & Erişim'de anahtar oluşturun; IP izin listesine WHMCS sunucunuzun IP'sini ekleyin.
3. Sistem Ayarları > Sunucular > **Yeni Sunucu**: modül **Verisunucu Bayi**, ana makine `musteri.verisunucu.net`,
   **Şifre** alanına API anahtarınız. "Bağlantıyı Test Et" bakiyenizi denetler.
4. Ürün > **Modül Ayarları**: Verisunucu ürün numarası (pid) ve ödeme dönemi ("Müşterinin dönemi" WHMCS dönemini kullanır).
5. Kendi hesabınızda test siparişi verin; hizmet Bayi Paneli > Hizmetler'de görünmeli.

## Güncelleme
Yeni sürüm çıkınca hizmet sekmesinde ve Modül Ayarları'nda **Güncelleme geldi** uyarısı görünür. Zip'i WHMCS kökünüze açıp dosyaların üzerine
yazın; ayarlarınız ve hizmetleriniz değişmez. 1.3'ten yükseltiyorsanız bir ürünün **Modül Ayarları**'nı bir kez kaydedin (WHMCS `hooks.php`'yi o zaman tanır).

## Kurulum süresi ve hoş geldin e-postası
Sipariş Verisunucu'da onay bekleyebilir ya da (fiziksel sunucuda) elle kurulabilir. Bu sürede hizmet sekmesinde durum görünür ve müşterinize boş bilgili
hoş geldin e-postası gitmez. Kurulum bitince WHMCS cron'u IP ve kullanıcı adını yazar, e-posta o an gider. Sipariş onaylanmazsa tutar bayi bakiyenize iade
edilir, size bildirim gelir ve **Oluştur** yeniden denenebilir.

## Yapılandırma seçenekleri (işletim sistemi, ek IP …)
Seçenek ve alt seçenek numaraları API `secenekler` eyleminde ya da Bayi Paneli > Sipariş Ver'de görünür.

**Sabit:** Modül Ayarları > "Sabit seçenekler (JSON)" alanına yazın, ör. `{"30":301}` (her siparişte Ubuntu).

**Müşteri seçsin:** WHMCS'te kendi yapılandırma seçeneğinizi oluşturun ve adlandırın:

| WHMCS'teki ad | Örnek | Gönderilen |
|---|---|---|
| Seçenek adı | `vs30\|İşletim Sistemi` | seçenek 30 |
| Alt seçenek adı (açılır/radyo) | `vs301\|Ubuntu 24.04`, `vs304\|Windows Server 2022` | seçim 301 / 304 |
| Adet seçeneği | `vs31\|Ek IPv4` | girilen adet |
| Evet/hayır seçeneği | `vs41\|Yedekleme` | 0 ya da 1 |

`|` sonrasını WHMCS müşteriye gösterir; `vs<id>` kısmı yalnız modül içindir. Müşterinin seçimi sabit JSON'un üzerine yazılır.
Fiyatları kendi kârınıza göre WHMCS'te belirleyin; Verisunucu tarafında bayi fiyatı bakiyenizden düşülür.

## Ne yapar

| WHMCS işlemi | Verisunucu'da |
|---|---|
| Oluştur | Bakiyeden sipariş (seçeneklerle); WHMCS hizmet no `istek_no` olur, yeniden denemede ikinci sipariş açılmaz |
| Askıya al / Askıdan çıkar | Hizmet askıya alınır; yalnız sizin askıya aldığınız hizmet açılır |
| Sonlandır | Dönem sonunda iptal talebi |
| Kontrol paneline giriş | cPanel/Plesk tek kullanımlık giriş |
| Özel düğmeler | Bilgileri eşitle (IP, kullanıcı adı), Başlat, Durdur, Yeniden başlat (DiyoVM) |
| Müşteri alanı | Durum, IP, ek IP'ler, kullanıcı adı; DiyoVM'de güç, uptime, CPU/RAM/disk; oyun ve lifetime paneli bağlantısı; fiziksel sunucuda kurulum bilgisi |
| Yönetim hizmet sekmesi | Verisunucu hizmet no, ürün hattı ve canlı durum |

## Sorun giderme
- **"Anahtar geçersiz"**: Sunucu kaydındaki Şifre alanını kontrol edin; anahtar Bayi Paneli'nde iptal edilmiş olabilir.
- **"İstek IP'si izin listesinde değil"**: WHMCS sunucunuzun çıkış IP'sini API & Erişim'de izin listesine ekleyin.
- **"Bakiye yetersiz"**: Bayi Paneli > Bakiye Yükle. Sipariş oluşmaz, WHMCS modül kuyruğunda yeniden deneyebilirsiniz.
- **Hizmet "Kuruluyor" kalıyor**: Sipariş onay bekliyor ya da elle kuruluyor olabilir; bitince WHMCS cron'u bilgileri yazar. Beklemeden almak için "Bilgileri eşitle".
- **Bilgiler kendiliğinden gelmiyor**: WHMCS cron'unuzun çalıştığını denetleyin ve ürünün Modül Ayarları'nı bir kez kaydedin (`hooks.php`).

---

## Verisunucu Bayi Entegrasyon Kiti

Kit beş ayrı depodan oluşur; ihtiyacınız olanı kurun:

| Depo | Ne için | Sürüm |
|---|---|---|
| [verisunucu-bayi-entegrasyon](https://github.com/ceajans/verisunucu-bayi-entegrasyon) | Başlangıç noktası: API belgeleri, webhook, uptime izleme | — |
| [verisunucu-bayi-whmcs](https://github.com/ceajans/verisunucu-bayi-whmcs) | WHMCS sunucu modülü | 1.4.0 |
| [verisunucu-bayi-wisecp](https://github.com/ceajans/verisunucu-bayi-wisecp) | WiseCP 3.x / 5.0 sunucu modülü | 0.9.1 |
| [verisunucu-bayi-php](https://github.com/ceajans/verisunucu-bayi-php) | Bağımlılıksız PHP SDK | 0.9.2 |
| [verisunucu-bayi-laravel](https://github.com/ceajans/verisunucu-bayi-laravel) | Laravel 8–12 paketi | 0.9.2 |

## Verisunucu.net hakkında

[Verisunucu.net](https://verisunucu.net); [oyun sunucusu](https://verisunucu.net/oyun-sunucusu),
[Minecraft sunucu kiralama](https://verisunucu.net/minecraft-sunucu-kirala), [VDS sunucu](https://verisunucu.net/vds-satin-al),
[lifetime oyun sunucusu](https://verisunucu.net/lifetime-oyunserver), [lifetime VPS](https://verisunucu.net/lifetime-vps),
[lifetime hosting](https://verisunucu.net/lifetime-hosting), [fiziksel sunucu kiralama](https://verisunucu.net/fiziksel-sunucu-kiralama),
[web hosting](https://verisunucu.net/hosting) ve [reseller hosting](https://verisunucu.net/reseller-hosting-satin-al) hizmetleri sunan bir
altyapı sağlayıcısıdır. Bu kit, [Verisunucu Bayi Programı](https://verisunucu.net/bayi-programi) üyelerinin (Standart, Premium, Gold, Extreme,
Diamond) bu ürünleri kendi markalarıyla, kendi sitelerinden ve panellerinden satabilmesi için hazırlandı.

- Bayi olmak: [verisunucu.net/bayi-programi](https://verisunucu.net/bayi-programi)
- Bayi Paneli: [musteri.verisunucu.net/bayi](https://musteri.verisunucu.net/bayi/)
- Kurumsal: [verisunucu.net/hakkimizda](https://verisunucu.net/hakkimizda)

## Geliştirici

**[CEA — CEAjans](https://cea.net.tr)** · Çetin Kurt

Kurumsal web sitesi, e-ticaret altyapısı, özel yazılım, sosyal medya ve SEO hizmetleri veren dijital çözüm ajansı.
Bu kit CEAjans tarafından geliştirilir ve açık kaynak olarak bakımı yapılır.

| | |
|---|---|
| Web | [cea.net.tr](https://cea.net.tr) · [ceajans.com](https://ceajans.com) |
| GitHub | [github.com/ceajans](https://github.com/ceajans) |
| Telefon / WhatsApp | +90 541 139 32 97 |

Özel entegrasyon, kurulum desteği ya da size özel modül için [CEAjans](https://cea.net.tr) ile iletişime geçin.
Bayilik, bakiye ve hizmet sorunları için [Bayi Paneli](https://musteri.verisunucu.net/bayi/) > Destek Talepleri'ni kullanın.

## Lisans

[MIT](LICENSE) © 2026 [CEAjans](https://cea.net.tr) — Çetin Kurt. Kodu kullanabilir, değiştirebilir ve dağıtabilirsiniz; telif ve lisans
metnini korumanız yeterlidir. "Verisunucu" adı ve logosu [Verisunucu.net](https://verisunucu.net)'e aittir.
