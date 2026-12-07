# Bakery Sales Manager — Mpango wa Mfumo (SaaS)

Mfumo wa SaaS kwa bakery: **Production** (jikoni) → **Dispatch** → **Sales** (stations/branches nyingi, POS + Invoice).
Kila mteja (bakery) anajisajili, anapata eneo lake (tenant) lenye branding yake.

---

## 1. Stack (tunafuata DukaFlow)

| Sehemu | Teknolojia |
|---|---|
| Backend | Laravel 13, PHP 8.3 |
| UI | Livewire 4 + Tailwind 4 (mobile-first) |
| Roles/Permissions | spatie/laravel-permission (teams = tenant) |
| Picha za bidhaa, logo | spatie/laravel-medialibrary |
| Audit | spatie/laravel-activitylog |
| PDF (invoice, receipt, reports) | barryvdh/laravel-dompdf |
| Excel export | phpoffice/phpspreadsheet |
| API (app ya simu baadaye) | Laravel Sanctum |
| POS kwenye simu | PWA (installable, inafanya kazi kama app) |

**Tenancy:** database moja, kila table ya biashara ina `tenant_id` + Global Scope (kama `merchant_id` ya DukaFlow).
Kuingia: `bakeryname.domain.com` (subdomain) au `domain.com/bakeryname` — subdomain inapendekezwa.

---

## 2. Watumiaji (Users & Roles)

### A. Upande wa Platform (sisi — wenye SaaS)
| Role | Kazi |
|---|---|
| **Super Admin** | Anasimamia tenants wote, plans, subscriptions, kusimamisha/kuwasha akaunti, impersonate kwa support, settings za platform |
| **Platform Support / Finance** | Anaona tenants, anathibitisha malipo ya subscription, anasaidia wateja (bila kubadilisha data zao) |

### B. Upande wa Tenant (bakery husika)
| Role | Kazi | Anafanya kazi wapi |
|---|---|---|
| **Owner / Admin** | Kila kitu ndani ya bakery yake: settings, branding, users, stations, bei, reports zote | Web (desktop/simu) |
| **Manager** | Anasimamia production + stations, anaidhinisha discount kubwa, marekebisho ya stock, anaona reports | Web |
| **Chef (Production)** | Anapokea materials, anarekodi batch za uzalishaji (input → output), anatoa (dispatch) bidhaa kwenda stations | Simu/tablet jikoni |
| **Store Keeper** *(hiari)* | Kupokea materials (GRN) kama si chef anayepokea | Simu/web |
| **Sales Attendant (Cashier)** | Ameassigniwa station moja au zaidi; anapokea bidhaa kutoka jikoni, anauza POS, anatengeneza invoice, anafunga siku | **Simu** (POS) |
| **Accountant** *(hiari)* | Invoices, malipo ya wateja wa mkopo, matumizi, reports za fedha | Web |

> Permissions zitakuwa za kina (mfano `production.receive`, `dispatch.create`, `pos.sell`, `pos.discount.line`, `invoice.create`, `price.set`), hivyo Owner anaweza kutengeneza role yake mwenyewe.

---

## 3. Module 1 — PRODUCTION (Jikoni)

### 3.1 Raw Materials (Malighafi)
- Mfano: Unga wa ngano, Sukari, Mafuta ya kupikia, Chumvi, Hamira, Mayai, Nyama (kababu).
- Kila material ina **base unit** (kg, lita, kipande).
- **Purchase units + conversion** — mfano:
  - Unga: `Bag = 50 kg`
  - Mafuta: `Dumu = 20 L`
  - Sukari: `Bag = 50 kg`, au `kg`
  - Mayai: `Tray = 30 pcs`
- Reorder level (alert stock ikishuka).

### 3.2 Kupokea Materials (Goods Received)
Chef/Store keeper anaingiza:
- Tarehe, Supplier (hiari), namba ya risiti/delivery note
- Kwa kila item: material → unit (bag/dumu/kg) → idadi → **bei kwa unit**
- Mfumo unahesabu: `base qty = qty × conversion`, `gharama kwa base unit = bei ÷ conversion`
  - Mfano: Bag 2 za unga @ 85,000 → 100 kg, gharama 1,700/kg, jumla 170,000
- Stock ya material inaongezeka (ledger). Costing: **weighted average cost**.
- Malipo kwa supplier: cash/mkopo (supplier balance — hiari phase 2).

### 3.3 Products (Bidhaa zinazozalishwa)
- Maandazi, Kababu, Kachori, Chapati, Sambusa, Mkate, Keki n.k.
- Picha, category, bei ya default, unit (kipande/pakiti).

### 3.4 Recipe / BOM (hiari lakini inapendekezwa)
- Mfano: *Maandazi — batch moja (yield 200 pcs)*: Unga 10 kg, Sukari 2 kg, Mafuta 3 L, Hamira 0.2 kg.
- Inatoa **expected usage** na **gharama ya kinadharia kwa kipande**.

