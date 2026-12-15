# Güvenlik politikası

## Desteklenen sürümler

| Paket | Güvenlik düzeltmesi alan sürüm |
|---|---|
| WHMCS Modülü | 1.4.0 |
| WiseCP Modülü | 0.9.x |
| PHP SDK / Laravel Paketi | 0.9.x |

## Açık bildirme

Güvenlik açıklarını **herkese açık GitHub Issue olarak açmayın.** Bunun yerine:

- GitHub'da bu deponun [Security > Report a vulnerability](https://github.com/ceajans/verisunucu-bayi-whmcs/security/advisories/new) bölümü (özel bildirim), ya da
- CEAjans — Çetin Kurt: [cea.net.tr](https://cea.net.tr) · [ceajans.com](https://ceajans.com) · +90 541 139 32 97

Bildirime etkilenen paketi ve sürümü, adımları ve mümkünse kavram kanıtını ekleyin. **API anahtarınızı, webhook imza anahtarınızı
ya da müşteri verilerini paylaşmayın.** İlk yanıtı 3 iş günü içinde vermeyi hedefliyoruz.

## Anahtarınız sızdıysa

1. Bayi Paneli > **API & Erişim**'de anahtarı hemen iptal edin ve yenisini oluşturun.
2. Webhook imza anahtarı için Bayi Paneli > **Webhook & Olaylar** > "Anahtarı yenile".
3. API & Erişim'deki istek günlüğünde (30 gün) tanımadığınız IP ya da işlem var mı bakın; IP izin listesini daraltın.
