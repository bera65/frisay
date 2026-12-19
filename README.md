# FShop

**Version 3.1.0** — Open-source PHP e-commerce for merchants and developers who want a readable, self-hosted store without a heavy framework.

FShop runs on plain PHP, MySQL, Apache, and Smarty. You own your data, extend the shop with modules, and customize the storefront with themes — no Node build step, no vendor lock-in.

🔗 **Repository:** [github.com/bera65/frisay](https://github.com/bera65/frisay)

---

## Live demo

| | URL |
|---|-----|
| **Storefront** | [fyazilim.com/fshop](https://fyazilim.com/fshop/) |
| **Admin panel** | [fyazilim.com/fshop/admin](https://fyazilim.com/fshop/admin/) |

> Install the project locally with the wizard at `/install/` — see [install/README.md](install/README.md).

---

## What you get

- SEO-friendly catalog, cart, checkout, customer accounts, coupons, multi-language (TR/EN), multi-currency
- Modern admin: dashboard, orders, products, CMS, themes, performance tools, module manager
- **Module system** — payment, shipping, marketing, and UI extensions in `modules/`
- **Theme system** — switchable storefront themes with gallery upload, copy, and schema-based customization
- **REST Web API** for orders, products, categories, and brands — see [docs/WEBAPI.md](docs/WEBAPI.md)

---

## Quick start

**Requirements:** PHP 7.4+, MySQL 5.7+, Apache `mod_rewrite`, extensions `pdo_mysql`, `mbstring`, `gd`

1. Clone or upload the project to your web root.
2. Create an empty MySQL database.
3. Open `/install/` in your browser and complete the wizard.
4. Sign in at `/admin/`.

Full instructions: **[install/README.md](install/README.md)**

---

## Documentation

| Topic | Guide |
|-------|--------|
| Installation | [install/README.md](install/README.md) |
| Module development | [modules/MODULE_DEVELOPER_GUIDE.md](modules/MODULE_DEVELOPER_GUIDE.md) |
| Theme development | [docs/THEME_AI_PROMPT.md](docs/THEME_AI_PROMPT.md) |
| Web API | [docs/WEBAPI.md](docs/WEBAPI.md) |
| Architecture (AI / agents) | [AGENTS.md](AGENTS.md) · [AI_CONTEXT.md](AI_CONTEXT.md) |
| Release history | [CHANGELOG.md](CHANGELOG.md) |

---

## Tech stack

| Layer | Technology |
|-------|------------|
| Backend | PHP 7.4+ |
| Database | MySQL / MariaDB |
| Templates | Smarty 5 |
| Admin UI | Bootstrap 5 |
| Routing | Apache `mod_rewrite` |

---

## FriSay Şeffaflık, Veri Özgürlüğü ve Süreklilik Taahhüdü
FriSay, e-ticaret girişimcilerinin ve kurumsal işletmelerin hiçbir yazılıma veya firmaya bağımlı kalmadan özgürce büyüyebilmesi amacıyla geliştirilmiştir. Altyapımızı tercih eden tüm mağaza sahiplerine ve geliştiricilere aşağıdaki temel ilkeleri açıkça taahhüt ederiz:

## 1. Sıfır Dış Bağımlılık ve Kesintisiz Çalışma Garantisi
FriSay açık kaynak kodludur ve mağazanızın çalışması için frisay.com sunucularına sürekli lisans doğrulaması yapmaz. Gelecekte sunucularımız kapansa veya projeye erişim kesilse dahi, mevcut kurulumunuz, admin paneliniz, ödeme ve pazaryeri entegrasyonlarınız kendi sunucunuzda ömür boyu kesintisiz çalışmaya devam eder.

## 2. %100 Veri ve Kod Sahipliği
Mağazanızdaki tüm ürün, müşteri, sipariş verileri ve kaynak kodlar tamamen size aittir. FriSay yönetim panelinde yer alan Tek Tıkla Veri Dışa Aktarma araçlarıyla tüm verilerinizi dilediğiniz an standart formatlarda alabilir, sisteminizi dilediğiniz zaman farklı bir sunucuya veya altyapıya taşıyabilirsiniz.

## 3. Çekirdek Yazılımda Ücretsiz ve Açık Kaynak Sözü
FriSay’in temel e-ticaret çekirdeği her zaman açık kaynaklı ve ücretsiz kalacaktır. Ticari sürdürülebilirliğimiz; çekirdek yazılımı kısıtlayarak değil, opsiyonel gelişmiş modüller, temalar ve isteğe bağlı kurumsal teknik destek hizmetleri sunan Marketplace ekosistemimiz üzerinden sağlanmaktadır.

## 4. Şeffaf Hata Yönetimi ve Açık Dokümantasyon
Yazılımımızdaki tüm güncellemeler, bilinen hatalar ve çözüm süreçleri FriSay Topluluk Forumu ve GitHub üzerinden herkese açık şekilde yürütülür. Geliştiricilerin sisteme bağımsız olarak müdahale edebilmesi için kapsamlı Geliştirici ve REST API Dokümantasyonu her zaman güncel tutulur.

**FriSay** · [frisay.com](https://frisay.com/)