### 3.5 Production Batch (Siku husika)
Chef anarekodi kwa siku:
1. **Inputs** — materials alizotumia (actual qty). Akichagua recipe, mfumo unajaza kiasi kinachotarajiwa, yeye anarekebisha.
2. **Outputs** — bidhaa zilizotoka: Maandazi 400, Kababu 150, Kachori 200 (+ zilizoharibika/waste).
3. Mfumo unahesabu:
   - Material zilizotumika × gharama (average) = **gharama ya batch**
   - **Gharama kwa kipande** (kugawanywa kwa recipe ratio au kwa output)
   - **Variance**: matumizi halisi vs recipe (kugundua upotevu)
   - Stock ya materials inapungua; stock ya bidhaa za jikoni (Kitchen Store) inaongezeka.

### 3.6 Dispatch (Kukabidhi kwenda Sales)
- Chef anatoa bidhaa kutoka Kitchen Store kwenda **Station** fulani: mfano Maandazi 20 → Station "Kariakoo Kiosk".
- Status: `Dispatched` → `Received` (attendant anathibitisha kwenye simu) au `Received with discrepancy` (amepokea 18 badala ya 20 — inarekodiwa).
- Stock inahamia station tu baada ya kupokelewa (stock-in-transit katikati).
- Inaunganishwa na batch (traceability: kipande hiki kimetoka batch gani, gharama yake).

---

## 4. Module 2 — SALES (Stations / POS / Invoice)

### 4.1 Stations (Vituo vya mauzo)
- Kila station ina **jina**, location, simu, na **users walioassigniwa** (mmoja au zaidi).
- Attendant anaona/anauza **kwa station alizoassigniwa tu**.
- Idadi ya stations inategemea **subscription plan**.

### 4.2 Kupokea & Bei
- Attendant anaona dispatch zinazomsubiri → anathibitisha idadi aliyopokea.
- **Bei**: kila bidhaa ina bei ya default; kila station inaweza kuwa na **bei yake** (price list per station).
  Wakati wa kupokea, mwenye permission `price.set` anaweza kuweka/kubadilisha bei (mfano Andazi 1 = TSh 200 au 500).
- Mfumo unajua: gharama ya kipande (kutoka production) vs bei ya kuuza → **margin**.

### 4.3 POS (Walk-in customer) — Mobile first
- Grid ya bidhaa zenye **picha**, bei, na stock iliyobaki station hiyo; search + categories.
- Cart: +/− idadi, **discount kwa item** (% au kiasi) na **discount ya jumla** (kama DukaFlow).
- **Discount limits** kwa role (mfano attendant max 10%; zaidi ya hapo inahitaji manager).
- Malipo: Cash, M-Pesa, Tigo Pesa, Airtel Money, Bank, Card — **split payment** inaruhusiwa; change inahesabiwa.
- Receipt: print (Bluetooth 58mm/80mm), PDF, au share WhatsApp/SMS.
- Haiuzi zaidi ya stock iliyopo station.

### 4.4 Invoice (Wateja wa mkopo / bill)
- Customer database (jina, simu, TIN, credit limit).
- Tengeneza invoice kutoka station: bidhaa, idadi, bei, discount → stock ya station inapungua.
- Status: `Unpaid` → `Partially paid` → `Paid`; due date; aging (siku 0–30, 31–60, 60+).
- Kupokea malipo (sehemu au yote), statement ya mteja, PDF yenye branding ya bakery.
- Inafanya kazi kwenye **stations zote**.

### 4.5 Kufunga Siku (End of Day / Shift)
Kwa kila station:
```
Opening stock + Received − Sold (POS) − Invoiced − Returned/Waste = Expected closing
```
- Attendant anahesabu stock iliyobaki (closing count) → mfumo unaonyesha **upungufu/ziada**.
- **Cash reconciliation**: cash inayotarajiwa vs aliyohesabu, kwa kila njia ya malipo.
- Bidhaa zilizobaki: zirudishwe jikoni, zibaki station kwa kesho, au ziandikwe **waste/expired** (bakery = bidhaa zinaharibika haraka).

---

## 5. Reports
- **Production**: materials zilizopokelewa/zilizotumika, gharama kwa batch & kwa kipande, variance vs recipe, waste.
- **Stock**: materials (jikoni), bidhaa jikoni, bidhaa kila station, in-transit.
- **Sales**: kwa siku/station/attendant/bidhaa, discount zilizotolewa, njia za malipo.
- **Profit**: mauzo − gharama ya production = gross margin (kwa bidhaa/station).
- **Invoices**: zinazodaiwa, aging, malipo yaliyopokelewa.
- **Reconciliation**: shortage/overage za stock na cash kwa kila station.
- Export: PDF + Excel. Dashboard yenye charts.

---

## 6. SaaS — Platform Admin & Subscriptions

### 6.1 Usajili wa Tenant
1. Bakery inajisajili (jina, simu, email, password) → inapata **trial** (mf. siku 14).
2. Onboarding wizard: logo & rangi → units/materials za mwanzo → products → stations → kuwaalika users.

