# FriSay

[![License: MIT](https://shields.io)](LICENSE)
[![Version](https://shields.io)](CHANGELOG.md)
[![PHP](https://shields.io)](https://php.net)

**Version 3.2.0 (Stable Core / LTS)** — Open-source PHP e-commerce for merchants and developers who want a readable, self-hosted store without a heavy framework.

FriSay runs on plain PHP, MySQL, Apache, and Smarty. You own your data, extend the shop with modules, and customize the storefront with themes — no Node build step, no vendor lock-in, and **AI-agent friendly architecture**.

🔗 **Website:** [frisay.com](https://frisay.com/) · **Developer Docs:** [https://frisay.com/developer](https://frisay.com/developer) · **Forum:** [https://frisay.com/forum](https://frisay.com/forum)

---

## Live Demo

| | URL | Credentials |
|---|---|---|
| **Storefront** | [fyazilim.com/fshop](https://fyazilim.com/fshop/) | — |
| **Admin Panel** | [fyazilim.com/fshop/admin](https://fyazilim.com/fshop/admin/) | `admin@fyazilim.com` / `admin123` |

> Install the project locally with the wizard at `/install/` — see [install/README.md](install/README.md).

---

## What You Get

- **Core Commerce:** SEO-friendly catalog, variants, cart, checkout, customer groups, coupons, multi-language (TR/EN), and multi-currency.
- **Modern Admin:** Dashboard, orders, returns/cancellations, CMS, performance tools, and **one-click data export & updates**.
- **Module System:** Ready-to-use marketplace (Trendyol, Hepsiburada, N11, etc.), payment (PayTR, iyzico, ParamPOS), shipping, and e-invoice extensions in `modules/`.
- **Theme System:** Switchable storefront themes with gallery upload, copy, and schema-based customization.
- **REST Web API:** Token-based (`X-API-Key`) endpoints for orders, products, categories, and brands — see [docs/WEBAPI.md](docs/WEBAPI.md).
- **AI-Ready Codebase:** Clean, modular PHP files with dedicated context guides (`AGENTS.md`, `AI_CONTEXT.md`) for rapid AI-assisted customization.

---

## Quick Start

**Requirements:** PHP 7.4+, MySQL 5.7+ / MariaDB, Apache `mod_rewrite`, extensions `pdo_mysql`, `mbstring`, `gd`

1. Clone or upload the project to your web root.
2. Create an empty MySQL database.
3. Open `/install/` in your browser and complete the setup wizard.
4. Sign in at `/admin/`.

Full instructions: **[install/README.md](install/README.md)**

---

## Documentation

| Topic | Guide |
|-------|--------|
| Installation | [install/README.md](install/README.md) |
| Module Development | [modules/MODULE_DEVELOPER_GUIDE.md](modules/MODULE_DEVELOPER_GUIDE.md) |
| Theme Development | [docs/THEME_AI_PROMPT.md](docs/THEME_AI_PROMPT.md) |
| Web API | [docs/WEBAPI.md](docs/WEBAPI.md) |
| Architecture (AI / Agents) | [AGENTS.md](AGENTS.md) · [AI_CONTEXT.md](AI_CONTEXT.md) |
| Release History | [CHANGELOG.md](CHANGELOG.md) |

---

## Tech Stack

| Layer | Technology |
|-------|------------|
| Backend | PHP 7.4+ |
| Database | MySQL / MariaDB |
| Templates | Smarty 5 |
| Admin UI | Bootstrap 5 |
| Routing | Apache `mod_rewrite` |

---

## Transparency, Data Freedom & Continuity Commitment

FriSay is built so merchants and enterprises can scale freely without vendor lock-in:

- **Zero External Dependency:** FriSay does not perform remote license checks. Even if `frisay.com` goes offline, your self-hosted store, admin panel, and integrations will continue running indefinitely.
- **100% Data & Code Ownership:** All store data and source code belong to you. Export your products, customers, and orders anytime in standard formats with one click.
- **Free & Open-Source Core:** The core e-commerce engine will always remain free and open-source under the MIT License.
- **Stable Core (v3.2 LTS):** Core architecture and hooks are frozen against breaking changes; future updates focus strictly on security, performance, and modular extensions.

---

## FriSay Şeffaflık, Veri Özgürlüğü ve Süreklilik Taahhüdü (TR)

FriSay, e-ticaret girişimcilerinin ve kurumsal işletmelerin hiçbir yazılıma veya firmaya bağımlı kalmadan özgürce büyüyebilmesi amacıyla geliştirilmiştir. Altyapımızı tercih eden tüm mağaza sahiplerine ve geliştiricilere aşağıdaki temel ilkeleri açıkça taahhüt ederiz:

### 1. Sıfır Dış Bağımlılık ve Kesintisiz Çalışma Garantisi
FriSay açık kaynak kodludur ve mağazanızın çalışması için `frisay.com` sunucularına sürekli lisans doğrulaması yapmaz. Gelecekte sunucularımız kapansa veya projeye erişim kesilse dahi, mevcut kurulumunuz, admin paneliniz, ödeme ve pazaryeri entegrasyonlarınız kendi sunucunuzda ömür boyu kesintisiz çalışmaya devam eder.

### 2. %100 Veri ve Kod Sahipliği
Mağazanızdaki tüm ürün, müşteri, sipariş verileri ve kaynak kodlar tamamen size aittir. FriSay yönetim panelinde yer alan **Tek Tıkla Veri Dışa Aktarma** araçlarıyla tüm verilerinizi dilediğiniz an standart formatlarda alabilir, sisteminizi dilediğiniz zaman farklı bir sunucuya veya altyapıya taşıyabilirsiniz.

### 3. Çekirdek Yazılımda Ücretsiz ve Açık Kaynak Sözü
FriSay’in temel e-ticaret çekirdeği her zaman açık kaynaklı ve ücretsiz kalacaktır. Ticari sürdürülebilirliğimiz; çekirdek yazılımı kısıtlayarak değil, opsiyonel gelişmiş modüller, temalar ve isteğe bağlı kurumsal teknik destek hizmetleri sunan Marketplace ekosistemimiz üzerinden sağlanmaktadır.

### 4. Şeffaf Hata Yönetimi ve Açık Dokümantasyon
Yazılımımızdaki tüm güncellemeler, bilinen hatalar ve çözüm süreçleri [FriSay Topluluk Forumu](https://frisay.com) ve GitHub üzerinden herkese açık şekilde yürütülür. Geliştiricilerin sisteme bağımsız olarak müdahale edebilmesi için kapsamlı [Geliştirici ve REST API Dokümantasyonu](https://frisay.com) her zaman güncel tutulur.

---

## License

Released under the **[MIT License](LICENSE)** — free for personal and commercial use without revenue limits.

**FriSay** · [frisay.com](https://frisay.com/)