### 6.2 Plans (mfano — bei tutaamua)
| Plan | Stations | Users | Vipengele |
|---|---|---|---|
| **Starter** | 1 | 3 | Production + POS + Invoice, reports za msingi |
| **Business** | 5 | 15 | + Recipes/variance, price per station, reports kamili |
| **Enterprise** | Bila kikomo | Bila kikomo | + API, custom domain, support ya kipaumbele |

- Limits zinahakikiwa na mfumo (huwezi kuongeza station ya 2 kwenye Starter).
- Malipo ya subscription: phase 1 — Admin anathibitisha manually; phase 2 — mobile money gateway (Selcom/AzamPay/ClickPesa n.k.).
- Muda ukiisha: grace period → read-only → suspend.

### 6.3 Platform Admin Panel
- Orodha ya tenants, status, plan, tarehe ya kuisha, matumizi (stations/users/mauzo).
- Plans & features management, invoices za subscription, malipo.
- Suspend/activate, **impersonate** (kwa support, inarekodiwa kwenye audit).
- Settings za platform: units za default, templates za email/SMS, announcements.

### 6.4 Tenant Settings
- **Branding**: logo, rangi kuu, jina, header/footer ya receipt & invoice.
- Units & conversions, categories, payment methods, VAT (on/off, %), currency (TZS).
- Discount limits kwa role, users & roles, stations & assignment.

---

## 7. Data Model (Tables kuu)

**Platform:** `tenants`, `plans`, `plan_features`, `subscriptions`, `subscription_payments`
**Users:** `users` (tenant_id), `roles`/`permissions` (spatie, teams), `station_user`
**Settings:** `units`, `unit_conversions`, `categories`, `payment_methods`, `discount_limits`
**Production:** `suppliers`, `materials`, `material_receipts`, `material_receipt_items`, `material_movements` (ledger), `products`, `recipes`, `recipe_items`, `production_batches`, `batch_inputs`, `batch_outputs`, `kitchen_stock_movements`
**Dispatch:** `dispatches`, `dispatch_items` (sent_qty, received_qty, batch_id, unit_cost)
**Sales:** `stations`, `station_prices`, `station_stock_movements` (ledger), `customers`, `sales`, `sale_items`, `sale_payments`, `invoices`, `invoice_items`, `invoice_payments`, `shifts` / `day_closings`, `closing_counts`, `stock_returns`, `waste_records`
**System:** `activity_log`, `media`

> Stock zote zinatumia **ledger (movements)** — si kuandika juu ya idadi tu — ili kila kitu kiwe traceable.

---

## 8. Flow kwa Ufupi

```
Supplier ──► [Kupokea Materials] ──► Material Stock (kg/L/pcs, avg cost)
                                         │
                                         ▼
                              [Production Batch] (inputs → outputs, cost/pc)
                                         │
                                         ▼
                                  Kitchen Stock
                                         │  [Dispatch]
                                         ▼
                      Station A / Station B / Station C  (attendant anapokea + bei)
                                         │
                         ┌───────────────┴───────────────┐
                         ▼                               ▼
                 POS (walk-in, cash/mobile)      Invoice (mkopo) → malipo
                         └───────────────┬───────────────┘
                                         ▼
                           End of Day: stock + cash reconciliation
```

---

## 9. Awamu za Utekelezaji

| Awamu | Kazi |
|---|---|
| **0. Msingi** | Laravel project, tenancy (`tenant_id` + scopes), auth, roles/permissions, layout ya mobile-first, branding |
| **1. Platform Admin** | Plans, usajili wa tenant + trial, subscriptions, admin panel, limits |
| **2. Settings & Master data** | Units/conversions, materials, products (picha), categories, suppliers, stations, users & assignment |
| **3. Production** | Kupokea materials, ledger, recipes, production batch + costing, kitchen stock |
| **4. Dispatch** | Dispatch → receive (na discrepancy), station stock, station prices |
| **5. POS** | Skrini ya POS (simu), cart, discounts + limits, split payment, receipt |
| **6. Invoices** | Customers, invoice, malipo, statement, PDF |
| **7. End of Day** | Closing count, cash reconciliation, returns/waste |
| **8. Reports & Dashboard** | Reports zote + export |
| **9. Ziada** | PWA/offline POS, payment gateway ya subscription, SMS, API ya mobile app, TRA VFD/EFD |

---

## 10. Maswali ya Kuamua Kabla ya Kuanza
1. Subdomain kwa kila tenant (`jina.domain.com`) au path moja?
2. Bei ya station inawekwa na attendant mwenyewe, au Manager/Owner tu?
3. Gharama ya production igawanywe vipi kwa bidhaa nyingi zinazotoka batch moja — kwa recipe, au kila bidhaa iwe na batch yake?
4. POS ifanye kazi **offline** (mtandao ukikatika) tangu mwanzo, au awamu ya baadaye?
5. Tunahitaji kuunganisha na **TRA VFD/EFD** kwa receipts?
6. Malipo ya subscription — manual mwanzo, au gateway gani (Selcom/AzamPay/ClickPesa)?
